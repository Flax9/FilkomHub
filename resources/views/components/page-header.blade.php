{{--
    Signage band (revisi 3): satu-satunya elemen "berani" per halaman. Satu h1 per layar.
    Prop: title (teks judul), subtitle, back (URL tautan kembali), backLabel.
    Slot opsional: $heading (isi h1 kustom, mis. papan kode ruang), $actions (tombol), $figure (satu angka kunci).
--}}
@props(['title' => '', 'subtitle' => null, 'back' => null, 'backLabel' => 'Kembali'])

<header class="band mb-5 px-5 pb-14 pt-5 sm:px-7 sm:py-7">
    <div class="band-ub bottom-0 right-4 h-14 w-12 sm:right-8 sm:h-[86%] sm:w-36 lg:w-44" aria-hidden="true"></div>
    <div class="relative grid gap-x-8 gap-y-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end sm:pr-40 lg:pr-48">
        <div class="min-w-0 max-w-2xl">
            @if ($back)
                <a href="{{ $back }}" wire:navigate class="-ml-1 mb-2 inline-flex min-h-10 items-center gap-1 rounded-ctl px-1 text-sm font-semibold text-white/90 hover:underline">
                    <x-icon name="arrow-left" class="h-4 w-4" />{{ $backLabel }}
                </a>
            @endif
            <h1 class="band-title">{{ $heading ?? $title }}</h1>
            @if ($subtitle)
                <div class="mt-2 text-white/85">{{ $subtitle }}</div>
            @endif
            @isset($actions)
                <div class="mt-5 flex flex-wrap gap-2">{{ $actions }}</div>
            @endisset
        </div>
        @isset($figure)
            <div class="band-figure min-w-0">{{ $figure }}</div>
        @endisset
    </div>
</header>
