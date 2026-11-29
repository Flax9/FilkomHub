@php
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200';
    $dayLabel = $day->locale('id')->translatedFormat('l, j F Y');
@endphp

<div>
    <x-page-header title="Verifikasi booking"
                   subtitle="Pilih ruang untuk melihat booking yang sah (disetujui). Hanya nama pemesan, kegiatan, dan waktu yang ditampilkan; setiap pemeriksaan tercatat." />

    <div class="grid gap-5 lg:grid-cols-[280px_minmax(0,1fr)]">
        <form class="h-fit space-y-4 rounded-card bg-white p-4 ring-1 ring-line" wire:submit.prevent aria-label="Pilih ruang">
            <div>
                <label for="v-room" class="mb-1 block text-sm font-semibold text-ink">Ruang</label>
                <select id="v-room" wire:model.live="roomCode" class="{{ $ctl }}">
                    <option value="">Pilih ruang</option>
                    @foreach ($rooms as $option)
                        <option value="{{ $option->code }}">{{ $option->code }} {{ $option->name }}{{ $option->is_active ? '' : ' (nonaktif)' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="v-date" class="mb-1 block text-sm font-semibold text-ink">Tanggal</label>
                <input id="v-date" type="date" wire:model.live="date" class="{{ $ctl }}">
            </div>
        </form>

        <section class="min-w-0 rounded-card bg-white ring-1 ring-line" aria-live="polite">
            @if (! $room)
                <x-empty-state icon="door-open" title="Pilih ruang">Booking sah pada ruang itu akan tampil di sini.</x-empty-state>
            @else
                <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3">
                    <span class="plate"><b>{{ $room->code }}</b><small>Lantai {{ $room->floor }}</small></span>
                    <div class="min-w-0">
                        <h2 class="font-display text-base font-bold">{{ $room->name }}</h2>
                        <p class="text-sm text-ink-soft">{{ $dayLabel }}</p>
                    </div>
                </div>

                @if ($bookings->isEmpty())
                    <x-empty-state icon="circle-alert" title="Tidak ada booking sah">
                        Tidak ada booking yang disetujui di {{ $room->code }} pada {{ $dayLabel }}. Pemakaian di luar jadwal kuliah perlu dikonfirmasi ke admin unit.
                    </x-empty-state>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($bookings as $booking)
                            <li @class(['flex flex-wrap items-start justify-between gap-3 p-4', 'bg-ok-bg' => $booking['ongoing']])>
                                <div class="min-w-0">
                                    <p class="break-words font-semibold text-ink">{{ $booking['title'] }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                                        <span>Pemesan <b class="font-medium text-ink">{{ $booking['booker'] }}</b></span>
                                        <span class="tabular inline-flex items-center gap-1"><x-icon name="clock" class="h-4 w-4" />{{ $booking['starts_at']->format('H.i') }}–{{ $booking['ends_at']->format('H.i') }}</span>
                                    </p>
                                </div>
                                @if ($booking['ongoing'])
                                    <x-tag tone="ok" icon="circle-check">Sedang berlangsung</x-tag>
                                @else
                                    <x-tag tone="info">Sah</x-tag>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </section>
    </div>
</div>
