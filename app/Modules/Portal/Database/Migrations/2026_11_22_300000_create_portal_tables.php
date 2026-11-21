<?php

use App\Shared\Database\ModuleSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Schema portal (Bagian E §7.3). Kolom *_user_id adalah REF ke auth.users
 * tanpa foreign key lintas schema; datanya dibaca lewat IdentityContract.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- Pengumuman ----------
        Schema::create('portal.publishers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique()->comment('REF auth.users');
            $table->string('lingkup')->comment('fakultas | prodi:<nama> | lolso:<organisasi>');
            $table->boolean('perlu_persetujuan_humas')->default(false)->comment('true untuk akun LO/LSO (POR-F-04)');
            $table->timestampsTz();
        });

        Schema::create('portal.announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->constrained('portal.publishers');
            $table->string('judul');
            $table->text('isi');
            $table->string('kategori', 50);
            $table->boolean('wajib')->default(false);
            $table->string('status', 30)->default('Draf');
            $table->string('lampiran_path')->nullable()->comment('PDF/JPG/PNG <= 10 MB');
            $table->timestampTz('publish_at')->nullable();
            $table->timestampTz('expire_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'publish_at']);
        });
        ModuleSchema::check('portal.announcements', 'status', ['Draf', 'Menunggu persetujuan', 'Terjadwal', 'Terbit', 'Ditolak', 'Kedaluwarsa']);
        DB::statement('CREATE INDEX portal_announcements_judul_trgm ON portal.announcements USING gin (judul gin_trgm_ops)');

        Schema::create('portal.announcement_audiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('portal.announcements')->cascadeOnDelete();
            $table->string('prodi')->nullable()->comment('null = semua prodi');
            $table->smallInteger('angkatan')->nullable()->comment('null = semua angkatan');
            $table->string('peran', 40)->nullable()->comment('null = semua peran');
        });

        Schema::create('portal.announcement_reads', function (Blueprint $table) {
            $table->foreignId('announcement_id')->constrained('portal.announcements')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->comment('REF auth.users');
            $table->timestampTz('read_at')->useCurrent();
            $table->primary(['announcement_id', 'user_id']);
        });

        Schema::create('portal.events', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('jenis', 30);
            $table->timestampTz('mulai');
            $table->timestampTz('selesai');
            $table->string('status', 20)->default('Aktif');
            $table->unsignedBigInteger('dibuat_oleh')->nullable()->comment('REF auth.users');
            $table->timestampsTz();
            $table->index('mulai');
        });
        ModuleSchema::check('portal.events', 'jenis', ['Akademik', 'Seminar', 'LO/LSO', 'Libur']);
        ModuleSchema::check('portal.events', 'status', ['Aktif', 'Dibatalkan']);

        // ---------- Notifikasi terpadu ----------
        Schema::create('portal.notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recipient_user_id')->comment('REF auth.users');
            $table->string('sumber', 20);
            $table->string('judul');
            $table->text('isi');
            $table->string('tingkat', 10);
            $table->string('tautan', 500)->nullable();
            $table->string('idempotency_key', 191)->unique()->comment('PLT-NF-10');
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();
            $table->index(['recipient_user_id', 'read_at']);
        });
        ModuleSchema::check('portal.notifications', 'sumber', ['Portal', 'Facility', 'Advisor']);
        ModuleSchema::check('portal.notifications', 'tingkat', ['Info', 'Penting']);

        Schema::create('portal.notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('REF auth.users');
            $table->string('kategori', 50);
            $table->string('kanal', 10);
            $table->boolean('aktif')->default(true);
            $table->unique(['user_id', 'kategori', 'kanal']);
        });
        ModuleSchema::check('portal.notification_preferences', 'kanal', ['aplikasi', 'email']);

        // ---------- Helpdesk ----------
        Schema::create('portal.ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('arahkan_ke', 30)->nullable()->comment('facility.booking | facility.kerusakan (POR-F-38)');
        });

        Schema::create('portal.service_units', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama');
        });

        Schema::create('portal.routing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->unique()->constrained('portal.ticket_categories')->cascadeOnDelete();
            $table->foreignId('service_unit_id')->constrained('portal.service_units');
            $table->unsignedSmallInteger('sla_jam');
        });

        Schema::create('portal.tickets', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->unique();
            $table->unsignedBigInteger('pengaju_user_id')->comment('REF auth.users');
            $table->foreignId('category_id')->constrained('portal.ticket_categories');
            $table->foreignId('service_unit_id')->nullable()->constrained('portal.service_units')->comment('null = antrean triase admin');
            $table->string('judul');
            $table->text('deskripsi');
            $table->string('status', 20)->default('Diajukan');
            $table->timestampTz('sla_due_at')->nullable();
            $table->string('sumber', 5)->default('POR');
            $table->timestampTz('selesai_at')->nullable();
            $table->timestampTz('reopened_until')->nullable()->comment('selesai_at + 7 hari');
            $table->timestampsTz();
            $table->index(['service_unit_id', 'status']);
            $table->index('pengaju_user_id');
        });
        ModuleSchema::check('portal.tickets', 'status', ['Diajukan', 'Diproses', 'Selesai']);
        ModuleSchema::check('portal.tickets', 'sumber', ['POR', 'ADV']);

        Schema::create('portal.ticket_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('portal.tickets')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->comment('REF auth.users');
            $table->text('isi');
            $table->timestampsTz();
        });

        Schema::create('portal.ticket_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('portal.tickets')->cascadeOnDelete();
            $table->string('status', 20);
            $table->unsignedBigInteger('aktor_user_id')->nullable()->comment('REF auth.users');
            $table->text('alasan')->nullable();
            $table->timestampTz('waktu')->useCurrent();
        });

        Schema::create('portal.ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('portal.tickets')->cascadeOnDelete();
            $table->string('path');
            $table->string('nama_asli');
            $table->unsignedInteger('ukuran_byte');
            $table->timestampsTz();
        });

        Schema::create('portal.faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('portal.ticket_categories');
            $table->text('pertanyaan');
            $table->text('jawaban');
            $table->boolean('aktif')->default(true);
            $table->timestampsTz();
        });
        DB::statement('CREATE INDEX portal_faqs_pertanyaan_trgm ON portal.faqs USING gin (pertanyaan gin_trgm_ops)');

        Schema::create('portal.chatbot_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('REF auth.users');
            $table->text('pertanyaan');
            $table->foreignId('faq_id')->nullable()->constrained('portal.faqs')->nullOnDelete()->comment('null = tak terjawab');
            $table->boolean('membantu')->nullable();
            $table->timestampsTz();
        });

        Schema::create('portal.ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->unique()->constrained('portal.tickets')->cascadeOnDelete();
            $table->unsignedTinyInteger('nilai');
            $table->text('komentar')->nullable();
            $table->timestampsTz();
        });
        DB::statement('ALTER TABLE portal.ratings ADD CONSTRAINT portal_ratings_nilai_check CHECK (nilai BETWEEN 1 AND 5)');

        ModuleSchema::createAuditLogs('portal');
    }

    public function down(): void
    {
        foreach ([
            'audit_logs', 'ratings', 'chatbot_logs', 'faqs', 'ticket_attachments', 'ticket_histories', 'ticket_comments',
            'tickets', 'routing_rules', 'service_units', 'ticket_categories', 'notification_preferences', 'notifications',
            'events', 'announcement_reads', 'announcement_audiences', 'announcements', 'publishers',
        ] as $table) {
            Schema::dropIfExists("portal.{$table}");
        }
    }
};
