<?php

namespace App\Modules\Advisor;

use App\Core\Contracts\AcademicRecords;
use App\Core\Models\Role;
use App\Core\Services\NavigationRegistry;
use App\Modules\Advisor\Adapters\AkademikRecordsDummyAdapter;
use App\Modules\Advisor\Console\SyncAcademicDataCommand;
use App\Modules\Advisor\Livewire\Dashboard;
use App\Modules\Advisor\Livewire\EscalationPage;
use App\Modules\Advisor\Livewire\PortfolioPage;
use App\Modules\Advisor\Livewire\PortfolioUploadForm;
use App\Modules\Advisor\Livewire\PortfolioVerificationQueue;
use App\Modules\Advisor\Livewire\RecommendationPage;
use App\Modules\Advisor\Livewire\RegulationPage;
use App\Modules\Advisor\Livewire\StudyPlanPage;
use App\Modules\Advisor\Livewire\SupervisionDetail;
use App\Modules\Advisor\Livewire\SupervisionList;
use App\Modules\Advisor\Livewire\SupervisionSkillGap;
use App\Modules\Advisor\Services\Ai\AIAdapter;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use App\Modules\Advisor\Services\Ai\HttpAIAdapter;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Modul Advisor (ADV): dasbor studi, rencana studi, portofolio, eskalasi ke Dosen PA/Portal.
 * Pemilik schema `advisor`.
 */
class AdvisorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/advisor.php', 'advisor');

        // PHPUnit membaca .env pengembang; tanpa penjaga ini ADVISOR_AI_ENABLED=true di .env membuat
        // semua tes berbasis seeder memanggil ai-service sungguhan (lambat, tidak deterministik).
        // Tes yang butuh AI menyalakannya sendiri lewat config() (AIAdapterTest, integrasi).
        if ($this->app->runningUnitTests()) {
            config(['advisor.ai.enabled' => false]);
        }

        // Ganti dengan adapter API akademik asli bila sudah tersedia (PLT-AS-02).
        $this->app->singleton(AcademicRecords::class, AkademikRecordsDummyAdapter::class);

        // Spesifikasi fitur bersama Laravel dan ai-service (C-3).
        $this->app->singleton(FeatureSpec::class, fn () => FeatureSpec::fromFile(config('advisor.ai.feature_spec_path')));

        // Lapisan AI di balik adapter + feature flag (ADV-NF-07); fallback rule_only di dalamnya (C-3 T7).
        $this->app->singleton(AIAdapter::class, HttpAIAdapter::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SyncAcademicDataCommand::class]);
        }

        // Sinkron data akademik minimal harian (ADV-NF-10). Kunci 60 menit, bukan bawaan 24 jam: bila
        // penjadwal mati di tengah sinkron, kunci yang tertinggal lepas sendiri (A-1, pola DEF-05 FAC).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('advisor:sync-akademik')->dailyAt('02:00')->withoutOverlapping(60);
        });

        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'advisor');

        Route::middleware(['web', 'auth'])
            ->prefix('advisor')
            ->name('advisor.')
            ->group(__DIR__.'/routes/web.php');

        Livewire::component('advisor.dashboard', Dashboard::class);
        Livewire::component('advisor.study-plan', StudyPlanPage::class);
        Livewire::component('advisor.supervision-list', SupervisionList::class);
        Livewire::component('advisor.supervision-detail', SupervisionDetail::class);
        Livewire::component('advisor.regulation', RegulationPage::class);
        Livewire::component('advisor.portfolio', PortfolioPage::class);
        Livewire::component('advisor.portfolio-upload-form', PortfolioUploadForm::class);
        Livewire::component('advisor.portfolio-verification', PortfolioVerificationQueue::class);
        Livewire::component('advisor.recommendation', RecommendationPage::class);
        Livewire::component('advisor.escalation', EscalationPage::class);
        Livewire::component('advisor.supervision-skill-gap', SupervisionSkillGap::class);

        $nav = $this->app->make(NavigationRegistry::class);
        $nav->add('Akademik', 'Dasbor studi', 'advisor.dashboard', 'graduation-cap', AdvisorAccess::MAHASISWA, 'advisor.dashboard');
        $nav->add('Akademik', 'Rencana studi', 'advisor.plan', 'calendar-days', AdvisorAccess::MAHASISWA, 'advisor.plan');
        $nav->add('Akademik', 'Rekomendasi', 'advisor.recommendation', 'flask-conical', AdvisorAccess::MAHASISWA, 'advisor.recommendation');
        $nav->add('Akademik', 'Portofolio', 'advisor.portfolio', 'inbox', AdvisorAccess::MAHASISWA, 'advisor.portfolio');
        $nav->add('Akademik', 'Eskalasi', 'advisor.escalation', 'user-check', AdvisorAccess::MAHASISWA, 'advisor.escalation');
        $nav->add('Akademik', 'Mahasiswa bimbingan', 'advisor.supervision', 'users', [Role::DOSEN], 'advisor.supervision*');
        $nav->add('Akademik', 'Parameter regulasi', 'advisor.regulation', 'info', [Role::STAF_AKADEMIK], 'advisor.regulation');
        $nav->add('Akademik', 'Verifikasi portofolio', 'advisor.portfolio.verification', 'circle-check', [Role::STAF_ULT], 'advisor.portfolio.verification');
    }
}
