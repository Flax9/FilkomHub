<?php

namespace App\Modules\Facility\Database\Seeders;

use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\MaintenanceSchedule;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Models\RoomFacility;
use App\Modules\Facility\Models\RoomRule;
use App\Modules\Facility\Services\ClassScheduleSync;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Ruang contoh dari prototipe Tahap 4 (data sintetis). Idempoten: aman dijalankan tiap container start.
 * Booking dan perawatan contoh hanya dibuat bila tabelnya masih kosong.
 */
class FacilitySeeder extends Seeder
{
    /** [kode, nama, jenis, gedung, lantai, kapasitas, unit, perlu persetujuan, aktif, buka, tutup, durasi maks (jam), H-n, fasilitas, alasan nonaktif] */
    private const ROOMS = [
        ['F2.3', 'Ruang Kelas', 'Kelas', 'Gedung F', 2, 48, 'sarpras', false, true, '07:00', '21:00', 4, 0, ['Proyektor', 'AC', 'Papan tulis'], null],
        ['F4.8', 'Ruang Diskusi', 'Diskusi', 'Gedung F', 4, 10, 'sarpras', false, true, '07:00', '21:00', 3, 0, ['TV', 'AC'], null],
        ['A2.5', 'Ruang Seminar', 'Seminar', 'Gedung A', 2, 80, 'sarpras', true, true, '07:00', '21:00', 6, 1, ['Proyektor', 'Sound system', 'AC'], null],
        ['E3.2', 'Ruang Sidang', 'Sidang', 'Gedung E', 3, 16, 'sarpras', false, true, '07:00', '17:00', 3, 0, ['TV', 'AC', 'Kamera konferensi'], null],
        ['G1.4', 'Lab Pemrograman', 'Laboratorium', 'Gedung G', 1, 36, 'lab', true, true, '07:00', '17:00', 4, 2, ['PC', 'Proyektor', 'AC'], null],
        ['F1.1', 'Aula Gedung F', 'Aula', 'Gedung F', 1, 220, 'sarpras', true, true, '07:00', '22:00', 8, 2, ['Proyektor', 'Sound system', 'Panggung', 'AC'], null],
        ['C1.2', 'Ruang Kelas', 'Kelas', 'Gedung C', 1, 40, 'sarpras', false, false, '07:00', '21:00', 4, 0, ['Proyektor', 'AC'], 'Renovasi plafon'],
    ];

    public function run(): void
    {
        foreach (self::ROOMS as [$code, $name, $type, $building, $floor, $capacity, $unit, $approval, $active, $opens, $closes, $maxHours, $leadDays, $facilities, $reason]) {
            $room = Room::query()->updateOrCreate(['code' => $code], [
                'name' => $name, 'type' => $type, 'building' => $building, 'floor' => $floor,
                'capacity' => $capacity, 'unit' => $unit, 'requires_approval' => $approval,
                'is_active' => $active, 'inactive_reason' => $reason,
            ]);

            RoomRule::query()->updateOrCreate(['room_id' => $room->id], [
                'opens_at' => $opens, 'closes_at' => $closes,
                'max_duration_minutes' => $maxHours * 60, 'lead_days' => $leadDays,
            ]);

            foreach ($facilities as $facility) {
                RoomFacility::query()->firstOrCreate(['room_id' => $room->id, 'name' => $facility]);
            }
        }

        app(ClassScheduleSync::class)->sync();

        $this->seedSamples();
    }

    /** Contoh perawatan dan booking di sekitar hari ini, agar status di layar langsung bervariasi. */
    private function seedSamples(): void
    {
        $rooms = Room::query()->pluck('id', 'code');
        $today = CarbonImmutable::today();

        if (! MaintenanceSchedule::query()->exists()) {
            MaintenanceSchedule::query()->create([
                'room_id' => $rooms['F4.8'], 'starts_at' => $today->setTime(13, 0), 'ends_at' => $today->setTime(16, 0),
                'note' => 'Perbaikan AC', 'created_by' => 0,
            ]);
        }

        if (Booking::query()->exists()) {
            return;
        }

        // Pemilik booking contoh = akun demo dari UserSeeder (dibaca lewat Core, bukan modul lain).
        $owner = fn (string $nimNip) => (int) (User::query()->where('nim_nip', $nimNip)->value('id') ?? 0);
        $tomorrow = $today->addDay();
        $samples = [
            // [kode, ruang, pemilik (NIM/NIP), nama kegiatan, jenis, mulai, selesai, peserta, penanggung jawab, status]
            ['BK-DEMO-0001', 'E3.2', '198203152008121001', 'Sidang Skripsi: Rekomendasi Mata Kuliah', Booking::ACTIVITY_AKADEMIK, $today->setTime(9, 0), $today->setTime(11, 0), 6, 'Budi Santoso', Booking::STATUS_DISETUJUI],
            ['BK-DEMO-0002', 'F2.3', '225150200111001', 'Belajar kelompok Basis Data', Booking::ACTIVITY_AKADEMIK, $tomorrow->setTime(15, 0), $tomorrow->setTime(17, 0), 12, 'Rani Putri Lestari', Booking::STATUS_DISETUJUI],
            ['BK-DEMO-0003', 'A2.5', '225150700111014', 'Seminar Karier BEM', Booking::ACTIVITY_NON_AKADEMIK, $tomorrow->addDay()->setTime(13, 0), $tomorrow->addDay()->setTime(15, 30), 70, 'Arif Nugroho', Booking::STATUS_DIAJUKAN],
            // Dua pengajuan bentrok di G1.4 (unit Lab) untuk antrean admin: akademik ditandai prioritas (FAC-AC-14.3).
            ['BK-DEMO-0004', 'G1.4', '198203152008121001', 'Praktikum Pengganti Struktur Data', Booking::ACTIVITY_AKADEMIK, $today->addDays(4)->setTime(10, 0), $today->addDays(4)->setTime(12, 0), 32, 'Budi Santoso', Booking::STATUS_DIAJUKAN],
            ['BK-DEMO-0005', 'G1.4', '225150700111014', 'Pelatihan Git untuk Pengurus', Booking::ACTIVITY_NON_AKADEMIK, $today->addDays(4)->setTime(10, 0), $today->addDays(4)->setTime(12, 0), 25, 'Arif Nugroho', Booking::STATUS_DIAJUKAN],
        ];

        foreach ($samples as [$code, $room, $nimNip, $title, $activity, $start, $end, $participants, $pic, $status]) {
            Booking::query()->create([
                'code' => $code, 'room_id' => $rooms[$room], 'user_id' => $owner($nimNip), 'title' => $title,
                'activity_type' => $activity, 'starts_at' => $start, 'ends_at' => $end,
                'participants' => $participants, 'person_in_charge' => $pic, 'status' => $status,
            ]);
        }
    }
}
