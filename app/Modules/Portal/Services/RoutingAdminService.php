<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Models\AuditLog;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\RoutingRule;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\ServiceUnitMember;
use App\Modules\Portal\Models\TicketCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Pengelolaan tabel routing & SLA, unit layanan, anggota unit, serta daftar FAQ
 * oleh Admin Portal / staf unit tanpa mengubah kode program (POR-F-25, POR-F-31, POR-NF-09, POR-NF-13).
 */
class RoutingAdminService
{
    private const MAX_FAQ_ATTACHMENT_BYTES = 5 * 1024 * 1024;

    public function __construct(private readonly AuditLogService $audit) {}

    /** @return Collection<int, TicketCategory> */
    public function listCategoriesWithRules(): Collection
    {
        return TicketCategory::query()
            ->with([
                'routingRules' => fn ($q) => $q
                    ->orderByRaw('CASE WHEN prodi IS NULL THEN 0 ELSE 1 END')
                    ->orderBy('prodi')
                    ->with('serviceUnit'),
            ])
            ->orderBy('sort_order')
            ->get();
    }

    /** @return Collection<int, ServiceUnit> */
    public function activeUnits(): Collection
    {
        return ServiceUnit::query()->where('is_active', true)->orderBy('code')->get();
    }

    public function updateRoutingRule(
        User $admin,
        int $categoryId,
        ?int $serviceUnitId,
        int $slaBusinessDays,
        ?string $prodi = null,
    ): RoutingRule {
        if (! $admin->hasRole(Role::ADMIN_PORTAL)) {
            throw new InvalidArgumentException('Hanya Admin Portal yang dapat mengubah aturan routing.');
        }

        if ($slaBusinessDays < 1 || $slaBusinessDays > 30) {
            throw new InvalidArgumentException('Target SLA harus antara 1 sampai 30 hari kerja.');
        }

        $category = TicketCategory::query()->findOrFail($categoryId);
        if ($category->redirect_url !== null) {
            throw new InvalidArgumentException('Kategori pengalihan ke Facility tidak menggunakan aturan antrean tiket.');
        }

        $normalizedProdi = $prodi !== null && trim($prodi) !== '' ? trim($prodi) : null;

        $rule = RoutingRule::query()->firstOrNew([
            'category_id' => $category->id,
            'prodi' => $normalizedProdi,
        ]);

        $oldValues = $rule->exists
            ? $rule->only(['service_unit_id', 'sla_business_days', 'prodi'])
            : null;

        $rule->fill([
            'service_unit_id' => $serviceUnitId,
            'sla_business_days' => $slaBusinessDays,
            'sla_hours' => $slaBusinessDays * 24,
            'is_active' => true,
        ]);
        $rule->save();

        if ($oldValues === null || $oldValues['service_unit_id'] !== $serviceUnitId || (int) $oldValues['sla_business_days'] !== $slaBusinessDays) {
            $this->audit->record(
                $admin->id,
                'routing_rule.updated',
                'routing_rule',
                $rule->id,
                $oldValues,
                [
                    'category' => $category->name,
                    'prodi' => $normalizedProdi,
                    'service_unit_id' => $serviceUnitId,
                    'sla_business_days' => $slaBusinessDays,
                ],
            );
        }

        return $rule;
    }

