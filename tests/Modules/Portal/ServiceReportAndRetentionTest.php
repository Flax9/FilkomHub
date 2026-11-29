<?php

namespace Tests\Modules\Portal;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
use App\Modules\Portal\Livewire\ServiceReport;
use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\AnnouncementAudience;
use App\Modules\Portal\Models\AuditLog;
use App\Modules\Portal\Models\ChatbotLog;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\Publisher;
use App\Modules\Portal\Models\Rating;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\ServiceUnitMember;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketAttachment;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Services\ServiceReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceReportAndRetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_portal_melihat_laporan_agregat_dan_unduh_csv_tanpa_pii(): void
    {
        $this->seed(PortalSeeder::class);

        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $pelapor = User::factory()->create([
            'name' => 'Budi Rahasia Pelapor',
            'nim_nip' => '235150209999999',
            'email' => 'budi.rahasia@student.ub.ac.id',
            'role' => Role::MAHASISWA,
        ]);

        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();
        $lay05 = ServiceUnit::query()->where('code', 'LAY-05')->firstOrFail();
        $category = TicketCategory::query()->firstOrFail();

        $ticket = Ticket::query()->create([
            'ticket_number' => 'TK-2611-9001',
            'student_id' => $pelapor->id,
            'source_module' => 'portal',
            'category_id' => $category->id,
            'service_unit_id' => $lay01->id,
            'topic' => 'Permohonan transkrip sementara',
            'description' => 'Butuh verifikasi cepat untuk beasiswa.',
            'status' => Ticket::STATUS_SELESAI,
            'sla_due_at' => now()->addDays(1),
            'first_responded_at' => now()->subHours(2),
            'resolved_at' => now()->subHour(),
            'reopened_until' => now()->addDays(7),
        ]);

        Rating::query()->create([
            'ticket_id' => $ticket->id,
            'user_id' => $pelapor->id,
            'score' => 5,
            'comment' => 'Sangat terbantu',
        ]);

        $page = $this->actingAs($admin)->get(route('portal.manage.reports'));
        $page->assertOk();
        $page->assertSee('LAY-01');
        $page->assertSee('Layanan Akademik');
        $page->assertSee('LAY-05');
        $page->assertDontSee('Budi Rahasia Pelapor');
        $page->assertDontSee('235150209999999');
        $page->assertDontSee('budi.rahasia@student.ub.ac.id');
        $page->assertDontSee('student_id');

        $csvResponse = $this->actingAs($admin)->get(route('portal.manage.reports.csv'));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->getContent();
        $this->assertIsString($csvContent);
        $this->assertStringContainsString('Kode Unit', $csvContent);
        $this->assertStringContainsString('LAY-01', $csvContent);
        $this->assertStringContainsString('LAY-05', $csvContent);
        $this->assertStringContainsString('TOTAL', $csvContent);
        $this->assertStringNotContainsString('Budi Rahasia Pelapor', $csvContent);
        $this->assertStringNotContainsString('235150209999999', $csvContent);
        $this->assertStringNotContainsString('budi.rahasia@student.ub.ac.id', $csvContent);
        $this->assertStringNotContainsString('student_id', $csvContent);

        Livewire::actingAs($admin)
            ->test(ServiceReport::class)
            ->call('applyPreset', '7d')
            ->set('unitId', (string) $lay05->id)
            ->assertSee('LAY-05');
    }

    public function test_staf_unit_hanya_melihat_unitnya_dan_non_staf_ditolak_403(): void
    {
        $this->seed(PortalSeeder::class);

        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();
        $lay03 = ServiceUnit::query()->where('code', 'LAY-03')->firstOrFail();

        $stafLay01 = $this->userWithRole(Role::DOSEN);
        ServiceUnitMember::query()->create([
            'service_unit_id' => $lay01->id,
            'user_id' => $stafLay01->id,
            'is_coordinator' => true,
        ]);

        $response = $this->actingAs($stafLay01)->get(route('portal.manage.reports'));
        $response->assertOk();
        $response->assertSee('LAY-01');
        $response->assertDontSee('LAY-03');

        $this->actingAs($stafLay01)
            ->get(route('portal.manage.reports.csv', ['unit' => $lay03->id]))
            ->assertForbidden();

        $allowedCsv = $this->actingAs($stafLay01)
            ->get(route('portal.manage.reports.csv', ['unit' => $lay01->id]));
        $allowedCsv->assertOk();
        $this->assertStringContainsString('LAY-01', (string) $allowedCsv->getContent());
        $this->assertStringNotContainsString('LAY-03', (string) $allowedCsv->getContent());

        $mahasiswaBiasa = $this->userWithRole(Role::MAHASISWA);
        $this->actingAs($mahasiswaBiasa)->get(route('portal.manage.reports'))->assertForbidden();
        $this->actingAs($mahasiswaBiasa)->get(route('portal.manage.reports.csv'))->assertForbidden();

        $pimpinan = $this->userWithRole(Role::PIMPINAN);
        $this->actingAs($pimpinan)->get(route('portal.manage.reports'))
            ->assertOk()
            ->assertSee('LAY-01')
            ->assertSee('LAY-03');
        $this->actingAs($pimpinan)->get(route('portal.manage.reports.csv'))
            ->assertOk();
    }

    public function test_command_retensi_menghapus_tiket_dan_lampiran_lebih_dari_dua_tahun(): void
    {
        Storage::fake('local');
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $category = TicketCategory::query()->firstOrFail();
        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();

        $expiredPath = 'portal/tickets/expired-proof.pdf';
        $activePath = 'portal/tickets/active-proof.pdf';
        Storage::disk('local')->put($expiredPath, 'lampiran lama');
        Storage::disk('local')->put($activePath, 'lampiran baru');

        $expiredTicket = Ticket::query()->create([
            'ticket_number' => 'TK-2401-0001',
            'student_id' => $mahasiswa->id,
            'source_module' => 'portal',
            'category_id' => $category->id,
            'service_unit_id' => $lay01->id,
            'topic' => 'Tiket arsip lama > 2 tahun',
            'description' => 'Harus terhapus oleh retensi 2 tahun.',
            'status' => Ticket::STATUS_SELESAI,
            'sla_due_at' => now()->subYears(2)->subDays(10),
            'resolved_at' => now()->subYears(2)->subDays(5),
        ]);

        TicketAttachment::query()->create([
            'ticket_id' => $expiredTicket->id,
            'uploaded_by' => $mahasiswa->id,
            'disk' => 'local',
            'path' => $expiredPath,
            'original_name' => 'expired-proof.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 13,
        ]);

        $activeTicket = Ticket::query()->create([
            'ticket_number' => 'TK-2606-0002',
            'student_id' => $mahasiswa->id,
            'source_module' => 'portal',
            'category_id' => $category->id,
            'service_unit_id' => $lay01->id,
            'topic' => 'Tiket masih dalam masa retensi',
            'description' => 'Tidak boleh terhapus.',
            'status' => Ticket::STATUS_SELESAI,
            'sla_due_at' => now()->subMonths(6),
            'resolved_at' => now()->subMonths(5),
        ]);

        TicketAttachment::query()->create([
            'ticket_id' => $activeTicket->id,
            'uploaded_by' => $mahasiswa->id,
            'disk' => 'local',
            'path' => $activePath,
            'original_name' => 'active-proof.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 13,
        ]);

        $this->artisan('portal:prune-expired-tickets')
            ->assertSuccessful();

        $this->assertDatabaseMissing('portal.tickets', ['id' => $expiredTicket->id]);
        $this->assertDatabaseMissing('portal.ticket_attachments', ['path' => $expiredPath]);
        Storage::disk('local')->assertMissing($expiredPath);

        $this->assertDatabaseHas('portal.tickets', ['id' => $activeTicket->id]);
        $this->assertDatabaseHas('portal.ticket_attachments', ['path' => $activePath]);
        Storage::disk('local')->assertExists($activePath);

        $audit = AuditLog::query()->where('action', 'ticket_retention_pruned')->first();
        $this->assertNotNull($audit);
        $this->assertSame(1, $audit->new_values['deleted_tickets'] ?? null);
        $this->assertSame(1, $audit->new_values['deleted_attachments'] ?? null);
    }

    public function test_command_terbit_pengumuman_terjadwal_menerbitkan_dan_mengirim_notifikasi(): void
    {
        Mail::fake();
        $this->userWithRole(Role::ADMIN_PORTAL);
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $publisher = Publisher::query()->firstOrFail();

        $dueAnnouncement = Announcement::query()->create([
            'publisher_id' => $publisher->id,
            'title' => 'Pengumuman Jadwal Terbit Otomatis',
            'body' => 'Sudah waktunya terbit melalui command penjadwalan.',
            'category' => 'Akademik',
            'is_mandatory' => false,
            'status' => Announcement::STATUS_TERJADWAL,
            'published_at' => now()->subMinutes(2),
            'estimated_recipients' => 10,
        ]);
        AnnouncementAudience::query()->create([
            'announcement_id' => $dueAnnouncement->id,
            'prodi' => 'Semua',
            'angkatan' => 'Semua',
            'role' => 'Semua',
        ]);

        $futureAnnouncement = Announcement::query()->create([
            'publisher_id' => $publisher->id,
            'title' => 'Pengumuman Belum Waktunya Terbit',
            'body' => 'Masih terjadwal untuk jam berikutnya.',
            'category' => 'Umum',
            'is_mandatory' => false,
            'status' => Announcement::STATUS_TERJADWAL,
            'published_at' => now()->addHour(),
            'estimated_recipients' => 10,
        ]);
        AnnouncementAudience::query()->create([
            'announcement_id' => $futureAnnouncement->id,
            'prodi' => 'Semua',
            'angkatan' => 'Semua',
            'role' => 'Semua',
        ]);

        $this->artisan('portal:publish-scheduled-announcements')
            ->assertSuccessful();

        $dueAnnouncement->refresh();
        $futureAnnouncement->refresh();

        $this->assertSame(Announcement::STATUS_TERBIT, $dueAnnouncement->status);
        $this->assertSame(Announcement::STATUS_TERJADWAL, $futureAnnouncement->status);

        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $mahasiswa->id,
            'title' => 'Pengumuman: Pengumuman Jadwal Terbit Otomatis',
        ]);
        $this->assertSame(
            0,
            Notification::query()
                ->where('user_id', $mahasiswa->id)
                ->where('title', 'Pengumuman: Pengumuman Belum Waktunya Terbit')
                ->count(),
        );
    }

    public function test_laporan_menyertakan_distribusi_jenis_layanan_ringkasan_chatbot_terlingkup_unit_tanpa_pii_dan_triase_admin(): void
    {
        $this->seed(PortalSeeder::class);

        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $stafLay01 = $this->userWithRole(Role::DOSEN);

        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();
        $lay03 = ServiceUnit::query()->where('code', 'LAY-03')->firstOrFail();
        $category = TicketCategory::query()->firstOrFail();

        ServiceUnitMember::query()->create([
            'service_unit_id' => $lay01->id,
            'user_id' => $stafLay01->id,
            'is_coordinator' => true,
        ]);

        // Tiket berbagai jenis layanan + 1 tiket triase terbuka (service_unit_id = null)
        $tiketPertanyaan = Ticket::query()->create([
            'ticket_number' => 'TK-2611-7101',
            'student_id' => $mahasiswa->id,
            'source_module' => 'portal',
            'category_id' => $category->id,
            'service_unit_id' => $lay01->id,
            'service_type' => Ticket::SERVICE_TYPE_PERTANYAAN,
            'topic' => 'Pertanyaan KRS',
            'description' => 'Mohon info KRS.',
            'status' => Ticket::STATUS_DIAJUKAN,
            'sla_due_at' => now()->addDays(2),
        ]);
        Ticket::query()->create([
            'ticket_number' => 'TK-2611-7102',
            'student_id' => $mahasiswa->id,
            'source_module' => 'portal',
            'category_id' => $category->id,
            'service_unit_id' => $lay01->id,
            'service_type' => Ticket::SERVICE_TYPE_KELUHAN,
            'topic' => 'Keluhan antrean',
            'description' => 'Antrean lambat.',
            'status' => Ticket::STATUS_DIPROSES,
            'sla_due_at' => now()->addDays(2),
        ]);
        Ticket::query()->create([
            'ticket_number' => 'TK-2611-7103',
            'student_id' => $mahasiswa->id,
            'source_module' => 'portal',
            'category_id' => $category->id,
            'service_unit_id' => null,
            'service_type' => Ticket::SERVICE_TYPE_BANTUAN,
            'topic' => 'Tiket butuh triase admin',
            'description' => 'Belum ada unit.',
            'status' => Ticket::STATUS_DIAJUKAN,
            'sla_due_at' => now()->addDays(2),
        ]);

        $faqLay01 = Faq::query()->create([
            'category_id' => $category->id,
            'service_unit_id' => $lay01->id,
            'slug' => 'faq-lay01-laporan',
            'question' => 'Panduan resmi LAY-01 untuk laporan',
            'answer' => 'Isi jawaban LAY-01.',
            'is_active' => true,
            'view_count' => 12,
            'helpful_count' => 4,
        ]);
        $faqLay03 = Faq::query()->create([
            'category_id' => $category->id,
            'service_unit_id' => $lay03->id,
            'slug' => 'faq-lay03-laporan',
            'question' => 'Panduan resmi LAY-03 untuk laporan',
            'answer' => 'Isi jawaban LAY-03.',
            'is_active' => true,
            'view_count' => 25,
            'helpful_count' => 8,
        ]);

        $pertanyaanMentahRahasia = 'NIM saya 235150201110999 kenapa UKT belum lunas?';
        ChatbotLog::query()->create([
            'user_id' => $mahasiswa->id,
            'question' => $pertanyaanMentahRahasia,
            'matched_faq_id' => $faqLay01->id,
            'helpful' => false,
            'converted_to_ticket_id' => $tiketPertanyaan->id,
        ]);
        ChatbotLog::query()->create([
            'user_id' => $mahasiswa->id,
            'question' => 'Pertanyaan mentah khusus LAY-03',
            'matched_faq_id' => $faqLay03->id,
            'helpful' => true,
            'converted_to_ticket_id' => null,
        ]);

        $reports = app(ServiceReportService::class);

        // Admin Portal melihat open_triage_count dan seluruh service_type_counts
        $adminReport = $reports->buildReport($admin);
        $this->assertSame(1, $adminReport['open_triage_count']);
        $this->assertSame(1, $adminReport['summary']['service_type_counts'][Ticket::SERVICE_TYPE_PERTANYAAN] ?? null);
        $this->assertSame(1, $adminReport['summary']['service_type_counts'][Ticket::SERVICE_TYPE_KELUHAN] ?? null);
        $this->assertSame(2, $adminReport['chatbot_summary']['chatbot_total']);
        $this->assertSame(1, $adminReport['chatbot_summary']['converted_count']);

        // Staf unit LAY-01 hanya melihat chatbot_summary milik LAY-01, open_triage_count = null, tanpa teks pertanyaan mentah/PII
        $stafReport = $reports->buildReport($stafLay01);
        $this->assertNull($stafReport['open_triage_count']);
        $this->assertSame(1, $stafReport['chatbot_summary']['chatbot_total']);
        $this->assertSame(1, $stafReport['chatbot_summary']['converted_count']);
        $topFaqIds = array_column($stafReport['chatbot_summary']['top_faqs'], 'id');
        $this->assertContains($faqLay01->id, $topFaqIds);
        $this->assertNotContains($faqLay03->id, $topFaqIds);

        $halamanLaporan = $this->actingAs($admin)->get(route('portal.manage.reports'));
        $halamanLaporan->assertOk();
        $halamanLaporan->assertDontSee($pertanyaanMentahRahasia);
        $halamanLaporan->assertDontSee('235150201110999');
    }
}
