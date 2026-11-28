<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Domain\CalendarGridBuilder;
use App\Modules\Portal\Models\PortalEvent;
use App\Modules\Portal\Services\CalendarService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kalender kegiatan FILKOM (SCR-28): tampilan daftar, mingguan, bulanan,
 * filter kategori, ekspor .ics, pengingat H-1, serta pengelolaan kegiatan.
 */
#[Layout('layouts.app')]
#[Title('Kalender')]
class Calendar extends Component
{
    #[Url]
    public string $viewMode = 'daftar';

    #[Url]
    public string $category = '';

    #[Url]
    public string $cursorDate = '';

    public bool $showFormModal = false;

    public ?int $editingEventId = null;

    public string $title = '';

    public string $description = '';

    public string $eventCategory = 'Akademik';

    public string $location = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public bool $isAllDay = false;

    public function mount(): void
    {
        if ($this->cursorDate === '') {
            $this->cursorDate = now()->toDateString();
        }
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['daftar', 'mingguan', 'bulanan'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function setCategory(string $category): void
    {
        if ($category === '' || in_array($category, PortalEvent::CATEGORIES, true)) {
            $this->category = $category;
        }
    }

    public function previousPeriod(): void
    {
        $anchor = $this->anchorDate();
        $next = $this->viewMode === 'bulanan' ? $anchor->subMonth() : $anchor->subWeek();
        $this->cursorDate = $next->toDateString();
    }

    public function nextPeriod(): void
    {
        $anchor = $this->anchorDate();
        $next = $this->viewMode === 'bulanan' ? $anchor->addMonth() : $anchor->addWeek();
        $this->cursorDate = $next->toDateString();
    }

    public function goToday(): void
    {
        $this->cursorDate = now()->toDateString();
    }

    public function toggleReminder(int $eventId, CalendarService $calendar): void
    {
        $event = PortalEvent::query()->findOrFail($eventId);
        $active = $calendar->toggleReminder($event, auth()->user());

        $this->dispatch(
            'toast',
            message: $active
                ? 'Pengingat dipasang. Notifikasi dikirim sehari sebelumnya.'
                : 'Pengingat dihapus.',
        );
    }

    public function openCreateModal(CalendarService $calendar): void
    {
        abort_unless($calendar->canManage(auth()->user()), 403);

        $this->reset(['editingEventId', 'title', 'description', 'location', 'isAllDay']);
        $this->eventCategory = 'Akademik';
        $this->startsAt = now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i');
        $this->endsAt = now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i');
        $this->showFormModal = true;
    }

    public function openEditModal(int $eventId, CalendarService $calendar): void
    {
        abort_unless($calendar->canManage(auth()->user()), 403);

        $event = PortalEvent::query()->findOrFail($eventId);
        $this->editingEventId = $event->id;
        $this->title = $event->title;
        $this->description = (string) ($event->description ?? '');
        $this->eventCategory = $event->category;
        $this->location = (string) ($event->location ?? '');
        $this->startsAt = $event->starts_at->format('Y-m-d\TH:i');
        $this->endsAt = $event->ends_at->format('Y-m-d\TH:i');
        $this->isAllDay = $event->is_all_day;
        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->resetValidation();
    }

    public function saveEvent(CalendarService $calendar): void
    {
        $user = auth()->user();
        abort_unless($calendar->canManage($user), 403);

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'eventCategory' => ['required', Rule::in(PortalEvent::CATEGORIES)],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['required', 'date', $this->isAllDay ? 'after_or_equal:startsAt' : 'after:startsAt'],
        ], [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'startsAt.required' => 'Waktu mulai wajib diisi.',
            'endsAt.required' => 'Waktu selesai wajib diisi.',
            'endsAt.after' => 'Waktu selesai harus setelah waktu mulai.',
            'endsAt.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $payload = [
            'title' => $this->title,
            'description' => $this->description !== '' ? $this->description : null,
            'category' => $this->eventCategory,
            'location' => $this->location !== '' ? $this->location : null,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'is_all_day' => $this->isAllDay,
        ];

        if ($this->editingEventId !== null) {
            $event = PortalEvent::query()->findOrFail($this->editingEventId);
            $calendar->updateEvent($user, $event, $payload);
            $toast = 'Kegiatan diperbarui.';
        } else {
            $calendar->createEvent($user, $payload);
            $toast = 'Kegiatan ditambahkan ke kalender.';
        }

        $this->showFormModal = false;
        $this->reset(['editingEventId', 'title', 'description', 'location', 'isAllDay']);
        $this->dispatch('toast', message: $toast);
    }

    public function cancelEvent(int $eventId, CalendarService $calendar): void
    {
        $user = auth()->user();
        abort_unless($calendar->canManage($user), 403);

        $event = PortalEvent::query()->findOrFail($eventId);
        $calendar->cancelEvent($user, $event);

        $this->dispatch('toast', message: 'Kegiatan dibatalkan.');
    }

    public function render(CalendarService $calendar, CalendarGridBuilder $grid): View
    {
        $user = auth()->user();
        $canManage = $calendar->canManage($user);
        $anchor = $this->anchorDate();

        $from = match ($this->viewMode) {
            'mingguan' => $anchor->startOfWeek(CarbonInterface::MONDAY),
            'bulanan' => $anchor->startOfMonth()->startOfWeek(CarbonInterface::MONDAY),
            default => now()->startOfDay(),
        };

        $to = match ($this->viewMode) {
            'mingguan' => $anchor->endOfWeek(CarbonInterface::SUNDAY),
            'bulanan' => $anchor->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY),
            default => null,
        };

        $events = $calendar->listEvents(
            category: $this->category !== '' ? $this->category : null,
            from: $from,
            to: $to,
            includeCancelled: $canManage,
        );

        $eventsByDate = [];
        foreach ($events as $event) {
            $dateKey = $event->starts_at->format('Y-m-d');
            $eventsByDate[$dateKey][] = $event;
        }

        $nextEvent = $calendar->nextUpcomingEvent();
        $daysUntilNext = $nextEvent !== null
            ? (int) now()->startOfDay()->diffInDays($nextEvent->starts_at->startOfDay(), false)
            : null;

        return view('portal::livewire.calendar', [
            'canManage' => $canManage,
            'categories' => PortalEvent::CATEGORIES,
            'events' => $events,
            'eventsByDate' => $eventsByDate,
            'googleUrls' => $events->mapWithKeys(fn (PortalEvent $e) => [$e->id => $calendar->googleCalendarUrl($e)])->all(),
            'remindedIds' => $calendar->remindedEventIdsFor($user->id),
            'monthWeeks' => $this->viewMode === 'bulanan' ? $grid->monthWeeks($anchor) : [],
            'weekDays' => $this->viewMode === 'mingguan' ? $grid->weekDays($anchor) : [],
            'periodLabel' => $this->viewMode === 'bulanan'
                ? $anchor->translatedFormat('F Y')
                : $anchor->startOfWeek(CarbonInterface::MONDAY)->translatedFormat('d M')
                    .' – '
                    .$anchor->endOfWeek(CarbonInterface::SUNDAY)->translatedFormat('d M Y'),
            'nextEvent' => $nextEvent,
            'daysUntilNext' => $daysUntilNext,
        ]);
    }

    private function anchorDate(): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($this->cursorDate !== '' ? $this->cursorDate : now()->toDateString());
        } catch (\Throwable) {
            return CarbonImmutable::now();
        }
    }
}
