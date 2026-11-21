<?php

use App\Shared\Database\ModuleSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Schema notifikasi (Bagian E §7.2). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi.deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('notification_ref')->comment('REF portal.notifications');
            $table->unsignedBigInteger('recipient_user_id')->comment('REF auth.users');
            $table->string('channel', 20);
            $table->string('status', 20);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'created_at']);
            $table->index('notification_ref');
        });
        ModuleSchema::check('notifikasi.deliveries', 'status', ['antre', 'terkirim', 'gagal']);
        ModuleSchema::check('notifikasi.deliveries', 'channel', ['email']);

        // Job antrean yang gagal (config queue.failed.table = notifikasi.failed_jobs).
        Schema::create('notifikasi.failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestampTz('failed_at')->useCurrent();
        });

        ModuleSchema::createAuditLogs('notifikasi');
    }

    public function down(): void
    {
        foreach (['audit_logs', 'failed_jobs', 'deliveries'] as $table) {
            Schema::dropIfExists("notifikasi.{$table}");
        }
    }
};
