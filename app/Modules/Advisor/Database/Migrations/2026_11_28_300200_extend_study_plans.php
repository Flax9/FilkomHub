<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint B: rencana studi dengan item, pengajuan, dan tinjauan Dosen PA
 * (ADV-F-04, ADV-NF-04, ADV-AC-05.2, ADV-AC-08.1, ADV-AC-09.3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advisor.study_plans', function (Blueprint $table) {
            $table->unsignedTinyInteger('target_semester')->nullable()->after('semester');
            $table->timestamp('draft_saved_at')->nullable();   // penanda autosave (ADV-AC-08.1)
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable(); // Dosen PA (core.users.id, tanpa FK)
            $table->timestamp('reviewed_at')->nullable();
            $table->text('lecturer_note')->nullable();
        });

        Schema::create('advisor.study_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_plan_id')->constrained('advisor.study_plans')->cascadeOnDelete();
            $table->string('course_code', 16);
            $table->timestamps();

            $table->unique(['study_plan_id', 'course_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advisor.study_plan_items');

        Schema::table('advisor.study_plans', function (Blueprint $table) {
            $table->dropColumn(['target_semester', 'draft_saved_at', 'submitted_at', 'reviewed_by', 'reviewed_at', 'lecturer_note']);
        });
    }
};
