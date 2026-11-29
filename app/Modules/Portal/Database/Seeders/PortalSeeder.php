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
            [
                'LAY-01',
                'Layanan Akademik',
                null,
                'Menangani administrasi KRS, KHS, transkrip, yudisium, skripsi/tesis, semester antara, dan proses belajar mengajar.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 1 (Loket Akademik)',
                'akademik.filkom@ub.ac.id',
            ],
            [
                'LAY-02',
                'Kemahasiswaan',
                null,
                'Menangani beasiswa, poin SKM, kegiatan organisasi mahasiswa, wisuda, dan pembinaan mahasiswa.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 1 (Loket Kemahasiswaan)',
                'kemahasiswaan.filkom@ub.ac.id',
            ],
            [
                'LAY-03',
                'Keuangan',
                null,
                'Menangani pembayaran UKT, keringanan/pembebasan UKT, bantuan keuangan, dan administrasi tagihan mahasiswa.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 2 (Subbagian Keuangan)',
                'keuangan.filkom@ub.ac.id',
            ],
            [
                'LAY-04',
                'Umum dan Sarana Prasarana',
                null,
                'Menangani peminjaman BMN/aset non-IT, perlengkapan kegiatan, dan layanan umum fakultas.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 2 (Subbagian Umum & BMN)',
                'umum.filkom@ub.ac.id',
            ],
            [
                'LAY-05',
                'PSIK (Teknologi Informasi)',
                null,
                'Menangani reset akun SSO UB, FILKOM Apps, BRONE, serta kendala jaringan, server, dan Wi-Fi kampus.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 3 (Ruang PSIK)',
                'psik.filkom@ub.ac.id',
            ],
            [
                'LAY-06',
                'Laboratorium',
                null,
                'Menangani peminjaman alat laboratorium, akses ruang praktikum, dan dukungan perangkat praktikum.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung G Lantai 1–3 (Koordinator Lab)',
                'lab.filkom@ub.ac.id',
            ],
            [
                'LAY-07',
                'Unit Layanan Terpadu (ULT)',
                null,
                'Pintu utama pengajuan surat aktif kuliah, legalisir, dan surat pengantar akademik secara daring maupun luring.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 1 (Lobby ULT FILKOM)',
                'ult.filkom@ub.ac.id',
            ],
            [
                'LAY-08',
                'UPKAP (Pengembangan Karier & MBKM)',
                null,
                'Menangani program MBKM, Magang Industri, Kampus Mengajar, Program Bangkit, dan konversi SKS.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 2 (Ruang UPKAP)',
                'upkap.filkom@ub.ac.id',
            ],
            [
                'LAY-09',
                'Layanan Cek Plagiasi',
                null,
                'Melayani uji kesamaan naskah (Turnitin) untuk keperluan skripsi, tesis, dan publikasi ilmiah mahasiswa.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 1 (Meja Layanan Plagiasi)',
                'plagiasi.filkom@ub.ac.id',
            ],
            [
                'LAY-10',
                'Ruang Baca FILKOM',
                null,
                'Melayani peminjaman koleksi pustaka, repositori tugas akhir, dan penerbitan surat bebas pustaka.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 2 (Ruang Baca FILKOM)',
                'ruangbaca.filkom@ub.ac.id',
            ],
            [
                'LAY-11',
                'Jurnal FILKOM',
                null,
                'Menangani administrasi publikasi artikel pada jurnal ilmiah terbitan FILKOM UB.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 4 (Sekretariat Jurnal)',
                'jurnal.filkom@ub.ac.id',
            ],
            [
                'DEP-TI',
                'Departemen Teknik Informatika',
                'Teknik Informatika',
                'Layanan administrasi khusus mahasiswa Program Studi Teknik Informatika, Teknik Komputer, dan TIF.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 5 (Sekretariat DTIF)',
                'dtif.filkom@ub.ac.id',
            ],
            [
                'DEP-SI',
                'Departemen Sistem Informasi',
                'Sistem Informasi',
                'Layanan administrasi khusus mahasiswa Program Studi Sistem Informasi, Pendidikan TI, dan Teknologi Informasi.',
                'Senin–Jumat, 08.00–16.00 WIB',
                'Gedung F Lantai 6 (Sekretariat DSI)',
                'dsi.filkom@ub.ac.id',
            ],
        ];

        $unitMap = [];
        foreach ($units as [$code, $name, $prodi, $description, $hours, $location, $contact]) {
            $unitMap[$code] = ServiceUnit::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'department_prodi' => $prodi,
                    'description' => $description,
                    'operational_hours' => $hours,
                    'location' => $location,
                    'contact_info' => $contact,
                    'is_active' => true,
                ],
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
            // 12 FAQ awal (dipertahankan untuk kompatibilitas pengujian eksisting)
            [
                'cat' => 'transkrip',
                'unit' => 'LAY-01',
                'slug' => 'cara-mencetak-khs',
                'question' => 'Bagaimana cara mencetak KHS?',
                'answer' => 'Masuk ke SIAM, pilih menu Akademik lalu Kartu Hasil Studi, pilih semester, lalu tekan Cetak. KHS cetak mandiri sah untuk keperluan internal.',
                'keywords' => 'khs cetak hasil studi nilai',
                'is_featured' => true,
                'sort_order' => 1,
                'reference_links' => [
                    ['label' => 'SIAM UB', 'url' => 'https://siam.ub.ac.id'],
                ],
            ],
            [
                'cat' => 'sso',
                'unit' => 'LAY-05',
                'slug' => 'reset-kata-sandi-sso-ub',
                'question' => 'Bagaimana cara reset kata sandi SSO UB?',
                'answer' => 'Buka halaman lupa kata sandi SSO UB dan masukkan email UB. Jika email UB juga tidak bisa diakses, ajukan tiket kategori Pelayanan PSIK / Reset Akun SSO.',
                'keywords' => 'sso password sandi reset lupa login akun',
                'is_featured' => true,
                'sort_order' => 2,
                'reference_links' => [
                    ['label' => 'Laman Akun UB (IAM)', 'url' => 'https://iam.ub.ac.id'],
                ],
            ],
            [
                'cat' => 'ukt',
                'unit' => 'LAY-03',
                'slug' => 'batas-pembayaran-ukt-genap',
                'question' => 'Kapan batas pembayaran UKT semester genap?',
                'answer' => 'Batas pembayaran UKT semester genap 2026/2027 adalah 12 Januari 2027. Pembayaran dilakukan melalui bank mitra UB.',
                'keywords' => 'ukt bayar pembayaran batas uang',
                'is_featured' => false,
                'sort_order' => 3,
                'reference_links' => [
                    ['label' => 'SIAM UB', 'url' => 'https://siam.ub.ac.id'],
                ],
            ],
            [
                'cat' => 'surat',
                'unit' => 'LAY-07',
                'slug' => 'pengajuan-surat-aktif-kuliah',
                'question' => 'Bagaimana mengajukan surat keterangan aktif kuliah?',
                'answer' => 'Ajukan tiket topik Akademik / Legalisir / Surat Aktif Kuliah. Surat siap diambil di ULT dalam 2 hari kerja.',
                'keywords' => 'surat aktif kuliah keterangan legalisir',
                'is_featured' => false,
                'sort_order' => 4,
                'reference_links' => [
                    ['label' => 'Portal ULT FILKOM', 'url' => 'https://filkom.ub.ac.id/layanan'],
                ],
            ],
            [
                'cat' => 'krs',
                'unit' => 'LAY-01',
                'slug' => 'batas-pengisian-krs',
                'question' => 'Kapan batas pengisian KRS?',
                'answer' => 'Pengisian KRS semester genap dibuka 5–16 Januari 2027. Perubahan KRS dilayani sampai minggu kedua perkuliahan.',
                'keywords' => 'krs rencana studi batas isi kuota kelas',
                'is_featured' => true,
                'sort_order' => 5,
                'reference_links' => [
                    ['label' => 'SIAM UB', 'url' => 'https://siam.ub.ac.id'],
                ],
            ],
            [
                'cat' => 'krs',
                'unit' => 'LAY-01',
                'slug' => 'kelas-penuh-saat-isi-krs',
                'question' => 'Kelas penuh saat mengisi KRS, apa yang harus dilakukan?',
                'answer' => 'Pilih kelas paralel lain bila tersedia. Jika semua kelas penuh dan mata kuliah wajib, ajukan tiket topik Akademik / Registrasi Akademik (KRS) beserta tangkapan layar.',
                'keywords' => 'krs penuh kuota kelas simpan',
                'is_featured' => false,
                'sort_order' => 6,
                'reference_links' => [],
            ],
            [
                'cat' => 'ruang',
                'unit' => null,
                'slug' => 'cara-meminjam-ruang',
                'question' => 'Bagaimana cara meminjam ruang?',
                'answer' => 'Buka menu Ruang di modul Facility, pilih tanggal dan jam, lalu pilih ruang yang tersedia.',
                'keywords' => 'pinjam ruang booking kelas aula',
                'is_featured' => false,
                'sort_order' => 7,
                'reference_links' => [],
            ],
            [
                'cat' => 'upkap-magang-industri',
                'unit' => 'LAY-08',
                'slug' => 'konversi-sks-magang-industri-mbkm',
                'question' => 'Bagaimana cara mengajukan konversi SKS Magang Industri / MBKM?',
                'answer' => 'Ajukan tiket topik Pelayanan UPKAP / Magang Industri dengan melampirkan LoA, silabus kegiatan, dan persetujuan dosen pembimbing untuk diproses UPKAP.',
                'keywords' => 'upkap mbkm magang industri konversi sks bangkit kampus mengajar',
                'is_featured' => false,
                'sort_order' => 8,
                'reference_links' => [
                    ['label' => 'Informasi MBKM FILKOM', 'url' => 'https://filkom.ub.ac.id/akademik/mbkm'],
                ],
            ],
            [
                'cat' => 'cek-plagiasi',
                'unit' => 'LAY-09',
                'slug' => 'prosedur-cek-plagiasi-skripsi-tesis',
                'question' => 'Bagaimana prosedur uji cek plagiasi skripsi atau tesis?',
                'answer' => 'Ajukan tiket topik Pelayanan Cek Plagiasi dengan melampirkan naskah PDF final dan kartu bimbingan agar diproses petugas cek plagiasi.',
                'keywords' => 'plagiasi turnitin skripsi tesis cek kesamaan',
                'is_featured' => false,
                'sort_order' => 9,
                'reference_links' => [
                    ['label' => 'Panduan Cek Plagiasi FILKOM', 'url' => 'https://filkom.ub.ac.id/layanan/cek-plagiasi'],
                ],
            ],
            [
                'cat' => 'ruang-baca',
                'unit' => 'LAY-10',
                'slug' => 'surat-bebas-pustaka-ruang-baca',
                'question' => 'Bagaimana cara mengurus surat bebas pustaka Ruang Baca FILKOM?',
                'answer' => 'Pastikan seluruh pinjaman buku telah dikembalikan tanpa denda, lalu ajukan tiket topik Pelayanan Ruang Baca untuk verifikasi bebas pustaka.',
                'keywords' => 'ruang baca perpustakaan bebas pustaka buku pinjam',
                'is_featured' => false,
                'sort_order' => 10,
                'reference_links' => [
                    ['label' => 'Ruang Baca FILKOM', 'url' => 'https://filkom.ub.ac.id/ruang-baca'],
                ],
            ],
            [
                'cat' => 'psik-apps-brone',
                'unit' => 'LAY-05',
                'slug' => 'kendala-akses-filkom-apps-brone',
                'question' => 'Kendala akses FILKOM Apps atau BRONE harus melapor ke mana?',
                'answer' => 'Pilih topik Pelayanan PSIK / FILKOM Apps/BRONE dengan menyertakan NIM dan tangkapan layar pesan galat yang muncul.',
                'keywords' => 'filkom apps brone lms elearning login error',
                'is_featured' => false,
                'sort_order' => 11,
                'reference_links' => [
                    ['label' => 'BRONE UB', 'url' => 'https://brone.ub.ac.id'],
                ],
            ],
            [
                'cat' => 'kemahasiswaan-skm',
                'unit' => 'LAY-02',
                'slug' => 'validasi-poin-skm-kemahasiswaan',
                'question' => 'Bagaimana pengajuan validasi poin Satuan Kegiatan Mahasiswa (SKM)?',
                'answer' => 'Unggah sertifikat kegiatan ke sistem kemahasiswaan, lalu ajukan tiket topik Kemahasiswaan / Satuan Kegiatan Mahasiswa (SKM) jika ada poin belum terverifikasi.',
                'keywords' => 'skm satuan kegiatan mahasiswa poin kemahasiswaan sertifikat',
                'is_featured' => false,
                'sort_order' => 12,
                'reference_links' => [
                    ['label' => 'Sistem Kemahasiswaan UB', 'url' => 'https://kemahasiswaan.ub.ac.id'],
                ],
            ],

            // 9 FAQ resmi HaloFILKOM
            [
                'cat' => 'akademik-semester-antara',
                'unit' => 'LAY-01',
                'slug' => 'nilai-praktikum-semester-antara',
                'question' => 'Bagaimana ketentuan Nilai Praktikum Semester Antara?',
                'answer' => 'Pada Semester Antara, mata kuliah yang mengulang hanya komponen teori tetap mengikuti ketentuan nilai praktikum sebelumnya apabila telah lulus praktikum. Jika nilai praktikum belum muncul atau tidak sesuai di SIAM, ajukan tiket ke Layanan Akademik dengan melampirkan bukti nilai praktikum semester reguler.',
                'keywords' => 'nilai praktikum semester antara sa mengulang siam',
                'is_featured' => false,
                'sort_order' => 13,
                'reference_links' => [
                    ['label' => 'Informasi Akademik FILKOM', 'url' => 'https://filkom.ub.ac.id/akademik'],
                ],
            ],
            [
                'cat' => 'surat',
                'unit' => 'LAY-07',
                'slug' => 'tautan-daring-surat-akademik',
                'question' => 'Di mana mengakses Tautan Daring Surat Akademik?',
                'answer' => 'Pengajuan surat keterangan aktif kuliah, surat pengantar penelitian/PKL, dan legalisir dapat diakses secara daring melalui layanan ULT FILKOM atau dengan mengajukan tiket pada topik Akademik / Legalisir / Surat Aktif Kuliah.',
                'keywords' => 'tautan daring surat akademik ult aktif kuliah pengantar legalisir',
                'is_featured' => false,
                'sort_order' => 14,
                'reference_links' => [
                    ['label' => 'Layanan Surat Daring FILKOM', 'url' => 'https://filkom.ub.ac.id/layanan-surat'],
                ],
            ],
            [
                'cat' => 'akademik-skripsi-tesis',
                'unit' => 'LAY-01',
                'slug' => 'proposal-skripsi-di-luar-periode',
                'question' => 'Bagaimana prosedur pengajuan Proposal Skripsi di Luar Periode?',
                'answer' => 'Mahasiswa yang mengajukan proposal skripsi di luar jadwal periode reguler wajib memperoleh persetujuan calon dosen pembimbing dan Ketua Program Studi terlebih dahulu, lalu mengajukan permohonan melalui Layanan Akademik dengan melampirkan formulir persetujuan serta KRS berjalan.',
                'keywords' => 'proposal skripsi luar periode pembimbing kaprodi tugas akhir',
                'is_featured' => false,
                'sort_order' => 15,
                'reference_links' => [
                    ['label' => 'Panduan Skripsi FILKOM', 'url' => 'https://filkom.ub.ac.id/akademik/skripsi'],
                ],
            ],
            [
                'cat' => 'ukt',
                'unit' => 'LAY-03',
                'slug' => 'pembebasan-ukt',
                'question' => 'Apa syarat pengajuan Pembebasan UKT?',
                'answer' => 'Pembebasan UKT diberikan kepada mahasiswa yang telah menyelesaikan seluruh kewajiban akademik (yudisium/lulus sebelum masa pembayaran berakhir) atau memenuhi ketentuan khusus UB. Pengajuan dilakukan melalui sistem keuangan UB dengan melampirkan SKL/berita acara ujian akhir dan verifikasi Subbagian Keuangan.',
                'keywords' => 'pembebasan ukt bebas ukt lulus yudisium keuangan',
                'is_featured' => false,
                'sort_order' => 16,
                'reference_links' => [
                    ['label' => 'Informasi Keuangan UB', 'url' => 'https://keuangan.ub.ac.id'],
                ],
            ],
            [
                'cat' => 'ukt',
                'unit' => 'LAY-03',
                'slug' => 'bantuan-keuangan',
                'question' => 'Bagaimana cara mengajukan Bantuan Keuangan mahasiswa?',
                'answer' => 'Mahasiswa yang mengalami kondisi darurat ekonomi atau membutuhkan bantuan keuangan dapat mengajukan permohonan peninjauan UKT/bantuan melalui layanan Keuangan FILKOM dan Direktorat Kemahasiswaan UB dengan melampirkan surat permohonan orang tua/wali serta dokumen pendukung kondisi ekonomi.',
                'keywords' => 'bantuan keuangan ukt darurat ekonomi peninjauan',
                'is_featured' => false,
                'sort_order' => 17,
                'reference_links' => [
                    ['label' => 'Layanan Bantuan Keuangan UB', 'url' => 'https://sibaku.ub.ac.id'],
                ],
            ],
            [
                'cat' => 'ukt',
                'unit' => 'LAY-03',
                'slug' => 'keringanan-ukt-50-persen',
                'question' => 'Bagaimana ketentuan Keringanan UKT 50%?',
                'answer' => 'Keringanan UKT 50% berlaku bagi mahasiswa program sarjana pada semester akhir yang hanya mengambil maksimal 6 SKS (atau hanya tugas akhir/skripsi) sesuai ketentuan resmi Universitas Brawijaya. Permohonan diajukan pada periode yang ditetapkan sebelum masa pembayaran UKT berakhir melalui laman resmi SIBAKU UB dan diverifikasi Bagian Keuangan FILKOM.',
                'keywords' => 'keringanan ukt 50 persen semester akhir 6 sks skripsi sibaku',
                'is_featured' => true,
                'sort_order' => 18,
                'reference_links' => [
                    ['label' => 'SIBAKU Universitas Brawijaya', 'url' => 'https://sibaku.ub.ac.id'],
                    ['label' => 'Pedoman Keringanan UKT FILKOM', 'url' => 'https://filkom.ub.ac.id/keuangan/keringanan-ukt'],
                ],
            ],
            [
                'cat' => 'ukt',
                'unit' => 'LAY-03',
                'slug' => 'tata-cara-pembayaran-ukt',
                'question' => 'Bagaimana Tata Cara Pembayaran UKT?',
                'answer' => 'Cek kode bayar dan nominal tagihan UKT di menu Keuangan pada SIAM UB. Lakukan pembayaran melalui kanal resmi bank mitra UB (BRI, BNI, Mandiri, BTN, atau BCA Virtual Account) sebelum tanggal jatuh tempo, lalu simpan bukti bayar hingga status di SIAM berubah menjadi lunas.',
                'keywords' => 'tata cara pembayaran ukt bank mitra virtual account siam tagihan',
                'is_featured' => false,
                'sort_order' => 19,
                'reference_links' => [
                    ['label' => 'SIAM UB', 'url' => 'https://siam.ub.ac.id'],
                    ['label' => 'Panduan Pembayaran UKT UB', 'url' => 'https://selma.ub.ac.id/tata-cara-pembayaran'],
                ],
            ],
            [
                'cat' => 'kemahasiswaan-wisuda',
                'unit' => 'LAY-02',
                'slug' => 'tahapan-pendaftaran-wisuda',
                'question' => 'Apa saja Tahapan Pendaftaran Wisuda?',
                'answer' => 'Setelah dinyatakan lulus yudisium, pastikan seluruh persyaratan bebas pustaka, validasi SKM, dan data ijazah di SIAM telah terverifikasi. Selanjutnya daftar periode wisuda melalui SIAM pada menu Wisuda, unggah pasfoto resmi, dan selesaikan verifikasi berkas di Kemahasiswaan FILKOM.',
                'keywords' => 'tahapan pendaftaran wisuda yudisium skl ijazah siam',
                'is_featured' => true,
                'sort_order' => 20,
                'reference_links' => [
                    ['label' => 'SIAM UB (Menu Wisuda)', 'url' => 'https://siam.ub.ac.id'],
                    ['label' => 'Informasi Wisuda UB', 'url' => 'https://akademik.ub.ac.id/wisuda'],
                ],
            ],
            [
                'cat' => 'perlengkapan',
                'unit' => 'LAY-04',
                'slug' => 'peminjaman-bmn-aset',
                'question' => 'Bagaimana prosedur Peminjaman BMN/Aset di FILKOM?',
                'answer' => 'Pengajuan peminjaman Barang Milik Negara (BMN) atau aset non-IT (seperti proyektor portabel, sound system, meja, atau perlengkapan acara) dilakukan minimal 3 hari kerja sebelum kegiatan dengan melampirkan surat permohonan resmi melalui topik Sarana Prasarana non IT.',
                'keywords' => 'peminjaman bmn aset perlengkapan barang sarana prasarana',
                'is_featured' => false,
                'sort_order' => 21,
                'reference_links' => [
                    ['label' => 'Layanan Umum & BMN FILKOM', 'url' => 'https://filkom.ub.ac.id/sarpras'],
                ],
            ],

            // Pengisi kategori kelompok yang sebelumnya kosong (Laboratorium, Jurnal FILKOM, Departemen & Lainnya)
            [
                'cat' => 'alatlab',
                'unit' => 'LAY-06',
                'slug' => 'peminjaman-alat-laboratorium',
                'question' => 'Bagaimana cara meminjam alat atau mengakses Laboratorium FILKOM?',
                'answer' => 'Mahasiswa yang memerlukan peminjaman perangkat keras, modul praktikum, atau akses laboratorium di luar jam praktikum wajib mengajukan permohonan melalui topik Pelayanan Laboratorium dengan persetujuan dosen pengampu/pembimbing.',
                'keywords' => 'laboratorium alat lab praktikum perangkat keras pinjam',
                'is_featured' => false,
                'sort_order' => 22,
                'reference_links' => [
                    ['label' => 'Laboratorium FILKOM UB', 'url' => 'https://filkom.ub.ac.id/laboratorium'],
                ],
            ],
            [
                'cat' => 'jurnal-filkom',
                'unit' => 'LAY-11',
                'slug' => 'publikasi-jurnal-filkom',
                'question' => 'Bagaimana prosedur pengajuan dan status artikel Jurnal FILKOM?',
                'answer' => 'Pengiriman naskah dilakukan melalui sistem OJS Jurnal FILKOM (JTIik / J-PTIIK) sesuai templat resmi. Untuk pertanyaan status review, LOA, atau administrasi penerbitan, ajukan tiket pada topik Jurnal FILKOM dengan menyertakan ID naskah.',
                'keywords' => 'jurnal filkom ojs jtiik jptiik publikasi loa artikel',
                'is_featured' => false,
                'sort_order' => 23,
                'reference_links' => [
                    ['label' => 'Portal Jurnal FILKOM (JTIik)', 'url' => 'https://jtiik.ub.ac.id'],
                    ['label' => 'J-PTIIK FILKOM UB', 'url' => 'https://j-ptiik.ub.ac.id'],
                ],
            ],
            [
                'cat' => 'departemen',
                'unit' => 'DEP-TI',
                'slug' => 'layanan-administrasi-departemen-prodi',
                'question' => 'Layanan apa saja yang ditangani langsung oleh Departemen / Prodi?',
                'answer' => 'Departemen Teknik Informatika dan Departemen Sistem Informasi menangani konsultasi kurikulum prodi, penentuan dosen pembimbing akademik/skripsi, rekomendasi kegiatan prodi, dan administrasi akademik tingkat program studi. Pilih topik Layanan Departemen / Prodi agar tiket langsung diarahkan ke sekretariat departemen sesuai prodi Anda.',
                'keywords' => 'departemen prodi teknik informatika sistem informasi kaprodi',
                'is_featured' => false,
                'sort_order' => 24,
                'reference_links' => [
                    ['label' => 'Departemen & Prodi FILKOM', 'url' => 'https://filkom.ub.ac.id/departemen'],
                ],
            ],
        ];

        foreach ($faqs as $faqData) {
            Faq::query()->updateOrCreate(
                ['question' => $faqData['question']],
                [
                    'category_id' => $categoryMap[$faqData['cat']]->id ?? null,
                    'service_unit_id' => $faqData['unit'] !== null ? ($unitMap[$faqData['unit']]->id ?? null) : null,
                    'slug' => $faqData['slug'],
                    'answer' => $faqData['answer'],
                    'keywords' => $faqData['keywords'],
                    'is_active' => true,
                    'is_featured' => $faqData['is_featured'],
                    'sort_order' => $faqData['sort_order'],
                    'reference_links' => $faqData['reference_links'],
                    'attachment_path' => null,
                    'attachment_name' => null,
                    'attachment_mime' => null,
                    'attachment_size' => null,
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
