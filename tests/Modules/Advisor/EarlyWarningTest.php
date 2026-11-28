<?php

namespace Tests\Modules\Advisor;

use App\Core\Contracts\AcademicRecords;
use App\Core\Contracts\Data\AcademicProfile as AcademicProfileData;
use App\Core\Contracts\Data\CourseRecord;
use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Adapters\AkademikRecordsDummyAdapter;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\EarlyWarning;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Models\RegulationParam;
use App\Modules\Advisor\Services\AcademicSyncService;
use App\Modules\Advisor\Services\Domain\EarlyWarningRules as R;
use App\Modules\Advisor\Services\EarlyWarningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Early warning akademik (ADV-F-12): ADV-AC-11.1 s.d. 11.4, ambang dari parameter regulasi,
 * pemeriksaan setelah sinkron, audit, dan penanda di daftar Dosen PA.
 *
 * Data akademik dikendalikan lewat FakeAcademicRecords; data Rani memakai adapter dummy asli.
 */
class EarlyWarningTest extends TestCase
{
    use RefreshDatabase;

    private const NIM_RISIKO = '215150200111077';

    private User $lecturer;

    private FakeAcademicRecords $source;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lecturer = $this->userWithRole(Role::DOSEN); // dosen pertama = Dosen PA di seeder
        $this->seed(AdvisorSeeder::class);                  // kurikulum, regulasi (belum ada mahasiswa)

