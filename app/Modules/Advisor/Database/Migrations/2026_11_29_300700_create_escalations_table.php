<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kasus eskalasi mahasiswa (ADV-F-07, ADV-UC-07, ADV-AC-10.1 s.d. 10.4; ERD Tahap 3 `escalations`).
 * Dibuat hanya setelah mahasiswa menyetujui pengiriman data (consented_at). Tipe dosen_pa: isu
 * strategis akademik ke Dosen PA; helpdesk: pengecualian administratif diteruskan sebagai tiket POR.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor.escalations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->index();
            $table->foreignId('profile_id')->nullable()->constrained('advisor.academic_profiles')->nullOnDelete();
            $table->unsignedBigInteger('lecturer_id')->nullable()->index(); // Dosen PA saat kasus dibuat
            $table->string('type', 16);                // dosen_pa | helpdesk
            $table->string('category', 120)->nullable(); // kategori tujuan POR (helpdesk)
            $table->string('topic', 120);
            $table->text('summary');                   // ringkasan kasus dari mahasiswa
            $table->json('data_snapshot');             // ringkasan data akademik yang disetujui untuk dikirim
            $table->string('status', 32);              // Diajukan | Dijawab | Diteruskan ke helpdesk
            $table->timestamp('consented_at');         // bukti persetujuan mahasiswa
            $table->text('response')->nullable();      // jawaban Dosen PA
            $table->unsignedBigInteger('responded_by')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor.escalations');
    }
};
