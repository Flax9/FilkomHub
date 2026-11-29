<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penilaian "Membantu" / "Tidak membantu" atas rekomendasi jalur (ADV-AC-03.5, DEF-ADV-024).
 * Satu penilaian per mahasiswa per rekomendasi = (profil, semester berjalan, jalur); boleh diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor.recommendation_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedSmallInteger('semester');
            $table->string('path', 32);                 // kode jalur yang direkomendasikan
            $table->string('source', 16);               // ai | rule_only
            $table->string('model_version', 32)->nullable();
            $table->string('value', 16);                // membantu | tidak_membantu
            $table->timestamp('rated_at');
            $table->timestamps();
            $table->unique(['profile_id', 'semester', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor.recommendation_feedback');
    }
};
