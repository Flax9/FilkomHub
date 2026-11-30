// Uji beban halaman ketersediaan dan formulir booking (FAC-NF-02, FAC-NF-03, PLT-NF-01, FAC-AC-01.1).
// Target: P95 <= 2 detik pada 300 pengguna bersamaan.
//
//   Lokal (di jaringan Docker, menghindari proxy port Windows):
//   docker run --rm -i --network filkomhub_default -v "$PWD/tests/Modules/Facility/Kinerja:/k6" grafana/k6 run \
//     -e BASE=http://nginx -e USERS=1,2,10 /k6/ketersediaan.js
//   Server: k6 run -e BASE=https://<domain> -e USERS=... tests/Modules/Facility/Kinerja/ketersediaan.js
//
// USERS = id core.users peran pemesan (mis. mahasiswa) untuk masuk lewat SSO dummy; setiap pengguna
// virtual memakai salah satunya bergiliran. VUS dan DURASI bisa diubah lewat -e VUS=300 -e TAHAN=2m.

import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE || 'http://localhost:8080';
const USERS = (__ENV.USERS || '1').split(',');
const VUS = Number(__ENV.VUS || 300);
const TAHAN = __ENV.TAHAN || '2m';
// Pengali jeda berpikir antar halaman. 1 = 1–3 s (beban berat); 8 = 8–24 s (pola pengguna wajar).
const THINK = Number(__ENV.THINK || 1);

const d = new Date(Date.now() + 3 * 86400000);
const DATE = d.toISOString().slice(0, 10);

export const options = {
    // k6 menghapus cookie setiap iterasi secara bawaan; sesi login harus bertahan selama pengguna virtual hidup.
    noCookiesReset: true,
    scenarios: {
        puncak: {
            executor: 'ramping-vus',
            stages: [
                { duration: '1m', target: VUS },
                { duration: TAHAN, target: VUS },
                { duration: '30s', target: 0 },
            ],
        },
    },
    thresholds: {
        'http_req_duration{halaman:cari}': ['p(95)<2000'],
        'http_req_duration{halaman:detail}': ['p(95)<2000'],
        'http_req_duration{halaman:formulir}': ['p(95)<2000'],
        http_req_failed: ['rate<0.01'],
    },
    summaryTrendStats: ['avg', 'med', 'p(90)', 'p(95)', 'max'],
};

function login() {
    const jar = http.cookieJar();
    jar.clear(BASE);
    const pick = USERS[(__VU - 1) % USERS.length];
    const res = http.get(`${BASE}/sso/dummy`, { tags: { halaman: 'masuk' } });
    const token = res.html().find('input[name=_token]').first().attr('value');
    // Tanpa mengikuti pengalihan: tujuan pengalihan memakai APP_URL, yang bisa berbeda dari BASE (mis. di jaringan Docker).
    const cb = http.post(`${BASE}/sso/callback`, { _token: token, user_id: pick }, { tags: { halaman: 'masuk' }, redirects: 0 });
    check(cb, { 'masuk berhasil': (r) => r.status === 302 && !String(r.headers.Location || '').includes('/login') });
}

export default function () {
    if (__ITER === 0) login();

    const cari = http.get(`${BASE}/facility/ruang?date=${DATE}&start=13:00&end=15:00`, { tags: { halaman: 'cari' } });
    check(cari, { 'cari 200': (r) => r.status === 200 && !r.url.includes('/login') && r.body.includes('F2.3') });
    sleep((1 + Math.random() * 2) * THINK);

    const detail = http.get(`${BASE}/facility/ruang/F2.3?date=${DATE}`, { tags: { halaman: 'detail' } });
    check(detail, { 'detail 200': (r) => r.status === 200 && !r.url.includes('/login') });
    sleep((1 + Math.random() * 2) * THINK);

    const form = http.get(`${BASE}/facility/booking/baru?ruang=F2.3&date=${DATE}&start=13:00&end=15:00`, { tags: { halaman: 'formulir' } });
    check(form, { 'formulir 200': (r) => r.status === 200 && !r.url.includes('/login') && r.body.includes('Nama kegiatan') });
    sleep((2 + Math.random() * 3) * THINK);
}
