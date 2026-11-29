<?php

namespace Tests\Modules\Advisor;

use App\Core\Models\Role;
use App\Modules\Advisor\Livewire\EscalationPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdvisorRouteTest extends TestCase
{
    use RefreshDatabase;

    public static function allowedRoles(): array
    {
        return ['mahasiswa' => [Role::MAHASISWA], 'dosen' => [Role::DOSEN]];
    }

    public static function forbiddenRoles(): array
    {
        return ['admin_fasilitas' => [Role::ADMIN_FASILITAS], 'admin_portal' => [Role::ADMIN_PORTAL]];
    }

    #[DataProvider('allowedRoles')]
    public function test_dasbor_advisor_terbuka_untuk_peran_yang_tepat(string $role): void
    {
        $this->actingAs($this->userWithRole($role))->get('/advisor')->assertOk()->assertSee('Dasbor studi');
    }

    #[DataProvider('forbiddenRoles')]
    public function test_peran_admin_tidak_boleh_membuka_advisor(string $role): void
    {
        $this->actingAs($this->userWithRole($role))->get('/advisor')->assertForbidden();
    }

    /** Kontrak ADV -> POR lewat alur eskalasi sungguhan (ADV-F-07), pengganti tombol uji fondasi. */
    public function test_eskalasi_helpdesk_menjadi_tiket_dan_notifikasi_di_portal(): void
    {
        $student = $this->userWithRole(Role::MAHASISWA);

        Livewire::actingAs($student)->test(EscalationPage::class)
            ->call('open', 'helpdesk')
            ->set('category', 'Akademik')
            ->set('topic', 'Uji kontrak eskalasi')
            ->set('summary', 'Tiket uji dari modul Advisor untuk memeriksa EscalationTicketRequested.')
            ->set('consent', true)
            ->call('submit')
            ->assertDispatched('toast');

        $this->assertDatabaseHas('portal.tickets', ['student_id' => $student->id, 'source_module' => 'advisor']);
        $this->assertDatabaseHas('portal.notifications', ['user_id' => $student->id, 'source_module' => 'advisor']);
    }
}
