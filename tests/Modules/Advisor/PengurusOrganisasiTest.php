<?php

namespace Tests\Modules\Advisor;

use App\Core\Contracts\AcademicRecords;
use App\Core\Contracts\Data\AcademicProfile as AcademicProfileData;
use App\Core\Contracts\Data\CourseRecord;
use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\AdvisorAccess;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\EarlyWarning;
use App\Modules\Advisor\Models\StudyRiskPrediction;
use App\Modules\Advisor\Services\AcademicSyncService;
use App\Modules\Advisor\Services\Domain\EarlyWarningRules as R;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengurus organisasi diperlakukan sama seperti mahasiswa di Advisor (A-2, keputusan ketua dev):
 * dasbor studi, rencana studi, portofolio, early warning, prediksi risiko, dan rekomendasi.
 * Data akademik Arif Nugroho (NIM 225150700111014) ada di adapter dummy.
 */
class PengurusOrganisasiTest extends TestCase
{
    use RefreshDatabase;

    private const NIM_ARIF = '225150700111014';

    private User $lecturer;

    private User $arif;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lecturer = $this->userWithRole(Role::DOSEN);
        $this->arif = User::factory()->role(Role::PENGURUS_ORGANISASI)->create(['nim_nip' => self::NIM_ARIF, 'name' => 'Arif Nugroho']);
    }

    public static function studentPages(): array
    {
        return [
            'dasbor' => ['/advisor', 'Dasbor studi'],
            'rencana studi' => ['/advisor/rencana-studi', 'Rencana studi'],
            'portofolio' => ['/advisor/portofolio', 'Portofolio'],
            'rekomendasi' => ['/advisor/rekomendasi', 'Rekomendasi'],
        ];
    }

    #[DataProvider('studentPages')]
    public function test_pengurus_organisasi_membuka_semua_halaman_mahasiswa(string $path, string $title): void
    {
        $this->seed(AdvisorSeeder::class);

        $this->actingAs($this->arif)->get($path)->assertOk()->assertSee($title);
    }

    public function test_route_mahasiswa_termasuk_berkas_portofolio_mengizinkan_pengurus_organisasi(): void
    {
        foreach (['advisor.dashboard', 'advisor.plan', 'advisor.portfolio', 'advisor.portfolio.file', 'advisor.recommendation'] as $name) {
            $middleware = Route::getRoutes()->getByName($name)->middleware();
            $this->assertContains(Role::PENGURUS_ORGANISASI, $this->rolesOf($middleware), $name);
            $this->assertContains(Role::MAHASISWA, $this->rolesOf($middleware), $name);
        }

        // Halaman khusus peran lain tetap tertutup.
        $this->actingAs($this->arif);
        $this->get('/advisor/bimbingan')->assertForbidden();
        $this->get('/advisor/regulasi')->assertForbidden();
        $this->get('/advisor/verifikasi-portofolio')->assertForbidden();
    }

    public function test_menu_mahasiswa_tampil_untuk_pengurus_organisasi(): void
    {
        $this->seed(AdvisorSeeder::class);

        $this->actingAs($this->arif)->get('/advisor')->assertOk()
            ->assertSee(route('advisor.plan'))
            ->assertSee(route('advisor.recommendation'))
            ->assertSee(route('advisor.portfolio'))
            ->assertDontSee(route('advisor.supervision'));
    }

    public function test_data_akademik_dummy_arif_tersinkron_dengan_dosen_pa_dan_prediksi_risiko(): void
    {
        $this->seed(AdvisorSeeder::class);

        $profile = AcademicProfile::query()->where('student_id', $this->arif->id)->firstOrFail();
        $this->assertSame(self::NIM_ARIF, $profile->nim);
        $this->assertSame($this->lecturer->id, AdvisorAssignment::query()->where('student_id', $this->arif->id)->value('lecturer_id'));
        $this->assertTrue(StudyRiskPrediction::query()->where('student_id', $this->arif->id)->exists());
        // Data demo Arif sehat: tidak memicu early warning.
        $this->assertSame(0, EarlyWarning::query()->active()->where('student_id', $this->arif->id)->count());

        $this->actingAs($this->arif)->get('/advisor')->assertOk()
            ->assertSee(self::NIM_ARIF)
            ->assertSee('Prediksi risiko studi')
            ->assertDontSee('Data akademik belum tersedia');
    }

    public function test_early_warning_terkirim_ke_pengurus_organisasi_dan_dosen_pa(): void
    {
        $this->seed(AdvisorSeeder::class);
        Event::fake([NotificationRequested::class]);

        // IP semester 4 = 1,00 (< 2,00); SKS sesuai target; sisa masa studi masih panjang.
        $this->app->instance(AcademicRecords::class, new class implements AcademicRecords
        {
            public function profile(string $nim): ?AcademicProfileData
            {
                return new AcademicProfileData($nim, 'Teknik Informatika', 2022, 'TIF-2020', 5);
            }

            public function courseHistory(string $nim): array
            {
                $rows = [];
                foreach ([1 => 'B', 2 => 'B', 3 => 'B', 4 => 'D'] as $semester => $grade) {
                    $rows[] = new CourseRecord("UJI{$semester}", "Mata kuliah uji {$semester}", 18, $semester, $grade);
                }

                return $rows;
            }
        });

        app(AcademicSyncService::class)->syncAll();

        $this->assertSame([R::IP_RENDAH], EarlyWarning::query()->active()->where('student_id', $this->arif->id)->pluck('type')->all());
        foreach ([$this->arif->id, $this->lecturer->id] as $recipient) {
            Event::assertDispatched(NotificationRequested::class, fn (NotificationRequested $e) => $e->user_id === $recipient
                && $e->level === NotificationRequested::LEVEL_PENTING
                && $e->title === 'Early warning akademik: IP semester rendah');
        }

        $this->actingAs($this->arif)->get('/advisor')->assertOk()->assertSee('Early warning akademik');
    }

    public function test_pengurus_organisasi_dianggap_mahasiswa(): void
    {
        $this->assertTrue(AdvisorAccess::isStudent($this->arif));
        $this->assertTrue(AdvisorAccess::isStudent($this->userWithRole(Role::MAHASISWA)));
        $this->assertFalse(AdvisorAccess::isStudent($this->lecturer));
        $this->assertFalse(AdvisorAccess::isStudent(null));
    }

    /** @param  list<string>  $middleware */
    private function rolesOf(array $middleware): array
    {
        foreach ($middleware as $m) {
            if (str_starts_with($m, 'role:')) {
                return explode(',', substr($m, 5));
            }
        }

        return [];
    }
}
