<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Models\AuditLog;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\RoutingRule;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\TicketCategory;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Pengelolaan tabel routing & SLA serta daftar FAQ oleh Admin Portal / staf unit
 * tanpa mengubah kode program (POR-F-25, POR-F-31, POR-NF-09, POR-NF-13).
 */
class RoutingAdminService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /** @return Collection<int, TicketCategory> */
    public function listCategoriesWithRules(): Collection
    {
        return TicketCategory::query()
            ->with(['routingRules' => fn ($q) => $q->whereNull('prodi')->with('serviceUnit')])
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

        $rule = RoutingRule::query()->firstOrNew([
            'category_id' => $category->id,
            'prodi' => null,
        ]);

        $oldValues = $rule->exists
            ? $rule->only(['service_unit_id', 'sla_business_days'])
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
                    'service_unit_id' => $serviceUnitId,
                    'sla_business_days' => $slaBusinessDays,
                ],
            );
        }

        return $rule;
    }

    /**
     * @param  array{category_id?: ?int, service_unit_id?: ?int, question: string, answer: string, keywords?: ?string}  $data
     */
    public function saveFaq(User $actor, array $data, ?int $faqId = null): Faq
    {
        $faq = $faqId !== null ? Faq::query()->findOrFail($faqId) : new Faq;
        $oldValues = $faq->exists ? $faq->only(['category_id', 'question', 'answer', 'keywords', 'is_active']) : null;

        $faq->fill([
            'category_id' => $data['category_id'] ?? null,
            'service_unit_id' => $data['service_unit_id'] ?? null,
            'question' => trim($data['question']),
            'answer' => trim($data['answer']),
            'keywords' => isset($data['keywords']) ? trim((string) $data['keywords']) : null,
            'is_active' => true,
            'created_by' => $faq->exists ? $faq->created_by : $actor->id,
        ]);
        $faq->save();

        $this->audit->record(
            $actor->id,
            $oldValues === null ? 'faq.created' : 'faq.updated',
            'faq',
            $faq->id,
            $oldValues,
            $faq->only(['category_id', 'question', 'is_active']),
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

    /** @return Collection<int, AuditLog> */
    public function recentRoutingAudits(int $limit = 15): Collection
    {
        return AuditLog::query()
            ->whereIn('object_type', ['routing_rule', 'faq'])
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }
}
