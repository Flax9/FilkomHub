@use('App\Modules\Facility\Services\TimeSlot')
@php
    $rule = $room->rule;
    $hours = $rule ? TimeSlot::format($rule->opensAtMinutes()).'–'.TimeSlot::format($rule->closesAtMinutes()) : null;
@endphp

<div>
    <x-page-header :back="route('facility.rooms.index')" back-label="Cari ruang">
        <x-slot:heading>
            <span class="inline-flex flex-wrap items-center gap-x-3 gap-y-2">
                <span class="plate"><b>{{ $room->code }}</b><small>Lantai {{ $room->floor }}</small></span>
                <span>{{ $room->name }}</span>
            </span>
        </x-slot:heading>
        <x-slot:subtitle>
            <span class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <span class="inline-flex items-center gap-1"><x-icon name="building-2" class="h-4 w-4" />{{ $room->building }}</span>
                <span class="inline-flex items-center gap-1"><x-icon name="door-open" class="h-4 w-4" />{{ $room->type }}</span>
                <span class="inline-flex items-center gap-1"><x-icon name="user-check" class="h-4 w-4" />Dikelola unit {{ $room->unitLabel() }}</span>
            </span>
        </x-slot:subtitle>
        @if (($canBook && $room->is_active) || $canReport)
            <x-slot:actions>
                @if ($canBook && $room->is_active && ! $dateBlock)
                    <x-button wire:navigate :href="route('facility.rooms.book', ['ruang' => $room->code, 'date' => $date])">Booking ruang ini</x-button>
                @endif
                @if ($canReport)
                    <x-button variant="secondary" wire:navigate :href="route('facility.damage.index', ['ruang' => $room->code])">Lapor kerusakan</x-button>
                @endif
            </x-slot:actions>
        @endif
    </x-page-header>

    @unless ($room->is_active)
        <div class="mb-5 flex items-start gap-3 rounded-card bg-idle-bg p-4 text-sm text-idle-fg ring-1 ring-idle-line" role="status">
            <x-icon name="info" class="mt-0.5 h-5 w-5" />
            <span>Ruang ini sedang nonaktif{{ $room->inactive_reason ? ': '.$room->inactive_reason : '' }}. Booking tidak bisa diajukan.</span>
        </div>
    @endunless

    <div class="grid gap-5 lg:grid-cols-3">
        <x-card title="Informasi ruang">
            <dl class="grid grid-cols-2 gap-4">
                <div><dt class="text-sm font-medium text-ink-mute">Kapasitas</dt><dd class="text-ink">{{ $room->capacity }} orang</dd></div>
                <div><dt class="text-sm font-medium text-ink-mute">Gedung</dt><dd class="text-ink">{{ $room->building }}</dd></div>
                <div class="col-span-2"><dt class="text-sm font-medium text-ink-mute">Fasilitas</dt>
                    <dd class="mt-1 flex flex-wrap gap-1.5">
                        @forelse ($room->facilities as $facility)
                            <span class="rounded-label bg-ground px-2 py-0.5 text-xs text-ink-soft">{{ $facility->name }}</span>
                        @empty
                            <span class="text-ink-soft">Belum dicatat</span>
                        @endforelse
                    </dd>
                </div>
                <div class="col-span-2"><dt class="text-sm font-medium text-ink-mute">Unit pengelola</dt><dd class="text-ink">{{ $room->unitLabel() }}</dd></div>
            </dl>
        </x-card>

        <x-card title="Aturan penggunaan" class="lg:col-span-2">
            <ul class="space-y-2 text-sm">
                @if ($rule)
                    <li class="flex gap-2"><x-icon name="clock" class="mt-0.5 h-4 w-4 text-brand-600" />Jam operasional {{ $hours }}</li>
                    <li class="flex gap-2"><x-icon name="hourglass" class="mt-0.5 h-4 w-4 text-brand-600" />Durasi maksimum {{ intdiv($rule->max_duration_minutes, 60) }} jam{{ $rule->max_duration_minutes % 60 ? ' '.($rule->max_duration_minutes % 60).' menit' : '' }} per booking</li>
                    <li class="flex gap-2"><x-icon name="calendar-clock" class="mt-0.5 h-4 w-4 text-brand-600" />{{ $rule->lead_days ? "Diajukan paling lambat H-{$rule->lead_days}" : 'Boleh diajukan di hari yang sama' }}</li>
                @endif
                <li class="flex gap-2"><x-icon name="user-check" class="mt-0.5 h-4 w-4 text-brand-600" />{{ $room->requires_approval ? 'Perlu persetujuan admin unit' : 'Langsung disetujui bila tidak bentrok' }}; booking organisasi selalu lewat persetujuan</li>
                <li class="flex gap-2"><x-icon name="graduation-cap" class="mt-0.5 h-4 w-4 text-brand-600" />Kegiatan akademik diprioritaskan saat antrean bersamaan</li>
            </ul>
        </x-card>
    </div>

    <x-card title="Ketersediaan per jam" class="mt-5">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
            <p class="text-sm text-ink-soft">{{ $day->locale('id')->translatedFormat('l, j F Y') }}.
                @if ($canBook && $room->is_active && ! $dateBlock) Pilih jam yang tersedia untuk langsung mengisi formulir. @endif
            </p>
            <div class="w-44">
                <label for="d-date" class="mb-1 block text-sm font-semibold text-ink">Tanggal</label>
                <input id="d-date" type="date" wire:model.live="date"
                       class="block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200">
            </div>
        </div>

        @if ($dateBlock && $canBook && $room->is_active)
            <x-banner tone="warn" icon="circle-alert" title="Tidak bisa dibooking untuk tanggal ini" class="mb-4">
                {{ str_replace('H-', "H\u{2011}", $dateBlock) }} Pilih tanggal lain.
            </x-banner>
        @endif

        <x-dayline :segments="$segments" :code="$room->code" />
        <x-dayline-legend :with-pick="false" class="mt-2" />

        @if ($grid === [])
            <x-empty-state icon="clock" title="Tidak ada jam operasional" class="mt-4" />
        @else
            <div class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-5 lg:grid-cols-8">
                @foreach ($grid as $cell)
                    @php
                        $a = $cell['availability'];
                        $cellClass = match ($a->tone()) {
                            'ok' => 'bg-ok-bg text-ok-fg ring-ok-line',
                            'warn' => 'bg-warn-bg text-warn-fg ring-warn-line',
                            default => 'bg-idle-bg text-idle-fg ring-idle-line',
                        };
                        $from = TimeSlot::format($cell['start']);
                        $bookable = $canBook && ! $dateBlock && $a->isRequestable($needsApproval);
                    @endphp
                    @if ($bookable)
                        <a href="{{ route('facility.rooms.book', ['ruang' => $room->code, 'date' => $date, 'start' => str_replace('.', ':', $from), 'end' => str_replace('.', ':', TimeSlot::format($cell['end']))]) }}"
                           wire:navigate class="rounded-ctl px-2 py-2 text-left text-xs ring-1 ring-inset {{ $cellClass }} hover:ring-ok-fg"
                           title="Tersedia, pilih untuk booking">
                            <span class="tabular block font-bold">{{ $from }}</span><span class="block truncate">Tersedia</span>
                        </a>
                    @else
                        <div class="rounded-ctl px-2 py-2 text-xs ring-1 ring-inset {{ $cellClass }}" title="{{ $a->reason ?? 'Tersedia' }}">
                            <span class="tabular block font-bold">{{ $from }}</span><span class="block truncate">{{ $a->shortLabel() }}</span>
                            <span class="sr-only">{{ $a->reason }}</span>
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-tag tone="ok">Tersedia</x-tag><x-tag tone="warn">Terpakai</x-tag><x-tag tone="idle">Tidak tersedia</x-tag>
            </div>
        @endif
    </x-card>
</div>
