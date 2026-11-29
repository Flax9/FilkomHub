<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\RoutingRule;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\ServiceUnitMember;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Services\ChatbotService;
use App\Modules\Portal\Services\RoutingAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Pengaturan Routing & SLA, pengelolaan FAQ, kandidat FAQ dari pertanyaan tak terjawab,
 * metadata & anggota unit layanan, serta audit log routing (SCR-10).
 */
#[Layout('layouts.app')]
#[Title('Routing & SLA')]
class RoutingAndFaqAdmin extends Component
{
    use WithFileUploads;

    /** @var array<int, array{service_unit_id: string, sla_business_days: int}> */
    public array $rules = [];

    /** @var array<int, array<string, array{service_unit_id: string, sla_business_days: int}>> */
    public array $prodiRules = [];

    public ?int $editingFaqId = null;

    public string $faqCategoryId = '';

    public string $faqServiceUnitId = '';

    public string $faqQuestion = '';

    public string $faqAnswer = '';

    public string $faqKeywords = '';

    public bool $faqIsFeatured = false;

    /** @var list<array{label: string, url: string}> */
    public array $faqReferenceLinks = [];

    /** @var mixed */
    public $faqAttachment = null;

    public ?string $existingFaqAttachmentName = null;

    public bool $removeFaqAttachment = false;

    public ?int $promotingLogId = null;

    public string $selectedUnitId = '';

    public string $unitName = '';

    public string $unitOperationalHours = '';

    public string $unitLocation = '';

    public string $unitContactInfo = '';

    public string $unitDescription = '';

    public string $newMemberUserId = '';

    public bool $newMemberIsCoordinator = false;

