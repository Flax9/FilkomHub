<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tingkat notifikasi (Info/Penting) dan kunci idempotensi unik: event yang dikirim ulang
 * tidak menghasilkan notifikasi ganda (FAC-NF-11, POR-F-14).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal.notifications', function (Blueprint $table) {
            $table->string('level', 8)->default('Info')->after('source_module');
            $table->string('idempotency_key', 191)->nullable()->unique()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('portal.notifications', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['level', 'idempotency_key']);
        });
    }
};
