<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unit kerja pengguna (mis. 'sarpras', 'lab'). Kosong untuk mahasiswa/dosen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('core.users', function (Blueprint $table) {
            $table->string('unit', 32)->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('core.users', function (Blueprint $table) {
            $table->dropColumn('unit');
        });
    }
};
