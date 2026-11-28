<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Schema portal. user_id/student_id merujuk core.users.id TANPA foreign key
 * (tidak boleh ada relasi lintas schema).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal.notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('source_module', 16); // facility | advisor | portal
            $table->string('title');
            $table->text('message');
            $table->string('url', 2048)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });

        Schema::create('portal.tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->index();
            $table->string('source_module', 16)->default('portal'); // 'advisor' bila dari eskalasi
            $table->string('topic');
            $table->text('description');
            $table->string('status', 16)->default('Diajukan'); // Diajukan | Diproses | Selesai
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal.tickets');
        Schema::dropIfExists('portal.notifications');
    }
};
