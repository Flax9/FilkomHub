<?php

namespace App\Shared\Ui;

/**
 * Pemetaan status ke warna badge dan label tampilan (Bagian F.3, Status badge).
 * Dipindahkan dari STATUS_TONE di prototype/assets/ui.js.
 *
 * Nilai yang disimpan di basis data tetap nama status SRS (mis. "Diajukan");
 * label tampilan boleh berbeda (mis. "Menunggu persetujuan", keputusan F.7).
 */
final class StatusTone
{
    /** Kelas Tailwind per tone; teks + latar + border supaya tidak bergantung pada warna saja. */
    public const TONES = [
        'ok' => 'bg-ok-bg text-ok-fg ring-ok-line',
        'warn' => 'bg-warn-bg text-warn-fg ring-warn-line',
        'bad' => 'bg-bad-bg text-bad-fg ring-bad-line',
        'info' => 'bg-info-bg text-info-fg ring-info-line',
        'idle' => 'bg-idle-bg text-idle-fg ring-idle-line',
        'brand' => 'bg-brand-700 text-white ring-brand-700',
    ];

    /** @var array<string, array<string, array{0: string, 1?: string}>> */
    private const MAP = [
        'booking' => ['Diajukan' => ['warn', 'Menunggu persetujuan'], 'Disetujui' => ['ok'], 'Ditolak' => ['bad'], 'Dibatalkan' => ['idle'], 'Kedaluwarsa' => ['idle'], 'Selesai' => ['info']],
        'ticket' => ['Diajukan' => ['info'], 'Diproses' => ['warn'], 'Selesai' => ['ok']],
        'damage' => ['Baru' => ['info'], 'Diproses' => ['warn'], 'Selesai' => ['ok']],
        'room' => ['Tersedia' => ['ok'], 'Terpakai' => ['warn'], 'Tidak tersedia' => ['idle']],
        'doc' => ['Menunggu' => ['warn', 'Menunggu verifikasi'], 'Terverifikasi' => ['ok'], 'Ditolak' => ['bad']],
        'level' => ['Penting' => ['bad'], 'Info' => ['info']],
        'plan' => ['Draf' => ['idle'], 'Diajukan' => ['warn', 'Diajukan ke Dosen PA'], 'Disetujui' => ['ok'], 'Perlu revisi' => ['bad']],
        'esc' => ['Menunggu jawaban' => ['warn'], 'Dijawab' => ['ok']],
    ];

    /** @return array{tone: string, label: string, classes: string} */
    public static function for(string $kind, string $status): array
    {
        $entry = self::MAP[$kind][$status] ?? ['idle'];
        $tone = $entry[0];

        return [
            'tone' => $tone,
            'label' => $entry[1] ?? $status,
            'classes' => self::TONES[$tone],
        ];
    }

    public static function classes(string $tone): string
    {
        return self::TONES[$tone] ?? self::TONES['idle'];
    }
}
