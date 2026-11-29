<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perawatan berulang (FAC-F-14) disimpan sebagai satu baris per kejadian yang berbagi series_id,
 * sehingga pemeriksaan ketersediaan cukup membaca rentang waktu biasa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facility.maintenance_schedules', function (Blueprint $table) {
            $table->uuid('series_id')->nullable()->after('room_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('facility.maintenance_schedules', function (Blueprint $table) {
            $table->dropIndex(['series_id']);
            $table->dropColumn('series_id');
        });
    }
};
