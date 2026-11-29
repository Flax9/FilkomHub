@php
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-slate-500 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg aria-[invalid=true]:ring-bad-bg';
    // Galat validasi (setelah kirim) didahulukan; galat aturan ruang tampil langsung untuk kolom waktu dan peserta.
    $err = fn (string $field, bool $live = false) => $errors->first($field) ?: ($live ? ($check->errors[$field] ?? null) : null);
    $aria = fn (?string $error, string $id) => $error ? 'aria-invalid=true aria-describedby='.$id.'-err' : '';
    $conflict = $errors->first('conflict');
    $liveConflict = $check->errors['conflict'] ?? null;
    $roomUrl = route('facility.rooms.show', ['room' => $room, 'date' => $date]);
@endphp

<div>
    <x-facility::stepper :current="2" />

    <x-page-header title="Isi data kegiatan" :back="route('facility.rooms.index', ['date' => $date, 'start' => $start, 'end' => $end])" back-label="Ganti ruang" />

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
        <form wire:submit="submit" novalidate class="min-w-0 space-y-4 rounded-card bg-white p-4 ring-1 ring-line sm:p-5">
            @if ($source === \App\Core\Contracts\FacilityLinks::SOURCE_HELPDESK)
                <x-banner tone="info" icon="info" title="Diarahkan dari helpdesk">
                    Peminjaman ruang ditangani lewat formulir ini, jadi tidak dibuat tiket helpdesk ganda.
                </x-banner>
            @endif
            @if ($conflict)
                <x-banner tone="bad" icon="circle-alert" title="Waktu yang dipilih bentrok">
                    {{ $conflict }} Pilih jam lain atau ruang lain.
                    <x-slot:action>
                        <x-button variant="secondary" size="sm" :href="$roomUrl" wire:navigate>Lihat jam kosong</x-button>
                    </x-slot:action>
                </x-banner>
            @elseif ($liveConflict)
                <x-banner tone="warn" icon="clock" title="Jam ini tidak tersedia">{{ $liveConflict }}</x-banner>
            @elseif ($check->notice)
                <x-banner tone="info" icon="info" title="Ada pengajuan lain untuk waktu ini">{{ $check->notice }}</x-banner>
            @endif

            @php($e = $err('title'))
            <x-facility::field id="title" label="Nama kegiatan" :error="$e" required>
                <input id="title" type="text" wire:model="title" placeholder="mis. Rapat koordinasi panitia" maxlength="120"
                       class="{{ $ctl }}" aria-required="true" {{ $aria($e, 'title') }}>
            </x-facility::field>

            @php($e = $err('activityType'))
            <fieldset>
                <legend class="mb-1 block text-sm font-semibold text-ink">Jenis kegiatan<span class="text-bad-fg" aria-hidden="true"> *</span></legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['akademik' => 'Akademik', 'non_akademik' => 'Non-akademik'] as $value => $label)
                        <label @class([
                            'flex min-h-11 items-center gap-2 rounded-ctl px-3 py-2.5 ring-1 ring-inset',
                            'bg-brand-50 ring-brand-500' => $activityType === $value,
                            'ring-slate-300' => $activityType !== $value,
                        ])>
                            <input type="radio" name="activityType" value="{{ $value }}" wire:model.live="activityType" class="h-4 w-4 text-brand-700">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @if ($e)
                    <p class="mt-1 flex items-start gap-1 text-sm font-medium text-bad-fg" role="alert"><x-icon name="circle-alert" class="mt-0.5 h-4 w-4" />{{ $e }}</p>
                @else
                    <p class="mt-1 text-xs text-ink-mute">Kegiatan akademik (kuliah pengganti, seminar, sidang) diprioritaskan.</p>
                @endif
            </fieldset>

            <div class="grid gap-3 sm:grid-cols-3">
                @php($e = $err('date', true))
                <x-facility::field id="date" label="Tanggal" :error="$e" required>
                    <input id="date" type="date" wire:model.live="date" min="{{ now()->toDateString() }}" class="{{ $ctl }}" aria-required="true" {{ $aria($e, 'date') }}>
                </x-facility::field>
                @php($e = $err('start', true))
                <x-facility::field id="start" label="Mulai" :error="$e" required>
                    <input id="start" type="time" step="1800" wire:model.live="start" class="{{ $ctl }}" aria-required="true" {{ $aria($e, 'start') }}>
                </x-facility::field>
                @php($e = $err('end', true))
                <x-facility::field id="end" label="Selesai" :error="$e" required>
                    <input id="end" type="time" step="1800" wire:model.live="end" class="{{ $ctl }}" aria-required="true" {{ $aria($e, 'end') }}>
                </x-facility::field>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                @php($e = $err('participants', true))
                <x-facility::field id="participants" label="Jumlah peserta" :error="$e" required :hint="'Kapasitas ruang '.$room->capacity.' orang'">
                    <input id="participants" type="number" min="1" inputmode="numeric" wire:model.live.debounce.400ms="participants"
                           class="{{ $ctl }}" aria-required="true" {{ $aria($e, 'participants') }}>
                </x-facility::field>
                @php($e = $err('personInCharge'))
                <x-facility::field id="personInCharge" label="Penanggung jawab" :error="$e" required>
                    <input id="personInCharge" type="text" wire:model="personInCharge" maxlength="120" class="{{ $ctl }}" aria-required="true" {{ $aria($e, 'personInCharge') }}>
                </x-facility::field>
            </div>

            @if ($room->facilities->isNotEmpty())
                <fieldset>
                    <legend class="mb-1 block text-sm font-semibold text-ink">Kebutuhan fasilitas <span class="font-normal text-ink-mute">(opsional)</span></legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($room->facilities as $facility)
                            <label class="flex min-h-10 items-center gap-2 text-sm text-ink">
                                <input type="checkbox" value="{{ $facility->name }}" wire:model="needs" class="h-4 w-4 rounded-label border-slate-400 text-brand-700 focus:ring-brand-200">
                                {{ $facility->name }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            <x-facility::field id="note" label="Catatan untuk admin (opsional)" :error="$err('note')">
                <textarea id="note" rows="2" wire:model="note" maxlength="500" class="{{ $ctl }}"></textarea>
            </x-facility::field>

            @if ($isOrganization)
                <x-banner tone="info" icon="info" title="Booking atas nama organisasi">
                    Sebagai pengurus LO/LSO, booking Anda selalu ditinjau admin unit terlebih dulu.
                </x-banner>
            @endif

            @error('booking')
                <x-banner tone="bad" icon="circle-alert" title="Booking belum bisa diproses">{{ $message }}</x-banner>
            @enderror

            <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4">
                <x-button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="submit">
                    {{ $needsApproval ? 'Ajukan booking' : 'Booking sekarang' }}
                </x-button>
                <p class="text-sm text-ink-soft">
                    @if ($needsApproval)
                        Status awal: <b class="font-semibold text-ink">Menunggu persetujuan</b> admin unit.
                    @else
                        Langsung <b class="font-semibold text-ink">Disetujui</b> bila semua aturan terpenuhi.
                    @endif
                </p>
            </div>
        </form>

        <aside class="min-w-0 space-y-4">
            <section class="rounded-card bg-white p-4 ring-1 ring-line">
                <p class="text-sm font-medium text-ink-mute">Ruang dipilih</p>
                <div class="mt-2 flex items-start gap-3">
                    <span class="plate"><b>{{ $room->code }}</b><small>Lantai {{ $room->floor }}</small></span>
                    <div class="min-w-0">
                        <p class="font-display text-lg font-bold leading-tight">{{ $room->name }}</p>
                        <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-soft">
                            <span class="inline-flex items-center gap-1"><x-icon name="building-2" class="h-4 w-4" />{{ $room->building }}</span>
                            <span class="inline-flex items-center gap-1"><x-icon name="users" class="h-4 w-4" />{{ $room->capacity }} orang</span>
                        </p>
                    </div>
                </div>
                <p class="mt-3 text-sm text-ink">
                    @if ($slot)
                        {{ $slot->date->locale('id')->translatedFormat('l, j M Y') }}, {{ $slot->label() }}
                    @else
                        Pilih tanggal dan jam
                    @endif
                </p>
                <p class="mt-1 text-sm text-ink-soft">Dikelola unit {{ $room->unitLabel() }}</p>
            </section>

            <x-card title="Cek aturan ruang">
                <ul class="space-y-2 text-sm" aria-live="polite">
                    @forelse ($check->rules as $rule)
                        <li @class(['flex gap-2', 'text-ok-fg' => $rule['ok'], 'font-semibold text-bad-fg' => ! $rule['ok']])>
                            <x-icon :name="$rule['ok'] ? 'circle-check' : 'circle-alert'" class="mt-0.5 h-4 w-4" />
                            <span>{{ $rule['label'] }}<span class="sr-only">{{ $rule['ok'] ? ': terpenuhi' : ': belum terpenuhi' }}</span></span>
                        </li>
                    @empty
                        <li class="text-ink-soft">Isi tanggal dan jam untuk memeriksa aturan.</li>
                    @endforelse
                </ul>
            </x-card>
        </aside>
    </div>
</div>
