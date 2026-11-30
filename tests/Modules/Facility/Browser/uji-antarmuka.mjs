// Uji antarmuka otomatis modul Facility: menjalankan skenario UI-FAC-01 s.d. 105 dan DB-FAC-01 s.d. 07
// dari docs/fac/uji-antarmuka.md lewat browser sungguhan (Playwright) ke http://localhost:8080.
// Menjalankan: cd tests/Modules/Facility/Browser && npm install && node uji-antarmuka.mjs
// PERHATIAN: mengosongkan dan mengisi ulang database development (migrate:fresh --seed).
import { writeFileSync } from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {
    BASE, OUT, start, stop, as, guest, go, see, notSee, need, card, shot, at360, settle, body,
    scenario, results, sql, sh, artisan, waitSql, addDays, nextMonday, iso, today, needState, sqlUpdate,
} from './lib.mjs';

// ---------- tanggal uji ----------
const TODAY = iso(today);
const BESOK = addDays(1);
const LUSA = addDays(2);
const TIGA = addDays(3);
const MON = nextMonday();
const SUNDAY_CASE = BESOK === MON; // hari uji Minggu: booking contoh F2.3 "besok 15–17" jatuh di Senin
const state = {};

const search = (date, s, e, extra = '') => `/facility/ruang?date=${date}&start=${s}&end=${e}${extra}`;
const form = (room, date, s, e) => `/facility/booking/baru?ruang=${room}&date=${date}&start=${s}&end=${e}`;
// Menu utama ada di <aside aria-label="Navigasi utama"> (layouts/app.blade.php), bukan di <nav>.
const NAV = (page) => page.getByRole('complementary', { name: 'Navigasi utama' });
const navText = async (page) => (await NAV(page).innerText()).replace(/\s+/g, ' ');
const status = async (page, p, expected = 403) => {
    const r = await page.goto(`${BASE}${p}`);
    await settle(page);
    need(r.status() === expected, `${p} seharusnya ${expected}, didapat ${r.status()}`);
};
async function submitBooking(page, { title, kind = 'akademik', participants = '12', needs = [] }) {
    await page.fill('#title', title);
    await page.check(`input[name=activityType][value=${kind}]`);
    await page.fill('#participants', participants);
    await settle(page);
    for (const n of needs) await page.getByLabel(n, { exact: true }).check();
    // Dibatasi ke <main>: tombol Keluar di menu profil juga berupa form button[type=submit].
    await page.locator('main form button[type=submit]').click();
    await page.waitForURL(/\/selesai/, { timeout: 15000 });
    await settle(page);
    return (await body(page)).match(/BK-\d{4}-\d{4}/)?.[0];
}
async function portalHas(page, key, text, timeoutMs = 20000) {
    const deadline = Date.now() + timeoutMs;
    for (;;) {
        await go(page, '/portal', key);
        if ((await body(page)).includes(text)) return;
        if (Date.now() > deadline) throw new Error(`Notifikasi tidak muncul di Portal: "${text}"`);
        await page.waitForTimeout(2000);
    }
}
/** Tunggu indikator unggahan Livewire muncul lalu hilang (unggahan besar butuh beberapa detik). */
async function uploadDone(page) {
    const busy = page.getByText('Mengunggah foto');
    await busy.waitFor({ state: 'visible', timeout: 3000 }).catch(() => {});
    await busy.waitFor({ state: 'hidden', timeout: 30000 });
    await settle(page);
}
const queueItem = (page, text) => page.locator('main li').filter({ hasText: text }).first();

// ---------- persiapan ----------
console.log(`Hari uji ${TODAY} (Senin acuan ${MON}${SUNDAY_CASE ? ', kasus hari Minggu' : ''})`);
console.log(artisan('migrate:fresh', '--seed', '--force').split('\n').slice(-1)[0]);
sh('docker', ['compose', 'restart', 'queue', 'scheduler']);
await start();

// =====================================================================================
// I1 dan halaman masuk (UI-FAC-01 s.d. 27)
// =====================================================================================
await scenario('UI-FAC-01', 'Pemilih akun SSO dummy', async (c) => {
    const page = c.page = await guest();
    await go(page, '/sso/dummy');
    // 9 akun dari FAC; modul lain boleh menambah akun demo (ADV menambah 3), jadi minimal 9.
    const accounts = await page.locator('form button[type=submit]').count();
    need(accounts >= 9, `Jumlah akun demo ${accounts}, kurang dari 9 akun FAC`);
    if (accounts !== 9) c.info.push(`Pemilih akun memuat ${accounts} akun demo (9 dari FAC, sisanya dari modul lain).`);
    await see(page, 'Arif Nugroho', 'Pengurus LO/LSO', 'Joko Susilo', 'Petugas Keamanan', 'Agus Setiawan', 'Petugas Pemeliharaan', 'Prof. Wahyu Hidayat', 'Pimpinan Fakultas', 'Hendra Kurniawan');
    c.shot = await shot(page, 'UI-FAC-01');
});

await scenario('UI-FAC-02', 'Menu Ruang membuka Cari ruang', async (c) => {
    const page = c.page = await as('rani');
    await go(page, '/portal', 'rani');
    await NAV(page).getByRole('link', { name: 'Ruang', exact: true }).click();
    await page.waitForURL(/\/facility\/ruang/);
    await settle(page);
    await see(page, 'Cari ruang', 'ruang kosong');
    need((await page.locator('[aria-current="step"]').count()) === 1, 'Penanda langkah 1 dari 3 tidak ada');
    c.shot = await shot(page, 'UI-FAC-02');
});

await scenario('UI-FAC-03', 'C1.2 nonaktif dengan alasan', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(MON, '13:00', '15:00'), 'rani');
    const t = await card(page, 'C1.2').innerText();
    need(t.includes('Tidak tersedia') && t.includes('Ruang nonaktif: Renovasi plafon'), 'Kartu C1.2 tidak menampilkan status/alasan nonaktif');
    await card(page, 'C1.2').scrollIntoViewIfNeeded();
    c.shot = await shot(page, 'UI-FAC-03');
});

await scenario('UI-FAC-04', 'Jadwal kuliah memblokir F2.3 Senin 10–12', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(MON, '10:00', '12:00'), 'rani');
    need((await card(page, 'F2.3').innerText()).includes('Jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30)'), 'F2.3 tidak menampilkan penyebab jadwal kuliah');
    need((await card(page, 'G1.4').innerText()).includes('Kosong 10.00–12.00'), 'G1.4 seharusnya tersedia 10.00–12.00');
    c.shot = await shot(page, 'UI-FAC-04');
});

await scenario('UI-FAC-05', 'Perawatan F4.8 hari ini', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(TODAY, '13:00', '15:00'), 'rani');
    need((await card(page, 'F4.8').innerText()).includes('Jadwal perawatan: Perbaikan AC (13.00–16.00)'), 'F4.8 tidak menampilkan perawatan');
    await card(page, 'F4.8').scrollIntoViewIfNeeded();
    c.shot = await shot(page, 'UI-FAC-05');
});

await scenario('UI-FAC-06', 'F2.3 besok terpakai', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(BESOK, '15:00', '17:00'), 'rani');
    const t = await card(page, 'F2.3').innerText();
    need(t.includes('Terpakai') && t.includes('Sudah dibooking 15.00–17.00'), 'F2.3 besok tidak terpakai oleh booking contoh');
    c.shot = await shot(page, 'UI-FAC-06');
});

await scenario('UI-FAC-07', 'A2.5 lusa menunggu persetujuan', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(LUSA, '13:00', '15:00'), 'rani');
    need((await card(page, 'A2.5').innerText()).includes('Sudah dibooking 13.00–15.30 (menunggu persetujuan)'), 'A2.5 tidak menampilkan booking menunggu');
    c.shot = await shot(page, 'UI-FAC-07');
});

await scenario('UI-FAC-08', 'Di luar jam operasional E3.2 dan G1.4', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(MON, '20:00', '22:00'), 'rani');
    for (const code of ['E3.2', 'G1.4']) {
        need((await card(page, code).innerText()).includes('Di luar jam operasional (07.00–17.00)'), `${code} tidak menampilkan jam operasional`);
    }
    c.shot = await shot(page, 'UI-FAC-08');
});

await scenario('UI-FAC-09', 'Filter kapasitas 40 dan Sound system', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(MON, '13:00', '15:00'), 'rani');
    await page.fill('#q-cap', '40');
    await settle(page, 700);
    await page.getByLabel('Sound system', { exact: true }).check();
    await settle(page, 700);
    await see(page, '2 ruang sesuai filter');
    need((await card(page, 'A2.5').count()) === 1 && (await card(page, 'F1.1').count()) === 1 && (await card(page, 'F2.3').count()) === 0, 'Hasil filter bukan A2.5 dan F1.1');
    state.filterUrl = page.url();
    c.shot = await shot(page, 'UI-FAC-09');
});

await scenario('UI-FAC-10', 'Filter tanpa hasil dan reset', async (c) => {
    const page = c.page = await as('rani');
    await page.fill('#q-cap', '999');
    await settle(page, 700);
    await see(page, 'Tidak ada ruang yang sesuai', 'Coba longgarkan filter');
    c.shot = await shot(page, 'UI-FAC-10');
    await page.getByRole('button', { name: 'Reset filter' }).first().click();
    await settle(page, 700);
    await see(page, '7 ruang sesuai filter');
});

await scenario('UI-FAC-11', 'Jam selesai sebelum mulai', async (c) => {
    const page = c.page = await as('rani');
    await page.fill('#q-start', '15:00');
    await settle(page);
    await page.fill('#q-end', '13:00');
    await settle(page, 700);
    await see(page, 'Waktu selesai harus setelah waktu mulai');
    c.shot = await shot(page, 'UI-FAC-11');
});

await scenario('UI-FAC-12', 'URL filter bisa dibagikan', async (c) => {
    const page = c.page = await (await as('rani')).context().newPage();
    need(!!state.filterUrl, 'URL filter dari UI-FAC-09 tidak tersedia');
    await page.goto(state.filterUrl);
    await settle(page);
    await see(page, '2 ruang sesuai filter');
    need((await page.inputValue('#q-cap')) === '40', 'Kapasitas minimal tidak ikut terisi dari URL');
    c.shot = await shot(page, 'UI-FAC-12');
    await page.close();
});

await scenario('UI-FAC-13', 'Garis waktu dan legenda', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(MON, '13:00', '15:00'), 'rani');
    need((await page.locator('.dayline-track').count()) >= 7, 'Garis waktu tidak tampil di setiap kartu');
    need((await page.locator('.dayline-pick').count()) >= 7, 'Penanda jam pilihan tidak tampil');
    need((await page.locator('.seg-kuliah').count()) >= 1, 'Segmen kuliah tidak ada');
    await see(page, 'Kosong', 'Kuliah', 'Booking', 'Perawatan', 'Tutup', 'Jam pilihan Anda');
    c.shot = await shot(page, 'UI-FAC-13');
});

