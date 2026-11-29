<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Services\KnowledgeBaseService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Direktori Basis Pengetahuan & Standar Layanan Unit FILKOM.
 */
#[Layout('layouts.app')]
#[Title('Basis Pengetahuan')]
class KnowledgeBaseIndex extends Component
{
    #[Url]
    public string $q = '';

    #[Url]
    public string $grup = '';

    #[Url]
    public string $topik = '';

    #[Url]
    public string $unit = '';

    #[Url(except: 'artikel')]
    public string $tab = 'artikel';

    public function resetFilters(): void
    {
        $this->q = '';
        $this->grup = '';
        $this->topik = '';
        $this->unit = '';
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['artikel', 'unit'], true) ? $tab : 'artikel';
    }

    public function render(KnowledgeBaseService $kb): View
    {
        $categoryId = $this->topik !== '' && ctype_digit($this->topik) ? (int) $this->topik : null;
        $unitId = $this->unit !== '' && ctype_digit($this->unit) ? (int) $this->unit : null;

        $groups = $kb->browse(
            search: $this->q !== '' ? $this->q : null,
            group: $this->grup !== '' ? $this->grup : null,
            categoryId: $categoryId,
            unitId: $unitId,
        );

        $directory = $kb->serviceDirectory();
        $unitSlaMap = [];
        foreach ($directory as $entry) {
            $unitSlaMap[$entry['unit']->id] = $entry['sla_label'];
        }

        $categories = TicketCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'group_name', 'slug']);

        $groupOptions = $categories
            ->pluck('group_name')
            ->filter()
            ->unique()
            ->values();

        $units = ServiceUnit::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $totalArticles = collect($groups)->sum(fn (array $bucket) => $bucket['articles']->count());

        return view('portal::livewire.knowledge-base-index', [
            'groups' => $groups,
            'directory' => $directory,
            'unitSlaMap' => $unitSlaMap,
            'groupOptions' => $groupOptions,
            'categories' => $categories,
            'units' => $units,
            'totalArticles' => $totalArticles,
        ]);
    }
}
