<?php

namespace Tests\Modules\Facility;

use App\Core\Contracts\FacilityLinks;
use App\Core\Models\Role;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Livewire\RoomSearch;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tautan formulir Facility untuk helpdesk Portal (FAC-F-20, FAC-AC-02.7, POR-F-38).
 */
class FacilityLinksTest extends TestCase
{
    use RefreshDatabase;

    private FacilityLinks $links;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed(FacilitySeeder::class);
        $this->links = app(FacilityLinks::class);
    }

    public function test_kontrak_menghasilkan_tautan_formulir_dengan_ruang_terisi(): void
    {
        $this->assertSame(url('/facility/booking/baru?ruang=F2.3&asal=helpdesk'), $this->links->bookingForm('f2.3', FacilityLinks::SOURCE_HELPDESK));
        $this->assertSame(url('/facility/kerusakan?ruang=F2.3&asal=helpdesk'), $this->links->damageReportForm('F2.3', FacilityLinks::SOURCE_HELPDESK));
        $this->assertSame(url('/facility/kerusakan'), $this->links->damageReportForm());
    }

    public function test_tanpa_ruang_atau_ruang_tidak_dikenal_tetap_sampai_ke_formulir(): void
    {
        $this->assertSame(url('/facility/ruang?asal=helpdesk'), $this->links->bookingForm(null, FacilityLinks::SOURCE_HELPDESK));
        $this->assertSame(url('/facility/ruang?asal=helpdesk'), $this->links->bookingForm('Z9.9', FacilityLinks::SOURCE_HELPDESK));
        $this->assertSame(url('/facility/kerusakan?asal=helpdesk'), $this->links->damageReportForm('Z9.9', FacilityLinks::SOURCE_HELPDESK));
    }

    public function test_pengguna_belum_masuk_dibawa_ke_login_lalu_kembali_ke_formulir(): void // AC-02.7
    {
        $user = $this->userWithRole(Role::MAHASISWA);
        $url = $this->links->bookingForm('F2.3', FacilityLinks::SOURCE_HELPDESK);

        $this->get($url)->assertRedirect(route('login'));
        $location = $this->post(route('sso.callback'), ['user_id' => $user->id])->assertRedirect()->headers->get('Location');

        // Laravel mengurutkan parameter query saat menyimpan URL tujuan; yang penting path dan isinya sama.
        $this->assertSame(parse_url($url, PHP_URL_PATH), parse_url($location, PHP_URL_PATH));
        parse_str((string) parse_url($url, PHP_URL_QUERY), $expected);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $actual);
        $this->assertEqualsCanonicalizing($expected, $actual);

        $this->get($url)->assertOk()->assertSee('Isi data kegiatan')->assertSee('Diarahkan dari helpdesk');
    }

    public function test_banner_helpdesk_di_formulir_booking_dan_kerusakan(): void
    {
        $user = $this->userWithRole(Role::MAHASISWA);

        $this->actingAs($user)->get($this->links->bookingForm('F2.3', FacilityLinks::SOURCE_HELPDESK))
            ->assertSee('Peminjaman ruang ditangani lewat formulir ini, jadi tidak dibuat tiket helpdesk ganda.');
        $this->actingAs($user)->get($this->links->damageReportForm('F2.3', FacilityLinks::SOURCE_HELPDESK))
            ->assertSee('Kerusakan fasilitas ditangani lewat formulir ini, jadi tidak dibuat tiket helpdesk ganda.')
            ->assertSee('value="F2.3"', false);
        $this->actingAs($user)->get($this->links->bookingForm(null, FacilityLinks::SOURCE_HELPDESK))
            ->assertSee('Peminjaman ruang ditangani lewat Facility');
    }

    public function test_tanpa_asal_helpdesk_tidak_ada_banner(): void
    {
        $this->actingAs($this->userWithRole(Role::MAHASISWA))->get($this->links->bookingForm('F2.3'))
            ->assertOk()
            ->assertDontSee('Diarahkan dari helpdesk');
    }

    public function test_asal_helpdesk_diteruskan_dari_pencarian_ke_formulir(): void
    {
        Livewire::withQueryParams(['asal' => 'helpdesk', 'date' => '2026-11-30', 'start' => '13:00', 'end' => '15:00'])
            ->actingAs($this->userWithRole(Role::MAHASISWA))
            ->test(RoomSearch::class)
            ->assertSee('asal=helpdesk', false);
    }
}
