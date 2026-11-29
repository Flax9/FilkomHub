<?php

namespace Tests\Modules\Facility;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\UtilizationExporter;
use App\Modules\Facility\Services\UtilizationReportService;
use Carbon\CarbonImmutable;
use Database\Seeders\UserSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/**
 * Laporan utilisasi (FAC-F-15; FAC-AC-10.1 s.d. 10.4; KD-08, KD-10).
 *
 * Minggu uji: Senin 30 Nov s.d. Minggu 6 Des 2026. F2.3 buka 07.00–21.00 (14 jam x 7 hari = 98 jam),
 * kuliah Senin–Jumat masing-masing 2,5 jam (12,5 jam). Hari ini = Sabtu 28 Nov 2026.
 */
class UtilizationReportTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-11-30';

    private const SUNDAY = '2026-12-06';

    private UtilizationReportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00'));
        $this->seed([UserSeeder::class, FacilitySeeder::class]);
        $this->service = app(UtilizationReportService::class);
    }

    public function test_jam_tersedia_kuliah_booking_dan_persentase_per_ruang(): void // AC-10.1, KD-08
    {
        $this->approved('F2.3', self::MONDAY.' 13:00', self::MONDAY.' 15:00');

        $row = $this->row($this->report($this->pimpinan(), unit: 'sarpras'), 'F2.3');

        $this->assertSame(98 * 60, $row['available']);
        $this->assertSame(750, $row['class']);
        $this->assertSame(120, $row['booking']);
        $this->assertSame(870, $row['used']);
        $this->assertSame(1, $row['bookings']);
        $this->assertSame(14.8, $row['utilization']);
    }

    public function test_pemakaian_yang_beririsan_tidak_dihitung_dua_kali(): void
    {
        // Booking 12.00–13.00 beririsan 30 menit dengan kuliah Senin 10.00–12.30 (data impor/lama).
        $this->approved('F2.3', self::MONDAY.' 12:00', self::MONDAY.' 13:00');

        $row = $this->row($this->report($this->pimpinan()), 'F2.3');

        $this->assertSame(60, $row['booking']);
        $this->assertSame(750 + 30, $row['used']);
    }

    public function test_perawatan_mengurangi_jam_tersedia_dan_akhir_pekan_dihitung(): void // KD-08, KD-10
    {
        // F4.8: Sabtu 28 Nov perawatan 13.00–16.00, tanpa kuliah.
        $row = $this->row($this->service->report($this->pimpinan(), CarbonImmutable::parse('2026-11-28'), CarbonImmutable::parse('2026-11-28')), 'F4.8');

        $this->assertSame(11 * 60, $row['available']);
        $this->assertSame(0.0, $row['utilization']);
    }

    public function test_booking_menunggu_dan_dibatalkan_tidak_dihitung(): void
    {
        $this->approved('F2.3', self::MONDAY.' 13:00', self::MONDAY.' 15:00', Booking::STATUS_DIAJUKAN);
        $this->approved('F2.3', self::MONDAY.' 16:00', self::MONDAY.' 18:00', Booking::STATUS_DIBATALKAN);

        $row = $this->row($this->report($this->pimpinan()), 'F2.3');

        $this->assertSame(0, $row['booking']);
        $this->assertSame(0, $row['bookings']);
    }

    public function test_admin_hanya_melihat_unitnya_dan_pimpinan_semua_unit(): void // AC-10.2
    {
        $lab = User::factory()->role(Role::ADMIN_FASILITAS, 'lab')->create();

        $this->assertSame(['G1.4'], array_column($this->report($lab, unit: 'sarpras')->rows, 'code'), 'Filter unit admin diabaikan');
        $this->assertCount(7, $this->report($this->pimpinan())->rows);
        $this->assertSame(['G1.4'], array_column($this->report($this->pimpinan(), unit: 'lab')->rows, 'code'));
        $this->assertEqualsCanonicalizing(['sarpras', 'lab'], array_keys($this->report($this->pimpinan())->unitTotals));
    }

    public function test_peran_lain_tidak_boleh_melihat_laporan(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->report($this->userWithRole(Role::MAHASISWA));
    }

    public function test_halaman_laporan_menampilkan_agregat_tanpa_identitas_pemesan(): void // AC-10.1, 10.4
    {
        $this->approved('F2.3', self::MONDAY.' 13:00', self::MONDAY.' 15:00');
        $leader = $this->pimpinan();

        $this->actingAs($leader)->get('/facility')->assertRedirect('/facility/laporan');
        $this->actingAs($leader)->get('/facility/laporan?dari='.self::MONDAY.'&sampai='.self::SUNDAY)
            ->assertOk()
            ->assertSee('Laporan utilisasi ruang')
            ->assertSee('14,8%')
            ->assertSee('Subtotal Sarana Prasarana')
            ->assertSee('Unduh XLSX')
            ->assertDontSee('Rani Putri Lestari')
            ->assertDontSee('Belajar kelompok');
    }

    public function test_hanya_admin_dan_pimpinan_yang_bisa_membuka_laporan(): void
    {
        $this->actingAs($this->userWithRole(Role::MAHASISWA))->get('/facility/laporan')->assertForbidden();
        $this->actingAs($this->userWithRole(Role::PETUGAS_KEAMANAN))->get('/facility/laporan/unduh/csv?dari='.self::MONDAY.'&sampai='.self::SUNDAY)->assertForbidden();
    }

    public function test_unduh_csv_berisi_data_yang_sama_dengan_tampilan(): void // AC-10.3
    {
        $this->approved('F2.3', self::MONDAY.' 13:00', self::MONDAY.' 15:00');
        $leader = $this->pimpinan();

        $response = $this->actingAs($leader)->get('/facility/laporan/unduh/csv?dari='.self::MONDAY.'&sampai='.self::SUNDAY.'&unit=sarpras')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="utilisasi-ruang-2026-11-30-sd-2026-12-06-sarpras.csv"');

        $csv = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('F2.3;"Ruang Kelas";"Sarana Prasarana";48;Aktif;98,0;12,5;2,0;14,5;1;14,8', $csv);
        $this->assertDatabaseHas('facility.audit_logs', ['action' => 'report.export', 'actor_user_id' => $leader->id, 'new_values->format' => 'csv']);
    }

    public function test_unduh_xlsx_adalah_berkas_excel_yang_valid(): void // AC-10.3, KD-10
    {
        $this->approved('F2.3', self::MONDAY.' 13:00', self::MONDAY.' 15:00');

        $response = $this->actingAs($this->pimpinan())->get('/facility/laporan/unduh/xlsx?dari='.self::MONDAY.'&sampai='.self::SUNDAY)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($path, $response->getContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true, 'Berkas XLSX harus berupa arsip ZIP yang valid');
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($zip->getFromName('[Content_Types].xml'));
        $zip->close();
        unlink($path);

        $this->assertNotFalse(simplexml_load_string($sheet), 'XML lembar kerja harus valid');
        $this->assertStringContainsString('<t>F2.3</t>', $sheet);
        $this->assertStringContainsString('<v>14.8</v>', $sheet);
        $this->assertStringContainsString('<t>Total</t>', $sheet);
    }

    public function test_periode_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->pimpinan())->get('/facility/laporan?dari='.self::SUNDAY.'&sampai='.self::MONDAY)
            ->assertSee('Tanggal akhir harus sama dengan atau setelah tanggal awal.');
    }

    public function test_nama_berkas_unduhan(): void
    {
        $report = $this->report($this->pimpinan());

        $this->assertSame('utilisasi-ruang-2026-11-30-sd-2026-12-06.xlsx', app(UtilizationExporter::class)->filename($report, 'xlsx'));
    }

    // ---------- pembantu ----------

    private function report(User $viewer, ?string $unit = null)
    {
        return $this->service->report($viewer, CarbonImmutable::parse(self::MONDAY), CarbonImmutable::parse(self::SUNDAY), $unit);
    }

    /** @return array<string, mixed> */
    private function row($report, string $code): array
    {
        return collect($report->rows)->firstWhere('code', $code);
    }

    private function pimpinan(): User
    {
        return User::query()->where('role', Role::PIMPINAN)->firstOrFail();
    }

    private function approved(string $room, string $start, string $end, string $status = Booking::STATUS_DISETUJUI): void
    {
        Booking::query()->create([
            'code' => 'BK-UJI-'.random_int(1000, 9999), 'room_id' => Room::query()->where('code', $room)->value('id'),
            'user_id' => User::query()->where('name', 'Rani Putri Lestari')->value('id'), 'title' => 'Belajar kelompok',
            'activity_type' => Booking::ACTIVITY_AKADEMIK, 'starts_at' => $start, 'ends_at' => $end, 'participants' => 10,
            'person_in_charge' => 'Rani Putri Lestari', 'status' => $status,
        ]);
    }
}
