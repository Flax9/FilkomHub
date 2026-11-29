@use('App\Modules\Facility\Services\BookingRuleChecker')
@php
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-slate-500 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg disabled:bg-ground disabled:text-ink-soft';
    $isNew = $editing === 'new';
@endphp

<div>
    <x-page-header title="Kelola ruang dan aturan"
                   :subtitle="$unitLabel ? 'Ruang milik unit '.$unitLabel.'. Perubahan langsung tampil di pencarian dan berlaku untuk booking baru.' : 'Akun Anda belum terhubung ke unit pengelola ruang.'">
        @if ($unitLabel && $editing === null)
            <x-slot:actions>
                <x-button wire:click="startCreate">Tambah ruang</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($editing !== null)
        <form wire:submit="save" novalidate class="mb-5 space-y-4 rounded-card bg-white p-4 ring-1 ring-line sm:p-5" aria-labelledby="room-form-title">
            <h2 id="room-form-title" class="font-display text-lg font-bold">{{ $isNew ? 'Tambah ruang' : 'Ubah ruang dan aturan: '.$code }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-facility::field id="code" label="Kode ruang" :error="$errors->first('code')" :required="$isNew"
                                   :hint="$isNew ? 'Kode gedung, lantai, dan nomor ruang. Tidak bisa diubah setelah disimpan.' : 'Kode tidak bisa diubah.'">
                    <input id="code" type="text" wire:model="code" placeholder="mis. F3.7" class="{{ $ctl }} font-mono" @disabled(! $isNew)
                           @if ($errors->has('code')) aria-invalid="true" aria-describedby="code-err" @endif>
                </x-facility::field>
                <x-facility::field id="name" label="Nama ruang" :error="$errors->first('name')" required class="sm:col-span-1 lg:col-span-3">
                    <input id="name" type="text" wire:model="name" placeholder="mis. Ruang Kelas" class="{{ $ctl }}" @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-err" @endif>
                </x-facility::field>
                <x-facility::field id="type" label="Jenis" :error="$errors->first('type')" required>
                    <input id="type" type="text" list="room-types" wire:model="type" class="{{ $ctl }}">
                    <datalist id="room-types">@foreach ($types as $option)<option value="{{ $option }}"></option>@endforeach</datalist>
                </x-facility::field>
                <x-facility::field id="building" label="Gedung" :error="$errors->first('building')" required>
                    <input id="building" type="text" list="room-buildings" wire:model="building" placeholder="mis. Gedung F" class="{{ $ctl }}">
                    <datalist id="room-buildings">@foreach ($buildings as $option)<option value="{{ $option }}"></option>@endforeach</datalist>
                </x-facility::field>
                <x-facility::field id="capacity" label="Kapasitas (orang)" :error="$errors->first('capacity')" required>
                    <input id="capacity" type="number" min="1" inputmode="numeric" wire:model="capacity" class="{{ $ctl }}" @if ($errors->has('capacity')) aria-invalid="true" aria-describedby="capacity-err" @endif>
                </x-facility::field>
                <x-facility::field id="facilities" label="Fasilitas" :error="$errors->first('facilities')" hint="Pisahkan dengan koma, mis. Proyektor, AC">
                    <input id="facilities" type="text" wire:model="facilities" class="{{ $ctl }}">
                </x-facility::field>
            </div>

            <fieldset class="rounded-card bg-ground p-4 ring-1 ring-line">
                <legend class="px-1 text-sm font-semibold text-ink">Aturan penggunaan</legend>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <x-facility::field id="opensAt" label="Buka" :error="$errors->first('opensAt')" required>
                        <input id="opensAt" type="time" step="1800" wire:model="opensAt" class="{{ $ctl }}">
                    </x-facility::field>
                    <x-facility::field id="closesAt" label="Tutup" :error="$errors->first('closesAt')" required>
                        <input id="closesAt" type="time" step="1800" wire:model="closesAt" class="{{ $ctl }}" @if ($errors->has('closesAt')) aria-invalid="true" aria-describedby="closesAt-err" @endif>
                    </x-facility::field>
                    <x-facility::field id="maxHours" label="Durasi maksimum (jam)" :error="$errors->first('maxHours')" required>
                        <input id="maxHours" type="number" min="1" max="15" wire:model="maxHours" class="{{ $ctl }}">
                    </x-facility::field>
                    <x-facility::field id="leadDays" label="Batas pengajuan (H-)" :error="$errors->first('leadDays')" required hint="0 berarti boleh diajukan di hari yang sama">
                        <input id="leadDays" type="number" min="0" max="30" wire:model="leadDays" class="{{ $ctl }}">
                    </x-facility::field>
                </div>
                <label class="mt-3 flex min-h-10 items-center gap-2 text-sm text-ink">
                    <input type="checkbox" wire:model="requiresApproval" class="h-4 w-4 rounded-label border-slate-400 text-brand-700 focus:ring-brand-200">
                    Perlu persetujuan admin unit
                </label>
                <p class="mt-2 text-sm text-ink-soft">Aturan baru berlaku untuk booking baru; booking yang sudah ada tidak berubah. Perubahan dicatat di log.</p>
            </fieldset>

            <div class="flex flex-wrap gap-2">
                <x-button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $isNew ? 'Simpan ruang' : 'Simpan perubahan' }}</x-button>
                <x-button variant="secondary" wire:click="closePanels">Batal</x-button>
            </div>
        </form>
    @endif

    @if ($deactivating)
        <section class="mb-5 space-y-3 rounded-card bg-white p-4 ring-1 ring-line sm:p-5" role="alertdialog" aria-labelledby="deactivate-title">
            <h2 id="deactivate-title" class="font-display text-lg font-bold">Nonaktifkan {{ $deactivating->code }} {{ $deactivating->name }}?</h2>
            @if ($affected->isNotEmpty())
                <x-banner tone="warn" icon="circle-alert" :title="$affected->count().' booking mendatang akan dibatalkan'">
                    Pemesannya menerima notifikasi Penting agar bisa booking ruang lain.
                </x-banner>
                <ul class="divide-y divide-line rounded-card ring-1 ring-line">
                    @foreach ($affected as $booking)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-3 py-2 text-sm">
                            <span class="font-medium text-ink">{{ $booking->title }}</span>
                            <span class="text-ink-soft">{{ $booking->scheduleLabel() }}</span>
                            <x-tag :tone="$booking->statusTone()">{{ $booking->statusLabel() }}</x-tag>
                            <x-kode>{{ $booking->code }}</x-kode>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-ink-soft">Tidak ada booking mendatang di ruang ini.</p>
            @endif
            <x-facility::field id="reason" label="Alasan" :error="$errors->first('reason')" required hint="Tampil di pencarian ruang, mis. Renovasi plafon sampai 30 Nov">
                <input id="reason" type="text" wire:model="reason" maxlength="120" class="{{ $ctl }}" aria-required="true"
                       @if ($errors->has('reason')) aria-invalid="true" aria-describedby="reason-err" @endif>
            </x-facility::field>
            <div class="flex flex-wrap gap-2">
                <x-button variant="danger" wire:click="deactivate" wire:loading.attr="disabled" wire:target="deactivate">Nonaktifkan</x-button>
                <x-button variant="secondary" wire:click="closePanels">Batal</x-button>
            </div>
        </section>
    @endif

    <section class="rounded-card bg-white ring-1 ring-line">
        @if ($rooms->isEmpty())
            <x-empty-state icon="building-2" title="Belum ada ruang di unit ini">Tambahkan ruang pertama dengan tombol Tambah ruang.</x-empty-state>
        @else
            <div class="scroll-x relative" tabindex="0" role="region" aria-label="Tabel ruang">
                <table class="w-full min-w-[820px] text-sm">
                    <caption class="sr-only">Ruang milik unit {{ $unitLabel }}</caption>
                    <thead class="bg-ground text-left text-sm font-semibold text-ink-soft">
                        <tr>
                            <th scope="col" class="px-4 py-2">Ruang</th>
                            <th scope="col" class="px-4 py-2">Kapasitas</th>
                            <th scope="col" class="px-4 py-2">Jam</th>
                            <th scope="col" class="px-4 py-2">Maks</th>
                            <th scope="col" class="px-4 py-2">Batas</th>
                            <th scope="col" class="px-4 py-2">Persetujuan</th>
                            <th scope="col" class="px-4 py-2">Status</th>
                            <th scope="col" class="px-4 py-2"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rooms as $room)
                            <tr class="border-t border-line align-top" wire:key="room-{{ $room->id }}">
                                <td class="px-4 py-3">
                                    <div class="flex items-start gap-3">
                                        <x-kode>{{ $room->code }}</x-kode>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink">{{ $room->name }}</p>
                                            <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-ink-soft"><span>{{ $room->building }}</span><span>{{ $room->type }}</span></p>
                                            @if (! $room->is_active && $room->inactive_reason)
                                                <p class="mt-0.5 text-xs text-ink-soft">Alasan nonaktif: {{ $room->inactive_reason }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="tabular px-4 py-3">{{ $room->capacity }}</td>
                                <td class="tabular px-4 py-3">{{ $format($room->rule?->opens_at) }}–{{ $format($room->rule?->closes_at) }}</td>
                                <td class="tabular px-4 py-3">{{ $room->rule ? BookingRuleChecker::duration($room->rule->max_duration_minutes) : '–' }}</td>
                                <td class="px-4 py-3">{{ $room->rule?->lead_days ? 'H-'.$room->rule->lead_days : '–' }}</td>
                                <td class="px-4 py-3">{{ $room->requires_approval ? 'Perlu' : 'Otomatis' }}</td>
                                <td class="px-4 py-3">
                                    <x-tag :tone="$room->is_active ? 'ok' : 'idle'">{{ $room->is_active ? 'Aktif' : 'Nonaktif' }}</x-tag>
                                    @if ($room->upcoming_count)
                                        <p class="mt-1 text-xs text-ink-soft">{{ $room->upcoming_count }} booking mendatang</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <x-button variant="ghost" size="sm" wire:click="startEdit({{ $room->id }})">Ubah</x-button>
                                        @if ($room->is_active)
                                            {{-- Prototipe memakai dangerSoft; menunggu varian di x-button (catatan T-05). --}}
                                            <x-button variant="secondary" size="sm" wire:click="startDeactivate({{ $room->id }})">Nonaktifkan</x-button>
                                        @else
                                            <x-button variant="secondary" size="sm" wire:click="activate({{ $room->id }})">Aktifkan</x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
