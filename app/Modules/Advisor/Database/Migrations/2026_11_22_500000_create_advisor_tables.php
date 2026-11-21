<?php

use App\Shared\Database\ModuleSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Schema advisor (Bagian E §7.5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor.curricula', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('prodi');
            $table->unsignedSmallInteger('sks_lulus_min');
            $table->unsignedSmallInteger('skm_min')->default(0)->comment('syarat satuan kredit mahasiswa');
            $table->timestampsTz();
        });

        Schema::create('advisor.academic_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique()->comment('REF auth.users');
            $table->foreignId('curriculum_id')->constrained('advisor.curricula');
            $table->decimal('ipk', 3, 2);
            $table->unsignedSmallInteger('sks_lulus');
            $table->unsignedTinyInteger('semester');
            $table->unsignedSmallInteger('skm')->default(0);
            $table->timestampTz('synced_at')->comment('ADV-NF-04: ditampilkan bila sistem akademik tidak tersedia');
        });

        Schema::create('advisor.regulation_params', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100);
            $table->jsonb('nilai');
            $table->date('berlaku_mulai');
            $table->date('berlaku_sampai')->nullable();
            $table->timestampsTz();
            $table->index(['kunci', 'berlaku_mulai']);
        });

        Schema::create('advisor.study_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->string('semester', 20);
            $table->string('status', 20)->default('Draf');
            $table->unsignedSmallInteger('total_sks')->default(0);
            $table->timestampTz('autosaved_at')->nullable()->comment('draf disimpan otomatis <= 10 detik');
            $table->timestampsTz();
            $table->unique(['profile_id', 'semester']);
        });
        ModuleSchema::check('advisor.study_plans', 'status', ['Draf', 'Diajukan', 'Disetujui', 'Perlu revisi']);

        Schema::create('advisor.study_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_plan_id')->constrained('advisor.study_plans')->cascadeOnDelete();
            $table->string('kode_mk', 20);
            $table->string('nama_mk')->nullable();
            $table->unsignedTinyInteger('sks');
            $table->unique(['study_plan_id', 'kode_mk']);
        });

        Schema::create('advisor.recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->foreignId('study_plan_id')->nullable()->constrained('advisor.study_plans')->nullOnDelete();
            $table->foreignId('regulation_param_id')->nullable()->constrained('advisor.regulation_params')->nullOnDelete();
            $table->string('jenis', 30)->comment('mata_kuliah | skill_gap | karier');
            $table->text('rasionalisasi');
            $table->jsonb('data_dasar')->nullable();
            $table->decimal('keyakinan', 3, 2);
            $table->string('metode', 10)->comment('ai | aturan');
            $table->timestampsTz();
        });

        Schema::create('advisor.portfolio_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->string('jenis', 50);
            $table->string('file_path');
            $table->string('status', 20)->default('Menunggu');
            $table->text('alasan_tolak')->nullable();
            $table->unsignedBigInteger('verifier_user_id')->nullable()->comment('REF auth.users');
            $table->timestampsTz();
        });
        ModuleSchema::check('advisor.portfolio_documents', 'status', ['Menunggu', 'Terverifikasi', 'Ditolak']);

        Schema::create('advisor.escalations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->string('tipe', 20)->comment('dosen_pa | tiket');
            $table->text('ringkasan');
            $table->string('status', 30)->default('Menunggu jawaban');
            $table->timestampTz('disetujui_mahasiswa_at')->comment('bukti persetujuan eksplisit (ADV-F-07)');
            $table->string('portal_ticket_ref', 20)->nullable()->comment('REF portal.tickets.nomor');
            $table->text('jawaban')->nullable();
            $table->timestampsTz();
        });
        ModuleSchema::check('advisor.escalations', 'tipe', ['dosen_pa', 'tiket']);
        ModuleSchema::check('advisor.escalations', 'status', ['Menunggu jawaban', 'Dijawab']);

        Schema::create('advisor.early_warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->string('jenis', 30)->comment('ips_rendah | sks_tertinggal | masa_studi');
            $table->timestampTz('diterbitkan_at')->useCurrent();
            $table->index(['profile_id', 'jenis']);
        });

        Schema::create('advisor.advisor_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->unique()->constrained('advisor.academic_profiles')->cascadeOnDelete();
            $table->unsignedBigInteger('dosen_user_id')->comment('REF auth.users');
            $table->index('dosen_user_id');
        });

        ModuleSchema::createAuditLogs('advisor');
    }

    public function down(): void
    {
        foreach ([
            'audit_logs', 'advisor_assignments', 'early_warnings', 'escalations', 'portfolio_documents',
            'recommendations', 'study_plan_items', 'study_plans', 'regulation_params', 'academic_profiles', 'curricula',
        ] as $table) {
            Schema::dropIfExists("advisor.{$table}");
        }
    }
};
