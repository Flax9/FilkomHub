<?php

namespace App\Modules\Portal\Services;

use App\Modules\Portal\Domain\NotificationChannelResolver;
use App\Modules\Portal\Models\NotificationPreference;

/**
 * Pengelolaan preferensi kanal notifikasi pengguna (POR-F-16, POR-AC-07.1, POR-AC-07.2).
 */
class NotificationPreferenceService
{
    public function __construct(private readonly NotificationChannelResolver $resolver) {}

    /**
     * @return list<array{category: string, in_app: bool, email: bool, locked: bool, hint: ?string}>
     */
    public function forUser(int $userId): array
    {
        $saved = NotificationPreference::query()
            ->where('user_id', $userId)
            ->get()
            ->keyBy('category');

        $rows = [
            [
                'category' => 'Notifikasi bertingkat Penting',
                'in_app' => true,
                'email' => true,
                'locked' => true,
                'hint' => 'Booking disetujui/ditolak, early warning, penolakan dokumen atau pengajuan. Tidak bisa dimatikan.',
            ],
            [
                'category' => 'Pengumuman Wajib',
                'in_app' => true,
                'email' => true,
                'locked' => true,
                'hint' => 'Tidak bisa dimatikan.',
            ],
        ];

        foreach (NotificationChannelResolver::CONFIGURABLE_CATEGORIES as $category) {
            $pref = $saved->get($category);
            $rows[] = [
                'category' => $category,
                'in_app' => true,
                'email' => $pref ? $pref->email : $this->resolver->defaultEmailEnabled($category),
                'locked' => false,
                'hint' => null,
            ];
        }

        return $rows;
    }

    public function emailPreferenceFor(int $userId, string $category): ?bool
    {
        $pref = NotificationPreference::query()
            ->where('user_id', $userId)
            ->where('category', $category)
            ->first();

        return $pref?->email;
    }

    public function setEmailEnabled(int $userId, string $category, bool $enabled): NotificationPreference
    {
        $this->resolver->assertConfigurableCategory($category);

        return NotificationPreference::query()->updateOrCreate(
            ['user_id' => $userId, 'category' => $category],
            ['in_app' => true, 'email' => $enabled],
        );
    }
}
