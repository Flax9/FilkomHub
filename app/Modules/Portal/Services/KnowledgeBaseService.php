<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketCategory;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Layanan basis pengetahuan (KB), direktori unit layanan, peringatan layanan aktif,
 * serta pencarian cepat tiket dengan perlindungan anti-enumerasi.
 */
class KnowledgeBaseService
{
    public function __construct(
        private readonly AnnouncementService $announcements,
    ) {}

    /**
     * Menelusuri artikel FAQ aktif yang dikelompokkan berdasarkan `group_name`
     * sesuai urutan `sort_order` pada `TicketCategory`.
     *
     * @return list<array{
     *     group_name: string,
     *     sort_order: int,
     *     articles: Collection<int, Faq>
     * }>
     */
    public function browse(
        ?string $search = null,
        ?string $group = null,
        ?int $categoryId = null,
        ?int $unitId = null,
    ): array {
        $categories = TicketCategory::query()
            ->where('is_active', true)
            ->whereNotNull('group_name')
            ->orderBy('sort_order')
            ->get();

        $groupOrder = [];
        foreach ($categories as $cat) {
            $gName = (string) $cat->group_name;
            if (! isset($groupOrder[$gName])) {
                $groupOrder[$gName] = (int) $cat->sort_order;
            }
        }

        $query = Faq::query()
            ->with(['category', 'serviceUnit'])
            ->where('is_active', true);

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }

        if ($unitId !== null) {
            $query->where('service_unit_id', $unitId);
        }

