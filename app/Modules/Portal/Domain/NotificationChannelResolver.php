<?php

namespace App\Modules\Portal\Domain;

use InvalidArgumentException;

/**
 * Aturan murni kanal pengiriman notifikasi berdasarkan tingkat kepentingan dan
 * preferensi pengguna (POR-F-15, POR-F-16, POR-AC-07.1, POR-AC-07.2).
 */
final class NotificationChannelResolver
{
    public const CONFIGURABLE_CATEGORIES = [
        'Pengumuman umum',
        'Kegiatan LO/LSO',
        'Tiket helpdesk',
        'Booking ruang',
        'Akademik (Advisor)',
    ];

    public const LOCKED_CATEGORIES = [
        'Notifikasi bertingkat Penting',
        'Pengumuman Wajib',
    ];

    public const DEFAULT_EMAIL_ENABLED = [
        'Pengumuman umum' => false,
        'Kegiatan LO/LSO' => false,
        'Tiket helpdesk' => true,
        'Booking ruang' => true,
        'Akademik (Advisor)' => true,
    ];

    public function categoryFor(string $sourceModule, ?string $explicitCategory = null): string
    {
        if ($explicitCategory !== null && $explicitCategory !== '') {
            return $explicitCategory;
        }

        return match ($sourceModule) {
            'facility' => 'Booking ruang',
            'advisor' => 'Akademik (Advisor)',
            default => 'Tiket helpdesk',
        };
    }

    public function isLocked(string $level, ?string $category = null): bool
    {
        return $level === 'Penting' || $category === 'Pengumuman Wajib';
    }

    public function defaultEmailEnabled(string $category): bool
    {
        return self::DEFAULT_EMAIL_ENABLED[$category] ?? true;
    }

    public function assertConfigurableCategory(string $category): void
    {
        if (! in_array($category, self::CONFIGURABLE_CATEGORIES, true)) {
            throw new InvalidArgumentException("Kategori preferensi \"{$category}\" tidak dapat diubah.");
        }
    }

    /**
     * Menentukan kanal pengiriman: ['in_app'] atau ['in_app', 'email'].
     *
     * @return list<string>
     */
    public function resolveChannels(string $level, ?string $category, ?bool $userEmailEnabled): array
    {
        $channels = ['in_app'];

        if ($this->isLocked($level, $category)) {
            $channels[] = 'email';

            return $channels;
        }

        $resolvedCategory = $category ?? 'Pengumuman umum';
        $sendEmail = $userEmailEnabled ?? $this->defaultEmailEnabled($resolvedCategory);

        if ($sendEmail) {
            $channels[] = 'email';
        }

        return $channels;
    }
}
