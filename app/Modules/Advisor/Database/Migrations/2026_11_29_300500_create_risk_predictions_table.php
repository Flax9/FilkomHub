<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * C-3 T8: prediksi risiko studi Model A (model + aturan konsistensi label), batch setelah sinkron.
 * Upsert per (profil, semester) agar tabel tidak tumbuh setiap hari. student_id tanpa FK lintas schema.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor.risk_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedTinyInteger('semester');          // semester berjalan saat prediksi
            $table->string('source', 16);                      // ai | rule_only
            $table->string('model_version', 32)->nullable();   // null pada rule_only
            $table->string('level', 16);                       // rendah | sedang | tinggi (setelah aturan konsistensi)
            $table->jsonb('probabilities')->nullable();        // setelah aturan konsistensi; null pada rule_only
            $table->jsonb('decision_path');                    // jalur pohon (ai) atau kondisi aturan (rule_only)
            $table->jsonb('adjustment')->nullable();           // penyesuaian aturan konsistensi label
            $table->jsonb('warnings');                         // fitur di luar rentang data latih
            $table->jsonb('features');                         // snapshot fitur Model A
            $table->jsonb('context');                          // konteks aturan konsistensi
            $table->string('fallback_code', 32)->nullable();   // kode aman ditampilkan (kalimat ramah)
            $table->text('fallback_detail')->nullable();       // detail teknis, TIDAK ditampilkan
            $table->timestamp('predicted_at');
            $table->timestamps();

            $table->unique(['profile_id', 'semester']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor.risk_predictions');
    }
};
