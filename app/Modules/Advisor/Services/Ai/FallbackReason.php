<?php

namespace App\Modules\Advisor\Services\Ai;

/**
 * fallback_reason dari HttpAIAdapter berbentuk "<kode>: <detail>". Kode aman ditampilkan (dipetakan
 * ke kalimat ramah); DETAIL bersifat teknis (pesan cURL, URL internal) dan HANYA disimpan untuk
 * diagnosis, tidak pernah ditampilkan ke pengguna.
 */
final class FallbackReason
{
    public const KODE = ['ai_dimatikan', 'timeout', 'koneksi_gagal', 'json_tidak_valid', 'spec_tidak_cocok', 'model_tidak_cocok'];

    public static function code(?string $reason): ?string
    {
        if ($reason === null || $reason === '') {
            return null;
        }
        $code = trim(explode(':', $reason, 2)[0]);

        return in_array($code, self::KODE, true) || preg_match('/^http_\d{3}$/', $code) ? $code : 'tidak_diketahui';
    }

    public static function detail(?string $reason): ?string
    {
        if ($reason === null || ! str_contains($reason, ':')) {
            return null;
        }

        return trim(explode(':', $reason, 2)[1]) ?: null;
    }

    /** Kalimat ramah untuk pengguna; tidak memuat detail teknis. $subject mis. "Rekomendasi AI" (T10). */
    public static function message(?string $code, string $subject = 'Model AI'): string
    {
        return match (true) {
            $code === null => 'Hasil dari model AI.',
            $code === 'ai_dimatikan' => "{$subject} sedang dinonaktifkan; ditampilkan hasil berbasis aturan.",
            default => "{$subject} sementara tidak tersedia; ditampilkan hasil berbasis aturan.",
        };
    }
}
