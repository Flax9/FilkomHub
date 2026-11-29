{{--
    Garis waktu pemakaian ruang (prototipe revisi 3), komponen bersama: dipakai halaman masuk dan
    modul Facility. Sumbu tetap 07.00–22.00 agar antar-ruang bisa dibandingkan.
    segments: list of ['start' => menit, 'end' => menit, 'kind' => tutup|kuliah|booking|rawat, 'label' => teks]
    pickStart/pickEnd: jam pilihan pengguna (menit), opsional.
--}}
@props(['segments', 'code', 'pickStart' => null, 'pickEnd' => null])

@php
    $fmt = fn (int $m) => sprintf('%02d.%02d', intdiv($m, 60), $m % 60);

    $axisStart = 420;  // 07.00
    $axisEnd = 1320;   // 22.00
    $pos = fn (int $m) => round((max($axisStart, min($axisEnd, $m)) - $axisStart) / ($axisEnd - $axisStart) * 100, 2);

    $used = collect($segments)->reject(fn ($s) => $s['kind'] === 'tutup')
        ->map(fn ($s) => $s['label'].' '.$fmt($s['start']).'–'.$fmt($s['end']))
        ->implode('; ');
    $description = "Pemakaian {$code}: ".($used ?: 'belum ada').'.'
        .($pickStart !== null ? ' Pilihan Anda '.$fmt($pickStart).'–'.$fmt($pickEnd).'.' : '');
@endphp

<div {{ $attributes->merge(['class' => 'dayline']) }} role="img" aria-label="{{ $description }}">
    <div class="dayline-track">
        @foreach ($segments as $segment)
            @php($left = $pos($segment['start']))
            @php($width = $pos($segment['end']) - $left)
            @if ($width > 0)
                <span class="seg-{{ $segment['kind'] }}" style="left: {{ $left }}%; width: {{ $width }}%"
                      title="{{ $segment['label'] }} {{ $fmt($segment['start']) }}–{{ $fmt($segment['end']) }}"></span>
            @endif
        @endforeach
    </div>
    @if ($pickStart !== null)
        <span class="dayline-pick" style="left: calc({{ $pos($pickStart) }}% - 3px); width: calc({{ $pos($pickEnd) - $pos($pickStart) }}% + 6px)"></span>
    @endif
    <div class="dayline-axis" aria-hidden="true">
        @foreach (['07', '10', '13', '16', '19', '22'] as $hour)
            <span>{{ $hour }}</span>
        @endforeach
    </div>
</div>
