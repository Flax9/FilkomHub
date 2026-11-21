// Data dummy prototype FilkomHub. Nama koleksi mengikuti tabel ERD Tahap 3
// (schema auth, portal, facility, advisor). Semua nama orang, ruang, dan angka fiktif.
// Data hanya hidup di memori: muat ulang halaman = kembali ke kondisi awal.

const NOW = new Date('2026-11-23T09:00:00'); // Senin, 23 November 2026, 09.00 WIB

const DB = {
  // ---------- auth ----------
  units: {
    'LAY-01': 'Layanan Akademik',
    'LAY-02': 'Kemahasiswaan',
    'LAY-03': 'Keuangan',
    'LAY-04': 'Umum dan Sarana Prasarana',
    'LAY-05': 'PSIK (Teknologi Informasi)',
    'LAY-06': 'Laboratorium',
    'LAY-07': 'Unit Layanan Terpadu (ULT)',
  },
  users: {
    'u-rani':  { name: 'Rani Pramesti', short: 'Rani', persona: 'Mahasiswa', detail: 'Teknik Informatika · 2023', nim: '235150200111042', prodi: 'Teknik Informatika', angkatan: 2023, roles: ['mahasiswa'], pa: 'u-budi' },
    'u-arif':  { name: 'Arif Nugroho', short: 'Arif', persona: 'Pengurus LO/LSO', detail: 'BEM FILKOM · Sistem Informasi 2022', prodi: 'Sistem Informasi', angkatan: 2022, roles: ['mahasiswa', 'lolso'], org: 'BEM FILKOM' },
    'u-budi':  { name: 'Dr. Budi Santoso, M.Kom.', short: 'Pak Budi', persona: 'Dosen PA', detail: 'Departemen Teknik Informatika', roles: ['dosen', 'dosen_pa'] },
    'u-sari':  { name: 'Sari Wulandari', short: 'Sari', persona: 'Admin Sarana Prasarana', detail: 'Unit Umum dan Sarana Prasarana', roles: ['admin_fac', 'petugas'], unit: 'LAY-04', facUnit: 'Sarpras' },
    'u-dimas': { name: 'Dimas Prakoso', short: 'Dimas', persona: 'Petugas Layanan Akademik', detail: 'Unit Layanan Akademik (LAY-01)', roles: ['petugas'], unit: 'LAY-01' },
    'u-humas': { name: 'Tim Humas FILKOM', short: 'Humas', persona: 'Humas (Penerbit)', detail: 'Lingkup: seluruh FILKOM', roles: ['penerbit', 'humas'] },
    'u-yoga':  { name: 'Yoga Pratama', short: 'Yoga', persona: 'Admin Portal', detail: 'PSIK FILKOM', roles: ['admin_portal'] },
    'u-lestari': { name: 'Lestari Handayani', short: 'Lestari', persona: 'Staf Akademik', detail: 'Bagian Akademik FILKOM', roles: ['staf_akademik'] },
  },

  // ---------- facility ----------
  rooms: [
    { id: 'F2.3', name: 'Ruang Kelas F2.3', type: 'Kelas', building: 'Gedung F', cap: 48, facilities: ['Proyektor', 'AC', 'Papan tulis'], unit: 'Sarpras', open: '07:00', close: '21:00', maxHours: 4, leadDays: 0, approval: false, active: true },
    { id: 'F4.8', name: 'Ruang Diskusi F4.8', type: 'Diskusi', building: 'Gedung F', cap: 10, facilities: ['TV', 'AC'], unit: 'Sarpras', open: '07:00', close: '21:00', maxHours: 3, leadDays: 0, approval: false, active: true },
    { id: 'A2.5', name: 'Ruang Seminar A2.5', type: 'Seminar', building: 'Gedung A', cap: 80, facilities: ['Proyektor', 'Sound system', 'AC'], unit: 'Sarpras', open: '07:00', close: '21:00', maxHours: 6, leadDays: 1, approval: true, active: true },
    { id: 'E3.2', name: 'Ruang Sidang E3.2', type: 'Sidang', building: 'Gedung E', cap: 16, facilities: ['TV', 'AC', 'Kamera konferensi'], unit: 'Sarpras', open: '07:00', close: '17:00', maxHours: 3, leadDays: 0, approval: false, active: true },
    { id: 'G1.4', name: 'Lab Pemrograman G1.4', type: 'Laboratorium', building: 'Gedung G', cap: 36, facilities: ['PC', 'Proyektor', 'AC'], unit: 'Lab', open: '07:00', close: '17:00', maxHours: 4, leadDays: 2, approval: true, active: true },
    { id: 'F1.1', name: 'Aula Gedung F', type: 'Aula', building: 'Gedung F', cap: 220, facilities: ['Proyektor', 'Sound system', 'Panggung', 'AC'], unit: 'Sarpras', open: '07:00', close: '22:00', maxHours: 8, leadDays: 2, approval: true, active: true },
    { id: 'C1.2', name: 'Ruang Kelas C1.2', type: 'Kelas', building: 'Gedung C', cap: 40, facilities: ['Proyektor', 'AC'], unit: 'Sarpras', open: '07:00', close: '21:00', maxHours: 4, leadDays: 0, approval: false, active: false, inactiveReason: 'Renovasi plafon sampai 30 Nov 2026' },
  ],
  facUnits: { Sarpras: 'Umum dan Sarana Prasarana', Lab: 'Laboratorium' },
  // jadwal kuliah tersinkron dari Sistem Akademik (berulang per hari; 1 = Senin)
  class_schedules: [
    { room: 'F2.3', day: 1, start: '10:00', end: '12:30', course: 'Pemrograman Lanjut (TI-B)' },
    { room: 'F2.3', day: 2, start: '07:00', end: '09:30', course: 'Basis Data (TI-A)' },
    { room: 'G1.4', day: 1, start: '07:00', end: '09:30', course: 'Praktikum Algoritma (TI-C)' },
    { room: 'G1.4', day: 1, start: '13:00', end: '15:30', course: 'Praktikum Pemrograman Web (SI-A)' },
    { room: 'A2.5', day: 3, start: '09:30', end: '12:00', course: 'Kuliah Umum Etika Profesi' },
  ],
  maintenance_schedules: [
    { room: 'F4.8', date: '2026-11-23', start: '13:00', end: '16:00', note: 'Perbaikan AC' },
  ],
  bookings: [
    { id: 'BK-2611-0141', room: 'E3.2', user: 'u-budi', title: 'Sidang Skripsi: Rekomendasi Mata Kuliah', kind: 'Akademik', date: '2026-11-23', start: '09:00', end: '11:00', people: 6, pic: 'Dr. Budi Santoso', status: 'Disetujui', createdAt: '2026-11-18T10:00' },
    { id: 'BK-2611-0152', room: 'A2.5', user: 'u-arif', title: 'Seminar Karier BEM: Software Engineer di Industri', kind: 'Non-akademik', date: '2026-11-25', start: '13:00', end: '15:30', people: 70, pic: 'Arif Nugroho', status: 'Diajukan', createdAt: '2026-11-21T14:20' },
    { id: 'BK-2611-0155', room: 'G1.4', user: 'u-budi', title: 'Praktikum Pengganti Struktur Data', kind: 'Akademik', date: '2026-11-26', start: '13:00', end: '15:00', people: 32, pic: 'Dr. Budi Santoso', status: 'Diajukan', createdAt: '2026-11-21T16:05' },
    { id: 'BK-2611-0156', room: 'G1.4', user: 'u-arif', title: 'Pelatihan Git untuk Pengurus', kind: 'Non-akademik', date: '2026-11-26', start: '13:00', end: '15:00', people: 25, pic: 'Arif Nugroho', status: 'Diajukan', createdAt: '2026-11-22T08:40' },
    { id: 'BK-2611-0160', room: 'F1.1', user: 'u-arif', title: 'Workshop UI/UX FILKOM', kind: 'Non-akademik', date: '2026-11-28', start: '08:00', end: '12:00', people: 180, pic: 'Arif Nugroho', status: 'Diajukan', createdAt: '2026-11-22T19:10' },
    { id: 'BK-2611-0118', room: 'F4.8', user: 'u-rani', title: 'Diskusi tugas besar RPL', kind: 'Akademik', date: '2026-11-20', start: '13:00', end: '15:00', people: 5, pic: 'Rani Pramesti', status: 'Selesai', createdAt: '2026-11-19T08:00' },
    { id: 'BK-2611-0149', room: 'F2.3', user: 'u-rani', title: 'Belajar kelompok Basis Data', kind: 'Akademik', date: '2026-11-24', start: '15:00', end: '17:00', people: 12, pic: 'Rani Pramesti', status: 'Disetujui', createdAt: '2026-11-21T09:30' },
    { id: 'BK-2611-0133', room: 'A2.5', user: 'u-rani', title: 'Latihan presentasi lomba', kind: 'Non-akademik', date: '2026-11-21', start: '18:00', end: '20:00', people: 8, pic: 'Rani Pramesti', status: 'Ditolak', reason: 'Ruang seminar diprioritaskan untuk kegiatan di atas 30 peserta. Silakan pakai ruang diskusi F4.8.', createdAt: '2026-11-19T20:00' },
    { id: 'BK-2611-0121', room: 'E3.2', user: 'u-rani', title: 'Konsultasi proposal PKM', kind: 'Akademik', date: '2026-11-19', start: '10:00', end: '11:00', people: 4, pic: 'Rani Pramesti', status: 'Kedaluwarsa', createdAt: '2026-11-18T22:00' },
  ],
  damage_reports: [
    { id: 'DR-2611-031', room: 'F2.3', user: 'u-rani', desc: 'Proyektor berkedip dan mati sendiri setelah 10 menit.', status: 'Diproses', createdAt: '2026-11-20T10:12' },
  ],

  // ---------- portal ----------
  ticket_categories: [
    { id: 'krs', name: 'Kartu Rencana Studi (KRS)', unit: 'LAY-01', slaDays: 2 },
    { id: 'transkrip', name: 'Transkrip dan legalisir', unit: 'LAY-01', slaDays: 3 },
    { id: 'beasiswa', name: 'Beasiswa dan kemahasiswaan', unit: 'LAY-02', slaDays: 3 },
    { id: 'ukt', name: 'Pembayaran UKT', unit: 'LAY-03', slaDays: 2 },
    { id: 'perlengkapan', name: 'Perlengkapan umum', unit: 'LAY-04', slaDays: 3 },
    { id: 'sso', name: 'Reset akun SSO', unit: 'LAY-05', slaDays: 1 },
    { id: 'alatlab', name: 'Peminjaman alat laboratorium', unit: 'LAY-06', slaDays: 2 },
    { id: 'surat', name: 'Surat keterangan', unit: 'LAY-07', slaDays: 2 },
    { id: 'ruang', name: 'Peminjaman ruang atau gedung', unit: 'FAC', redirect: 'booking' },
    { id: 'kerusakan', name: 'Kerusakan fasilitas', unit: 'FAC', redirect: 'kerusakan' },
    { id: 'lainnya', name: 'Lainnya', unit: null, slaDays: 3 },
  ],
  tickets: [
    { id: 'TK-2611-0412', user: 'u-rani', cat: 'krs', unit: 'LAY-01', title: 'KRS tidak bisa disimpan', desc: 'Saat menyimpan KRS muncul pesan "kuota penuh" padahal kelas Pemrograman Lanjut masih ada kuota 5 kursi.', status: 'Diproses', createdAt: '2026-11-18T08:30', doneAt: null, slaBreached: true, rating: null,
      history: [
        { at: '2026-11-18T08:30', text: 'Tiket diajukan, masuk antrean Layanan Akademik' },
        { at: '2026-11-18T13:05', text: 'Status menjadi Diproses oleh Dimas Prakoso' },
        { at: '2026-11-20T08:30', text: 'Ditandai Lewat SLA (2 hari kerja)' },
      ],
      comments: [
        { by: 'u-dimas', at: '2026-11-18T13:06', text: 'Kami cek ke admin sistem akademik. Mohon kirim tangkapan layar pesan galatnya.' },
        { by: 'u-rani', at: '2026-11-18T14:20', text: 'Sudah saya lampirkan, Pak.' },
      ],
      attachments: ['galat-krs.png (412 KB)'] },
    { id: 'TK-2611-0387', user: 'u-rani', cat: 'sso', unit: 'LAY-05', title: 'Lupa kata sandi SSO', desc: 'Tidak bisa masuk SSO setelah ganti ponsel.', status: 'Selesai', createdAt: '2026-11-17T07:50', doneAt: '2026-11-17T11:15', slaBreached: false, rating: null,
      history: [
        { at: '2026-11-17T07:50', text: 'Tiket diajukan, masuk antrean PSIK' },
        { at: '2026-11-17T09:00', text: 'Status menjadi Diproses' },
        { at: '2026-11-17T11:15', text: 'Status menjadi Selesai' },
      ],
      comments: [{ by: 'u-yoga', at: '2026-11-17T11:15', text: 'Kata sandi sudah direset. Tautan atur ulang dikirim ke email UB Anda.' }], attachments: [] },
    { id: 'TK-2611-0350', user: 'u-rani', cat: 'transkrip', unit: 'LAY-01', title: 'Legalisir transkrip untuk beasiswa', desc: 'Butuh 3 lembar legalisir.', status: 'Selesai', createdAt: '2026-11-03T10:00', doneAt: '2026-11-05T14:00', slaBreached: false, rating: 5,
      history: [{ at: '2026-11-03T10:00', text: 'Tiket diajukan' }, { at: '2026-11-05T14:00', text: 'Status menjadi Selesai' }], comments: [], attachments: [] },
    { id: 'TK-2611-0420', user: 'u-x1', userName: 'Galih Saputra', cat: 'krs', unit: 'LAY-01', title: 'Mata kuliah pilihan tidak muncul di KRS', desc: 'Mata kuliah Komputasi Awan tidak muncul di daftar pilihan.', status: 'Diajukan', createdAt: '2026-11-22T20:10', slaBreached: false, history: [{ at: '2026-11-22T20:10', text: 'Tiket diajukan, masuk antrean Layanan Akademik' }], comments: [], attachments: [] },
    { id: 'TK-2611-0417', user: 'u-x2', userName: 'Maya Lestari', cat: 'transkrip', unit: 'LAY-01', title: 'Nilai Basis Data belum muncul di transkrip', desc: 'Nilai semester lalu belum terlihat.', status: 'Diproses', createdAt: '2026-11-20T09:00', slaBreached: false, history: [{ at: '2026-11-20T09:00', text: 'Tiket diajukan' }], comments: [], attachments: [] },
    { id: 'TK-2611-0409', user: 'u-x3', userName: 'Yusuf Hidayat', cat: 'krs', unit: 'LAY-01', title: 'Minta akses jaringan kampus untuk laptop baru', desc: 'Laptop baru belum bisa terhubung ke wifi kampus.', status: 'Diajukan', createdAt: '2026-11-21T11:30', slaBreached: false, history: [{ at: '2026-11-21T11:30', text: 'Tiket diajukan' }], comments: [], attachments: [], note: 'Salah kategori: seharusnya PSIK' },
    { id: 'TK-2611-0423', user: 'u-x4', userName: 'Intan Permata', cat: 'lainnya', unit: null, title: 'Kunci loker himpunan hilang', desc: 'Kunci loker himpunan di lantai 2 hilang, siapa yang bisa membantu?', status: 'Diajukan', createdAt: '2026-11-22T15:00', slaBreached: false, history: [{ at: '2026-11-22T15:00', text: 'Tiket diajukan, masuk antrean triase admin' }], comments: [], attachments: [] },
    { id: 'TK-2611-0425', user: 'u-x5', userName: 'Bagas Wicaksono', cat: 'lainnya', unit: null, title: 'Permintaan data alumni untuk tracer study himpunan', desc: 'Kami butuh data kontak alumni 2020 untuk survei.', status: 'Diajukan', createdAt: '2026-11-23T07:40', slaBreached: false, history: [{ at: '2026-11-23T07:40', text: 'Tiket diajukan, masuk antrean triase admin' }], comments: [], attachments: [] },
  ],
  faqs: [
    { id: 'f1', cat: 'transkrip', q: 'Bagaimana cara mencetak KHS?', a: 'Masuk ke SIAM, pilih menu Akademik → Kartu Hasil Studi, pilih semester, lalu tekan Cetak. KHS cetak mandiri sah untuk keperluan internal.', keys: ['khs', 'cetak', 'hasil', 'studi', 'nilai'] },
    { id: 'f2', cat: 'sso', q: 'Bagaimana cara reset kata sandi SSO UB?', a: 'Buka halaman lupa kata sandi SSO UB dan masukkan email UB. Jika email UB juga tidak bisa diakses, ajukan tiket kategori Reset akun SSO.', keys: ['sso', 'password', 'sandi', 'reset', 'lupa', 'login', 'akun'] },
    { id: 'f3', cat: 'ukt', q: 'Kapan batas pembayaran UKT semester genap?', a: 'Batas pembayaran UKT semester genap 2026/2027 adalah 12 Januari 2027. Pembayaran lewat bank mitra UB.', keys: ['ukt', 'bayar', 'pembayaran', 'batas', 'uang'] },
    { id: 'f4', cat: 'surat', q: 'Bagaimana mengajukan surat keterangan aktif kuliah?', a: 'Ajukan tiket kategori Surat keterangan. Surat siap diambil di ULT dalam 2 hari kerja.', keys: ['surat', 'aktif', 'kuliah', 'keterangan'] },
    { id: 'f5', cat: 'krs', q: 'Kapan batas pengisian KRS?', a: 'Pengisian KRS semester genap dibuka 5–16 Januari 2027. Perubahan KRS dilayani sampai minggu kedua perkuliahan.', keys: ['krs', 'rencana', 'studi', 'batas', 'isi', 'kuota', 'kelas'] },
    { id: 'f6', cat: 'krs', q: 'Kelas penuh saat mengisi KRS, apa yang harus dilakukan?', a: 'Pilih kelas paralel lain bila ada. Jika semua kelas penuh dan mata kuliah wajib, ajukan tiket kategori KRS beserta tangkapan layar.', keys: ['krs', 'penuh', 'kuota', 'kelas', 'simpan'] },
    { id: 'f7', cat: 'ruang', q: 'Bagaimana cara meminjam ruang?', a: 'Buka menu Ruang, pilih tanggal dan jam, lalu pilih ruang yang tersedia. Booking selesai dalam 3 layar.', keys: ['pinjam', 'ruang', 'booking', 'kelas', 'aula'] },
  ],
  announcements: [
    { id: 'an-1', title: 'Batas pembayaran UKT semester genap 2026/2027', cat: 'Keuangan', body: 'Pembayaran UKT semester genap 2026/2027 dibuka 1 Desember 2026 sampai 12 Januari 2027. Mahasiswa yang belum membayar sampai batas waktu tidak dapat mengisi KRS. Rincian tagihan dapat dilihat di SIAM.', audience: { prodi: 'Semua', angkatan: 'Semua', peran: 'Mahasiswa' }, wajib: true, publisher: 'Bagian Keuangan', publishedAt: '2026-11-22T08:00', expiresAt: '2027-01-12', attachment: 'Panduan-pembayaran-UKT.pdf (820 KB)', recipients: 5012, readers: 2189 },
    { id: 'an-2', title: 'Perubahan jadwal UAS Pemrograman Lanjut kelas TI-B', cat: 'Akademik', body: 'UAS Pemrograman Lanjut kelas TI-B dipindah dari 8 Desember ke 10 Desember 2026, pukul 07.30 di F2.3.', audience: { prodi: 'Teknik Informatika', angkatan: '2023', peran: 'Mahasiswa' }, wajib: false, publisher: 'Kaprodi Teknik Informatika', publishedAt: '2026-11-21T15:30', attachment: null, recipients: 412, readers: 301 },
    { id: 'an-3', title: 'Seminar Karier: Software Engineer di Industri', cat: 'Kegiatan LO/LSO', body: 'BEM FILKOM mengadakan seminar karier bersama alumni pada 25 November 2026 pukul 13.00 di Ruang Seminar A2.5. Gratis untuk mahasiswa FILKOM, kuota 70 orang.', audience: { prodi: 'Semua', angkatan: 'Semua', peran: 'Mahasiswa' }, wajib: false, publisher: 'BEM FILKOM (disetujui Humas)', publishedAt: '2026-11-20T10:00', attachment: 'Poster-seminar-karier.png (1,2 MB)', recipients: 5012, readers: 1430 },
    { id: 'an-4', title: 'Pendaftaran asisten praktikum semester genap', cat: 'Akademik', body: 'Laboratorium membuka pendaftaran asisten praktikum untuk mata kuliah Algoritma, Basis Data, dan Pemrograman Web. Syarat: IPK minimal 3,00 dan nilai mata kuliah terkait minimal B+.', audience: { prodi: 'Teknik Informatika', angkatan: 'Semua', peran: 'Mahasiswa' }, wajib: false, publisher: 'Laboratorium FILKOM', publishedAt: '2026-11-18T09:00', attachment: null, recipients: 2310, readers: 990 },
    { id: 'an-5', title: 'Pemadaman listrik terjadwal Gedung G', cat: 'Umum', body: 'Gedung G padam Sabtu, 28 November 2026 pukul 08.00–12.00 untuk pemeliharaan panel listrik.', audience: { prodi: 'Semua', angkatan: 'Semua', peran: 'Semua' }, wajib: false, publisher: 'Unit Sarana Prasarana', publishedAt: '2026-11-17T13:00', attachment: null, recipients: 5182, readers: 2950 },
    { id: 'an-6', title: 'Sosialisasi magang MBKM untuk Sistem Informasi 2024', cat: 'Akademik', body: 'Khusus mahasiswa Sistem Informasi angkatan 2024.', audience: { prodi: 'Sistem Informasi', angkatan: '2024', peran: 'Mahasiswa' }, wajib: false, publisher: 'Kaprodi Sistem Informasi', publishedAt: '2026-11-21T09:00', attachment: null, recipients: 380, readers: 120 },
    { id: 'an-7', title: 'Libur akhir tahun dan layanan terbatas', cat: 'Umum', body: 'Layanan fakultas libur 24 Desember 2026–1 Januari 2027.', audience: { prodi: 'Semua', angkatan: 'Semua', peran: 'Semua' }, wajib: false, publisher: 'Tim Humas FILKOM', publishedAt: '2026-11-24T08:00', scheduled: true, attachment: null, recipients: 5182, readers: 0 },
  ],
  announcement_reads: { 'u-rani': ['an-4', 'an-5'] },
  lolso_submissions: [
    { id: 'LS-07', org: 'HMIF', title: 'Lomba Competitive Programming internal', submittedAt: '2026-11-22T21:00', status: 'Menunggu' },
  ],
  events: [
    { id: 'ev-1', title: 'Seminar Karier BEM', cat: 'LO/LSO', date: '2026-11-25', time: '13.00–15.30', place: 'Ruang Seminar A2.5' },
    { id: 'ev-2', title: 'Batas pengumpulan nilai UTS', cat: 'Akademik', date: '2026-11-27', time: 'Sepanjang hari', place: 'SIAM' },
    { id: 'ev-3', title: 'Workshop UI/UX FILKOM', cat: 'LO/LSO', date: '2026-11-28', time: '08.00–12.00', place: 'Aula Gedung F' },
    { id: 'ev-4', title: 'Seminar Nasional Teknologi Informasi', cat: 'Seminar', date: '2026-12-03', time: '08.00–16.00', place: 'Aula Gedung F' },
    { id: 'ev-5', title: 'Ujian Akhir Semester ganjil', cat: 'Akademik', date: '2026-12-07', time: '7–18 Desember', place: 'Sesuai jadwal' },
    { id: 'ev-6', title: 'Libur akhir tahun', cat: 'Libur', date: '2026-12-24', time: '24 Des–1 Jan', place: '–' },
  ],
  notifications: {
    'u-rani': [
      { id: 'n-1', src: 'Facility', level: 'Penting', title: 'Booking disetujui: Belajar kelompok Basis Data', body: 'Ruang Kelas F2.3, Selasa 24 Nov 2026, 15.00–17.00.', at: '2026-11-21T09:31', read: false, link: { route: 'booking', id: 'BK-2611-0149' } },
      { id: 'n-2', src: 'Portal', level: 'Info', title: 'Komentar baru di tiket TK-2611-0412', body: 'Dimas Prakoso: "Kami cek ke admin sistem akademik..."', at: '2026-11-18T13:06', read: false, link: { route: 'tiket-detail', id: 'TK-2611-0412' } },
      { id: 'n-3', src: 'Facility', level: 'Penting', title: 'Booking ditolak: Latihan presentasi lomba', body: 'Alasan: Ruang seminar diprioritaskan untuk kegiatan di atas 30 peserta.', at: '2026-11-20T08:10', read: true, link: { route: 'booking', id: 'BK-2611-0133' } },
      { id: 'n-4', src: 'Advisor', level: 'Info', title: 'Dokumen portofolio terverifikasi', body: 'Sertifikat "Juara 2 Hackathon Jatim" sudah diverifikasi Staf ULT.', at: '2026-11-16T10:00', read: true, link: { route: 'akademik' } },
      { id: 'n-5', src: 'Portal', level: 'Info', title: 'Pengumuman Wajib: Batas pembayaran UKT', body: 'Bagian Keuangan menerbitkan pengumuman Wajib.', at: '2026-11-22T08:00', read: false, link: { route: 'pengumuman', id: 'an-1' } },
    ],
  },
  notification_preferences: {
    'u-rani': {
      'Pengumuman umum': { app: true, email: false },
      'Kegiatan LO/LSO': { app: true, email: false },
      'Tiket helpdesk': { app: true, email: true },
      'Booking ruang': { app: true, email: true },
      'Akademik (Advisor)': { app: true, email: true },
    },
  },

  // ---------- advisor ----------
  academic_profiles: {
    'u-rani': { ipk: 2.85, ipsLast: 2.41, sksPassed: 92, sksRequired: 144, semester: 6, skm: 38, skmRequired: 60, skmPending: 10, studyLimitLeft: 8, syncedAt: '2026-11-23T02:00', advisor: 'u-budi' },
  },
  regulation_params: [
    { id: 'rg-1', range: 'IPK ≥ 3,00', min: 3.0, max: 4.0, sks: 24, from: '2026-08-01' },
    { id: 'rg-2', range: 'IPK 2,50–2,99', min: 2.5, max: 2.99, sks: 21, from: '2026-08-01' },
    { id: 'rg-3', range: 'IPK 2,00–2,49', min: 2.0, max: 2.49, sks: 18, from: '2026-08-01' },
    { id: 'rg-4', range: 'IPK < 2,00', min: 0, max: 1.99, sks: 15, from: '2026-08-01' },
  ],
  regulation_audit: [
    { at: '2026-07-20T10:00', by: 'Lestari Handayani', text: 'Batas SKS IPK 2,50–2,99: 22 → 21, berlaku 1 Agu 2026' },
  ],
  passed_courses: ['CIF61001', 'CIF62005', 'CIF62009', 'CIF63010', 'CIF64002'],
  curricula: [
    { code: 'CIF66001', name: 'Rekayasa Perangkat Lunak Lanjut', sks: 3, type: 'Wajib', prereq: ['CIF64002'] },
    { code: 'CIF66002', name: 'Keamanan Informasi', sks: 3, type: 'Wajib', prereq: [] },
    { code: 'CIF66003', name: 'Interaksi Manusia dan Komputer', sks: 3, type: 'Wajib', prereq: [] },
    { code: 'CIF66004', name: 'Metodologi Penelitian', sks: 2, type: 'Wajib', prereq: [] },
    { code: 'CIF66005', name: 'Kerja Praktik', sks: 3, type: 'Wajib', prereq: [] },
    { code: 'CIF66101', name: 'Pembelajaran Mesin', sks: 3, type: 'Pilihan', prereq: ['CIF63020'] },
    { code: 'CIF66102', name: 'Komputasi Awan', sks: 3, type: 'Pilihan', prereq: ['CIF63010'] },
    { code: 'CIF66103', name: 'Pengembangan Aplikasi Mobile', sks: 3, type: 'Pilihan', prereq: ['CIF62009'] },
    { code: 'CIF66104', name: 'Data Mining', sks: 3, type: 'Pilihan', prereq: ['CIF63020'] },
    { code: 'CIF63020', name: 'Probabilitas dan Statistika (mengulang)', sks: 3, type: 'Wajib', prereq: [] },
  ],
  courseNames: { CIF61001: 'Dasar Pemrograman', CIF62005: 'Struktur Data', CIF62009: 'Pemrograman Web', CIF63010: 'Jaringan Komputer', CIF64002: 'Rekayasa Perangkat Lunak', CIF63020: 'Probabilitas dan Statistika' },
  study_plans: {
    'u-rani': { status: 'Draf', items: ['CIF66001', 'CIF66002', 'CIF66003', 'CIF66101', 'CIF66102', 'CIF66103', 'CIF66004', 'CIF66005'], savedAt: '2026-11-22T21:14', note: null },
  },
  portfolio_documents: {
    'u-rani': [
      { name: 'Juara 2 Hackathon Jatim 2026', skm: 10, status: 'Terverifikasi' },
      { name: 'Panitia PK2MABA FILKOM 2025', skm: 8, status: 'Terverifikasi' },
      { name: 'Sertifikat Kursus Data Analytics', skm: 10, status: 'Menunggu' },
      { name: 'Asisten Praktikum Basis Data', skm: 20, status: 'Terverifikasi' },
    ],
  },
  advisor_assignments: {
    'u-budi': [
      { id: 'u-rani', name: 'Rani Pramesti', nim: '235150200111042', ipk: 2.85, ips: 2.41, sks: 92, plan: 'Draf', warning: null },
      { id: 's-fajar', name: 'Fajar Ramadhan', nim: '235150200111077', ipk: 2.21, ips: 1.85, sks: 78, plan: 'Diajukan', warning: 'IPS semester lalu 1,85 (< 2,00)' },
      { id: 's-nadia', name: 'Nadia Kusuma', nim: '235150201111009', ipk: 3.64, ips: 3.71, sks: 104, plan: 'Disetujui', warning: null },
      { id: 's-hendra', name: 'Hendra Wijaya', nim: '205150200111150', ipk: 2.67, ips: 2.30, sks: 118, plan: 'Diajukan', warning: 'Sisa masa studi 2 semester' },
    ],
  },
  escalations: [
    { id: 'ES-2611-08', student: 's-fajar', studentName: 'Fajar Ramadhan', type: 'Dosen PA', summary: 'IPS turun ke 1,85. Ingin diskusi pengurangan beban SKS dan strategi mengulang Kalkulus.', status: 'Menunggu jawaban', at: '2026-11-21T16:00', answer: null },
  ],
  recommendations: {
    ai: {
      courses: [
        { code: 'CIF63020', confidence: 0.91, rule: 'Prasyarat Pembelajaran Mesin dan Data Mining belum lulus', basis: 'Nilai Probabilitas dan Statistika: D (semester 3)' },
        { code: 'CIF66102', confidence: 0.78, rule: 'Prasyarat Jaringan Komputer sudah lulus (nilai A)', basis: 'Minat backend dari portofolio dan nilai Jaringan Komputer' },
        { code: 'CIF66103', confidence: 0.66, rule: 'Prasyarat Pemrograman Web sudah lulus (nilai B+)', basis: 'Portofolio Hackathon (aplikasi mobile)' },
      ],
      gaps: [
        { skill: 'Statistika untuk data', level: 35, target: 70 },
        { skill: 'Pemrograman backend', level: 65, target: 75 },
        { skill: 'Komputasi awan', level: 30, target: 60 },
      ],
      careers: [
        { name: 'Backend Developer', fit: 0.72, why: 'Nilai Pemrograman Web, Basis Data, dan Jaringan Komputer di atas rata-rata angkatan' },
        { name: 'Data Analyst', fit: 0.58, why: 'Kursus Data Analytics (menunggu verifikasi, belum dihitung); perlu Statistika' },
      ],
    },
  },
};

// ---------- helper waktu ----------
const pad = n => String(n).padStart(2, '0');
const toMin = t => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
const dt = s => new Date(s.length <= 10 ? s + 'T00:00:00' : s);
const fmtDate = s => dt(s).toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
const fmtDateLong = s => dt(s).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const fmtTime = s => { const d = dt(s); return pad(d.getHours()) + '.' + pad(d.getMinutes()); };
const fmtDT = s => fmtDate(s) + ', ' + fmtTime(s);
const hm = t => t.replace(':', '.');
const nowISO = () => { const d = new Date(NOW.getTime() + (window.__clockOffset || 0)); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes()); };
const relTime = s => {
  const diff = (NOW - dt(s)) / 60000;
  if (diff < 1) return 'baru saja';
  if (diff < 60) return Math.round(diff) + ' menit lalu';
  if (diff < 1440) return Math.round(diff / 60) + ' jam lalu';
  const d = Math.round(diff / 1440);
  return d === 1 ? 'kemarin' : d + ' hari lalu';
};
let __seq = 500;
const newId = prefix => prefix + '-2611-0' + (++__seq);
