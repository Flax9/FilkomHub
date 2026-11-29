<?php

namespace App\Modules\Portal\Database\Seeders;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\AnnouncementAudience;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Models\Publisher;
use App\Modules\Portal\Models\Rating;
use App\Modules\Portal\Models\RoutingRule;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\ServiceUnitMember;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Models\TicketHistory;
use Illuminate\Database\Seeder;

/**
 * Seeder idempoten modul Portal (unit layanan, kategori, routing, FAQ, kegiatan, penerbit, pengumuman).
 */
class PortalSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedHelpdeskConfig();
        $this->seedSampleTickets();
        $this->seedEvents();
        $this->seedPublishersAndAnnouncements();
    }

    private function seedHelpdeskConfig(): void
    {
        $units = [
            ['LAY-01', 'Layanan Akademik', null],
            ['LAY-02', 'Kemahasiswaan', null],
            ['LAY-03', 'Keuangan', null],
            ['LAY-04', 'Umum dan Sarana Prasarana', null],
            ['LAY-05', 'PSIK (Teknologi Informasi)', null],
            ['LAY-06', 'Laboratorium', null],
            ['LAY-07', 'Unit Layanan Terpadu (ULT)', null],
            ['LAY-08', 'UPKAP (Pengembangan Karier & MBKM)', null],
            ['LAY-09', 'Layanan Cek Plagiasi', null],
            ['LAY-10', 'Ruang Baca FILKOM', null],
            ['LAY-11', 'Jurnal FILKOM', null],
            ['DEP-TI', 'Departemen Teknik Informatika', 'Teknik Informatika'],
            ['DEP-SI', 'Departemen Sistem Informasi', 'Sistem Informasi'],
        ];

        $unitMap = [];
        foreach ($units as [$code, $name, $prodi]) {
            $unitMap[$code] = ServiceUnit::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'department_prodi' => $prodi, 'is_active' => true],
            );
        }

        // Adaptasi penuh 29 topik HaloFILKOM (11 kelompok induk) + SSO + pengalihan Facility + Departemen/Prodi + Lainnya
        $categories = [
            // Kelompok Akademik (11 topik)
            ['akademik', 'Akademik', 'Akademik', null, null, false, 1, 'LAY-01', 2],
            ['akademik-kkn-mmd', 'Akademik / KKN dan MMD FILKOM', 'Akademik', null, null, false, 2, 'LAY-01', 3],
            ['surat', 'Akademik / Legalisir / Surat Aktif Kuliah', 'Akademik', null, null, false, 3, 'LAY-07', 2],
            ['akademik-pkl', 'Akademik / Praktik Kerja Lapangan (PKL)', 'Akademik', null, null, false, 4, 'LAY-01', 3],
            ['akademik-pbm', 'Akademik / Proses Belajar Mengajar', 'Akademik', null, null, false, 5, 'LAY-01', 2],
            ['krs', 'Akademik / Registrasi Akademik (KRS)', 'Akademik', null, null, false, 6, 'LAY-01', 2],
            ['akademik-semester-antara', 'Akademik / Semester Antara', 'Akademik', null, null, false, 7, 'LAY-01', 2],
            ['akademik-skripsi-tesis', 'Akademik / Skripsi/Tesis', 'Akademik', null, null, false, 8, 'LAY-01', 3],
            ['transkrip', 'Akademik / Transkrip / SKL', 'Akademik', null, null, false, 9, 'LAY-01', 3],
            ['akademik-ujian', 'Akademik / Ujian (UTS/UAS)', 'Akademik', null, null, false, 10, 'LAY-01', 2],
            ['akademik-yudisium', 'Akademik / Yudisium', 'Akademik', null, null, false, 11, 'LAY-01', 3],

            // Kelompok Kemahasiswaan (5 topik)
            ['kemahasiswaan', 'Kemahasiswaan', 'Kemahasiswaan', null, null, false, 12, 'LAY-02', 3],
            ['beasiswa', 'Kemahasiswaan / Beasiswa', 'Kemahasiswaan', null, null, false, 13, 'LAY-02', 3],
            ['kemahasiswaan-skm', 'Kemahasiswaan / Satuan Kegiatan Mahasiswa (SKM)', 'Kemahasiswaan', null, null, false, 14, 'LAY-02', 3],
            ['kemahasiswaan-wisuda', 'Kemahasiswaan / Wisuda', 'Kemahasiswaan', null, null, false, 15, 'LAY-02', 3],
            ['sosialisasi-ortu-maba', 'Sosialisasi Orang Tua Maba', 'Kemahasiswaan', null, null, false, 16, 'LAY-02', 2],

            // Kelompok Keuangan (1 topik)
            ['ukt', 'Keuangan', 'Keuangan', null, null, false, 17, 'LAY-03', 2],

            // Kelompok Pelayanan PSIK (4 topik)
            ['psik', 'Pelayanan PSIK', 'Pelayanan PSIK', null, null, false, 18, 'LAY-05', 1],
            ['sso', 'Pelayanan PSIK / Reset Akun SSO', 'Pelayanan PSIK', null, null, false, 19, 'LAY-05', 1],
            ['psik-apps-brone', 'Pelayanan PSIK / FILKOM Apps/BRONE', 'Pelayanan PSIK', null, null, false, 20, 'LAY-05', 2],
            ['psik-jaringan', 'Pelayanan PSIK / Internet/Server/Jaringan', 'Pelayanan PSIK', null, null, false, 21, 'LAY-05', 1],

            // Kelompok Pelayanan Laboratorium (1 topik)
            ['alatlab', 'Pelayanan Laboratorium', 'Pelayanan Laboratorium', null, null, false, 22, 'LAY-06', 2],

            // Kelompok Pelayanan UPKAP (4 topik)
            ['upkap', 'Pelayanan UPKAP', 'Pelayanan UPKAP', null, null, false, 23, 'LAY-08', 3],
            ['upkap-kampus-mengajar', 'Pelayanan UPKAP / Kampus Mengajar', 'Pelayanan UPKAP', null, null, false, 24, 'LAY-08', 3],
            ['upkap-magang-industri', 'Pelayanan UPKAP / Magang Industri', 'Pelayanan UPKAP', null, null, false, 25, 'LAY-08', 3],
            ['upkap-program-bangkit', 'Pelayanan UPKAP / Program Bangkit', 'Pelayanan UPKAP', null, null, false, 26, 'LAY-08', 3],

            // Kelompok Layanan Khusus & Informasi (3 topik)
            ['cek-plagiasi', 'Pelayanan Cek Plagiasi', 'Layanan Khusus & Informasi', null, null, false, 27, 'LAY-09', 2],
            ['ruang-baca', 'Pelayanan Ruang Baca', 'Layanan Khusus & Informasi', null, null, false, 28, 'LAY-10', 2],
            ['jurnal-filkom', 'Jurnal FILKOM', 'Layanan Khusus & Informasi', null, null, false, 29, 'LAY-11', 3],

            // Kelompok Sarana & Prasarana (1 topik layanan + 2 pengalihan modul Facility)
            ['perlengkapan', 'Sarana Prasarana non IT', 'Sarana & Prasarana', null, null, false, 30, 'LAY-04', 3],
            ['ruang', 'Peminjaman ruang atau gedung', 'Sarana & Prasarana', '/facility', 'Lanjut ke formulir Facility', false, 31, null, 0],
            ['kerusakan', 'Kerusakan fasilitas', 'Sarana & Prasarana', '/facility', 'Lapor kerusakan di Facility', false, 32, null, 0],

            // Kelompok Departemen & Lainnya (2 keunggulan FilkomHub)
            ['departemen', 'Layanan Departemen / Prodi', 'Departemen & Lainnya', null, null, true, 33, null, 3],
            ['lainnya', 'Lainnya', 'Departemen & Lainnya', null, null, false, 34, null, 3],
        ];

        $categoryMap = [];
        foreach ($categories as [$slug, $name, $groupName, $redirectUrl, $redirectLabel, $byProdi, $sort, $unitCode, $slaDays]) {
            $cat = TicketCategory::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'group_name' => $groupName,
                    'redirect_url' => $redirectUrl,
                    'redirect_label' => $redirectLabel,
                    'route_by_prodi' => $byProdi,
                    'sort_order' => $sort,
                    'is_active' => true,
                ],
            );
            $categoryMap[$slug] = $cat;

            if ($redirectUrl === null) {
                RoutingRule::query()->updateOrCreate(
                    ['category_id' => $cat->id, 'prodi' => null],
                    [
                        'service_unit_id' => $unitCode !== null ? $unitMap[$unitCode]->id : null,
                        'sla_business_days' => $slaDays,
                        'sla_hours' => $slaDays * 24,
                        'is_active' => true,
                    ],
                );
            }
        }

        $faqs = [
            ['transkrip', 'LAY-01', 'Bagaimana cara mencetak KHS?', 'Masuk ke SIAM, pilih menu Akademik lalu Kartu Hasil Studi, pilih semester, lalu tekan Cetak. KHS cetak mandiri sah untuk keperluan internal.', 'khs cetak hasil studi nilai'],
            ['sso', 'LAY-05', 'Bagaimana cara reset kata sandi SSO UB?', 'Buka halaman lupa kata sandi SSO UB dan masukkan email UB. Jika email UB juga tidak bisa diakses, ajukan tiket kategori Pelayanan PSIK / Reset Akun SSO.', 'sso password sandi reset lupa login akun'],
            ['ukt', 'LAY-03', 'Kapan batas pembayaran UKT semester genap?', 'Batas pembayaran UKT semester genap 2026/2027 adalah 12 Januari 2027. Pembayaran dilakukan melalui bank mitra UB.', 'ukt bayar pembayaran batas uang'],
            ['surat', 'LAY-07', 'Bagaimana mengajukan surat keterangan aktif kuliah?', 'Ajukan tiket topik Akademik / Legalisir / Surat Aktif Kuliah. Surat siap diambil di ULT dalam 2 hari kerja.', 'surat aktif kuliah keterangan legalisir'],
            ['krs', 'LAY-01', 'Kapan batas pengisian KRS?', 'Pengisian KRS semester genap dibuka 5–16 Januari 2027. Perubahan KRS dilayani sampai minggu kedua perkuliahan.', 'krs rencana studi batas isi kuota kelas'],
            ['krs', 'LAY-01', 'Kelas penuh saat mengisi KRS, apa yang harus dilakukan?', 'Pilih kelas paralel lain bila tersedia. Jika semua kelas penuh dan mata kuliah wajib, ajukan tiket topik Akademik / Registrasi Akademik (KRS) beserta tangkapan layar.', 'krs penuh kuota kelas simpan'],
            ['ruang', null, 'Bagaimana cara meminjam ruang?', 'Buka menu Ruang di modul Facility, pilih tanggal dan jam, lalu pilih ruang yang tersedia.', 'pinjam ruang booking kelas aula'],
            ['upkap-magang-industri', 'LAY-08', 'Bagaimana cara mengajukan konversi SKS Magang Industri / MBKM?', 'Ajukan tiket topik Pelayanan UPKAP / Magang Industri dengan melampirkan LoA, silabus kegiatan, dan persetujuan dosen pembimbing untuk diproses UPKAP.', 'upkap mbkm magang industri konversi sks bangkit kampus mengajar'],
            ['cek-plagiasi', 'LAY-09', 'Bagaimana prosedur uji cek plagiasi skripsi atau tesis?', 'Ajukan tiket topik Pelayanan Cek Plagiasi dengan melampirkan naskah PDF final dan kartu bimbingan agar diproses petugas cek plagiasi.', 'plagiasi turnitin skripsi tesis cek kesamaan'],
            ['ruang-baca', 'LAY-10', 'Bagaimana cara mengurus surat bebas pustaka Ruang Baca FILKOM?', 'Pastikan seluruh pinjaman buku telah dikembalikan tanpa denda, lalu ajukan tiket topik Pelayanan Ruang Baca untuk verifikasi bebas pustaka.', 'ruang baca perpustakaan bebas pustaka buku pinjam'],
            ['psik-apps-brone', 'LAY-05', 'Kendala akses FILKOM Apps atau BRONE harus melapor ke mana?', 'Pilih topik Pelayanan PSIK / FILKOM Apps/BRONE dengan menyertakan NIM dan tangkapan layar pesan galat yang muncul.', 'filkom apps brone lms elearning login error'],
            ['kemahasiswaan-skm', 'LAY-02', 'Bagaimana pengajuan validasi poin Satuan Kegiatan Mahasiswa (SKM)?', 'Unggah sertifikat kegiatan ke sistem kemahasiswaan, lalu ajukan tiket topik Kemahasiswaan / Satuan Kegiatan Mahasiswa (SKM) jika ada poin belum terverifikasi.', 'skm satuan kegiatan mahasiswa poin kemahasiswaan sertifikat'],
        ];

        foreach ($faqs as [$catSlug, $unitCode, $question, $answer, $keywords]) {
            Faq::query()->updateOrCreate(
                ['question' => $question],
                [
                    'category_id' => $categoryMap[$catSlug]->id ?? null,
                    'service_unit_id' => $unitCode !== null ? ($unitMap[$unitCode]->id ?? null) : null,
                    'answer' => $answer,
                    'keywords' => $keywords,
                    'is_active' => true,
                ],
            );
        }

        $adminPortal = User::query()->where('role', Role::ADMIN_PORTAL)->first();
        if ($adminPortal !== null) {
            ServiceUnitMember::query()->updateOrCreate(
                ['service_unit_id' => $unitMap['LAY-05']->id, 'user_id' => $adminPortal->id],
                ['is_coordinator' => true],
            );
        }

        $dosen = User::query()->where('role', Role::DOSEN)->first();
        if ($dosen !== null) {
            ServiceUnitMember::query()->updateOrCreate(
                ['service_unit_id' => $unitMap['LAY-01']->id, 'user_id' => $dosen->id],
                ['is_coordinator' => true],
            );
        }

        if (isset($categoryMap['departemen'])) {
            RoutingRule::query()->updateOrCreate(
                ['category_id' => $categoryMap['departemen']->id, 'prodi' => 'Teknik Informatika'],
                ['service_unit_id' => $unitMap['DEP-TI']->id, 'sla_business_days' => 2, 'sla_hours' => 48, 'is_active' => true],
            );
            RoutingRule::query()->updateOrCreate(
                ['category_id' => $categoryMap['departemen']->id, 'prodi' => 'Sistem Informasi'],
                ['service_unit_id' => $unitMap['DEP-SI']->id, 'sla_business_days' => 2, 'sla_hours' => 48, 'is_active' => true],
            );
        }
    }

    private function seedSampleTickets(): void
    {
        $mahasiswa = User::query()->where('role', Role::MAHASISWA)->first();
        if ($mahasiswa === null) {
            return;
        }

        $krs = TicketCategory::query()->where('slug', 'krs')->first();
        $sso = TicketCategory::query()->where('slug', 'sso')->first();
        $lainnya = TicketCategory::query()->where('slug', 'lainnya')->first();

        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->first();
        $lay05 = ServiceUnit::query()->where('code', 'LAY-05')->first();

        $samples = [
            [
                'ticket_number' => 'TK-2611-0412',
                'category_id' => $krs?->id,
                'service_unit_id' => $lay01?->id,
                'service_type' => Ticket::SERVICE_TYPE_BANTUAN,
                'requester_prodi' => 'Teknik Informatika',
                'topic' => 'KRS tidak bisa disimpan',
                'description' => 'Saat menyimpan KRS muncul pesan kuota penuh padahal kelas masih tersedia.',
                'status' => Ticket::STATUS_DIPROSES,
                'sla_due_at' => now()->subDay(),
                'sla_breached_at' => now()->subHours(6),
                'first_responded_at' => now()->subDays(1)->subHours(18),
                'resolved_at' => null,
                'reopened_until' => null,
            ],
            [
                'ticket_number' => 'TK-2611-0387',
                'category_id' => $sso?->id,
                'service_unit_id' => $lay05?->id,
                'service_type' => Ticket::SERVICE_TYPE_BANTUAN,
                'requester_prodi' => 'Teknik Informatika',
                'topic' => 'Lupa kata sandi SSO',
                'description' => 'Tidak bisa masuk SSO setelah ganti perangkat.',
                'status' => Ticket::STATUS_SELESAI,
                'sla_due_at' => now()->subDays(2),
                'sla_breached_at' => null,
                'first_responded_at' => now()->subDays(2)->addHours(2),
                'resolved_at' => now()->subDay(),
                'reopened_until' => now()->addDays(6),
            ],
            [
                'ticket_number' => 'TK-2611-0423',
                'category_id' => $lainnya?->id,
                'service_unit_id' => null,
                'service_type' => Ticket::SERVICE_TYPE_PERTANYAAN,
                'requester_prodi' => 'Teknik Informatika',
                'topic' => 'Kunci loker himpunan hilang',
                'description' => 'Kunci loker di gedung F lantai 2 hilang, mohon arahan unit penanganan.',
                'status' => Ticket::STATUS_DIAJUKAN,
                'sla_due_at' => now()->addDays(3),
                'sla_breached_at' => null,
                'resolved_at' => null,
                'reopened_until' => null,
            ],
        ];

        foreach ($samples as $sample) {
            $ticket = Ticket::query()->updateOrCreate(
                ['ticket_number' => $sample['ticket_number']],
                [
                    'student_id' => $mahasiswa->id,
                    'source_module' => 'portal',
                    ...$sample,
                ],
            );

            if ($ticket->histories()->count() === 0) {
                TicketHistory::query()->create([
                    'ticket_id' => $ticket->id,
                    'actor_user_id' => $mahasiswa->id,
                    'action' => 'created',
                    'status' => Ticket::STATUS_DIAJUKAN,
                    'to_unit_id' => $ticket->service_unit_id,
                    'reason' => $ticket->service_unit_id ? 'Tiket diajukan ke unit layanan' : 'Tiket diajukan, masuk antrean triase admin',
                    'occurred_at' => now()->subDays(2),
                ]);
            }

            if ($ticket->ticket_number === 'TK-2611-0387') {
                Rating::query()->updateOrCreate(
                    ['ticket_id' => $ticket->id],
                    [
                        'user_id' => $mahasiswa->id,
                        'score' => 5,
                        'comment' => 'Penanganan cepat dan sangat membantu.',
                    ],
                );
            }
        }
    }

    private function seedEvents(): void
    {
        $creatorId = User::query()->where('role', Role::ADMIN_PORTAL)->value('id') ?? 1;

        $events = [
            ['Seminar Karier: Software Engineer di Industri', 'LO/LSO', 'Ruang Seminar A2.5', now()->addDays(2)->setTime(13, 0), now()->addDays(2)->setTime(15, 30), false],
            ['Batas Pengumpulan Nilai UTS', 'Akademik', 'SIAM UB', now()->addDays(4)->setTime(8, 0), now()->addDays(4)->setTime(17, 0), false],
            ['Workshop UI/UX FILKOM', 'LO/LSO', 'Aula Gedung F', now()->addDays(6)->setTime(8, 0), now()->addDays(6)->setTime(12, 0), false],
            ['Seminar Nasional Teknologi Informasi', 'Seminar', 'Aula Gedung F', now()->addDays(10)->setTime(8, 0), now()->addDays(10)->setTime(16, 0), false],
            ['Libur Akhir Tahun dan Layanan Terbatas', 'Libur', 'Fakultas Ilmu Komputer UB', now()->addDays(25)->startOfDay(), now()->addDays(25)->endOfDay(), true],
        ];

        foreach ($events as [$title, $category, $location, $start, $end, $allDay]) {
            PortalEvent::query()->updateOrCreate(
                ['title' => $title],
                [
                    'created_by' => $creatorId,
                    'category' => $category,
                    'location' => $location,
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'is_all_day' => $allDay,
                    'status' => PortalEvent::STATUS_AKTIF,
                ],
            );
        }
    }

    private function seedPublishersAndAnnouncements(): void
    {
        $adminPortal = User::query()->where('role', Role::ADMIN_PORTAL)->first();
        $dosen = User::query()->where('role', Role::DOSEN)->first();

        if ($adminPortal === null) {
            return;
        }

        $humas = Publisher::query()->updateOrCreate(
            ['user_id' => $adminPortal->id],
            [
                'publisher_type' => Publisher::TYPE_HUMAS,
                'organization_name' => 'Tim Humas FILKOM',
                'scope_type' => Publisher::SCOPE_ALL,
                'scope_value' => null,
                'is_active' => true,
            ],
        );

        $kaprodiTi = null;
        if ($dosen !== null) {
            $kaprodiTi = Publisher::query()->updateOrCreate(
                ['user_id' => $dosen->id],
                [
                    'publisher_type' => Publisher::TYPE_KAPRODI,
                    'organization_name' => 'Kaprodi Teknik Informatika',
                    'scope_type' => Publisher::SCOPE_PRODI,
                    'scope_value' => 'Teknik Informatika',
                    'is_active' => true,
                ],
            );
        }

        $items = [
            [
                'publisher' => $humas,
                'title' => 'Batas pembayaran UKT semester genap 2026/2027',
                'body' => 'Pembayaran UKT semester genap 2026/2027 dibuka 1 Desember 2026 sampai 12 Januari 2027. Mahasiswa yang belum membayar sampai batas waktu tidak dapat mengisi KRS. Rincian tagihan dapat dilihat di SIAM.',
                'category' => 'Keuangan',
                'is_mandatory' => true,
                'status' => Announcement::STATUS_TERBIT,
                'published_at' => now()->subDay(),
                'expires_at' => now()->addMonths(2)->toDateString(),
                'estimated_recipients' => 5217,
                'audience' => ['prodi' => 'Semua', 'angkatan' => 'Semua', 'role' => 'Mahasiswa'],
            ],
            [
                'publisher' => $kaprodiTi ?? $humas,
                'title' => 'Perubahan jadwal UAS Pemrograman Lanjut kelas TI-B',
                'body' => 'UAS Pemrograman Lanjut kelas TI-B dipindah dari 8 Desember ke 10 Desember 2026, pukul 07.30 di Ruang F2.3.',
                'category' => 'Akademik',
                'is_mandatory' => false,
                'status' => Announcement::STATUS_TERBIT,
                'published_at' => now()->subDays(2),
                'expires_at' => null,
                'estimated_recipients' => 462,
                'audience' => ['prodi' => 'Teknik Informatika', 'angkatan' => '2022', 'role' => 'Mahasiswa'],
            ],
            [
                'publisher' => $humas,
                'title' => 'Seminar Karier: Software Engineer di Industri',
                'body' => 'BEM FILKOM mengadakan seminar karier bersama alumni pada pukul 13.00 di Ruang Seminar A2.5. Gratis untuk mahasiswa FILKOM dengan kuota 70 peserta.',
                'category' => 'Kegiatan LO/LSO',
                'is_mandatory' => false,
                'status' => Announcement::STATUS_TERBIT,
                'published_at' => now()->subDays(3),
                'expires_at' => null,
                'estimated_recipients' => 5217,
                'audience' => ['prodi' => 'Semua', 'angkatan' => 'Semua', 'role' => 'Mahasiswa'],
            ],
            [
                'publisher' => $humas,
                'title' => 'Pemeliharaan panel listrik Gedung G',
                'body' => 'Gedung G mengalami pemadaman terjadwal Sabtu pukul 08.00–12.00 WIB untuk pemeliharaan panel listrik. Kegiatan praktikum dialihkan sesuai jadwal pengganti.',
                'category' => 'Umum',
                'is_mandatory' => false,
                'status' => Announcement::STATUS_TERBIT,
                'published_at' => now()->subDays(4),
                'expires_at' => null,
                'estimated_recipients' => 5387,
                'audience' => ['prodi' => 'Semua', 'angkatan' => 'Semua', 'role' => 'Semua'],
            ],
            [
                'publisher' => $humas,
                'title' => 'Sosialisasi magang MBKM Sistem Informasi',
                'body' => 'Khusus mahasiswa Program Studi Sistem Informasi untuk persiapan pendaftaran MBKM semester genap.',
                'category' => 'Akademik',
                'is_mandatory' => false,
                'status' => Announcement::STATUS_TERBIT,
                'published_at' => now()->subDays(5),
                'expires_at' => null,
                'estimated_recipients' => 1180,
                'audience' => ['prodi' => 'Sistem Informasi', 'angkatan' => 'Semua', 'role' => 'Mahasiswa'],
            ],
        ];

        foreach ($items as $item) {
            $announcement = Announcement::query()->updateOrCreate(
                ['title' => $item['title']],
                [
                    'publisher_id' => $item['publisher']->id,
                    'body' => $item['body'],
                    'category' => $item['category'],
                    'is_mandatory' => $item['is_mandatory'],
                    'status' => $item['status'],
                    'estimated_recipients' => $item['estimated_recipients'],
                    'published_at' => $item['published_at'],
                    'expires_at' => $item['expires_at'],
                ],
            );

            AnnouncementAudience::query()->updateOrCreate(
                ['announcement_id' => $announcement->id],
                $item['audience'],
            );
        }
    }
}
