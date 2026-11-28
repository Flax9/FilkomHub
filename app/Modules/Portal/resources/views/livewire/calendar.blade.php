<div>
    @php
        $categoryTones = [
            'Akademik' => 'brand',
            'Seminar' => 'info',
            'LO/LSO' => 'ok',
            'Libur' => 'idle',
        ];
    @endphp

    <x-page-header title="Kalender kegiatan" subtitle="Kegiatan akademik, seminar, LO/LSO, dan libur FILKOM.">
        @if ($canManage)
            <x-slot:actions>
                <x-button type="button" size="sm" wire:click="openCreateModal">
                    Tambah kegiatan
                </x-button>
            </x-slot:actions>
        @endif

        @if ($nextEvent !== null)
            <x-slot:figure>
                <p>
                    <b>{{ $daysUntilNext <= 0 ? 'Hari ini' : $daysUntilNext }}</b>
                    <span>{{ $daysUntilNext <= 0 ? '' : 'hari lagi' }} · {{ $nextEvent->title }}</span>
                </p>
            </x-slot:figure>
        @endif
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter kategori kegiatan">
            <button type="button"
                    wire:click="setCategory('')"
                    aria-pressed="{{ $category === '' ? 'true' : 'false' }}"
                    class="min-h-10 rounded-ctl px-3 py-1.5 text-sm font-semibold ring-1 ring-inset transition {{ $category === '' ? 'bg-brand-700 text-white ring-brand-700' : 'bg-white text-ink-soft ring-line hover:ring-brand-500' }}">
                Semua
            </button>
            @foreach ($categories as $cat)
                <button type="button"
                        wire:click="setCategory('{{ $cat }}')"
                        aria-pressed="{{ $category === $cat ? 'true' : 'false' }}"
                        class="min-h-10 rounded-ctl px-3 py-1.5 text-sm font-semibold ring-1 ring-inset transition {{ $category === $cat ? 'bg-brand-700 text-white ring-brand-700' : 'bg-white text-ink-soft ring-line hover:ring-brand-500' }}">
                    {{ $cat }}
                </button>
            @endforeach
        </div>

        <div class="inline-flex rounded-ctl bg-white p-1 ring-1 ring-line" role="group" aria-label="Mode tampilan kalender">
            @foreach ([
                'daftar' => 'Daftar',
                'mingguan' => 'Mingguan',
                'bulanan' => 'Bulanan',
            ] as $mode => $label)
                <button type="button"
                        wire:click="setViewMode('{{ $mode }}')"
                        aria-pressed="{{ $viewMode === $mode ? 'true' : 'false' }}"
                        class="min-h-9 rounded-label px-3 py-1 text-sm font-semibold transition {{ $viewMode === $mode ? 'bg-brand-700 text-white' : 'text-ink-soft hover:text-ink' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    @if ($viewMode !== 'daftar')
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-card bg-white px-4 py-3 ring-1 ring-line">
            <h2 class="font-display text-base font-bold text-ink">{{ $periodLabel }}</h2>
            <div class="flex items-center gap-2">
                <x-button type="button" variant="secondary" size="sm" wire:click="previousPeriod" aria-label="Periode sebelumnya">
                    &larr;
                </x-button>
                <x-button type="button" variant="secondary" size="sm" wire:click="goToday">
                    Hari ini
                </x-button>
                <x-button type="button" variant="secondary" size="sm" wire:click="nextPeriod" aria-label="Periode berikutnya">
                    &rarr;
                </x-button>
            </div>
        </div>
    @endif

    @if ($viewMode === 'daftar')
        <section class="rounded-card bg-white ring-1 ring-line">
            @if ($events->isNotEmpty())
                <ul class="divide-y divide-line">
                    @foreach ($events as $event)
                        @php
                            $reminded = in_array($event->id, $remindedIds, true);
                            $cancelled = $event->status === 'Dibatalkan';
                        @endphp
                        <li class="flex flex-wrap items-center gap-4 p-4 {{ $cancelled ? 'bg-ground/60 opacity-75' : '' }}">
                            <div class="date-plate w-14 shrink-0 text-center">
                                <p class="text-xs font-semibold text-white/85">{{ $event->starts_at->translatedFormat('M') }}</p>
                                <p class="tabular mt-0.5 font-display text-2xl font-extrabold leading-none">{{ $event->starts_at->format('d') }}</p>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-tag :tone="$categoryTones[$event->category] ?? 'idle'">{{ $event->category }}</x-tag>
                                    @if ($cancelled)
                                        <x-tag tone="bad">Dibatalkan</x-tag>
                                    @endif
                                </div>
                                <p class="mt-1 font-semibold text-ink {{ $cancelled ? 'line-through' : '' }}">{{ $event->title }}</p>
                                <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-soft">
                                    <span>{{ $event->starts_at->translatedFormat('D, d M Y') }}</span>
                                    <span>
                                        {{ $event->is_all_day ? 'Sepanjang hari' : $event->starts_at->format('H.i').'–'.$event->ends_at->format('H.i').' WIB' }}
                                    </span>
                                    @if ($event->location)
                                        <span>{{ $event->location }}</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if (! $cancelled)
                                    <x-button type="button"
                                              size="sm"
                                              :variant="$reminded ? 'secondary' : 'ghost'"
                                              wire:click="toggleReminder({{ $event->id }})">
                                        <x-icon :name="$reminded ? 'circle-check' : 'bell'" class="h-4 w-4" />
                                        {{ $reminded ? 'Pengingat aktif' : 'Ingatkan saya' }}
                                    </x-button>
                                    <x-button :href="route('portal.calendar.ics', $event)"
                                              size="sm"
                                              variant="ghost"
                                              aria-label="Tambahkan {{ $event->title }} ke kalender (.ics)">
                                        .ics
                                    </x-button>
                                    <x-button :href="$googleUrls[$event->id]"
                                              target="_blank"
                                              rel="noopener noreferrer"
                                              size="sm"
                                              variant="ghost"
                                              aria-label="Tambahkan {{ $event->title }} ke Google Calendar">
                                        Google Calendar
                                    </x-button>
                                @endif

                                @if ($canManage && ! $cancelled)
                                    <x-button type="button" size="sm" variant="secondary" wire:click="openEditModal({{ $event->id }})">
                                        Ubah
                                    </x-button>
                                    <x-button type="button" size="sm" variant="danger" wire:click="cancelEvent({{ $event->id }})">
                                        Batalkan
                                    </x-button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-empty-state icon="calendar-days" title="Tidak ada kegiatan">
                    Belum ada kegiatan untuk kategori atau rentang waktu ini.
                </x-empty-state>
            @endif
        </section>
    @elseif ($viewMode === 'mingguan')
        <div class="grid gap-3 md:grid-cols-7">
            @foreach ($weekDays as $day)
                @php
                    $dayEvents = $eventsByDate[$day['date']] ?? [];
                @endphp
                <div class="min-w-0 rounded-card bg-white p-3 ring-1 {{ $day['is_today'] ? 'ring-2 ring-brand-600' : 'ring-line' }}">
                    <p class="text-xs font-bold {{ $day['is_today'] ? 'text-brand-700' : 'text-ink-soft' }}">
                        {{ $day['label'] }}
                    </p>
                    <div class="mt-2 space-y-2">
                        @forelse ($dayEvents as $event)
                            @php
                                $reminded = in_array($event->id, $remindedIds, true);
                            @endphp
                            <div class="rounded-ctl bg-ground p-2 text-xs">
                                <x-tag :tone="$categoryTones[$event->category] ?? 'idle'">{{ $event->category }}</x-tag>
                                <p class="mt-1 font-semibold text-ink">{{ $event->title }}</p>
                                <p class="mt-0.5 text-ink-soft">
                                    {{ $event->is_all_day ? 'Sepanjang hari' : $event->starts_at->format('H.i') }}
                                </p>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @if ($event->status !== 'Dibatalkan')
                                        <button type="button"
                                                wire:click="toggleReminder({{ $event->id }})"
                                                class="font-semibold text-brand-700 hover:underline">
                                            {{ $reminded ? 'Pengingat aktif' : 'Ingatkan' }}
                                        </button>
                                        <a href="{{ route('portal.calendar.ics', $event) }}" class="font-semibold text-brand-700 hover:underline">
                                            .ics
                                        </a>
                                        <a href="{{ $googleUrls[$event->id] }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           aria-label="Tambahkan {{ $event->title }} ke Google Calendar"
                                           class="font-semibold text-brand-700 hover:underline">
                                            Google Calendar
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-ink-mute">Kosong</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <section class="rounded-card bg-white ring-1 ring-line">
            <div class="scroll-x">
                <table class="w-full min-w-[680px] table-fixed border-collapse text-sm">
                    <thead class="bg-ground text-left text-xs font-semibold text-ink-soft">
                        <tr>
                            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $dayName)
                                <th class="border-b border-line px-3 py-2">{{ $dayName }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($monthWeeks as $week)
                            <tr class="border-t border-line align-top">
                                @foreach ($week as $cell)
                                    @php
                                        $cellEvents = $eventsByDate[$cell['date']] ?? [];
                                    @endphp
                                    <td class="h-28 border-r border-line p-2 last:border-r-0 {{ $cell['in_month'] ? 'bg-white' : 'bg-ground/50 text-ink-mute' }}">
                                        <div class="flex items-center justify-between">
                                            <span class="tabular inline-grid h-6 w-6 place-items-center rounded-full text-xs font-bold {{ $cell['is_today'] ? 'bg-brand-700 text-white' : '' }}">
                                                {{ $cell['day'] }}
                                            </span>
                                        </div>
                                        <div class="mt-1 space-y-1">
                                            @foreach ($cellEvents as $event)
                                                <a href="{{ route('portal.calendar.ics', $event) }}"
                                                   title="{{ $event->title }} (klik untuk unduh .ics)"
                                                   class="block truncate rounded-label bg-brand-50 px-1.5 py-0.5 text-[11px] font-semibold text-brand-800 hover:bg-brand-100">
                                                    {{ $event->is_all_day ? '' : $event->starts_at->format('H.i').' ' }}{{ $event->title }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="event-modal-title">
            <form wire:submit.prevent="saveEvent" class="w-full max-w-lg space-y-4 rounded-card bg-white p-5 shadow-pop">
                <h2 id="event-modal-title" class="font-display text-lg font-bold text-ink">
                    {{ $editingEventId !== null ? 'Ubah kegiatan kalender' : 'Tambah kegiatan kalender' }}
                </h2>

                <div>
                    <label for="ev-title" class="mb-1 block text-sm font-semibold text-ink">Judul kegiatan <span class="text-bad-fg">*</span></label>
                    <input id="ev-title" type="text" wire:model="title" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                    @error('title') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="ev-cat" class="mb-1 block text-sm font-semibold text-ink">Kategori <span class="text-bad-fg">*</span></label>
                        <select id="ev-cat" wire:model="eventCategory" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ev-loc" class="mb-1 block text-sm font-semibold text-ink">Lokasi</label>
                        <input id="ev-loc" type="text" wire:model="location" placeholder="mis. Aula Gedung F" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="ev-start" class="mb-1 block text-sm font-semibold text-ink">Mulai <span class="text-bad-fg">*</span></label>
                        <input id="ev-start" type="datetime-local" wire:model="startsAt" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                        @error('startsAt') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ev-end" class="mb-1 block text-sm font-semibold text-ink">Selesai <span class="text-bad-fg">*</span></label>
                        <input id="ev-end" type="datetime-local" wire:model="endsAt" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                        @error('endsAt') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" wire:model="isAllDay" class="h-4 w-4 rounded border-line text-brand-700">
                    <span>Sepanjang hari</span>
                </label>

                <div>
                    <label for="ev-desc" class="mb-1 block text-sm font-semibold text-ink">Keterangan</label>
                    <textarea id="ev-desc" rows="3" wire:model="description" class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" wire:click="closeFormModal">Batal</x-button>
                    <x-button type="submit">Simpan kegiatan</x-button>
                </div>
            </form>
        </div>
    @endif
</div>
