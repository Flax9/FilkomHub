<?php

namespace App\Shared\Audit;

use Illuminate\Support\Facades\DB;

/**
 * Penulis jejak audit (PLT-NF-06). Setiap modul punya tabel audit_logs di schema
 * sendiri dan menulis lewat koneksinya sendiri; tabel hanya bisa ditambah karena
 * hak UPDATE/DELETE dicabut dari role modul (lihat migrasi schema).
 */
final class AuditTrail
{
    public static function record(
        string $connection,
        ?int $actorId,
        string $aksi,
        string $objek,
        mixed $nilaiLama = null,
        mixed $nilaiBaru = null,
    ): void {
        DB::connection($connection)->table('audit_logs')->insert([
            'actor_id' => $actorId,
            'aksi' => $aksi,
            'objek' => $objek,
            'nilai_lama' => $nilaiLama === null ? null : json_encode($nilaiLama),
            'nilai_baru' => $nilaiBaru === null ? null : json_encode($nilaiBaru),
            'created_at' => now(),
        ]);
    }
}
