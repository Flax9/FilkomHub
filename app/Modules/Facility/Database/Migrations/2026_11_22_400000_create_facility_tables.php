<?php

use App\Shared\Database\ModuleSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Schema facility (Bagian E §7.4). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facility.rooms', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique()->comment('mis. F2.3');
            $table->string('nama');
            $table->string('gedung', 50);
            $table->string('jenis', 30);
            $table->unsignedSmallInteger('kapasitas');
            $table->unsignedBigInteger('unit_pengelola_id')->comment('REF auth.units');
            $table->boolean('perlu_persetujuan')->default(false);
            $table->boolean('aktif')->default(true);
            $table->string('alasan_nonaktif')->nullable();
            $table->timestampsTz();
            $table->index(['jenis', 'aktif']);
        });

        Schema::create('facility.room_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->unique()->constrained('facility.rooms')->cascadeOnDelete();
            $table->time('jam_buka');
            $table->time('jam_tutup');
            $table->unsignedSmallInteger('durasi_maks_menit');
            $table->unsignedSmallInteger('batas_ajuan_hari')->default(0)->comment('minimal H-n sebelum pemakaian');
            $table->boolean('prioritas_akademik')->default(true);
        });

        Schema::create('facility.room_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('facility.rooms')->cascadeOnDelete();
            $table->string('nama', 50);
            $table->unique(['room_id', 'nama']);
        });

        Schema::create('facility.bookings', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->unique()->comment('mis. BK-2611-0152');
            $table->foreignId('room_id')->constrained('facility.rooms');
            $table->unsignedBigInteger('pemesan_user_id')->comment('REF auth.users');
            $table->string('nama_kegiatan');
            $table->string('jenis_kegiatan', 20);
            $table->timestampTz('mulai');
            $table->timestampTz('selesai');
            $table->unsignedSmallInteger('jumlah_peserta');
            $table->string('penanggung_jawab');
            $table->text('kebutuhan_fasilitas')->nullable();
            $table->string('status', 20);
            $table->text('alasan_penolakan')->nullable();
            $table->timestampsTz();
            $table->index(['room_id', 'mulai']);
            $table->index(['pemesan_user_id', 'mulai']);
            $table->index('status');
        });
        ModuleSchema::check('facility.bookings', 'status', ['Diajukan', 'Disetujui', 'Ditolak', 'Dibatalkan', 'Kedaluwarsa', 'Selesai']);
        ModuleSchema::check('facility.bookings', 'jenis_kegiatan', ['Akademik', 'Non-akademik']);
        DB::statement('ALTER TABLE facility.bookings ADD CONSTRAINT facility_bookings_waktu_check CHECK (selesai > mulai)');
        // FAC-NF-07: pengaman terakhir terhadap double booking. Booking berstatus Diajukan atau
        // Disetujui pada ruang yang sama tidak boleh beririsan waktunya. Bentrok dengan jadwal
        // kuliah dan perawatan diperiksa di service layer (SELECT ... FOR UPDATE pada ruang).
        DB::statement(<<<'SQL'
            ALTER TABLE facility.bookings
            ADD CONSTRAINT facility_bookings_no_overlap
            EXCLUDE USING gist (room_id WITH =, tstzrange(mulai, selesai, '[)') WITH &&)
            WHERE (status IN ('Diajukan', 'Disetujui'))
        SQL);

        Schema::create('facility.booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('facility.bookings')->cascadeOnDelete();
            $table->string('status', 20);
            $table->unsignedBigInteger('aktor_user_id')->nullable()->comment('REF auth.users; null = sistem');
            $table->text('alasan')->nullable();
            $table->timestampTz('waktu')->useCurrent();
        });

        Schema::create('facility.class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('facility.rooms')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari')->comment('1 = Senin ... 7 = Minggu');
            $table->time('mulai');
            $table->time('selesai');
            $table->string('mata_kuliah');
            $table->string('semester', 20);
            $table->timestampTz('synced_at');
            $table->index(['room_id', 'hari']);
        });

        Schema::create('facility.maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('facility.rooms')->cascadeOnDelete();
            $table->timestampTz('mulai');
            $table->timestampTz('selesai');
            $table->string('berulang', 20)->nullable()->comment('null | mingguan | bulanan');
            $table->string('keterangan')->nullable();
            $table->timestampsTz();
            $table->index(['room_id', 'mulai']);
        });

        Schema::create('facility.damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('facility.rooms');
            $table->unsignedBigInteger('pelapor_user_id')->comment('REF auth.users');
            $table->text('deskripsi');
            $table->string('foto_path')->nullable();
            $table->string('status', 20)->default('Baru');
            $table->timestampsTz();
            $table->index('status');
        });
        ModuleSchema::check('facility.damage_reports', 'status', ['Baru', 'Diproses', 'Selesai']);

        Schema::create('facility.damage_report_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('damage_report_id')->constrained('facility.damage_reports')->cascadeOnDelete();
            $table->string('status', 20);
            $table->unsignedBigInteger('aktor_user_id')->nullable()->comment('REF auth.users');
            $table->timestampTz('waktu')->useCurrent();
        });

        ModuleSchema::createAuditLogs('facility');
    }

    public function down(): void
    {
        foreach ([
            'audit_logs', 'damage_report_histories', 'damage_reports', 'maintenance_schedules', 'class_schedules',
            'booking_status_histories', 'bookings', 'room_facilities', 'room_rules', 'rooms',
        ] as $table) {
            Schema::dropIfExists("facility.{$table}");
        }
    }
};