await scenario('UI-FAC-14', 'Detail G1.4', async (c) => {
    const page = c.page = await as('rani');
    await card(page, 'G1.4').getByRole('link', { name: 'Detail' }).click();
    await page.waitForURL(/\/facility\/ruang\/G1\.4/);
    await settle(page);
    await see(page, 'Lantai 1', 'Dikelola unit Laboratorium', 'Jam operasional 07.00–17.00', 'Diajukan paling lambat H-2', 'Perlu persetujuan admin unit', '36 orang');
    c.shot = await shot(page, 'UI-FAC-14');
});

await scenario('UI-FAC-15', 'Grid per jam G1.4 hari Senin', async (c) => {
    const page = c.page = await as('rani');
    await go(page, `/facility/ruang/G1.4?date=${MON}`, 'rani');
    await see(page, '07.00 Kuliah', '08.00 Kuliah', '13.00 Kuliah', '14.00 Kuliah', '10.00 Tersedia');
    await page.locator('h2', { hasText: 'Ketersediaan per jam' }).scrollIntoViewIfNeeded();
    c.shot = await shot(page, 'UI-FAC-15');
});

await scenario('UI-FAC-16', 'Tautan kembali ke Cari ruang', async (c) => {
    const page = c.page = await as('rani');
    await page.getByRole('link', { name: 'Cari ruang' }).first().click();
    await page.waitForURL(/\/facility\/ruang(\?|$)/);
    await settle(page);
    await see(page, 'ruang sesuai filter');
    c.shot = await shot(page, 'UI-FAC-16');
});

await scenario('UI-FAC-17', 'Tombol booking muncul (I2)', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(MON, '13:00', '15:00'), 'rani');
    need((await card(page, 'F2.3').getByRole('link', { name: 'Pilih ruang ini' }).count()) === 1, 'F2.3 tersedia tanpa tombol Pilih ruang ini');
    need((await card(page, 'C1.2').getByRole('link', { name: 'Pilih ruang ini' }).count()) === 0, 'C1.2 nonaktif punya tombol Pilih ruang ini');
    need((await page.getByRole('link', { name: 'Booking saya' }).count()) >= 2, 'Tombol/menu Booking saya tidak ada');
    c.shot = await shot(page, 'UI-FAC-17');
    await go(page, '/facility/ruang/F2.3', 'rani');
    await see(page, 'Booking ruang ini');
});

await scenario('UI-FAC-18', 'Admin portal ditolak dari Facility', async (c) => {
    const page = c.page = await as('yoga');
    await status(page, '/facility/ruang');
    c.shot = await shot(page, 'UI-FAC-18');
    await go(page, '/portal', 'yoga');
    need(!(await navText(page)).includes('Ruang'), 'Menu Ruang tampil untuk admin portal');
});

await scenario('UI-FAC-19', 'Petugas keamanan masuk', async (c) => {
    const page = c.page = await as('joko');
    await go(page, '/facility', 'joko');
    need(page.url().includes('/facility/verifikasi'), 'Petugas keamanan tidak diarahkan ke Verifikasi booking');
    c.shot = await shot(page, 'UI-FAC-19');
    await status(page, '/portal', 200);
});

await scenario('UI-FAC-20', 'Unit admin di menu profil', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/portal', 'sari');
    await page.locator('summary[data-menu="profil"]').click();
    await see(page, 'Admin Fasilitas, unit Sarana Prasarana');
    c.shot = await shot(page, 'UI-FAC-20');
    await page.locator('summary[data-menu="profil"]').click();
});

await scenario('UI-FAC-21', 'Cari ruang di 360 px', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(MON, '13:00', '15:00'), 'rani');
    c.shot = await at360(page, 'UI-FAC-21', async () => {
        need(await page.locator('nav[aria-label="Navigasi bawah"]').isVisible(), 'Navigasi bawah tidak tampil di 360 px');
    });
});

await scenario('UI-FAC-22', 'Regresi beranda Portal', async (c) => {
    const page = c.page = await as('rani');
    await status(page, '/portal', 200);
    await see(page, 'Beranda');
    c.shot = await shot(page, 'UI-FAC-22');
});

await scenario('UI-FAC-23', 'Halaman masuk sesuai prototipe', async (c) => {
    const page = c.page = await guest();
    await go(page, '/login');
    await see(page, 'Universitas Brawijaya', 'Fakultas Ilmu Komputer', 'Masuk ke FilkomHub', 'Masuk dengan SSO UB', 'Reset akun SSO', 'Mode development', 'Simulasikan SSO down');
    need((await page.locator('svg[viewBox="0 0 600 500"]').count()) === 1, 'Ornamen sulur sudut tidak ada');
    need((await page.locator('h1').count()) === 1, 'Jumlah h1 bukan satu');
    c.shot = await shot(page, 'UI-FAC-23');
    state.guestLogin = page;
});

await scenario('UI-FAC-24', 'Simulasi SSO down', async (c) => {
    const page = c.page = state.guestLogin;
    await page.getByRole('button', { name: 'Simulasikan SSO down' }).click();
    await settle(page);
    await see(page, 'Layanan SSO UB sedang tidak tersedia', 'Pulihkan SSO');
    await page.getByRole('link', { name: 'Masuk dengan SSO UB' }).click();
    await settle(page);
    need(new URL(page.url()).pathname === '/login', 'Seharusnya tetap di halaman masuk');
    await see(page, 'SSO UB tidak merespons');
    c.shot = await shot(page, 'UI-FAC-24');
});

await scenario('UI-FAC-25', 'Pulihkan SSO', async (c) => {
    const page = c.page = state.guestLogin;
    await page.getByRole('button', { name: 'Pulihkan SSO' }).click();
    await settle(page);
    await notSee(page, 'Layanan SSO UB sedang tidak tersedia');
    await page.getByRole('link', { name: 'Masuk dengan SSO UB' }).click();
    await page.waitForURL(/\/sso\/dummy/);
    await see(page, 'Pilih akun demo');
    c.shot = await shot(page, 'UI-FAC-25');
});

await scenario('UI-FAC-26', 'Panel Hari ini di FILKOM', async (c) => {
    const page = c.page = await guest();
    await go(page, '/login');
    await see(page, 'Hari ini di FILKOM', 'ruang kosong', 'dari 6 ruang yang bisa dibooking', 'Belum ada kegiatan terjadwal');
    const b = await body(page);
    if (b.includes('Kosong sekarang sampai')) {
        // sesuai skenario
    } else {
        need(b.includes('Belum ada ruang kosong saat ini'), 'Kotak ruang tidak menampilkan ruang kosong maupun keterangan tidak ada');
        c.notes.push(`Dijalankan pukul ${new Date().toTimeString().slice(0, 5)} WIB di luar jam operasional, sehingga kotak ruang menampilkan "Belum ada ruang kosong saat ini" (perilaku benar). Kasus "Kosong sekarang sampai …" teruji di tes otomatis RoomSearchTest.`);
    }
    c.shot = await shot(page, 'UI-FAC-26');
});

await scenario('UI-FAC-27', 'Halaman masuk saat database mati', async (c) => {
    const page = c.page = await guest();
    sh('docker', ['compose', 'stop', 'postgres']);
    try {
        await go(page, '/login');
        await see(page, 'Data ruang sedang tidak bisa dimuat', 'Masuk dengan SSO UB');
        c.shot = await shot(page, 'UI-FAC-27');
    } finally {
        sh('docker', ['compose', 'start', 'postgres']);
        for (let i = 0; i < 40; i++) {
            if (sh('docker', ['compose', 'exec', '-T', 'postgres', 'pg_isready', '-U', 'filkomhub'], { allowFail: true }).includes('accepting')) break;
            await page.waitForTimeout(1500);
        }
        sh('docker', ['compose', 'restart', 'queue', 'scheduler']);
        // Restart di tengah perintah terjadwal meninggalkan kunci withoutOverlapping (berlaku 24 jam, DEF-05),
        // sehingga facility:expire-bookings tidak jalan lagi. Bersihkan agar skenario berikutnya tetap teruji.
        artisan('schedule:clear-cache');
        await go(page, '/login');
        await see(page, 'Hari ini di FILKOM');
    }
});

// =====================================================================================
// I2 booking inti (UI-FAC-28 s.d. 43)
// =====================================================================================
await scenario('UI-FAC-28', 'Pilih ruang ini membuka formulir', async (c) => {
    const page = c.page = await as('rani');
    await go(page, search(MON, '13:00', '15:00'), 'rani');
    await card(page, 'F2.3').getByRole('link', { name: 'Pilih ruang ini' }).click();
    await page.waitForURL(/\/facility\/booking\/baru/);
    await settle(page);
    await see(page, 'Isi data kegiatan', 'Ganti ruang', 'Booking sekarang', 'Langsung Disetujui bila semua aturan terpenuhi', 'Cek aturan ruang');
    need((await page.locator('[aria-current="step"]').innerText()).includes('2'), 'Penanda langkah bukan 2 dari 3');
    need((await page.locator('aside li.text-bad-fg').count()) === 0, 'Ada aturan yang belum terpenuhi');
    c.shot = await shot(page, 'UI-FAC-28');
});

await scenario('UI-FAC-29', 'Kolom wajib kosong', async (c) => {
    const page = c.page = await as('rani');
    const before = sql('select count(*) from facility.bookings');
    await page.fill('#title', '');
    await page.getByRole('button', { name: 'Booking sekarang' }).click();
    await settle(page);
    await see(page, 'Wajib diisi.', 'Pilih jenis kegiatan.');
    need(sql('select count(*) from facility.bookings') === before, 'Booking tersimpan padahal kolom kosong');
    c.shot = await shot(page, 'UI-FAC-29');
});

await scenario('UI-FAC-30', 'Bentrok jadwal kuliah', async (c) => {
    const page = c.page = await as('rani');
    await page.fill('#start', '11:00');
    await settle(page);
    await page.fill('#end', '12:00');
    await settle(page, 700);
    await see(page, 'Jam ini tidak tersedia', 'Bentrok dengan jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30).');
    await page.fill('#title', 'Belajar kelompok RPL');
    await page.check('input[name=activityType][value=akademik]');
    await page.fill('#participants', '12');
    await page.getByRole('button', { name: 'Booking sekarang' }).click();
    await settle(page);
    await see(page, 'Waktu yang dipilih bentrok', 'Lihat jam kosong');
    c.shot = await shot(page, 'UI-FAC-30');
});

await scenario('UI-FAC-31', 'Batas pengajuan H-2', async (c) => {
    const page = c.page = await as('budi');
    // Sejak DEF-08, detail ruang memperingatkan lebih awal dan tidak menawarkan booking untuk tanggal itu.
    await go(page, `/facility/ruang/G1.4?date=${BESOK}`, 'budi');
    await see(page, 'Tidak bisa dibooking untuk tanggal ini', 'paling lambat H‑2');
    need((await page.getByRole('link', { name: 'Booking ruang ini' }).count()) === 0, 'Tombol Booking ruang ini masih ditawarkan');
    await shot(page, 'UI-FAC-31b');
    // Formulir tetap menolak bila dibuka langsung (FAC-AC-14.2).
    await go(page, `/facility/booking/baru?ruang=G1.4&date=${BESOK}`, 'budi');
    await settle(page, 700);
    await see(page, 'paling lambat H-2');
    // Aturan lain (mis. jam operasional) bisa ikut merah bila uji dijalankan menjelang tutup; yang dinilai aturan H-2.
    const redRules = page.locator('aside li.text-bad-fg');
    need((await redRules.filter({ hasText: 'Diajukan paling lambat H-2' }).count()) === 1, 'Aturan H-2 tidak ditandai merah');
    if ((await redRules.count()) > 1) c.info.push('Aturan lain ikut ditandai merah karena jam default formulir di luar jam operasional G1.4 (uji dijalankan menjelang tutup).');
    c.shot = await shot(page, 'UI-FAC-31');
});

