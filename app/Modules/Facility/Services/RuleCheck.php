<?php

namespace App\Modules\Facility\Services;

/**
 * Hasil pemeriksaan pengajuan: galat per kolom dan daftar aturan untuk panel "Cek aturan ruang".
 * Kunci galat: date, start, end, participants, conflict.
 */
final class RuleCheck
{
    /** @var array<string, string> */
    public array $errors = [];

    /** @var list<array{label: string, ok: bool}> */
    public array $rules = [];

    /** Informasi non-galat, mis. ada pengajuan lain yang menunggu untuk waktu yang sama. */
    public ?string $notice = null;

    public function rule(string $label, bool $ok): void
    {
        $this->rules[] = ['label' => $label, 'ok' => $ok];
    }

    /** Simpan galat pertama per kolom; galat yang lebih awal lebih spesifik. */
    public function fail(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    public function hasTimeErrors(): bool
    {
        return isset($this->errors['date']) || isset($this->errors['start']) || isset($this->errors['end']);
    }
}
