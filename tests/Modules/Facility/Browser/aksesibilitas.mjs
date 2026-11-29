// Audit aksesibilitas halaman Facility dengan axe-core (WCAG 2.1 A dan AA) pada 1280 px dan 360 px,
// ditambah pemeriksaan gulir mendatar di 360 px (FAC-NF-05, PLT-NF-08, FAC-AC-01.6).
// Jalankan: cd tests/Modules/Facility/Browser && node aksesibilitas.mjs
// Hasil: docs/fac/bukti-uji/aksesibilitas.json dan ringkasan di konsol. Tidak mengubah database.

import { writeFileSync } from 'node:fs';
import path from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import { BASE, OUT, start, stop, as, guest, settle, addDays } from './lib.mjs';

const D = addDays(3);
const PAGES = [
    ['guest', '/login', 'Halaman masuk'],
    ['rani', '/facility/ruang', 'Cari ruang (SCR-12)'],
    ['rani', '/facility/ruang/F2.3', 'Detail ruang (SCR-13)'],
    ['rani', `/facility/booking/baru?ruang=F2.3&date=${D}&start=13:00&end=15:00`, 'Formulir booking (SCR-14)'],
    ['rani', '/facility/booking', 'Booking saya (SCR-16)'],
    ['rani', '/facility/kerusakan?ruang=F2.3', 'Lapor kerusakan'],
    ['sari', '/facility/persetujuan', 'Persetujuan booking (SCR-17)'],
    ['sari', '/facility/kelola-ruang', 'Kelola ruang (SCR-18)'],
    ['sari', '/facility/perawatan', 'Jadwal perawatan'],
    ['sari', '/facility/laporan', 'Laporan utilisasi'],
    ['joko', '/facility/verifikasi', 'Verifikasi booking'],
    ['agus', '/facility/pemeliharaan', 'Antrean perbaikan'],
];
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'];

await start();
const hasil = [];
for (const [who, url, title] of PAGES) {
    const page = who === 'guest' ? await guest() : await as(who);
    for (const width of [1280, 360]) {
        await page.setViewportSize({ width, height: width === 360 ? 780 : 860 });
        await page.goto(BASE + url);
        await settle(page, 600);
        const r = await new AxeBuilder({ page }).withTags(TAGS).analyze();
        const overflow = width === 360
            ? await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
            : 0;
        hasil.push({
            halaman: title, url, peran: who, lebar: width,
            gulir_mendatar_px: overflow,
            lulus_aturan: r.passes.length,
            pelanggaran: r.violations.map((v) => ({
                id: v.id, dampak: v.impact, wcag: v.tags.filter((t) => /^wcag\d/.test(t)).join(','),
                bantuan: v.help, jumlah_elemen: v.nodes.length, contoh: v.nodes.slice(0, 3).map((n) => n.target.join(' ')),
            })),
        });
    }
    if (who !== 'guest') await page.setViewportSize({ width: 1280, height: 860 });
}
await stop();

writeFileSync(path.join(OUT, 'aksesibilitas.json'), JSON.stringify({ dijalankan: new Date().toISOString(), tags: TAGS, hasil }, null, 1));
for (const h of hasil) {
    const v = h.pelanggaran.map((p) => `${p.id}(${p.dampak},${p.jumlah_elemen})`).join(' ') || '-';
    console.log(`${String(h.lebar).padStart(4)} ${h.halaman.padEnd(30)} lulus=${String(h.lulus_aturan).padStart(2)} gulir=${h.gulir_mendatar_px} pelanggaran=${v}`);
}
const total = hasil.reduce((a, h) => a + h.pelanggaran.length, 0);
console.log(`Total jenis pelanggaran (halaman x lebar): ${total}`);
