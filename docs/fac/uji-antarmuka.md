# Skenario uji antarmuka Modul Facility (FAC)

Cakupan: Langkah 0 (prasyarat Core), I1 (katalog dan pencarian ruang, SCR-12 dan SCR-13), dan I2 (booking inti, SCR-14 sampai SCR-16).
Skenario untuk iterasi berikutnya ditambahkan ke dokumen ini.

| Atribut | Isi |
|---|---|
| Versi aplikasi | branch `FAC`, commit terbaru (lihat `git log -1`) |
| Lingkungan | Docker Compose lokal, http://localhost:8080 |
| Browser | Chrome/Firefox/Edge versi terbaru; mobile disimulasikan dengan DevTools 360 px |
| Penguji | |
| Tanggal uji | |

## Prasyarat

1. Jalankan stack: `docker compose up -d --build`, lalu tunggu `docker compose logs -f app` sampai php-fpm siap.
2. Untuk data yang bersih, jalankan `docker compose exec app php artisan migrate:fresh --seed`.
3. Catat **tanggal seeder dijalankan**. Itu menjadi "hari ini" pada data uji di bawah.
4. Masuk lewat **Masuk dengan SSO UB**, lalu pilih akun pada kolom *Akun*.
5. Build aset tampilan **dari host** (bukan dari container, lihat catatan T-06): `npm run build`.
6. Setelah menarik kode baru, mulai ulang worker antrean agar notifikasi diproses dengan kode terbaru: `docker compose restart queue`.

## Data uji (dari seeder)

| Data | Nilai |
|---|---|
| Ruang nonaktif | C1.2 (Renovasi plafon) |
| Jadwal kuliah Senin | F2.3 10.00–12.30 Pemrograman Lanjut (TI-B); G1.4 07.00–09.30 dan 13.00–15.30 |
| Perawatan | F4.8, hari ini 13.00–16.00, Perbaikan AC |
| Booking disetujui | F2.3, besok 15.00–17.00 |
| Booking menunggu persetujuan | A2.5, lusa 13.00–15.30 |
| Jam operasional | E3.2 dan G1.4 07.00–17.00; ruang lain 07.00–21.00 (F1.1 sampai 22.00) |
| Akun | Rani (mahasiswa), Budi (dosen), Arif (pengurus LO/LSO), Sari (admin, Sarpras), Hendra (admin, Lab), Yoga (admin portal), Joko (keamanan), Agus (pemeliharaan), Prof. Wahyu (pimpinan) |

## Skenario

Isi kolom **Hasil** dengan `Lulus` atau `Gagal`. Setiap hasil Gagal dicatat di `docs/fac/defect-log.md`, lalu nomor defect-nya ditulis di kolom Catatan.

