@php
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-slate-500 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg';
    $aria = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby='.$field.'-err' : '';
@endphp

<div>
    <x-page-header title="Jadwal perawatan"
                   :subtitle="'Ruang unit '.$unitLabel.'. Selama perawatan ruang ditandai tidak tersedia di pencarian; booking yang bentrok dibatalkan setelah Anda konfirmasi.'">
        @unless ($formOpen)
            <x-slot:actions>
                <x-button wire:click="openForm">Jadwalkan perawatan</x-button>
            </x-slot:actions>
        @endunless
    </x-page-header>

    @if ($formOpen)
        <form wire:submit="save" novalidate class="mb-5 space-y-4 rounded-card bg-white p-4 ring-1 ring-line sm:p-5" aria-labelledby="mt-title">
            <h2 id="mt-title" class="font-display text-lg font-bold">Jadwalkan perawatan</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-facility::field id="roomCode" label="Ruang" :error="$errors->first('roomCode')" required>
                    <select id="roomCode" wire:model.live="roomCode" class="{{ $ctl }}" {{ $aria('roomCode') }}>
                        <option value="">Pilih ruang</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->code }}">{{ $room->code }} {{ $room->name }}</option>
                        @endforeach
                    </select>
                </x-facility::field>
                <x-facility::field id="note" label="Keterangan" :error="$errors->first('note')" required hint="Tampil di pencarian ruang dan notifikasi pemesan terdampak">
                    <input id="note" type="text" wire:model="note" maxlength="120" placeholder="mis. Perbaikan AC" class="{{ $ctl }}" {{ $aria('note') }}>
                </x-facility::field>
            </div>
            <div class="grid gap-3 sm:grid-cols-4">
                <x-facility::field id="start" label="Tanggal mulai" :error="$errors->first('start')" required>
                    <input id="start" type="date" wire:model.live="startDate" class="{{ $ctl }}" {{ $aria('start') }}>
                </x-facility::field>
                <x-facility::field id="startTime" label="Jam mulai" required>
                    <input id="startTime" type="time" step="1800" wire:model.live="startTime" class="{{ $ctl }}">
                </x-facility::field>
                <x-facility::field id="end" label="Tanggal selesai" :error="$errors->first('end')" required>
                    <input id="end" type="date" wire:model.live="endDate" class="{{ $ctl }}" {{ $aria('end') }}>
                </x-facility::field>
                <x-facility::field id="endTime" label="Jam selesai" required>
                    <input id="endTime" type="time" step="1800" wire:model.live="endTime" class="{{ $ctl }}">
                </x-facility::field>
            </div>
            <div class="grid items-end gap-3 sm:grid-cols-2">
                <label class="flex min-h-10 items-center gap-2 text-sm text-ink">
                    <input type="checkbox" wire:model.live="weekly" class="h-4 w-4 rounded-label border-slate-400 text-brand-700 focus:ring-brand-200">
                    Ulangi setiap minggu
                </label>
                @if ($weekly)
                    <x-facility::field id="until" label="Ulangi sampai tanggal" :error="$errors->first('until')" required hint="Paling banyak 26 kejadian">
                        <input id="until" type="date" wire:model.live="until" class="{{ $ctl }}" {{ $aria('until') }}>
                    </x-facility::field>
                @endif
            </div>

            @if ($confirming && $affected->isNotEmpty())
                <x-banner tone="warn" icon="circle-alert" :title="$affected->count().' booking bentrok dengan jadwal ini'">
                    Bila disimpan, booking berikut dibatalkan dan pemesannya menerima notifikasi Penting.
                </x-banner>
                <ul class="divide-y divide-line rounded-card ring-1 ring-line">
                    @foreach ($affected as $booking)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-3 py-2 text-sm" wire:key="af-{{ $booking->id }}">
                            <span class="font-medium text-ink">{{ $booking->title }}</span>
                            <span class="text-ink-soft">{{ $booking->scheduleLabel() }}</span>
                            <x-tag :tone="$booking->statusTone()">{{ $booking->statusLabel() }}</x-tag>
                            <x-kode>{{ $booking->code }}</x-kode>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="flex flex-wrap gap-2 border-t border-line pt-4">
                @if ($confirming && $affected->isNotEmpty())
                    <x-button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="save">Simpan dan batalkan {{ $affected->count() }} booking terdampak</x-button>
                @else
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="save">Simpan jadwal</x-button>
                @endif
                <x-button variant="secondary" wire:click="closeForm">Batal</x-button>
            </div>
        </form>
    @endif

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="flex gap-1 overflow-x-auto border-b border-line px-2" role="tablist" aria-label="Jadwal perawatan">
            @foreach (['aktif' => 'Berjalan dan mendatang', 'riwayat' => 'Riwayat'] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                        @class([
                            'min-h-11 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-semibold',
                            'border-brand-700 text-brand-700' => $tab === $key,
                            'border-transparent text-ink-soft hover:text-ink' => $tab !== $key,
                        ])>{{ $label }}</button>
            @endforeach
        </div>

        @if ($list->isEmpty())
            <x-empty-state icon="calendar-clock" :title="$tab === 'aktif' ? 'Tidak ada perawatan terjadwal' : 'Belum ada riwayat perawatan'">
                {{ $tab === 'aktif' ? 'Jadwal perawatan yang Anda buat akan tampil di sini.' : 'Perawatan yang sudah selesai akan tercatat di sini.' }}
            </x-empty-state>
        @else
            <ul class="divide-y divide-line">
                @foreach ($list as $schedule)
                    <li class="flex flex-wrap items-start justify-between gap-3 p-4" wire:key="mt-{{ $schedule->id }}">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="plate"><b>{{ $schedule->room->code }}</b><small>Lantai {{ $schedule->room->floor }}</small></span>
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">{{ $schedule->note }}</p>
                                <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                                    <span class="inline-flex items-center gap-1"><x-icon name="calendar-clock" class="h-4 w-4" />{{ $schedule->scheduleLabel() }}</span>
                                    @if ($schedule->recurrence)
                                        <span>Mingguan sampai {{ $schedule->recurrence_until?->locale('id')->translatedFormat('j M Y') }}</span>
                                    @endif
                                </p>
                                @error("schedule-{$schedule->id}")
                                    <p class="mt-1 text-sm font-medium text-bad-fg" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($tab === 'aktif')
                                @if ($schedule->isOngoing())
                                    <x-tag tone="warn">Berlangsung</x-tag>
                                    <x-button variant="secondary" size="sm" wire:click="finishNow({{ $schedule->id }})">Akhiri sekarang</x-button>
                                @else
                                    <x-tag tone="info">Terjadwal</x-tag>
                                    <x-button variant="secondary" size="sm" wire:click="cancel({{ $schedule->id }}, false)">Batalkan</x-button>
                                    @if ($schedule->series_id)
                                        <x-button variant="ghost" size="sm" wire:click="cancel({{ $schedule->id }}, true)">Batalkan seri ini dan seterusnya</x-button>
                                    @endif
                                @endif
                            @else
                                <x-tag tone="idle">Selesai</x-tag>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
