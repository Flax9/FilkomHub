<?php

namespace App\Modules\Facility\Database\Seeders;

use App\Modules\Auth\Contracts\IdentityContract;
use App\Shared\Akademik\AkademikAdapter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Katalog ruang FILKOM (data contoh dari prototipe Tahap 4). */
final class FacilitySeeder extends Seeder
{
    /** kode, nama, jenis, gedung, kapasitas, unit, fasilitas, buka, tutup, maks jam, H-n, perlu persetujuan, aktif/alasan */
    private const ROOMS = [
        ['F2.3', 'Ruang Kelas F2.3', 'Kelas', 'Gedung F', 48, 'SARPRAS', ['Proyektor', 'AC', 'Papan tulis'], '07:00', '21:00', 4, 0, false, null],
        ['F4.8', 'Ruang Diskusi F4.8', 'Diskusi', 'Gedung F', 10, 'SARPRAS', ['TV', 'AC'], '07:00', '21:00', 3, 0, false, null],
        ['A2.5', 'Ruang Seminar A2.5', 'Seminar', 'Gedung A', 80, 'SARPRAS', ['Proyektor', 'Sound system', 'AC'], '07:00', '21:00', 6, 1, true, null],
        ['E3.2', 'Ruang Sidang E3.2', 'Sidang', 'Gedung E', 16, 'SARPRAS', ['TV', 'AC', 'Kamera konferensi'], '07:00', '17:00', 3, 0, false, null],
        ['G1.4', 'Lab Pemrograman G1.4', 'Laboratorium', 'Gedung G', 36, 'LAB', ['PC', 'Proyektor', 'AC'], '07:00', '17:00', 4, 2, true, null],
        ['F1.1', 'Aula Gedung F', 'Aula', 'Gedung F', 220, 'SARPRAS', ['Proyektor', 'Sound system', 'Panggung', 'AC'], '07:00', '22:00', 8, 2, true, null],
        ['C1.2', 'Ruang Kelas C1.2', 'Kelas', 'Gedung C', 40, 'SARPRAS', ['Proyektor', 'AC'], '07:00', '21:00', 4, 0, false, 'Renovasi plafon sampai 30 Nov 2026'],
    ];

    public function run(IdentityContract $identity, AkademikAdapter $akademik): void
    {
        $db = DB::connection('facility');

        foreach (self::ROOMS as [$kode, $nama, $jenis, $gedung, $kap, $unit, $fas, $buka, $tutup, $maks, $lead, $approval, $nonaktif]) {
            $db->table('rooms')->updateOrInsert(['kode' => $kode], [
                'nama' => $nama, 'jenis' => $jenis, 'gedung' => $gedung, 'kapasitas' => $kap,
                'unit_pengelola_id' => $identity->unitId($unit),
                'perlu_persetujuan' => $approval, 'aktif' => $nonaktif === null, 'alasan_nonaktif' => $nonaktif,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $roomId = $db->table('rooms')->where('kode', $kode)->value('id');

            $db->table('room_rules')->updateOrInsert(['room_id' => $roomId], [
                'jam_buka' => $buka, 'jam_tutup' => $tutup, 'durasi_maks_menit' => $maks * 60,
                'batas_ajuan_hari' => $lead, 'prioritas_akademik' => true,
            ]);

            foreach ($fas as $f) {
                $db->table('room_facilities')->updateOrInsert(['room_id' => $roomId, 'nama' => $f]);
            }
        }

        // Salinan jadwal kuliah dari sistem akademik (dummy). Sinkron berkala tiap jam
        // dikerjakan bersama fitur FAC; seeder hanya mengisi data awal.
        $rooms = $db->table('rooms')->pluck('id', 'kode');
        $db->table('class_schedules')->delete();
        foreach ($akademik->classSchedules() as $c) {
            $db->table('class_schedules')->insert([
                'room_id' => $rooms[$c['ruang']], 'hari' => $c['hari'], 'mulai' => $c['mulai'], 'selesai' => $c['selesai'],
                'mata_kuliah' => $c['mata_kuliah'], 'semester' => $c['semester'], 'synced_at' => now(),
            ]);
        }
    }
}