await scenario('UI-FAC-32', 'Di luar jam operasional E3.2', async (c) => {
    const page = c.page = await as('budi');
    await go(page, form('E3.2', MON, '16:00', '18:00'), 'budi');
    await see(page, 'Di luar jam operasional ruang ini (07.00–17.00).');
    c.shot = await shot(page, 'UI-FAC-32');
});

await scenario('UI-FAC-33', 'Melebihi kapasitas F4.8', async (c) => {
    const page = c.page = await as('budi');
    await go(page, form('F4.8', MON, '13:00', '15:00'), 'budi');
    await page.fill('#participants', '20');
    await settle(page, 900);
    await see(page, 'Melebihi kapasitas ruang (10 orang)');
    need((await page.locator('aside li.text-bad-fg').innerText()).includes('Kapasitas 10 orang'), 'Aturan kapasitas tidak ditandai merah');
    c.shot = await shot(page, 'UI-FAC-33');
});

await scenario('UI-FAC-34', 'Booking berhasil dalam tiga layar', async (c) => {
    const page = c.page = await as('rani');
    await go(page, form('F2.3', MON, '13:00', '15:00'), 'rani');
    state.rani34 = await submitBooking(page, { title: 'Belajar kelompok RPL', needs: ['Proyektor'] });
    need(!!state.rani34, 'Nomor booking tidak ditemukan di halaman hasil');
    await see(page, 'Booking disetujui', 'Disetujui', 'Belajar kelompok RPL (Akademik)', '12 orang');
    need((await page.locator('[aria-current="step"]').innerText()).includes('3'), 'Penanda langkah bukan 3 dari 3');
    c.notes.length = 0;
    c.shot = await shot(page, 'UI-FAC-34');
});

await scenario('UI-FAC-37', 'Notifikasi Penting di Portal', async (c) => {
    const page = c.page = await as('rani');
    await portalHas(page, 'rani', 'Booking disetujui: Belajar kelompok RPL');
    c.shot = await shot(page, 'UI-FAC-37');
    // Sejak beranda Portal versi POR, tingkat Penting di beranda hanya ditandai warna tag;
    // label "Penting" tertulis di pusat notifikasi.
    await go(page, '/portal/notifikasi', 'rani');
    const item = page.locator('li, article').filter({ hasText: 'Booking disetujui: Belajar kelompok RPL' }).first();
    need(/Penting/.test(await item.innerText()), 'Item notifikasi tidak berlabel Penting di pusat notifikasi');
    await shot(page, 'UI-FAC-37b');
});

await scenario('UI-FAC-35', 'Ruang perlu persetujuan', async (c) => {
    const page = c.page = await as('budi');
    await go(page, form('A2.5', MON, '08:00', '10:00'), 'budi');
    await see(page, 'Ajukan booking', 'Status awal: Menunggu persetujuan');
    state.budi35 = await submitBooking(page, { title: 'Kuliah pengganti RPL', participants: '40' });
    await see(page, 'Booking diajukan', 'Menunggu persetujuan');
    c.shot = await shot(page, 'UI-FAC-35');
});

await scenario('UI-FAC-36', 'Booking organisasi selalu lewat persetujuan', async (c) => {
    const page = c.page = await as('arif');
    const [s, e] = SUNDAY_CASE ? ['18:00', '19:30'] : ['15:30', '17:00'];
    if (SUNDAY_CASE) c.notes.push('Hari uji Minggu: memakai 18.00–19.30 sesuai catatan buku uji, karena 15.30–17.00 bentrok dengan booking contoh F2.3 hari Senin.');
    state.arifSlot = [s, e];
    await go(page, form('F2.3', MON, s, e), 'arif');
    await see(page, 'Booking atas nama organisasi', 'Ajukan booking');
    state.arif36 = await submitBooking(page, { title: 'Rapat pengurus BEM', kind: 'non_akademik', participants: '15' });
    await see(page, 'Booking diajukan');
    c.shot = await shot(page, 'UI-FAC-36');
});

await scenario('UI-FAC-38', 'Ubah waktu ke jam bentrok', async (c) => {
    needState(state.rani34, 'UI-FAC-34');
    const page = c.page = await as('rani');
    await go(page, '/facility/booking', 'rani');
    const item = page.locator(`#bk-${state.rani34}`);
    await item.getByRole('button', { name: 'Ubah waktu' }).click();
    await settle(page);
    await page.fill('#edit-start', '11:00');
    await page.fill('#edit-end', '12:00');
    await page.getByRole('button', { name: 'Simpan perubahan' }).click();
    await settle(page);
    await see(page, 'Waktu baru belum bisa dipakai', 'Bentrok dengan jadwal kuliah');
    need((await item.innerText()).includes('13.00–15.00'), 'Jadwal booking berubah padahal ditolak');
    c.shot = await shot(page, 'UI-FAC-38');
});

await scenario('UI-FAC-39', 'Ubah waktu berhasil', async (c) => {
    needState(state.rani34, 'UI-FAC-34');
    const page = c.page = await as('rani');
    const [s, e] = SUNDAY_CASE ? ['19:30', '21:00'] : ['17:00', '19:00'];
    if (SUNDAY_CASE) c.notes.push('Hari uji Minggu: memakai 19.30–21.00, karena 17.00–19.00 bentrok dengan pengajuan Arif 18.00–19.30 dari UI-FAC-36.');
    state.rani39 = [s, e];
    await page.fill('#edit-start', s);
    await page.fill('#edit-end', e);
    await page.getByRole('button', { name: 'Simpan perubahan' }).click();
    await settle(page);
    await see(page, 'Waktu booking diperbarui.');
    need((await page.locator(`#bk-${state.rani34}`).innerText()).includes(`${s.replace(':', '.')}–${e.replace(':', '.')}`), 'Jadwal baru tidak tampil');
    c.shot = await shot(page, 'UI-FAC-39');
});

await scenario('UI-FAC-40', 'Batalkan booking', async (c) => {
    needState(state.rani34, 'UI-FAC-34');
    const page = c.page = await as('rani');
    const item = page.locator(`#bk-${state.rani34}`);
    await item.getByRole('button', { name: 'Batalkan' }).click();
    await settle(page);
    await see(page, 'Batalkan booking ini?');
    await page.getByRole('button', { name: 'Ya, batalkan' }).click();
    await settle(page);
    await see(page, 'Booking dibatalkan. Ruang langsung tersedia kembali.');
    c.shot = await shot(page, 'UI-FAC-40');
    await page.getByRole('tab', { name: /Riwayat/ }).click();
    await settle(page);
    need((await page.locator(`#bk-${state.rani34}`).innerText()).includes('Dibatalkan'), 'Booking tidak berstatus Dibatalkan di Riwayat');
    const [s, e] = state.rani39;
    await go(page, search(MON, s, e), 'rani');
    need((await card(page, 'F2.3').innerText()).includes('Kosong'), 'F2.3 tidak kembali tersedia');
    await portalHas(page, 'rani', 'Booking dibatalkan: Belajar kelompok RPL');
});

await scenario('UI-FAC-41', 'Tautan notifikasi menyorot booking', async (c) => {
    needState(state.rani34, 'UI-FAC-34');
    const page = c.page = await as('rani');
    await go(page, `/facility/booking?booking=${state.rani34}`, 'rani');
    need((await page.getByRole('tab', { name: /Riwayat/ }).getAttribute('aria-selected')) === 'true', 'Tab Riwayat tidak terbuka otomatis');
    need(((await page.locator(`#bk-${state.rani34}`).getAttribute('class')) ?? '').includes('bg-brand-50'), 'Baris booking tidak disorot');
    c.shot = await shot(page, 'UI-FAC-41');
});

await scenario('UI-FAC-42', 'Petugas keamanan tidak bisa membooking', async (c) => {
    const page = c.page = await as('joko');
    await status(page, '/facility/booking/baru?ruang=F2.3');
    await status(page, '/facility/booking');
    await go(page, search(MON, '13:00', '15:00'), 'joko');
    need((await page.getByRole('link', { name: 'Pilih ruang ini' }).count()) === 0, 'Petugas keamanan melihat tombol Pilih ruang ini');
    need(!(await navText(page)).includes('Booking saya'), 'Menu Booking saya tampil untuk petugas keamanan');
    c.shot = await shot(page, 'UI-FAC-42');
});

await scenario('UI-FAC-43', 'Formulir dan Booking saya di 360 px', async (c) => {
    const page = c.page = await as('rani');
    await go(page, form('F2.3', MON, '13:00', '15:00'), 'rani');
    await at360(page, 'UI-FAC-43b');
    await go(page, '/facility/booking', 'rani');
    c.shot = await at360(page, 'UI-FAC-43');
});

// =====================================================================================
// I3 persetujuan admin (UI-FAC-44 s.d. 55, DB-FAC-01)
// =====================================================================================
await scenario('UI-FAC-44', 'Hendra masuk ke antrean', async (c) => {
    const page = c.page = await as('hendra');
    await go(page, '/facility', 'hendra');
    need(page.url().includes('/facility/persetujuan'), 'Admin tidak diarahkan ke Persetujuan booking');
    await see(page, 'Unit Laboratorium: 2 pengajuan menunggu', 'Hanya ruang milik unit Anda yang tampil');
    const nav = await navText(page);
    need(nav.includes('Persetujuan booking') && !nav.includes('Booking saya'), 'Menu admin tidak sesuai');
    c.shot = await shot(page, 'UI-FAC-44');
});

await scenario('UI-FAC-45', 'Penanda bentrok dan prioritas akademik', async (c) => {
    const page = c.page = await as('hendra');
    const items = page.locator('main ul > li');
    const first = await items.nth(0).innerText();
    const second = await items.nth(1).innerText();
    for (const t of ['Praktikum Pengganti Struktur Data', 'Akademik', 'Prioritas: akademik', 'Bentrok dengan pengajuan lain', 'Budi Santoso', 'BK-DEMO-0004']) need(first.includes(t), `Kartu pertama tidak memuat "${t}"`);
    for (const t of ['Pelatihan Git untuk Pengurus', 'Non-akademik', 'Bentrok dengan pengajuan lain', 'Organisasi']) need(second.includes(t), `Kartu kedua tidak memuat "${t}"`);
    need(!second.includes('Prioritas: akademik'), 'Kartu non-akademik ditandai prioritas');
    await items.nth(0).locator('summary', { hasText: 'Aturan ruang' }).click();
    await see(page, 'Buka 07.00–17.00', 'Maks 4 jam', 'Ajukan paling lambat H-2');
    c.shot = await shot(page, 'UI-FAC-45');
});

