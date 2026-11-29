<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda pengingat 1 jam sebelum mulai sudah dikirim (FAC-F-19). Direset saat waktu booking diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facility.bookings', function (Blueprint $table) {
            $table->timestamp('reminder_sent_at')->nullable()->after('rejection_reason');
            $table->index(['status', 'reminder_sent_at', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::table('facility.bookings', function (Blueprint $table) {
            $table->dropIndex(['status', 'reminder_sent_at', 'starts_at']);
            $table->dropColumn('reminder_sent_at');
        });
    }
};
