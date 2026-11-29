<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint C bagian 2: early warning akademik (ADV-F-12, ADV-AC-11.1 s.d. 11.4).
 * Satu baris per (profil, jenis, semester). student_id merujuk core.users.id tanpa foreign key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor.early_warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->unsignedBigInteger('student_id')->index();
            $table->string('type', 32);              // ip_rendah | sks_tertinggal | masa_studi
            $table->unsignedTinyInteger('semester'); // semester berjalan saat terdeteksi
            $table->string('status', 16)->default('Aktif'); // Aktif | Selesai
            $table->jsonb('details');                // data dasar: nilai, ambang, versi ambang, waktu sinkron
            $table->timestamp('detected_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'type', 'semester']);
            $table->index(['profile_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor.early_warnings');
    }
};
