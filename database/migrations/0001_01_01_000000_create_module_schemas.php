<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Satu database PostgreSQL, satu schema per modul. Migrasi tabel setiap modul berada
 * di app/Modules/{Modul}/Database/Migrations dan harus berjalan setelah migrasi ini.
 */
return new class extends Migration
{
    private const SCHEMAS = ['core', 'facility', 'advisor', 'portal'];

    public function up(): void
    {
        foreach (self::SCHEMAS as $schema) {
            DB::statement("CREATE SCHEMA IF NOT EXISTS {$schema}");
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::SCHEMAS) as $schema) {
            DB::statement("DROP SCHEMA IF EXISTS {$schema} CASCADE");
        }
    }
};
