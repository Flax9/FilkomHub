<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Models\User;
use App\Modules\Portal\Domain\TicketStatePolicy;
use App\Modules\Portal\Models\ServiceUnit;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detail tiket (SCR-07): percakapan dua arah, riwayat status, rating kepuasan,
 * buka kembali <= 7 hari, serta tindakan petugas unit.
 */
#[Layout('layouts.app')]
#[Title('Detail tiket')]
class TicketDetail extends Component
{
    public Ticket $ticket;

    public string $commentBody = '';

    public int $ratingScore = 0;

    public string $ratingComment = '';

    public bool $showReopenModal = false;

    public string $reopenReason = '';

    public bool $showMoveModal = false;

    public string $moveUnitId = '';

    public string $moveReason = '';

    public function mount(Ticket $ticket, TicketService $tickets): void
    {
        abort_unless($tickets->canView(auth()->user(), $ticket), 403);
        $this->ticket = $ticket;
    }

    public function sendComment(TicketService $tickets): void
    {
        $this->validate([
            'commentBody' => ['required', 'string', 'max:2000'],
        ], [
            'commentBody.required' => 'Tulis isi balasan terlebih dahulu.',
        ]);

        $tickets->addComment(auth()->user(), $this->ticket, $this->commentBody);
        $this->commentBody = '';
        $this->dispatch('toast', message: 'Komentar terkirim.');
    }

    public function startProcessing(TicketService $tickets): void
    {
        abort_unless($tickets->canHandle(auth()->user(), $this->ticket), 403);
        $this->ticket = $tickets->transitionStatus(auth()->user(), $this->ticket, Ticket::STATUS_DIPROSES);
        $this->dispatch('toast', message: 'Tiket ditandai sedang diproses.');
    }

    public function markDone(TicketService $tickets): void
    {
        abort_unless($tickets->canHandle(auth()->user(), $this->ticket), 403);
        $this->ticket = $tickets->transitionStatus(auth()->user(), $this->ticket, Ticket::STATUS_SELESAI);
        $this->dispatch('toast', message: 'Tiket selesai. Pengaju telah diberi tahu.');
    }

    public function openMoveModal(TicketService $tickets): void
    {
        abort_unless($tickets->canHandle(auth()->user(), $this->ticket), 403);
        $this->reset(['moveUnitId', 'moveReason']);
        $this->showMoveModal = true;
    }

    public function confirmMoveUnit(TicketService $tickets): void
    {
        abort_unless($tickets->canHandle(auth()->user(), $this->ticket), 403);

        $this->validate([
            'moveUnitId' => ['required', 'integer', Rule::exists(ServiceUnit::class, 'id')],
            'moveReason' => ['required', 'string', 'min:3'],
        ], [
            'moveUnitId.required' => 'Pilih unit tujuan.',
            'moveReason.required' => 'Alasan pemindahan wajib diisi.',
        ]);

        $this->ticket = $tickets->moveUnit(
            auth()->user(),
            $this->ticket,
            (int) $this->moveUnitId,
            $this->moveReason,
        );
        $this->showMoveModal = false;
        $this->dispatch('toast', message: 'Tiket berhasil dipindahkan ke unit baru.');
    }

    public function openReopenModal(): void
    {
        $this->reopenReason = '';
        $this->showReopenModal = true;
    }

    public function confirmReopen(TicketService $tickets): void
    {
        abort_unless($this->ticket->student_id === auth()->id(), 403);

        $this->validate([
            'reopenReason' => ['required', 'string', 'min:3'],
        ], [
            'reopenReason.required' => 'Jelaskan apa yang masih bermasalah.',
        ]);

        $this->ticket = $tickets->reopenTicket(auth()->user(), $this->ticket, $this->reopenReason);
        $this->showReopenModal = false;
        $this->dispatch('toast', message: 'Tiket dibuka kembali dan berstatus Diproses.');
    }

    public function submitRating(TicketService $tickets): void
    {
        abort_unless($this->ticket->student_id === auth()->id(), 403);

        $this->validate([
            'ratingScore' => ['required', 'integer', 'min:1', 'max:5'],
            'ratingComment' => ['nullable', 'string', 'max:1000'],
        ], [
            'ratingScore.min' => 'Pilih nilai bintang 1 sampai 5 terlebih dahulu.',
        ]);

        $tickets->rateTicket(auth()->user(), $this->ticket, $this->ratingScore, $this->ratingComment);
        $this->dispatch('toast', message: 'Terima kasih atas penilaian Anda.');
    }

    public function render(TicketService $tickets, TicketStatePolicy $policy): View
    {
        $ticket = $this->ticket->fresh(['category', 'serviceUnit', 'comments', 'histories', 'attachments', 'rating']);
        $this->ticket = $ticket;

        $user = auth()->user();
        $isOwner = $ticket->student_id === $user->id;
        $canHandle = $tickets->canHandle($user, $ticket);

        $userIds = array_values(array_unique(array_filter([
            $ticket->student_id,
            ...$ticket->comments->pluck('user_id')->all(),
            ...$ticket->histories->pluck('actor_user_id')->all(),
        ])));
        $userNames = User::query()->whereIn('id', $userIds)->pluck('name', 'id')->all();

        $otherUnits = ServiceUnit::query()
            ->where('is_active', true)
            ->when($ticket->service_unit_id !== null, fn ($q) => $q->where('id', '!=', $ticket->service_unit_id))
            ->orderBy('code')
            ->get();

        return view('portal::livewire.ticket-detail', [
            'ticket' => $ticket,
            'isOwner' => $isOwner,
            'canHandle' => $canHandle,
            'canRate' => $isOwner && $policy->canRate($ticket->status, $ticket->rating !== null),
            'canReopen' => $isOwner && $policy->canReopen($ticket->status, $ticket->resolved_at),
            'userNames' => $userNames,
            'otherUnits' => $otherUnits,
        ]);
    }
}
