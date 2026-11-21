<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fondasi basis data (Bagian D, Arsitektur basis data):
 * satu database PostgreSQL, lima schema, satu role per modul.
 *
 * - btree_gist: exclusion constraint anti double booking (FAC-NF-07).
 * - pg_trgm: pencarian FAQ dan pengumuman.
 * - Role fh_<schema> (dibuat oleh docker/postgres/init/01-roles.sql) hanya mendapat
 *   USAGE pada schema miliknya, ditambah DEFAULT PRIVILEGES sehingga setiap tabel yang
 *   dibuat migrasi modul berikutnya otomatis bisa dibaca/ditulis role tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        foreach (config('filkomhub.modules') as $schema) {
            $role = 'fh_'.$schema;

            DB::statement("CREATE SCHEMA IF NOT EXISTS {$schema}");
            DB::statement("REVOKE ALL ON SCHEMA {$schema} FROM PUBLIC");

            if ($this->roleExists($role)) {
                DB::statement("GRANT USAGE ON SCHEMA {$schema} TO {$role}");
                DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA {$schema} GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO {$role}");
                DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA {$schema} GRANT USAGE, SELECT ON SEQUENCES TO {$role}");
                DB::statement("ALTER ROLE {$role} SET search_path TO {$schema}");
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse(config('filkomhub.modules')) as $schema) {
            DB::statement("DROP SCHEMA IF EXISTS {$schema} CASCADE");
        }
    }

    private function roleExists(string $role): bool
    {
        return DB::selectOne('SELECT 1 AS ok FROM pg_roles WHERE rolname = ?', [$role]) !== null;
    }
};
