<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Schema advisor. student_id merujuk core.users.id tanpa foreign key lintas schema.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advisor.study_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->index();
            $table->string('semester', 16); // mis. 2026/2027 Ganjil
            $table->string('status', 16)->default('Draf'); // Draf | Diajukan | Disetujui | Perlu revisi
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor.study_plans');
    }
};
