// Design tokens FilkomHub (Tahap 4, Bagian F.3). Dipindah dari prototype/tailwind.config.js;
// hanya "content" yang disesuaikan dengan struktur Laravel.
//
// Alasan keputusan (antislop R-31):
// - Biru tua UB sebagai satu-satunya warna inti: identitas Universitas Brawijaya (brief Bagian A §10).
// - Amber sebagai satu aksen bermakna "perlu perhatian": jumlah notifikasi belum dibaca, pengumuman Wajib, cincin fokus.
// - ok/warn/bad/info/idle hanya untuk status (badge), tidak untuk dekorasi.
// - Plus Jakarta Sans untuk judul dan isi: huruf buatan Indonesia (Tokotype, untuk identitas kota Jakarta),
//   nyaman untuk teks berbahasa Indonesia dan punya angka tabular untuk tabel SKS, jam, dan kode.
// - Radius 3 tingkat: 6 px label, 8 px kontrol, 12 px kartu/modal; tidak ada elemen pil.
// - Semua pasangan teks/latar >= 4.5:1 (WCAG 2.1 AA).
/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/views/**/*.blade.php',
    './resources/js/**/*.js',
    './app/Modules/**/resources/views/**/*.blade.php',
    './app/Modules/**/Presentation/**/*.php',
    './app/Shared/Ui/**/*.php',
    './storage/framework/views/*.php',
    './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          50: '#eef3fb', 100: '#d9e4f5', 200: '#b3c8eb', 500: '#2f5fb3',
          600: '#1f4c9a', 700: '#163a78', 800: '#102c5c', 900: '#0b1f42',
        },
        ink: { DEFAULT: '#0f1c33', soft: '#4a5872', mute: '#5f6b82' },
        line: '#dbe2ee',
        ground: '#f3f6fb',
        warn: { bg: '#fff4e0', fg: '#8a4b00', line: '#f6c77a', solid: '#d97706' },
        ok: { bg: '#e5f6ec', fg: '#13653a', line: '#9fd8b6' },
        bad: { bg: '#fdeaea', fg: '#a61b1b', line: '#f0a8a8' },
        info: { bg: '#e8f0fd', fg: '#1a4a9c', line: '#a9c3f0' },
        idle: { bg: '#eef1f5', fg: '#475266', line: '#c9d1dd' },
      },
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'system-ui', 'Segoe UI', 'Roboto', 'sans-serif'],
        display: ['"Plus Jakarta Sans"', 'system-ui', 'Segoe UI', 'sans-serif'],
        mono: ['ui-monospace', 'Cascadia Mono', 'Consolas', 'monospace'],
      },
      borderRadius: { label: '6px', card: '12px', ctl: '8px' },
      boxShadow: { pop: '0 12px 32px -8px rgba(11,31,66,.28)' },
    },
  },
};
