<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\TopicRecommender;
use App\Modules\Portal\Models\RoutingRule;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Triase tiket Admin Portal (SCR-09): meneruskan tiket kategori Lainnya atau hasil eskalasi
 * yang belum memiliki unit penanganan, disertai rekomendasi topik dan koreksi kategori.
 */
#[Layout('layouts.app')]
#[Title('Triase tiket')]
class TicketTriage extends Component
{
    /** @var array<int, string> */
    public array $selectedUnit = [];

    /** @var array<int, string> */
    public array $selectedCategory = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);
    }

    public function applySuggestion(int $ticketId, int $categoryId, int $unitId = 0): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);

        $this->selectedCategory[$ticketId] = (string) $categoryId;
        if ($unitId > 0) {
            $this->selectedUnit[$ticketId] = (string) $unitId;
        }
    }

    public function assign(int $ticketId, TicketService $tickets): void
    {
        abort_unless(auth()->user()->hasRole(Role::ADMIN_PORTAL), 403);

        $this->validate([
            "selectedUnit.{$ticketId}" => ['required', 'integer', Rule::exists(ServiceUnit::class, 'id')],
            "selectedCategory.{$ticketId}" => ['nullable', 'integer', Rule::exists(TicketCategory::class, 'id')],
        ], [
            "selectedUnit.{$ticketId}.required" => 'Pilih unit tujuan terlebih dahulu.',
            "selectedUnit.{$ticketId}.exists" => 'Unit tujuan tidak valid.',
            "selectedCategory.{$ticketId}.exists" => 'Kategori yang dipilih tidak valid.',
        ]);

        $unitId = (int) $this->selectedUnit[$ticketId];
        $rawCategory = $this->selectedCategory[$ticketId] ?? '';
        $categoryId = ($rawCategory !== '' && is_numeric($rawCategory)) ? (int) $rawCategory : null;

        $ticket = Ticket::query()->findOrFail($ticketId);
        $tickets->assignFromTriage(auth()->user(), $ticket, $unitId, $categoryId);
        unset($this->selectedUnit[$ticketId], $this->selectedCategory[$ticketId]);

        $this->dispatch('toast', message: 'Tiket diteruskan ke unit layanan.');
    }

    public function render(TicketService $tickets, TopicRecommender $recommender): View
    {
        $list = $tickets->listTriage();
        $requesterNames = User::query()
            ->whereIn('id', $list->pluck('student_id')->unique()->all())
            ->pluck('name', 'id')
            ->all();

        $categories = TicketCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $categoriesPayload = $categories->map(static fn (TicketCategory $cat): array => [
            'id' => $cat->id,
            'slug' => $cat->slug,
            'name' => $cat->name,
            'group_name' => $cat->group_name,
            'is_active' => (bool) $cat->is_active,
        ])->values()->all();

        $defaultUnitsByCategory = RoutingRule::query()
            ->where('is_active', true)
            ->whereNull('prodi')
            ->whereNotNull('service_unit_id')
            ->pluck('service_unit_id', 'category_id')
            ->all();

        $suggestions = [];
        foreach ($list as $ticket) {
            $recs = $recommender->recommend(
                trim($ticket->topic.' '.$ticket->description),
                $categoriesPayload,
                1,
            );
            if ($recs !== []) {
                $rec = $recs[0];
                $rec['suggested_unit_id'] = (int) ($defaultUnitsByCategory[$rec['id']] ?? 0);
                $suggestions[$ticket->id] = $rec;
            }
        }

        return view('portal::livewire.ticket-triage', [
            'tickets' => $list,
            'units' => ServiceUnit::query()->where('is_active', true)->orderBy('code')->get(),
            'categories' => $categories,
            'requesterNames' => $requesterNames,
            'suggestions' => $suggestions,
        ]);
    }
}
