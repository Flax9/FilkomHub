<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint A modul Advisor: data akademik, kurikulum, regulasi, portofolio, Dosen PA, audit.
 *
 * Revisi terhadap ERD Phase 1 (Bagian E §7.5):
 * - courses (katalog MK + rumpun + prasyarat) dan course_histories (riwayat nilai per
 *   semester) ditambahkan karena ADV-F-02 dan ADV-F-12 membutuhkan riwayat mata kuliah dan
 *   IP semester, yang tidak ada di academic_profiles.
 * - portfolio_documents ditambah kategori, rumpun, tingkat, dan poin SKM.
 *
 * Kolom student_id / lecturer_id / actor_id merujuk core.users.id TANPA foreign key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor.curricula', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();          // mis. TIF-2020
            $table->string('prodi', 64);
            $table->string('name');
            $table->unsignedSmallInteger('min_credits');   // SKS minimal lulus, mis. 144
            $table->unsignedSmallInteger('min_skm');       // poin SKM minimal
            $table->unsignedTinyInteger('max_semesters');  // batas masa studi, mis. 14
            $table->timestamps();
        });

        Schema::create('advisor.courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained('advisor.curricula')->cascadeOnDelete();
            $table->string('code', 16);
            $table->string('name');
            $table->unsignedTinyInteger('credits');
            $table->unsignedTinyInteger('recommended_semester');
            $table->string('type', 8);      // wajib | pilihan
            $table->string('cluster', 32);  // rumpun, lihat App\Modules\Advisor\Services\Domain\Cluster
            $table->jsonb('prerequisites')->default('[]'); // daftar kode MK prasyarat
            $table->timestamps();

            $table->unique(['curriculum_id', 'code']);
        });

        // Salinan baca-saja hasil sinkron sistem akademik (ADV-F-02, ADV-NF-04).
        Schema::create('advisor.academic_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->unique();
            $table->string('nim', 32)->unique();
            $table->string('prodi', 64);
            $table->unsignedSmallInteger('angkatan');
            $table->foreignId('curriculum_id')->constrained('advisor.curricula');
            $table->unsignedTinyInteger('current_semester');
            $table->decimal('ipk', 3, 2)->default(0);
            $table->unsignedSmallInteger('credits_passed')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('advisor.course_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->string('course_code', 16);
            $table->string('course_name');
            $table->unsignedTinyInteger('credits');
            $table->unsignedTinyInteger('semester_taken');
            $table->string('grade', 2)->nullable();
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->boolean('passed')->default(false);
            $table->timestamps();

            $table->index(['profile_id', 'semester_taken']);
        });

        // Parameter regulasi berversi tanggal (ADV-F-13, ADV-AC-07.1, ADV-AC-07.2).
        Schema::create('advisor.regulation_params', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64);
            $table->jsonb('value');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['key', 'effective_from']);
        });

        Schema::create('advisor.portfolio_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->string('category', 32);       // sertifikat | prestasi | workshop_seminar | organisasi
            $table->string('title');
            $table->string('cluster', 32)->nullable();
            $table->string('level', 16)->nullable(); // lokal | nasional | internasional
            $table->unsignedSmallInteger('skm_points')->default(0);
            $table->string('file_path')->nullable();
            $table->string('status', 16)->default('Menunggu'); // Menunggu | Terverifikasi | Ditolak
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'status']);
        });

        Schema::create('advisor.advisor_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->unique();
            $table->unsignedBigInteger('lecturer_id')->index();
            $table->timestamps();
        });

        // Audit trail hanya-tambah (ADV-F-09, ADV-NF-06).
        Schema::create('advisor.audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 64);
            $table->string('object_type', 64);
            $table->unsignedBigInteger('object_id')->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['object_type', 'object_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor.audit_logs');
        Schema::dropIfExists('advisor.advisor_assignments');
        Schema::dropIfExists('advisor.portfolio_documents');
        Schema::dropIfExists('advisor.regulation_params');
        Schema::dropIfExists('advisor.course_histories');
        Schema::dropIfExists('advisor.academic_profiles');
        Schema::dropIfExists('advisor.courses');
        Schema::dropIfExists('advisor.curricula');
    }
};
