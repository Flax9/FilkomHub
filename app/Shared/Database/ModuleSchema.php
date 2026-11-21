<?php

namespace App\Shared\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pembantu migrasi modul. Migrasi dijalankan oleh role pemilik (koneksi pgsql)
 * dengan nama tabel ber-schema, misalnya "portal.tickets".
 */
final class ModuleSchema
{
    /**
     * Tabel audit_logs standar (PLT-NF-06): pelaku, waktu, aksi, objek, nilai lama
     * dan baru. Role modul hanya boleh INSERT dan SELECT (append-only).
     */
    public static function createAuditLogs(string $schema): void
    {
        Schema::create("{$schema}.audit_logs", function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->comment('REF auth.users');
            $table->string('aksi', 100);
            $table->string('objek', 191);
            $table->jsonb('nilai_lama')->nullable();
            $table->jsonb('nilai_baru')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['objek', 'created_at']);
        });

        $role = 'fh_'.$schema;
        if (DB::selectOne('SELECT 1 AS ok FROM pg_roles WHERE rolname = ?', [$role]) !== null) {
            DB::statement("REVOKE UPDATE, DELETE, TRUNCATE ON {$schema}.audit_logs FROM {$role}");
        }
    }

    /** CHECK constraint untuk kolom status/enum berbasis teks. */
    public static function check(string $table, string $column, array $values): void
    {
        $name = str_replace('.', '_', $table)."_{$column}_check";
        $list = implode(', ', array_map(fn ($v) => DB::getPdo()->quote($v), $values));
        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$column} IN ({$list}))");
    }
}