await scenario('UI-FAC-46', 'Antrean Sari hanya unit Sarpras', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/persetujuan', 'sari');
    await see(page, 'Seminar Karier BEM');
    await notSee(page, 'Praktikum Pengganti Struktur Data', 'Pelatihan Git untuk Pengurus');
    const count = await page.locator('main ul > li').count();
    if (count !== 1) c.notes.push(`Antrean berisi ${count} pengajuan, bukan hanya A2.5 milik Arif: pengajuan dari skenario I2 (UI-FAC-35 dan 36) ikut tampil karena dijalankan berurutan. Pengajuan unit Lab (G1.4) tetap tidak tampil, sesuai AC-04.2.`);
    c.shot = await shot(page, 'UI-FAC-46');
});

await scenario('UI-FAC-47', 'Pemesan bersaing pada pengajuan menunggu', async (c) => {
    const page = c.page = await as('budi');
    await go(page, search(LUSA, '13:00', '15:00'), 'budi');
    const t = await card(page, 'A2.5').innerText();
    need(t.includes('Sudah dibooking 13.00–15.30 (menunggu persetujuan)') && t.includes('Anda tetap bisa mengajukan; admin unit yang memutuskan.'), 'Kartu A2.5 tidak menawarkan pengajuan bersaing');
    await card(page, 'A2.5').getByRole('link', { name: 'Pilih ruang ini' }).click();
    await page.waitForURL(/\/facility\/booking\/baru/);
    await settle(page);
    await see(page, 'Ada pengajuan lain untuk waktu ini');
    c.shot = await shot(page, 'UI-FAC-47');
    state.budi47 = await submitBooking(page, { title: 'Kuliah tamu RPL', participants: '40' });
    await see(page, 'Booking diajukan');
});

await scenario('UI-FAC-48', 'Prioritas akademik di antrean Sari', async (c) => {
    needState(state.budi47, 'UI-FAC-47');
    const page = c.page = await as('sari');
    await go(page, '/facility/persetujuan', 'sari');
    const budi = await queueItem(page, 'Kuliah tamu RPL').innerText();
    need(budi.includes('Prioritas: akademik') && budi.includes('Bentrok dengan pengajuan lain'), 'Pengajuan Budi tidak ditandai prioritas dan bentrok');
    need((await queueItem(page, 'Seminar Karier BEM').innerText()).includes('Bentrok dengan pengajuan lain'), 'Pengajuan Arif tidak ditandai bentrok');
    const order = await body(page);
    need(order.indexOf('Kuliah tamu RPL') < order.indexOf('Seminar Karier BEM'), 'Pengajuan akademik tidak tampil lebih dulu');
    await queueItem(page, 'Kuliah tamu RPL').scrollIntoViewIfNeeded();
    c.shot = await shot(page, 'UI-FAC-48');
});

await scenario('UI-FAC-49', 'Ruang langsung disetujui tidak bisa bersaing', async (c) => {
    if (SUNDAY_CASE) {
        state.arif49 = needState(state.arif36, 'UI-FAC-36');
        c.notes.push('Hari uji Minggu: pengajuan Arif F2.3 Senin 18.00–19.30 sudah dibuat di UI-FAC-36, jadi dipakai ulang (tidak dibuat ganda).');
    } else {
        const arif = await as('arif');
        await go(arif, form('F2.3', MON, '18:00', '19:30'), 'arif');
        state.arif49 = await submitBooking(arif, { title: 'Rapat koordinasi BEM', kind: 'non_akademik', participants: '15' });
    }
    const page = c.page = await as('rani');
    await go(page, search(MON, '18:00', '19:30'), 'rani');
    const t = await card(page, 'F2.3').innerText();
    need(t.includes('Terpakai') && t.includes('(menunggu persetujuan)'), 'F2.3 tidak menampilkan pengajuan menunggu');
    need((await card(page, 'F2.3').getByRole('link', { name: 'Pilih ruang ini' }).count()) === 0, 'Mahasiswa bisa bersaing di ruang yang langsung disetujui');
    c.shot = await shot(page, 'UI-FAC-49');
});

await scenario('UI-FAC-50', 'Tolak wajib beralasan', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/persetujuan', 'sari');
    await queueItem(page, 'Seminar Karier BEM').getByRole('button', { name: 'Tolak' }).click();
    await settle(page);
    await page.getByRole('button', { name: 'Tolak booking' }).click();
    await settle(page);
    await see(page, 'Alasan wajib diisi saat menolak');
    c.shot = await shot(page, 'UI-FAC-50');
    await page.fill('#reason', 'Ruang dipakai rapat pimpinan.');
    await page.getByRole('button', { name: 'Tolak booking' }).click();
    await settle(page);
    await see(page, 'Booking BK-DEMO-0003 ditolak. Alasan dikirim ke pemesan.');
    need(!(await queueItem(page, 'Kuliah tamu RPL').innerText()).includes('Bentrok dengan pengajuan lain'), 'Tanda bentrok tetap tampil setelah pesaing ditolak');
});

await scenario('UI-FAC-51', 'Setujui tanpa penolakan otomatis', async (c) => {
    needState(state.budi47, 'UI-FAC-47');
    const page = c.page = await as('sari');
    await queueItem(page, 'Kuliah tamu RPL').getByRole('button', { name: 'Setujui' }).click();
    await settle(page);
    await see(page, `Booking ${state.budi47} disetujui. Pemesan sudah diberi tahu.`);
    await notSee(page, 'otomatis ditolak');
    const left = await page.locator('main ul > li').count();
    if (left > 0) c.notes.push(`Antrean tersisa ${left} pengajuan (dari UI-FAC-35 dan 36), bukan 0: data skenario I2 ikut tampil karena dijalankan berurutan.`);
    c.shot = await shot(page, 'UI-FAC-51');
});

await scenario('UI-FAC-52', 'Setujui dengan penolakan otomatis', async (c) => {
    const page = c.page = await as('hendra');
    await go(page, '/facility/persetujuan', 'hendra');
    await queueItem(page, 'Praktikum Pengganti Struktur Data').getByRole('button', { name: 'Setujui' }).click();
    await settle(page);
    await see(page, 'Booking BK-DEMO-0004 disetujui. Pemesan sudah diberi tahu. 1 pengajuan yang bentrok otomatis ditolak.', 'Antrean (0)');
    await page.getByRole('tab', { name: 'Riwayat keputusan' }).click();
    await settle(page);
    await see(page, 'Diputuskan oleh Hendra Kurniawan', 'Alasan: Waktu ini sudah disetujui untuk kegiatan lain.');
    c.shot = await shot(page, 'UI-FAC-52');
});

await scenario('UI-FAC-53', 'Pengajuan kedaluwarsa', async (c) => {
    needState(state.arif49, 'UI-FAC-49');
    const page = c.page = await as('arif');
    sqlUpdate(`update facility.bookings set starts_at = timezone('Asia/Jakarta', now()) - interval '1 minute', ends_at = timezone('Asia/Jakarta', now()) + interval '89 minutes' where code = '${state.arif49}'`);
    await waitSql(`select status from facility.bookings where code = '${state.arif49}'`, (v) => v === 'Kedaluwarsa', 100000, page);
    await go(page, '/facility/booking?tab=riwayat', 'arif');
    await see(page, 'Kedaluwarsa', 'Tidak diputuskan admin sebelum waktu mulai, jadi otomatis kedaluwarsa.');
    c.shot = await shot(page, 'UI-FAC-53');
    await portalHas(page, 'arif', 'Booking kedaluwarsa:');
});

await scenario('UI-FAC-54', 'Notifikasi keputusan ke pemesan', async (c) => {
    const page = c.page = await as('arif');
    await portalHas(page, 'arif', 'Booking ditolak: Seminar Karier BEM');
    await see(page, 'Booking ditolak: Pelatihan Git untuk Pengurus');
    c.shot = await shot(page, 'UI-FAC-54');
    await go(page, '/facility/booking?tab=riwayat', 'arif');
    await see(page, 'Alasan penolakan: Ruang dipakai rapat pimpinan.', 'Alasan penolakan: Waktu ini sudah disetujui');
    const budi = await as('budi');
    await portalHas(budi, 'budi', 'Booking disetujui: Kuliah tamu RPL');
    await see(budi, 'Booking disetujui: Praktikum Pengganti Struktur Data');
    await shot(budi, 'UI-FAC-54b');
});

await scenario('UI-FAC-55', 'Akses antrean dan tampilan 360 px', async (c) => {
    await status(await as('rani'), '/facility/persetujuan');
    await status(await as('joko'), '/facility/persetujuan');
    const page = c.page = await as('hendra');
    await go(page, '/facility/persetujuan?tab=riwayat', 'hendra');
    c.shot = await at360(page, 'UI-FAC-55');
});

await scenario('DB-FAC-01', 'Audit keputusan I3', async (c) => {
    const rows = sql(`select a.action, coalesce(u.name, 'sistem') from facility.audit_logs a left join core.users u on u.id = a.actor_user_id where a.action in ('booking.approve', 'booking.reject', 'booking.auto_reject', 'booking.expire') order by a.id`);
    c.info.push(`Hasil: ${rows.split('\n').join('; ')}`);
    for (const [a, who] of [['booking.reject', 'Sari Wulandari'], ['booking.approve', 'Sari Wulandari'], ['booking.approve', 'Hendra Kurniawan'], ['booking.auto_reject', 'Hendra Kurniawan'], ['booking.expire', 'sistem']]) {
        need(rows.includes(`${a}|${who}`), `Audit ${a} oleh ${who} tidak ada`);
    }
});

// =====================================================================================
// I4 kelola ruang dan hak akses (UI-FAC-56 s.d. 65, DB-FAC-02)
// =====================================================================================
const roomRow = (page, code) => page.locator('tbody tr').filter({ has: page.locator('.kode', { hasText: new RegExp(`^${code.replace('.', '\\.')}$`) }) }).first();

await scenario('UI-FAC-56', 'Kelola ruang unit Sarpras', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/portal', 'sari');
    await NAV(page).getByRole('link', { name: 'Kelola ruang' }).click();
    await page.waitForURL(/kelola-ruang/);
    await settle(page);
    await see(page, 'Kelola ruang dan aturan', 'Ruang milik unit Sarana Prasarana', 'Alasan nonaktif: Renovasi plafon');
    const codes = await page.locator('tbody tr .kode').allInnerTexts();
    need(JSON.stringify(codes) === JSON.stringify(['A2.5', 'C1.2', 'E3.2', 'F1.1', 'F2.3', 'F4.8']), `Daftar ruang tidak sesuai: ${codes.join(', ')}`);
    c.shot = await shot(page, 'UI-FAC-56');
});

await scenario('UI-FAC-57', 'Validasi tambah ruang', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/kelola-ruang', 'sari');
    await page.getByRole('button', { name: 'Tambah ruang' }).click();
    await settle(page);
    await page.fill('#code', 'lab baru');
    await page.fill('#capacity', '0');
    await page.fill('#opensAt', '17:00');
    await page.fill('#closesAt', '07:00');
    await page.fill('#building', '');
    await page.getByRole('button', { name: 'Simpan ruang' }).click();
    await settle(page);
    await see(page, 'Gunakan format kode gedung, lantai, dan nomor ruang', 'Wajib diisi.', 'Isi kapasitas minimal 1 orang.', 'Jam tutup harus setelah jam buka.');
    c.shot = await shot(page, 'UI-FAC-57');
    await page.fill('#code', 'F2.3');
    await page.fill('#name', 'Duplikat');
    await page.fill('#building', 'Gedung F');
    await page.fill('#capacity', '10');
    await page.fill('#opensAt', '07:00');
    await page.fill('#closesAt', '21:00');
    await page.getByRole('button', { name: 'Simpan ruang' }).click();
    await settle(page);
    await see(page, 'Kode F2.3 sudah dipakai ruang lain.');
});

