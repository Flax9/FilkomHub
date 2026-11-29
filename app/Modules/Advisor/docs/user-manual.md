# Panduan pengguna modul Advisor (Smart Student Advisor)

FilkomHub · modul ADV · versi Phase 2, 29 November 2026. Pengantar umum (cara masuk, navigasi, notifikasi)
ada di panduan platform dari ketua dev; bagian ini khusus menu **Akademik**.

Tangkapan layar diambil dari aplikasi pada `main` terbaru (data contoh). Data akademik dan model AI di
lingkungan demo memakai **data sintetis**, bukan data mahasiswa nyata.

**Akun demo** (halaman SSO dummy `/sso/dummy`):

| Akun | Peran | Dipakai untuk |
|---|---|---|
| Rani Putri Lestari | Mahasiswa | Dasbor, rencana studi, portofolio, rekomendasi |
| Andi Saputra | Mahasiswa (berisiko) | Early warning dan eskalasi |
| Arif Nugroho | Pengurus organisasi (diperlakukan sebagai mahasiswa) | Semua fitur mahasiswa |
| Budi Santoso | Dosen PA | Mahasiswa bimbingan, tinjauan rencana studi, jawab eskalasi |
| Dewi Anggraini | Staf ULT | Verifikasi portofolio |
| Hendra Wijaya | Staf Akademik | Parameter regulasi |

Staf ULT dan Staf Akademik langsung diarahkan ke halaman kerjanya setelah masuk; peran lain ke beranda Portal.

---

## 1. Mahasiswa

Menu **Akademik** di sidebar: Dasbor studi, Rencana studi, Rekomendasi, Portofolio, Eskalasi.

### 1.1 Melihat kemajuan studi (dasbor)

1. Pilih **Akademik → Dasbor studi**.
2. Baca strip angka di atas: IPK, semester, SKS lulus terhadap syarat, poin SKM terverifikasi.
3. Kartu **Sisa syarat kelulusan** menunjukkan status ("Memenuhi syarat kelulusan" atau "Belum memenuhi"),
   kekurangan SKS dan SKM, serta mata kuliah wajib yang belum lulus.
4. Kartu **Prediksi risiko studi** menampilkan tingkat risiko (Rendah/Sedang/Tinggi), keyakinan, dan faktor
   utama. Pilih **Lihat faktor dan penjelasan** untuk rinciannya. Ini hasil prediksi, bukan keputusan akademik.
5. Kartu **IP per semester** menampilkan batang IP tiap semester; garis merah = batas IP 2,00.
6. Bila sistem akademik sedang tidak tersedia, dasbor tetap menampilkan data sinkron terakhir beserta waktunya.

![Dasbor studi](gambar/01-mhs-dasbor.jpg)

Di ponsel (360 px) kartu tersusun satu kolom dengan urutan yang sama:

![Dasbor di ponsel](gambar/18-mhs-dasbor-360.jpg)

### 1.2 Menanggapi early warning

Bila IP semester di bawah ambang, SKS tertinggal, atau sisa masa studi hampir habis, banner merah
**Early warning akademik** muncul di dasbor. Anda dan Dosen PA juga menerima notifikasi **Penting** di Portal.

1. Baca penyebab dan data dasarnya di banner.
2. Pilih **Eskalasi ke Dosen PA** untuk meminta arahan (lihat 1.6), atau **Hubungi Dosen PA** untuk
   mengirim email, atau **Susun rencana studi**.
3. Peringatan selesai sendiri bila kondisinya tidak terpenuhi lagi pada sinkron berikutnya.

![Banner early warning](gambar/02-mhs-early-warning.jpg)

### 1.3 Menyusun rencana studi

1. Pilih **Akademik → Rencana studi**.
2. Centang mata kuliah wajib dan pilihan untuk semester depan. Setiap perubahan **tersimpan otomatis**
   ("Draf tersimpan otomatis pukul …"), juga bila Anda pindah perangkat.
3. Periksa **Ringkasan rencana**: total SKS terhadap batas SKS (dari IP semester sebelumnya) dan status
   validasi. Pelanggaran (melebihi batas SKS, prasyarat belum lulus, mata kuliah sudah lulus) tampil merah
   di samping mata kuliahnya.
4. Bila **Lolos validasi**, pilih **Ajukan ke Dosen PA**. Status berubah menjadi Diajukan; Anda menerima
   notifikasi saat Dosen PA menyetujui atau meminta revisi.
5. Bila koneksi terputus, isian disimpan di perangkat dan dipulihkan otomatis saat koneksi kembali.

![Rencana studi](gambar/03-mhs-rencana-studi.jpg)

### 1.4 Mengelola portofolio

1. Pilih **Akademik → Portofolio** untuk melihat semua dokumen dan statusnya (Menunggu, Terverifikasi, Ditolak
   beserta alasan).
