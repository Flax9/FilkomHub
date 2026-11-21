<?php

use App\Modules\Auth\Database\Seeders\AuthSeeder;
use App\Modules\Auth\Infrastructure\Persistence\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
| Feature: butuh PostgreSQL (database filkomhub_test) dengan role modul.
| Unit dan Arch: tanpa database dan tanpa booting Laravel.
*/
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/** NIM/NIP akun demo (app/Modules/Auth/Infrastructure/Sso/demo-accounts.php). */
const RANI = '235150200111042';      // Mahasiswa
const ARIF = '225150400111015';      // Mahasiswa + Pengurus LO/LSO
const BUDI = '198001012005011001';   // Dosen PA
const SARI = '198502102010012002';   // Admin Sarpras + petugas LAY-04
const DIMAS = '199003152015041003';  // Petugas Layanan Akademik
const HUMAS = 'humas.filkom';        // Penerbit
const YOGA = '199207202019031004';   // Admin Portal
const LESTARI = '198811112014042005'; // Staf Akademik

function seedAuth(): void
{
    test()->seed(AuthSeeder::class);
}

function demoUser(string $nimNip): User
{
    return User::query()->where('nim_nip', $nimNip)->firstOrFail();
}

function loginAs(string $nimNip): User
{
    $user = demoUser($nimNip);
    test()->actingAs($user);

    return $user;
}

/**
 * Jalankan statement yang diharapkan gagal di dalam SAVEPOINT, supaya transaksi
 * pengujian PostgreSQL tidak berstatus "aborted" setelah galat.
 */
function expectQueryFails(string $connection, Closure $statement): void
{
    try {
        DB::connection($connection)->transaction($statement);
    } catch (QueryException $e) {
        expect($e)->toBeInstanceOf(QueryException::class);

        return;
    }

    test()->fail('Query seharusnya ditolak database, tetapi berhasil.');
}
