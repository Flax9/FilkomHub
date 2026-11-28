<?php

namespace Tests\Modules\Facility;

use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Models\RoomRule;
use App\Modules\Facility\Services\BookingRuleChecker;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Unit test aturan penggunaan ruang (FAC-F-08; FAC-AC-14.1, 14.2). Tanpa database.
 */
class BookingRuleCheckerTest extends TestCase
{
    private BookingRuleChecker $checker;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->checker = new BookingRuleChecker;
        $this->now = CarbonImmutable::parse('2026-11-28 08:00'); // Sabtu
    }

    public function test_pengajuan_yang_memenuhi_semua_aturan_lolos(): void
    {
        $check = $this->checker->check($this->room(), TimeSlot::fromStrings('2026-11-30', '13:00', '15:00'), 30, $this->now);

        $this->assertTrue($check->passes());
        $this->assertSame([
            ['label' => 'Jam operasional 07.00–21.00', 'ok' => true],
            ['label' => 'Durasi maksimum 4 jam', 'ok' => true],
            ['label' => 'Diajukan paling lambat H-2', 'ok' => true],
            ['label' => 'Kapasitas 48 orang', 'ok' => true],
        ], $check->rules);
    }

    public function test_di_luar_jam_operasional_ditolak_dengan_aturan_disebut(): void
    {
        $check = $this->checker->check($this->room(), TimeSlot::fromStrings('2026-11-30', '20:00', '22:00'), null, $this->now);

        $this->assertSame('Di luar jam operasional ruang ini (07.00–21.00).', $check->errors['start']);
        $this->assertFalse($check->rules[0]['ok']);
    }

    public function test_durasi_melebihi_batas_ditolak(): void
    {
        $check = $this->checker->check($this->room(), TimeSlot::fromStrings('2026-11-30', '08:00', '13:30'), null, $this->now);

        $this->assertSame('Durasi 5 jam 30 menit melebihi batas ruang ini (maksimum 4 jam).', $check->errors['end']);
    }

    public function test_pengajuan_setelah_batas_h_min_n_ditolak_dengan_tanggal_batas(): void
    {
        // H-2 untuk Minggu 29 Nov adalah Jumat 27 Nov; hari ini Sabtu 28 Nov.
        $check = $this->checker->check($this->room(), TimeSlot::fromStrings('2026-11-29', '10:00', '12:00'), null, $this->now);

        $this->assertSame('Ruang ini harus diajukan paling lambat H-2, yaitu Jumat, 27 Nov 2026. Pilih tanggal lain atau ruang lain.', $check->errors['date']);
    }

    public function test_ruang_tanpa_batas_pengajuan_boleh_hari_yang_sama(): void
    {
        $check = $this->checker->check($this->room(leadDays: 0), TimeSlot::fromStrings('2026-11-28', '10:00', '12:00'), null, $this->now);

        $this->assertTrue($check->passes());
        $this->assertSame('Boleh diajukan di hari yang sama', $check->rules[2]['label']);
    }

    public function test_tanggal_lewat_dan_jam_lewat_ditolak(): void
    {
        $past = $this->checker->check($this->room(leadDays: 0), TimeSlot::fromStrings('2026-11-27', '10:00', '12:00'), null, $this->now);
        $earlier = $this->checker->check($this->room(leadDays: 0), TimeSlot::fromStrings('2026-11-28', '07:00', '09:00'), null, $this->now);

        $this->assertStringStartsWith('Tanggal sudah lewat', $past->errors['date']);
        $this->assertStringStartsWith('Waktu mulai sudah lewat', $earlier->errors['start']);
    }

    public function test_peserta_melebihi_kapasitas_ditolak(): void
    {
        $check = $this->checker->check($this->room(), TimeSlot::fromStrings('2026-11-30', '13:00', '15:00'), 60, $this->now);

        $this->assertStringStartsWith('Melebihi kapasitas ruang (48 orang)', $check->errors['participants']);
        $this->assertFalse($check->rules[3]['ok']);
    }

    public function test_format_durasi(): void
    {
        $this->assertSame('4 jam', BookingRuleChecker::duration(240));
        $this->assertSame('2 jam 30 menit', BookingRuleChecker::duration(150));
        $this->assertSame('45 menit', BookingRuleChecker::duration(45));
    }

    private function room(int $leadDays = 2): Room
    {
        $room = new Room(['code' => 'G1.4', 'name' => 'Lab', 'capacity' => 48, 'is_active' => true]);
        $room->setRelation('rule', new RoomRule([
            'opens_at' => '07:00:00', 'closes_at' => '21:00:00', 'max_duration_minutes' => 240, 'lead_days' => $leadDays,
        ]));

        return $room;
    }
}
