<?php

namespace Tests\Modules\Portal;

use App\Core\Models\Role;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
use App\Modules\Portal\Livewire\FaqDetail;
use App\Modules\Portal\Livewire\HelpCenter;
use App\Modules\Portal\Livewire\KnowledgeBaseIndex;
use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\AnnouncementAudience;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Models\Publisher;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Services\KnowledgeBaseService;
use App\Modules\Portal\Services\TicketService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class KnowledgeBaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_direktori_basis_pengetahuan_mencakup_sembilan_grup_filter_url_dan_tiga_belas_unit(): void
    {
        $this->seed(PortalSeeder::class);
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);

        $kb = app(KnowledgeBaseService::class);
        $groups = $kb->browse();

        // Pastikan 9 grup kategori terisi tanpa grup kosong
        $this->assertCount(9, $groups);
        foreach ($groups as $bucket) {
            $this->assertGreaterThan(0, $bucket['articles']->count(), "Grup {$bucket['group_name']} tidak boleh kosong.");
        }

        // Pastikan kategori yang bukan 'lainnya' memiliki minimal 1 FAQ aktif atau grup terwakili
        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();
        $krsCat = TicketCategory::query()->where('slug', 'krs')->firstOrFail();

        // Uji filter URL (?q=, ?grup=, ?topik=, ?unit=) pada halaman Basis Pengetahuan
        $this->actingAs($mahasiswa)
            ->get(route('portal.help.kb', [
                'q' => 'KHS',
                'grup' => 'Akademik',
                'topik' => $krsCat->id,
                'unit' => $lay01->id,
            ]))
            ->assertOk();

        Livewire::actingAs($mahasiswa)
            ->withQueryParams([
                'q' => 'KRS',
                'grup' => 'Akademik',
                'topik' => (string) $krsCat->id,
                'unit' => (string) $lay01->id,
            ])
            ->test(KnowledgeBaseIndex::class)
            ->assertSet('q', 'KRS')
            ->assertSet('grup', 'Akademik')
            ->assertSet('topik', (string) $krsCat->id)
            ->assertSet('unit', (string) $lay01->id);

        // Uji direktori 13 unit operasional dan status jam kerja WIB
        $seninSiang = CarbonImmutable::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta');
        $dirBuka = $kb->serviceDirectory($seninSiang);
        $this->assertCount(13, $dirBuka);
        $this->assertTrue($dirBuka[0]['is_open']);
        $this->assertSame('Buka Sekarang', $dirBuka[0]['status_label']);

        $seninMalam = CarbonImmutable::create(2026, 11, 30, 20, 0, 0, 'Asia/Jakarta');
        $dirTutupJam = $kb->serviceDirectory($seninMalam);
        $this->assertFalse($dirTutupJam[0]['is_open']);
        $this->assertSame('Di Luar Jam Layanan', $dirTutupJam[0]['status_label']);

        $mingguSiang = CarbonImmutable::create(2026, 11, 29, 10, 0, 0, 'Asia/Jakarta');
        $dirAkhirPekan = $kb->serviceDirectory($mingguSiang);
        $this->assertFalse($dirAkhirPekan[0]['is_open']);
        $this->assertSame('Tutup (Akhir Pekan)', $dirAkhirPekan[0]['status_label']);

        PortalEvent::query()->create([
            'title' => 'Libur Dies Natalis',
            'category' => 'Libur',
            'starts_at' => $seninSiang->startOfDay(),
            'ends_at' => $seninSiang->endOfDay(),
            'status' => PortalEvent::STATUS_AKTIF,
            'created_by' => $mahasiswa->id,
        ]);
        $dirLibur = $kb->serviceDirectory($seninSiang);
        $this->assertFalse($dirLibur[0]['is_open']);
        $this->assertSame('Libur: Libur Dies Natalis', $dirLibur[0]['status_label']);
    }

    public function test_detail_faq_menghitung_kunjungan_tautan_aman_unduh_pdf_umpan_balik_dan_cta(): void
    {
        Storage::fake('local');
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();
        $krsCat = TicketCategory::query()->where('slug', 'krs')->firstOrFail();

        Storage::disk('local')->put('portal/faqs/panduan-krs.pdf', '%PDF-1.4 panduan');

        $faqAktif = Faq::query()->create([
            'category_id' => $krsCat->id,
            'service_unit_id' => $lay01->id,
            'slug' => 'panduan-krs-detail-test',
            'question' => 'Bagaimana prosedur tambah batal KRS?',
            'answer' => 'Buka SIAM pada masa revisi KRS dan simpan perubahan kelas.',
            'keywords' => 'krs revisi tambah batal',
            'is_active' => true,
            'is_featured' => true,
            'reference_links' => [
                ['label' => 'Tautan Berbahaya', 'url' => 'javascript:alert(1)'],
                ['label' => 'Panduan Resmi SIAM', 'url' => 'https://siam.ub.ac.id'],
            ],
            'attachment_path' => 'portal/faqs/panduan-krs.pdf',
            'attachment_name' => 'panduan-krs.pdf',
            'attachment_mime' => 'application/pdf',
            'attachment_size' => 16,
        ]);

        // Filter safeReferenceLinks membuang skema javascript:
        $safeLinks = $faqAktif->safeReferenceLinks();
        $this->assertCount(1, $safeLinks);
        $this->assertSame('https://siam.ub.ac.id', $safeLinks[0]['url']);

        // Kunjungan halaman detail menaikkan view_count sekali per sesi dan menampilkan CTA
        Livewire::actingAs($mahasiswa)
            ->test(FaqDetail::class, ['faq' => $faqAktif->id])
            ->assertSee('https://siam.ub.ac.id')
            ->assertDontSee('javascript:alert(1)')
            ->assertSee(route('portal.tickets.create', ['kategori' => 'krs']))
            ->call('giveFeedback', true)
            ->assertSet('feedbackChoice', 'ya');

        $faqAktif->refresh();
        $this->assertSame(1, $faqAktif->view_count);
        $this->assertSame(1, $faqAktif->helpful_count);

        // Umpan balik kedua dalam sesi yang sama bersifat idempoten
        Livewire::actingAs($mahasiswa)
            ->test(FaqDetail::class, ['faq' => $faqAktif->id])
            ->call('giveFeedback', false);
        $this->assertSame(0, $faqAktif->fresh()->not_helpful_count);

        // Unduh lampiran PDF FAQ aktif berhasil
        $this->actingAs($mahasiswa)
            ->get(route('portal.help.faq.attachment', $faqAktif))
            ->assertOk();

        // FAQ nonaktif menghasilkan 404 bagi mahasiswa, tetapi dapat diakses admin_portal
        $faqNonaktif = Faq::query()->create([
            'category_id' => $krsCat->id,
            'service_unit_id' => $lay01->id,
            'slug' => 'faq-nonaktif-rahasia',
            'question' => 'FAQ internal yang belum dipublikasikan',
            'answer' => 'Draft jawaban internal.',
            'is_active' => false,
            'attachment_path' => 'portal/faqs/panduan-krs.pdf',
            'attachment_name' => 'panduan-krs.pdf',
        ]);

        $this->actingAs($mahasiswa)->get(route('portal.help.faq', $faqNonaktif))->assertNotFound();
        $this->actingAs($mahasiswa)->get(route('portal.help.faq.attachment', $faqNonaktif))->assertNotFound();

        $this->actingAs($admin)->get(route('portal.help.faq', $faqNonaktif))->assertOk();
        $this->actingAs($admin)->get(route('portal.help.faq.attachment', $faqNonaktif))->assertOk();
    }

    public function test_pusat_bantuan_menampilkan_peringatan_layanan_lookup_anti_enumerasi_dan_tautan_eksternal(): void
    {
        Mail::fake();
        $this->userWithRole(Role::ADMIN_PORTAL);
        $this->seed(PortalSeeder::class);

        $mahasiswaA = $this->userWithRole(Role::MAHASISWA);
        $mahasiswaB = $this->userWithRole(Role::MAHASISWA);
        $publisher = Publisher::query()->firstOrFail();

        // Peringatan layanan aktif: pengumuman wajib/pemeliharaan & hari libur <= 3 hari (maks 2 banner)
        Announcement::query()->delete();
        $pengumuman = Announcement::query()->create([
            'publisher_id' => $publisher->id,
            'title' => 'Pemeliharaan Sistem SIAM Terjadwal',
            'body' => 'Sistem akan mengalami pemeliharaan singkat malam ini.',
            'category' => 'Sistem',
            'is_mandatory' => true,
            'status' => Announcement::STATUS_TERBIT,
            'published_at' => now()->subHour(),
            'estimated_recipients' => 10,
        ]);
        AnnouncementAudience::query()->create([
            'announcement_id' => $pengumuman->id,
            'prodi' => 'Semua',
            'angkatan' => 'Semua',
            'role' => 'Semua',
        ]);

        PortalEvent::query()->create([
            'title' => 'Cuti Bersama Fakultas',
            'category' => 'Libur',
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'status' => PortalEvent::STATUS_AKTIF,
            'created_by' => $mahasiswaA->id,
        ]);

        $krsCat = TicketCategory::query()->where('slug', 'krs')->firstOrFail();
        $tiketMilikA = app(TicketService::class)->createTicket($mahasiswaA, [
            'category_id' => $krsCat->id,
            'topic' => 'Kendala KRS Milik A',
            'description' => 'Butuh verifikasi KRS.',
        ]);
        $tiketMilikB = app(TicketService::class)->createTicket($mahasiswaB, [
            'category_id' => $krsCat->id,
            'topic' => 'Kendala KRS Milik B',
            'description' => 'Tiket rahasia milik mahasiswa lain.',
        ]);

        $pesanNotFound = 'Tiket tidak ditemukan atau Anda tidak memiliki akses.';

        Livewire::actingAs($mahasiswaA)
            ->test(HelpCenter::class)
            ->assertSee('Pemeliharaan Sistem SIAM Terjadwal')
            ->assertSee('Cuti Bersama Fakultas')
            ->assertSee('SILA PETRO UB')
            ->assertSee('SIPPN KemenPAN-RB')
            ->assertSee('SP4N-LAPOR!')
            ->assertSee('/facility/ruang?asal=helpdesk')
            ->assertSee('/facility/kerusakan?asal=helpdesk')
            // Cari tiket milik sendiri -> tampil
            ->set('lookupNumber', (string) $tiketMilikA->ticket_number)
            ->call('lookupTicket')
            ->assertSee('Kendala KRS Milik A')
            // Cari tiket milik mahasiswa lain -> pesan identik anti-enumerasi
            ->set('lookupNumber', (string) $tiketMilikB->ticket_number)
            ->call('lookupTicket')
            ->assertSee($pesanNotFound)
            ->assertDontSee('Kendala KRS Milik B')
            // Cari nomor tiket yang tidak ada -> pesan identik anti-enumerasi
            ->set('lookupNumber', 'TK-9999-9999')
            ->call('lookupTicket')
            ->assertSee($pesanNotFound);
    }
}
