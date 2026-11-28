<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Schema facility. Tabel booking, aturan ruang, dan laporan kerusakan ditambahkan
 * oleh tim FAC di migrasi berikutnya (folder ini).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility.rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique(); // kode ruang FILKOM, mis. F2.3
            $table->string('name');
            $table->string('building', 32);
            $table->unsignedSmallInteger('floor');
            $table->unsignedSmallInteger('capacity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facility.rooms');
    }
};
