<?php

namespace Tests\Modules\Advisor;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Livewire\EscalationPage;
use App\Modules\Advisor\Livewire\SupervisionDetail;
use App\Modules\Advisor\Livewire\SupervisionSkillGap;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\Escalation;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportLazyLoading\SupportLazyLoading;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Eskalasi kasus (ADV-F-07, ADV-UC-07): ADV-AC-10.1 s.d. 10.4, persetujuan eksplisit, akses; dan
 * skill gap mahasiswa bimbingan untuk Dosen PA (ADV-AC-05.1, DEF-ADV-025).
 */
class EscalationTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'http://ai-service.test';

    private User $lecturer;

    private User $otherLecturer;

    private User $rani;

    private User $andi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lecturer = $this->userWithRole(Role::DOSEN);        // dosen pertama = Dosen PA di seeder
        $this->otherLecturer = $this->userWithRole(Role::DOSEN);
        $this->rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->andi = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '205150200111002']);
        $this->seed(AdvisorSeeder::class);
    }

    protected function tearDown(): void
    {
        SupportLazyLoading::$disableWhileTesting = false;
        parent::tearDown();
    }

    private function form(User $student, string $type): Testable
    {
        return Livewire::actingAs($student)->test(EscalationPage::class)
            ->call('open', $type)
            ->set('topic', 'Rencana pemulihan studi')
            ->set('summary', 'IP semester lalu rendah, saya butuh arahan menyusun rencana studi semester depan.');
    }

    // ---------- ADV-AC-10.1 ----------

    public function test_ac_10_1_eskalasi_dosen_pa_masuk_daftar_dengan_ringkasan_data_dan_notifikasi(): void
    {
        Event::fake([NotificationRequested::class, EscalationTicketRequested::class]);

        $this->form($this->rani, Escalation::TYPE_DOSEN_PA)
            ->assertSee('Data yang akan dikirim bersama kasus')
            ->assertSee('225150200111001')
            ->set('consent', true)
            ->call('submit')
            ->assertSet('formOpen', false)
            ->assertSee('terkirim ke Dosen PA');

        $case = Escalation::query()->sole();
        $this->assertSame(Escalation::TYPE_DOSEN_PA, $case->type);
        $this->assertSame(Escalation::STATUS_DIAJUKAN, $case->status);
        $this->assertSame($this->lecturer->id, $case->lecturer_id);
        $this->assertNotNull($case->consented_at);
        $this->assertSame('225150200111001', $case->data_snapshot['nim']);
        $this->assertSame(125, $case->data_snapshot['sks_lulus']);
        $this->assertSame(['SKS tertinggal dari rencana kurikulum'], $case->data_snapshot['early_warning']);

        Event::assertDispatched(NotificationRequested::class, fn (NotificationRequested $e) => $e->user_id === $this->lecturer->id
            && $e->title === 'Eskalasi baru dari mahasiswa bimbingan'
            && $e->url === route('advisor.supervision.show', $this->rani->id)
            && $e->idempotency_key === "advisor:eskalasi-dibuat:{$case->id}");
        Event::assertDispatched(NotificationRequested::class, fn (NotificationRequested $e) => $e->user_id === $this->rani->id);
        Event::assertNotDispatched(EscalationTicketRequested::class);
        $this->assertDatabaseHas('advisor.audit_logs', ['actor_id' => $this->rani->id, 'action' => 'eskalasi.dibuat', 'object_id' => $case->id]);

        // Kasus masuk daftar Dosen PA: penanda di daftar bimbingan dan kasus di profil mahasiswa.
        $this->actingAs($this->lecturer)->get('/advisor/bimbingan')->assertOk()->assertSee('Eskalasi menunggu jawaban: 1');
        $this->actingAs($this->lecturer)->get("/advisor/bimbingan/{$this->rani->id}")->assertOk()
            ->assertSee('Rencana pemulihan studi')
            ->assertSee($case->reference())
            ->assertSee('IP semester lalu rendah')
            ->assertSee('Kirim jawaban');
        $this->actingAs($this->otherLecturer)->get('/advisor/bimbingan')->assertOk()->assertDontSee('Eskalasi menunggu jawaban');
    }

    // ---------- ADV-AC-10.2 ----------

    public function test_ac_10_2_pengecualian_administratif_menjadi_tiket_portal_dengan_kategori_dan_deskripsi(): void
    {
        $this->form($this->rani, Escalation::TYPE_HELPDESK)
            ->set('category', 'Akademik / Registrasi Akademik (KRS)')
            ->set('consent', true)
            ->call('submit')
            ->assertSee('diteruskan sebagai tiket helpdesk');

        $case = Escalation::query()->sole();
        $this->assertSame(Escalation::STATUS_DITERUSKAN, $case->status);
        $this->assertSame('Akademik / Registrasi Akademik (KRS)', $case->category);

        // Listener Portal (antrean sync di tes) membuat tiket atas nama mahasiswa berisi ringkasan kasus.
        $ticket = \DB::table('portal.tickets')->where('student_id', $this->rani->id)->where('source_module', 'advisor')->first();
        $this->assertNotNull($ticket);
        $this->assertSame('Rencana pemulihan studi', $ticket->topic);
        $this->assertStringContainsString('IP semester lalu rendah', $ticket->description);
        $this->assertStringContainsString("ID kasus ADV: {$case->reference()}", $ticket->description);
        $this->assertStringContainsString('Persetujuan mahasiswa:', $ticket->description);
        $this->assertNotEmpty($ticket->ticket_number);

        // Riwayat di ADV menampilkan ID kasus dan tautan ke Tiket saya di Portal.
        $this->actingAs($this->rani)->get('/advisor/eskalasi')->assertOk()
            ->assertSee($case->reference())
            ->assertSee('Diteruskan ke helpdesk')
            ->assertSee('Lihat di Tiket saya');
    }

    public function test_ac_10_2_event_membawa_kategori_id_kasus_dan_bukti_persetujuan(): void
    {
        Event::fake([NotificationRequested::class, EscalationTicketRequested::class]);

        $this->form($this->rani, Escalation::TYPE_HELPDESK)
            ->set('category', 'Keuangan')->set('consent', true)->call('submit');

        $case = Escalation::query()->sole();
        Event::assertDispatched(EscalationTicketRequested::class, fn (EscalationTicketRequested $e) => $e->student_id === $this->rani->id
            && $e->category === 'Keuangan'
            && $e->case_id === $case->id
            && $e->consented_at?->getTimestamp() === $case->consented_at->getTimestamp());
    }

    // ---------- ADV-AC-10.3 ----------

    public function test_ac_10_3_tanpa_persetujuan_atau_formulir_ditutup_tidak_ada_data_terkirim(): void
    {
        Event::fake([NotificationRequested::class, EscalationTicketRequested::class]);

        // Tanpa centang persetujuan: ditolak dengan pesan, tidak ada kasus.
        $this->form($this->rani, Escalation::TYPE_DOSEN_PA)
            ->call('submit')
            ->assertSee('Centang persetujuan pengiriman data terlebih dahulu');

        // Formulir ditutup: isian dibuang.
        $this->form($this->rani, Escalation::TYPE_HELPDESK)
            ->set('category', 'Keuangan')
            ->set('consent', true)
            ->call('close')
            ->assertSet('formOpen', false)
            ->assertSet('topic', '')
            ->assertSet('consent', false);

        $this->assertSame(0, Escalation::query()->count());
        $this->assertSame(0, AuditLog::query()->where('action', 'like', 'eskalasi.%')->count());
        Event::assertNotDispatched(NotificationRequested::class);
        Event::assertNotDispatched(EscalationTicketRequested::class);
        $this->assertSame(0, \DB::table('portal.tickets')->count());

        // Tombol kirim nonaktif sebelum persetujuan.
        $this->actingAs($this->rani)->get('/advisor/eskalasi?tujuan=dosen_pa')->assertOk()
            ->assertSeeInOrder(['type="submit"', 'disabled', 'Kirim eskalasi'], false);
    }

    public function test_ac_10_3_validasi_isian(): void
    {
        $page = Livewire::actingAs($this->rani)->test(EscalationPage::class)->call('open', Escalation::TYPE_HELPDESK)
            ->set('topic', 'KRS')->set('summary', 'terlalu pendek')->set('consent', true);

        $page->call('submit')->assertSee('Judul kasus 5–120 karakter.');
        $page->set('topic', 'KRS di luar jadwal')->call('submit')->assertSee('Ringkasan kasus 20–2000 karakter');
        $page->set('summary', str_repeat('Saya terlambat mengisi KRS. ', 2))->call('submit')->assertSee('Pilih kategori helpdesk.');
        $page->set('category', 'Kategori karangan')->call('submit')->assertSee('Pilih kategori helpdesk.');
        $this->assertSame(0, Escalation::query()->count());
    }

    // ---------- ADV-AC-10.4 ----------

    public function test_ac_10_4_dosen_pa_menjawab_status_berubah_mahasiswa_dinotifikasi_riwayat_tersimpan(): void
    {
        $this->form($this->rani, Escalation::TYPE_DOSEN_PA)->set('consent', true)->call('submit');
        $case = Escalation::query()->sole();
        Event::fake([NotificationRequested::class]);

        $detail = Livewire::actingAs($this->lecturer)->test(SupervisionDetail::class, ['student' => $this->rani->id]);
        $detail->call('answer', $case->id)->assertSee('Jawaban wajib diisi');
        $detail->set("answers.{$case->id}", 'Temui saya Senin pukul 10.00; bawa draf rencana studi.')
            ->call('answer', $case->id)
            ->assertDispatched('toast');

        $case->refresh();
        $this->assertSame(Escalation::STATUS_DIJAWAB, $case->status);
        $this->assertSame($this->lecturer->id, $case->responded_by);
        $this->assertNotNull($case->responded_at);
        Event::assertDispatched(NotificationRequested::class, fn (NotificationRequested $e) => $e->user_id === $this->rani->id
            && $e->title === 'Eskalasi dijawab Dosen PA'
            && $e->url === route('advisor.escalation'));
        $this->assertSame(
            ['eskalasi.dibuat', 'eskalasi.dijawab'],
            AuditLog::query()->where('object_type', 'escalation')->where('object_id', $case->id)->orderBy('id')->pluck('action')->all(),
        );

        // Riwayat kasus di sisi mahasiswa.
        $this->actingAs($this->rani)->get('/advisor/eskalasi')->assertOk()
            ->assertSee('Dijawab')
            ->assertSee('Temui saya Senin pukul 10.00');
    }

    public function test_dosen_lain_tidak_bisa_menjawab_kasus(): void
    {
        $this->form($this->rani, Escalation::TYPE_DOSEN_PA)->set('consent', true)->call('submit');
        $case = Escalation::query()->sole();

        $this->actingAs($this->otherLecturer)->get("/advisor/bimbingan/{$this->rani->id}")->assertForbidden();
        // Kasus milik mahasiswa lain tidak bisa dijawab dari profil Andi.
        Livewire::actingAs($this->lecturer)->test(SupervisionDetail::class, ['student' => $this->andi->id])
            ->call('answer', $case->id)->assertNotFound();
        $this->assertSame(Escalation::STATUS_DIAJUKAN, $case->refresh()->status);
    }

    // ---------- Akses dan menu ----------

    public function test_hanya_mahasiswa_dan_riwayat_milik_sendiri(): void
    {
        $this->form($this->rani, Escalation::TYPE_DOSEN_PA)->set('consent', true)->call('submit');

        $this->actingAs($this->lecturer)->get('/advisor/eskalasi')->assertForbidden();
        $this->actingAs($this->userWithRole(Role::STAF_ULT))->get('/advisor/eskalasi')->assertForbidden();
        $this->actingAs($this->andi)->get('/advisor/eskalasi')->assertOk()
            ->assertSee('Belum ada kasus eskalasi')
            ->assertDontSee('Rencana pemulihan studi');
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee(route('advisor.escalation'))
            ->assertDontSee('Kirim eskalasi uji');
    }

    public function test_banner_early_warning_memuat_tautan_eskalasi_ke_dosen_pa(): void
    {
        // Rani punya early warning sks_tertinggal (data dummy) dan Dosen PA (ADV-AC-11.4).
        $html = $this->actingAs($this->rani)->get('/advisor')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('advisor.escalation', ['tujuan' => 'dosen_pa']).'"', $html);

        $this->actingAs($this->rani)->get('/advisor/eskalasi?tujuan=dosen_pa')->assertOk()
            ->assertSee('Formulir eskalasi')
            ->assertSee('Saya menyetujui pengiriman ringkasan kasus dan data di atas ke Dosen PA saya');
    }

    public function test_tanpa_dosen_pa_eskalasi_dosen_ditolak_helpdesk_tetap_bisa(): void
    {
        $student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '215150200111099']);

        $this->form($student, Escalation::TYPE_DOSEN_PA)->set('consent', true)->call('submit')
            ->assertSee('Dosen PA Anda belum ditetapkan');
        $this->form($student, Escalation::TYPE_HELPDESK)->set('category', 'Akademik')->set('consent', true)->call('submit')
            ->assertSee('diteruskan sebagai tiket helpdesk');
        $this->assertSame([Escalation::TYPE_HELPDESK], Escalation::query()->pluck('type')->all());
    }

    public function test_eskalasi_tetap_berjalan_saat_ai_mati(): void // ADV-NF-07
    {
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        Http::fake([self::URL.'/*' => fn () => throw new ConnectionException('cURL error 7')]);

        $this->form($this->rani, Escalation::TYPE_DOSEN_PA)->set('consent', true)->call('submit');

        $this->assertSame(1, Escalation::query()->count());
        Http::assertNothingSent();
    }

    // ---------- ADV-AC-05.1 / DEF-ADV-025 ----------

    public function test_ac_05_1_dosen_pa_melihat_skill_gap_mahasiswa_bimbingan_mode_ai(): void
    {
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        $spec = app(FeatureSpec::class);
        Http::fake([self::URL.'/predict/jalur' => Http::response([
            'model_version' => 'career-b-v2', 'spec_sha256' => $spec->hash('jalur'),
            'kelas' => 'data_ai', 'label' => 'Data/AI',
            'probabilitas' => ['software_engineering' => 0.19, 'data_ai' => 0.55, 'jaringan_keamanan' => 0.0, 'sistem_informasi' => 0.20, 'uiux' => 0.06],
            'faktor' => [['fitur' => 'nilai_rumpun_data_ai', 'label' => 'Nilai rumpun Data & AI', 'nilai' => 3.9375, 'kontribusi' => 1.8, 'z' => 2.1, 'rata_rata_latih' => 2.93]],
            'peringatan' => [],
            'jalur_kedua' => ['kelas' => 'sistem_informasi', 'label' => 'Sistem Informasi', 'probabilitas' => 0.20,
                'selisih_probabilitas' => 0.35, 'faktor_pembeda' => []],
        ])]);

        Livewire::withoutLazyLoading()->actingAs($this->lecturer)->test(SupervisionSkillGap::class, ['studentId' => $this->rani->id])
            ->assertSee('Nilai rumpun mahasiswa dibanding target jalur')
            ->assertSee('Data/AI')
            ->assertSee('Gap terbesar')
            ->assertSee('Jaringan');

        // Profil bimbingan memuat komponen skill gap (lazy, dengan indikator proses).
        SupportLazyLoading::$disableWhileTesting = false;
        $this->actingAs($this->lecturer)->get("/advisor/bimbingan/{$this->rani->id}")->assertOk()
            ->assertSee('Memuat skill gap');
    }

    public function test_ac_05_1_skill_gap_disembunyikan_di_mode_cadangan_dan_hanya_untuk_bimbingan(): void
    {
        Livewire::withoutLazyLoading()->actingAs($this->lecturer)->test(SupervisionSkillGap::class, ['studentId' => $this->rani->id])
            ->assertSee('Analisis skill gap tersedia saat model AI aktif')
            ->assertDontSee('Gap terbesar');

        Livewire::withoutLazyLoading()->actingAs($this->otherLecturer)->test(SupervisionSkillGap::class, ['studentId' => $this->rani->id])
            ->assertForbidden();
    }
}