2. Pilih **Unggah dokumen** (di halaman Portofolio atau kartu Portofolio di dasbor).
3. Isi kategori, nama kegiatan, tingkat (wajib untuk prestasi), rumpun, usulan poin SKM, lalu pilih berkas
   **PDF, JPG, atau PNG maksimal 5 MB**. Pilih **Unggah**.
4. Dokumen berstatus Menunggu sampai diverifikasi Staf ULT. **Hanya dokumen terverifikasi** yang dihitung
   sebagai poin SKM dan dipakai rekomendasi.

![Halaman portofolio](gambar/04-mhs-portofolio.jpg)

![Formulir unggah](gambar/05-mhs-unggah-portofolio.jpg)

### 1.5 Melihat rekomendasi jalur karier dan mata kuliah

1. Pilih **Akademik → Rekomendasi**. Indikator "Memuat rekomendasi…" tampil selama model AI menghitung
   (paling lama beberapa detik).
2. Kartu **Jalur karier paling sesuai**: jalur, keyakinan, peluang semua jalur, dan faktor yang paling
   berpengaruh. Lencana **Sumber: AI** menandakan hasil model AI.
3. Kartu **Skill gap**: nilai rumpun Anda dibanding target jalur, gap terbesar, dan tabel angka.
4. Kartu **Mata kuliah pilihan yang disarankan**: hanya mata kuliah yang lolos validasi rencana studi Anda.
   Pilih **Tambah ke rencana** untuk menambahkannya ke draf.
5. Beri penilaian **Membantu** atau **Tidak membantu**; penilaian dapat diubah.
6. Bila AI sedang tidak tersedia, rekomendasi dihitung dengan aturan sederhana, skill gap disembunyikan, dan
   banner menjelaskannya. Dasbor, rencana studi, dan fitur lain tetap berjalan.

![Rekomendasi](gambar/06-mhs-rekomendasi.jpg)

### 1.6 Eskalasi ke Dosen PA atau helpdesk

Gunakan eskalasi agar kendala ditangani pihak yang tepat tanpa mengulang cerita.

1. Pilih **Akademik → Eskalasi**.
2. Pilih tujuan:
   - **Dosen PA**: isu akademik strategis (rencana studi, risiko studi, early warning, pilihan jalur).
   - **Helpdesk**: pengecualian administratif (KRS di luar jadwal, transkrip, SKM, keuangan); pilih kategorinya.
3. Isi **Judul kasus** dan **Ringkasan kasus** (kendala, yang sudah dicoba, bantuan yang dibutuhkan).
4. Periksa kotak **Data yang akan dikirim bersama kasus** (nama, NIM, semester, IPK, SKS, early warning).
5. Centang **Saya menyetujui pengiriman …**. Tombol **Kirim eskalasi** baru aktif setelah dicentang.
   Pilih **Batal** bila tidak jadi; **tidak ada data yang dikirim**.
6. Setelah terkirim, kasus tampil di **Riwayat kasus** dengan nomor `ESK-…` dan statusnya:
   - **Diajukan**: menunggu jawaban Dosen PA. Anda menerima notifikasi saat dijawab, dan jawabannya tampil
     di riwayat.
   - **Diteruskan ke helpdesk**: tiket dibuat di Portal atas nama Anda. Pantau di **Tiket saya**; tiket
     memuat ID kasus `ESK-…`.

![Pilih tujuan](gambar/07-mhs-eskalasi-pilih.jpg)

![Formulir eskalasi dengan persetujuan](gambar/08-mhs-eskalasi-formulir.jpg)

![Kasus terkirim](gambar/09-mhs-eskalasi-terkirim.jpg)

![Jawaban Dosen PA di riwayat](gambar/14-mhs-eskalasi-dijawab.jpg)

### 1.7 Mengunduh ringkasan studi (PDF)

1. Di **Dasbor studi**, pilih **Unduh ringkasan studi (PDF)** di bagian atas.
2. Berkas `ringkasan-studi-<NIM>-tidak-resmi.pdf` terunduh. Isinya: identitas, IPK, SKS lulus, poin SKM, riwayat
   mata kuliah per semester (dengan IP semester), dan portofolio **terverifikasi**.
3. Setiap halaman berlabel **DOKUMEN TIDAK RESMI** dan memuat tautan ke pengajuan **transkrip resmi** di
   helpdesk Portal. Gunakan tautan itu bila Anda membutuhkan dokumen resmi.

![Tombol unduh ringkasan studi](gambar/19-mhs-unduh-ringkasan.jpg)

![Ringkasan studi PDF halaman 1](gambar/20-mhs-ringkasan-pdf-hal1.jpg)

---

## 2. Dosen PA

Menu: **Akademik → Mahasiswa bimbingan**. Anda hanya dapat membuka mahasiswa bimbingan sendiri; akses ke
mahasiswa lain ditolak dan dicatat.