await scenario('UI-FAC-58', 'Tambah ruang F3.7', async (c) => {
    const page = c.page = await as('sari');
    await page.fill('#code', 'F3.7');
    await page.fill('#name', 'Ruang Kelas');
    await page.fill('#type', 'Kelas');
    await page.fill('#capacity', '40');
    await page.fill('#facilities', 'Proyektor, AC');
    await page.getByRole('button', { name: 'Simpan ruang' }).click();
    await settle(page);
    await see(page, 'F3.7 Ruang Kelas ditambahkan dan langsung tampil di pencarian ruang.');
    need((await roomRow(page, 'F3.7').count()) === 1, 'F3.7 tidak muncul di tabel');
    c.shot = await shot(page, 'UI-FAC-58');
    const rani = await as('rani');
    await go(rani, search(MON, '13:00', '15:00'), 'rani');
    const t = await card(rani, 'F3.7').innerText();
    need(t.includes('Lantai 3') && t.includes('Proyektor') && t.includes('AC'), 'Kartu F3.7 di pencarian tidak sesuai');
    await card(rani, 'F3.7').scrollIntoViewIfNeeded();
    await shot(rani, 'UI-FAC-58b');
});

await scenario('UI-FAC-59', 'Ubah aturan F4.8', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/kelola-ruang', 'sari');
    await roomRow(page, 'F4.8').getByRole('button', { name: 'Ubah' }).click();
    await settle(page);
    need(await page.locator('#code').isDisabled(), 'Kode ruang tidak terkunci');
    need((await page.inputValue('#code')) === 'F4.8', 'Kode ruang bukan F4.8');
    await page.fill('#leadDays', '1');
    await page.getByLabel('Perlu persetujuan admin unit').check();
    await page.getByRole('button', { name: 'Simpan perubahan' }).click();
    await settle(page);
    await see(page, 'Perubahan F4.8 disimpan dan berlaku untuk booking baru.');
    const row = await roomRow(page, 'F4.8').innerText();
    need(row.includes('H-1') && row.includes('Perlu'), 'Tabel tidak menampilkan aturan baru');
    c.shot = await shot(page, 'UI-FAC-59');
    const rani = await as('rani');
    await go(rani, form('F4.8', TODAY, '10:00', '11:00'), 'rani');
    await see(rani, 'paling lambat H-1', 'Ajukan booking');
    await shot(rani, 'UI-FAC-59b');
});

await scenario('UI-FAC-60', 'Nonaktifkan F2.3', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/kelola-ruang', 'sari');
    await roomRow(page, 'F2.3').getByRole('button', { name: 'Nonaktifkan' }).click();
    await settle(page);
    const dialog = page.locator('section[role=alertdialog]');
    await see(page, 'booking mendatang akan dibatalkan', 'Belajar kelompok Basis Data');
    await dialog.getByRole('button', { name: 'Nonaktifkan' }).click();
    await settle(page);
    await see(page, 'Alasan wajib diisi');
    c.shot = await shot(page, 'UI-FAC-60');
    await page.fill('#reason', 'Renovasi plafon sampai 30 Nov');
    await dialog.getByRole('button', { name: 'Nonaktifkan' }).click();
    await settle(page);
    await see(page, 'F2.3 dinonaktifkan.', 'booking dibatalkan dan pemesannya sudah diberi tahu.');
    need((await roomRow(page, 'F2.3').innerText()).includes('Nonaktif'), 'F2.3 tidak bertanda Nonaktif');
    await shot(page, 'UI-FAC-60b');
});

await scenario('UI-FAC-61', 'Pemesan terdampak penonaktifan', async (c) => {
    const page = c.page = await as('rani');
    await portalHas(page, 'rani', 'Booking dibatalkan: ruang dinonaktifkan (Belajar kelompok Basis Data)');
    c.shot = await shot(page, 'UI-FAC-61');
    await go(page, '/facility/booking?tab=riwayat', 'rani');
    need((await page.locator('main li').filter({ hasText: 'Belajar kelompok Basis Data' }).first().innerText()).includes('Dibatalkan'), 'Booking tidak Dibatalkan');
    await go(page, search(BESOK, '15:00', '17:00'), 'rani');
    need((await card(page, 'F2.3').innerText()).includes('Ruang nonaktif: Renovasi plafon sampai 30 Nov'), 'Pencarian tidak menampilkan alasan nonaktif');
});

await scenario('UI-FAC-62', 'Aktifkan kembali F2.3', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/kelola-ruang', 'sari');
    await roomRow(page, 'F2.3').getByRole('button', { name: 'Aktifkan' }).click();
    await settle(page);
    await see(page, 'F2.3 aktif kembali dan tampil tersedia di pencarian.');
    c.shot = await shot(page, 'UI-FAC-62');
    const rani = await as('rani');
    await go(rani, search(BESOK, '15:00', '17:00'), 'rani');
    need((await card(rani, 'F2.3').innerText()).includes('Kosong 15.00–17.00'), 'F2.3 tidak kembali tersedia');
});

await scenario('UI-FAC-63', 'Kelola ruang unit Lab', async (c) => {
    const page = c.page = await as('hendra');
    await go(page, '/facility/kelola-ruang', 'hendra');
    const codes = await page.locator('tbody tr .kode').allInnerTexts();
    need(JSON.stringify(codes) === JSON.stringify(['G1.4']), `Hendra melihat ruang selain G1.4: ${codes.join(', ')}`);
    c.shot = await shot(page, 'UI-FAC-63');
});

await scenario('UI-FAC-64', 'Akses kelola dan persetujuan ditolak', async (c) => {
    const rani = c.page = await as('rani');
    await status(rani, '/facility/kelola-ruang');
    c.shot = await shot(rani, 'UI-FAC-64');
    await status(await as('joko'), '/facility/persetujuan');
});

await scenario('UI-FAC-65', 'Kelola ruang di 360 px', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/kelola-ruang', 'sari');
    await at360(page, 'UI-FAC-65b');
    await go(page, '/facility/kelola-ruang', 'sari');
    await roomRow(page, 'F4.8').getByRole('button', { name: 'Ubah' }).click();
    await settle(page);
    c.shot = await at360(page, 'UI-FAC-65');
});

await scenario('DB-FAC-02', 'Audit kelola ruang dan akses', async (c) => {
    const rows = sql(`select a.action, a.object_id, coalesce(u.name, 'sistem'), coalesce(a.old_values->>'lead_days', ''), coalesce(a.new_values->>'lead_days', '') from facility.audit_logs a left join core.users u on u.id = a.actor_user_id where a.action like 'room.%' or a.action in ('booking.cancel_room_inactive', 'access.denied') order by a.id`);
    for (const t of ['room.create|F3.7|Sari Wulandari', 'room.update|F4.8|Sari Wulandari|0|1', 'room.deactivate|F2.3|Sari Wulandari', 'room.activate|F2.3|Sari Wulandari', 'access.denied|facility.manage.index|Rani Putri Lestari', 'access.denied|facility.approvals.index|Joko Susilo']) {
        need(rows.includes(t), `Baris audit tidak ada: ${t}`);
    }
    need(rows.includes('booking.cancel_room_inactive'), 'Audit pembatalan karena ruang nonaktif tidak ada');
    c.info.push(`Jumlah baris: ${rows.split('\n').length}`);
});

// =====================================================================================
// I5a pengingat (UI-FAC-66, 67, DB-FAC-03)
// =====================================================================================
await scenario('UI-FAC-66', 'Pengingat 1 jam sebelum mulai', async (c) => {
    const page = c.page = await as('rani');
    await go(page, form('E3.2', LUSA, '10:00', '12:00'), 'rani');
    state.rem = await submitBooking(page, { title: 'Diskusi tugas akhir', participants: '6' });
    await see(page, 'Booking disetujui');
    sqlUpdate(`update facility.bookings set starts_at = timezone('Asia/Jakarta', now()) + interval '30 minutes', ends_at = timezone('Asia/Jakarta', now()) + interval '90 minutes' where code = '${state.rem}'`);
    await waitSql(`select reminder_sent_at is not null from facility.bookings where code = '${state.rem}'`, (v) => v === 't', 100000, page);
    await portalHas(page, 'rani', 'Pengingat: Diskusi tugas akhir mulai pukul');
    await see(page, 'E3.2');
    c.shot = await shot(page, 'UI-FAC-66');
});

await scenario('UI-FAC-67', 'Pengingat tidak dikirim dua kali', async (c) => {
    needState(state.rem, 'UI-FAC-66');
    const page = c.page = await as('rani');
    await page.waitForTimeout(125000);
    const id = sql(`select id from facility.bookings where code = '${state.rem}'`);
    const n = sql(`select count(*) from portal.notifications where idempotency_key like 'facility:booking-reminder:${id}:%'`);
    need(n === '1', `Pengingat untuk booking ini berjumlah ${n}, bukan 1`);
    await go(page, '/portal', 'rani');
    c.shot = await shot(page, 'UI-FAC-67');
});

await scenario('DB-FAC-03', 'Penanda pengingat direset saat waktu diubah', async (c) => {
    needState(state.rem, 'UI-FAC-66');
    const page = c.page = await as('rani');
    await go(page, '/facility/booking', 'rani');
    const item = page.locator(`#bk-${state.rem}`);
    await item.getByRole('button', { name: 'Ubah waktu' }).click();
    await settle(page);
    await page.fill('#edit-date', BESOK);
    await page.fill('#edit-start', '10:00');
    await page.fill('#edit-end', '12:00');
    await page.getByRole('button', { name: 'Simpan perubahan' }).click();
    await settle(page);
    await see(page, 'Waktu booking diperbarui.');
    const row = sql(`select to_char(starts_at, 'YYYY-MM-DD HH24:MI'), coalesce(reminder_sent_at::text, 'kosong') from facility.bookings where code = '${state.rem}'`);
    need(row === `${BESOK} 10:00|kosong`, `Hasil: ${row}`);
    c.info.push(`Hasil: ${row}`);
    c.shot = await shot(page, 'DB-FAC-03');
});

// =====================================================================================
// I5b verifikasi keamanan (UI-FAC-68 s.d. 73, DB-FAC-04)
// =====================================================================================
await scenario('UI-FAC-68', 'Keamanan masuk ke verifikasi', async (c) => {
    const page = c.page = await as('joko');
    await go(page, '/facility', 'joko');
    need(page.url().includes('/facility/verifikasi'), 'Tidak diarahkan ke Verifikasi booking');
    await see(page, 'Verifikasi booking', 'Pilih ruang');
    need((await navText(page)).includes('Verifikasi booking'), 'Menu Verifikasi booking tidak ada');
    c.shot = await shot(page, 'UI-FAC-68');
});

