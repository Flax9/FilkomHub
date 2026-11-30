<?php

namespace App\Modules\Advisor\Support;

/**
 * Pesan validasi umum berbahasa Indonesia untuk formulir Advisor (DEF-ADV-026). Proyek belum punya
 * berkas terjemahan `lang/id`, sehingga tanpa ini Laravel menampilkan pesan bawaan berbahasa Inggris
 * ("The nama kegiatan field is required."). Disimpan di modul agar tidak mengubah area bersama.
 */
final class ValidationMessages
{
    /** @return array<string, string> */
    public static function id(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'required_if' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute harus berupa bilangan bulat.',
            'numeric' => ':Attribute harus berupa angka.',
            'date' => ':Attribute bukan tanggal yang valid.',
            'array' => ':Attribute tidak valid.',
            'in' => ':Attribute yang dipilih tidak valid.',
            'file' => ':Attribute harus berupa berkas.',
            // Aturan ukuran dipakai untuk teks (min/max) dan angka (between) di formulir Advisor.
            'min' => ':Attribute minimal :min karakter.',
            'max' => ':Attribute maksimal :max karakter.',
            'between' => ':Attribute harus antara :min dan :max.',
            'creditLimits.min' => 'Minimal satu baris batas SKS.',
        ];
    }
}
