{{-- Langkah booking (FAC-NF-09: pengajuan selesai dalam 3 layar). --}}
@props(['current' => 1])

<ol class="mb-5 flex items-center gap-2 text-sm" aria-label="Langkah booking">
    @foreach (['Pilih ruang', 'Isi data kegiatan', 'Selesai'] as $i => $label)
        @php($step = $i + 1)
        <li @class([
                'flex items-center gap-2',
                'font-semibold text-brand-700' => $step === $current,
                'text-ok-fg' => $step < $current,
                'text-ink-mute' => $step > $current,
            ]) @if ($step === $current) aria-current="step" @endif>
            <span @class([
                    'grid h-6 w-6 place-items-center rounded-full text-xs font-bold',
                    'bg-brand-700 text-white' => $step === $current,
                    'bg-ok-bg text-ok-fg' => $step < $current,
                    'bg-idle-bg' => $step > $current,
                ])>{{ $step < $current ? '✓' : $step }}</span>
            <span @class(['hidden sm:inline' => $step !== $current])>{{ $label }}</span>
        </li>
        @if ($step < 3)
            <li aria-hidden="true" class="h-px w-6 bg-line"></li>
        @endif
    @endforeach
</ol>
