@php
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg';
    $label = 'mb-1 block text-sm font-semibold text-ink';
    $dateLabel = $slot ? $slot->date->locale('id')->translatedFormat('j M Y').', '.$slot->label() : '';
@endphp

<div>
    @if ($canBook)
        <x-facility::stepper :current="1" />
    @endif

    <x-page-header title="Cari ruang"
                   subtitle="Pilih tanggal dan jam, lalu pilih ruang yang tersedia. Status dihitung langsung dari jadwal kuliah, perawatan, dan booking.">
        @if ($canBook)
            <x-slot:actions>
                <x-button variant="secondary" :href="route('facility.bookings.index')" wire:navigate>Booking saya</x-button>
                <x-button variant="secondary" :href="route('facility.damage.index')" wire:navigate>Lapor kerusakan</x-button>
            </x-slot:actions>
        @endif
        @if ($slot)
            <x-slot:figure>
                <p aria-live="polite"><b>{{ $availableCount }}</b><span>ruang kosong</span></p>
                <p class="mt-2 font-sans text-sm text-white/80">{{ $dateLabel }}</p>
            </x-slot:figure>
        @endif
    </x-page-header>

    @if ($source === \App\Core\Contracts\FacilityLinks::SOURCE_HELPDESK)
        <x-banner tone="info" icon="info" title="Diarahkan dari helpdesk" class="mb-5">
            Peminjaman ruang ditangani lewat Facility, jadi tidak dibuat tiket helpdesk ganda. Pilih tanggal, jam, dan ruang yang tersedia.
        </x-banner>
    @endif

    <div class="grid gap-5 lg:grid-cols-[280px_minmax(0,1fr)]">
        <form class="h-fit space-y-4 rounded-card bg-white p-4 ring-1 ring-line" wire:submit.prevent aria-label="Filter ruang">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-1">
                <div class="col-span-2 lg:col-span-1">
                    <label for="q-date" class="{{ $label }}">Tanggal</label>
                    <input id="q-date" type="date" wire:model.live="date" min="{{ now()->toDateString() }}" class="{{ $ctl }}">
                </div>
                <div>
                    <label for="q-start" class="{{ $label }}">Mulai</label>
                    <input id="q-start" type="time" step="1800" wire:model.live="start" class="{{ $ctl }}">
                </div>
                <div>
                    <label for="q-end" class="{{ $label }}">Selesai</label>
                    <input id="q-end" type="time" step="1800" wire:model.live="end" class="{{ $ctl }}"
                           @if ($timeError) aria-invalid="true" aria-describedby="q-end-err" @endif>
                </div>
            </div>
            @if ($timeError)
                <p id="q-end-err" class="text-sm font-medium text-bad-fg" role="alert">{{ $timeError }}</p>
            @endif

            <details class="group" open>
                <summary class="flex min-h-10 items-center text-sm font-semibold text-brand-700">Filter lainnya</summary>
                <div class="mt-3 space-y-3">
                    <div>
                        <label for="q-type" class="{{ $label }}">Jenis ruang</label>
                        <select id="q-type" wire:model.live="type" class="{{ $ctl }}">
                            <option value="">Semua jenis</option>
                            @foreach ($options['types'] as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="q-cap" class="{{ $label }}">Kapasitas minimal</label>
                        <input id="q-cap" type="number" min="1" inputmode="numeric" placeholder="mis. 30"
                               wire:model.live.debounce.400ms="minCapacity" class="{{ $ctl }}">
                    </div>
                    <div>
                        <label for="q-building" class="{{ $label }}">Gedung</label>
                        <select id="q-building" wire:model.live="building" class="{{ $ctl }}">
                            <option value="">Semua gedung</option>
                            @foreach ($options['buildings'] as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <fieldset>
                        <legend class="{{ $label }}">Fasilitas</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($options['facilities'] as $option)
                                <label class="flex min-h-10 items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" value="{{ $option }}" wire:model.live="facilities"
                                           class="h-4 w-4 rounded-label border-slate-400 text-brand-700 focus:ring-brand-200">
                                    {{ $option }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @if ($hasFilters)
                        <x-button variant="ghost" size="sm" wire:click="resetFilters">Reset filter</x-button>
                    @endif
                </div>
            </details>
        </form>

        <div class="min-w-0">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                <p class="text-sm font-semibold text-ink">{{ $rows->count() }} ruang sesuai filter</p>
                <x-dayline-legend />
            </div>

            <div wire:loading.delay class="mb-3 h-1 w-full skeleton" aria-hidden="true"></div>

            @if ($rows->isEmpty())
                <x-card>
                    <x-empty-state icon="search-x" title="Tidak ada ruang yang sesuai">
                        Coba longgarkan filter: kurangi kapasitas minimal, hapus filter fasilitas, atau pilih gedung lain.
                    </x-empty-state>
                    @if ($hasFilters)
                        <div class="flex justify-center pb-4">
                            <x-button variant="secondary" wire:click="resetFilters">Reset filter</x-button>
                        </div>
                    @endif
                </x-card>
            @else
                <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    @foreach ($rows as $row)
                        @php(['room' => $room, 'availability' => $availability, 'segments' => $segments] = $row)
                        @php($ruleBlock = $row['ruleBlock'] ?? null)
                        <li class="flex flex-col rounded-card bg-white p-4 ring-1 ring-line" wire:key="room-{{ $room->id }}">
                            <div class="flex items-start gap-3">
                                <span class="plate"><b>{{ $room->code }}</b><small>Lantai {{ $room->floor }}</small></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h2 class="font-display text-lg font-bold leading-tight">{{ $room->name }}</h2>
                                        @if ($ruleBlock && $availability->isAvailable())
                                            <x-tag tone="bad">Tidak bisa dibooking</x-tag>
                                        @else
                                            <x-tag :tone="$availability->tone()">{{ $availability->status }}</x-tag>
                                        @endif
                                    </div>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                                        <span class="inline-flex items-center gap-1"><x-icon name="building-2" class="h-4 w-4" />{{ $room->building }}</span>
                                        <span class="inline-flex items-center gap-1"><x-icon name="users" class="h-4 w-4" />{{ $room->capacity }} orang</span>
                                    </p>
                                </div>
                            </div>

                            @if ($slot)
                                <x-dayline :segments="$segments" :code="$room->code"
                                                     :pick-start="$slot->startMinutes" :pick-end="$slot->endMinutes" />
                            @endif

                            @php($requestable = $canBook && ! $ruleBlock && $availability->isRequestable($room->requires_approval || $isOrganization))
                            @if ($availability->isAvailable())
                                <p class="mt-3 flex items-center gap-1.5 text-sm font-semibold text-ok-fg">
                                    <x-icon name="circle-check" class="h-4 w-4" />Kosong {{ $slot->label() }}
                                </p>
                                @if ($ruleBlock)
                                    <p class="mt-1 flex items-start gap-1.5 text-sm font-medium text-bad-fg">
                                        <x-icon name="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" />{{-- tanda hubung tak terpisah agar "H-1" tidak terpotong baris --}}{{ str_replace('H-', "H\u{2011}", $ruleBlock) }}
                                    </p>
                                @endif
                            @else
                                <p class="mt-3 flex items-start gap-1.5 text-sm font-medium text-ink">
                                    <x-icon name="info" class="mt-0.5 h-4 w-4 text-ink-soft" />{{ $availability->reason }}
                                </p>
                                @if ($ruleBlock)
                                    <p class="mt-1 flex items-start gap-1.5 text-sm font-medium text-bad-fg">
                                        <x-icon name="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" />{{ str_replace('H-', "H\u{2011}", $ruleBlock) }}
                                    </p>
                                @endif
                                @if ($requestable)
                                    <p class="mt-1 text-sm text-ink-soft">Anda tetap bisa mengajukan; admin unit yang memutuskan.</p>
                                @endif
                            @endif

                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($room->facilities as $facility)
                                    <span class="rounded-label bg-ground px-2 py-0.5 text-xs text-ink-soft">{{ $facility->name }}</span>
                                @endforeach
                                @if ($room->requires_approval)
                                    <x-tag tone="warn" icon="user-check">Perlu persetujuan</x-tag>
                                @else
                                    <x-tag tone="ok" icon="zap">Langsung disetujui</x-tag>
                                @endif
                            </div>

                            <div class="mt-auto flex gap-2 pt-4">
                                <x-button variant="secondary" size="sm"
                                          :href="route('facility.rooms.show', ['room' => $room, 'date' => $date])"
                                          wire:navigate>Detail</x-button>
                                @if ($requestable)
                                    <x-button size="sm" class="flex-1" wire:navigate
                                              :href="route('facility.rooms.book', array_filter(['ruang' => $room->code, 'date' => $date, 'start' => $start, 'end' => $end, 'asal' => $source]))">Pilih ruang ini</x-button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