### 2.1 Memantau mahasiswa bimbingan

1. Buka **Mahasiswa bimbingan**. Tabel menampilkan semester, IPK, SKS lulus, status rencana studi, dan
   risiko (prediksi). Penanda **Early warning** dan **Eskalasi menunggu jawaban** muncul di bawah nama.
2. Pilih nama mahasiswa untuk membuka profilnya.

![Daftar bimbingan](gambar/10-pa-daftar-bimbingan.jpg)

### 2.2 Profil mahasiswa: kemajuan, skill gap, risiko, portofolio

Profil memuat banner early warning (bila ada), **Kemajuan studi**, **Rencana studi**, **Eskalasi**,
**Skill gap** (dimuat setelah model AI selesai menghitung; disembunyikan bila AI tidak tersedia),
**Prediksi risiko studi**, dan **Portofolio** (berkas dapat diunduh). Tombol **Unduh ringkasan studi (PDF)**
di bagian atas mengunduh ringkasan studi mahasiswa bimbingan untuk bahan bimbingan.

![Profil mahasiswa bimbingan](gambar/11-pa-detail-mahasiswa.jpg)

![Skill gap mahasiswa](gambar/13-pa-skill-gap.jpg)

### 2.3 Meninjau rencana studi

1. Pada kartu **Rencana studi** berstatus Diajukan, periksa mata kuliah, total SKS, dan hasil validasi.
2. Tulis catatan (wajib bila meminta revisi), lalu pilih **Setujui rencana** atau **Minta revisi**.
   Mahasiswa menerima notifikasi.

### 2.4 Menjawab eskalasi

1. Pada kartu **Eskalasi**, baca judul, ringkasan kasus, dan data saat dikirim.
2. Tulis jawaban di **Jawaban untuk mahasiswa**, lalu pilih **Kirim jawaban**.
3. Status menjadi **Dijawab**; mahasiswa menerima notifikasi dan jawabannya tersimpan di riwayat kasus.

![Menjawab eskalasi](gambar/12-pa-jawab-eskalasi.jpg)

---

## 3. Staf ULT: verifikasi portofolio

Setelah masuk, Anda langsung berada di **Verifikasi portofolio**.

1. Saring dengan tab **Menunggu**, **Terverifikasi**, atau **Ditolak**.
2. Pada dokumen, buka berkasnya bila ada, lalu pilih **Tinjau**.
3. Periksa atau ubah **Poin SKM** sesuai pedoman, lalu pilih **Setujui**; atau isi **Alasan penolakan**
   (wajib) dan pilih **Tolak**. Mahasiswa menerima notifikasi (penolakan bertingkat Penting).

![Antrean verifikasi](gambar/15-ult-antrean.jpg)

![Meninjau dokumen](gambar/16-ult-tinjau.jpg)

---

## 4. Staf Akademik: parameter regulasi

Setelah masuk, Anda langsung berada di **Parameter regulasi**.

1. Tentukan **Berlaku mulai**. Tanggal mendatang disimpan sebagai Terjadwal; aturan lama tetap berlaku
   sampai tanggal itu.
2. Ubah salah satu kelompok, lalu pilih **Simpan versi baru** pada kelompok itu:
   - **Batas SKS per IP semester sebelumnya** (tambah atau hapus baris).
   - **Target SKS lulus per semester**.
   - **Ambang early warning**: IP semester, SKS tertinggal, sisa semester.
3. **Riwayat versi** menampilkan semua versi beserta statusnya. Perubahan berlaku tanpa deploy ulang dan
   tercatat di audit trail (nilai lama dan baru).

![Parameter regulasi](gambar/17-akademik-regulasi.jpg)

---

## 5. Pertanyaan umum

| Pertanyaan | Jawaban |
|---|---|
| Mengapa poin SKM saya belum bertambah? | Dokumen masih Menunggu verifikasi Staf ULT. Hanya dokumen terverifikasi yang dihitung. |
| Mengapa muncul "AI sedang tidak tersedia"? | Layanan AI tidak menjawab; rekomendasi dihitung dengan aturan sederhana. Fitur lain tetap berjalan. |
| Apakah prediksi risiko menentukan kelulusan? | Tidak. Prediksi adalah bantuan pemantauan, bukan keputusan akademik. |
| Apakah ringkasan studi PDF bisa dipakai sebagai transkrip? | Tidak. PDF berlabel dokumen tidak resmi; ajukan transkrip resmi lewat tautan di kaki halaman PDF (helpdesk Portal). |
| Data apa yang dikirim saat eskalasi? | Hanya ringkasan kasus Anda dan data di kotak "Data yang akan dikirim", setelah Anda menyetujuinya. |
| Mengapa batas SKS saya 21, bukan 24? | Batas SKS mengikuti IP semester sebelumnya menurut parameter regulasi yang berlaku. |
