<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Livewire\PortfolioUploadForm;
use App\Modules\Advisor\Livewire\PortfolioVerificationQueue;
use App\Modules\Advisor\Livewire\RegulationPage;
use App\Modules\Advisor\Models\PortfolioDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * DEF-ADV-026: pesan galat validasi formulir Advisor berbahasa Indonesia, bukan pesan bawaan Laravel
 * berbahasa Inggris (ditemukan saat uji pohon aksesibilitas TC-ADV-UAT-03).
 */
class ValidationMessagesTest extends TestCase
{
    use RefreshDatabase;

    private User $rani;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userWithRole(Role::DOSEN);
        $this->rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->seed(AdvisorSeeder::class);
    }

    public function test_unggah_portofolio_kosong_pesan_indonesia(): void
    {
        Livewire::actingAs($this->rani)->test(PortfolioUploadForm::class)
            ->set('category', '')
            ->call('submit')
            ->assertSee('Kategori wajib diisi.')
            ->assertSee('Nama kegiatan wajib diisi.')
            ->assertSee('Poin SKM wajib diisi.')
            ->assertSee('Berkas wajib diisi.')
            ->assertDontSee('field is required');

        Livewire::actingAs($this->rani)->test(PortfolioUploadForm::class)
            ->set('title', 'abc')->set('points', 500)
            ->call('submit')
            ->assertSee('Nama kegiatan minimal 5 karakter.')
            ->assertSee('Poin SKM harus antara 1 dan 100.');
    }

    public function test_regulasi_dan_verifikasi_pesan_indonesia(): void
    {
        Livewire::actingAs($this->userWithRole(Role::STAF_AKADEMIK))->test(RegulationPage::class)
            ->set('creditsPerSemester', 0)
            ->call('saveCreditsPerSemester')
            ->assertSee('Target SKS harus antara 1 dan 30.')
            ->set('ewMinIp', 9)
            ->call('saveEarlyWarning')
            ->assertSee('IP semester harus antara 0 dan 4.')
            ->assertDontSee('must be');

        $doc = PortfolioDocument::query()->where('status', PortfolioDocument::STATUS_MENUNGGU)->firstOrFail();
        Livewire::actingAs($this->userWithRole(Role::STAF_ULT))->test(PortfolioVerificationQueue::class)
            ->call('review', $doc->id)
            ->set('points', '')
            ->call('approve')
            ->assertSee('Poin SKM wajib diisi.');
    }
}
