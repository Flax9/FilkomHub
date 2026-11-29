<?php

namespace App\Modules\Facility\Services;

/**
 * Status ruang pada satu rentang waktu beserta penyebabnya (FAC-AC-01.1, 01.4).
 */
final readonly class Availability
{
    public const TERSEDIA = 'Tersedia';

    public const TERPAKAI = 'Terpakai';

    public const TIDAK_TERSEDIA = 'Tidak tersedia';

    /** Urutan tampil di hasil pencarian: yang tersedia lebih dulu. */
    public const ORDER = [self::TERSEDIA, self::TERPAKAI, self::TIDAK_TERSEDIA];

    /**
     * @param  string|null  $kind  penyebab: nonaktif | jam | perawatan | kuliah | booking
     * @param  bool  $pendingOnly  terpakai hanya oleh pengajuan yang belum disetujui; pada ruang perlu
     *                             persetujuan, pengguna tetap boleh mengajukan (FAC-AC-14.3, KD-01)
     */
    public function __construct(
        public string $status,
        public ?string $kind = null,
        public ?string $reason = null,
        public bool $pendingOnly = false,
    ) {}

    /** Boleh dipilih untuk diajukan oleh pemesan yang pengajuannya selalu lewat persetujuan. */
    public function isRequestable(bool $needsApproval): bool
    {
        return $this->isAvailable() || ($needsApproval && $this->pendingOnly);
    }

    public static function available(): self
    {
        return new self(self::TERSEDIA);
    }

    public function isAvailable(): bool
    {
        return $this->status === self::TERSEDIA;
    }

    /** Nada badge sesuai design system: ok / warn / idle. */
    public function tone(): string
    {
        return match ($this->status) {
            self::TERSEDIA => 'ok',
            self::TERPAKAI => 'warn',
            default => 'idle',
        };
    }

    /** Label singkat untuk sel grid per jam. */
    public function shortLabel(): string
    {
        return match ($this->kind) {
            null => self::TERSEDIA,
            'kuliah' => 'Kuliah',
            'perawatan' => 'Perawatan',
            'jam' => 'Tutup',
            'nonaktif' => 'Nonaktif',
            default => $this->status,
        };
    }

    public function sortKey(): int
    {
        return (int) array_search($this->status, self::ORDER, true);
    }
}
