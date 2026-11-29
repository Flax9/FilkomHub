<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan desain KD-01 (docs/fac/rencana-phase2-FAC.md): mengikuti FAC-AC-14.3, beberapa pengajuan
 * (Diajukan) pada ruang perlu persetujuan boleh saling bentrok dan bersaing di antrean admin.
 * Pengaman database kini hanya untuk status Disetujui, sehingga tetap nol double booking (FAC-NF-07).
 * Menyimpang dari ERD 7.4 yang memasang constraint untuk Diajukan dan Disetujui.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE facility.bookings DROP CONSTRAINT IF EXISTS bookings_no_overlap');
        DB::statement(<<<'SQL'
            ALTER TABLE facility.bookings
            ADD CONSTRAINT bookings_no_overlap
            EXCLUDE USING gist (room_id WITH =, tsrange(starts_at, ends_at, '[)') WITH &&)
            WHERE (status = 'Disetujui')
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE facility.bookings DROP CONSTRAINT IF EXISTS bookings_no_overlap');
        DB::statement(<<<'SQL'
            ALTER TABLE facility.bookings
            ADD CONSTRAINT bookings_no_overlap
            EXCLUDE USING gist (room_id WITH =, tsrange(starts_at, ends_at, '[)') WITH &&)
            WHERE (status IN ('Diajukan', 'Disetujui'))
        SQL);
    }
};
