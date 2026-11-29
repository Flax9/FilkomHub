@php($approved = $booking->status === \App\Modules\Facility\Models\Booking::STATUS_DISETUJUI)

<div>
    <x-facility::stepper :current="3" />

    <div class="mx-auto max-w-2xl">
        <section class="rounded-card bg-white ring-1 ring-line">
            <div class="p-6 text-center">
                <div @class([
                    'icon-lg mx-auto grid h-14 w-14 place-items-center rounded-full',
                    'bg-ok-bg text-ok-fg' => $approved,
                    'bg-warn-bg text-warn-fg' => ! $approved,
                ])>
                    <x-icon :name="$approved ? 'circle-check' : 'hourglass'" />
                </div>
                <h1 class="mt-3 font-display text-2xl font-bold">{{ $approved ? 'Booking disetujui' : 'Booking diajukan' }}</h1>
                <p class="mt-1 text-ink-soft">
                    @if ($approved)
                        Ruang sudah tercatat untuk kegiatan Anda. Pengingat dikirim 1 jam sebelum mulai.
                    @else
                        Menunggu persetujuan admin unit {{ $booking->room->unitLabel() }}. Anda akan menerima notifikasi saat diputuskan.
                    @endif
                </p>
                <div class="mt-3"><x-tag :tone="$booking->statusTone()">{{ $booking->statusLabel() }}</x-tag></div>
            </div>

            <dl class="grid grid-cols-1 gap-4 border-t border-line p-5 sm:grid-cols-2">
                <div><dt class="text-sm font-medium text-ink-mute">Nomor booking</dt><dd class="mt-0.5"><x-kode>{{ $booking->code }}</x-kode></dd></div>
                <div><dt class="text-sm font-medium text-ink-mute">Ruang</dt><dd class="mt-0.5 text-ink"><x-kode>{{ $booking->room->code }}</x-kode> {{ $booking->room->name }}</dd></div>
                <div><dt class="text-sm font-medium text-ink-mute">Waktu</dt><dd class="mt-0.5 text-ink">{{ $booking->scheduleLabel() }}</dd></div>
                <div><dt class="text-sm font-medium text-ink-mute">Kegiatan</dt><dd class="mt-0.5 break-words text-ink">{{ $booking->title }} ({{ $booking->activityLabel() }})</dd></div>
                <div><dt class="text-sm font-medium text-ink-mute">Peserta</dt><dd class="mt-0.5 text-ink">{{ $booking->participants }} orang</dd></div>
                <div><dt class="text-sm font-medium text-ink-mute">Penanggung jawab</dt><dd class="mt-0.5 break-words text-ink">{{ $booking->person_in_charge }}</dd></div>
            </dl>

            <div class="flex flex-wrap justify-center gap-2 border-t border-line p-4">
                <x-button :href="route('facility.bookings.index', ['booking' => $booking->code])" wire:navigate>Lihat booking saya</x-button>
                <x-button variant="secondary" :href="route('facility.rooms.index')" wire:navigate>Booking ruang lain</x-button>
            </div>
        </section>
    </div>
</div>
