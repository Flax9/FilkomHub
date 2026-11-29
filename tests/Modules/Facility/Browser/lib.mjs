// Pembantu uji antarmuka otomatis FAC (Playwright). Dipakai uji-antarmuka.mjs.
import { chromium } from 'playwright';
import { spawnSync } from 'node:child_process';
import { readdirSync, mkdirSync, writeFileSync, existsSync } from 'node:fs';
import path from 'node:path';

process.env.TZ = 'Asia/Jakarta';

export const BASE = process.env.FAC_BASE_URL ?? 'http://localhost:8080';
export const REPO = path.resolve(import.meta.dirname, '..', '..', '..', '..');
export const OUT = path.join(REPO, 'docs', 'fac', 'bukti-uji');
mkdirSync(OUT, { recursive: true });

export const USERS = {
    rani: 'Rani Putri Lestari',
    budi: 'Budi Santoso',
    arif: 'Arif Nugroho',
    sari: 'Sari Wulandari',
    hendra: 'Hendra Kurniawan',
    yoga: 'Yoga Pratama',
    joko: 'Joko Susilo',
    agus: 'Agus Setiawan',
    wahyu: 'Prof. Wahyu Hidayat',
};

// ---------- tanggal (WIB) ----------
const pad = (n) => String(n).padStart(2, '0');
export const iso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
export const today = (() => { const d = new Date(); d.setHours(0, 0, 0, 0); return d; })();
export const addDays = (n) => { const d = new Date(today); d.setDate(d.getDate() + n); return iso(d); };
export const nextMonday = () => { const d = new Date(today); do { d.setDate(d.getDate() + 1); } while (d.getDay() !== 1); return iso(d); };
export const isWeekday = (n) => { const d = new Date(today); d.setDate(d.getDate() + n); return d.getDay() >= 1 && d.getDay() <= 5; };

// ---------- perintah sistem ----------
export function sh(cmd, args, opts = {}) {
    const r = spawnSync(cmd, args, { cwd: REPO, encoding: 'utf8', ...opts });
    if (r.status !== 0 && !opts.allowFail) {
        throw new Error(`${cmd} ${args.join(' ')} gagal: ${(r.stderr || r.stdout || '').trim().slice(0, 400)}`);
    }
    return (r.stdout || '').trim();
}
export const sql = (q) => sh('docker', ['compose', 'exec', '-T', 'postgres', 'psql', '-U', 'filkomhub', '-d', 'filkomhub', '-tA', '-F', '|', '-c', q]);
export const artisan = (...a) => sh('docker', ['compose', 'exec', '-T', 'app', 'php', 'artisan', ...a]);

// ---------- browser ----------
let browser;
const sessions = new Map();

export async function start() {
    const base = path.join(process.env.LOCALAPPDATA, 'ms-playwright');
    const rev = readdirSync(base).filter((d) => /^chromium-\d+$/.test(d)).sort().pop();
    const exe = path.join(base, rev, readdirSync(path.join(base, rev)).find((d) => d.startsWith('chrome-win')), 'chrome.exe');
    browser = await chromium.launch({ executablePath: exe });
}
export async function stop() { await browser?.close(); }

export async function settle(page, ms = 300) {
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.waitForTimeout(ms);
}