| ID | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| UI-FAC-01 | FAC-AC-11.2, US-11 | – | Buka halaman pemilih akun SSO dummy | Ada 9 akun dengan peran masing-masing, termasuk Arif (Pengurus LO/LSO), Joko (Petugas Keamanan), Agus (Petugas Pemeliharaan), Prof. Wahyu (Pimpinan Fakultas), dan Hendra (Admin Fasilitas, Lab) | | |
| UI-FAC-02 | FAC-AC-01.1, SCR-12 | Rani | Klik menu **Ruang** di sidebar | Halaman Cari ruang tampil: penanda langkah 1 dari 3, band biru berjudul "Cari ruang", dan angka "N ruang kosong" beserta tanggal dan jam | | |
| UI-FAC-03 | FAC-AC-01.4 | Rani | Lihat kartu C1.2 | Tag "Tidak tersedia" dan alasan "Ruang nonaktif: Renovasi plafon" | | |
| UI-FAC-04 | FAC-AC-01.4, FAC-AC-02.6, FAC-F-05 | Rani | Pilih tanggal hari **Senin**, jam 10:00–12:00 | F2.3: "Jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30)". G1.4 tetap tersedia | | |
| UI-FAC-05 | FAC-AC-01.4 | Rani | Pilih **hari ini**, jam 13:00–15:00 | F4.8: "Jadwal perawatan: Perbaikan AC (13.00–16.00)" | | |
| UI-FAC-06 | FAC-AC-01.1 | Rani | Pilih **besok**, jam 15:00–17:00 | F2.3 berstatus "Terpakai": "Sudah dibooking 15.00–17.00" | | |
| UI-FAC-07 | FAC-AC-01.1 | Rani | Pilih **lusa**, jam 13:00–15:00 | A2.5: "Sudah dibooking 13.00–15.30 (menunggu persetujuan)" | | |
| UI-FAC-08 | FAC-AC-01.4, FAC-AC-14.1 | Rani | Pilih hari kerja mana saja, jam 20:00–22:00 | E3.2 dan G1.4: "Di luar jam operasional (07.00–17.00)" | | |
| UI-FAC-09 | FAC-AC-01.2 | Rani | Isi kapasitas minimal **40** dan centang **Sound system** | Hanya A2.5 dan F1.1 yang tampil; tertulis "2 ruang sesuai filter" | | |
| UI-FAC-10 | FAC-AC-01.5 | Rani | Isi kapasitas minimal **999** | Pesan "Tidak ada ruang yang sesuai" dengan saran melonggarkan filter; tombol **Reset filter** mengembalikan semua ruang | | |
| UI-FAC-11 | Validasi masukan | Rani | Isi jam mulai 15:00 dan selesai 13:00 | Pesan merah "Waktu selesai harus setelah waktu mulai..." di bawah kolom jam | | |
| UI-FAC-12 | FAC-F-02 | Rani | Setelah memfilter, salin URL lalu buka di tab baru | Filter dan waktu yang sama langsung terisi | | |
| UI-FAC-13 | SCR-12 (Tahap 4 F.4.4) | Rani | Perhatikan garis waktu di setiap kartu | Sumbu 07–22; segmen kuliah biru, booking navy, perawatan bergaris, tutup abu-abu; kotak oranye menandai jam pilihan; legenda tampil di atas daftar | | |
| UI-FAC-14 | FAC-AC-01.3, SCR-13 | Rani | Klik **Detail** pada G1.4 | Papan "G1.4 Lantai 1", "Dikelola unit Laboratorium", kapasitas, fasilitas, "Jam operasional 07.00–17.00", "Diajukan paling lambat H-2", "Perlu persetujuan admin unit" | | |
| UI-FAC-15 | FAC-AC-01.4, FAC-F-05 | Rani | Di detail G1.4, pilih tanggal hari **Senin** | Grid per jam: sel 07.00–09.00 dan 13.00–15.00 bertuliskan "Kuliah", sel lain "Tersedia" | | |
| UI-FAC-16 | Navigasi | Rani | Klik tautan **Cari ruang** di band detail | Kembali ke halaman pencarian | | |
| UI-FAC-17 | FAC-UC-03 (diperbarui di I2) | Rani | Lihat tombol di kartu ruang dan halaman detail | Kartu ruang yang **Tersedia** punya tombol "Pilih ruang ini"; ruang lain tidak. Detail ruang aktif punya tombol "Booking ruang ini", dan sel grid bertuliskan "Tersedia" bisa diklik. Header pencarian punya tombol "Booking saya" | | |
| UI-FAC-18 | FAC-AC-11.3 | Yoga | Buka `/facility/ruang` | Halaman 403, dan menu Ruang tidak tampil di sidebar | | |
| UI-FAC-19 | FAC-AC-11.2 | Joko | Masuk | Langsung diarahkan ke halaman Ruang; beranda Portal tetap bisa dibuka | | |
| UI-FAC-20 | FAC-AC-11.2, FAC-F-16 | Sari | Buka menu profil di kanan atas | Tertulis "Admin Fasilitas, unit Sarana Prasarana" | | |
| UI-FAC-21 | FAC-AC-01.6, FAC-NF-05 | Rani | Atur DevTools ke lebar 360 px | Tidak ada gulir horizontal; navigasi pindah ke bawah layar; filter dan kartu tetap terbaca dan bisa dipakai | | |
| UI-FAC-22 | Regresi Portal | Rani | Buka beranda Portal | Halaman terbuka normal, tanpa galat | | |
| UI-FAC-23 | Prototipe revisi 3 (halaman masuk) | – | Buka `/login` di layar lebar (≥1024 px) | Panel kanan sama dengan prototipe: garis oranye "Universitas Brawijaya / Fakultas Ilmu Komputer", judul besar "Masuk ke FilkomHub", tombol oranye "Masuk dengan SSO UB", teks bantuan dengan **Reset akun SSO** tebal, catatan mode dummy berikon labu, dan ornamen sulur dengan teratai di sudut kanan bawah | | |
| UI-FAC-24 | FAC-AC-11.4 | – | Di halaman masuk, klik **Simulasikan SSO down**, lalu klik **Masuk dengan SSO UB** | Banner merah "Layanan SSO UB sedang tidak tersedia" tampil, tombol berubah menjadi "Pulihkan SSO", dan menekan Masuk memunculkan pesan "SSO UB tidak merespons..." tanpa berpindah halaman | | |
| UI-FAC-25 | FAC-AC-11.4 | – | Klik **Pulihkan SSO**, lalu **Masuk dengan SSO UB** | Banner hilang dan pemilih akun demo terbuka seperti biasa | | |

