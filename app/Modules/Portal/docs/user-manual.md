# Panduan Pengguna Modul Smart Portal Campus (`POR`)

Bagian modul Portal dari *User Manual* FilkomHub. Tangkapan layar diambil dari aplikasi yang berjalan di `http://localhost:8080` pada 29 November 2026 dengan data seeder terbaru.

---

## Akun Demo (`/sso/dummy`)

Masuk melalui halaman SSO dummy (`/sso/dummy`) sesuai peran yang akan diuji:

| Nama Akun Demo | Peran | Fungsi Utama di Modul Portal |
| :--- | :--- | :--- |
| **Rani Putri Lestari** | `Mahasiswa` | Beranda pengumuman, kalender, pusat bantuan/chatbot, basis pengetahuan, ajukan & pantau tiket, pusat notifikasi |
| **Budi Santoso** | `Dosen` | Penerima informasi, pengaju tiket, sekaligus koordinator unit `LAY-01` (antrean & penanganan tiket unitnya) |
| **Yoga Pratama** | `Admin Portal` | Kelola pengumuman, persetujuan LO/LSO, hak penerbit, triase tiket, aturan routing/SLA, FAQ, petugas unit, laporan |
| **Prof. Wahyu Hidayat** | `Pimpinan Fakultas` | Memantau laporan kinerja layanan agregat seluruh unit & mengunduh CSV bebas PII |

---

## 1. Panduan untuk Mahasiswa

### 1.1 Beranda & Pengumuman Tertarget (`/portal`)
1. Buka menu **Beranda**. Pengumuman otomatis tersaring sesuai Prodi, Angkatan, dan Peran Anda.
2. Pengumuman berlabel **Wajib dibaca** selalu disematkan di posisi paling atas. Klik judul untuk membaca isi lengkap dan menandai sudah dibaca (serta mengunduh lampiran bila tersedia).
3. Panel kanan menampilkan **Notifikasi terbaru** (prioritas tinggi ditandai tag **Penting**) dan **Kegiatan terdekat** (waktu & lokasi terpisah).

![Beranda Mahasiswa](gambar/01-beranda-mahasiswa.png)

### 1.2 Kalender Kegiatan (`/portal/kalender`)
1. Buka menu **Kalender**, lalu pilih filter kategori (`Semua`, `Akademik`, `Seminar`, `LO/LSO`, `Libur`) dan mode tampilan (`Daftar`, `Mingguan`, `Bulanan`).
2. Klik **Ingatkan saya** agar sistem mengirim pengingat otomatis 1 hari sebelum acara.
3. Klik **Unduh `.ics`** untuk menyimpan acara ke aplikasi kalender pribadi, atau klik **Google Calendar** untuk langsung menambahkan jadwal ke Google Calendar.

![Kalender Kegiatan](gambar/02-kalender-kegiatan.png)

### 1.3 Pusat Bantuan, Chatbot FAQ & Basis Pengetahuan (`/portal/bantuan`, `/portal/bantuan/basis-pengetahuan`)
1. Buka menu **Bantuan** untuk melihat banner gangguan/libur aktif, 3 kartu aksi cepat, **Asisten FAQ FILKOM**, **Cek Cepat Status Tiket**, 9 kelompok kategori FAQ, tombol langsung ke Facility (**Pinjam ruang** / **Lapor kerusakan**), dan tautan kanal pengaduan resmi (**SILA PETRO**, **SIPPN**, **SP4N-LAPOR!**).
2. Ketik pertanyaan pada kotak chat (mis. *"Cara mencetak KHS"*) atau klik pertanyaan cepat. Jika jawaban FAQ tidak membantu, klik **Tidak membantu** lalu **Buat tiket dari percakapan ini**.
3. Buka **Basis Pengetahuan** untuk menelusuri **24 FAQ** di **9 grup kategori** (tab *Direktori Artikel*) serta mengecek jam operasional live WIB, lokasi, dan target SLA seluruh **13 unit layanan** (tab *Standar Layanan & SLA Unit*).

![Pusat Bantuan](gambar/03-pusat-bantuan.png)

![Basis Pengetahuan](gambar/04-basis-pengetahuan.png)

