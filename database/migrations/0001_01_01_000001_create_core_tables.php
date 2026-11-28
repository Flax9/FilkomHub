<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel schema core: peran, pengguna (tanpa kata sandi, login lewat SSO), dan job gagal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('core.roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 64);
            $table->timestamps();
        });

        Schema::create('core.users', function (Blueprint $table) {
            $table->id();
            $table->string('nim_nip', 32)->unique(); // NIM mahasiswa atau NIP dosen/tendik
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role', 32);
            $table->timestamps();

            // Foreign key boleh selama masih di dalam schema yang sama.
            $table->foreign('role')->references('code')->on('core.roles')->cascadeOnUpdate();
        });

        Schema::create('core.failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('core.failed_jobs');
        Schema::dropIfExists('core.users');
        Schema::dropIfExists('core.roles');
    }
};
