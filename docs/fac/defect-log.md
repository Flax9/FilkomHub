# Defect log Modul Facility (FAC)

Defect aplikasi yang ditemukan selama pengembangan dan pengujian. Masalah lingkungan atau dokumen dicatat di bagian *Temuan* di [TESTING.md](../../TESTING.md).

Severity: **Critical** (sistem tidak bisa dipakai atau data rusak), **Major** (fitur utama gagal), **Minor** (fitur berjalan dengan gangguan), **Trivial** (kosmetik).
Priority: **P1** (perbaiki segera), **P2** (perbaiki di iterasi berjalan), **P3** (boleh ditunda).
Status: Baru → Diperbaiki → Diverifikasi.

| ID | Tanggal | Ditemukan oleh | Temuan | Langkah reproduksi | AC/FR | Severity | Priority | Perbaikan | Status |
|---|---|---|---|---|---|---|---|---|---|
| DEF-01 | 2026-11-28 | Tes otomatis `ApprovalQueueTest::test_tolak_dari_antrean_wajib_beralasan` (sebelum commit I3) | Menekan **Tolak booking** dengan alasan kosong memunculkan galat server, bukan pesan "Alasan wajib diisi". Penyebab: komponen memanggil `reset()` pada properti `readonly` milik `BookingRejected`. Jalur galat tombol **Setujui** punya cacat yang sama | Login admin unit, buka Persetujuan booking, klik Tolak, kosongkan alasan, klik Tolak booking | FAC-AC-04.3 | Major | P1 | Metode `BookingRejected::firstMessage()` dipakai di kedua jalur; tes regresi `test_setujui_yang_bentrok_dengan_booking_disetujui_menampilkan_galat` ditambahkan (commit I3) | Diverifikasi |
| DEF-02 | 2026-11-28 | Tes otomatis `RoomManagementServiceTest::test_tambah_ruang_langsung_tampil_di_pencarian` (sebelum commit I4) | Ruang yang dibuat dengan kode huruf kecil (mis. `f3.7`) tercatat di lantai 1, bukan 3, karena lantai dihitung dari kode sebelum diubah ke huruf kapital. Lewat layar tidak terjadi karena formulir sudah mengubah kode ke kapital | Panggil `RoomManagementService::create()` dengan kode `f3.7` | FAC-AC-05.1 | Minor | P2 | `RoomData::floor()` membaca kode tanpa membedakan huruf besar/kecil (commit I4) | Diverifikasi |
