# Matriks ketertelusuran acceptance criteria FAC

Disusun 29 Nov 2026, diperbarui setelah integrasi FAC, POR, dan ADV di `main` (PR #8). Memetakan 51 acceptance criteria Modul Facility (dokumen Tahap 1, Bagian C) ke tes
otomatis PHPUnit dan skenario uji antarmuka (`docs/fac/uji-antarmuka.md`). Hasil tes ada di `TESTING.md`;
hasil uji antarmuka ada di `docs/fac/log-uji-d-putaran-2.md`.

Status:

| Status | Arti | Jumlah |
|---|---|---|
| Teruji | Ada tes otomatis dan/atau skenario uji antarmuka yang lulus untuk seluruh isi AC | 48 |
| Sebagian | Fungsi teruji, tetapi ada bagian (kinerja, konkurensi sungguhan) yang diukur di Langkah 2 | 2 |
| Menunggu integrasi | Sisi FAC teruji; bagian lain dikerjakan modul Portal dan diverifikasi setelah merge | 0 |
| Langkah 4 | Diukur saat evaluasi kualitas karena bergantung pada deployment | 1 |
| **Total** | | **51** |

Penamaan tes: `Kelas::metode` bila metode itu menyebut AC-nya; nama kelas saja bila AC dirujuk di tingkat
berkas (inventaris di `TESTING.md`). Semua kelas ada di `tests/Modules/Facility/` kecuali yang ditandai.

| AC | Isi singkat | Tes otomatis | Uji antarmuka | Status | Catatan |
|---|---|---|---|---|---|
| **US-01 Lihat dan cari ruang** | | | | | |
| FAC-AC-01.1 | Daftar ruang per tanggal dan jam dengan status tersedia, terpakai, tidak tersedia; P95 ≤ 2 detik | `RoomAvailabilityServiceTest`, `RoomSearchTest` | UI-FAC-02, UI-FAC-06, UI-FAC-07 | Sebagian | Fungsi teruji; P95 ≤ 2 detik diukur di Langkah 2 (k6) |
| FAC-AC-01.2 | Filter jenis, kapasitas, fasilitas, gedung | `RoomSearchTest` | UI-FAC-09 | Teruji | – |
| FAC-AC-01.3 | Detail ruang: kapasitas, fasilitas, unit, aturan | `RoomSearchTest` | UI-FAC-14 | Teruji | – |
| FAC-AC-01.4 | Ruang dirawat atau dipakai kelas ditandai tidak tersedia beserta alasan | `RoomAvailabilityServiceTest`, `RoomSearchTest` | UI-FAC-03, UI-FAC-04, UI-FAC-05, UI-FAC-08, UI-FAC-15 | Teruji | – |
| FAC-AC-01.5 | Tidak ada hasil: pesan dan saran melonggarkan filter | `RoomSearchTest` | UI-FAC-10 | Teruji | – |
| FAC-AC-01.6 | Halaman Ruang dan formulir booking tanpa gulir horizontal di 360 px | – | UI-FAC-21, UI-FAC-43, UI-FAC-65 | Teruji | Diperiksa di 360 px pada tiga halaman; audit aksesibilitas menyeluruh di Langkah 2 |
| **US-02 Ajukan, ubah, batalkan booking** | | | | | |
| FAC-AC-02.1 | Booking tercatat Disetujui atau Menunggu sesuai aturan, ≤ 3 layar | `BookingFlowTest::test_booking_berhasil_dalam_tiga_layar`<br>`BookingServiceTest` | UI-FAC-28, UI-FAC-34, UI-FAC-35 | Teruji | – |
| FAC-AC-02.2 | Data belum lengkap ditolak, kolom kosong ditandai | `BookingFlowTest::test_kolom_wajib_kosong_ditandai`<br>`BookingServiceTest` | UI-FAC-29 | Teruji | – |
| FAC-AC-02.3 | Bentrok booking, kuliah, atau perawatan ditolak dengan penyebab | `BookingFlowTest::test_kirim_jam_bentrok_ditolak_dengan_banner`<br>`BookingServiceTest` | UI-FAC-30 | Teruji | – |
| FAC-AC-02.4 | Dua pengajuan bersamaan: hanya satu berhasil | `BookingServiceTest::test_exclusion_constraint_menolak_bila_pemeriksaan_aplikasi_terlewati`<br>`BookingServiceTest::test_ruang_langsung_disetujui_menolak_bentrok_dengan_pengajuan_menunggu`<br>`BookingFlowTest` | – | Sebagian | Pengaman database teruji; dua koneksi bersamaan sungguhan di Langkah 2 |
| FAC-AC-02.5 | Ubah atau batal: ruang langsung tersedia, waktu baru diperiksa ulang | `BookingFlowTest::test_ubah_waktu_dari_booking_saya`<br>`BookingFlowTest::test_batalkan_dari_booking_saya`<br>`BookingServiceTest` | UI-FAC-38, UI-FAC-39, UI-FAC-40, DB-FAC-03 | Teruji | – |
| FAC-AC-02.6 | Jadwal kuliah tersinkron (paling lambat tiap jam) memblokir ruang | `RoomSearchTest::test_sinkron_jadwal_kuliah_menyalin_dari_sistem_akademik`<br>`RoomAvailabilityServiceTest::test_jadwal_kuliah_memblokir_ruang_pada_hari_yang_sama`<br>`BookingServiceTest::test_bentrok_jadwal_kuliah_ditolak_dengan_penyebab`<br>`SchedulerLockTest::test_kunci_sinkronisasi_jadwal_kuliah_berlaku_30_menit` | UI-FAC-04 | Teruji | Penjadwal tiap jam (`hourly`) |
| FAC-AC-02.7 | Tautan helpdesk Portal membuka formulir FAC terisi, tanpa tiket | `FacilityLinksTest`<br>(Portal) `HelpdeskTicketTest::test_tautan_helpdesk_ke_formulir_facility_memakai_kontrak_dengan_ruang_dan_tanpa_tiket_ganda`<br>(Portal) `HelpdeskTicketTest::test_kategori_peminjaman_ruang_mengarahkan_ke_facility_tanpa_tiket_ganda`<br>`FacilityLinksTest` | UI-FAC-83, UI-FAC-84 | Teruji | Sisi Portal selesai di PR #8 (T-09): helpdesk memakai `FacilityLinks::bookingForm()` dan `damageReportForm()` dengan `SOURCE_HELPDESK`, tanpa membuat tiket |
| **US-03 Notifikasi dan pengingat** | | | | | |
| FAC-AC-03.1 | Event status ke Portal: penerima, judul, isi, tingkat, tautan, kunci idempotensi, alasan | `BookingServiceTest`, `NotificationRequestedTest` (Portal) | UI-FAC-37, UI-FAC-54, UI-FAC-61 | Teruji | – |
| FAC-AC-03.2 | Pengingat 1 jam sebelum mulai berisi ruang, waktu, tautan | `BookingReminderTest` | UI-FAC-66 | Teruji | – |
| FAC-AC-03.3 | Event terkirim ulang dengan kunci sama hanya jadi satu notifikasi | (Portal) `NotificationRequestedTest::test_event_berulang_dengan_kunci_sama_hanya_jadi_satu_notifikasi`<br>`BookingReminderTest::test_pengingat_tidak_dikirim_dua_kali` | UI-FAC-67 | Teruji | Implementasi Portal di branch POR juga idempoten (unique index dan pengecekan kunci) |
| FAC-AC-03.4 | Portal tidak terjangkau: gagal dicatat, dicoba ulang, status booking tetap | `NotificationDeliveryFailureTest::test_notifikasi_ke_portal_lewat_antrean_sehingga_booking_tidak_menunggu_portal`<br>`NotificationDeliveryFailureTest::test_portal_tidak_terjangkau_dicatat_dicoba_ulang_dan_status_booking_tetap` | – | Teruji | Worker `queue` `--tries=3 --backoff=10`; setelah gagal 3 kali event tersimpan di `core.failed_jobs` |
| FAC-AC-03.5 | Penolakan bertingkat Penting: dikirim ke aplikasi dan email | `BookingApprovalServiceTest::test_tolak_wajib_beralasan_dan_alasan_dikirim_ke_pemesan` | UI-FAC-54 | Teruji | Email dikirim Portal (`DeliverNotificationEmailJob`; tingkat Penting selalu ke email). Diverifikasi di `main` setelah integrasi (panduan integrasi V9, TESTING.md T-LOG-27): kanal `in_app` dan `email` terkirim, email tercatat di log mail. SMTP sungguhan di Langkah 5 |
| **US-04 Persetujuan booking** | | | | | |
| FAC-AC-04.1 | Pengajuan masuk antrean admin unit pemilik ruang | `ApprovalQueueTest`, `BookingApprovalServiceTest`, `BookingServiceTest` | UI-FAC-35, UI-FAC-36 | Teruji | – |
| FAC-AC-04.2 | Antrean menampilkan data kegiatan, jenis, aturan ruang | `BookingApprovalServiceTest::test_antrean_hanya_berisi_ruang_unit_admin`<br>`BookingApprovalServiceTest::test_admin_unit_lain_tidak_boleh_memutuskan`<br>`ApprovalQueueTest` | UI-FAC-45, UI-FAC-46 | Teruji | – |
| FAC-AC-04.3 | Setujui atau tolak (alasan wajib), keputusan dicatat | `BookingApprovalServiceTest::test_setujui_mengotomatiskan_penolakan_pengajuan_yang_bentrok`<br>`BookingApprovalServiceTest::test_tolak_wajib_beralasan_dan_alasan_dikirim_ke_pemesan`<br>`ApprovalQueueTest` | UI-FAC-50, UI-FAC-51, UI-FAC-52, UI-FAC-54 | Teruji | – |
| FAC-AC-04.4 | Pengajuan lewat waktu mulai otomatis Kedaluwarsa, pemesan diberi tahu | `BookingApprovalServiceTest::test_pengajuan_yang_lewat_waktu_mulai_menjadi_kedaluwarsa`<br>`SchedulerLockTest` | UI-FAC-53 | Teruji | – |
| **US-05 Kelola ruang dan aturan** | | | | | |
| FAC-AC-05.1 | Tambah atau ubah ruang langsung tampil di pencarian | `RoomManagementServiceTest::test_tambah_ruang_langsung_tampil_di_pencarian`<br>`RoomManagementTest::test_tambah_ruang_lewat_formulir` | UI-FAC-58 | Teruji | – |
| FAC-AC-05.2 | Ruang unit lain tidak bisa diubah | `RoomManagementServiceTest::test_admin_unit_lain_tidak_bisa_mengubah_ruang`<br>`RoomManagementTest::test_admin_tidak_bisa_mengelola_ruang_unit_lain_dan_tercatat` | UI-FAC-56, UI-FAC-63 | Teruji | – |
| FAC-AC-05.3 | Nonaktifkan ruang berbooking: konfirmasi dan pemesan diberi tahu | `RoomManagementServiceTest::test_nonaktifkan_membatalkan_booking_mendatang_dan_memberi_tahu`<br>`RoomManagementTest::test_nonaktifkan_menampilkan_booking_terdampak_lalu_membatalkannya` | UI-FAC-60, UI-FAC-61 | Teruji | – |
| FAC-AC-05.4 | Aturan baru berlaku untuk booking baru, perubahan dicatat | `RoomManagementServiceTest::test_ubah_aturan_tercatat_dengan_nilai_lama_dan_baru`<br>`RoomManagementServiceTest::test_aturan_baru_berlaku_untuk_booking_baru_saja`<br>`RoomManagementTest::test_ubah_aturan_ruang` | UI-FAC-59, DB-FAC-02 | Teruji | – |
| **US-07 Verifikasi keamanan** | | | | | |
| FAC-AC-07.1 | Petugas memilih ruang, booking aktif tampil | `SecurityVerificationTest::test_memilih_ruang_menampilkan_booking_sah_dengan_data_minimum` | UI-FAC-69 | Teruji | – |
| FAC-AC-07.2 | Tanpa booking aktif: dinyatakan tidak ada booking sah | `SecurityVerificationTest::test_ruang_tanpa_booking_menyatakan_tidak_ada_booking_sah` | UI-FAC-70, UI-FAC-71 | Teruji | – |
| FAC-AC-07.3 | Hanya nama pemesan, kegiatan, waktu yang tampil | `SecurityVerificationTest::test_memilih_ruang_menampilkan_booking_sah_dengan_data_minimum` | UI-FAC-69 | Teruji | – |
| FAC-AC-07.4 | Akses verifikasi tercatat | `SecurityVerificationTest::test_setiap_pemeriksaan_tercatat` | DB-FAC-04 | Teruji | – |
| **US-08 Laporan kerusakan** | | | | | |
| FAC-AC-08.1 | Laporan (foto opsional ≤ 5 MB) tercatat Baru | `DamageReportTest::test_laporan_tercatat_dengan_ruang_pelapor_waktu_dan_status_baru`<br>`DamageReportTest::test_formulir_dari_tautan_ruang_dan_laporan_saya` | UI-FAC-75, UI-FAC-76, UI-FAC-77, DB-FAC-05 | Teruji | – |
| FAC-AC-08.2 | Daftar laporan untuk petugas, terbaru dulu | `DamageReportTest::test_daftar_aktif_terurut_dari_terbaru`<br>`DamageReportTest::test_antrean_petugas_memproses_sampai_menutup` | UI-FAC-78 | Teruji | – |
| FAC-AC-08.3 | Status Diproses atau Selesai tercatat, pelapor diberi tahu | `DamageReportTest::test_alur_status_dan_notifikasi_ke_pelapor`<br>`DamageReportTest::test_antrean_petugas_memproses_sampai_menutup` | UI-FAC-79, UI-FAC-80, DB-FAC-05 | Teruji | – |
| FAC-AC-08.4 | Laporan ditutup keluar dari daftar aktif, riwayat tetap ada | `DamageReportTest::test_tutup_hanya_untuk_laporan_selesai_dan_pindah_ke_riwayat`<br>`DamageReportTest::test_antrean_petugas_memproses_sampai_menutup` | UI-FAC-80 | Teruji | – |
| **US-09 Jadwal perawatan** | | | | | |
| FAC-AC-09.1 | Jadwal perawatan (sekali atau berulang) tersimpan | `MaintenanceTest::test_jadwal_tersimpan_dan_ruang_tidak_tersedia_selama_perawatan` | UI-FAC-97, UI-FAC-98 | Teruji | – |
| FAC-AC-09.2 | Ruang dalam perawatan ditandai tidak tersedia | `MaintenanceTest::test_jadwal_tersimpan_dan_ruang_tidak_tersedia_selama_perawatan` | UI-FAC-98 | Teruji | – |
| FAC-AC-09.3 | Booking bentrok ditampilkan, pemesan diberi tahu | `MaintenanceTest::test_booking_bentrok_ditampilkan_dan_menunggu_konfirmasi`<br>`MaintenanceTest::test_setelah_konfirmasi_booking_dibatalkan_dan_pemesan_diberi_tahu`<br>`MaintenanceTest::test_layar_meminta_konfirmasi_lalu_membatalkan_booking_bentrok` | UI-FAC-100, UI-FAC-101, DB-FAC-07 | Teruji | – |
| FAC-AC-09.4 | Perawatan selesai atau batal: ruang tersedia kembali | `MaintenanceTest::test_batalkan_satu_kejadian_atau_seri_selanjutnya`<br>`MaintenanceTest::test_akhiri_sekarang_membuat_ruang_tersedia_kembali` | UI-FAC-102, UI-FAC-103, DB-FAC-07 | Teruji | – |
| **US-10 Laporan utilisasi** | | | | | |
| FAC-AC-10.1 | Laporan utilisasi per ruang: jam terpakai, jumlah, kapasitas, persentase | `UtilizationReportTest::test_jam_tersedia_kuliah_booking_dan_persentase_per_ruang`<br>`UtilizationReportTest::test_halaman_laporan_menampilkan_agregat_tanpa_identitas_pemesan` | UI-FAC-88, UI-FAC-91 | Teruji | – |
| FAC-AC-10.2 | Admin hanya unitnya, pimpinan semua unit | `UtilizationReportTest::test_admin_hanya_melihat_unitnya_dan_pimpinan_semua_unit` | UI-FAC-89, UI-FAC-94 | Teruji | – |
| FAC-AC-10.3 | Unduh CSV atau XLSX sama dengan tampilan | `UtilizationReportTest::test_unduh_csv_berisi_data_yang_sama_dengan_tampilan`<br>`UtilizationReportTest::test_unduh_xlsx_adalah_berkas_excel_yang_valid` | UI-FAC-92, UI-FAC-93 | Teruji | – |
| FAC-AC-10.4 | Pimpinan hanya melihat agregat | `UtilizationReportTest::test_halaman_laporan_menampilkan_agregat_tanpa_identitas_pemesan` | UI-FAC-88 | Teruji | – |
| **US-11 SSO dan hak akses** | | | | | |
| FAC-AC-11.1 | Belum login dialihkan ke SSO; FAC tidak menyimpan kata sandi | `FacilityRouteTest::test_tamu_dialihkan_ke_masuk_sso_dan_kata_sandi_tidak_disimpan`<br>(Core) `SsoLoginTest::test_tamu_diarahkan_ke_halaman_masuk` | – | Teruji | – |
| FAC-AC-11.2 | Peran dan unit ditetapkan, menu disesuaikan | `PortalRouteTest` (Portal), `SsoLoginTest` (Core) | UI-FAC-01, UI-FAC-19, UI-FAC-20, UI-FAC-44, UI-FAC-68 | Teruji | – |
| FAC-AC-11.3 | Akses di luar peran 403 dan tercatat | `RoomManagementTest::test_admin_tidak_bisa_mengelola_ruang_unit_lain_dan_tercatat`<br>`RoomManagementTest::test_akses_halaman_di_luar_peran_ditolak_dan_tercatat`<br>`ApprovalQueueTest`, `DamageReportTest`, `FacilityRouteTest`, `SecurityVerificationTest` | UI-FAC-18, UI-FAC-42, UI-FAC-55, UI-FAC-64, UI-FAC-72, UI-FAC-81, UI-FAC-87, UI-FAC-95, UI-FAC-104, DB-FAC-02 | Teruji | – |
| FAC-AC-11.4 | SSO tidak tersedia: pesan jelas, data tidak terpengaruh | (Core) `SsoLoginTest::test_sso_tidak_tersedia_menampilkan_pesan_jelas` | UI-FAC-24, UI-FAC-25 | Teruji | – |
| FAC-AC-11.5 | TLS ≥ 1.2 dan data pribadi terenkripsi | – | – | Langkah 4 | Bergantung deployment (TLS) dan keputusan enkripsi; diukur di evaluasi kualitas |
| **US-14 Aturan penggunaan otomatis** | | | | | |
| FAC-AC-14.1 | Di luar jam operasional atau melebihi durasi ditolak dengan aturannya | `BookingRuleCheckerTest` | UI-FAC-08, UI-FAC-32 | Teruji | – |
| FAC-AC-14.2 | Lewat batas pengajuan (H-2) ditolak dengan batasnya | `BookingRuleCheckerTest` | UI-FAC-31 | Teruji | – |
| FAC-AC-14.3 | Kegiatan akademik ditandai prioritas di antrean | `ApprovalQueueTest::test_pemesan_bisa_mengajukan_di_jam_yang_hanya_berisi_pengajuan_menunggu`<br>`BookingApprovalServiceTest::test_pengajuan_bentrok_ditandai_dan_akademik_diprioritaskan`<br>`BookingServiceTest::test_ruang_perlu_persetujuan_boleh_bersaing_dengan_pengajuan_menunggu` | UI-FAC-45, UI-FAC-47 | Teruji | – |
| FAC-AC-14.4 | Memenuhi aturan dan tanpa persetujuan: langsung Disetujui | `BookingServiceTest::test_booking_ruang_tanpa_persetujuan_langsung_disetujui_dan_portal_diberi_tahu` | UI-FAC-34 | Teruji | – |

## Yang tersisa

| AC | Tindak lanjut | Kapan |
|---|---|---|
| 01.1 | Uji beban P95 ≤ 2 detik (k6) | Langkah 2 |
| 02.4 | Uji konkurensi dua koneksi database sungguhan | Langkah 2 |
| 11.5 | Ukur TLS dan enkripsi data pribadi | Langkah 4 |