| UI-FAC-26 | Prototipe revisi 3 (halaman masuk), FAC-F-01 | – | Buka `/login` pada hari kerja pukul 07.00–09.59 | Panel kiri: "Hari ini di FILKOM, [hari, tanggal]"; kotak F2.3 dengan "Kosong sekarang sampai 10.00" (Senin) dan garis waktu; kotak "N ruang kosong" dengan "Pukul …, dari 6 ruang yang bisa dibooking"; kotak kegiatan bertuliskan "Belum ada kegiatan terjadwal" (kalender Portal belum ada, lihat catatan T-01) | | |
| UI-FAC-27 | Ketahanan halaman masuk | – | Hentikan database (`docker compose stop postgres`), muat ulang `/login`, lalu nyalakan lagi (`docker compose start postgres`) | Halaman masuk tetap tampil; kotak ruang menampilkan "Data ruang sedang tidak bisa dimuat"; tombol masuk tetap ada | | |

| UI-FAC-28 | FAC-AC-02.1, SCR-14 | Rani | Di pencarian hari **Senin** 13:00–15:00, klik **Pilih ruang ini** pada F2.3 | Formulir terbuka: penanda langkah 2 dari 3, judul "Isi data kegiatan", tautan "Ganti ruang"; panel kanan berisi papan F2.3, tanggal dan jam, serta "Cek aturan ruang" yang semuanya hijau; tombol **Booking sekarang** dengan keterangan "Langsung Disetujui bila semua aturan terpenuhi" | | |
| UI-FAC-29 | FAC-AC-02.2 | Rani | Di formulir, kosongkan Nama kegiatan lalu klik **Booking sekarang** | Kolom kosong ditandai merah: "Wajib diisi." pada nama kegiatan dan jumlah peserta, "Pilih jenis kegiatan." pada jenis kegiatan; tidak ada booking yang tersimpan | | |
| UI-FAC-30 | FAC-AC-02.3 | Rani | Di formulir F2.3, ubah jam menjadi **Senin** 11:00–12:00 | Banner kuning "Jam ini tidak tersedia: Bentrok dengan jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30)." langsung tampil. Setelah mengisi semua kolom dan mengirim: banner merah "Waktu yang dipilih bentrok" dengan tombol **Lihat jam kosong** | | |
| UI-FAC-31 | FAC-AC-14.2 | Budi | Buka formulir G1.4 untuk **besok** | Kolom tanggal merah: "Ruang ini harus diajukan paling lambat H-2, yaitu …. Pilih tanggal lain atau ruang lain."; aturan "Diajukan paling lambat H-2" bertanda merah | | |
| UI-FAC-32 | FAC-AC-14.1 | Budi | Buka formulir E3.2, jam 16:00–18:00 | Kolom mulai merah: "Di luar jam operasional ruang ini (07.00–17.00)." | | |
| UI-FAC-33 | Kapasitas | Rani | Di formulir F4.8, isi jumlah peserta **20** | Kolom peserta merah: "Melebihi kapasitas ruang (10 orang)…"; aturan "Kapasitas 10 orang" merah | | |
| UI-FAC-34 | FAC-AC-02.1, FAC-NF-10 | Rani | Isi formulir F2.3 Senin 13:00–15:00 dengan lengkap lalu kirim | Halaman hasil (langkah 3 dari 3): ikon centang hijau, "Booking disetujui", tag Disetujui, nomor booking `BK-…`, ruang, waktu, kegiatan, peserta, penanggung jawab. Seluruh alur selesai dalam 3 layar | | |
| UI-FAC-35 | FAC-AC-04.1, FAC-AC-02.1 | Budi | Booking A2.5 (perlu persetujuan) untuk lusa atau setelahnya, di luar jam yang sudah dibooking | Tombol berbunyi **Ajukan booking** dengan keterangan "Status awal: Menunggu persetujuan"; halaman hasil menampilkan "Booking diajukan", ikon jam pasir kuning, tag "Menunggu persetujuan" | | |
| UI-FAC-36 | FAC-AC-04.1 | Arif | Booking F2.3 (ruang tanpa persetujuan) | Banner biru "Booking atas nama organisasi" tampil; tombol **Ajukan booking**; hasil "Booking diajukan" | | |
| UI-FAC-37 | FAC-AC-03.1, FAC-F-06 | Rani | Setelah UI-FAC-34, buka beranda Portal | Lonceng menunjukkan jumlah belum dibaca bertambah; daftar notifikasi memuat "Booking disetujui: …" berlabel Facility dan tag **Penting** | | |
| UI-FAC-38 | FAC-AC-02.5, SCR-16 | Rani | Buka **Booking saya** dari menu, klik **Ubah waktu** pada booking F2.3 Senin, ganti ke 11:00–12:00 lalu simpan | Banner merah "Waktu baru belum bisa dipakai" dengan penyebab bentrok; booking tidak berubah | | |
| UI-FAC-39 | FAC-AC-02.5 | Rani | Lanjutan UI-FAC-38: ganti ke 15:00–17:00 lalu simpan | Toast "Waktu booking diperbarui."; jadwal di daftar berubah | | |
| UI-FAC-40 | FAC-AC-02.5 | Rani | Klik **Batalkan**, lalu **Ya, batalkan** | Panel konfirmasi "Batalkan booking ini?" tampil lebih dulu; setelah dikonfirmasi muncul toast "Booking dibatalkan. Ruang langsung tersedia kembali."; booking pindah ke tab Riwayat bertanda Dibatalkan; di pencarian, F2.3 pada jam itu kembali Tersedia; Portal menerima notifikasi "Booking dibatalkan: …" | | |
| UI-FAC-41 | Deep link notifikasi | Rani | Buka `/facility/booking?booking=<nomor booking>` | Baris booking itu disorot biru muda; booking yang sudah lewat atau dibatalkan otomatis membuka tab Riwayat | | |
| UI-FAC-42 | FAC-AC-11.3 | Joko | Buka `/facility/booking/baru?ruang=F2.3` dan `/facility/booking` | Keduanya 403; di pencarian tidak ada tombol "Pilih ruang ini" dan menu "Booking saya" tidak tampil | | |
| UI-FAC-43 | FAC-AC-01.6, FAC-NF-05 | Rani | Buka formulir dan Booking saya di lebar 360 px | Tanpa gulir horizontal; panel "Cek aturan ruang" turun ke bawah formulir; tombol tetap bisa ditekan (tinggi ≥ 40 px) | | |

## Ringkasan hasil

| Jumlah skenario | Lulus | Gagal | Tidak diuji |
|---|---|---|---|
| 43 | | | |

Kesimpulan penguji:
