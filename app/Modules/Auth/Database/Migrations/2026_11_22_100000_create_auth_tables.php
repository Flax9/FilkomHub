<?php

use App\Shared\Database\ModuleSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Schema auth (Bagian E §7.1). Tanpa kolom kata sandi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth.users', function (Blueprint $table) {
            $table->id();
            $table->string('nim_nip', 30)->unique();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('prodi')->nullable();
            $table->smallInteger('angkatan')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestampsTz();
        });

        Schema::create('auth.roles', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama');
        });

        Schema::create('auth.units', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->string('jenis', 30)->comment('layanan | fasilitas | akademik');
        });

        Schema::create('auth.user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('auth.users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('auth.roles')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('auth.units')->nullOnDelete();
            $table->unique(['user_id', 'role_id', 'unit_id']);
        });

        Schema::create('auth.sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('auth.users')->cascadeOnDelete();
            $table->string('session_id', 64)->unique()->comment('sha256 dari ID sesi Laravel');
            $table->timestampTz('last_activity');
            $table->timestampTz('expires_at');
        });

        ModuleSchema::createAuditLogs('auth');
    }

    public function down(): void
    {
        foreach (['audit_logs', 'sessions', 'user_roles', 'units', 'roles', 'users'] as $table) {
            Schema::dropIfExists("auth.{$table}");
        }
    }
};
