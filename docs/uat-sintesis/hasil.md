# Hasil UAT sintesis FilkomHub

> **SIMULASI UAT DENGAN DATA SINTESIS, BUKAN PESERTA NYATA (atas izin dosen pengampu).**
>
> Bukan pengamatan terhadap pengguna sungguhan. Angka berasal dari model KLM dan persona Tahap 4
> dengan seed 20261130; dibuat ulang dengan `py -I tests/UatSintesis/uat_sintesis.py`.

## Ringkasan

| Tugas | Modul | Rujukan | Peserta sintesis | Berhasil | Median waktu | Waktu terlama | Batas | Rata-rata SUS | Kriteria |
|---|---|---|---|---|---|---|---|---|---|
| U1 Mengajukan tiket helpdesk terkait KRS | POR | POR-NF-11 | 10 | 10/10 | 60.5 s | 135.0 s | 180 s | 74.2 | ≥ 9/10 berhasil dan SUS ≥ 70: **terpenuhi** |
| U2 Membooking ruang untuk 20 orang esok hari pukul 13.00 | FAC | FAC-NF-09 | 10 | 10/10 | 38.2 s | 52.3 s | 180 s | 74.5 | ≥ 9/10 berhasil dan SUS ≥ 70: **terpenuhi** |
| U3 Menemukan pengumuman Wajib dan membuka lampirannya | POR | POR-AC-01.2 | 5 | 5/5 | 9.7 s | 9.9 s | 60 s | 85.5 | semua berhasil: **terpenuhi** |
| U4 Menyebutkan syarat kelulusan yang belum terpenuhi dari dasbor | ADV | Bagian A §9 | 5 | 5/5 | 6.4 s | 8.4 s | 60 s | 79.0 | semua berhasil: **terpenuhi** |
| U5 Menyetujui satu booking dan menolak satu booking dengan alasan | FAC | FAC-AC-04.3 | 3 | 3/3 | 17.9 s | 19.4 s | 180 s | 84.2 | tanpa kesalahan aksi: **terpenuhi** |

## Metode

| Komponen | Isi |
|---|---|
| Waktu operator KLM | P 1.1 s, K 0.28 s, H 0.4 s, M 1.35 s (Card, Moran, Newell 1983) |
| Persona | mahasiswa_baru: faktor 1.35, peluang salah 0.12; mahasiswa: faktor 1.0, peluang salah 0.06; dosen: faktor 1.25, peluang salah 0.08; admin: faktor 0.95, peluang salah 0.05 |
| Variasi antar orang | Log-normal, simpangan 25% |
| Salah langkah | Menambah 40–120% waktu dasar + 10 s; 35% di antaranya berakhir gagal |
| SUS | 10 butir 1–5 dari kepuasan laten per persona dan kelancaran tugas; skor (Brooke 1996) |
| Keterbatasan | KLM memodelkan pengguna yang sudah tahu langkahnya; waktu pengguna pertama kali bisa jauh lebih lama. Simulasi tidak menangkap kebingungan nyata, masalah keterbacaan, atau konteks penggunaan, dan skor SUS sintesis tidak mencerminkan pendapat pengguna. Harus diganti UAT dengan peserta nyata bila waktu memungkinkan |

## U1: Mengajukan tiket helpdesk terkait KRS

Langkah yang dimodelkan: Bantuan, Ajukan tiket, pilih topik KRS, prodi, jenis layanan, ketik judul (±25 karakter) dan deskripsi (±80 karakter), Kirim. Waktu KLM dasar 50.4 s, 3 layar.

| Peserta sintesis | Persona | Waktu | Salah langkah | Berhasil | SUS |
|---|---|---|---|---|---|
| S-U1-01 | mahasiswa_baru | 135.0 s | ya | ya | 42.5 |
| S-U1-02 | mahasiswa_baru | 77.9 s | tidak | ya | 67.5 |
| S-U1-03 | mahasiswa_baru | 75.8 s | tidak | ya | 72.5 |
| S-U1-04 | mahasiswa_baru | 59.4 s | tidak | ya | 62.5 |
| S-U1-05 | mahasiswa | 61.9 s | tidak | ya | 85.0 |
| S-U1-06 | mahasiswa | 55.7 s | tidak | ya | 90.0 |
| S-U1-07 | mahasiswa | 35.5 s | tidak | ya | 75.0 |
| S-U1-08 | mahasiswa | 33.8 s | tidak | ya | 92.5 |
| S-U1-09 | mahasiswa | 44.2 s | tidak | ya | 77.5 |
| S-U1-10 | mahasiswa | 61.7 s | tidak | ya | 77.5 |

