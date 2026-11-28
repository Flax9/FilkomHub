<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adaptasi penuh HaloFILKOM: pengelompokan topik bantuan pada kategori,
 * field wajib jenis layanan, dan program studi pelapor pada tiket.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal.ticket_categories', function (Blueprint $table) {
            $table->string('group_name', 64)->nullable()->after('name');
        });

        Schema::table('portal.tickets', function (Blueprint $table) {
            $table->string('service_type', 48)->nullable()->after('service_unit_id');
            $table->string('requester_prodi', 64)->nullable()->after('service_type');
        });
    }

    public function down(): void
    {
        Schema::table('portal.tickets', function (Blueprint $table) {
            $table->dropColumn(['service_type', 'requester_prodi']);
        });

        Schema::table('portal.ticket_categories', function (Blueprint $table) {
            $table->dropColumn('group_name');
        });
    }
};
