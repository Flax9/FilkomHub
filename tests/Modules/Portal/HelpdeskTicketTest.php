<?php

namespace Tests\Modules\Portal;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
use App\Modules\Portal\Livewire\RoutingAndFaqAdmin;
use App\Modules\Portal\Livewire\TicketCreate;
use App\Modules\Portal\Livewire\TicketDetail;
use App\Modules\Portal\Livewire\TicketQueue;
use App\Modules\Portal\Livewire\TicketTriage;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\ServiceUnitMember;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Services\TicketService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HelpdeskTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajukan_tiket_routing_otomatis_dan_lampiran_privat(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $uktCat = TicketCategory::query()->where('slug', 'ukt')->firstOrFail();

        $file = UploadedFile::fake()->create('bukti-ukt.pdf', 300, 'application/pdf');

        Livewire::actingAs($mahasiswa)
            ->test(TicketCreate::class)
            ->set('categoryId', (string) $uktCat->id)
            ->set('serviceType', Ticket::SERVICE_TYPE_BANTUAN)
            ->set('topic', 'Tagihan UKT belum berubah')
            ->set('description', 'Sudah melakukan pembayaran tetapi status masih belum lunas.')
            ->set('attachments', [$file])
            ->call('submit')
            ->assertHasNoErrors();

        $ticket = Ticket::query()->where('topic', 'Tagihan UKT belum berubah')->firstOrFail();
        $keuangan = ServiceUnit::query()->where('code', 'LAY-03')->firstOrFail();

        $this->assertSame($keuangan->id, $ticket->service_unit_id);
        $this->assertSame(Ticket::STATUS_DIAJUKAN, $ticket->status);
        $this->assertSame(Ticket::SERVICE_TYPE_BANTUAN, $ticket->service_type);
        $this->assertNotNull($ticket->requester_prodi);
        $this->assertStringStartsWith('TK-', (string) $ticket->ticket_number);
        $this->assertCount(1, $ticket->attachments);
        Storage::disk('local')->assertExists($ticket->attachments->first()->path);

        // Konfirmasi notifikasi terkirim ke pengaju
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $mahasiswa->id,
            'title' => "Tiket {$ticket->ticket_number} diterima",
        ]);

        // Mahasiswa lain ditolak (403) saat mencoba melihat tiket atau lampirannya
        $otherStudent = $this->userWithRole(Role::MAHASISWA);
        $this->actingAs($otherStudent)->get(route('portal.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($otherStudent)->get(route('portal.tickets.attachment', $ticket->attachments->first()))->assertForbidden();
    }

    public function test_kategori_peminjaman_ruang_mengarahkan_ke_facility_tanpa_tiket_ganda(): void
    {
        $this->seed(PortalSeeder::class);
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $ruangCat = TicketCategory::query()->where('slug', 'ruang')->firstOrFail();

        $beforeCount = Ticket::query()->count();

        Livewire::actingAs($mahasiswa)
            ->test(TicketCreate::class)
            ->set('categoryId', (string) $ruangCat->id)
            ->set('topic', 'Pinjam F2.3')
            ->set('description', 'Untuk rapat.')
            ->assertSee('/facility')
            ->call('submit')
            ->assertHasErrors(['categoryId']);

        $this->assertSame($beforeCount, Ticket::query()->count());
    }

    public function test_routing_departemen_sesuai_prodi_pengaju(): void
    {
        Mail::fake();
        $this->seed(PortalSeeder::class);

        $siStudent = User::factory()->create([
            'nim_nip' => '245150400111005',
            'role' => Role::MAHASISWA,
        ]);
        $deptCat = TicketCategory::query()->where('slug', 'departemen')->firstOrFail();
        $depSi = ServiceUnit::query()->where('code', 'DEP-SI')->firstOrFail();

        $ticket = app(TicketService::class)->createTicket($siStudent, [
            'category_id' => $deptCat->id,
            'topic' => 'Pengantar magang prodi SI',
            'description' => 'Butuh tanda tangan kaprodi.',
        ]);

        $this->assertSame($depSi->id, $ticket->service_unit_id);
    }

    public function test_petugas_proses_pindah_unit_selesai_rating_dan_buka_kembali(): void
    {
        Mail::fake();
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $petugasAkad = $this->userWithRole(Role::DOSEN);
        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();
        $lay05 = ServiceUnit::query()->where('code', 'LAY-05')->firstOrFail();

        ServiceUnitMember::query()->create([
            'service_unit_id' => $lay01->id,
            'user_id' => $petugasAkad->id,
            'is_coordinator' => true,
        ]);

        $krsCat = TicketCategory::query()->where('slug', 'krs')->firstOrFail();
        $ticket = app(TicketService::class)->createTicket($mahasiswa, [
            'category_id' => $krsCat->id,
            'topic' => 'Akses wifi saat KRS',
            'description' => 'Wifi kampus putus saat KRS.',
        ]);

        // Petugas unit mulai proses lalu pindahkan ke PSIK (LAY-05) dengan alasan
        Livewire::actingAs($petugasAkad)
            ->test(TicketDetail::class, ['ticket' => $ticket])
            ->call('startProcessing')
            ->call('openMoveModal')
            ->set('moveUnitId', (string) $lay05->id)
            ->set('moveReason', 'Kendala jaringan ditangani PSIK.')
            ->call('confirmMoveUnit');

        $ticket->refresh();
        $this->assertSame($lay05->id, $ticket->service_unit_id);
        $this->assertSame(Ticket::STATUS_DIPROSES, $ticket->status);

        // Petugas PSIK (admin_portal) menyelesaikan tiket
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        Livewire::actingAs($admin)
            ->test(TicketDetail::class, ['ticket' => $ticket])
            ->call('markDone');

        $this->assertSame(Ticket::STATUS_SELESAI, $ticket->fresh()->status);

        // Mahasiswa memberi rating 5 dan dapat membuka kembali dalam 7 hari
        Livewire::actingAs($mahasiswa)
            ->test(TicketDetail::class, ['ticket' => $ticket->fresh()])
            ->set('ratingScore', 5)
            ->set('ratingComment', 'Penanganan cepat dan ramah.')
            ->call('submitRating')
            ->call('openReopenModal')
            ->set('reopenReason', 'Masih putus di gedung G.')
            ->call('confirmReopen');

        $this->assertSame(Ticket::STATUS_DIPROSES, $ticket->fresh()->status);
        $this->assertDatabaseHas('portal.ratings', [
            'ticket_id' => $ticket->id,
            'score' => 5,
        ]);
    }

    public function test_deteksi_lewat_sla_triase_dan_ubah_aturan_routing_admin(): void
    {
        Mail::fake();
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $coord = $this->userWithRole(Role::DOSEN);

        $lay05 = ServiceUnit::query()->where('code', 'LAY-05')->firstOrFail();
        $lay04 = ServiceUnit::query()->where('code', 'LAY-04')->firstOrFail();
        $lay06 = ServiceUnit::query()->where('code', 'LAY-06')->firstOrFail();

        ServiceUnitMember::query()->create([
            'service_unit_id' => $lay05->id,
            'user_id' => $coord->id,
            'is_coordinator' => true,
        ]);

        // Tiket melewati SLA -> ditandai dan koordinator diberi notifikasi Penting
        $ssoCat = TicketCategory::query()->where('slug', 'sso')->firstOrFail();
        $overdueTicket = app(TicketService::class)->createTicket($mahasiswa, [
            'category_id' => $ssoCat->id,
            'topic' => 'Reset akun SSO mendesak',
            'description' => 'Tidak bisa masuk.',
        ]);
        $overdueTicket->update(['sla_due_at' => now()->subHours(2)]);

        $this->artisan('portal:check-ticket-sla')->assertSuccessful();

        $this->assertNotNull($overdueTicket->fresh()->sla_breached_at);
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $coord->id,
            'level' => 'Penting',
            'title' => "Tiket lewat SLA: {$overdueTicket->ticket_number}",
        ]);

        // Antrean petugas menampilkan tiket lewat SLA
        Livewire::actingAs($coord)
            ->test(TicketQueue::class)
            ->assertSee($overdueTicket->topic)
            ->assertSee('Lewat SLA');

        // Admin memindahkan aturan routing kategori Peminjaman alat lab ke LAY-04 (POR-AC-14.1)
        $alatLabCat = TicketCategory::query()->where('slug', 'alatlab')->firstOrFail();
        Livewire::actingAs($admin)
            ->test(RoutingAndFaqAdmin::class)
            ->set("rules.{$alatLabCat->id}.service_unit_id", (string) $lay04->id)
            ->set("rules.{$alatLabCat->id}.sla_business_days", 4)
            ->call('saveRouting');

        $newTicket = app(TicketService::class)->createTicket($mahasiswa, [
            'category_id' => $alatLabCat->id,
            'topic' => 'Pinjam osiloskop',
            'description' => 'Untuk praktikum.',
        ]);
        $this->assertSame($lay04->id, $newTicket->service_unit_id);

        // Triase tiket Lainnya oleh Admin Portal
        $lainnyaCat = TicketCategory::query()->where('slug', 'lainnya')->firstOrFail();
        $triageTicket = app(TicketService::class)->createTicket($mahasiswa, [
            'category_id' => $lainnyaCat->id,
            'topic' => 'Permintaan data alumni',
            'description' => 'Untuk survei.',
        ]);
        $this->assertNull($triageTicket->service_unit_id);

        Livewire::actingAs($admin)
            ->test(TicketTriage::class)
            ->set("selectedUnit.{$triageTicket->id}", (string) $lay06->id)
            ->call('assign', $triageTicket->id);

        $this->assertSame($lay06->id, $triageTicket->fresh()->service_unit_id);

        // Mahasiswa dilarang akses triase & routing admin (403)
        $this->actingAs($mahasiswa)->get('/portal/kelola/triase')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/portal/kelola/routing')->assertForbidden();
    }

    public function test_adaptasi_penuh_halofilkom_topik_unit_jenis_layanan_dan_pascasarjana(): void
    {
        Mail::fake();
        $this->seed(PortalSeeder::class);

        $expectedCategories = [
            'Akademik',
            'Akademik / KKN dan MMD FILKOM',
            'Akademik / Legalisir / Surat Aktif Kuliah',
            'Akademik / Praktik Kerja Lapangan (PKL)',
            'Akademik / Proses Belajar Mengajar',
            'Akademik / Registrasi Akademik (KRS)',
            'Akademik / Semester Antara',
            'Akademik / Skripsi/Tesis',
            'Akademik / Transkrip / SKL',
            'Akademik / Ujian (UTS/UAS)',
            'Akademik / Yudisium',
            'Jurnal FILKOM',
            'Kemahasiswaan',
            'Kemahasiswaan / Beasiswa',
            'Kemahasiswaan / Satuan Kegiatan Mahasiswa (SKM)',
            'Kemahasiswaan / Wisuda',
            'Keuangan',
            'Pelayanan Cek Plagiasi',
            'Pelayanan Laboratorium',
            'Pelayanan PSIK',
            'Pelayanan PSIK / FILKOM Apps/BRONE',
            'Pelayanan PSIK / Internet/Server/Jaringan',
            'Pelayanan Ruang Baca',
            'Pelayanan UPKAP',
            'Pelayanan UPKAP / Kampus Mengajar',
            'Pelayanan UPKAP / Magang Industri',
            'Pelayanan UPKAP / Program Bangkit',
            'Sarana Prasarana non IT',
            'Sosialisasi Orang Tua Maba',
        ];

        foreach ($expectedCategories as $name) {
            $this->assertDatabaseHas('portal.ticket_categories', ['name' => $name, 'is_active' => true]);
        }

        foreach (['LAY-08', 'LAY-09', 'LAY-10', 'LAY-11'] as $code) {
            $this->assertDatabaseHas('portal.service_units', ['code' => $code, 'is_active' => true]);
        }

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $upkapCat = TicketCategory::query()->where('slug', 'upkap-magang-industri')->firstOrFail();

        // Jenis layanan wajib dipilih pada form pengajuan tiket
        Livewire::actingAs($mahasiswa)
            ->test(TicketCreate::class)
            ->set('categoryId', (string) $upkapCat->id)
            ->set('topic', 'Konversi SKS Magang Industri')
            ->set('description', 'Mohon informasi berkas konversi SKS.')
            ->call('submit')
            ->assertHasErrors(['serviceType']);

        // Auto-routing seluruh topik baru HaloFILKOM
        $topicExpectations = [
            'upkap-magang-industri' => 'LAY-08',
            'cek-plagiasi' => 'LAY-09',
            'ruang-baca' => 'LAY-10',
            'jurnal-filkom' => 'LAY-11',
            'psik-apps-brone' => 'LAY-05',
            'akademik-yudisium' => 'LAY-01',
            'kemahasiswaan-skm' => 'LAY-02',
        ];

        $ticketService = app(TicketService::class);
        foreach ($topicExpectations as $slug => $unitCode) {
            $cat = TicketCategory::query()->where('slug', $slug)->firstOrFail();
            $expectedUnit = ServiceUnit::query()->where('code', $unitCode)->firstOrFail();

            $created = $ticketService->createTicket($mahasiswa, [
                'category_id' => $cat->id,
                'service_type' => Ticket::SERVICE_TYPE_PERTANYAAN,
                'requester_prodi' => 'Teknik Informatika',
                'topic' => "Uji routing {$slug}",
                'description' => 'Pengujian adaptasi topik HaloFILKOM.',
            ]);

            $this->assertSame($expectedUnit->id, $created->service_unit_id, "Slug {$slug} harus diarahkan ke {$unitCode}");
            $this->assertSame(Ticket::SERVICE_TYPE_PERTANYAAN, $created->service_type);
        }

        // Mahasiswa pascasarjana otomatis masuk departemen terkait, sedangkan prodi Lainnya masuk triase
        $deptCat = TicketCategory::query()->where('slug', 'departemen')->firstOrFail();
        $depTi = ServiceUnit::query()->where('code', 'DEP-TI')->firstOrFail();
        $depSi = ServiceUnit::query()->where('code', 'DEP-SI')->firstOrFail();

        $mikStudent = User::factory()->create(['nim_nip' => '256150200111010', 'role' => Role::MAHASISWA]);
        $msiStudent = User::factory()->create(['nim_nip' => '256150400111011', 'role' => Role::MAHASISWA]);

        $mikTicket = $ticketService->createTicket($mikStudent, [
            'category_id' => $deptCat->id,
            'service_type' => Ticket::SERVICE_TYPE_BANTUAN,
            'topic' => 'Pengajuan pembimbing tesis MIK',
            'description' => 'Butuh surat penetapan pembimbing.',
        ]);
        $this->assertSame($depTi->id, $mikTicket->service_unit_id);
        $this->assertSame('Magister Ilmu Komputer', $mikTicket->requester_prodi);

        $msiTicket = $ticketService->createTicket($msiStudent, [
            'category_id' => $deptCat->id,
            'service_type' => Ticket::SERVICE_TYPE_BANTUAN,
            'topic' => 'Seminar proposal MSI',
            'description' => 'Mohon jadwal seminar proposal.',
        ]);
        $this->assertSame($depSi->id, $msiTicket->service_unit_id);
        $this->assertSame('Magister Sistem Informasi', $msiTicket->requester_prodi);

        $otherProdiTicket = $ticketService->createTicket($mahasiswa, [
            'category_id' => $deptCat->id,
            'service_type' => Ticket::SERVICE_TYPE_KELUHAN,
            'requester_prodi' => 'Lainnya',
            'topic' => 'Layanan lintas fakultas',
            'description' => 'Memilih prodi Lainnya untuk masuk triase.',
        ]);
        $this->assertNull($otherProdiTicket->service_unit_id);
        $this->assertSame('Lainnya', $otherProdiTicket->requester_prodi);
    }

    public function test_tautan_helpdesk_ke_formulir_facility_memakai_kontrak_dengan_ruang_dan_tanpa_tiket_ganda(): void
    {
        $this->seed(DatabaseSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $ruangCat = TicketCategory::query()->where('slug', 'ruang')->firstOrFail();
        $kerusakanCat = TicketCategory::query()->where('slug', 'kerusakan')->firstOrFail();
        $beforeCount = Ticket::query()->count();

        Livewire::actingAs($mahasiswa)
            ->test(TicketCreate::class)
            ->set('categoryId', (string) $ruangCat->id)
            ->assertSee('/facility/ruang?asal=helpdesk')
            ->set('facilityRoomCode', 'F2.3')
            ->assertSee('/facility/booking/baru?ruang=F2.3&asal=helpdesk')
            ->set('topic', 'Pinjam F2.3')
            ->set('description', 'Untuk diskusi kelompok.')
            ->call('submit')
            ->assertHasErrors(['categoryId']);

        $this->assertSame($beforeCount, Ticket::query()->count());

        Livewire::actingAs($mahasiswa)
            ->test(TicketCreate::class)
            ->set('categoryId', (string) $kerusakanCat->id)
            ->assertSee('/facility/kerusakan?asal=helpdesk')
            ->set('facilityRoomCode', 'F2.3')
            ->assertSee('/facility/kerusakan?ruang=F2.3&asal=helpdesk')
            ->set('topic', 'AC F2.3 mati')
            ->set('description', 'Ruang panas sejak pagi.')
            ->call('submit')
            ->assertHasErrors(['categoryId']);

        $this->assertSame($beforeCount, Ticket::query()->count());
    }

    public function test_filter_daftar_tiket_antrean_dan_sisipkan_jawaban_faq_oleh_petugas(): void
    {
        Mail::fake();
        $this->seed(PortalSeeder::class);

        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $petugas = $this->userWithRole(Role::DOSEN);
        $lay01 = ServiceUnit::query()->where('code', 'LAY-01')->firstOrFail();

        ServiceUnitMember::query()->create([
            'service_unit_id' => $lay01->id,
            'user_id' => $petugas->id,
            'is_coordinator' => true,
        ]);

        $krsCat = TicketCategory::query()->where('slug', 'krs')->firstOrFail();
        $tiket = app(TicketService::class)->createTicket($mahasiswa, [
            'category_id' => $krsCat->id,
            'service_type' => Ticket::SERVICE_TYPE_PERTANYAAN,
            'topic' => 'Jadwal revisi KRS semester genap',
            'description' => 'Kapan revisi KRS dibuka?',
        ]);

        $faq = Faq::query()->where('is_active', true)->firstOrFail();

        // Petugas dapat menyisipkan jawaban FAQ ke kotak komentar pada TicketDetail
        Livewire::actingAs($petugas)
            ->test(TicketDetail::class, ['ticket' => $tiket])
            ->set('selectedFaqId', (string) $faq->id)
            ->call('insertFaqAnswer')
            ->assertSet('commentBody', $faq->answer);

        // Pencarian & filter jenis layanan pada TicketQueue berfungsi
        Livewire::actingAs($petugas)
            ->test(TicketQueue::class)
            ->set('serviceTypeFilter', Ticket::SERVICE_TYPE_PERTANYAAN)
            ->assertSee('Jadwal revisi KRS semester genap');
    }
}
