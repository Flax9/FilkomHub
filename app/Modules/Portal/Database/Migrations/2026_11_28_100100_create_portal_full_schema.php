<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema lengkap modul Portal (schema `portal`).
 * Seluruh foreign key hanya menunjuk tabel di dalam schema `portal`.
 * Rujukan ke pengguna (`core.users.id`) disimpan sebagai unsignedBigInteger biasa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portal.notifications', function (Blueprint $table) {
            $table->string('level', 16)->default('Info')->after('url');
            $table->string('category', 64)->nullable()->after('level');
            $table->string('idempotency_key', 128)->nullable()->unique()->after('category');
        });

        Schema::create('portal.publishers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('publisher_type', 24); // humas | kaprodi | unit | lolso
            $table->string('organization_name', 128)->nullable();
            $table->string('scope_type', 24)->default('all'); // all | prodi | department
            $table->string('scope_value', 128)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('portal.announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->constrained('portal.publishers')->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('category', 32); // Akademik | Keuangan | Umum | Kegiatan LO/LSO
            $table->boolean('is_mandatory')->default(false);
            $table->string('status', 32)->default('Terbit'); // Draf | Menunggu Persetujuan | Terjadwal | Terbit | Ditolak | Kedaluwarsa
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('attachment_path', 512)->nullable();
            $table->string('attachment_name', 255)->nullable();
            $table->string('attachment_mime', 64)->nullable();
            $table->unsignedInteger('attachment_size')->nullable();
            $table->unsignedInteger('estimated_recipients')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->date('expires_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });

        Schema::create('portal.announcement_audiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('portal.announcements')->cascadeOnDelete();
            $table->string('prodi', 64)->default('Semua');
            $table->string('angkatan', 16)->default('Semua');
            $table->string('role', 32)->default('Semua'); // Mahasiswa | Dosen & tendik | Semua
            $table->timestamps();
        });

        Schema::create('portal.announcement_reads', function (Blueprint $table) {
            $table->foreignId('announcement_id')->constrained('portal.announcements')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->timestamp('read_at')->useCurrent();

            $table->primary(['announcement_id', 'user_id']);
        });

        Schema::create('portal.events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('created_by')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category', 32); // Akademik | Seminar | LO/LSO | Libur
            $table->string('location', 255)->nullable();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at');
            $table->boolean('is_all_day')->default(false);
            $table->string('status', 24)->default('Aktif'); // Aktif | Dibatalkan
            $table->timestamps();
        });

        Schema::create('portal.event_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('portal.events')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
        });

        Schema::create('portal.notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('category', 64);
            $table->boolean('in_app')->default(true);
            $table->boolean('email')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'category']);
        });

        Schema::create('portal.notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('portal.notifications')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('channel', 16); // in_app | email
            $table->string('status', 16)->default('antre'); // antre | terkirim | gagal
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['notification_id', 'channel']);
        });

        Schema::create('portal.service_units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name', 128);
            $table->string('department_prodi', 64)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('portal.service_unit_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_unit_id')->constrained('portal.service_units')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->boolean('is_coordinator')->default(false);
            $table->timestamps();

            $table->unique(['service_unit_id', 'user_id']);
        });

        Schema::create('portal.ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 48)->unique();
            $table->string('name', 128);
            $table->string('redirect_url', 255)->nullable();
            $table->string('redirect_label', 128)->nullable();
            $table->boolean('route_by_prodi')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('portal.routing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('portal.ticket_categories')->cascadeOnDelete();
            $table->foreignId('service_unit_id')->nullable()->constrained('portal.service_units')->nullOnDelete();
            $table->string('prodi', 64)->nullable();
            $table->unsignedSmallInteger('sla_business_days')->default(2);
            $table->unsignedSmallInteger('sla_hours')->default(48);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('portal.tickets', function (Blueprint $table) {
            $table->string('ticket_number', 24)->nullable()->unique()->after('id');
            $table->foreignId('category_id')->nullable()->after('source_module')->constrained('portal.ticket_categories')->nullOnDelete();
            $table->foreignId('service_unit_id')->nullable()->after('category_id')->constrained('portal.service_units')->nullOnDelete();
            $table->timestamp('sla_due_at')->nullable()->index()->after('status');
            $table->timestamp('sla_breached_at')->nullable()->after('sla_due_at');
            $table->timestamp('first_responded_at')->nullable()->after('sla_breached_at');
            $table->timestamp('resolved_at')->nullable()->after('first_responded_at');
            $table->timestamp('reopened_until')->nullable()->after('resolved_at');
            $table->string('advisor_case_ref', 64)->nullable()->after('reopened_until');

            $table->index('service_unit_id');
        });

        Schema::create('portal.ticket_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('portal.tickets')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->text('body');
            $table->boolean('is_staff')->default(false);
            $table->timestamps();

            $table->index('ticket_id');
        });

        Schema::create('portal.ticket_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('portal.tickets')->cascadeOnDelete();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('action', 32); // created | status_changed | unit_moved | triaged | reopened | sla_breached | rated
            $table->string('status', 16);
            $table->foreignId('from_unit_id')->nullable()->constrained('portal.service_units')->nullOnDelete();
            $table->foreignId('to_unit_id')->nullable()->constrained('portal.service_units')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('occurred_at')->useCurrent();

            $table->index('ticket_id');
        });

        Schema::create('portal.ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('portal.tickets')->cascadeOnDelete();
            $table->unsignedBigInteger('uploaded_by');
            $table->string('disk', 32)->default('local');
            $table->string('path', 512);
            $table->string('original_name', 255);
            $table->string('mime_type', 64);
            $table->unsignedInteger('size_bytes');
            $table->timestamps();

            $table->index('ticket_id');
        });

        Schema::create('portal.ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->unique()->constrained('portal.tickets')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('score');
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('portal.faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('portal.ticket_categories')->nullOnDelete();
            $table->foreignId('service_unit_id')->nullable()->constrained('portal.service_units')->nullOnDelete();
            $table->text('question');
            $table->text('answer');
            $table->text('keywords')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('portal.chatbot_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->text('question');
            $table->foreignId('matched_faq_id')->nullable()->constrained('portal.faqs')->nullOnDelete();
            $table->boolean('helpful')->nullable();
            $table->foreignId('converted_to_ticket_id')->nullable()->constrained('portal.tickets')->nullOnDelete();
            $table->boolean('is_resolved_as_faq')->default(false);
            $table->timestamps();
        });

        Schema::create('portal.audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('action', 64);
            $table->string('object_type', 64);
            $table->string('object_id', 64);
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal.audit_logs');
        Schema::dropIfExists('portal.chatbot_logs');
        Schema::dropIfExists('portal.faqs');
        Schema::dropIfExists('portal.ratings');
        Schema::dropIfExists('portal.ticket_attachments');
        Schema::dropIfExists('portal.ticket_histories');
        Schema::dropIfExists('portal.ticket_comments');

        Schema::table('portal.tickets', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['service_unit_id']);
            $table->dropIndex(['service_unit_id']);
            $table->dropIndex(['sla_due_at']);
            $table->dropUnique(['ticket_number']);
            $table->dropColumn([
                'ticket_number',
                'category_id',
                'service_unit_id',
                'sla_due_at',
                'sla_breached_at',
                'first_responded_at',
                'resolved_at',
                'reopened_until',
                'advisor_case_ref',
            ]);
        });

        Schema::dropIfExists('portal.routing_rules');
        Schema::dropIfExists('portal.ticket_categories');
        Schema::dropIfExists('portal.service_unit_members');
        Schema::dropIfExists('portal.service_units');
        Schema::dropIfExists('portal.notification_deliveries');
        Schema::dropIfExists('portal.notification_preferences');
        Schema::dropIfExists('portal.event_reminders');
        Schema::dropIfExists('portal.events');
        Schema::dropIfExists('portal.announcement_reads');
        Schema::dropIfExists('portal.announcement_audiences');
        Schema::dropIfExists('portal.announcements');
        Schema::dropIfExists('portal.publishers');

        Schema::table('portal.notifications', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['level', 'category', 'idempotency_key']);
        });
    }
};