    /**
     * @param  array{
     *     category_id?: ?int,
     *     service_unit_id?: ?int,
     *     question: string,
     *     answer: string,
     *     keywords?: ?string,
     *     slug?: ?string,
     *     is_featured?: bool,
     *     sort_order?: int,
     *     is_active?: bool,
     *     reference_links?: ?array<int, mixed>,
     *     attachment?: ?UploadedFile,
     *     remove_attachment?: bool
     * }  $data
     */
    public function saveFaq(User $actor, array $data, ?int $faqId = null): Faq
    {
        $faq = $faqId !== null ? Faq::query()->findOrFail($faqId) : new Faq;
        $oldValues = $faq->exists ? $faq->only(['category_id', 'service_unit_id', 'question', 'answer', 'keywords', 'is_active', 'is_featured']) : null;

        $question = trim($data['question']);
        $slugSource = ! empty($data['slug'])
            ? (string) $data['slug']
            : ($faq->exists && ! empty($faq->slug) ? (string) $faq->slug : $question);
        $slug = $this->generateUniqueFaqSlug($slugSource, $faq->exists ? $faq->id : null);

        $referenceLinks = array_key_exists('reference_links', $data)
            ? $this->sanitizeReferenceLinks($data['reference_links'])
            : $faq->reference_links;

        $attachmentData = [
            'attachment_path' => $faq->attachment_path,
            'attachment_name' => $faq->attachment_name,
            'attachment_mime' => $faq->attachment_mime,
            'attachment_size' => $faq->attachment_size,
        ];

        if (! empty($data['remove_attachment']) && $faq->attachment_path) {
            Storage::disk('local')->delete($faq->attachment_path);
            $attachmentData = [
                'attachment_path' => null,
                'attachment_name' => null,
                'attachment_mime' => null,
                'attachment_size' => null,
            ];
        }

        if (isset($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
            $file = $data['attachment'];
            $extension = strtolower($file->getClientOriginalExtension());
            $mime = strtolower((string) $file->getClientMimeType());

            if ($extension !== 'pdf' && $mime !== 'application/pdf') {
                throw new InvalidArgumentException('Lampiran panduan FAQ harus berupa berkas PDF.');
            }

            if ((int) ($file->getSize() ?? 0) > self::MAX_FAQ_ATTACHMENT_BYTES) {
                throw new InvalidArgumentException('Ukuran berkas panduan FAQ maksimal 5 MB.');
            }

            if ($faq->attachment_path) {
                Storage::disk('local')->delete($faq->attachment_path);
            }

            $storedPath = $file->store('portal/faqs', 'local');
            $attachmentData = [
                'attachment_path' => $storedPath,
                'attachment_name' => $file->getClientOriginalName(),
                'attachment_mime' => $file->getClientMimeType() ?: 'application/pdf',
                'attachment_size' => (int) ($file->getSize() ?? 0),
            ];
        }

        $faq->fill([
            'category_id' => $data['category_id'] ?? null,
            'service_unit_id' => $data['service_unit_id'] ?? null,
            'slug' => $slug,
            'question' => $question,
            'answer' => trim($data['answer']),
            'keywords' => isset($data['keywords']) ? trim((string) $data['keywords']) : null,
            'is_featured' => array_key_exists('is_featured', $data) ? (bool) $data['is_featured'] : (bool) ($faq->is_featured ?? false),
            'sort_order' => array_key_exists('sort_order', $data) ? (int) $data['sort_order'] : (int) ($faq->sort_order ?? 0),
            'reference_links' => $referenceLinks,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            'created_by' => $faq->exists ? $faq->created_by : $actor->id,
            ...$attachmentData,
        ]);
        $faq->save();

        $this->audit->record(
            $actor->id,
            $oldValues === null ? 'faq.created' : 'faq.updated',
            'faq',
            $faq->id,
            $oldValues,
            $faq->only(['category_id', 'service_unit_id', 'question', 'is_active', 'is_featured']),
        );

        return $faq;
    }

    public function toggleFaq(User $actor, int $faqId): Faq
    {
        $faq = Faq::query()->findOrFail($faqId);
        $old = ['is_active' => $faq->is_active];
        $faq->update(['is_active' => ! $faq->is_active]);

        $this->audit->record(
            $actor->id,
            'faq.toggled',
            'faq',
            $faq->id,
            $old,
            ['is_active' => $faq->is_active],
        );

        return $faq;
    }

    /**
     * @param  array{
     *     name?: string,
     *     description?: ?string,
     *     operational_hours?: ?string,
     *     location?: ?string,
     *     contact_info?: ?string,
     *     is_active?: bool
     * }  $data
     */
    public function updateServiceUnit(User $admin, int $unitId, array $data): ServiceUnit
    {
        if (! $admin->hasRole(Role::ADMIN_PORTAL)) {
            throw new InvalidArgumentException('Hanya Admin Portal yang dapat mengubah profil unit layanan.');
        }

        $unit = ServiceUnit::query()->findOrFail($unitId);
        $oldValues = $unit->only(['name', 'description', 'operational_hours', 'location', 'contact_info', 'is_active']);

        $updates = [];
        foreach (['name', 'description', 'operational_hours', 'location', 'contact_info'] as $field) {
            if (array_key_exists($field, $data)) {
                $val = $data[$field];
                $updates[$field] = $val !== null ? trim((string) $val) : null;
            }
        }
        if (array_key_exists('is_active', $data)) {
            $updates['is_active'] = (bool) $data['is_active'];
        }

        if ($updates !== []) {
            $unit->update($updates);
            $this->audit->record(
                $admin->id,
                'service_unit.updated',
                'service_unit',
                $unit->id,
                $oldValues,
                $unit->only(['name', 'description', 'operational_hours', 'location', 'contact_info', 'is_active']),
            );
        }

        return $unit->fresh();
    }

    public function addUnitMember(User $admin, int $unitId, int $userId, bool $isCoordinator = false): ServiceUnitMember
    {
        if (! $admin->hasRole(Role::ADMIN_PORTAL)) {
            throw new InvalidArgumentException('Hanya Admin Portal yang dapat mengelola anggota unit layanan.');
        }

        $unit = ServiceUnit::query()->findOrFail($unitId);
        $user = User::query()->findOrFail($userId);

        $member = ServiceUnitMember::query()->updateOrCreate(
            [
                'service_unit_id' => $unit->id,
                'user_id' => $user->id,
            ],
            [
                'is_coordinator' => $isCoordinator,
            ],
        );

        $this->audit->record(
            $admin->id,
            'service_unit_member.added',
            'service_unit',
            $unit->id,
            null,
            [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'is_coordinator' => $isCoordinator,
            ],
        );

        return $member;
    }

    public function removeUnitMember(User $admin, int $unitId, int $userId): void
    {
        if (! $admin->hasRole(Role::ADMIN_PORTAL)) {
            throw new InvalidArgumentException('Hanya Admin Portal yang dapat mengelola anggota unit layanan.');
        }

        $member = ServiceUnitMember::query()
            ->where('service_unit_id', $unitId)
            ->where('user_id', $userId)
            ->firstOrFail();

        $old = [
            'user_id' => $member->user_id,
            'is_coordinator' => (bool) $member->is_coordinator,
        ];

        $member->delete();

        $this->audit->record(
            $admin->id,
            'service_unit_member.removed',
            'service_unit',
            $unitId,
            $old,
            null,
        );
    }

    /** @return Collection<int, AuditLog> */
    public function recentRoutingAudits(int $limit = 15): Collection
    {
        return AuditLog::query()
            ->whereIn('object_type', ['routing_rule', 'faq', 'service_unit', 'chatbot_log'])
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    private function generateUniqueFaqSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug(mb_strimwidth($source, 0, 120, ''));
        if ($base === '') {
            $base = 'faq';
        }

        $candidate = $base;
        $counter = 2;

        while (
            Faq::query()
                ->where('slug', $candidate)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $suffix = '-'.$counter;
            $candidate = mb_strimwidth($base, 0, 140 - strlen($suffix), '').$suffix;
            $counter++;
        }

        return $candidate;
    }

    /**
     * @return ?list<array{label: string, url: string}>
     */
    private function sanitizeReferenceLinks(mixed $links): ?array
    {
        if (! is_array($links) || $links === []) {
            return null;
        }

        $clean = [];
        foreach ($links as $item) {
            if (is_string($item)) {
                $url = trim($item);
                $label = $url;
            } elseif (is_array($item)) {
                $url = trim((string) ($item['url'] ?? ''));
                $label = trim((string) ($item['label'] ?? $url));
            } else {
                continue;
            }

            if ($url === '') {
                continue;
            }

            if (preg_match('/^https?:\/\//i', $url) !== 1 || filter_var($url, FILTER_VALIDATE_URL) === false) {
                throw new InvalidArgumentException('Tautan referensi hanya boleh menggunakan URL http:// atau https:// yang valid.');
            }

            $clean[] = [
                'label' => $label !== '' ? $label : $url,
                'url' => $url,
            ];
        }

        return $clean !== [] ? $clean : null;
    }
}