        if ($group !== null && trim($group) !== '') {
            $trimmedGroup = trim($group);
            $query->whereHas('category', fn ($q) => $q->where('group_name', $trimmedGroup));
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(question) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(answer) LIKE ?', [$term])
                    ->orWhereRaw("LOWER(COALESCE(keywords, '')) LIKE ?", [$term])
                    ->orWhereHas('category', function ($catQ) use ($term): void {
                        $catQ->whereRaw('LOWER(name) LIKE ?', [$term])
                            ->orWhereRaw("LOWER(COALESCE(group_name, '')) LIKE ?", [$term]);
                    });
            });
        }

        $faqs = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $grouped = [];
        foreach ($faqs as $faq) {
            $groupName = $faq->category?->group_name ?? 'Departemen & Lainnya';
            if (! isset($grouped[$groupName])) {
                $grouped[$groupName] = [
                    'group_name' => $groupName,
                    'sort_order' => $groupOrder[$groupName] ?? 999,
                    'articles' => collect(),
                ];
            }
            $grouped[$groupName]['articles']->push($faq);
        }

        foreach ($grouped as &$bucket) {
            $bucket['articles'] = $bucket['articles']
                ->sortBy(fn (Faq $f) => sprintf(
                    '%05d-%05d-%08d',
                    (int) $f->sort_order,
                    (int) ($f->category?->sort_order ?? 999),
                    (int) $f->id,
                ))
                ->values();
        }
        unset($bucket);

        uasort($grouped, fn (array $a, array $b) => $a['sort_order'] <=> $b['sort_order']);

        return array_values($grouped);
    }

    /**
     * Mengambil daftar artikel FAQ unggulan yang aktif.
     *
     * @return Collection<int, Faq>
     */
    public function featuredFaqs(int $limit = 5): Collection
    {
        return Faq::query()
            ->with(['category', 'serviceUnit'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->orderByDesc('view_count')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * Mengambil detail artikel FAQ jika aktif atau pengguna adalah Admin Portal.
     */
    public function findVisibleFaq(int $faqId, User $user): Faq
    {
        $faq = Faq::query()
            ->with(['category', 'serviceUnit'])
            ->findOrFail($faqId);

        if (! $faq->is_active && ! $user->hasRole(Role::ADMIN_PORTAL)) {
            abort(404);
        }

        return $faq;
    }

    /**
     * Mengambil artikel terkait berdasarkan kategori, kelompok kategori, atau unit layanan yang sama.
     *
     * @return Collection<int, Faq>
     */
    public function relatedFaqs(Faq $faq, int $limit = 4): Collection
    {
        $faq->loadMissing('category');
        $groupName = $faq->category?->group_name;

        $candidates = Faq::query()
            ->with(['category', 'serviceUnit'])
            ->where('is_active', true)
            ->where('id', '!=', $faq->id)
            ->where(function ($q) use ($faq, $groupName): void {
                if ($faq->category_id !== null) {
                    $q->orWhere('category_id', $faq->category_id);
                }
                if ($groupName !== null) {
                    $q->orWhereHas('category', fn ($catQ) => $catQ->where('group_name', $groupName));
                }
                if ($faq->service_unit_id !== null) {
                    $q->orWhere('service_unit_id', $faq->service_unit_id);
                }
            })
            ->get();

        return $candidates
            ->sortBy(function (Faq $candidate) use ($faq, $groupName): string {
                $tier = 3;
                if ($faq->category_id !== null && $candidate->category_id === $faq->category_id) {
                    $tier = 0;
                } elseif ($groupName !== null && $candidate->category?->group_name === $groupName) {
                    $tier = 1;
                } elseif ($faq->service_unit_id !== null && $candidate->service_unit_id === $faq->service_unit_id) {
                    $tier = 2;
                }

                return sprintf('%d-%05d-%08d', $tier, (int) $candidate->sort_order, (int) $candidate->id);
            })
            ->take(max(1, $limit))
            ->values();
    }

    /**
     * Mencatat kunjungan artikel FAQ secara idempoten per sesi pengguna.
     */
    public function recordView(Faq $faq): void
    {
        $viewed = session()->get('portal.kb.viewed', []);
        if (! is_array($viewed)) {
            $viewed = [];
        }

        if (in_array($faq->id, $viewed, true)) {
            return;
        }

        $faq->increment('view_count');
        $viewed[] = $faq->id;
        session()->put('portal.kb.viewed', $viewed);
    }

    /**
     * Mencatat umpan balik artikel FAQ (membantu / tidak) secara idempoten per sesi.
     */
    public function recordArticleFeedback(Faq $faq, bool $helpful): void
    {
        $feedback = session()->get('portal.kb.feedback', []);
        if (! is_array($feedback)) {
            $feedback = [];
        }

        if (array_key_exists($faq->id, $feedback)) {
            return;
        }

        if ($helpful) {
            $faq->increment('helpful_count');
        } else {
            $faq->increment('not_helpful_count');
        }

        $feedback[$faq->id] = $helpful;
        session()->put('portal.kb.feedback', $feedback);
    }

    /**
     * Mengembalikan direktori unit layanan aktif beserta rentang SLA dan status operasional WIB.
     *
     * @return list<array{
     *     unit: ServiceUnit,
     *     min_sla_days: ?int,
     *     max_sla_days: ?int,
     *     sla_label: string,
     *     is_open: bool,
     *     status_label: string,
     *     holiday_title: ?string
     * }>
     */
    public function serviceDirectory(?CarbonInterface $now = null): array
    {
        $wibNow = ($now ? $now->toImmutable() : now()->toImmutable())->setTimezone('Asia/Jakarta');

        $activeHoliday = PortalEvent::query()
            ->where('status', PortalEvent::STATUS_AKTIF)
            ->where('category', 'Libur')
            ->where('starts_at', '<=', $wibNow)
            ->where('ends_at', '>=', $wibNow)
            ->orderBy('starts_at')
            ->first();

        $withinHours = ! $wibNow->isWeekend() && $wibNow->hour >= 8 && $wibNow->hour < 16;

        if ($activeHoliday !== null) {
            $isOpen = false;
            $statusLabel = 'Libur: '.$activeHoliday->title;
        } elseif ($wibNow->isWeekend()) {
            $isOpen = false;
            $statusLabel = 'Tutup (Akhir Pekan)';
        } elseif ($withinHours) {
            $isOpen = true;
            $statusLabel = 'Buka Sekarang';
        } else {
            $isOpen = false;
            $statusLabel = 'Di Luar Jam Layanan';
        }

        $units = ServiceUnit::query()
            ->where('is_active', true)
            ->with(['routingRules' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('code')
            ->get();

        $directory = [];
        foreach ($units as $unit) {
            $slaDays = $unit->routingRules
                ->pluck('sla_business_days')
                ->filter(fn ($days) => (int) $days > 0)
                ->map(fn ($days) => (int) $days)
                ->values();

            $minSla = $slaDays->isNotEmpty() ? $slaDays->min() : null;
            $maxSla = $slaDays->isNotEmpty() ? $slaDays->max() : null;

            if ($minSla === null) {
                $slaLabel = 'Sesuai kategori';
            } elseif ($minSla === $maxSla) {
                $slaLabel = "{$minSla} hari kerja";
            } else {
                $slaLabel = "{$minSla}–{$maxSla} hari kerja";
            }

            $directory[] = [
                'unit' => $unit,
                'min_sla_days' => $minSla,
                'max_sla_days' => $maxSla,
                'sla_label' => $slaLabel,
                'is_open' => $isOpen,
                'status_label' => $statusLabel,
                'holiday_title' => $activeHoliday?->title,
            ];
        }

        return $directory;
    }

    /**
     * Mengambil maksimal 2 peringatan layanan aktif (pengumuman penting/gangguan atau hari libur <= 3 hari).
     *
     * @return Collection<int, array{
     *     type: string,
     *     title: string,
     *     summary: string,
     *     url: ?string,
     *     is_mandatory: bool
     * }>
     */
    public function activeServiceAlerts(User $user): Collection
    {
        $alerts = collect();

        $matchingAnnouncements = $this->announcements->visibleFor($user)
            ->filter(function (Announcement $announcement): bool {
                if ($announcement->is_mandatory) {
                    return true;
                }

                $haystack = $announcement->title.' '.$announcement->body;

                return preg_match('/pemeliharaan|gangguan|pemadaman|maintenance|tutup layanan/i', $haystack) === 1;
            });

        foreach ($matchingAnnouncements as $announcement) {
            $alerts->push([
                'type' => 'announcement',
                'title' => $announcement->title,
                'summary' => mb_strimwidth(trim(strip_tags($announcement->body)), 0, 140, '...'),
                'url' => route('portal.announcements.show', $announcement),
                'is_mandatory' => (bool) $announcement->is_mandatory,
            ]);
        }

        $now = now();
        $holidays = PortalEvent::query()
            ->where('status', PortalEvent::STATUS_AKTIF)
            ->where('category', 'Libur')
            ->where('ends_at', '>=', $now)
            ->where('starts_at', '<=', $now->copy()->addDays(3))
            ->orderBy('starts_at')
            ->get();

        foreach ($holidays as $holiday) {
            $alerts->push([
                'type' => 'holiday',
                'title' => $holiday->title,
                'summary' => 'Layanan tutup sementara pada '.$holiday->starts_at->timezone('Asia/Jakarta')->translatedFormat('d M Y'),
                'url' => route('portal.calendar'),
                'is_mandatory' => false,
            ]);
        }

        return $alerts->take(2)->values();
    }

    /**
     * Mencari tiket berdasarkan nomor tiket tanpa membocorkan keberadaan tiket pihak lain (anti-enumerasi).
     */
    public function quickLookupTicket(User $user, string $ticketNumber, TicketService $tickets): ?Ticket
    {
        $normalized = mb_strtoupper(trim($ticketNumber));
        if ($normalized === '') {
            return null;
        }

        $ticket = Ticket::query()
            ->with(['category', 'serviceUnit'])
            ->whereRaw('UPPER(ticket_number) = ?', [$normalized])
            ->first();

        if ($ticket === null || ! $tickets->canView($user, $ticket)) {
            return null;
        }

        return $ticket;
    }
}