## U2: Membooking ruang untuk 20 orang esok hari pukul 13.00

Langkah yang dimodelkan: Ruang, isi tanggal besok, jam 13.00 dan 15.00, kapasitas 20, Pilih ruang ini, ketik nama kegiatan (±20 karakter), pilih jenis, ketik peserta, Booking sekarang. Waktu KLM dasar 29.9 s, 3 layar.

| Peserta sintesis | Persona | Waktu | Salah langkah | Berhasil | SUS |
|---|---|---|---|---|---|
| S-U2-01 | mahasiswa_baru | 18.4 s | tidak | ya | 67.5 |
| S-U2-02 | mahasiswa_baru | 44.2 s | tidak | ya | 85.0 |
| S-U2-03 | mahasiswa | 39.7 s | tidak | ya | 82.5 |
| S-U2-04 | mahasiswa | 30.5 s | tidak | ya | 90.0 |
| S-U2-05 | mahasiswa | 27.1 s | tidak | ya | 75.0 |
| S-U2-06 | mahasiswa | 52.3 s | ya | ya | 60.0 |
| S-U2-07 | mahasiswa | 49.4 s | tidak | ya | 85.0 |
| S-U2-08 | dosen | 26.4 s | tidak | ya | 75.0 |
| S-U2-09 | dosen | 41.1 s | tidak | ya | 62.5 |
| S-U2-10 | dosen | 36.7 s | tidak | ya | 62.5 |

## U3: Menemukan pengumuman Wajib dan membuka lampirannya

Langkah yang dimodelkan: Beranda (pengumuman Wajib di urutan teratas), buka pengumuman, unduh lampiran. Waktu KLM dasar 7.4 s, 2 layar.

| Peserta sintesis | Persona | Waktu | Salah langkah | Berhasil | SUS |
|---|---|---|---|---|---|
| S-U3-01 | mahasiswa_baru | 9.9 s | tidak | ya | 65.0 |
| S-U3-02 | mahasiswa_baru | 9.9 s | tidak | ya | 90.0 |
| S-U3-03 | mahasiswa | 9.2 s | tidak | ya | 85.0 |
| S-U3-04 | mahasiswa | 9.7 s | tidak | ya | 90.0 |
| S-U3-05 | mahasiswa | 7.3 s | tidak | ya | 97.5 |

## U4: Menyebutkan syarat kelulusan yang belum terpenuhi dari dasbor

Langkah yang dimodelkan: Dasbor studi, baca kartu sisa syarat kelulusan, sebutkan. Waktu KLM dasar 6.5 s, 1 layar.

| Peserta sintesis | Persona | Waktu | Salah langkah | Berhasil | SUS |
|---|---|---|---|---|---|
| S-U4-01 | mahasiswa_baru | 7.7 s | tidak | ya | 60.0 |
| S-U4-02 | mahasiswa_baru | 6.2 s | tidak | ya | 82.5 |
| S-U4-03 | mahasiswa | 6.4 s | tidak | ya | 82.5 |
| S-U4-04 | mahasiswa | 8.4 s | tidak | ya | 77.5 |
| S-U4-05 | mahasiswa | 4.2 s | tidak | ya | 92.5 |

## U5: Menyetujui satu booking dan menolak satu booking dengan alasan

Langkah yang dimodelkan: Persetujuan booking, pilih pengajuan, Setujui; pilih pengajuan lain, Tolak, ketik alasan (±30 karakter), Tolak booking. Waktu KLM dasar 22.6 s, 1 layar.

| Peserta sintesis | Persona | Waktu | Salah langkah | Berhasil | SUS |
|---|---|---|---|---|---|
| S-U5-01 | admin | 17.2 s | tidak | ya | 85.0 |
| S-U5-02 | admin | 17.9 s | tidak | ya | 85.0 |
| S-U5-03 | admin | 19.4 s | tidak | ya | 82.5 |
