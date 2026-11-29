<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Schema facility sesuai ERD 7.4 (nama kolom berbahasa Inggris, padanan ERD di komentar).
 * Rujukan ke pengguna (user_id, actor_user_id, ...) TANPA foreign key: core.users ada di schema lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        // rooms: jenis, unit_pengelola, perlu_persetujuan, alasan nonaktif
        Schema::table('facility.rooms', function (Blueprint $table) {
            $table->string('type', 32)->default('Kelas')->after('name');          // jenis
            $table->string('unit', 32)->default('sarpras')->after('capacity');    // unit_pengelola
            $table->boolean('requires_approval')->default(false)->after('unit');  // perlu_persetujuan
            $table->string('inactive_reason')->nullable()->after('is_active');
            $table->index(['unit', 'is_active']);
        });

        // room_rules: jam_buka, jam_tutup, durasi_maks_menit, batas_ajuan_hari (satu set aturan per ruang)
        Schema::create('facility.room_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->unique()->constrained('facility.rooms')->cascadeOnDelete();
            $table->time('opens_at')->default('07:00');
            $table->time('closes_at')->default('21:00');
            $table->unsignedSmallInteger('max_duration_minutes')->default(240);
            $table->unsignedSmallInteger('lead_days')->default(0); // H-n
            $table->timestamps();
        });

        Schema::create('facility.room_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('facility.rooms')->cascadeOnDelete();
            $table->string('name', 64);
            $table->unique(['room_id', 'name']);
        });

        // class_schedules: salinan baca-saja jadwal kuliah dari Sistem Akademik (sinkron tiap jam)
        Schema::create('facility.class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('facility.rooms')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // ISO: 1 = Senin
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('course_code', 16);
            $table->string('course_name');
            $table->string('class_name', 16);
            $table->string('semester', 16);
            $table->timestamp('synced_at');
            $table->index(['room_id', 'weekday']);
        });

        Schema::create('facility.maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('facility.rooms')->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('recurrence', 16)->nullable(); // null = sekali; 'weekly' (FAC-F-14, iterasi I6)
            $table->date('recurrence_until')->nullable();
            $table->string('note');
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->index(['room_id', 'starts_at']);
        });

        Schema::create('facility.bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // nomor booking, mis. BK-2611-0141
            $table->foreignId('room_id')->constrained('facility.rooms');
            $table->unsignedBigInteger('user_id')->index(); // pemesan_user_id
            $table->string('title');                        // nama_kegiatan
            $table->string('activity_type', 16);            // jenis_kegiatan: akademik | non_akademik
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedSmallInteger('participants');
            $table->string('person_in_charge');
            $table->json('needs')->nullable();              // kebutuhan fasilitas
            $table->text('note')->nullable();
            $table->string('status', 16);                   // Diajukan | Disetujui | Ditolak | Dibatalkan | Kedaluwarsa
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['room_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });

        Schema::create('facility.booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('facility.bookings')->cascadeOnDelete();
            $table->string('status', 16);
            $table->unsignedBigInteger('actor_user_id')->nullable(); // null = sistem (penjadwal)
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('facility.damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('facility.rooms');
            $table->unsignedBigInteger('reporter_user_id')->index();
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status', 16)->default('Baru'); // Baru | Diproses | Selesai
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('facility.damage_report_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('damage_report_id')->constrained('facility.damage_reports')->cascadeOnDelete();
            $table->string('status', 16);
            $table->unsignedBigInteger('actor_user_id');
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Jejak audit modul Facility (FAC-NF-08): pelaku, aksi, objek, nilai lama/baru.
        Schema::create('facility.audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('action', 48);
            $table->string('object_type', 32);
            $table->string('object_id', 32)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['object_type', 'object_id']);
        });

        // Pengaman terakhir terhadap double booking (FAC-NF-07): dua booking aktif pada ruang
        // yang sama tidak boleh beririsan waktunya. btree_gist adalah extension "trusted".
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        DB::statement(<<<'SQL'
            ALTER TABLE facility.bookings
            ADD CONSTRAINT bookings_no_overlap
            EXCLUDE USING gist (room_id WITH =, tsrange(starts_at, ends_at, '[)') WITH &&)
            WHERE (status IN ('Diajukan', 'Disetujui'))
        SQL);
    }

    public function down(): void
    {
        foreach (['audit_logs', 'damage_report_histories', 'damage_reports', 'booking_status_histories',
            'bookings', 'maintenance_schedules', 'class_schedules', 'room_facilities', 'room_rules'] as $table) {
            Schema::dropIfExists("facility.{$table}");
        }

        Schema::table('facility.rooms', function (Blueprint $table) {
            $table->dropIndex(['unit', 'is_active']);
            $table->dropColumn(['type', 'unit', 'requires_approval', 'inactive_reason']);
        });
    }
};
