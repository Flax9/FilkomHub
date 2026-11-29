<?php

namespace Tests\Modules\Portal;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Models\Role;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
use App\Modules\Portal\Livewire\HelpCenter;
use App\Modules\Portal\Livewire\RoutingAndFaqAdmin;
use App\Modules\Portal\Livewire\TicketCreate;
use App\Modules\Portal\Livewire\TicketDetail;
use App\Modules\Portal\Models\ChatbotLog;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Models\RoutingRule;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\ServiceUnitMember;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Services\TicketService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SmartRoutingAndDeflectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_defleksi_faq_rekomendasi_topik_dan_peringatan_tiket_ganda_di_form_tiket(): void
    {
        Mail::fake();
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $uktCat = TicketCategory::query()->where('slug', 'ukt')->firstOrFail();

        // Buat tiket aktif dalam 14 hari terakhir pada kategori UKT
        $tiketLama = app(TicketService::class)->createTicket($mahasiswa, [
            'category_id' => $uktCat->id,
            'topic' => 'Pembayaran UKT semester ganjil',
            'description' => 'Tagihan belum terverifikasi.',
        ]);

        // Pastikan ada FAQ aktif bertopik UKT untuk defleksi langsung
        Faq::query()->create([
            'category_id' => $uktCat->id,
            'service_unit_id' => ServiceUnit::query()->where('code', 'LAY-03')->value('id'),
            'slug' => 'faq-defleksi-ukt-test',
            'question' => 'Bagaimana jika tagihan UKT belum berubah?',
            'answer' => 'Unggah bukti bayar dan tunggu sinkronisasi maksimal 1x24 jam.',
            'keywords' => 'ukt tagihan pembayaran belum berubah',
            'is_active' => true,
        ]);

        Livewire::actingAs($mahasiswa)
            ->test(TicketCreate::class)
            ->set('topic', 'Tagihan UKT belum berubah setelah bayar')
            // Chip rekomendasi topik & defleksi FAQ muncul langsung
            ->assertSee('Keuangan')
            ->assertSee('Bagaimana jika tagihan UKT belum berubah?')
            ->assertSee('Masalah terjawab, kembali ke Bantuan')
            // Terapkan rekomendasi topik 1-klik
            ->call('applyRecommendedCategory', $uktCat->id)
            ->assertSet('categoryId', (string) $uktCat->id)
            // Peringatan tiket aktif ganda (14 hari) muncul non-blocking
            ->assertSee((string) $tiketLama->ticket_number);
    }

    public function test_alur_tertutup_chatbot_tidak_membantu_menjadi_tiket_dan_reset_chatbot_log_id(): void
    {
        Mail::fake();
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $khsCat = TicketCategory::query()->where('slug', 'transkrip')->firstOrFail();

        // Langkah 1: Bertanya di HelpCenter lalu beri feedback tidak membantu
        $hc = Livewire::actingAs($mahasiswa)
            ->test(HelpCenter::class)
            ->set('questionInput', 'Bagaimana cara mencetak KHS?')
            ->call('ask')
            ->call('giveFeedback', 2, false);

        $log = ChatbotLog::query()
            ->where('user_id', $mahasiswa->id)
            ->latest('id')
            ->firstOrFail();

        $hc->call('createTicketFromMessage', 3)
            ->assertRedirectContains('chatbot_log='.$log->id);

        // Langkah 2: Buka TicketCreate dengan query param ?chatbot_log=..., lalu submit tiket
        $tc = Livewire::actingAs($mahasiswa)
            ->withQueryParams([
                'chatbot_log' => (string) $log->id,
                'dari_chatbot' => '1',
                'judul' => 'Bagaimana cara mencetak KHS?',
                'deskripsi' => 'Jawaban FAQ belum menyelesaikan masalah saya.',
            ])
            ->test(TicketCreate::class)
            ->assertSet('chatbotLogId', $log->id)
            ->set('categoryId', (string) $khsCat->id)
            ->set('serviceType', Ticket::SERVICE_TYPE_BANTUAN)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('chatbotLogId', null)
            ->assertSet('fromChatbot', false);

        $tiket = Ticket::query()->where('student_id', $mahasiswa->id)->latest('id')->firstOrFail();
        $this->assertSame($tiket->id, $log->fresh()->converted_to_ticket_id);
    }

    public function test_perhitungan_sla_melewati_libur_multihari_pada_preview_create_dan_eskalasi(): void
    {
        Mail::fake();
        $this->seed(PortalSeeder::class);

        // Bekukan waktu pada Jumat 27 Nov 2026 pukul 10:00 WIB
        $jumat = CarbonImmutable::create(2026, 11, 27, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($jumat);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);

        try {
            // Libur fakultas 2 hari berturut-turut: Senin 30 Nov - Selasa 1 Des 2026
            PortalEvent::query()->create([
                'title' => 'Libur Dies Natalis FILKOM',
                'category' => 'Libur',
                'starts_at' => CarbonImmutable::create(2026, 11, 30, 0, 0, 0, 'Asia/Jakarta'),
                'ends_at' => CarbonImmutable::create(2026, 12, 1, 23, 59, 59, 'Asia/Jakarta'),
                'status' => PortalEvent::STATUS_AKTIF,
                'created_by' => $mahasiswa->id,
            ]);

            $uktCat = TicketCategory::query()->where('slug', 'ukt')->firstOrFail(); // SLA default 2 hari kerja
            $tickets = app(TicketService::class);

            // previewRouting: Jumat + 2 hari kerja (lewati Sab, Min, Sen libur, Sel libur) -> Kamis 3 Des 2026
            $preview = $tickets->previewRouting($uktCat->id, $mahasiswa);
            $this->assertSame('2026-12-03', $preview['estimated_sla_due_at']->format('Y-m-d'));

            // createTicket: Jumat + 2 hari kerja -> Kamis 3 Des 2026
            $tiketBaru = $tickets->createTicket($mahasiswa, [
                'category_id' => $uktCat->id,
                'topic' => 'Uji SLA Libur Multihari',
                'description' => 'Memastikan SLA melewati tanggal libur.',
            ]);
            $this->assertSame('2026-12-03', $tiketBaru->sla_due_at->format('Y-m-d'));

            // createFromEscalation: 3 hari kerja -> Jumat 4 Des 2026
            $tiketEskalasi = $tickets->createFromEscalation(new EscalationTicketRequested(
                student_id: $mahasiswa->id,
                topic: 'Eskalasi Advisor saat Libur',
                description: 'Kasus eskalasi mahasiswa.',
            ));
            $this->assertSame('2026-12-04', $tiketEskalasi->sla_due_at->format('Y-m-d'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_notifikasi_unit_operasional_sla_reopen_dan_pemisahan_lampiran_komentar(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $koordLay01 = $this->userWithRole(Role::DOSEN);
        $koordLay05 = $this->userWithRole(Role::DOSEN);

        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();
        $lay05 = ServiceUnit::query()->where('code', 'LAY-05')->firstOrFail();

        ServiceUnitMember::query()->create([
            'service_unit_id' => $lay01->id,
            'user_id' => $koordLay01->id,
            'is_coordinator' => true,
        ]);
        ServiceUnitMember::query()->create([
            'service_unit_id' => $lay05->id,
            'user_id' => $koordLay05->id,
            'is_coordinator' => true,
        ]);

        $tickets = app(TicketService::class);
        $krsCat = TicketCategory::query()->where('slug', 'krs')->firstOrFail();
        $lainnyaCat = TicketCategory::query()->where('slug', 'lainnya')->firstOrFail();

        // 1. Notifikasi unit pada createTicket + lampiran awal
        $lampiranAwal = UploadedFile::fake()->create('awal.pdf', 100, 'application/pdf');
        $tiket = $tickets->createTicket($mahasiswa, [
            'category_id' => $krsCat->id,
            'topic' => 'KRS bermasalah dengan lampiran',
            'description' => 'Lampiran awal terpisah dari lampiran komentar.',
        ], [$lampiranAwal]);

        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $koordLay01->id,
            'title' => "Tiket baru {$tiket->ticket_number}",
        ]);

        // 2. Notifikasi admin pada createFromEscalation lalu assignFromTriage ke LAY-05
        $tiketEskalasi = $tickets->createFromEscalation(new EscalationTicketRequested(
            student_id: $mahasiswa->id,
            topic: 'Eskalasi butuh triase',
            description: 'Perlu diteruskan admin.',
        ));
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $admin->id,
            'title' => "Eskalasi tiket {$tiketEskalasi->ticket_number}",
        ]);

        $tickets->assignFromTriage($admin, $tiketEskalasi, $lay05->id, $lainnyaCat->id);
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $koordLay05->id,
            'title' => "Tiket triase masuk: {$tiketEskalasi->ticket_number}",
        ]);

        // 3. Notifikasi unit tujuan pada moveUnit
        $tickets->moveUnit($koordLay01, $tiket, $lay05->id, 'Ditangani PSIK.');
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $koordLay05->id,
            'title' => "Tiket {$tiket->ticket_number} dipindahkan ke {$lay05->name}",
        ]);

        // 4. Tambah komentar beserta lampiran komentar -> terpisah di comment->attachments vs initialAttachments
        $lampiranKomentar = UploadedFile::fake()->create('balasan.png', 100, 'image/png');
        $komentar = $tickets->addComment($mahasiswa, $tiket->fresh(), 'Ini tangkapan layar terbaru.', [$lampiranKomentar]);

        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $koordLay05->id,
            'title' => "Komentar baru di tiket {$tiket->ticket_number}",
        ]);

        $tiket->refresh();
        $this->assertCount(1, $tiket->initialAttachments);
        $this->assertSame('awal.pdf', $tiket->initialAttachments->first()->original_name);
        $this->assertCount(1, $komentar->attachments);
        $this->assertSame('balasan.png', $komentar->attachments->first()->original_name);

        // Pastikan TicketDetail merender tiket beserta komentar dan lampirannya
        Livewire::actingAs($mahasiswa)
            ->test(TicketDetail::class, ['ticket' => $tiket])
            ->assertSee('awal.pdf')
            ->assertSee('balasan.png');

        // 5. Proses lalu selesaikan tiket dengan sla_breached_at terisi, lalu reopenTicket -> hitung ulang SLA & reset sla_breached_at=null
        $tickets->transitionStatus($koordLay05, $tiket->fresh(), Ticket::STATUS_DIPROSES);
        $tickets->transitionStatus($koordLay05, $tiket->fresh(), Ticket::STATUS_SELESAI);
        $tiket->update([
            'sla_breached_at' => now()->subDay(),
            'sla_due_at' => now()->subDays(2),
        ]);

        $dibukaKembali = $tickets->reopenTicket($mahasiswa, $tiket->fresh(), 'Kendala muncul lagi.');
        $this->assertSame(Ticket::STATUS_DIPROSES, $dibukaKembali->status);
        $this->assertNull($dibukaKembali->sla_breached_at);
        $this->assertTrue($dibukaKembali->sla_due_at->isFuture());
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $koordLay05->id,
            'title' => "Tiket {$tiket->ticket_number} dibuka kembali",
        ]);
    }

    public function test_admin_kelola_faq_kategori_redirect_routing_prodi_unit_dan_abaikan_kandidat(): void
    {
        $this->seed(PortalSeeder::class);

        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $calonAnggota = $this->userWithRole(Role::DOSEN);

        $ruangCat = TicketCategory::query()->where('slug', 'ruang')->firstOrFail();
        $deptCat = TicketCategory::query()->where('slug', 'departemen')->firstOrFail();
        $lay04 = ServiceUnit::query()->where('code', 'LAY-04')->firstOrFail();
        $depTi = ServiceUnit::query()->where('code', 'DEP-TI')->firstOrFail();
        $depSi = ServiceUnit::query()->where('code', 'DEP-SI')->firstOrFail();

        $faqRuang = Faq::query()->create([
            'category_id' => $ruangCat->id,
            'service_unit_id' => $lay04->id,
            'slug' => 'faq-pinjam-ruang-awal',
            'question' => 'Bagaimana cara meminjam ruang kelas?',
            'answer' => 'Gunakan modul Facility untuk peminjaman ruang.',
            'is_active' => true,
        ]);

        $kandidat = ChatbotLog::query()->create([
            'user_id' => $mahasiswa->id,
            'question' => 'Apakah kantin buka hari Sabtu?',
            'matched_faq_id' => null,
            'is_resolved_as_faq' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(RoutingAndFaqAdmin::class)
            // 1. Edit FAQ yang memiliki kategori redirect ('ruang')
            ->call('startEditFaq', $faqRuang->id)
            ->assertSet('faqCategoryId', (string) $ruangCat->id)
            ->set('faqQuestion', 'Bagaimana cara meminjam ruang aula FILKOM?')
            ->set('faqAnswer', 'Ajukan langsung melalui formulir Facility dengan kode ruang.')
            ->call('saveFaq')
            ->assertHasNoErrors()
            // 2. Ubah sub-baris route_by_prodi (Teknik Informatika & Sistem Informasi)
            ->set("prodiRules.{$deptCat->id}.Teknik Informatika.service_unit_id", (string) $depTi->id)
            ->set("prodiRules.{$deptCat->id}.Teknik Informatika.sla_business_days", 4)
            ->set("prodiRules.{$deptCat->id}.Sistem Informasi.service_unit_id", (string) $depSi->id)
            ->set("prodiRules.{$deptCat->id}.Sistem Informasi.sla_business_days", 5)
            ->call('saveRouting')
            // 3. Perbarui metadata ServiceUnit dan tambah/hapus ServiceUnitMember
            ->set('selectedUnitId', (string) $lay04->id)
            ->set('unitLocation', 'Gedung F Lantai 1')
            ->set('unitOperationalHours', 'Senin–Jumat 08:00–16:00 WIB')
            ->call('saveUnitMetadata')
            ->set('newMemberUserId', (string) $calonAnggota->id)
            ->set('newMemberIsCoordinator', true)
            ->call('addUnitMember')
            ->assertHasNoErrors()
            ->call('removeUnitMember', $calonAnggota->id)
            // 4. Abaikan kandidat FAQ
            ->call('dismissCandidate', $kandidat->id);

        $this->assertSame('Bagaimana cara meminjam ruang aula FILKOM?', $faqRuang->fresh()->question);
        $this->assertSame(4, RoutingRule::query()->where('category_id', $deptCat->id)->where('prodi', 'Teknik Informatika')->value('sla_business_days'));
        $this->assertSame(5, RoutingRule::query()->where('category_id', $deptCat->id)->where('prodi', 'Sistem Informasi')->value('sla_business_days'));
        $this->assertSame('Gedung F Lantai 1', $lay04->fresh()->location);
        $this->assertDatabaseMissing('portal.service_unit_members', [
            'service_unit_id' => $lay04->id,
            'user_id' => $calonAnggota->id,
        ]);
        $this->assertTrue($kandidat->fresh()->is_resolved_as_faq);
    }
}
