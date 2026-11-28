// Design tokens FilkomHub, dipindah dari prototype Tahap 4 revisi 3 (docs/prototype-revisi3).
// - Biru tua UB satu-satunya warna inti; amber/oranye FILKOM hanya untuk "perlu perhatian".
// - ok/warn/bad/info/idle hanya untuk status. Radius 3 tingkat: label 6, kontrol 8, kartu 12.
// - Semua pasangan teks/latar >= 4.5:1 (WCAG 2.1 AA).
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './app/Modules/**/resources/views/**/*.blade.php',
        './app/Modules/**/Livewire/**/*.php',
        './app/Core/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#eef3fb', 100: '#d9e4f5', 200: '#b3c8eb', 500: '#2f5fb3',
                    600: '#1f4c9a', 700: '#163a78', 800: '#002647', 900: '#0b1f42',
                },
                ink: { DEFAULT: '#0f1c33', soft: '#4a5872', mute: '#5f6b82' },
                line: '#dbe2ee',
                ground: '#f3f6fb',
                canvas: '#e9eff6',
                warn: { bg: '#fff4e0', fg: '#8a4b00', line: '#f6c77a', solid: '#ec831e', ring: '#c76a0e' },
                ok: { bg: '#e5f6ec', fg: '#13653a', line: '#9fd8b6' },
                bad: { bg: '#fdeaea', fg: '#a61b1b', line: '#f0a8a8' },
                info: { bg: '#e8f0fd', fg: '#1a4a9c', line: '#a9c3f0' },
                idle: { bg: '#eef1f5', fg: '#475266', line: '#c9d1dd' },
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'system-ui', 'Segoe UI', 'Roboto', 'sans-serif'],
                display: ['"Bricolage Grotesque"', '"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                mono: ['ui-monospace', 'Cascadia Mono', 'Consolas', 'monospace'],
            },
            borderRadius: { label: '6px', card: '12px', ctl: '8px' },
            boxShadow: { pop: '0 12px 32px -8px rgba(11,31,66,.28)' },
        },
    },
    plugins: [],
};