await scenario('UI-FAC-69', 'Booking sah E3.2 dengan data minimum', async (c) => {
    const page = c.page = await as('joko');
    await page.selectOption('#v-room', 'E3.2');
    await settle(page, 700);
    await see(page, 'Sidang Skripsi: Rekomendasi Mata Kuliah', 'Pemesan Budi Santoso', '09.00–11.00');
    const b = await body(page);
    need(b.includes('Sah') || b.includes('Sedang berlangsung'), 'Tag Sah/Sedang berlangsung tidak ada');
    await notSee(page, 'BK-DEMO-0001', '6 peserta', 'peserta');
    c.shot = await shot(page, 'UI-FAC-69');
});

await scenario('UI-FAC-70', 'Pengajuan menunggu bukan booking sah', async (c) => {
    const arif = await as('arif');
    await go(arif, form('A2.5', TIGA, '13:00', '15:00'), 'arif');
    await submitBooking(arif, { title: 'Pelatihan desain BEM', kind: 'non_akademik', participants: '30' });
    await see(arif, 'Booking diajukan');
    const page = c.page = await as('joko');
    await page.selectOption('#v-room', 'A2.5');
    await settle(page);
    await page.fill('#v-date', TIGA);
    await settle(page, 700);
    await see(page, 'Tidak ada booking sah', 'Tidak ada booking yang disetujui di A2.5');
    await notSee(page, 'Pelatihan desain BEM');
    c.shot = await shot(page, 'UI-FAC-70');
});

await scenario('UI-FAC-71', 'Ruang nonaktif tanpa booking sah', async (c) => {
    const page = c.page = await as('joko');
    need((await page.locator('#v-room option', { hasText: 'C1.2' }).innerText()).includes('(nonaktif)'), 'Pilihan C1.2 tidak bertanda nonaktif');
    await page.selectOption('#v-room', 'C1.2');
    await settle(page, 700);
    await see(page, 'Tidak ada booking sah');
    c.shot = await shot(page, 'UI-FAC-71');
});

await scenario('UI-FAC-72', 'Verifikasi hanya untuk keamanan', async (c) => {
    const page = c.page = await as('rani');
    await status(page, '/facility/verifikasi');
    c.shot = await shot(page, 'UI-FAC-72');
    await status(await as('sari'), '/facility/verifikasi');
});

await scenario('UI-FAC-73', 'Verifikasi di 360 px', async (c) => {
    const page = c.page = await as('joko');
    await go(page, '/facility/verifikasi?ruang=E3.2', 'joko');
    c.shot = await at360(page, 'UI-FAC-73');
});

await scenario('DB-FAC-04', 'Audit pemeriksaan keamanan', async (c) => {
    const rows = sql(`select a.object_id, a.new_values->>'approved_bookings', u.name from facility.audit_logs a join core.users u on u.id = a.actor_user_id where a.action = 'booking.verify_view' order by a.id`);
    for (const t of ['E3.2|1|Joko Susilo', 'A2.5|0|Joko Susilo', 'C1.2|0|Joko Susilo']) need(rows.includes(t), `Baris audit tidak ada: ${t}`);
    const denied = sql(`select count(*) from facility.audit_logs where action = 'access.denied' and object_id = 'facility.verify.index'`);
    need(Number(denied) >= 2, 'Percobaan akses Rani dan Sari tidak tercatat');
    c.info.push(`Pemeriksaan: ${rows.split('\n').join('; ')}`);
});

// =====================================================================================
// I5c laporan kerusakan (UI-FAC-74 s.d. 82, DB-FAC-05)
// =====================================================================================
const PNG = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGBgAAAABQABXvMqGgAAAABJRU5ErkJggg==', 'base64');
const tmp = (name, buf) => { const p = path.join(os.tmpdir(), name); writeFileSync(p, buf); return p; };
const smallPng = tmp('fac-rusak.png', PNG);
const bigPng = tmp('fac-besar.png', Buffer.concat([PNG, Buffer.alloc(6 * 1024 * 1024)]));
const pdf = tmp('fac-dokumen.pdf', Buffer.from('%PDF-1.4\n1 0 obj << >> endobj\ntrailer << >>\n%%EOF\n'));

await scenario('UI-FAC-74', 'Lapor kerusakan dari detail ruang', async (c) => {
    const page = c.page = await as('rani');
    await go(page, '/facility/ruang', 'rani');
    need((await page.getByRole('link', { name: 'Lapor kerusakan' }).count()) >= 1, 'Tombol Lapor kerusakan tidak ada di pencarian');
    await go(page, '/facility/ruang/F2.3', 'rani');
    await page.locator('header').getByRole('link', { name: 'Lapor kerusakan' }).click();
    await page.waitForURL(/\/facility\/kerusakan\?ruang=F2\.3/);
    await settle(page);
    need((await page.inputValue('#roomCode')) === 'F2.3', 'Ruang F2.3 tidak terpilih');
    need((await navText(page)).includes('Lapor kerusakan'), 'Menu Lapor kerusakan tidak ada');
    c.shot = await shot(page, 'UI-FAC-74');
});

await scenario('UI-FAC-75', 'Validasi laporan', async (c) => {
    const page = c.page = await as('rani');
    await page.selectOption('#roomCode', '');
    await page.getByRole('button', { name: 'Kirim laporan' }).click();
    await settle(page);
    await see(page, 'Pilih ruang yang rusak.', 'Jelaskan kerusakannya.');
    await page.selectOption('#roomCode', 'F2.3');
    await page.fill('#description', 'rusak');
    await page.getByRole('button', { name: 'Kirim laporan' }).click();
    await settle(page);
    await see(page, 'Jelaskan kerusakannya minimal 10 karakter');
    c.shot = await shot(page, 'UI-FAC-75');
});

await scenario('UI-FAC-76', 'Validasi berkas foto', async (c) => {
    const page = c.page = await as('rani');
    await page.setInputFiles('#photo', bigPng);
    await uploadDone(page);
    await see(page, 'Foto maksimal 5 MB');
    c.shot = await shot(page, 'UI-FAC-76');
    await page.setInputFiles('#photo', pdf);
    await uploadDone(page);
    await see(page, 'Berkas harus berupa foto JPG, PNG, atau WebP.');
    await shot(page, 'UI-FAC-76b');
});

await scenario('UI-FAC-77', 'Laporan dengan foto terkirim', async (c) => {
    const page = c.page = await as('rani');
    await go(page, '/facility/kerusakan?ruang=F2.3', 'rani');
    await page.fill('#description', 'Proyektor tidak menyala, kabel HDMI putus');
    await page.setInputFiles('#photo', smallPng);
    await uploadDone(page);
    await page.locator('img[alt="Pratinjau foto kerusakan"]').waitFor({ timeout: 30000 });
    await page.getByRole('button', { name: 'Kirim laporan' }).click();
    await settle(page);
    await see(page, 'terkirim ke petugas pemeliharaan.');
    state.dr = (await body(page)).match(/DR-\d{4}/)?.[0];
    need((await body(page)).includes('Baru'), 'Status Baru tidak tampil di Laporan saya');
    c.shot = await shot(page, 'UI-FAC-77');
    await portalHas(page, 'rani', 'Laporan kerusakan diterima');
});

await scenario('UI-FAC-78', 'Antrean perbaikan', async (c) => {
    const page = c.page = await as('agus');
    await go(page, '/facility', 'agus');
    need(page.url().includes('/facility/pemeliharaan'), 'Petugas pemeliharaan tidak diarahkan ke antrean');
    const first = page.locator('main ul > li').first();
    const t = await first.innerText();
    for (const s of ['F2.3', 'Proyektor tidak menyala, kabel HDMI putus', 'Pelapor Rani Putri Lestari', state.dr]) need(t.includes(s), `Kartu teratas tidak memuat "${s}"`);
    const href = await first.getByRole('link', { name: 'Lihat foto' }).getAttribute('href');
    const r = await page.request.get(href);
    need(r.status() === 200 && (r.headers()['content-type'] ?? '').startsWith('image/'), `Foto tidak bisa dibuka (${r.status()})`);
    c.shot = await shot(page, 'UI-FAC-78');
});

await scenario('UI-FAC-79', 'Proses laporan', async (c) => {
    needState(state.dr, 'UI-FAC-77');
    const page = c.page = await as('agus');
    await page.locator('main ul > li').first().getByRole('button', { name: 'Proses' }).click();
    await settle(page);
    await see(page, `Laporan ${state.dr} kini Diproses. Pelapor sudah diberi tahu.`);
    c.shot = await shot(page, 'UI-FAC-79');
    const rani = await as('rani');
    await portalHas(rani, 'rani', `Laporan kerusakan ${state.dr}: Diproses`);
    await go(rani, '/facility/kerusakan', 'rani');
    await see(rani, 'Diproses');
});

await scenario('UI-FAC-80', 'Selesai dan tutup laporan', async (c) => {
    needState(state.dr, 'UI-FAC-77');
    const page = c.page = await as('agus');
    await page.locator('main ul > li').first().getByRole('button', { name: 'Tandai selesai' }).click();
    await settle(page);
    await page.locator('main ul > li').first().getByRole('button', { name: 'Tutup laporan' }).click();
    await settle(page);
    await see(page, 'ditutup dan pindah ke riwayat.', 'Aktif (0)');
    await page.getByRole('tab', { name: 'Riwayat' }).click();
    await settle(page);
    await see(page, 'Ditutup');
    c.shot = await shot(page, 'UI-FAC-80');
    const rani = await as('rani');
    await portalHas(rani, 'rani', `Laporan kerusakan ${state.dr}: Selesai`);
    await go(rani, '/facility/kerusakan', 'rani');
    await see(rani, 'Selesai', 'Ditutup');
});

await scenario('UI-FAC-81', 'Akses laporan dan antrean', async (c) => {
    const page = c.page = await as('wahyu');
    await status(page, '/facility/kerusakan');
    c.shot = await shot(page, 'UI-FAC-81');
    await status(await as('rani'), '/facility/pemeliharaan');
});

await scenario('UI-FAC-82', 'Laporan dan antrean di 360 px', async (c) => {
    const rani = await as('rani');
    await go(rani, '/facility/kerusakan', 'rani');
    await at360(rani, 'UI-FAC-82b');
    const page = c.page = await as('agus');
    await go(page, '/facility/pemeliharaan?tab=riwayat', 'agus');
    c.shot = await at360(page, 'UI-FAC-82');
});

await scenario('DB-FAC-05', 'Riwayat laporan kerusakan', async (c) => {
    needState(state.dr, 'UI-FAC-77');
    const id = Number(state.dr?.slice(3));
    const rows = sql(`select d.status, d.photo_path is not null, d.closed_at is not null, h.status, u.name from facility.damage_reports d join facility.damage_report_histories h on h.damage_report_id = d.id join core.users u on u.id = h.actor_user_id where d.id = ${id} order by h.id`);
    for (const t of ['Selesai|t|t|Baru|Rani Putri Lestari', 'Selesai|t|t|Diproses|Agus Setiawan', 'Selesai|t|t|Selesai|Agus Setiawan']) need(rows.includes(t), `Riwayat tidak sesuai: ${t}`);
    c.info.push(`Hasil: ${rows.split('\n').join('; ')}`);
});