    public function mount(RoutingAdminService $admin): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);
        $this->loadRuleInputs($admin);

        $firstUnit = $admin->activeUnits()->first();
        if ($firstUnit !== null) {
            $this->selectedUnitId = (string) $firstUnit->id;
            $this->loadSelectedUnit($firstUnit);
        }
    }

    public function saveRouting(RoutingAdminService $admin): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        foreach ($this->rules as $categoryId => $row) {
            $unitId = ($row['service_unit_id'] ?? '') !== '' ? (int) $row['service_unit_id'] : null;
            $sla = max(1, min(30, (int) ($row['sla_business_days'] ?? 2)));
            $admin->updateRoutingRule($user, (int) $categoryId, $unitId, $sla, null);
        }

        foreach ($this->prodiRules as $categoryId => $prodiMap) {
            foreach ($prodiMap as $prodi => $row) {
                $unitId = ($row['service_unit_id'] ?? '') !== '' ? (int) $row['service_unit_id'] : null;
                $sla = max(1, min(30, (int) ($row['sla_business_days'] ?? 2)));
                $admin->updateRoutingRule($user, (int) $categoryId, $unitId, $sla, (string) $prodi);
            }
        }

        $this->loadRuleInputs($admin);
        $this->dispatch('toast', message: 'Aturan routing dan SLA diperbarui untuk tiket baru.');
    }

    public function updatedFaqCategoryId(string $value): void
    {
        if ($value === '') {
            return;
        }

        $rule = RoutingRule::query()
            ->where('category_id', (int) $value)
            ->orderByRaw('CASE WHEN prodi IS NULL THEN 0 ELSE 1 END')
            ->first();

        if ($rule?->service_unit_id !== null) {
            $this->faqServiceUnitId = (string) $rule->service_unit_id;
        }
    }

    public function startPromote(int $logId, string $question): void
    {
        $this->editingFaqId = null;
        $this->promotingLogId = $logId;
        $this->faqQuestion = $question;
        $this->faqAnswer = '';
        $this->faqKeywords = '';
        $this->faqIsFeatured = false;
        $this->faqReferenceLinks = [];
        $this->faqAttachment = null;
        $this->existingFaqAttachmentName = null;
        $this->removeFaqAttachment = false;
    }

    public function startEditFaq(int $faqId): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);

        $faq = Faq::query()->findOrFail($faqId);

        $this->editingFaqId = $faq->id;
        $this->promotingLogId = null;
        $this->faqCategoryId = $faq->category_id !== null ? (string) $faq->category_id : '';
        $this->faqServiceUnitId = $faq->service_unit_id !== null ? (string) $faq->service_unit_id : '';
        $this->faqQuestion = $faq->question;
        $this->faqAnswer = $faq->answer;
        $this->faqKeywords = (string) ($faq->keywords ?? '');
        $this->faqIsFeatured = (bool) $faq->is_featured;
        $this->faqReferenceLinks = $faq->safeReferenceLinks();
        $this->faqAttachment = null;
        $this->existingFaqAttachmentName = $faq->attachment_name;
        $this->removeFaqAttachment = false;
        $this->resetValidation();
    }

    public function cancelFaqEdit(): void
    {
        $this->reset([
            'editingFaqId',
            'promotingLogId',
            'faqCategoryId',
            'faqServiceUnitId',
            'faqQuestion',
            'faqAnswer',
            'faqKeywords',
            'faqIsFeatured',
            'faqReferenceLinks',
            'faqAttachment',
            'existingFaqAttachmentName',
            'removeFaqAttachment',
        ]);
        $this->resetValidation();
    }

    public function addReferenceLink(): void
    {
        $this->faqReferenceLinks[] = ['label' => '', 'url' => ''];
    }

    public function removeReferenceLink(int $index): void
    {
        unset($this->faqReferenceLinks[$index]);
        $this->faqReferenceLinks = array_values($this->faqReferenceLinks);
    }

    public function markRemoveFaqAttachment(): void
    {
        $this->removeFaqAttachment = true;
        $this->existingFaqAttachmentName = null;
        $this->faqAttachment = null;
    }

    public function dismissCandidate(int $logId, ChatbotService $chatbot): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        $chatbot->dismissCandidate($user, $logId);
        if ($this->promotingLogId === $logId) {
            $this->promotingLogId = null;
        }

        $this->dispatch('toast', message: 'Kandidat pertanyaan diabaikan.');
    }

    public function saveFaq(RoutingAdminService $admin, ChatbotService $chatbot): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        $this->faqReferenceLinks = array_values(array_filter(
            $this->faqReferenceLinks,
            static fn (array $item): bool => trim((string) ($item['label'] ?? '')) !== '' || trim((string) ($item['url'] ?? '')) !== '',
        ));

        $this->validate([
            'faqCategoryId' => ['nullable', 'integer', Rule::exists(TicketCategory::class, 'id')],
            'faqServiceUnitId' => ['nullable', 'integer', Rule::exists(ServiceUnit::class, 'id')],
            'faqQuestion' => ['required', 'string', 'min:5'],
            'faqAnswer' => ['required', 'string', 'min:5'],
            'faqKeywords' => ['nullable', 'string', 'max:255'],
            'faqIsFeatured' => ['boolean'],
            'faqReferenceLinks.*.label' => ['nullable', 'string', 'max:120'],
            'faqReferenceLinks.*.url' => ['required', 'url', 'regex:/^https?:\/\//i', 'max:500'],
            'faqAttachment' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'faqQuestion.required' => 'Pertanyaan FAQ wajib diisi.',
            'faqAnswer.required' => 'Jawaban FAQ wajib diisi.',
            'faqReferenceLinks.*.url.required' => 'URL tautan referensi wajib diisi.',
            'faqReferenceLinks.*.url.url' => 'Format URL tautan referensi tidak valid.',
            'faqReferenceLinks.*.url.regex' => 'Tautan referensi harus menggunakan http:// atau https://.',
            'faqAttachment.mimes' => 'Lampiran panduan FAQ harus berupa berkas PDF.',
            'faqAttachment.max' => 'Ukuran berkas panduan FAQ maksimal 5 MB.',
        ]);

        $payload = [
            'category_id' => $this->faqCategoryId !== '' ? (int) $this->faqCategoryId : null,
            'service_unit_id' => $this->faqServiceUnitId !== '' ? (int) $this->faqServiceUnitId : null,
            'question' => $this->faqQuestion,
            'answer' => $this->faqAnswer,
            'keywords' => $this->faqKeywords !== '' ? $this->faqKeywords : null,
            'is_featured' => $this->faqIsFeatured,
            'reference_links' => $this->faqReferenceLinks !== [] ? $this->faqReferenceLinks : null,
            'attachment' => $this->faqAttachment,
            'remove_attachment' => $this->removeFaqAttachment,
        ];

        if ($this->promotingLogId !== null) {
            $chatbot->promoteCandidateToFaq($user, $this->promotingLogId, $payload);
        } else {
            $admin->saveFaq($user, $payload, $this->editingFaqId);
        }

        $this->cancelFaqEdit();
        $this->dispatch('toast', message: 'FAQ berhasil disimpan dan aktif di chatbot.');
    }

    public function toggleFaq(int $faqId, RoutingAdminService $admin): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);
        $admin->toggleFaq(auth()->user(), $faqId);
        $this->dispatch('toast', message: 'Status FAQ diperbarui.');
    }

    public function updatedSelectedUnitId(string $value): void
    {
        if ($value === '') {
            $this->reset(['unitName', 'unitOperationalHours', 'unitLocation', 'unitContactInfo', 'unitDescription']);

            return;
        }

        $unit = ServiceUnit::query()->find((int) $value);
        if ($unit !== null) {
            $this->loadSelectedUnit($unit);
        }
    }

    public function saveUnitMetadata(RoutingAdminService $admin): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        $this->validate([
            'selectedUnitId' => ['required', 'integer', Rule::exists(ServiceUnit::class, 'id')],
            'unitName' => ['required', 'string', 'max:150'],
            'unitOperationalHours' => ['nullable', 'string', 'max:150'],
            'unitLocation' => ['nullable', 'string', 'max:150'],
            'unitContactInfo' => ['nullable', 'string', 'max:150'],
            'unitDescription' => ['nullable', 'string', 'max:1000'],
        ], [
            'unitName.required' => 'Nama unit layanan wajib diisi.',
        ]);

        $unit = $admin->updateServiceUnit($user, (int) $this->selectedUnitId, [
            'name' => $this->unitName,
            'operational_hours' => $this->unitOperationalHours !== '' ? $this->unitOperationalHours : null,
            'location' => $this->unitLocation !== '' ? $this->unitLocation : null,
            'contact_info' => $this->unitContactInfo !== '' ? $this->unitContactInfo : null,
            'description' => $this->unitDescription !== '' ? $this->unitDescription : null,
        ]);

        $this->loadSelectedUnit($unit);
        $this->dispatch('toast', message: 'Metadata unit layanan diperbarui.');
    }

    public function addUnitMember(RoutingAdminService $admin): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        $this->validate([
            'selectedUnitId' => ['required', 'integer', Rule::exists(ServiceUnit::class, 'id')],
            'newMemberUserId' => ['required', 'integer', Rule::exists(User::class, 'id')],
        ], [
            'newMemberUserId.required' => 'Pilih pengguna yang akan ditambahkan.',
        ]);

        $admin->addUnitMember(
            $user,
            (int) $this->selectedUnitId,
            (int) $this->newMemberUserId,
            $this->newMemberIsCoordinator,
        );

        $this->reset(['newMemberUserId', 'newMemberIsCoordinator']);
        $this->dispatch('toast', message: 'Anggota unit layanan ditambahkan.');
    }

    public function removeUnitMember(int $userId, RoutingAdminService $admin): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        if ($this->selectedUnitId === '') {
            return;
        }

        $admin->removeUnitMember($user, (int) $this->selectedUnitId, $userId);
        $this->dispatch('toast', message: 'Anggota unit layanan dihapus.');
    }

    public function render(RoutingAdminService $admin, ChatbotService $chatbot): View
    {
        $audits = $admin->recentRoutingAudits();
        $actorNames = User::query()
            ->whereIn('id', $audits->pluck('actor_id')->filter()->unique()->all())
            ->pluck('name', 'id')
            ->all();

        $selectedUnitMembers = collect();
        $memberUsers = [];
        if ($this->selectedUnitId !== '') {
            $selectedUnitMembers = ServiceUnitMember::query()
                ->where('service_unit_id', (int) $this->selectedUnitId)
                ->orderByDesc('is_coordinator')
                ->orderBy('id')
                ->get();

            $memberUsers = User::query()
                ->whereIn('id', $selectedUnitMembers->pluck('user_id')->all())
                ->get(['id', 'name', 'email'])
                ->keyBy('id')
                ->all();
        }

        $availableUsers = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('portal::livewire.routing-and-faq-admin', [
            'categories' => $admin->listCategoriesWithRules(),
            'units' => $admin->activeUnits(),
            'faqs' => Faq::query()->with(['category', 'serviceUnit'])->latest('id')->get(),
            'candidates' => $chatbot->unansweredCandidates(),
            'audits' => $audits,
            'actorNames' => $actorNames,
            'selectedUnitMembers' => $selectedUnitMembers,
            'memberUsers' => $memberUsers,
            'availableUsers' => $availableUsers,
        ]);
    }

    private function loadRuleInputs(RoutingAdminService $admin): void
    {
        $this->rules = [];
        $this->prodiRules = [];

        foreach ($admin->listCategoriesWithRules() as $cat) {
            if ($cat->redirect_url !== null) {
                continue;
            }

            $fallback = $cat->routingRules->firstWhere('prodi', null) ?? $cat->routingRules->first();
            $this->rules[$cat->id] = [
                'service_unit_id' => $fallback?->service_unit_id ? (string) $fallback->service_unit_id : '',
                'sla_business_days' => (int) ($fallback?->sla_business_days ?? 3),
            ];

            foreach ($cat->routingRules->whereNotNull('prodi') as $prodiRule) {
                $prodi = (string) $prodiRule->prodi;
                $this->prodiRules[$cat->id][$prodi] = [
                    'service_unit_id' => $prodiRule->service_unit_id ? (string) $prodiRule->service_unit_id : '',
                    'sla_business_days' => (int) ($prodiRule->sla_business_days ?? 2),
                ];
            }
        }
    }

    private function loadSelectedUnit(ServiceUnit $unit): void
    {
        $this->unitName = (string) $unit->name;
        $this->unitOperationalHours = (string) ($unit->operational_hours ?? '');
        $this->unitLocation = (string) ($unit->location ?? '');
        $this->unitContactInfo = (string) ($unit->contact_info ?? '');
        $this->unitDescription = (string) ($unit->description ?? '');
    }
}
