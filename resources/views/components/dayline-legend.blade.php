@props(['withPick' => true])

<div {{ $attributes->merge(['class' => 'flex flex-wrap gap-x-3 gap-y-1 text-xs text-ink-soft']) }}>
    @foreach ([['seg-free', 'Kosong'], ['seg-kuliah', 'Kuliah'], ['seg-booking', 'Booking'], ['seg-rawat', 'Perawatan'], ['seg-tutup', 'Tutup']] as [$class, $label])
        <span class="inline-flex items-center gap-1.5"><span class="swatch {{ $class }}"></span>{{ $label }}</span>
    @endforeach
    @if ($withPick)
        <span class="inline-flex items-center gap-1.5"><span class="swatch swatch-pick"></span>Jam pilihan Anda</span>
    @endif
</div>
