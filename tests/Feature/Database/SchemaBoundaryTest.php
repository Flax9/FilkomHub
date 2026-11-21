<?php

use App\Modules\Facility\Database\Seeders\FacilitySeeder;
use Illuminate\Support\Facades\DB;

/*
| Aturan basis data Bagian D yang ditegakkan oleh PostgreSQL, bukan oleh kode:
| batas schema per role modul (PLT-NF-09), audit append-only (PLT-NF-06),
| dan exclusion constraint anti double booking (FAC-NF-07).
*/

it('role modul tidak bisa membaca schema modul lain (PLT-NF-09)', function () {
    expectQueryFails('portal', fn ($db) => $db->table('auth.users')->count());
    expectQueryFails('facility', fn ($db) => $db->table('advisor.academic_profiles')->count());
    expectQueryFails('advisor', fn ($db) => $db->table('portal.tickets')->count());
});

it('role modul dapat membaca dan menulis schema miliknya', function () {
    DB::connection('portal')->table('service_units')->insert(['kode' => 'LAY-99', 'nama' => 'Uji']);
    expect(DB::connection('portal')->table('service_units')->where('kode', 'LAY-99')->exists())->toBeTrue();
});

it('audit_logs hanya bisa ditambah, tidak bisa diubah atau dihapus (PLT-NF-06)', function () {
    DB::connection('facility')->table('audit_logs')->insert(['aksi' => 'uji', 'objek' => 'x', 'created_at' => now()]);

    expectQueryFails('facility', fn ($db) => $db->table('audit_logs')->update(['aksi' => 'diubah']));
    expectQueryFails('facility', fn ($db) => $db->table('audit_logs')->delete());
});

describe('exclusion constraint booking (FAC-NF-07)', function () {
    beforeEach(function () {
        seedAuth();
        $this->seed(FacilitySeeder::class);
        $this->roomId = DB::connection('facility')->table('rooms')->where('kode', 'A2.5')->value('id');
    });

    $book = function (int $roomId, string $nomor, string $mulai, string $selesai, string $status = 'Diajukan'): void {
        DB::connection('facility')->table('bookings')->insert([
            'nomor' => $nomor, 'room_id' => $roomId, 'pemesan_user_id' => 1,
            'nama_kegiatan' => 'Uji', 'jenis_kegiatan' => 'Non-akademik',
            'mulai' => "2026-11-25 {$mulai}:00+07", 'selesai' => "2026-11-25 {$selesai}:00+07",
            'jumlah_peserta' => 10, 'penanggung_jawab' => 'Uji', 'status' => $status,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    };

    it('menolak dua booking aktif yang beririsan di ruang yang sama', function () use ($book) {
        $book($this->roomId, 'BK-T-1', '13:00', '15:30');

        expectQueryFails('facility', fn () => $book($this->roomId, 'BK-T-2', '14:00', '16:00', 'Disetujui'));
    });

    it('mengizinkan booking yang bersambung', function () use ($book) {
        $book($this->roomId, 'BK-T-1', '13:00', '15:00');
        $book($this->roomId, 'BK-T-2', '15:00', '16:00');

        expect(DB::connection('facility')->table('bookings')->count())->toBe(2);
    });

    it('slot booking yang ditolak atau dibatalkan dapat dipakai lagi', function () use ($book) {
        $book($this->roomId, 'BK-T-1', '13:00', '15:00', 'Dibatalkan');
        $book($this->roomId, 'BK-T-2', '13:00', '15:00', 'Ditolak');
        $book($this->roomId, 'BK-T-3', '13:00', '15:00');

        expect(DB::connection('facility')->table('bookings')->count())->toBe(3);
    });
});
