// Uji beban modul Advisor (ADV-NF-01, ADV-NF-05, PLT-NF-01).
// Target: dasbor dan rencana studi P95 <= 2 detik; rekomendasi AI (termasuk panggilan ai-service lewat
// lazy load Livewire) <= 5 detik; 500 pengguna bersamaan pada masa KRS.
//
//   Lokal (jaringan Docker, menghindari proxy port Windows):
//   docker run --rm -i --network filkomhub_default -v "$PWD/tests/Modules/Advisor/Kinerja:/k6" grafana/k6 run \
//     -e BASE=http://nginx -e USERS=1,3,10 -e VUS=50 -e TAHAN=1m /k6/advisor.js
//   Server: k6 run -e BASE=https://<domain> -e USERS=<id mahasiswa> -e VUS=500 -e TAHAN=2m \
//     --summary-export app/Modules/Advisor/docs/bukti-uji/kinerja-500.json tests/Modules/Advisor/Kinerja/advisor.js
//
// USERS = id core.users mahasiswa demo (Rani, Arif, Andi) untuk masuk lewat SSO dummy, bergiliran per VU.

import http from 'k6/http';
import { check, sleep } from 'k6';
import { Trend } from 'k6/metrics';

const BASE = __ENV.BASE || 'http://localhost:8080';
const USERS = (__ENV.USERS || '1').split(',');
const VUS = Number(__ENV.VUS || 500);
const TAHAN = __ENV.TAHAN || '2m';
const NAIK = __ENV.NAIK || '1m';

// Waktu tampil rekomendasi = halaman (placeholder) + permintaan lazy load yang memanggil ai-service.
const rekomendasiTotal = new Trend('rekomendasi_total', true);

export const options = {
    // Sesi masuk dipakai ulang antar-iterasi (k6 secara bawaan mengosongkan cookie tiap iterasi).
    noCookiesReset: true,
    scenarios: {
        krs: {
            executor: 'ramping-vus',
            stages: [
                { duration: NAIK, target: VUS },
                { duration: TAHAN, target: VUS },
                { duration: '30s', target: 0 },
            ],
        },
    },
    thresholds: {
        'http_req_duration{halaman:dasbor}': ['p(95)<2000'],
        'http_req_duration{halaman:rencana}': ['p(95)<2000'],
        rekomendasi_total: ['p(95)<5000'],
        http_req_failed: ['rate<0.01'],
    },
    summaryTrendStats: ['avg', 'med', 'p(90)', 'p(95)', 'max'],
};

function login() {
    http.cookieJar().clear(BASE);
    const pick = USERS[(__VU - 1) % USERS.length];
    const res = http.get(`${BASE}/sso/dummy`, { tags: { halaman: 'masuk' } });
    const token = res.html().find('input[name=_token]').first().attr('value');
    const cb = http.post(`${BASE}/sso/callback`, { _token: token, user_id: pick }, { tags: { halaman: 'masuk' }, redirects: 0 });
    check(cb, { 'masuk berhasil': (r) => r.status === 302 && !String(r.headers.Location || '').includes('/login') });
}

function decode(s) {
    return s.replace(/&quot;/g, '"').replace(/&#039;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
}

/** Halaman Rekomendasi lalu lazy load Livewire (yang memanggil ai-service), diukur sebagai satu waktu tampil. */
function rekomendasi() {
    const page = http.get(`${BASE}/advisor/rekomendasi`, { tags: { halaman: 'rekomendasi_halaman' } });
    if (!check(page, { 'rekomendasi 200': (r) => r.status === 200 })) return;

    const csrf = page.html().find('meta[name=csrf-token]').attr('content');
    const lazy = page.body.match(/wire:snapshot="([^"]+)"[^>]*x-intersect="\$wire\.__lazyLoad\(&#039;([^&]+)&#039;\)"/);
    if (!check(lazy, { 'placeholder lazy ditemukan': (m) => m !== null })) return;

    const body = JSON.stringify({
        _token: csrf,
        components: [{ snapshot: decode(lazy[1]), updates: {}, calls: [{ path: '', method: '__lazyLoad', params: [lazy[2]] }] }],
    });
    const load = http.post(`${BASE}/livewire/update`, body, {
        headers: { 'Content-Type': 'application/json', 'X-Livewire': '1', 'X-CSRF-TOKEN': csrf },
        tags: { halaman: 'rekomendasi_ai' },
    });
    check(load, {
        'rekomendasi termuat': (r) => r.status === 200 && r.body.includes('Jalur karier paling sesuai'),
        // Model AI menjawab (bukan fallback aturan karena timeout).
        'sumber AI': (r) => r.body.includes('Sumber: AI'),
    });
    rekomendasiTotal.add(page.timings.duration + load.timings.duration);
}

export default function () {
    if (__ITER === 0) login();

    const dasbor = http.get(`${BASE}/advisor`, { tags: { halaman: 'dasbor' } });
    check(dasbor, { 'dasbor 200': (r) => r.status === 200 && r.body.includes('Sisa syarat kelulusan') });
    sleep(1 + Math.random() * 2);

    const rencana = http.get(`${BASE}/advisor/rencana-studi`, { tags: { halaman: 'rencana' } });
    check(rencana, { 'rencana 200': (r) => r.status === 200 && r.body.includes('Ringkasan rencana') });
    sleep(1 + Math.random() * 2);

    rekomendasi();
    sleep(2 + Math.random() * 3);
}
