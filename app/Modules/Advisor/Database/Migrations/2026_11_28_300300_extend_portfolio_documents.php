<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint C: unggah dan verifikasi portofolio (ADV-F-08).
 * Metadata berkas disimpan agar berkas bisa diunduh dengan nama aslinya, dan poin yang diusulkan
 * mahasiswa dipisah dari poin yang ditetapkan Staf ULT saat verifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advisor.portfolio_documents', function (Blueprint $table) {
            $table->string('original_name')->nullable()->after('file_path');
            $table->string('mime_type', 64)->nullable()->after('original_name');
            $table->unsignedInteger('file_size')->nullable()->after('mime_type'); // byte
            $table->unsignedSmallInteger('proposed_points')->nullable()->after('skm_points');
        });
    }

    public function down(): void
    {
        Schema::table('advisor.portfolio_documents', function (Blueprint $table) {
            $table->dropColumn(['original_name', 'mime_type', 'file_size', 'proposed_points']);
        });
    }
};
