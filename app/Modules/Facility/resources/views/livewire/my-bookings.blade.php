@php
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg';
    $tabs = ['mendatang' => 'Mendatang ('.$upcoming->count().')', 'riwayat' => 'Riwayat ('.$history->count().')'];
@endphp

<div>
    <x-page-header title="Booking saya"
                   subtitle="Ubah atau batalkan booking sebelum waktu mulai. Ruang yang dibatalkan langsung tersedia untuk orang lain.">
        <x-slot:actions>
            <x-button :href="route('facility.rooms.index')" wire:navigate>Booking baru</x-button>
        </x-slot:actions>
    </x-page-header>

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="flex gap-1 overflow-x-auto border-b border-line px-2" role="tablist" aria-label="Daftar booking">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')"
                        @class([
                            'min-h-11 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-semibold',
                            'border-brand-700 text-brand-700' => $tab === $key,
                            'border-transparent text-ink-soft hover:text-ink' => $tab !== $key,
                        ])>{{ $label }}</button>
            @endforeach
        </div>

        @if ($list->isEmpty())
            <x-empty-state icon="calendar-days" :title="$tab === 'mendatang' ? 'Belum ada booking mendatang' : 'Belum ada riwayat'">
                Booking yang Anda buat akan muncul di sini.
            </x-empty-state>
            <div class="flex justify-center pb-6">
                <x-button variant="secondary" :href="route('facility.rooms.index')" wire:navigate>Cari ruang</x-button>
            </div>
        @else
            <ul class="divide-y divide-line">
                @foreach ($list as $booking)
                    <li id="bk-{{ $booking->code }}" wire:key="bk-{{ $booking->id }}" @class(['p-4', 'bg-brand-50' => $highlight === $booking->code])>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="break-words font-semibold text-ink">{{ $booking->title }}</p>
                                <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                                    <span class="inline-flex items-center gap-1.5"><x-kode>{{ $booking->room->code }}</x-kode>{{ $booking->room->name }}</span>
                                    <span class="inline-flex items-center gap-1"><x-icon name="calendar-days" class="h-4 w-4" />{{ $booking->scheduleLabel() }}</span>
                                    <x-kode>{{ $booking->code }}</x-kode>
                                </p>
                            </div>
                            <x-tag :tone="$booking->statusTone()">{{ $booking->statusLabel() }}</x-tag>
                        </div>

                        @if ($booking->status === \App\Modules\Facility\Models\Booking::STATUS_DITOLAK && $booking->rejection_reason)
                            <p class="mt-2 rounded-ctl bg-bad-bg px-3 py-2 text-sm text-bad-fg"><b>Alasan penolakan:</b> {{ $booking->rejection_reason }}</p>
                        @elseif ($booking->status === \App\Modules\Facility\Models\Booking::STATUS_KEDALUWARSA)
                            <p class="mt-2 text-sm text-ink-soft">Tidak diputuskan admin sebelum waktu mulai, jadi otomatis kedaluwarsa.</p>
                        @endif

                        @if ($booking->isChangeable())
                            @if ($editingId === $booking->id)
                                <form wire:submit="saveEdit" class="mt-3 space-y-3 rounded-card bg-ground p-4 ring-1 ring-line" aria-label="Ubah waktu booking {{ $booking->code }}">
                                    <p class="text-sm text-ink-soft">Waktu baru diperiksa ulang terhadap aturan ruang dan jadwal lain.</p>
                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <x-facility::field id="edit-date" label="Tanggal" :error="$errors->first('date')">
                                            <input id="edit-date" type="date" wire:model="editDate" min="{{ now()->toDateString() }}" class="{{ $ctl }}">
                                        </x-facility::field>
                                        <x-facility::field id="edit-start" label="Mulai" :error="$errors->first('start')">
                                            <input id="edit-start" type="time" step="1800" wire:model="editStart" class="{{ $ctl }}">
                                        </x-facility::field>
                                        <x-facility::field id="edit-end" label="Selesai" :error="$errors->first('end')">
                                            <input id="edit-end" type="time" step="1800" wire:model="editEnd" class="{{ $ctl }}">
                                        </x-facility::field>
                                    </div>
                                    @foreach (['conflict', 'participants', 'booking'] as $field)
                                        @error($field)
                                            <x-banner tone="bad" icon="circle-alert" title="Waktu baru belum bisa dipakai">{{ $message }}</x-banner>
                                        @enderror
                                    @endforeach
                                    <div class="flex flex-wrap gap-2">
                                        <x-button type="submit" size="sm" wire:loading.attr="disabled" wire:target="saveEdit">Simpan perubahan</x-button>
                                        <x-button variant="secondary" size="sm" wire:click="closePanels">Batal</x-button>
                                    </div>
                                </form>
                            @elseif ($confirmingCancelId === $booking->id)
                                <div class="mt-3 rounded-card bg-bad-bg p-4 ring-1 ring-bad-line" role="alertdialog" aria-labelledby="cancel-{{ $booking->id }}">
                                    <p id="cancel-{{ $booking->id }}" class="font-semibold text-bad-fg">Batalkan booking ini?</p>
                                    <p class="mt-1 text-sm text-ink">Ruang langsung tersedia untuk orang lain. Tindakan ini tidak bisa dibatalkan.</p>
                                    @error('booking')
                                        <p class="mt-2 text-sm font-medium text-bad-fg" role="alert">{{ $message }}</p>
                                    @enderror
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <x-button variant="danger" size="sm" wire:click="cancel" wire:loading.attr="disabled" wire:target="cancel">Ya, batalkan</x-button>
                                        <x-button variant="secondary" size="sm" wire:click="closePanels">Kembali</x-button>
                                    </div>
                                </div>
                            @else
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-button variant="secondary" size="sm" wire:click="startEdit({{ $booking->id }})">Ubah waktu</x-button>
                                    {{-- Prototipe memakai varian dangerSoft; menunggu varian di x-button (catatan T-05). --}}
                                    <x-button variant="secondary" size="sm" wire:click="confirmCancel({{ $booking->id }})">Batalkan</x-button>
                                </div>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