async function loginOn(page, name) {
    await page.goto(`${BASE}/sso/dummy`);
    await page.getByRole('button', { name: new RegExp(name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')) }).click();
    await page.waitForURL((u) => !u.pathname.startsWith('/sso') && !u.pathname.startsWith('/login'), { timeout: 15000 });
    await settle(page);
}

/** Halaman milik pengguna (sesi tersendiri per pengguna). */
export async function as(key) {
    if (!sessions.has(key)) {
        const context = await browser.newContext({ viewport: { width: 1280, height: 860 }, locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
        const page = await context.newPage();
        await loginOn(page, USERS[key]);
        sessions.set(key, page);
    }
    return sessions.get(key);
}

/** Halaman tamu baru (belum masuk). */
export async function guest() {
    const context = await browser.newContext({ viewport: { width: 1280, height: 860 }, locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
    return context.newPage();
}

/** Buka path; bila sesi habis (diarahkan ke login), masuk ulang lalu buka lagi. */
export async function go(page, p, key = null) {
    const resp = await page.goto(`${BASE}${p}`);
    await settle(page);
    if (key && new URL(page.url()).pathname === '/login') {
        await loginOn(page, USERS[key]);
        return go(page, p);
    }
    return resp;
}

export async function body(page) {
    return (await page.locator('body').innerText()).replace(/\s+/g, ' ');
}

export async function see(page, ...texts) {
    for (const t of texts) {
        const deadline = Date.now() + 9000;
        for (;;) {
            if ((await body(page)).includes(t)) break;
            if (Date.now() > deadline) throw new Error(`Tidak menemukan teks: "${t}"`);
            await page.waitForTimeout(300);
        }
    }
}

/** Teks tidak (lagi) tampil; menunggu sampai 9 detik agar respons Livewire sempat tiba. */
export async function notSee(page, ...texts) {
    const deadline = Date.now() + 9000;
    for (;;) {
        const b = await body(page);
        const left = texts.find((t) => b.includes(t));
        if (left === undefined) return;
        if (Date.now() > deadline) throw new Error(`Teks seharusnya tidak tampil: "${left}"`);
        await page.waitForTimeout(300);
    }
}

/** Skenario tidak bisa dijalankan karena data dari skenario sebelumnya tidak ada. */
export class Blocked extends Error {}
export function needState(value, fromId) {
    if (value === undefined || value === null || value === '') throw new Blocked(`Diblokir: data dari ${fromId} tidak ada`);
    return value;
}

/** Jalankan UPDATE dan pastikan tepat n baris berubah. */
export function sqlUpdate(q, n = 1) {
    const r = sql(q);
    need(r === `UPDATE ${n}`, `UPDATE seharusnya mengubah ${n} baris, hasil: ${r || 'kosong'}`);
}

export function need(cond, msg) { if (!cond) throw new Error(msg); }

/** Kartu ruang (li) yang memuat papan kode ruang. */
export function card(page, code) {
    return page.locator('li').filter({ has: page.locator('.plate b', { hasText: new RegExp(`^${code.replace('.', '\\.')}$`) }) }).first();
}

export async function shot(page, id) {
    const file = `${id}.jpg`;
    await page.screenshot({ path: path.join(OUT, file), type: 'jpeg', quality: 55 });
    return file;
}

/** Periksa tidak ada gulir horizontal di lebar 360 px, lalu kembalikan ukuran desktop. */
export async function at360(page, id, check = async () => {}) {
    await page.setViewportSize({ width: 360, height: 760 });
    await settle(page, 500);
    const sw = await page.evaluate(() => document.documentElement.scrollWidth);
    await check();
    const file = await shot(page, id);
    await page.setViewportSize({ width: 1280, height: 860 });
    need(sw <= 362, `Ada gulir horizontal di 360 px (lebar dokumen ${sw}px)`);
    return file;
}

/** Tunggu sampai kondisi SQL terpenuhi (mis. pekerjaan penjadwal atau antrean). */
export async function waitSql(q, pred, timeoutMs, page) {
    const deadline = Date.now() + timeoutMs;
    for (;;) {
        const v = sql(q);
        if (pred(v)) return v;
        if (Date.now() > deadline) throw new Error(`Waktu habis menunggu kondisi database (nilai terakhir: ${v || 'kosong'})`);
        await page.waitForTimeout(3000);
    }
}

// ---------- pencatatan hasil ----------
export const results = [];

export async function scenario(id, title, fn) {
    const started = Date.now();
    // notes = penyimpangan dari buku uji (menjadi "Lulus dengan catatan"); info = keterangan hasil saja.
    const ctx = { page: null, notes: [], info: [], shot: null };
    try {
        await fn(ctx);
        const status = ctx.notes.length ? 'Lulus dengan catatan' : 'Lulus';
        results.push({ id, title, status, notes: ctx.notes, info: ctx.info, shot: ctx.shot });
        console.log(`[${status}] ${id} ${title} (${((Date.now() - started) / 1000).toFixed(1)} s)`);
    } catch (e) {
        if (ctx.page && !ctx.shot) {
            try { ctx.shot = await shot(ctx.page, id); } catch { /* abaikan */ }
        }
        const status = e instanceof Blocked ? 'Diblokir' : 'Gagal';
        results.push({ id, title, status, notes: [...ctx.notes, e.message.split('\n')[0]], info: ctx.info, shot: ctx.shot });
        console.log(`[${status.toUpperCase()}] ${id} ${title}: ${e.message.split('\n')[0]}`);
    }
    writeFileSync(path.join(OUT, 'hasil.json'), JSON.stringify({ dijalankan: new Date().toISOString(), hasil: results }, null, 2));
}

export { existsSync };
