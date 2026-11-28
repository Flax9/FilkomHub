<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Services\AcademicSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sinkron data akademik dummy ke schema advisor (ADV-F-02, ADV-NF-04).
 */
class AcademicSyncTest extends TestCase
{
    use RefreshDatabase;

    private const NIM_DEMO = '225150200111001';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AdvisorSeeder::class); // kurikulum + regulasi (belum ada mahasiswa)
    }

    private function demoStudent(): User
    {
        return User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => self::NIM_DEMO]);
    }

    public function test_sinkron_menyalin_profil_dan_riwayat_nilai(): void
    {
        $student = $this->demoStudent();

        $result = app(AcademicSyncService::class)->syncStudent($student);

        $this->assertSame(AcademicSyncService::RESULT_SYNCED, $result);
        $profile = AcademicProfile::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame(9, $profile->current_semester);
        $this->assertSame('3.41', (string) $profile->ipk);
        $this->assertSame(125, $profile->credits_passed);
        $this->assertNotNull($profile->synced_at);
        $this->assertSame(44, $profile->courseHistories()->count());
    }

    public function test_sinkron_ulang_tidak_menggandakan_riwayat(): void
    {
        $student = $this->demoStudent();
        $sync = app(AcademicSyncService::class);

        $sync->syncStudent($student);
        $sync->syncStudent($student);

        $this->assertSame(1, AcademicProfile::query()->where('student_id', $student->id)->count());
        $this->assertDatabaseCount('advisor.course_histories', 44);
    }

    public function test_sistem_akademik_tidak_tersedia_data_lama_tetap_ada(): void
    {
        $student = $this->demoStudent();
        $sync = app(AcademicSyncService::class);
        $sync->syncStudent($student);
        $syncedAt = AcademicProfile::query()->value('synced_at');

        config(['advisor.akademik_available' => false]);
        $this->travel(1)->days();

        $this->assertSame(AcademicSyncService::RESULT_UNAVAILABLE, $sync->syncStudent($student));
        $this->assertDatabaseCount('advisor.course_histories', 44);
        $this->assertEquals($syncedAt, AcademicProfile::query()->value('synced_at'));
    }

    public function test_nim_tidak_dikenal_tidak_membuat_profil(): void
    {
        $student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '999999999999999']);

        $this->assertSame(AcademicSyncService::RESULT_NOT_FOUND, app(AcademicSyncService::class)->syncStudent($student));
        $this->assertDatabaseCount('advisor.academic_profiles', 0);
    }

    public function test_perintah_artisan_sinkron(): void
    {
        $this->demoStudent();

        $this->artisan('advisor:sync-akademik')->expectsOutputToContain('Tersinkron: 1')->assertSuccessful();
    }
}
