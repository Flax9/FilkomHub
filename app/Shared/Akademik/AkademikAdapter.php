<?php

namespace App\Shared\Akademik;

/**
 * Adapter sistem akademik FILKOM (Bagian D, Integrasi eksternal). Dipakai Facility
 * (sinkron jadwal kuliah tiap jam) dan Advisor (sinkron profil akademik harian).
 * Rilis ini memakai DummyAkademikAdapter (PLT-AS-02); API asli di luar lingkup.
 */
interface AkademikAdapter
{
    /**
     * Jadwal kuliah semester berjalan.
     *
     * @return list<array{ruang: string, hari: int, mulai: string, selesai: string, mata_kuliah: string, semester: string}>
     *
     * @throws AkademikUnavailable
     */
    public function classSchedules(): array;

    /**
     * Profil akademik satu mahasiswa.
     *
     * @return array{nim: string, ipk: float, sks_lulus: int, semester: int, skm: int, prodi: string}|null
     *
     * @throws AkademikUnavailable
     */
    public function academicProfile(string $nim): ?array;
}
