// Design tokens FilkomHub (Tahap 4). File ini dipindah apa adanya ke proyek Laravel di Tahap 5.
// Build CSS: npx tailwindcss@3.4.17 -c tailwind.config.js -i assets/src.css -o assets/app.css --minify
//
// Alasan keputusan (antislop R-31):
// - Biru tua UB sebagai satu-satunya warna inti: identitas Universitas Brawijaya (brief Bagian A §10).
// - Amber sebagai satu aksen bermakna "perlu perhatian": jumlah notifikasi belum dibaca, pengumuman Wajib, cincin fokus.
// - ok/warn/bad/info/idle hanya untuk status (badge), tidak untuk dekorasi.
// - Plus Jakarta Sans untuk judul dan isi: huruf buatan Indonesia (Tokotype, untuk identitas kota Jakarta),
//   nyaman untuk teks berbahasa Indonesia dan punya angka tabular untuk tabel SKS, jam, dan kode.
// - Radius 3 tingkat: 6 px label, 8 px kontrol, 12 px kartu/modal; tidak ada elemen pil.
// - Semua pasangan teks/latar >= 4.5:1 (WCAG 2.1 AA).
module.exports = {
  content: ['./index.html', './assets/**/*.js'],
  theme: {
    extend: {
      colors: {
        brand: {
          50: '#eef3fb', 100: '#d9e4f5', 200: '#b3c8eb', 500: '#2f5fb3',
          600: '#1f4c9a', 700: '#163a78', 800: '#002647', 900: '#0b1f42', // 800 = navy header filkom.ub.ac.id
        },
        ink: { DEFAULT: '#0f1c33', soft: '#4a5872', mute: '#5f6b82' },
        line: '#dbe2ee',
        ground: '#f3f6fb',
        canvas: '#e9eff6', // latar aplikasi revisi 2; ink-mute 4,64:1
        warn: { bg: '#fff4e0', fg: '#8a4b00', line: '#f6c77a', solid: '#ec831e', ring: '#c76a0e' }, // solid = oranye FILKOM; ring >= 3:1 di putih
        ok: { bg: '#e5f6ec', fg: '#13653a', line: '#9fd8b6' },
        bad: { bg: '#fdeaea', fg: '#a61b1b', line: '#f0a8a8' },
        info: { bg: '#e8f0fd', fg: '#1a4a9c', line: '#a9c3f0' },
        idle: { bg: '#eef1f5', fg: '#475266', line: '#c9d1dd' },
      },
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'system-ui', 'Segoe UI', 'Roboto', 'sans-serif'],
        display: ['"Bricolage Grotesque"', '"Plus Jakarta Sans"', 'system-ui', 'sans-serif'], // revisi 3: judul & angka
        mono: ['ui-monospace', 'Cascadia Mono', 'Consolas', 'monospace'],
      },
      borderRadius: { label: '6px', card: '12px', ctl: '8px' },
      boxShadow: { pop: '0 12px 32px -8px rgba(11,31,66,.28)' },
    },
  },
};
