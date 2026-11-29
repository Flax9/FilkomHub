@php
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-slate-500 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg';
    $aria = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby='.$field.'-err' : '';
@endphp

<div>
    <x-page-header title="Lapor kerusakan fasilitas"
                   subtitle="Laporan langsung masuk ke antrean petugas pemeliharaan. Status dikirim lewat notifikasi."
                   :back="route('facility.rooms.index')" back-label="Ruang" />

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
        <form wire:submit="submit" novalidate class="min-w-0 space-y-4 rounded-card bg-white p-4 ring-1 ring-line sm:p-5">
            @if ($source === \App\Core\Contracts\FacilityLinks::SOURCE_HELPDESK)
                <x-banner tone="info" icon="info" title="Diarahkan dari helpdesk">
                    Kerusakan fasilitas ditangani lewat formulir ini, jadi tidak dibuat tiket helpdesk ganda.
                </x-banner>
            @endif
            <x-facility::field id="roomCode" label="Ruang" :error="$errors->first('roomCode')" required>
                <select id="roomCode" wire:model="roomCode" class="{{ $ctl }}" aria-required="true" {{ $aria('roomCode') }}>
                    <option value="">Pilih ruang</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->code }}">{{ $room->code }} {{ $room->name }} ({{ $room->building }})</option>
                    @endforeach
                </select>
            </x-facility::field>

            <x-facility::field id="description" label="Deskripsi kerusakan" :error="$errors->first('description')" required>
                <textarea id="description" rows="4" wire:model="description" maxlength="1000" placeholder="mis. Proyektor tidak menyala, kabel HDMI putus"
                          class="{{ $ctl }}" aria-required="true" {{ $aria('description') }}></textarea>
            </x-facility::field>

            <x-facility::field id="photo" label="Foto (opsional)" :error="$errors->first('photo')" hint="JPG, PNG, atau WebP, maksimal 5 MB">
                <input id="photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" {{ $aria('photo') }}
                       class="block w-full text-sm text-ink file:mr-3 file:min-h-10 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
            </x-facility::field>
            <div wire:loading wire:target="photo" class="text-sm text-ink-soft">Mengunggah foto…</div>
            @if ($photo && ! $errors->has('photo'))
                <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto kerusakan" class="max-h-48 rounded-card ring-1 ring-line">
            @endif

            <div class="border-t border-line pt-4">
                <x-button type="submit" wire:loading.attr="disabled" wire:target="submit,photo">Kirim laporan</x-button>
            </div>
        </form>

        <x-card title="Laporan saya">
            @forelse ($reports as $report)
                <article @class(['-mx-4 border-b border-line px-4 py-3 first:-mt-4 last:-mb-4 last:border-0', 'bg-brand-50' => $highlight === (string) $report->id]) wire:key="r-{{ $report->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold text-ink"><x-kode>{{ $report->room->code }}</x-kode> {{ $report->room->name }}</p>
                        <x-tag :tone="$report->statusTone()">{{ $report->status }}</x-tag>
                    </div>
                    <p class="mt-1 break-words text-sm text-ink-soft">{{ $report->description }}</p>
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 text-xs text-ink-mute">
                        <x-kode>{{ $report->code() }}</x-kode>
                        <span>{{ $report->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</span>
                        @if ($report->isClosed())<span>Ditutup</span>@endif
                    </p>
                </article>
            @empty
                <x-empty-state icon="inbox" title="Belum ada laporan">Laporan yang Anda kirim akan tampil di sini.</x-empty-state>
            @endforelse
        </x-card>
    </div>
</div>
