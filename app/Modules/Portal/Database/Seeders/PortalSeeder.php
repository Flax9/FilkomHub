<?php

namespace App\Modules\Portal\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data konfigurasi helpdesk: unit layanan, kategori tiket, routing + SLA.
 * Routing dan SLA adalah data, bukan kode (Bagian D, schema portal).
 * Angka SLA adalah usulan awal dan dapat diubah Admin Portal.
 */
final class PortalSeeder extends Seeder
{
    private const UNITS = [
        'LAY-01' => 'Layanan Akademik',
        'LAY-02' => 'Kemahasiswaan',
        'LAY-03' => 'Keuangan',
        'LAY-04' => 'Umum dan Sarana Prasarana',
        'LAY-05' => 'PSIK (Teknologi Informasi)',
        'LAY-06' => 'Laboratorium',
        'LAY-07' => 'Unit Layanan Terpadu (ULT)',
    ];

    /** kategori => [unit, SLA jam, arahkan ke formulir FAC] */
    private const CATEGORIES = [
        'Surat keterangan dan legalisir' => ['LAY-07', 48, null],
        'KRS dan nilai' => ['LAY-01', 24, null],
        'Beasiswa dan kemahasiswaan' => ['LAY-02', 72, null],
        'Pembayaran UKT' => ['LAY-03', 48, null],
        'Reset akun SSO dan email' => ['LAY-05', 8, null],
        'Perlengkapan laboratorium' => ['LAY-06', 24, null],
        'Perlengkapan umum' => ['LAY-04', 48, null],
        'Peminjaman ruang' => ['LAY-04', 24, 'facility.booking'],
        'Kerusakan fasilitas' => ['LAY-04', 24, 'facility.kerusakan'],
        'Lainnya' => [null, 72, null],
    ];

    public function run(): void
    {
        $db = DB::connection('portal');

        foreach (self::UNITS as $kode => $nama) {
            $db->table('service_units')->updateOrInsert(['kode' => $kode], ['nama' => $nama]);
        }
        $units = $db->table('service_units')->pluck('id', 'kode');

        foreach (self::CATEGORIES as $nama => [$unit, $sla, $redirect]) {
            $db->table('ticket_categories')->updateOrInsert(['nama' => $nama], ['arahkan_ke' => $redirect]);
            $categoryId = $db->table('ticket_categories')->where('nama', $nama)->value('id');

            // "Lainnya" tanpa aturan routing -> antrean triase admin (POR-F-28).
            if ($unit !== null) {
                $db->table('routing_rules')->updateOrInsert(
                    ['category_id' => $categoryId],
                    ['service_unit_id' => $units[$unit], 'sla_jam' => $sla],
                );
            }
        }
    }
}
