<?php

namespace App\Modules\Advisor\Livewire;

use App\Core\Models\User;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Services\Domain\Cluster;
use App\Modules\Advisor\Services\PortfolioService;
use App\Modules\Advisor\Support\ValidationMessages;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Antrean verifikasi portofolio Staf ULT (ADV-F-08). Hanya peran staf_ult (lihat routes).
 * Dokumen tertua diperiksa lebih dulu.
 */
#[Layout('layouts.app')]
#[Title('Verifikasi portofolio')]
class PortfolioVerificationQueue extends Component
{
    #[Url(as: 'status')]
    public string $status = PortfolioDocument::STATUS_MENUNGGU;

    public ?int $reviewingId = null;

    public string|int $points = '';

    public string $reason = '';

    public ?string $errorMessage = null;

    public function updatedStatus(): void
    {
        if (! in_array($this->status, PortfolioDocument::STATUSES, true)) {
            $this->status = PortfolioDocument::STATUS_MENUNGGU;
        }
        $this->closeReview();
    }

    public function review(int $documentId): void
    {
        $document = PortfolioDocument::query()->findOrFail($documentId);
        $this->reviewingId = $document->id;
        $this->points = $document->requestedPoints();
        $this->reason = '';
        $this->errorMessage = null;
        $this->resetValidation();
    }

    public function closeReview(): void
    {
        $this->reset(['reviewingId', 'points', 'reason', 'errorMessage']);
        $this->resetValidation();
    }

    public function approve(PortfolioService $portfolio): void
    {
        $this->validate(['points' => ['required', 'integer', 'between:0,100']], ValidationMessages::id(), ['points' => 'poin SKM']);

        $this->decide(fn () => $portfolio->approve((int) $this->reviewingId, (int) auth()->id(), (int) $this->points), 'Dokumen diverifikasi');
    }

    public function reject(PortfolioService $portfolio): void
    {
        $this->decide(fn () => $portfolio->reject((int) $this->reviewingId, (int) auth()->id(), $this->reason), 'Dokumen ditolak, mahasiswa diberi tahu');
    }

    public function render(): View
    {
        $status = in_array($this->status, PortfolioDocument::STATUSES, true) ? $this->status : PortfolioDocument::STATUS_MENUNGGU;

        $query = PortfolioDocument::query()->with('profile')->where('status', $status);
        $documents = $status === PortfolioDocument::STATUS_MENUNGGU
            ? $query->oldest()->get()
            : $query->latest('verified_at')->limit(50)->get();

        $studentIds = $documents->pluck('profile.student_id')->filter()->unique();

        return view('advisor::livewire.portfolio-verification', [
            'documents' => $documents,
            'students' => User::query()->whereIn('id', $studentIds)->get()->keyBy('id'),
            'counts' => PortfolioDocument::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'reviewing' => $this->reviewingId ? $documents->firstWhere('id', $this->reviewingId) : null,
            'clusters' => Cluster::LABELS,
        ]);
    }

    private function decide(callable $action, string $message): void
    {
        abort_if($this->reviewingId === null, 404);

        try {
            $action();
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->closeReview();
        $this->dispatch('toast', message: $message);
    }
}