        $this->source = new FakeAcademicRecords;
        $this->app->instance(AcademicRecords::class, $this->source);
    }

    /** Mahasiswa uji dengan Dosen PA $this->lecturer. */
    private function student(string $nim = self::NIM_RISIKO): User
    {
        $student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => $nim]);
        AdvisorAssignment::query()->create(['student_id' => $student->id, 'lecturer_id' => $this->lecturer->id]);

        return $student;
    }

    private function sync(User $student): string
    {
        return app(AcademicSyncService::class)->syncStudent($student);
    }

    /** IP semester 4 = 1,00 (< 2,00); 72 SKS lulus = target 18 x 4; sisa 9 semester. */
    private function lowIpData(int $semester = 5, string $lastGrade = 'D'): void
    {
        $rows = [];
        for ($s = 1; $s < $semester - 1; $s++) {
            $rows[] = [18, $s, 'B'];
        }
        $rows[] = [18, $semester - 1, $lastGrade];
        $this->source->set(self::NIM_RISIKO, $semester, $rows);
    }

    private function active(User $student): array
    {
        return EarlyWarning::query()->active()->where('student_id', $student->id)->orderBy('type')->pluck('type')->all();
    }

    // ---------- ADV-AC-11.1 ----------

    public function test_ac_11_1_ip_rendah_setelah_sinkron_tampil_dan_notifikasi_penting_ke_mahasiswa_dan_dosen_pa(): void
    {
        Event::fake([NotificationRequested::class]);
        $student = $this->student();
        $this->lowIpData();

        $this->assertSame(AcademicSyncService::RESULT_SYNCED, $this->sync($student));

        $this->assertSame([R::IP_RENDAH], $this->active($student));
        $warning = EarlyWarning::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame(5, $warning->semester);
        $this->assertEquals(['semester' => 4, 'ip' => 1.0, 'ambang' => 2.0], array_intersect_key($warning->details, array_flip(['semester', 'ip', 'ambang'])));

        Event::assertDispatchedTimes(NotificationRequested::class, 2);
        foreach ([$student->id, $this->lecturer->id] as $recipient) {
            Event::assertDispatched(NotificationRequested::class, fn (NotificationRequested $e) => $e->user_id === $recipient
                && $e->level === NotificationRequested::LEVEL_PENTING
                && $e->title === 'Early warning akademik: IP semester rendah');
        }

        $this->actingAs($student)->get('/advisor')->assertOk()
            ->assertSee('Early warning akademik')
            ->assertSee('IP semester rendah')
            ->assertSee('IP semester ke-4: 1,00 (ambang &lt; 2,00).', false);
    }

    public function test_ac_11_1_data_rani_memicu_sks_tertinggal_saja(): void
    {
        $this->app->instance(AcademicRecords::class, new AkademikRecordsDummyAdapter);
        $rani = $this->student('225150200111001');

        $this->sync($rani);

        $this->assertSame([R::SKS_TERTINGGAL], $this->active($rani));
        $details = EarlyWarning::query()->where('student_id', $rani->id)->value('details');
        $this->assertSame(125, $details['sks_lulus']);
        $this->assertSame(144, $details['target']);
        $this->assertSame(19, $details['tertinggal']);
    }

    /** masa_studi memakai klarifikasi requirement pemilik ADV: hanya bila SKS belum lengkap. */
    public function test_ac_11_1_masa_studi_memicu_hanya_bila_sks_belum_lengkap(): void
    {
        $student = $this->student();
        $rows = array_map(fn ($s) => [20, $s, 'B'], range(1, 7)); // 140 SKS, IP 3,00
        $this->source->set(self::NIM_RISIKO, 13, $rows);
        $this->sync($student);
        $this->assertSame([R::MASA_STUDI], $this->active($student));

        $rows[] = [4, 8, 'B']; // 144 SKS: syarat lulus lengkap
        $this->source->set(self::NIM_RISIKO, 13, $rows);
        $this->sync($student);
        $this->assertSame([], $this->active($student));
    }

    public function test_ac_11_1_mahasiswa_tanpa_kondisi_tidak_mendapat_peringatan(): void
    {
        Event::fake([NotificationRequested::class]);
        $student = $this->student();
        $this->lowIpData(5, 'A');

        $this->sync($student);

        $this->assertSame(0, EarlyWarning::query()->count());
        Event::assertNotDispatched(NotificationRequested::class);
        $this->actingAs($student)->get('/advisor')->assertOk()->assertDontSee('Early warning akademik');
    }

    public function test_ac_11_1_perintah_sinkron_menjalankan_pemeriksaan_dan_satu_audit_ringkasan(): void
    {
        $student = $this->student();
        $this->lowIpData();

        $this->artisan('advisor:sync-akademik')->assertSuccessful();
        $this->artisan('advisor:sync-akademik')->assertSuccessful();

        $this->assertSame([R::IP_RENDAH], $this->active($student));

        // Audit: dibuat sekali; ringkasan sekali per sinkron; tidak ada audit per mahasiswa.
        $this->assertSame(1, AuditLog::query()->where('action', 'early_warning.dibuat')->count());
        $this->assertSame(0, AuditLog::query()->where('action', 'early_warning.diperiksa')->count());
        $summaries = AuditLog::query()->where('action', 'early_warning.ringkasan')->orderBy('id')->get();
        $this->assertCount(3, $summaries); // 1 dari seeder di setUp + 2 perintah

        $last = $summaries->last()->new_values;
        // assertEquals: jsonb menyusun ulang urutan kunci objek.
        $this->assertEquals(['diperiksa' => 1, 'dibuat' => 0, 'selesai' => 0], array_intersect_key($last, array_flip(['diperiksa', 'dibuat', 'selesai'])));
        $this->assertSame(1, $summaries[1]->new_values['dibuat']);
        $this->assertSame(1, $last['sinkron'][AcademicSyncService::RESULT_SYNCED]);
        $this->assertSame(RegulationParam::query()->where('key', RegulationParam::KEY_EARLY_WARNING)->value('id'), $last['versi_ambang']);
        $this->assertEquals(['ip_semester_min' => 2.0, 'sks_tertinggal' => 12, 'sisa_semester' => 2], $last['ambang']);
    }

    public function test_ac_11_1_sistem_akademik_tidak_tersedia_tidak_membuat_atau_menyelesaikan_peringatan(): void
    {
        $this->app->instance(AcademicRecords::class, new AkademikRecordsDummyAdapter);
        $rani = $this->student('225150200111001');
        $this->sync($rani);
        $this->assertSame([R::SKS_TERTINGGAL], $this->active($rani));

        config(['advisor.akademik_available' => false]);
        $this->artisan('advisor:sync-akademik')->assertSuccessful();

        $this->assertSame([R::SKS_TERTINGGAL], $this->active($rani));
        $this->assertSame(0, AuditLog::query()->where('action', 'early_warning.selesai')->count());
        $last = AuditLog::query()->where('action', 'early_warning.ringkasan')->latest('id')->first()->new_values;
        $this->assertSame(0, $last['diperiksa']);
        $this->assertSame(1, $last['sinkron'][AcademicSyncService::RESULT_UNAVAILABLE]);
    }

    // ---------- ADV-AC-11.2 ----------

    public function test_ac_11_2_sinkron_berulang_tidak_menggandakan_peringatan_dan_notifikasi(): void
    {
        Event::fake([NotificationRequested::class]);
        $student = $this->student();
        $this->lowIpData();

        $this->sync($student);
        $this->sync($student);
        $this->sync($student);

        $this->assertSame(1, EarlyWarning::query()->count());
        Event::assertDispatchedTimes(NotificationRequested::class, 2);

        $warning = EarlyWarning::query()->firstOrFail();
        $keys = [];
        Event::assertDispatched(NotificationRequested::class, function (NotificationRequested $e) use (&$keys) {
            $keys[$e->user_id] = $e->idempotency_key;

            return true;
        });
        $this->assertSame([
            $student->id => "advisor:early-warning:{$student->id}:ip_rendah:smt5:{$student->id}",
            $this->lecturer->id => "advisor:early-warning:{$student->id}:ip_rendah:smt5:{$this->lecturer->id}",
        ], $keys);
        $this->assertSame($keys[$student->id], EarlyWarningService::idempotencyKey($warning, $student->id));
    }

    public function test_ac_11_2_kondisi_sama_di_semester_berikutnya_membuat_peringatan_baru(): void
    {
        Event::fake([NotificationRequested::class]);
        $student = $this->student();
        $this->lowIpData(5);
        $this->sync($student);

        $this->lowIpData(6); // semester 5 juga D -> IP semester 5 rendah
        $this->sync($student);

        $rows = EarlyWarning::query()->orderBy('semester')->get();
        $this->assertSame([[5, EarlyWarning::STATUS_SELESAI], [6, EarlyWarning::STATUS_AKTIF]], $rows->map(fn ($w) => [$w->semester, $w->status])->all());
        $this->assertSame('semester_baru', $rows[0]->details['alasan_selesai']);
        Event::assertDispatchedTimes(NotificationRequested::class, 4);
        Event::assertDispatched(NotificationRequested::class, fn ($e) => str_ends_with($e->idempotency_key, ":ip_rendah:smt6:{$student->id}"));
    }

    public function test_ac_11_2_aktif_kembali_di_semester_yang_sama_tanpa_notifikasi_ulang(): void
    {
        Event::fake([NotificationRequested::class]);
        $student = $this->student();
        $this->lowIpData(5, 'D');
        $this->sync($student);
        $this->lowIpData(5, 'A'); // koreksi nilai -> kondisi hilang
        $this->sync($student);
        $this->lowIpData(5, 'D'); // kembali lagi di semester yang sama
        $this->sync($student);

        $this->assertSame(1, EarlyWarning::query()->count());
        $this->assertSame([R::IP_RENDAH], $this->active($student));
        Event::assertDispatchedTimes(NotificationRequested::class, 2);
        $this->assertTrue(AuditLog::query()->where('action', 'early_warning.dibuat')->latest('id')->first()->new_values['aktif_kembali']);
    }

    // ---------- ADV-AC-11.3 ----------

    public function test_ac_11_3_kondisi_hilang_pada_sinkron_berikutnya_peringatan_selesai(): void
    {
        $student = $this->student();
        $this->lowIpData(5, 'D');
        $this->sync($student);
        $this->actingAs($this->lecturer)->get('/advisor/bimbingan')->assertSee('Early warning');

        $this->lowIpData(5, 'B');
        $this->sync($student);

        $warning = EarlyWarning::query()->firstOrFail();
        $this->assertSame(EarlyWarning::STATUS_SELESAI, $warning->status);
        $this->assertNotNull($warning->resolved_at);
        $this->assertSame('kondisi_tidak_terpenuhi', $warning->details['alasan_selesai']);
        $this->assertDatabaseHas('advisor.audit_logs', ['action' => 'early_warning.selesai', 'object_id' => $warning->id]);

        $this->actingAs($student)->get('/advisor')->assertOk()->assertDontSee('Early warning akademik');
        $this->actingAs($this->lecturer)->get('/advisor/bimbingan')->assertOk()->assertDontSee('Early warning');
    }

    // ---------- ADV-AC-11.4 ----------

    public function test_ac_11_4_banner_memuat_penyebab_data_dasar_dan_tautan_dosen_pa(): void
    {
        $this->app->instance(AcademicRecords::class, new AkademikRecordsDummyAdapter);
        $rani = $this->student('225150200111001');
        $this->sync($rani);

        $html = $this->actingAs($rani)->get('/advisor')->assertOk()
            ->assertSee('SKS tertinggal dari rencana kurikulum')
            ->assertSee('SKS tertinggal: 19 SKS (ambang ≥ 12 SKS); lulus 125 dari target 144 SKS setelah 8 semester × 18 SKS.')
            ->assertSee('Data dasar: sinkron sistem akademik')
            ->assertSee("Hubungi Dosen PA ({$this->lecturer->name})")
            ->assertSee('Susun rencana studi')
            ->getContent();

        $this->assertStringContainsString('href="mailto:'.e($this->lecturer->email).'?subject=Early%20warning%20akademik%20-%20NIM%20225150200111001&amp;body=', $html);
    }

    /** Pola seragam "<besaran>: <nilai> (ambang <op> <nilai>); <data pendukung>." */
    public function test_ac_11_4_kalimat_data_dasar_seragam_untuk_ketiga_jenis(): void
    {
        $this->assertSame('IP semester ke-12: 1,00 (ambang < 2,00).',
            EarlyWarning::describe(R::IP_RENDAH, ['semester' => 12, 'ip' => 1.0, 'ambang' => 2.0]));

        $this->assertSame('SKS tertinggal: 19 SKS (ambang ≥ 12 SKS); lulus 125 dari target 144 SKS setelah 8 semester × 18 SKS.',
            EarlyWarning::describe(R::SKS_TERTINGGAL, ['sks_lulus' => 125, 'target' => 144, 'semester_selesai' => 8, 'target_per_semester' => 18, 'tertinggal' => 19, 'ambang' => 12]));

        $this->assertSame('Sisa masa studi: 1 semester (ambang ≤ 2 semester); semester ke-13 dari maksimal 14, SKS lulus 140 dari 144.',
            EarlyWarning::describe(R::MASA_STUDI, ['semester_berjalan' => 13, 'maks_semester' => 14, 'sisa' => 1, 'ambang' => 2, 'sks_lulus' => 140, 'sks_minimal' => 144]));
    }

    /** Banner tampil saat halaman dimuat: region berlabel, bukan alert (pesan dinamis). */
    public function test_ac_11_4_banner_berupa_region_berlabel_bukan_alert(): void
    {
        $student = $this->student();
        $this->lowIpData();
        $this->sync($student);

        foreach ([[$student, '/advisor'], [$this->lecturer, "/advisor/bimbingan/{$student->id}"]] as [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/<section role="region" aria-labelledby="ew-title"[^>]*>/', $html);
            $this->assertMatchesRegularExpression('/<h2 id="ew-title"[^>]*>Early warning akademik<\/h2>/', $html);
            $this->assertDoesNotMatchRegularExpression('/<section role="alert" aria-labelledby="ew-title"/', $html);
        }
    }

    public function test_ac_11_4_tanpa_dosen_pa_tampil_teks_cadangan(): void
    {
        $student = $this->student();
        AdvisorAssignment::query()->where('student_id', $student->id)->delete();
        $this->lowIpData();
        $this->sync($student);

        $this->actingAs($student)->get('/advisor')->assertOk()
            ->assertSee('Dosen PA belum ditetapkan, hubungi bagian akademik.')
            ->assertDontSee('mailto:', false);
    }

    // ---------- Ambang dari parameter regulasi (ADV-F-13) ----------

    public function test_ambang_bertanggal_mendatang_tidak_berlaku_dan_versi_hari_ini_berlaku(): void
    {
        $this->app->instance(AcademicRecords::class, new AkademikRecordsDummyAdapter);
        $rani = $this->student('225150200111001');
        $relaxed = ['ip_semester_min' => 2.0, 'sks_tertinggal' => 30, 'sisa_semester' => 2];

        RegulationParam::query()->create(['key' => RegulationParam::KEY_EARLY_WARNING, 'value' => $relaxed, 'effective_from' => now()->addMonth()->toDateString()]);
        $this->sync($rani);
        $this->assertSame([R::SKS_TERTINGGAL], $this->active($rani)); // masih ambang 12

        RegulationParam::query()->create(['key' => RegulationParam::KEY_EARLY_WARNING, 'value' => $relaxed, 'effective_from' => now()->toDateString()]);
        $this->sync($rani);
        $this->assertSame([], $this->active($rani)); // 19 < 30
    }

    // ---------- Dosen PA ----------

    public function test_dosen_pa_melihat_penanda_dan_banner_dosen_lain_tidak(): void
    {
        $student = $this->student();
        $this->lowIpData();
        $this->sync($student);

        $this->actingAs($this->lecturer)->get('/advisor/bimbingan')->assertOk()
            ->assertSee($student->name)
            ->assertSee('Early warning')
            ->assertSee('IP semester rendah');

        $this->actingAs($this->lecturer)->get("/advisor/bimbingan/{$student->id}")->assertOk()
            ->assertSee('Early warning akademik')
            ->assertSee('IP semester ke-4: 1,00 (ambang &lt; 2,00).', false)
            ->assertSee('Mahasiswa dan Anda menerima notifikasi penting untuk peringatan ini.');

        $other = $this->userWithRole(Role::DOSEN);
        $this->actingAs($other)->get('/advisor/bimbingan')->assertOk()->assertDontSee($student->name)->assertDontSee('Early warning');
    }

    // ---------- Data demo ----------

    public function test_data_demo_andi_memicu_ip_rendah_dan_masa_studi_dengan_dosen_pa_budi(): void
    {
        Event::fake([NotificationRequested::class]);
        $this->app->instance(AcademicRecords::class, new AkademikRecordsDummyAdapter);
        $andi = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '205150200111002']);
        $rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);

        $this->seed(AdvisorSeeder::class);

        $this->assertSame([R::IP_RENDAH, R::MASA_STUDI], $this->active($andi));
        $this->assertSame([R::SKS_TERTINGGAL], $this->active($rani));
        $this->assertSame($this->lecturer->id, AdvisorAssignment::query()->where('student_id', $andi->id)->value('lecturer_id'));
        Event::assertDispatched(NotificationRequested::class, fn ($e) => $e->user_id === $this->lecturer->id && str_contains($e->message, '205150200111002'));
        $this->assertSame(0, PortfolioDocument::query()->whereHas('profile', fn ($q) => $q->where('student_id', $andi->id))->count());
    }
}

/** Sistem akademik palsu untuk tes: baris [sks, semester, nilai]. */
class FakeAcademicRecords implements AcademicRecords
{
    /** @var array<string, array{semester: int, rows: list<array{0: int, 1: int, 2: ?string}>}> */
    private array $students = [];

    /** @param list<array{0: int, 1: int, 2: ?string}> $rows */
    public function set(string $nim, int $currentSemester, array $rows): void
    {
        $this->students[$nim] = ['semester' => $currentSemester, 'rows' => $rows];
    }

    public function profile(string $nim): ?AcademicProfileData
    {
        $s = $this->students[$nim] ?? null;

        return $s === null ? null : new AcademicProfileData($nim, 'Teknik Informatika', 2021, 'TIF-2020', $s['semester']);
    }

    public function courseHistory(string $nim): array
    {
        return array_map(
            fn (array $r, int $i) => new CourseRecord("UJI{$i}", "Mata kuliah uji {$i}", $r[0], $r[1], $r[2]),
            $this->students[$nim]['rows'] ?? [],
            array_keys($this->students[$nim]['rows'] ?? []),
        );
    }
}