### 1.4 Mengajukan & Memantau Tiket Helpdesk (`/portal/tiket/baru`, `/portal/tiket`)
1. Pada halaman **Ajukan tiket**, pilih **Topik Bantuan** (34 topik terkelompok), periksa **Program Studi** (terdeteksi otomatis dari SSO, dapat diubah termasuk Pascasarjana & *Lainnya*), dan pilih **Jenis Layanan** (`Ajukan Pertanyaan`, `Bantuan Penanganan / Layanan`, `Sampaikan Keluhan`).
2. Sistem langsung menampilkan pratinjau **Unit Tujuan**, estimasi tanggal selesai SLA (melewati akhir pekan dan hari libur), saran FAQ terkait (*Live Deflection*), serta peringatan bila masih ada tiket aktif pada topik yang sama.
3. Jika memilih *Peminjaman ruang atau gedung* atau *Kerusakan fasilitas*, masukkan kode ruang opsional lalu klik tombol pengalihan ke modul **Facility** tanpa membuat tiket ganda.
4. Pantau progres tiket di **Tiket saya** (gunakan pencarian serta filter status & jenis layanan). Setelah tiket berstatus **Selesai**, Anda dapat memberi **Rating 1–5** satu kali atau **Buka kembali** maksimal dalam **7 hari**.

![Ajukan Tiket](gambar/05-ajukan-tiket.png)

![Tiket Saya](gambar/06-tiket-saya.png)

### 1.5 Pusat Notifikasi & Preferensi (`/portal/notifikasi`)
1. Buka menu **Notifikasi** untuk melihat seluruh notifikasi dari Portal, Facility, dan Advisor, memfilter *Belum dibaca* / *Penting*, atau mengklik **Tandai semua dibaca**.
2. Klik **Preferensi notifikasi** untuk mengatur kanal email per kategori (kategori wajib/penting tetap terkunci aktif).

![Pusat Notifikasi](gambar/07-pusat-notifikasi.png)

---

## 2. Panduan untuk Penerbit & Humas (`/portal/kelola/pengumuman`)

1. Masuk sebagai **Admin Portal** / **Dosen** yang diberi hak penerbit, lalu buka menu **Kelola pengumuman**.
2. Pada tab **Buat pengumuman**, isi judul, isi, kategori, lampiran opsional, pilih target audiens sesuai wewenang, atur **Terbitkan sekarang** atau **Jadwalkan**, lalu konfirmasi perkiraan jumlah penerima.
3. Pantau tingkat keterbacaan di tab **Statistik baca**. Khusus **Humas / Admin Portal**, tinjau usulan kegiatan dari pengurus organisasi di tab **Antrean LO/LSO** (Setujui atau Tolak dengan alasan wajib).

![Kelola Pengumuman](gambar/08-kelola-pengumuman.png)

---

## 3. Panduan untuk Petugas Unit (`/portal/kelola/antrean` & `/portal/tiket/{id}`)

1. Buka menu **Antrean tiket**. Tiket yang melewati SLA tampil di posisi teratas dengan tanda **Lewat SLA**; saring berdasarkan *Unit layanan*, *Jenis layanan*, atau *Kondisi SLA*.
2. Buka detail tiket untuk menekan **Mulai proses** (`Diproses`), membalas komentar (dapat menyisipkan jawaban FAQ resmi dalam 1 klik dan melampirkan berkas), memindahkan tiket ke unit lain beserta alasan wajib, atau menandai **Selesai**.

![Antrean Tiket](gambar/09-antrean-tiket.png)

---

## 4. Panduan untuk Admin Portal (`/portal/kelola/triase` & `/portal/kelola/routing`)

1. **Triase Tiket:** Buka menu **Triase tiket** untuk meninjau tiket kategori `Lainnya` atau eskalasi Advisor, klik judul tiket bila perlu memeriksa lampiran, gunakan saran **TopicRecommender**, lalu pilih unit tujuan dan klik **Teruskan**.
2. **Routing, SLA, FAQ & Petugas Unit:** Buka menu **Routing & SLA** untuk mengubah unit tujuan dan target SLA (termasuk sub-aturan Prodi `DEP-TI`/`DEP-SI`), mempromosikan atau mengabaikan **Kandidat FAQ**, menambah/mengedit FAQ lengkap beserta tautan resmi dan PDF panduan, serta mengelola metadata dan daftar petugas/koordinator tiap unit.

![Triase Tiket](gambar/10-triase-tiket.png)

![Routing dan FAQ Admin](gambar/11-routing-faq-admin.png)

---

## 5. Panduan untuk Pimpinan & Admin Portal — Laporan Layanan (`/portal/kelola/laporan`)

1. Masuk sebagai **Pimpinan Fakultas** (`Prof. Wahyu Hidayat`) atau **Admin Portal**, lalu buka menu **Laporan layanan** di grup *Kelola Portal*.
2. Atur filter rentang tanggal (*7 hari*, *30 hari*, *90 hari*, *Semua waktu*) dan unit layanan untuk memantau total tiket, kepatuhan SLA, rata-rata respon pertama & penyelesaian, distribusi jenis layanan, serta efektivitas *Self-Service KB & Chatbot*.
3. Klik **Unduh CSV** untuk mengunduh laporan agregat tingkat unit (100% bebas data pribadi pelapor).

![Laporan Layanan](gambar/12-laporan-layanan.png)