// =====================================================================================
// I5d tautan dari Portal (UI-FAC-83 s.d. 87)
// =====================================================================================
await scenario('UI-FAC-83', 'Tamu dari helpdesk kembali ke formulir', async (c) => {
    const page = c.page = await as('rani');
    await go(page, '/portal', 'rani');
    await page.locator('summary[data-menu="profil"]').click();
    await page.getByRole('button', { name: 'Keluar' }).click();
    await page.waitForURL(/\/login/);
    await page.goto(`${BASE}/facility/booking/baru?ruang=F2.3&asal=helpdesk`);
    await settle(page);
    need(new URL(page.url()).pathname === '/login', 'Tamu tidak diarahkan ke halaman masuk');
    await page.getByRole('link', { name: 'Masuk dengan SSO UB' }).click();
    await page.waitForURL(/\/sso\/dummy/);
    await page.getByRole('button', { name: /Rani Putri Lestari/ }).click();
    await page.waitForURL(/\/facility\/booking\/baru/);
    await settle(page);
    const u = new URL(page.url());
    need(u.searchParams.get('ruang') === 'F2.3' && u.searchParams.get('asal') === 'helpdesk', `Parameter hilang: ${u.search}`);
    await see(page, 'Isi data kegiatan', 'Diarahkan dari helpdesk', 'tidak dibuat tiket helpdesk ganda');
    c.shot = await shot(page, 'UI-FAC-83');
});

await scenario('UI-FAC-84', 'Kode ruang huruf kecil dari tautan', async (c) => {
    const page = c.page = await as('rani');
    await go(page, '/facility/kerusakan?ruang=f2.3&asal=helpdesk', 'rani');
    await see(page, 'Diarahkan dari helpdesk', 'Kerusakan fasilitas ditangani lewat formulir ini');
    c.shot = await shot(page, 'UI-FAC-84');
    const v = await page.inputValue('#roomCode');
    need(v === 'F2.3', `Ruang tidak terpilih untuk kode huruf kecil (nilai pilihan: "${v}")`);
});

await scenario('UI-FAC-85', 'Asal helpdesk diteruskan dari pencarian', async (c) => {
    const page = c.page = await as('rani');
    await go(page, `/facility/ruang?asal=helpdesk&date=${MON}&start=13:00&end=15:00`, 'rani');
    await see(page, 'Diarahkan dari helpdesk', 'Peminjaman ruang ditangani lewat Facility');
    await page.getByRole('link', { name: 'Pilih ruang ini' }).first().click();
    await page.waitForURL(/\/facility\/booking\/baru/);
    await settle(page);
    await see(page, 'Diarahkan dari helpdesk');
    c.shot = await shot(page, 'UI-FAC-85');
});

await scenario('UI-FAC-86', 'Tanpa asal tidak ada banner', async (c) => {
    const page = c.page = await as('rani');
    await go(page, '/facility/booking/baru?ruang=F2.3', 'rani');
    await see(page, 'Isi data kegiatan');
    await notSee(page, 'Diarahkan dari helpdesk');
    c.shot = await shot(page, 'UI-FAC-86');
});

await scenario('UI-FAC-87', 'Pimpinan bukan pelapor', async (c) => {
    const page = c.page = await as('wahyu');
    await status(page, '/facility/kerusakan?ruang=F2.3&asal=helpdesk');
    c.shot = await shot(page, 'UI-FAC-87');
});

// =====================================================================================
// I5e laporan utilisasi (UI-FAC-88 s.d. 96, DB-FAC-06)
// =====================================================================================
await scenario('UI-FAC-88', 'Laporan utilisasi pimpinan', async (c) => {
    const page = c.page = await as('wahyu');
    await go(page, '/facility', 'wahyu');
    need(page.url().includes('/facility/laporan'), 'Pimpinan tidak diarahkan ke laporan');
    await see(page, 'Laporan utilisasi ruang', 'utilisasi', 'Subtotal Sarana Prasarana', 'Subtotal Laboratorium', 'Total');
    await notSee(page, 'Rani Putri Lestari', 'Belajar kelompok', 'Budi Santoso');
    c.shot = await shot(page, 'UI-FAC-88');
});

await scenario('UI-FAC-89', 'Filter unit Laboratorium', async (c) => {
    const page = c.page = await as('wahyu');
    await page.selectOption('#r-unit', 'lab');
    await settle(page, 900);
    await see(page, 'Subtotal Laboratorium');
    await notSee(page, 'Subtotal Sarana Prasarana');
    const codes = await page.locator('tbody .kode').allInnerTexts();
    need(JSON.stringify(codes) === JSON.stringify(['G1.4']), `Ruang tampil: ${codes.join(', ')}`);
    c.shot = await shot(page, 'UI-FAC-89');
});

await scenario('UI-FAC-90', 'Periode tidak valid', async (c) => {
    const page = c.page = await as('wahyu');
    await page.fill('#r-from', addDays(10));
    await settle(page);
    await page.fill('#r-to', addDays(5));
    await settle(page, 900);
    await see(page, 'Tanggal akhir harus sama dengan atau setelah tanggal awal.');
    c.shot = await shot(page, 'UI-FAC-90');
});

const WEEK_FROM = (() => { const d = new Date(MON); d.setDate(d.getDate() + 7); return iso(d); })();
const WEEK_TO = (() => { const d = new Date(MON); d.setDate(d.getDate() + 13); return iso(d); })();

await scenario('UI-FAC-91', 'Angka utilisasi satu minggu', async (c) => {
    const page = c.page = await as('wahyu');
    await go(page, `/facility/laporan?dari=${WEEK_FROM}&sampai=${WEEK_TO}`, 'wahyu');
    const row = (await page.locator('tbody tr').filter({ has: page.locator('.kode', { hasText: /^F2\.3$/ }) }).innerText()).replace(/\s+/g, ' ');
    need(row.includes('98,0') && row.includes('12,5'), `Baris F2.3 tidak menampilkan 98,0 dan 12,5 jam: ${row}`);
    c.info.push(`Periode ${WEEK_FROM} s.d. ${WEEK_TO}; baris F2.3: ${row}`);
    c.shot = await shot(page, 'UI-FAC-91');
});

await scenario('UI-FAC-92', 'Unduh CSV', async (c) => {
    const page = c.page = await as('wahyu');
    const href = await page.getByRole('link', { name: 'Unduh CSV' }).getAttribute('href');
    const r = await page.request.get(href);
    need(r.status() === 200, `Unduhan CSV gagal (${r.status()})`);
    const buf = await r.body();
    writeFileSync(path.join(OUT, 'UI-FAC-92.csv'), buf);
    const csv = buf.toString('utf8');
    need(csv.charCodeAt(0) === 0xfeff, 'CSV tanpa BOM UTF-8');
    const lines = csv.replace(/^﻿/, '').trim().split(/\r?\n/);
    const header = lines.find((l) => l.startsWith('"Kode ruang"') || l.startsWith('Kode ruang'));
    need(header && header.split(';').length === 11, 'Header CSV bukan 11 kolom berpemisah titik koma');
    need(lines.some((l) => l.startsWith('F2.3;') && l.includes(';98,0;12,5;')), 'Baris F2.3 CSV tidak sama dengan tampilan');
    need(lines.some((l) => l.startsWith('Subtotal')) && lines.some((l) => l.startsWith('Total')), 'Subtotal/Total tidak ada di CSV');
    c.notes.push('Isi berkas diperiksa secara program (BOM, 11 kolom, titik koma, desimal koma, baris sama dengan layar); pembukaan langsung di Excel perlu dicek manual. Berkas disimpan sebagai UI-FAC-92.csv.');
    c.shot = await shot(page, 'UI-FAC-92');
});

await scenario('UI-FAC-93', 'Unduh XLSX', async (c) => {
    const page = c.page = await as('wahyu');
    const href = await page.getByRole('link', { name: 'Unduh XLSX' }).getAttribute('href');
    const r = await page.request.get(href);
    need(r.status() === 200, `Unduhan XLSX gagal (${r.status()})`);
    const file = path.join(OUT, 'UI-FAC-93.xlsx');
    writeFileSync(file, await r.body());
    const check = sh('py', ['-I', '-c', [
        'import sys, zipfile, xml.dom.minidom',
        'z = zipfile.ZipFile(sys.argv[1])',
        'assert z.testzip() is None',
        "x = z.read('xl/worksheets/sheet1.xml').decode()",
        'xml.dom.minidom.parseString(x)',
        "print(len(z.namelist()), '<t>F2.3</t>' in x, '<v>98' in x, '<t>Total</t>' in x)",
    ].join('\n'), file]);
    need(check === '5 True True True', `Pemeriksaan XLSX: ${check}`);
    c.notes.push('Arsip ZIP utuh, 5 bagian SpreadsheetML, XML valid, angka tersimpan sebagai angka; pembukaan langsung di Excel perlu dicek manual. Berkas disimpan sebagai UI-FAC-93.xlsx.');
    c.shot = await shot(page, 'UI-FAC-93');
});

await scenario('UI-FAC-94', 'Laporan admin hanya unitnya', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/portal', 'sari');
    await NAV(page).getByRole('link', { name: 'Laporan utilisasi' }).click();
    await page.waitForURL(/\/facility\/laporan/);
    await settle(page);
    await see(page, 'Subtotal Sarana Prasarana');
    await notSee(page, 'Subtotal Laboratorium');
    need((await page.locator('select#r-unit').count()) === 0, 'Admin bisa memilih unit lain');
    c.shot = await shot(page, 'UI-FAC-94');
});

await scenario('UI-FAC-95', 'Akses laporan ditolak', async (c) => {
    const page = c.page = await as('rani');
    await status(page, '/facility/laporan');
    c.shot = await shot(page, 'UI-FAC-95');
    await status(await as('joko'), `/facility/laporan/unduh/csv?dari=${WEEK_FROM}&sampai=${WEEK_TO}`);
});

await scenario('UI-FAC-96', 'Laporan di 360 px', async (c) => {
    const page = c.page = await as('wahyu');
    await go(page, '/facility/laporan', 'wahyu');
    c.shot = await at360(page, 'UI-FAC-96');
});

await scenario('DB-FAC-06', 'Audit unduhan laporan', async (c) => {
    const rows = sql(`select a.new_values->>'format', u.name from facility.audit_logs a join core.users u on u.id = a.actor_user_id where a.action = 'report.export' order by a.id`);
    need(rows.includes('csv|Prof. Wahyu Hidayat') && rows.includes('xlsx|Prof. Wahyu Hidayat'), `Audit unduhan tidak lengkap: ${rows}`);
    c.info.push(`Hasil: ${rows.split('\n').join('; ')}`);
});

