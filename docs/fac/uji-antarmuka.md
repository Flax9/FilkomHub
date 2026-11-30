# Skenario uji antarmuka Modul Facility (FAC)

Cakupan: Langkah 0 (prasyarat Core), I1 (katalog dan pencarian ruang, SCR-12 dan SCR-13), I2 (booking inti, SCR-14 sampai SCR-16), I3 (persetujuan admin, SCR-17), I4 (kelola ruang dan hak akses, SCR-18), I5 (fitur Should, per bagian I5a s.d. I5e), dan I6 (jadwal perawatan).
Skenario untuk iterasi berikutnya ditambahkan ke dokumen ini.

| Atribut | Isi |
|---|---|
| Versi aplikasi | branch `FAC`, commit terbaru (lihat `git log -1`) |
| Lingkungan | Docker Compose lokal, http://localhost:8080 |
| Browser | Chrome/Firefox/Edge versi terbaru; mobile disimulasikan dengan DevTools 360 px. Putaran otomatis: Chromium 1248 (Playwright 1.65.1), lebar 1280 px dan 360 px |
| Penguji | Claude Code, otomatis lewat Playwright (`tests/Modules/Facility/Browser/uji-antarmuka.mjs`); bukan UAT pengguna |
| Tanggal uji | 30 Nov 2026 (Senin) pukul 10.38–10.58 WIB, putaran akhir pada `main` @ `fc551d3` (setelah PR #13 POR, #14 ADV, #15 P1; TESTING.md T-LOG-31); sebelumnya 29 Nov 17.28–17.50 setelah revisi ADV dan POR; setelah ADV digabung pukul 14.22–14.42; putaran integrasi FAC + POR pukul 12.36–12.56; putaran ketiga sebelum integrasi pukul 02.15–02.35 (log di `docs/fac/log-uji-d-putaran-2.md`) |

## Prasyarat

1. Jalankan stack: `docker compose up -d --build`, lalu tunggu `docker compose logs -f app` sampai php-fpm siap.
2. Untuk data yang bersih, jalankan `docker compose exec app php artisan migrate:fresh --seed`.
3. Catat **tanggal seeder dijalankan**. Itu menjadi "hari ini" pada data uji di bawah.
4. Masuk lewat **Masuk dengan SSO UB**, lalu pilih akun pada kolom *Akun*.
5. Database berjalan di zona waktu **UTC**, sedangkan aplikasi menyimpan waktu dalam **WIB**. Perintah SQL yang menggeser waktu booking selalu memakai `timezone('Asia/Jakarta', now())`, bukan `now()`.
6. Build aset tampilan **dari host** (bukan dari container, lihat catatan T-06): `npm run build`.
7. Setelah menarik kode baru, mulai ulang worker antrean dan penjadwal agar memakai kode terbaru: `docker compose restart queue scheduler`.

## Data uji (dari seeder)

| Data | Nilai |
|---|---|
| Ruang nonaktif | C1.2 (Renovasi plafon) |
| Jadwal kuliah Senin | F2.3 10.00–12.30 Pemrograman Lanjut (TI-B); G1.4 07.00–09.30 dan 13.00–15.30 |
| Perawatan | F4.8, hari ini 13.00–16.00, Perbaikan AC |
| Booking disetujui | F2.3, besok 15.00–17.00 |
| Booking menunggu persetujuan | A2.5, lusa 13.00–15.30, Arif (non-akademik), unit Sarpras |
| Pengajuan bentrok (I3) | G1.4, 4 hari lagi 10.00–12.00: Budi "Praktikum Pengganti Struktur Data" (akademik) dan Arif "Pelatihan Git untuk Pengurus" (non-akademik), unit Lab |
| Jam operasional | E3.2 dan G1.4 07.00–17.00; ruang lain 07.00–21.00 (F1.1 sampai 22.00) |
| Akun | Rani (mahasiswa), Budi (dosen), Arif (pengurus LO/LSO), Sari (admin unit Sarpras: F2.3, F4.8, A2.5, E3.2, F1.1, C1.2), Hendra (admin unit Lab: G1.4), Yoga (admin portal), Joko (keamanan), Agus (pemeliharaan), Prof. Wahyu (pimpinan) |

## Skenario

Isi kolom **Hasil** dengan `Lulus` atau `Gagal`. Setiap hasil Gagal dicatat di `docs/fac/defect-log.md`, lalu nomor defect-nya ditulis di kolom Catatan.

| ID | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| UI-FAC-01 | FAC-AC-11.2, US-11 | – | Buka halaman pemilih akun SSO dummy | Ada minimal 9 akun dengan peran masing-masing (9 akun FAC; modul lain boleh menambah, mis. ADV menambah 3), termasuk Arif (Pengurus LO/LSO), Joko (Petugas Keamanan), Agus (Petugas Pemeliharaan), Prof. Wahyu (Pimpinan Fakultas), dan Hendra (Admin Fasilitas, Lab) | Lulus | [bukti](bukti-uji/UI-FAC-01.jpg) |
| UI-FAC-02 | FAC-AC-01.1, SCR-12 | Rani | Klik menu **Ruang** di sidebar | Halaman Cari ruang tampil: penanda langkah 1 dari 3, band biru berjudul "Cari ruang", dan angka "N ruang kosong" beserta tanggal dan jam | Lulus | [bukti](bukti-uji/UI-FAC-02.jpg) |
| UI-FAC-03 | FAC-AC-01.4 | Rani | Lihat kartu C1.2 | Tag "Tidak tersedia" dan alasan "Ruang nonaktif: Renovasi plafon" | Lulus | [bukti](bukti-uji/UI-FAC-03.jpg) |
| UI-FAC-04 | FAC-AC-01.4, FAC-AC-02.6, FAC-F-05 | Rani | Pilih tanggal hari **Senin**, jam 10:00–12:00 | F2.3: "Jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30)". G1.4 tetap tersedia | Lulus | [bukti](bukti-uji/UI-FAC-04.jpg) |
| UI-FAC-05 | FAC-AC-01.4 | Rani | Pilih **hari ini**, jam 13:00–15:00 | F4.8: "Jadwal perawatan: Perbaikan AC (13.00–16.00)" | Lulus | [bukti](bukti-uji/UI-FAC-05.jpg) |
| UI-FAC-06 | FAC-AC-01.1 | Rani | Pilih **besok**, jam 15:00–17:00 | F2.3 berstatus "Terpakai": "Sudah dibooking 15.00–17.00" | Lulus | [bukti](bukti-uji/UI-FAC-06.jpg) |
| UI-FAC-07 | FAC-AC-01.1 | Rani | Pilih **lusa**, jam 13:00–15:00 | A2.5: "Sudah dibooking 13.00–15.30 (menunggu persetujuan)" | Lulus | [bukti](bukti-uji/UI-FAC-07.jpg) |
| UI-FAC-08 | FAC-AC-01.4, FAC-AC-14.1 | Rani | Pilih hari kerja mana saja, jam 20:00–22:00 | E3.2 dan G1.4: "Di luar jam operasional (07.00–17.00)" | Lulus | [bukti](bukti-uji/UI-FAC-08.jpg) |
| UI-FAC-09 | FAC-AC-01.2 | Rani | Isi kapasitas minimal **40** dan centang **Sound system** | Hanya A2.5 dan F1.1 yang tampil; tertulis "2 ruang sesuai filter" | Lulus | [bukti](bukti-uji/UI-FAC-09.jpg) |
| UI-FAC-10 | FAC-AC-01.5 | Rani | Isi kapasitas minimal **999** | Pesan "Tidak ada ruang yang sesuai" dengan saran melonggarkan filter; tombol **Reset filter** mengembalikan semua ruang | Lulus | [bukti](bukti-uji/UI-FAC-10.jpg) |
| UI-FAC-11 | Validasi masukan | Rani | Isi jam mulai 15:00 dan selesai 13:00 | Pesan merah "Waktu selesai harus setelah waktu mulai..." di bawah kolom jam | Lulus | [bukti](bukti-uji/UI-FAC-11.jpg) |
| UI-FAC-12 | FAC-F-02 | Rani | Setelah memfilter, salin URL lalu buka di tab baru | Filter dan waktu yang sama langsung terisi | Lulus | [bukti](bukti-uji/UI-FAC-12.jpg) |
| UI-FAC-13 | SCR-12 (Tahap 4 F.4.4) | Rani | Perhatikan garis waktu di setiap kartu | Sumbu 07–22; segmen kuliah biru, booking navy, perawatan bergaris, tutup abu-abu; kotak oranye menandai jam pilihan; legenda tampil di atas daftar | Lulus | [bukti](bukti-uji/UI-FAC-13.jpg) |
| UI-FAC-14 | FAC-AC-01.3, SCR-13 | Rani | Klik **Detail** pada G1.4 | Papan "G1.4 Lantai 1", "Dikelola unit Laboratorium", kapasitas, fasilitas, "Jam operasional 07.00–17.00", "Diajukan paling lambat H-2", "Perlu persetujuan admin unit" | Lulus | [bukti](bukti-uji/UI-FAC-14.jpg) |
| UI-FAC-15 | FAC-AC-01.4, FAC-F-05 | Rani | Di detail G1.4, pilih tanggal hari **Senin** | Grid per jam: sel 07.00–09.00 dan 13.00–15.00 bertuliskan "Kuliah", sel lain "Tersedia" | Lulus | [bukti](bukti-uji/UI-FAC-15.jpg) |
| UI-FAC-16 | Navigasi | Rani | Klik tautan **Cari ruang** di band detail | Kembali ke halaman pencarian | Lulus | [bukti](bukti-uji/UI-FAC-16.jpg) |
| UI-FAC-17 | FAC-UC-03 (diperbarui di I2) | Rani | Lihat tombol di kartu ruang dan halaman detail | Kartu ruang yang **Tersedia** punya tombol "Pilih ruang ini"; ruang lain tidak. Detail ruang aktif punya tombol "Booking ruang ini", dan sel grid bertuliskan "Tersedia" bisa diklik. Header pencarian punya tombol "Booking saya" | Lulus | [bukti](bukti-uji/UI-FAC-17.jpg) |
| UI-FAC-18 | FAC-AC-11.3 | Yoga | Buka `/facility/ruang` | Halaman 403, dan menu Ruang tidak tampil di sidebar | Lulus | [bukti](bukti-uji/UI-FAC-18.jpg) |
| UI-FAC-19 | FAC-AC-11.2 | Joko | Masuk | Langsung diarahkan ke halaman Verifikasi booking (sejak I5b, lihat UI-FAC-68); beranda Portal tetap bisa dibuka | Lulus | [bukti](bukti-uji/UI-FAC-19.jpg) |
| UI-FAC-20 | FAC-AC-11.2, FAC-F-16 | Sari | Buka menu profil di kanan atas | Tertulis "Admin Fasilitas, unit Sarana Prasarana" | Lulus | [bukti](bukti-uji/UI-FAC-20.jpg) |
| UI-FAC-21 | FAC-AC-01.6, FAC-NF-05 | Rani | Atur DevTools ke lebar 360 px | Tidak ada gulir horizontal; navigasi pindah ke bawah layar; filter dan kartu tetap terbaca dan bisa dipakai | Lulus | [bukti](bukti-uji/UI-FAC-21.jpg) |
| UI-FAC-22 | Regresi Portal | Rani | Buka beranda Portal | Halaman terbuka normal, tanpa galat | Lulus | [bukti](bukti-uji/UI-FAC-22.jpg) |
| UI-FAC-23 | Prototipe revisi 3 (halaman masuk) | – | Buka `/login` di layar lebar (≥1024 px) | Panel kanan sama dengan prototipe: garis oranye "Universitas Brawijaya / Fakultas Ilmu Komputer", judul besar "Masuk ke FilkomHub", tombol oranye "Masuk dengan SSO UB", teks bantuan dengan **Reset akun SSO** tebal, catatan mode dummy berikon labu, dan ornamen sulur dengan teratai di sudut kanan bawah | Lulus | [bukti](bukti-uji/UI-FAC-23.jpg) |
| UI-FAC-24 | FAC-AC-11.4 | – | Di halaman masuk, klik **Simulasikan SSO down**, lalu klik **Masuk dengan SSO UB** | Banner merah "Layanan SSO UB sedang tidak tersedia" tampil, tombol berubah menjadi "Pulihkan SSO", dan menekan Masuk memunculkan pesan "SSO UB tidak merespons..." tanpa berpindah halaman | Lulus | [bukti](bukti-uji/UI-FAC-24.jpg) |
| UI-FAC-25 | FAC-AC-11.4 | – | Klik **Pulihkan SSO**, lalu **Masuk dengan SSO UB** | Banner hilang dan pemilih akun demo terbuka seperti biasa | Lulus | [bukti](bukti-uji/UI-FAC-25.jpg) |

| UI-FAC-26 | Prototipe revisi 3 (halaman masuk), FAC-F-01 | – | Buka `/login` pada hari kerja pukul 07.00–09.59 | Panel kiri: "Hari ini di FILKOM, [hari, tanggal]"; kotak F2.3 dengan "Kosong sekarang sampai 10.00" (Senin) dan garis waktu; kotak "N ruang kosong" dengan "Pukul …, dari 6 ruang yang bisa dibooking"; kotak kegiatan bertuliskan "Belum ada kegiatan terjadwal" (kalender Portal belum ada, lihat catatan T-01) | Lulus | Dijalankan pukul 12.39 WIB (hari Minggu, dalam jam operasional): kotak F2.3 "Kosong sekarang sampai 21.00" dengan garis waktu, "5 ruang kosong" pukul 12.39–13.39, kotak kegiatan "Belum ada kegiatan terjadwal". Kasus "sampai 10.00" di hari kerja teruji di RoomSearchTest. [bukti](bukti-uji/UI-FAC-26.jpg) |
| UI-FAC-27 | Ketahanan halaman masuk | – | Hentikan database (`docker compose stop postgres`), muat ulang `/login`, lalu nyalakan lagi (`docker compose start postgres`) | Halaman masuk tetap tampil; kotak ruang menampilkan "Data ruang sedang tidak bisa dimuat"; tombol masuk tetap ada | Lulus | [bukti](bukti-uji/UI-FAC-27.jpg) |

### Skenario I2: booking inti (SCR-14 sampai SCR-16)

Jalankan **berurutan** dalam satu sesi, setelah `migrate:fresh --seed` pada hari uji. "Senin" berarti hari Senin terdekat setelah hari uji. Langkah ke-1 adalah UI-FAC-17 di tabel I1 (tombol "Pilih ruang ini" dan "Booking saya").

Bila hari uji jatuh pada **Minggu**, booking contoh F2.3 "besok 15.00–17.00" jatuh di Senin dan akan bentrok dengan UI-FAC-36. Pada kasus itu, pakai jam 18:00–19:30 untuk UI-FAC-36.

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-28 | 2 | FAC-AC-02.1, SCR-14 | Rani | Di pencarian Senin 13:00–15:00, klik **Pilih ruang ini** pada F2.3 | Formulir terbuka: penanda langkah 2 dari 3, judul "Isi data kegiatan", tautan "Ganti ruang"; panel kanan berisi papan F2.3, tanggal dan jam, serta "Cek aturan ruang" yang semuanya hijau; tombol **Booking sekarang** dengan keterangan "Langsung Disetujui bila semua aturan terpenuhi" | Lulus | [bukti](bukti-uji/UI-FAC-28.jpg) |
| UI-FAC-29 | 3 | FAC-AC-02.2 | Rani | Kosongkan Nama kegiatan, lalu klik **Booking sekarang** | "Wajib diisi." pada nama kegiatan dan jumlah peserta, "Pilih jenis kegiatan." pada jenis kegiatan, semua berwarna merah; tidak ada booking yang tersimpan | Lulus | [bukti](bukti-uji/UI-FAC-29.jpg) |
| UI-FAC-30 | 4 | FAC-AC-02.3 | Rani | Ubah jam menjadi 11:00–12:00 | Banner kuning "Jam ini tidak tersedia" dengan penyebab "Bentrok dengan jadwal kuliah: Pemrograman Lanjut (TI-B) (10.00–12.30)." langsung tampil. Setelah semua kolom diisi dan dikirim: banner merah "Waktu yang dipilih bentrok" dengan tombol **Lihat jam kosong** | Lulus | [bukti](bukti-uji/UI-FAC-30.jpg) |
| UI-FAC-31 | 5 | FAC-AC-14.2 | Budi | Buka detail G1.4 untuk tanggal **besok**; lalu buka formulir booking G1.4 besok lewat tautan langsung | Detail ruang: peringatan "Tidak bisa dibooking untuk tanggal ini" dengan batas H-2 dan tanpa tombol Booking ruang ini (DEF-08). Formulir: kolom tanggal merah: "Ruang ini harus diajukan paling lambat H-2, yaitu …. Pilih tanggal lain atau ruang lain."; aturan "Diajukan paling lambat H-2" bertanda merah | Lulus | [bukti](bukti-uji/UI-FAC-31.jpg) |
| UI-FAC-32 | 6a | FAC-AC-14.1 | Budi | Buka formulir E3.2, jam 16:00–18:00 | Kolom mulai merah: "Di luar jam operasional ruang ini (07.00–17.00)." | Lulus | [bukti](bukti-uji/UI-FAC-32.jpg) |
| UI-FAC-33 | 6b | Kapasitas | Budi | Buka formulir F4.8, isi jumlah peserta **20** | Kolom peserta merah: "Melebihi kapasitas ruang (10 orang)…"; aturan "Kapasitas 10 orang" merah | Lulus | [bukti](bukti-uji/UI-FAC-33.jpg) |
| UI-FAC-34 | 7 | FAC-AC-02.1, FAC-NF-09 | Rani | Isi lengkap formulir F2.3 Senin 13:00–15:00, lalu kirim | Halaman hasil (langkah 3 dari 3): ikon centang hijau, "Booking disetujui", tag Disetujui, nomor booking `BK-…`, ruang, waktu, kegiatan, peserta, penanggung jawab. Seluruh alur selesai dalam 3 layar. **Catat nomor booking** untuk UI-FAC-41 | Lulus | [bukti](bukti-uji/UI-FAC-34.jpg) |
| UI-FAC-37 | 8 | FAC-AC-03.1, FAC-F-06 | Rani | Buka beranda Portal | Lonceng menunjukkan jumlah belum dibaca bertambah; daftar notifikasi memuat "Booking disetujui: …" berlabel Facility dan tag **Penting**; di **Notifikasi** (pusat notifikasi) item itu juga bertag **Penting** | Lulus | Sejak PR #8 (T-13a) beranda Portal kembali menuliskan tag "Penting"; skrip memeriksa label di pusat notifikasi. [bukti beranda](bukti-uji/UI-FAC-37.jpg), [bukti pusat notifikasi](bukti-uji/UI-FAC-37b.jpg) |
| UI-FAC-35 | 9 | FAC-AC-04.1, FAC-AC-02.1 | Budi | Booking A2.5 (perlu persetujuan) Senin 08:00–10:00 | Tombol berbunyi **Ajukan booking** dengan keterangan "Status awal: Menunggu persetujuan"; halaman hasil "Booking diajukan", ikon jam pasir kuning, tag "Menunggu persetujuan" | Lulus | [bukti](bukti-uji/UI-FAC-35.jpg) |
| UI-FAC-36 | 10 | FAC-AC-04.1 | Arif | Booking F2.3 Senin 15:30–17:00 | Banner biru "Booking atas nama organisasi" tampil; tombol **Ajukan booking**; hasil "Booking diajukan" | Lulus dengan catatan | Hari uji Minggu: memakai 18.00–19.30 sesuai catatan buku uji, karena 15.30–17.00 bentrok dengan booking contoh F2.3 hari Senin. [bukti](bukti-uji/UI-FAC-36.jpg) |
| UI-FAC-38 | 11 | FAC-AC-02.5, SCR-16 | Rani | Buka **Booking saya** dari menu, klik **Ubah waktu** pada booking UI-FAC-34, ganti ke 11:00–12:00 lalu **Simpan perubahan** | Banner merah "Waktu baru belum bisa dipakai" dengan penyebab bentrok jadwal kuliah; jadwal booking tidak berubah | Lulus | [bukti](bukti-uji/UI-FAC-38.jpg) |
| UI-FAC-39 | 12 | FAC-AC-02.5 | Rani | Ubah lagi ke 17:00–19:00 lalu **Simpan perubahan** | Toast "Waktu booking diperbarui."; jadwal di daftar menjadi 17.00–19.00 | Lulus dengan catatan | Hari uji Minggu: memakai 19.30–21.00, karena 17.00–19.00 bentrok dengan pengajuan Arif 18.00–19.30 dari UI-FAC-36. [bukti](bukti-uji/UI-FAC-39.jpg) |
| UI-FAC-40 | 13 | FAC-AC-02.5 | Rani | Klik **Batalkan**, lalu **Ya, batalkan** | Panel konfirmasi "Batalkan booking ini?" tampil lebih dulu; lalu toast "Booking dibatalkan. Ruang langsung tersedia kembali."; booking pindah ke tab Riwayat bertanda Dibatalkan; di pencarian F2.3 Senin 17:00–19:00 kembali Tersedia; Portal menerima notifikasi "Booking dibatalkan: …" | Lulus | [bukti](bukti-uji/UI-FAC-40.jpg) |
| UI-FAC-41 | 14 | Deep link notifikasi | Rani | Buka `/facility/booking?booking=<nomor booking UI-FAC-34>` | Tab Riwayat terbuka otomatis dan baris booking itu disorot biru muda | Lulus | [bukti](bukti-uji/UI-FAC-41.jpg) |
| UI-FAC-42 | 15 | FAC-AC-11.3 | Joko | Buka `/facility/booking/baru?ruang=F2.3` dan `/facility/booking` | Keduanya 403; di pencarian tidak ada tombol "Pilih ruang ini" dan menu "Booking saya" tidak tampil | Lulus | [bukti](bukti-uji/UI-FAC-42.jpg) |
| UI-FAC-43 | 16 | FAC-AC-01.6, FAC-NF-05 | Rani | DevTools lebar 360 px pada formulir dan Booking saya | Tanpa gulir horizontal; panel "Cek aturan ruang" pindah ke bawah formulir; tombol tetap bisa ditekan (tinggi ≥ 40 px) | Lulus | [bukti](bukti-uji/UI-FAC-43.jpg) |

Catatan I2:
- Tombol **Batalkan** berwarna netral, bukan merah: varian merah menunggu catatan T-05. Ini bukan defect.
- Bila UI-FAC-37 atau UI-FAC-40 tidak menampilkan notifikasi, pastikan prasyarat 6 sudah dijalankan, lalu periksa `docker compose logs queue`.

### Skenario I3: persetujuan admin (SCR-17)

Jalankan **berurutan** setelah `migrate:fresh --seed` pada hari uji (boleh langsung setelah skenario I2). Keputusan desain yang diuji: KD-01 (pengajuan boleh bersaing), KD-02 (prioritas akademik hanya penanda), KD-03 (yang bentrok otomatis ditolak), KD-04 (kedaluwarsa bertingkat Penting); lihat `docs/fac/rencana-phase2-FAC.md`. "Lusa" mengikuti data uji (tanggal pengajuan A2.5 milik Arif).

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-44 | 1 | FAC-AC-11.2, SCR-17 | Hendra | Masuk | Langsung diarahkan ke **Persetujuan booking**; menu "Persetujuan booking" tampil di grup Fasilitas, menu "Booking saya" tidak; subjudul "Unit Laboratorium: 2 pengajuan menunggu, … Hanya ruang milik unit Anda yang tampil." | Lulus | [bukti](bukti-uji/UI-FAC-44.jpg) |
| UI-FAC-45 | 2 | FAC-AC-14.3, FAC-AC-04.2 | Hendra | Perhatikan dua kartu G1.4 | Kartu Budi di atas dengan tag **Akademik**, **Prioritas: akademik**, **Bentrok dengan pengajuan lain**; kartu Arif dengan tag Non-akademik, Bentrok dengan pengajuan lain, **Organisasi**. Tiap kartu memuat nama pemesan, PJ, waktu diajukan, nomor booking; "Aturan ruang" bisa dibuka (Buka 07.00–17.00, Maks 4 jam, Ajukan paling lambat H-2) | Lulus | [bukti](bukti-uji/UI-FAC-45.jpg) |
| UI-FAC-46 | 3 | FAC-AC-04.2 | Sari | Masuk | Antrean berisi A2.5 milik Arif (unit Sarpras), tanpa tag bentrok; pengajuan G1.4 tidak tampil. Bila dijalankan berurutan setelah UI-FAC-35 dan 36, pengajuan Sarpras dari skenario itu ikut tampil | Lulus dengan catatan | Antrean berisi 3 pengajuan, bukan hanya A2.5 milik Arif: pengajuan dari skenario I2 (UI-FAC-35 dan 36) ikut tampil karena dijalankan berurutan. Pengajuan unit Lab (G1.4) tetap tidak tampil, sesuai AC-04.2. [bukti](bukti-uji/UI-FAC-46.jpg) |
| UI-FAC-47 | 4 | FAC-AC-14.3, KD-01 | Budi | Cari ruang pada **lusa** 13:00–15:00 | Kartu A2.5 "Sudah dibooking 13.00–15.30 (menunggu persetujuan)" dengan keterangan "Anda tetap bisa mengajukan; admin unit yang memutuskan." dan tombol **Pilih ruang ini**. Di formulir tampil banner biru "Ada pengajuan lain untuk waktu ini". Kirim sebagai **Akademik** → hasil "Booking diajukan" | Lulus | [bukti](bukti-uji/UI-FAC-47.jpg) |
| UI-FAC-48 | 5 | KD-01 | Sari | Buka Persetujuan booking | Antrean (2): pengajuan Budi di atas dengan **Prioritas: akademik**; keduanya bertag Bentrok dengan pengajuan lain | Lulus | [bukti](bukti-uji/UI-FAC-48.jpg) |
| UI-FAC-49 | 6 | KD-01 | Arif lalu Rani | Arif booking F2.3 Senin 18:00–19:30 (hasil "Booking diajukan"). Lalu Rani cari ruang Senin 18:00–19:30 | Bagi Rani, kartu F2.3 "Terpakai, Sudah dibooking 18.00–19.30 (menunggu persetujuan)" **tanpa** tombol Pilih ruang ini (F2.3 ruang langsung disetujui, jadi tidak boleh bersaing). **Catat nomor booking Arif** untuk UI-FAC-53 | Lulus dengan catatan | Hari uji Minggu: pengajuan Arif F2.3 Senin 18.00–19.30 sudah dibuat di UI-FAC-36, jadi dipakai ulang (tidak dibuat ganda). [bukti](bukti-uji/UI-FAC-49.jpg) |
| UI-FAC-50 | 7 | FAC-AC-04.3 | Sari | Klik **Tolak** pada pengajuan A2.5 Arif, kosongkan alasan, klik **Tolak booking**; lalu isi "Ruang dipakai rapat pimpinan." dan kirim lagi | Pertama: kolom alasan merah "Alasan wajib diisi saat menolak…". Kedua: toast "Booking BK-DEMO-0003 ditolak. Alasan dikirim ke pemesan."; tag bentrok pada pengajuan Budi hilang | Lulus | [bukti](bukti-uji/UI-FAC-50.jpg) |
| UI-FAC-51 | 8 | FAC-AC-04.3 | Sari | Klik **Setujui** pada pengajuan A2.5 Budi | Toast "Booking … disetujui. Pemesan sudah diberi tahu." (tanpa penolakan otomatis); pengajuan A2.5 hilang dari antrean (Antrean (0) bila UI-FAC-35 dan 36 tidak dijalankan sebelumnya) | Lulus dengan catatan | Antrean tersisa 2 pengajuan (dari UI-FAC-35 dan 36), bukan 0: data skenario I2 ikut tampil karena dijalankan berurutan. [bukti](bukti-uji/UI-FAC-51.jpg) |
| UI-FAC-52 | 9 | FAC-AC-04.3, KD-03 | Hendra | Klik **Setujui** pada kartu Budi (G1.4), lalu buka tab **Riwayat keputusan** | Toast "Booking BK-DEMO-0004 disetujui. Pemesan sudah diberi tahu. 1 pengajuan yang bentrok otomatis ditolak."; Antrean (0). Riwayat: BK-DEMO-0004 Disetujui dan BK-DEMO-0005 Ditolak, keduanya "Diputuskan oleh Hendra Kurniawan, …", yang ditolak dengan "Alasan: Waktu ini sudah disetujui untuk kegiatan lain…" | Lulus | [bukti](bukti-uji/UI-FAC-52.jpg) |
| UI-FAC-53 | 10 | FAC-AC-04.4, KD-04 | (penguji) lalu Arif | Paksa pengajuan Arif dari UI-FAC-49 lewat waktu mulai: `docker compose exec postgres psql -U filkomhub -d filkomhub -c "update facility.bookings set starts_at = timezone('Asia/Jakarta', now()) - interval '1 minute' where code = '<nomor booking UI-FAC-49>'"`. Tunggu sampai 1 menit (penjadwal), lalu Arif buka **Booking saya** tab Riwayat | Booking itu berstatus **Kedaluwarsa** dengan keterangan "Tidak diputuskan admin sebelum waktu mulai, jadi otomatis kedaluwarsa."; di Portal ada notifikasi Penting "Booking kedaluwarsa: …" | Lulus | [bukti](bukti-uji/UI-FAC-53.jpg) |
| UI-FAC-54 | 11 | FAC-AC-03.1, FAC-AC-04.3 | Arif, lalu Budi | Arif buka beranda Portal dan **Booking saya** tab Riwayat; Budi buka beranda Portal | Arif: notifikasi Penting "Booking ditolak: Seminar Karier BEM" (alasan Sari) dan "Booking ditolak: Pelatihan Git untuk Pengurus"; di Riwayat tertulis "Alasan penolakan: …" untuk keduanya. Budi: notifikasi Penting "Booking disetujui" untuk A2.5 dan G1.4 | Lulus | [bukti](bukti-uji/UI-FAC-54.jpg) |
| UI-FAC-55 | 12 | FAC-AC-11.3, FAC-NF-05 | Rani, Joko, Hendra | Rani dan Joko buka `/facility/persetujuan`; Hendra buka antrean di lebar 360 px | Rani dan Joko: 403 dan menu Persetujuan booking tidak tampil. Hendra di 360 px: tanpa gulir horizontal; tombol Tolak dan Setujui berdampingan selebar kartu | Lulus | [bukti](bukti-uji/UI-FAC-55.jpg) |

Catatan I3:
- Tombol **Tolak** berwarna netral, bukan merah: varian merah menunggu catatan T-05. Menu Persetujuan booking belum menampilkan badge jumlah (catatan T-07). Keduanya bukan defect.
- UI-FAC-53 mengubah data langsung di database untuk mensimulasikan waktu berjalan; jalankan hanya di lingkungan development.

#### Pemeriksaan database setelah skenario I3

Dijalankan **setelah** UI-FAC-44 s.d. 55 selesai, karena membutuhkan data hasil skenario tersebut. Berasal dari daftar pengecekan I3 butir C4 (ditunda sampai uji antarmuka dijalankan).

| ID | Asal | Rujukan | Perintah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| DB-FAC-01 | I3 C4 | FAC-NF-08, KD-03, KD-04 | `docker compose exec postgres psql -U filkomhub -d filkomhub -c "select action, object_id, actor_user_id, created_at from facility.audit_logs where action in ('booking.approve', 'booking.reject', 'booking.auto_reject', 'booking.expire') order by id"` | Ada keempat aksi sesuai skenario: `booking.reject` (UI-FAC-50, pelaku Sari), `booking.approve` (UI-FAC-51 pelaku Sari, UI-FAC-52 pelaku Hendra), `booking.auto_reject` (UI-FAC-52, pelaku Hendra), `booking.expire` (UI-FAC-53, `actor_user_id` kosong karena dilakukan sistem) | Lulus | Hasil: booking.reject\|Sari Wulandari; booking.approve\|Sari Wulandari; booking.approve\|Hendra Kurniawan; booking.auto_reject\|Hendra Kurniawan; booking.expire\|sistem |

### Skenario I4: kelola ruang dan hak akses (SCR-18)

Jalankan **berurutan**, boleh langsung setelah skenario I3. Keputusan desain yang diuji: KD-05 (booking mendatang dibatalkan saat ruang dinonaktifkan), KD-06 (kode tidak bisa diubah, tanpa hapus), KD-07 (akses ditolak dicatat untuk Facility).

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-56 | 1 | FAC-AC-05.2, SCR-18 | Sari | Klik menu **Kelola ruang** | Judul "Kelola ruang dan aturan", subjudul "Ruang milik unit Sarana Prasarana…". Tabel berisi ruang Sarpras saja (A2.5, C1.2, E3.2, F1.1, F2.3, F4.8), tanpa G1.4; C1.2 bertag Nonaktif dengan "Alasan nonaktif: Renovasi plafon"; kolom Jam, Maks, Batas, Persetujuan terisi | Lulus | [bukti](bukti-uji/UI-FAC-56.jpg) |
| UI-FAC-57 | 2 | Validasi masukan | Sari | Klik **Tambah ruang**, isi kode `lab baru`, kapasitas `0`, Buka `17:00`, Tutup `07:00`, lalu **Simpan ruang**. Setelah itu ganti kode ke `F2.3`, isi nama, gedung, kapasitas 10, simpan lagi | Pertama: galat "Gunakan format kode gedung, lantai, dan nomor ruang…", "Wajib diisi." pada nama dan gedung, "Isi kapasitas minimal 1 orang.", "Jam tutup harus setelah jam buka.". Kedua: "Kode F2.3 sudah dipakai ruang lain…" | Lulus | [bukti](bukti-uji/UI-FAC-57.jpg) |
| UI-FAC-58 | 3 | FAC-AC-05.1 | Sari, lalu Rani | Sari: tambah `F3.7`, nama "Ruang Kelas", jenis Kelas, Gedung F, kapasitas 40, fasilitas "Proyektor, AC", aturan bawaan. Rani: buka **Ruang** | Toast "F3.7 Ruang Kelas ditambahkan dan langsung tampil di pencarian ruang."; F3.7 muncul di tabel. Di pencarian Rani, kartu F3.7 "Lantai 3" tampil dengan fasilitas Proyektor dan AC | Lulus | [bukti](bukti-uji/UI-FAC-58.jpg) |
| UI-FAC-59 | 4 | FAC-AC-05.4 | Sari, lalu Rani | Sari: **Ubah** F4.8, kode tampil terkunci; ubah Batas pengajuan ke `1` dan centang **Perlu persetujuan**, simpan. Rani: buka formulir F4.8 untuk **hari ini** | Toast "Perubahan F4.8 disimpan dan berlaku untuk booking baru."; tabel menunjukkan Batas H-1 dan Persetujuan "Perlu". Formulir Rani: kolom tanggal merah "…paling lambat H-1…" dan tombol berubah menjadi **Ajukan booking** | Lulus | [bukti](bukti-uji/UI-FAC-59.jpg) |
| UI-FAC-60 | 5 | FAC-AC-05.3, KD-05 | Sari | Klik **Nonaktifkan** pada F2.3. Klik **Nonaktifkan** tanpa alasan, lalu isi "Renovasi plafon sampai 30 Nov" dan klik lagi | Panel konfirmasi menampilkan banner "N booking mendatang akan dibatalkan" beserta daftarnya (minimal BK-DEMO-0002). Tanpa alasan: galat "Alasan wajib diisi…". Dengan alasan: toast "F2.3 dinonaktifkan. N booking dibatalkan dan pemesannya sudah diberi tahu."; F2.3 bertag Nonaktif | Lulus | [bukti](bukti-uji/UI-FAC-60.jpg) |
| UI-FAC-61 | 6 | FAC-AC-05.3, FAC-AC-03.1 | Rani | Buka beranda Portal, **Booking saya** tab Riwayat, lalu **Ruang** untuk besok 15:00–17:00 | Notifikasi Penting "Booking dibatalkan: ruang dinonaktifkan (Belajar kelompok Basis Data)"; booking itu berstatus Dibatalkan di Riwayat; kartu F2.3 "Tidak tersedia, Ruang nonaktif: Renovasi plafon sampai 30 Nov" | Lulus | [bukti](bukti-uji/UI-FAC-61.jpg) |
| UI-FAC-62 | 7 | FAC-F-09 | Sari, lalu Rani | Sari klik **Aktifkan** pada F2.3. Rani buka **Ruang** untuk besok 15:00–17:00 | Toast "F2.3 aktif kembali dan tampil tersedia di pencarian."; di pencarian Rani F2.3 kembali Tersedia (booking yang dibatalkan tidak hidup lagi) | Lulus | [bukti](bukti-uji/UI-FAC-62.jpg) |
| UI-FAC-63 | 8 | FAC-AC-05.2 | Hendra | Buka **Kelola ruang** | Hanya G1.4 (unit Laboratorium) yang tampil | Lulus | [bukti](bukti-uji/UI-FAC-63.jpg) |
| UI-FAC-64 | 9 | FAC-AC-11.3, KD-07 | Rani, Joko | Rani buka `/facility/kelola-ruang`; Joko buka `/facility/persetujuan` | Keduanya 403; menu Kelola ruang dan Persetujuan booking tidak tampil bagi keduanya. Percobaan diperiksa di DB-FAC-02 | Lulus | [bukti](bukti-uji/UI-FAC-64.jpg) |
| UI-FAC-65 | 10 | FAC-AC-01.6, FAC-NF-05 | Sari | Buka **Kelola ruang** dan formulir **Ubah** di lebar 360 px | Halaman tanpa gulir horizontal; tabel bisa digulir mendatar **di dalam kartunya**; kolom formulir tersusun satu per baris dan tetap bisa diisi | Lulus | [bukti](bukti-uji/UI-FAC-65.jpg) |

Catatan I4:
- Tombol **Nonaktifkan** di tabel berwarna netral (T-05); bukan defect.
- Percobaan akses ditolak baru dicatat untuk modul Facility (KD-07); untuk modul lain menunggu T-08.

#### Pemeriksaan database setelah skenario I4

| ID | Asal | Rujukan | Perintah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| DB-FAC-02 | I4 | FAC-NF-08, FAC-AC-05.4, FAC-AC-11.3 | `docker compose exec postgres psql -U filkomhub -d filkomhub -c "select action, object_type, object_id, actor_user_id, old_values->>'lead_days' as lead_lama, new_values->>'lead_days' as lead_baru, created_at from facility.audit_logs where action like 'room.%' or action in ('booking.cancel_room_inactive', 'access.denied') order by id"` | Berurutan sesuai skenario: `room.create` F3.7; `room.update` F4.8 dengan lead_lama 0 dan lead_baru 1; `room.deactivate` F2.3; `booking.cancel_room_inactive` untuk tiap booking terdampak; `room.activate` F2.3; `access.denied` dengan `object_id` `facility.manage.index` (Rani) dan `facility.approvals.index` (Joko). Semua aksi ruang berpelaku Sari | Lulus | Jumlah baris: 12 |

### Skenario I5a: pengingat 1 jam sebelum mulai (FAC-F-19)

Waktu disimulasikan dengan menggeser jadwal booking lewat SQL, karena pengingat dikirim penjadwal 1 jam sebelum mulai.

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-66 | 1 | FAC-AC-03.2 | Rani, lalu penguji | Rani booking **E3.2** (langsung disetujui; F4.8 sudah perlu persetujuan sejak UI-FAC-59) untuk lusa 10:00–12:00 dan catat nomornya. Penguji menggeser booking itu agar mulai 30 menit lagi: `docker compose exec postgres psql -U filkomhub -d filkomhub -c "update facility.bookings set starts_at = timezone('Asia/Jakarta', now()) + interval '30 minutes', ends_at = timezone('Asia/Jakarta', now()) + interval '90 minutes' where code = '<nomor booking>'"`. Tunggu sampai 1 menit, lalu Rani buka beranda Portal | Lonceng bertambah satu; notifikasi Info berlabel Facility "Pengingat: <nama kegiatan> mulai pukul <jam>" berisi kode ruang E3.2, tanggal, dan jam | Lulus | [bukti](bukti-uji/UI-FAC-66.jpg) |
| UI-FAC-67 | 2 | FAC-NF-10 | Rani | Tunggu 2 menit lagi, lalu muat ulang beranda Portal | Tidak ada pengingat kedua untuk booking yang sama | Lulus | [bukti](bukti-uji/UI-FAC-67.jpg) |

#### Pemeriksaan database I5a

| ID | Asal | Rujukan | Perintah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| DB-FAC-03 | I5a | FAC-F-19, FAC-AC-02.5 | Setelah UI-FAC-67, Rani **Ubah waktu** booking itu ke besok 10:00–12:00 di Booking saya. Lalu: `docker compose exec postgres psql -U filkomhub -d filkomhub -c "select code, starts_at, reminder_sent_at from facility.bookings where code = '<nomor booking UI-FAC-66>'"` | `reminder_sent_at` kosong lagi (pengingat akan dikirim ulang 1 jam sebelum waktu baru) dan `starts_at` sesuai waktu baru | Lulus | Hasil: 2026-11-30 10:00\|kosong [bukti](bukti-uji/DB-FAC-03.jpg) |

### Skenario I5b: verifikasi booking oleh petugas keamanan (FAC-F-12)

Boleh dijalankan setelah skenario sebelumnya. Booking contoh E3.2 hari ini 09.00–11.00 (Budi, Disetujui) dipakai sebagai booking sah.

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-68 | 1 | FAC-AC-11.2 | Joko | Masuk | Langsung diarahkan ke **Verifikasi booking**; menu "Verifikasi booking" tampil di grup Fasilitas; panel kanan meminta "Pilih ruang" | Lulus | [bukti](bukti-uji/UI-FAC-68.jpg) |
| UI-FAC-69 | 2 | FAC-AC-07.1, 07.3 | Joko | Pilih ruang **E3.2**, tanggal hari ini | Tampil papan E3.2 dan "Sidang Skripsi: Rekomendasi Mata Kuliah", "Pemesan Budi Santoso", 09.00–11.00, bertag **Sah** (atau **Sedang berlangsung** dengan latar hijau bila dibuka pukul 09.00–11.00). Nomor booking, jumlah peserta, dan penanggung jawab **tidak** ditampilkan | Lulus | [bukti](bukti-uji/UI-FAC-69.jpg) |
| UI-FAC-70 | 3 | FAC-AC-07.2 | Arif, lalu Joko | Arif booking **A2.5** (perlu persetujuan) untuk 3 hari lagi 13:00–15:00 (jam tanpa kuliah), hasil "Booking diajukan". Joko pilih A2.5 dan tanggal itu | "Tidak ada booking sah" dengan keterangan "Tidak ada booking yang disetujui di A2.5 pada …"; pengajuan Arif yang masih menunggu tidak ditampilkan | Lulus | [bukti](bukti-uji/UI-FAC-70.jpg) |
| UI-FAC-71 | 4 | FAC-AC-07.2 | Joko | Pilih ruang **C1.2** | "Tidak ada booking sah"; pilihan C1.2 di daftar bertanda "(nonaktif)" | Lulus | [bukti](bukti-uji/UI-FAC-71.jpg) |
| UI-FAC-72 | 5 | FAC-AC-11.3 | Rani, Sari | Buka `/facility/verifikasi` | Keduanya 403; menu Verifikasi booking tidak tampil | Lulus | [bukti](bukti-uji/UI-FAC-72.jpg) |
| UI-FAC-73 | 6 | FAC-NF-05 | Joko | Buka Verifikasi booking di lebar 360 px | Tanpa gulir horizontal; pilihan ruang dan tanggal berada di atas daftar booking | Lulus | [bukti](bukti-uji/UI-FAC-73.jpg) |

#### Pemeriksaan database I5b

| ID | Asal | Rujukan | Perintah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| DB-FAC-04 | I5b | FAC-AC-07.4, FAC-NF-08 | `docker compose exec postgres psql -U filkomhub -d filkomhub -c "select action, object_id, actor_user_id, new_values, created_at from facility.audit_logs where action = 'booking.verify_view' order by id"` | Satu baris untuk tiap pemeriksaan di UI-FAC-69 s.d. 71 (E3.2, A2.5, C1.2), pelaku Joko, berisi tanggal dan jumlah booking sah (`approved_bookings`: 1, 0, 0); membuka halaman tanpa memilih ruang tidak dicatat. Percobaan Rani dan Sari tercatat sebagai `access.denied` | Lulus | Pemeriksaan: E3.2\|1\|Joko Susilo; A2.5\|0\|Joko Susilo; A2.5\|0\|Joko Susilo; C1.2\|0\|Joko Susilo; E3.2\|1\|Joko Susilo |

### Skenario I5c: laporan kerusakan (FAC-F-13)

Siapkan dua berkas di laptop: satu foto JPG/PNG di bawah 5 MB, dan satu berkas di atas 5 MB (atau berkas PDF untuk uji jenis berkas).

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-74 | 1 | FAC-UC-13 | Rani | Buka **Ruang**, lalu **Detail** F2.3, klik **Lapor kerusakan** | Header pencarian punya tombol "Lapor kerusakan"; dari detail ruang, halaman "Lapor kerusakan fasilitas" terbuka dengan ruang F2.3 sudah terpilih; menu "Lapor kerusakan" ada di sidebar | Lulus | [bukti](bukti-uji/UI-FAC-74.jpg) |
| UI-FAC-75 | 2 | FAC-AC-08.1 | Rani | Kosongkan ruang dan deskripsi, klik **Kirim laporan**; lalu pilih F2.3, isi deskripsi `rusak`, kirim lagi | Pertama: "Pilih ruang yang rusak." dan "Jelaskan kerusakannya."; kedua: "Jelaskan kerusakannya minimal 10 karakter…" | Lulus | [bukti](bukti-uji/UI-FAC-75.jpg) |
| UI-FAC-76 | 3 | FAC-AC-08.1 | Rani | Pilih berkas di atas 5 MB; lalu pilih berkas PDF | Galat "Foto maksimal 5 MB…" untuk berkas besar; "Berkas harus berupa foto JPG, PNG, atau WebP." untuk PDF; laporan tidak terkirim | Lulus | [bukti](bukti-uji/UI-FAC-76.jpg) |
| UI-FAC-77 | 4 | FAC-AC-08.1 | Rani | Isi deskripsi "Proyektor tidak menyala, kabel HDMI putus", pilih foto yang sah, klik **Kirim laporan**; lalu buka beranda Portal | Pratinjau foto tampil sebelum dikirim; toast "Laporan DR-… terkirim ke petugas pemeliharaan."; "Laporan saya" memuat laporan itu dengan status **Baru**, nomor DR-…, dan waktu; Portal: notifikasi Info "Laporan kerusakan diterima" | Lulus | [bukti](bukti-uji/UI-FAC-77.jpg) |
| UI-FAC-78 | 5 | FAC-AC-08.2 | Agus | Masuk | Langsung ke **Antrean perbaikan**; tab "Aktif (N)"; kartu F2.3 di urutan teratas (terbaru) berisi deskripsi, "Pelapor Rani Putri Lestari", waktu, nomor DR-…, tautan **Lihat foto** yang membuka foto | Lulus | [bukti](bukti-uji/UI-FAC-78.jpg) |
| UI-FAC-79 | 6 | FAC-AC-08.3 | Agus, lalu Rani | Agus klik **Proses**. Rani buka Portal dan Lapor kerusakan | Toast "Laporan DR-… kini Diproses. Pelapor sudah diberi tahu."; status Diproses. Rani: notifikasi "Laporan kerusakan DR-…: Diproses"; di Laporan saya status Diproses | Lulus | [bukti](bukti-uji/UI-FAC-79.jpg) |
| UI-FAC-80 | 7 | FAC-AC-08.3, 08.4 | Agus, lalu Rani | Agus klik **Tandai selesai**, lalu **Tutup laporan**, lalu buka tab **Riwayat** | Status Selesai lalu laporan hilang dari tab Aktif; di Riwayat tertulis "Ditutup …". Rani: notifikasi "…: Selesai"; Laporan saya menampilkan Selesai dan "Ditutup" | Lulus | [bukti](bukti-uji/UI-FAC-80.jpg) |
| UI-FAC-81 | 8 | FAC-AC-11.3 | Prof. Wahyu, Rani | Prof. Wahyu buka `/facility/kerusakan`; Rani buka `/facility/pemeliharaan` | Keduanya 403 dan tercatat sebagai `access.denied` | Lulus | [bukti](bukti-uji/UI-FAC-81.jpg) |
| UI-FAC-82 | 9 | FAC-NF-05 | Rani, Agus | Buka Lapor kerusakan dan Antrean perbaikan di lebar 360 px | Tanpa gulir horizontal; "Laporan saya" turun ke bawah formulir; tombol status tetap bisa ditekan | Lulus | [bukti](bukti-uji/UI-FAC-82.jpg) |

#### Pemeriksaan database I5c

| ID | Asal | Rujukan | Perintah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| DB-FAC-05 | I5c | FAC-AC-08.1, 08.3, FAC-NF-08 | `docker compose exec postgres psql -U filkomhub -d filkomhub -c "select d.id, d.status, d.photo_path is not null as ada_foto, d.closed_at, h.status as riwayat, h.actor_user_id from facility.damage_reports d join facility.damage_report_histories h on h.damage_report_id = d.id order by d.id, h.id"` | Laporan UI-FAC-77 punya foto, status Selesai, `closed_at` terisi; riwayat Baru (pelaku Rani), Diproses dan Selesai (pelaku Agus) | Lulus | Hasil: Selesai\|t\|t\|Baru\|Rani Putri Lestari; Selesai\|t\|t\|Diproses\|Agus Setiawan; Selesai\|t\|t\|Selesai\|Agus Setiawan |

### Skenario I5d: tautan formulir dari Portal (FAC-F-20)

Helpdesk Portal belum memakai tautan ini (pekerjaan rekan POR, catatan T-09), jadi tautan dibuka langsung di browser seperti yang nanti dilakukan Portal. Kontraknya ada di `docs/fac/kontrak-portal.md`.

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-83 | 1 | FAC-AC-02.7 | (belum masuk), lalu Rani | Keluar dulu. Buka `http://localhost:8080/facility/booking/baru?ruang=F2.3&asal=helpdesk`, lalu masuk lewat SSO sebagai Rani | Diarahkan ke halaman masuk; setelah memilih Rani langsung kembali ke **Isi data kegiatan** dengan ruang F2.3 dan banner biru "Diarahkan dari helpdesk … tidak dibuat tiket helpdesk ganda." | Lulus | [bukti](bukti-uji/UI-FAC-83.jpg) |
| UI-FAC-84 | 2 | FAC-AC-02.7 | Rani | Buka `/facility/kerusakan?ruang=f2.3&asal=helpdesk` (kode huruf kecil) | Halaman Lapor kerusakan dengan F2.3 terpilih dan banner "Diarahkan dari helpdesk … Kerusakan fasilitas ditangani lewat formulir ini…" | Lulus | [bukti](bukti-uji/UI-FAC-84.jpg) |
| UI-FAC-85 | 3 | FAC-F-20 | Rani | Buka `/facility/ruang?asal=helpdesk` (tanpa ruang), lalu klik **Pilih ruang ini** pada ruang yang tersedia | Pencarian ruang dengan banner helpdesk; formulir yang terbuka tetap membawa banner helpdesk (parameter `asal` diteruskan) | Lulus | [bukti](bukti-uji/UI-FAC-85.jpg) |
| UI-FAC-86 | 4 | Regresi | Rani | Buka `/facility/booking/baru?ruang=F2.3` (tanpa `asal`) | Formulir normal tanpa banner helpdesk | Lulus | [bukti](bukti-uji/UI-FAC-86.jpg) |
| UI-FAC-87 | 5 | FAC-AC-11.3 | Prof. Wahyu | Buka `/facility/kerusakan?ruang=F2.3&asal=helpdesk` | 403 (pimpinan bukan pelapor) dan tercatat sebagai `access.denied` | Lulus | [bukti](bukti-uji/UI-FAC-87.jpg) |

### Skenario I5e: laporan utilisasi (FAC-F-15)

Keputusan yang diuji: KD-08 (terpakai = kuliah + booking disetujui; tersedia = jam operasional dikurangi perawatan) dan KD-10 (semua hari dihitung, format CSV, penulis XLSX sendiri). Siapkan Microsoft Excel atau LibreOffice untuk membuka unduhan.

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-88 | 1 | FAC-AC-10.1, 10.4 | Prof. Wahyu | Masuk | Langsung ke **Laporan utilisasi ruang**; periode bawaan bulan berjalan; band menampilkan persentase utilisasi total; tabel dikelompokkan per unit (Sarana Prasarana, Laboratorium) dengan baris Subtotal dan Total; tidak ada nama pemesan atau nama kegiatan | Lulus | [bukti](bukti-uji/UI-FAC-88.jpg) |
| UI-FAC-89 | 2 | FAC-AC-10.2 | Prof. Wahyu | Pilih Unit **Laboratorium** | Hanya G1.4 yang tampil, dengan Subtotal Laboratorium | Lulus | [bukti](bukti-uji/UI-FAC-89.jpg) |
| UI-FAC-90 | 3 | Validasi masukan | Prof. Wahyu | Isi "Sampai tanggal" lebih awal dari "Dari tanggal" | Pesan merah "Tanggal akhir harus sama dengan atau setelah tanggal awal."; tabel kosong | Lulus | [bukti](bukti-uji/UI-FAC-90.jpg) |
| UI-FAC-91 | 4 | FAC-AC-10.1, KD-08 | Prof. Wahyu | Pilih Semua unit, periode satu minggu Senin s.d. Minggu yang tidak ada perawatan di F2.3 | Baris F2.3: Jam tersedia **98,0** (14 jam x 7 hari), Jam kuliah **12,5** (5 kuliah x 2,5 jam); Jam terpakai = kuliah + booking disetujui pada minggu itu; Utilisasi = terpakai / 98 | Lulus | Periode 2026-12-07 s.d. 2026-12-13; baris F2.3: F2.3 Ruang Kelas 48 98,0 12,5 0,0 12,5 0 12,8% [bukti](bukti-uji/UI-FAC-91.jpg) |
| UI-FAC-92 | 5 | FAC-AC-10.3 | Prof. Wahyu | Klik **Unduh CSV**, buka berkasnya di Excel | Kolom terpisah dengan benar (bukan satu kolom), angka berdesimal koma, huruf Indonesia tampil benar; isi sama dengan tabel di layar termasuk Subtotal dan Total | Lulus dengan catatan | Isi berkas diperiksa secara program (BOM, 11 kolom, titik koma, desimal koma, baris sama dengan layar); pembukaan langsung di Excel perlu dicek manual. Berkas disimpan sebagai UI-FAC-92.csv. [bukti](bukti-uji/UI-FAC-92.jpg) |
| UI-FAC-93 | 6 | FAC-AC-10.3, KD-10 | Prof. Wahyu | Klik **Unduh XLSX**, buka di Excel | Berkas terbuka tanpa peringatan "rusak"; lembar "Utilisasi" berisi judul, periode, unit, tabel yang sama dengan layar; kolom angka dapat dijumlahkan (tersimpan sebagai angka) | Lulus dengan catatan | Arsip ZIP utuh, 5 bagian SpreadsheetML, XML valid, angka tersimpan sebagai angka; pembukaan langsung di Excel perlu dicek manual. Berkas disimpan sebagai UI-FAC-93.xlsx. [bukti](bukti-uji/UI-FAC-93.jpg) |
| UI-FAC-94 | 7 | FAC-AC-10.2 | Sari | Buka menu **Laporan utilisasi** | Hanya ruang unit Sarana Prasarana; pilihan unit diganti teks "Sarana Prasarana" (tidak bisa memilih unit lain) | Lulus | [bukti](bukti-uji/UI-FAC-94.jpg) |
| UI-FAC-95 | 8 | FAC-AC-11.3 | Rani, Joko | Rani buka `/facility/laporan`; Joko buka `/facility/laporan/unduh/csv?dari=2026-11-01&sampai=2026-11-30` | Keduanya 403 dan tercatat sebagai `access.denied` | Lulus | [bukti](bukti-uji/UI-FAC-95.jpg) |
| UI-FAC-96 | 9 | FAC-NF-05 | Prof. Wahyu | Buka laporan di lebar 360 px | Halaman tanpa gulir horizontal; tabel bisa digulir mendatar di dalam kartunya | Lulus | [bukti](bukti-uji/UI-FAC-96.jpg) |

#### Pemeriksaan database I5e

| ID | Asal | Rujukan | Perintah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| DB-FAC-06 | I5e | FAC-NF-08 | `docker compose exec postgres psql -U filkomhub -d filkomhub -c "select action, actor_user_id, new_values, created_at from facility.audit_logs where action = 'report.export' order by id"` | Satu baris untuk tiap unduhan di UI-FAC-92 dan 93, berisi format (`csv`/`xlsx`), periode, dan unit; pelaku Prof. Wahyu | Lulus | Hasil: csv\|Prof. Wahyu Hidayat; xlsx\|Prof. Wahyu Hidayat |

### Skenario I6: jadwal perawatan (FAC-F-14)

Keputusan yang diuji: KD-11 (booking yang bentrok ditampilkan, lalu dibatalkan setelah admin mengonfirmasi). "Lusa" dan "3 hari lagi" dihitung dari hari uji.

| ID | Langkah ke- | Rujukan | Akun | Langkah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|---|
| UI-FAC-97 | 1 | FAC-AC-09.1 | Sari | Klik menu **Jadwal perawatan** | Judul "Jadwal perawatan" dengan subjudul unit Sarana Prasarana; tab "Berjalan dan mendatang" memuat perawatan contoh F4.8 "Perbaikan AC" bila belum lewat; tombol **Jadwalkan perawatan** | Lulus | [bukti](bukti-uji/UI-FAC-97.jpg) |
| UI-FAC-98 | 2 | FAC-AC-09.1, 09.2 | Sari, lalu Rani | Sari: jadwalkan F4.8 **lusa** 10:00–12:00, keterangan "Ganti lampu", tanpa pengulangan. Rani: cari ruang lusa 10:00–12:00 | Toast "Perawatan F4.8 dijadwalkan."; jadwal muncul bertag Terjadwal. Di pencarian Rani, F4.8 "Tidak tersedia, Jadwal perawatan: Ganti lampu (10.00–12.00)" | Lulus | [bukti](bukti-uji/UI-FAC-98.jpg) |
| UI-FAC-99 | 3 | Validasi masukan | Sari | Coba simpan: (a) jam selesai sebelum jam mulai; (b) centang "Ulangi setiap minggu" tanpa tanggal akhir; (c) F4.8 lusa 11:00–13:00 (bertumpuk dengan "Ganti lampu") | (a) "Waktu selesai harus setelah waktu mulai."; (b) "Isi tanggal akhir pengulangan…"; (c) "Sudah ada perawatan di F4.8 pada … (Ganti lampu)…" | Lulus | [bukti](bukti-uji/UI-FAC-99.jpg) |
| UI-FAC-100 | 4 | FAC-AC-09.3, KD-11 | Rani, lalu Sari | Rani booking **E3.2** untuk 3 hari lagi 13:00–15:00 (hasil Disetujui). Sari jadwalkan E3.2 di tanggal itu 12:00–16:00, keterangan "Servis proyektor", klik **Simpan jadwal** | Banner kuning "1 booking bentrok dengan jadwal ini" beserta daftar booking Rani; tombol berubah menjadi **Simpan dan batalkan 1 booking terdampak**. Setelah diklik: toast "… 1 booking dibatalkan dan pemesannya sudah diberi tahu." | Lulus | [bukti](bukti-uji/UI-FAC-100.jpg) |
| UI-FAC-101 | 5 | FAC-AC-09.3 | Rani | Buka beranda Portal dan **Booking saya** tab Riwayat | Notifikasi Penting "Booking dibatalkan: ruang dijadwalkan perawatan (…)" berisi keterangan "Servis proyektor"; booking E3.2 berstatus Dibatalkan | Lulus | [bukti](bukti-uji/UI-FAC-101.jpg) |
| UI-FAC-102 | 6 | FAC-F-14, FAC-AC-09.4 | Hendra | Jadwalkan G1.4 mulai minggu depan 10:00–12:00, "Pembersihan PC", centang **Ulangi setiap minggu** sampai 3 minggu kemudian. Lalu **Batalkan** kejadian pertama, dan **Batalkan seri ini dan seterusnya** pada kejadian ketiga | Toast "… (4 kejadian mingguan)."; empat baris bertuliskan "Mingguan sampai …". Setelah pembatalan hanya kejadian kedua yang tersisa | Lulus | [bukti](bukti-uji/UI-FAC-102.jpg) |
| UI-FAC-103 | 7 | FAC-AC-09.4 | (penguji), Sari, Rani | Jadikan "Ganti lampu" sedang berlangsung: `docker compose exec postgres psql -U filkomhub -d filkomhub -c "update facility.maintenance_schedules set starts_at = timezone('Asia/Jakarta', now()) - interval '10 minutes', ends_at = timezone('Asia/Jakarta', now()) + interval '2 hours' where note = 'Ganti lampu'"`. Sari muat ulang Jadwal perawatan dan klik **Akhiri sekarang**. Rani cari F4.8 untuk jam berikutnya | Sebelum diakhiri: bertag **Berlangsung** dengan tombol Akhiri sekarang. Sesudahnya: toast "Perawatan F4.8 diakhiri. Ruang langsung tersedia kembali."; jadwal pindah ke tab Riwayat; F4.8 tidak lagi bertanda perawatan di pencarian | Lulus | [bukti](bukti-uji/UI-FAC-103.jpg) |
| UI-FAC-104 | 8 | FAC-AC-11.3 | Agus | Buka `/facility/perawatan` | 403 dan tercatat sebagai `access.denied`; menu Jadwal perawatan tidak tampil | Lulus | [bukti](bukti-uji/UI-FAC-104.jpg) |
| UI-FAC-105 | 9 | FAC-NF-05 | Sari | Buka formulir Jadwalkan perawatan di lebar 360 px | Tanpa gulir horizontal; kolom tanggal dan jam tersusun rapi; tombol konfirmasi tetap bisa ditekan | Lulus | [bukti](bukti-uji/UI-FAC-105.jpg) |

#### Pemeriksaan database I6

| ID | Asal | Rujukan | Perintah | Hasil yang diharapkan | Hasil | Catatan |
|---|---|---|---|---|---|---|
| DB-FAC-07 | I6 | FAC-AC-09.3, 09.4, FAC-NF-08 | `docker compose exec postgres psql -U filkomhub -d filkomhub -c "select action, object_id, actor_user_id, created_at from facility.audit_logs where action like 'maintenance.%' or action = 'booking.cancel_maintenance' order by id"` | `maintenance.create` untuk tiap kejadian (UI-FAC-98, 100, 102), `booking.cancel_maintenance` untuk booking Rani (UI-FAC-100), `maintenance.cancel` tiga baris (UI-FAC-102), `maintenance.finish` (UI-FAC-103); pelaku sesuai admin unitnya | Lulus | Jumlah baris: 11 |

## Ringkasan hasil

| Jumlah skenario | Lulus | Gagal | Tidak diuji |
|---|---|---|---|
| 105 skenario UI + 7 pemeriksaan database (DB-FAC-01 s.d. 07) | 112 (108 lulus, 4 lulus dengan catatan) | 0 | 0 |

Kesimpulan penguji (putaran akhir, 30 Nov 10.38–10.58 WIB): seluruh 112 pemeriksaan lulus pada `main` final yang juga dideploy ke Azure. Empat "lulus dengan catatan" tersisa: UI-FAC-46 dan 51 (data skenario sebelumnya ikut tampil di antrean), UI-FAC-92 dan 93 (CSV/XLSX diperiksa secara program). Karena hari uji Senin, penyesuaian jam hari Minggu (UI-FAC-36, 39, 49) tidak diperlukan lagi.

Kesimpulan penguji (setelah revisi ADV dan POR, 29 Nov 17.28–17.50 WIB): seluruh 112 pemeriksaan lulus, termasuk tautan helpdesk Portal ke formulir Facility (UI-FAC-83, 84) yang kini memakai `FacilityLinks`. Skrip UI-FAC-31, 97, dan 103 tidak lagi bergantung jam (dijalankan setelah 16.00 dan lulus).

Kesimpulan penguji (setelah ADV digabung, 29 Nov 14.22–14.42 WIB): seluruh 112 pemeriksaan lulus. UI-FAC-01 kini menerima minimal 9 akun demo karena ADV menambah 3 (12 akun). Staf ULT dan Staf Akademik mendapat akses Facility seperti dosen (KD-12), diuji di PHPUnit.

Kesimpulan penguji (verifikasi integrasi FAC + POR, 29 Nov 12.36–12.56 WIB): setelah FAC dan POR digabung ke `main`, seluruh 112 pemeriksaan lulus. Putaran pertama setelah integrasi gagal di UI-FAC-37 karena beranda Portal baru tidak menuliskan "Penting"; skrip uji disesuaikan untuk memeriksa label itu di pusat notifikasi, tanpa perubahan kode aplikasi. Putaran kedua lulus semua, lalu diulang setelah aset CSS dibangun ulang (view POR menambah kelas Tailwind) agar screenshot halaman Portal menampilkan tampilan sebenarnya. UI-FAC-26 lulus tanpa catatan karena dijalankan di jam operasional. Rincian di `TESTING.md` T-LOG-27.

Kesimpulan sebelum integrasi: seluruh skenario lulus pada putaran ketiga setelah perbaikan DEF-03 dan DEF-04 serta perbaikan skrip uji. DEF-05 (kunci penjadwal 24 jam) ditemukan di putaran kedua; putaran ketiga memakai `schedule:clear-cache` setelah UI-FAC-27, lalu DEF-05 diperbaiki dan diverifikasi sesudah uji D (TESTING.md T-LOG-25). Catatan yang tersisa saat itu: UI-FAC-26 perlu dijalankan di hari kerja 07.00–09.59 (tertutup di putaran integrasi); UI-FAC-92 dan 93 perlu dibuka manual di Excel; kontrol bawaan browser (pilih berkas, tanggal, jam) di Chromium otomatis tampil berformat Inggris/AS sehingga perlu dilihat di browser berbahasa Indonesia saat UAT. Rincian di `docs/fac/log-uji-d-putaran-2.md`.
