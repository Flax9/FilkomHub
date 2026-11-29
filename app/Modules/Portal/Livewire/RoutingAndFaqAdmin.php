<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Services\ChatbotService;
use App\Modules\Portal\Services\RoutingAdminService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pengaturan Routing & SLA, pengelolaan FAQ, kandidat FAQ dari pertanyaan tak terjawab,
 * serta audit log routing (SCR-10).
 */
#[Layout('layouts.app')]
#[Title('Routing & SLA')]
class RoutingAndFaqAdmin extends Component
{
    /** @var array<int, array{service_unit_id: string, sla_business_days: int}> */
    public array $rules = [];

    public string $faqCategoryId = '';

    public string $faqQuestion = '';

    public string $faqAnswer = '';

    public string $faqKeywords = '';

    public ?int $promotingLogId = null;

    public function mount(RoutingAdminService $admin): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);
        $this->loadRuleInputs($admin);
    }

    public function saveRouting(RoutingAdminService $admin): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        foreach ($this->rules as $categoryId => $row) {
            $unitId = ($row['service_unit_id'] ?? '') !== '' ? (int) $row['service_unit_id'] : null;
            $sla = max(1, (int) ($row['sla_business_days'] ?? 2));
            $admin->updateRoutingRule($user, (int) $categoryId, $unitId, $sla);
        }

        $this->loadRuleInputs($admin);
        $this->dispatch('toast', message: 'Aturan routing dan SLA diperbarui untuk tiket baru.');
    }

    public function startPromote(int $logId, string $question): void
    {
        $this->promotingLogId = $logId;
        $this->faqQuestion = $question;
        $this->faqAnswer = '';
        $this->faqKeywords = '';
    }

    public function saveFaq(RoutingAdminService $admin, ChatbotService $chatbot): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole(Role::ADMIN_PORTAL), 403);

        $this->validate([
            'faqQuestion' => ['required', 'string', 'min:5'],
            'faqAnswer' => ['required', 'string', 'min:5'],
            'faqKeywords' => ['nullable', 'string', 'max:255'],
        ], [
            'faqQuestion.required' => 'Pertanyaan FAQ wajib diisi.',
            'faqAnswer.required' => 'Jawaban FAQ wajib diisi.',
        ]);

        $payload = [
            'category_id' => $this->faqCategoryId !== '' ? (int) $this->faqCategoryId : null,
            'service_unit_id' => null,
            'question' => $this->faqQuestion,
            'answer' => $this->faqAnswer,
            'keywords' => $this->faqKeywords !== '' ? $this->faqKeywords : null,
        ];

        if ($this->promotingLogId !== null) {
            $chatbot->promoteCandidateToFaq($user, $this->promotingLogId, $payload);
        } else {
            $admin->saveFaq($user, $payload);
        }

        $this->reset(['faqCategoryId', 'faqQuestion', 'faqAnswer', 'faqKeywords', 'promotingLogId']);
        $this->dispatch('toast', message: 'FAQ berhasil disimpan dan aktif di chatbot.');
    }

    public function toggleFaq(int $faqId, RoutingAdminService $admin): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);
        $admin->toggleFaq(auth()->user(), $faqId);
        $this->dispatch('toast', message: 'Status FAQ diperbarui.');
    }

    public function render(RoutingAdminService $admin, ChatbotService $chatbot): View
    {
        $audits = $admin->recentRoutingAudits();
        $actorNames = User::query()
            ->whereIn('id', $audits->pluck('actor_id')->filter()->unique()->all())
            ->pluck('name', 'id')
            ->all();

        return view('portal::livewire.routing-and-faq-admin', [
            'categories' => $admin->listCategoriesWithRules(),
            'units' => $admin->activeUnits(),
            'faqs' => Faq::query()->with('category')->latest('id')->get(),
            'candidates' => $chatbot->unansweredCandidates(),
            'audits' => $audits,
            'actorNames' => $actorNames,
        ]);
    }

    private function loadRuleInputs(RoutingAdminService $admin): void
    {
        $this->rules = [];
        foreach ($admin->listCategoriesWithRules() as $cat) {
            if ($cat->redirect_url !== null) {
                continue;
            }
            $rule = $cat->routingRules->first();
            $this->rules[$cat->id] = [
                'service_unit_id' => $rule?->service_unit_id ? (string) $rule->service_unit_id : '',
                'sla_business_days' => (int) ($rule?->sla_business_days ?? 3),
            ];
        }
    }
}
