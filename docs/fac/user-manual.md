# Panduan pengguna Smart Facility (FAC)

Bagian modul Facility dari user manual FilkomHub. Untuk cara masuk dan navigasi umum, lihat pengantar
user manual platform. Tangkapan layar diambil dari aplikasi di `main` (data demo), 29 November 2026.

Smart Facility dipakai untuk mencari ruang FILKOM yang kosong, membooking ruang, melapor kerusakan
fasilitas, dan bagi petugas: menyetujui booking, mengelola ruang, memverifikasi pemakaian, menangani
kerusakan, menjadwalkan perawatan, serta melihat laporan utilisasi.

## Daftar isi

| Peran | Bagian |
|---|---|
| Mahasiswa, dosen, pengurus LO/LSO, Staf ULT, Staf Akademik | [1. Mencari dan membooking ruang](#1-mencari-dan-membooking-ruang), [2. Booking saya](#2-booking-saya), [3. Lapor kerusakan](#3-lapor-kerusakan) |
| Admin fasilitas (Sarana Prasarana, Laboratorium) | [4. Persetujuan booking](#4-persetujuan-booking), [5. Kelola ruang dan aturan](#5-kelola-ruang-dan-aturan), [6. Jadwal perawatan](#6-jadwal-perawatan), [8. Laporan utilisasi](#8-laporan-utilisasi) |
| Petugas keamanan | [7a. Verifikasi booking](#7a-verifikasi-booking-petugas-keamanan) |
| Petugas pemeliharaan | [7b. Antrean perbaikan](#7b-antrean-perbaikan-petugas-pemeliharaan) |
| Pimpinan fakultas | [8. Laporan utilisasi](#8-laporan-utilisasi) |

## Masuk

1. Buka FilkomHub, klik **Masuk dengan SSO UB**.
2. Di lingkungan demo, pilih akun pada halaman pemilih akun SSO dummy.
3. Setelah masuk, petugas keamanan langsung dibawa ke **Verifikasi booking**, petugas pemeliharaan ke
   **Antrean perbaikan**, admin fasilitas ke **Persetujuan booking**, dan pengguna lain ke beranda Portal.
   Menu **Fasilitas** ada di sidebar (desktop) atau navigasi bawah (ponsel).

| Akun demo | Peran |
|---|---|
| Rani Putri Lestari | Mahasiswa |
| Budi Santoso | Dosen |
| Arif Nugroho | Pengurus LO/LSO (booking selalu lewat persetujuan admin) |
| Sari Wulandari | Admin fasilitas unit Sarana Prasarana |
| Hendra Kurniawan | Admin fasilitas unit Laboratorium |
| Joko Susilo | Petugas keamanan |
| Agus Setiawan | Petugas pemeliharaan |
| Prof. Wahyu Hidayat | Pimpinan fakultas |

## 1. Mencari dan membooking ruang

Booking selesai dalam tiga layar: **cari ruang → isi data kegiatan → hasil**.

### Langkah 1 dari 3: cari ruang

1. Klik menu **Ruang**.
2. Isi **tanggal**, **jam mulai**, dan **jam selesai**. Bila perlu, saring berdasarkan jenis ruang,
   kapasitas minimal, fasilitas, atau gedung.
3. Setiap kartu ruang menampilkan status pada waktu yang dicari:
   - **Tersedia**: bisa langsung dibooking.
   - **Terpakai** atau **Tidak tersedia**: disertai alasan, misalnya jadwal kuliah, sudah dibooking,
     sedang perawatan, atau ruang nonaktif.
4. Klik **Detail** untuk melihat kapasitas, fasilitas, unit pengelola, aturan, dan garis waktu pemakaian
   per jam, atau klik **Pilih ruang ini** untuk lanjut.

![Cari ruang](bukti-uji/UI-FAC-02.jpg)

![Detail ruang](bukti-uji/UI-FAC-14.jpg)

### Langkah 2 dari 3: isi data kegiatan

1. Isi **nama kegiatan**, pilih **jenis kegiatan** (akademik atau non-akademik), **jumlah peserta**, dan
   **penanggung jawab**. Kebutuhan fasilitas dan catatan untuk admin bersifat opsional.
2. Panel **Cek aturan ruang** di kanan menunjukkan apakah pengajuan memenuhi jam operasional, durasi
   maksimum, dan batas pengajuan. Aturan yang dilanggar ditandai merah beserta cara memperbaikinya.
3. Klik **Booking sekarang** (ruang tanpa persetujuan) atau **Ajukan booking** (ruang yang perlu persetujuan).

![Formulir booking](bukti-uji/UI-FAC-28.jpg)

Bila ruang bentrok dengan booking lain, jadwal kuliah, atau perawatan, muncul pesan yang menyebut
penyebabnya. Pilih waktu atau ruang lain.

### Langkah 3 dari 3: hasil

- **Booking disetujui**: ruang langsung menjadi milik Anda pada waktu itu.
- **Menunggu persetujuan**: pengajuan masuk antrean admin unit pemilik ruang. Keputusan dikirim sebagai
  notifikasi di Portal dan email.

Setiap booking mendapat nomor `BK-…`. Pengingat dikirim 1 jam sebelum booking dimulai.

![Hasil booking](bukti-uji/UI-FAC-34.jpg)

## 2. Booking saya

1. Klik menu **Booking saya**. Tab **Mendatang** berisi booking yang belum lewat; tab **Riwayat** berisi
   booking yang sudah selesai, dibatalkan, ditolak (beserta alasannya), atau kedaluwarsa.
2. **Ubah waktu**: pilih tanggal dan jam baru. Waktu baru diperiksa ulang bentroknya; bila ruang perlu
   persetujuan, booking kembali menunggu persetujuan.
3. **Batalkan**: konfirmasi dengan **Ya, batalkan**. Ruang langsung tersedia lagi untuk orang lain.

![Booking saya](bukti-uji/UI-FAC-38.jpg)

## 3. Lapor kerusakan

1. Klik menu **Lapor kerusakan**, atau tombol **Lapor kerusakan** di halaman detail ruang (ruang langsung
   terisi). Dari helpdesk Portal, kategori "Kerusakan fasilitas" juga membuka formulir ini.
2. Pilih **ruang**, tulis **deskripsi** kerusakan, dan bila ada lampirkan **foto** (JPG, PNG, atau WebP,
   maksimal 5 MB).
3. Klik **Kirim laporan**. Laporan tercatat berstatus **Baru**. Setiap perubahan status dari petugas
   dikirim sebagai notifikasi.

![Lapor kerusakan](bukti-uji/UI-FAC-75.jpg)

## 4. Persetujuan booking

Untuk admin fasilitas. Antrean hanya berisi pengajuan untuk ruang milik unit Anda.

1. Klik menu **Persetujuan booking**.
2. Setiap kartu memuat data kegiatan, jenis kegiatan, pemesan, dan aturan ruang. Bila beberapa pengajuan
   bentrok, kegiatan akademik ditandai **Prioritas: akademik**; keputusan tetap di tangan Anda.
3. **Setujui**: pengajuan lain yang bentrok otomatis ditolak dan pemesannya diberi tahu.
4. **Tolak**: wajib mengisi alasan. Alasan dikirim ke pemesan.
5. Pengajuan yang tidak diputuskan sampai waktu mulainya otomatis menjadi **Kedaluwarsa**.
6. Tab **Riwayat keputusan** mencatat siapa memutuskan apa dan kapan.

![Antrean persetujuan](bukti-uji/UI-FAC-45.jpg)

## 5. Kelola ruang dan aturan

Untuk admin fasilitas, terbatas pada ruang unit sendiri.

1. Klik menu **Kelola ruang**.
2. **Tambah ruang**: isi kode ruang (format gedung, lantai, nomor, misalnya `F3.7`; tidak bisa diubah
   setelah disimpan), nama, jenis, gedung, kapasitas, fasilitas, serta aturan: jam buka dan tutup,
   durasi maksimum, batas pengajuan (H-), dan apakah perlu persetujuan. Ruang baru langsung muncul di
   pencarian.
3. **Ubah**: perubahan aturan berlaku untuk booking baru dan tercatat di log.
4. **Nonaktifkan**: wajib mengisi alasan. Bila ruang punya booking mendatang, sistem meminta konfirmasi,
   lalu membatalkan booking tersebut dan memberi tahu pemesannya.

![Kelola ruang](bukti-uji/UI-FAC-58.jpg)

## 6. Jadwal perawatan

Untuk admin fasilitas.

1. Klik menu **Jadwal perawatan**, lalu **Jadwalkan perawatan**.
2. Pilih ruang, tanggal dan jam mulai serta selesai, keterangan, dan bila perlu **ulangi setiap minggu**
   (maksimal 26 kali).
3. Bila ada booking yang bentrok, sistem menampilkannya lebih dulu. Setelah Anda mengonfirmasi, booking
   tersebut dibatalkan dan pemesannya diberi tahu.
4. Selama perawatan, ruang ditandai tidak tersedia di pencarian. Perawatan bisa **diakhiri sekarang** atau
   **dibatalkan** (satu kejadian atau seri selanjutnya); ruang langsung tersedia kembali.

![Jadwal perawatan](bukti-uji/UI-FAC-97.jpg)

## 7a. Verifikasi booking (petugas keamanan)

1. Halaman **Verifikasi booking** terbuka setelah masuk.
2. Pilih **ruang** dan **tanggal**. Booking aktif di ruang itu tampil dengan data minimum: nama pemesan,
   kegiatan, dan waktu.
3. Bila tidak ada booking aktif, sistem menyatakan "tidak ada booking sah". Setiap pemeriksaan tercatat.

![Verifikasi booking](bukti-uji/UI-FAC-69.jpg)

## 7b. Antrean perbaikan (petugas pemeliharaan)

1. Halaman **Antrean perbaikan** terbuka setelah masuk. Laporan terbaru tampil paling atas, dari semua unit.
2. Ubah status: **Proses**, lalu **Selesai**. Setelah selesai, **Tutup** laporan; laporan keluar dari daftar
   aktif tetapi riwayatnya tetap bisa dilihat. Pelapor menerima notifikasi setiap perubahan.

![Antrean perbaikan](bukti-uji/UI-FAC-78.jpg)

## 8. Laporan utilisasi

Untuk admin fasilitas (hanya unitnya) dan pimpinan fakultas (semua unit, hanya agregat tanpa identitas
pemesan).

1. Klik menu **Laporan utilisasi**.
2. Pilih periode dan unit. Tabel per ruang menampilkan jam tersedia, jam kuliah, jam booking, jam terpakai,
   jumlah booking, kapasitas, dan persentase utilisasi.
3. Klik **Unduh CSV** atau **Unduh XLSX** untuk mendapat berkas berisi data yang sama dengan tampilan.

![Laporan utilisasi](bukti-uji/UI-FAC-88.jpg)

## Pertanyaan umum

| Pertanyaan | Jawaban |
|---|---|
| Mengapa ruang tidak bisa dibooking? | Lihat alasan di kartu ruang atau panel Cek aturan ruang: jadwal kuliah, sudah dibooking, perawatan, ruang nonaktif, di luar jam operasional, melebihi durasi, atau lewat batas pengajuan |
| Mengapa booking saya menunggu persetujuan? | Ruang ditandai perlu persetujuan admin unit, atau Anda pengurus organisasi |
| Bagaimana tahu booking disetujui atau ditolak? | Notifikasi di Portal (lonceng) dan email; status juga ada di Booking saya |
| SSO sedang tidak tersedia | Halaman masuk menampilkan pesan; coba lagi beberapa saat. Data Anda tidak terpengaruh |