// =====================================================================================
// I6 jadwal perawatan (UI-FAC-97 s.d. 105, DB-FAC-07)
// =====================================================================================
async function maintenanceForm(page, { room, note, sd, st, ed, et, weekly = false, until = '' }) {
    if (!(await page.locator('#mt-title').count())) {
        await page.getByRole('button', { name: 'Jadwalkan perawatan' }).click();
        await settle(page);
    }
    await page.selectOption('#roomCode', room);
    await page.fill('#note', note);
    await page.fill('#start', sd);
    await page.fill('#startTime', st);
    await page.fill('#end', ed);
    await page.fill('#endTime', et);
    const box = page.getByLabel('Ulangi setiap minggu');
    if ((await box.isChecked()) !== weekly) await box.setChecked(weekly);
    await settle(page);
    if (weekly) await page.fill('#until', until);
    await settle(page);
}
const mtItem = (page, text) => page.locator('main ul > li').filter({ hasText: text });

await scenario('UI-FAC-97', 'Halaman jadwal perawatan', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/portal', 'sari');
    await NAV(page).getByRole('link', { name: 'Jadwal perawatan' }).click();
    await page.waitForURL(/\/facility\/perawatan/);
    await settle(page);
    await see(page, 'Ruang unit Sarana Prasarana', 'Jadwalkan perawatan');
    // Perawatan contoh seeder "Perbaikan AC" berlaku hari ini 13.00–16.00 WIB; tampil hanya bila belum lewat.
    if (new Date().getHours() < 16) await see(page, 'Perbaikan AC');
    else c.info.push('Dijalankan setelah 16.00, sehingga perawatan contoh "Perbaikan AC" (13.00–16.00) sudah lewat dan tidak diperiksa.');
    c.shot = await shot(page, 'UI-FAC-97');
});

await scenario('UI-FAC-98', 'Jadwalkan perawatan F4.8', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/perawatan', 'sari');
    await maintenanceForm(page, { room: 'F4.8', note: 'Ganti lampu', sd: LUSA, st: '10:00', ed: LUSA, et: '12:00' });
    await page.getByRole('button', { name: 'Simpan jadwal' }).click();
    await settle(page);
    await see(page, 'Perawatan F4.8 dijadwalkan.');
    need((await mtItem(page, 'Ganti lampu').innerText()).includes('Terjadwal'), 'Jadwal tidak bertag Terjadwal');
    c.shot = await shot(page, 'UI-FAC-98');
    const rani = await as('rani');
    await go(rani, search(LUSA, '10:00', '12:00'), 'rani');
    need((await card(rani, 'F4.8').innerText()).includes('Jadwal perawatan: Ganti lampu (10.00–12.00)'), 'Pencarian tidak menandai perawatan');
    await card(rani, 'F4.8').scrollIntoViewIfNeeded();
    await shot(rani, 'UI-FAC-98b');
});

await scenario('UI-FAC-99', 'Validasi jadwal perawatan', async (c) => {
    const page = c.page = await as('sari');
    await maintenanceForm(page, { room: 'F4.8', note: 'Cek kabel', sd: LUSA, st: '12:00', ed: LUSA, et: '10:00' });
    await page.getByRole('button', { name: 'Simpan jadwal' }).click();
    await settle(page);
    await see(page, 'Waktu selesai harus setelah waktu mulai.');
    await maintenanceForm(page, { room: 'F4.8', note: 'Cek kabel', sd: LUSA, st: '13:00', ed: LUSA, et: '14:00', weekly: true, until: '' });
    await page.getByRole('button', { name: 'Simpan jadwal' }).click();
    await settle(page);
    await see(page, 'Isi tanggal akhir pengulangan');
    await maintenanceForm(page, { room: 'F4.8', note: 'Cek kabel', sd: LUSA, st: '11:00', ed: LUSA, et: '13:00' });
    await page.getByRole('button', { name: 'Simpan jadwal' }).click();
    await settle(page);
    await see(page, 'Sudah ada perawatan di F4.8', 'Ganti lampu');
    c.shot = await shot(page, 'UI-FAC-99');
    await page.getByRole('button', { name: 'Batal', exact: true }).click();
    await settle(page);
});

await scenario('UI-FAC-100', 'Bentrok dengan booking dikonfirmasi', async (c) => {
    const rani = await as('rani');
    await go(rani, form('E3.2', TIGA, '13:00', '15:00'), 'rani');
    state.rapat = await submitBooking(rani, { title: 'Rapat himpunan', participants: '10' });
    await see(rani, 'Booking disetujui');
    const page = c.page = await as('sari');
    await go(page, '/facility/perawatan', 'sari');
    await maintenanceForm(page, { room: 'E3.2', note: 'Servis proyektor', sd: TIGA, st: '12:00', ed: TIGA, et: '16:00' });
    await page.getByRole('button', { name: 'Simpan jadwal' }).click();
    await settle(page);
    await see(page, '1 booking bentrok dengan jadwal ini', 'Rapat himpunan', 'Simpan dan batalkan 1 booking terdampak');
    c.shot = await shot(page, 'UI-FAC-100');
    await page.getByRole('button', { name: 'Simpan dan batalkan 1 booking terdampak' }).click();
    await settle(page);
    await see(page, 'Perawatan E3.2 dijadwalkan. 1 booking dibatalkan dan pemesannya sudah diberi tahu.');
    await shot(page, 'UI-FAC-100b');
});

await scenario('UI-FAC-101', 'Pemesan terdampak perawatan', async (c) => {
    needState(state.rapat, 'UI-FAC-100');
    const page = c.page = await as('rani');
    await portalHas(page, 'rani', 'Booking dibatalkan: ruang dijadwalkan perawatan (Rapat himpunan)');
    await see(page, 'Servis proyektor');
    c.shot = await shot(page, 'UI-FAC-101');
    await go(page, `/facility/booking?booking=${state.rapat}`, 'rani');
    need((await page.locator(`#bk-${state.rapat}`).innerText()).includes('Dibatalkan'), 'Booking tidak Dibatalkan');
});

await scenario('UI-FAC-102', 'Perawatan mingguan dan pembatalan', async (c) => {
    const page = c.page = await as('hendra');
    await go(page, '/facility/perawatan', 'hendra');
    await maintenanceForm(page, { room: 'G1.4', note: 'Pembersihan PC', sd: addDays(7), st: '10:00', ed: addDays(7), et: '12:00', weekly: true, until: addDays(28) });
    await page.getByRole('button', { name: 'Simpan jadwal' }).click();
    await settle(page);
    await see(page, '(4 kejadian mingguan)');
    need((await mtItem(page, 'Pembersihan PC').count()) === 4, 'Jumlah kejadian bukan 4');
    need((await mtItem(page, 'Pembersihan PC').first().innerText()).includes('Mingguan sampai'), 'Keterangan pengulangan tidak tampil');
    c.shot = await shot(page, 'UI-FAC-102');
    await mtItem(page, 'Pembersihan PC').nth(0).getByRole('button', { name: 'Batalkan', exact: true }).click();
    await settle(page);
    await see(page, '1 jadwal perawatan dibatalkan.');
    await mtItem(page, 'Pembersihan PC').nth(1).getByRole('button', { name: 'Batalkan seri ini dan seterusnya' }).click();
    await settle(page);
    await see(page, '2 jadwal perawatan dibatalkan.');
    need((await mtItem(page, 'Pembersihan PC').count()) === 1, 'Sisa kejadian bukan 1');
    const left = await mtItem(page, 'Pembersihan PC').first().innerText();
    const d = new Date(addDays(14));
    need(left.includes(`${d.getDate()} `), `Kejadian yang tersisa bukan minggu kedua: ${left}`);
    await shot(page, 'UI-FAC-102b');
});

await scenario('UI-FAC-103', 'Akhiri perawatan sekarang', async (c) => {
    sqlUpdate(`update facility.maintenance_schedules set starts_at = timezone('Asia/Jakarta', now()) - interval '10 minutes', ends_at = timezone('Asia/Jakarta', now()) + interval '2 hours' where note = 'Ganti lampu'`);
    const page = c.page = await as('sari');
    await go(page, '/facility/perawatan', 'sari');
    const item = mtItem(page, 'Ganti lampu');
    need((await item.innerText()).includes('Berlangsung'), 'Perawatan tidak bertag Berlangsung');
    await shot(page, 'UI-FAC-103b');
    await item.getByRole('button', { name: 'Akhiri sekarang' }).click();
    await settle(page);
    await see(page, 'Perawatan F4.8 diakhiri. Ruang langsung tersedia kembali.');
    await page.getByRole('tab', { name: 'Riwayat' }).click();
    await settle(page);
    await see(page, 'Ganti lampu');
    c.shot = await shot(page, 'UI-FAC-103');
    // "Jam berikutnya" (buku uji): mulai dari jam penuh setelah perawatan diakhiri, agar rentang pencarian
    // tidak mencakup menit sebelum diakhiri.
    const next = Math.min(new Date().getHours() + 1, 22);
    const s = `${String(next).padStart(2, '0')}:00`;
    const e = `${String(next).padStart(2, '0')}:59`;
    const rani = await as('rani');
    await go(rani, search(TODAY, s, e), 'rani');
    need(!(await card(rani, 'F4.8').innerText()).includes('Ganti lampu'), 'F4.8 masih bertanda perawatan Ganti lampu');
});

await scenario('UI-FAC-104', 'Petugas pemeliharaan bukan admin perawatan', async (c) => {
    const page = c.page = await as('agus');
    await status(page, '/facility/perawatan');
    c.shot = await shot(page, 'UI-FAC-104');
    await go(page, '/facility/pemeliharaan', 'agus');
    need(!(await navText(page)).includes('Jadwal perawatan'), 'Menu Jadwal perawatan tampil untuk petugas pemeliharaan');
});

await scenario('UI-FAC-105', 'Formulir perawatan di 360 px', async (c) => {
    const page = c.page = await as('sari');
    await go(page, '/facility/perawatan', 'sari');
    await page.getByRole('button', { name: 'Jadwalkan perawatan' }).click();
    await settle(page);
    c.shot = await at360(page, 'UI-FAC-105');
});

await scenario('DB-FAC-07', 'Audit jadwal perawatan', async (c) => {
    const rows = sql(`select a.action, coalesce(u.name, 'sistem') from facility.audit_logs a left join core.users u on u.id = a.actor_user_id where a.action like 'maintenance.%' or a.action = 'booking.cancel_maintenance' order by a.id`);
    const count = (t) => rows.split('\n').filter((l) => l === t).length;
    need(count('maintenance.create|Sari Wulandari') === 2, `maintenance.create oleh Sari: ${count('maintenance.create|Sari Wulandari')}`);
    need(count('maintenance.create|Hendra Kurniawan') === 4, `maintenance.create oleh Hendra: ${count('maintenance.create|Hendra Kurniawan')}`);
    need(count('booking.cancel_maintenance|Sari Wulandari') === 1, 'booking.cancel_maintenance tidak tepat satu');
    need(count('maintenance.cancel|Hendra Kurniawan') === 3, 'maintenance.cancel tidak tiga');
    need(count('maintenance.finish|Sari Wulandari') === 1, 'maintenance.finish tidak ada');
    c.info.push(`Jumlah baris: ${rows.split('\n').length}`);
});

// ---------- ringkasan ----------
await stop();
const tally = results.reduce((a, r) => ({ ...a, [r.status]: (a[r.status] ?? 0) + 1 }), {});
console.log('\nRingkasan:', JSON.stringify(tally));
for (const r of results.filter((x) => x.status === 'Gagal')) console.log(`GAGAL ${r.id}: ${r.notes.join(' | ')}`);
