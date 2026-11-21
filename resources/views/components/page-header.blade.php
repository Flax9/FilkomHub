{{-- Kepala halaman: satu h1 per layar (F.3, Accessibility), subjudul, tombol kembali, aksi. --}}
@props(['title', 'sub' => null, 'backHref' => null, 'backLabel' => 'Kembali'])
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div class="min-w-0">
        @if ($backHref)
            <a href="{{ $backHref }}" class="-ml-1 mb-1 inline-flex min-h-10 items-center gap-1 rounded-ctl px-1 text-sm font-medium text-brand-600 hover:underline active:bg-brand-50">
                <x-ui-icon name="arrow-left" class="h-4 w-4" />{{ $backLabel }}
            </a>
        @endif
        <h1 class="text-2xl font-bold text-ink">{{ $title }}</h1>
        @if ($sub)
            <p class="mt-1 max-w-2xl text-ink-soft">{{ $sub }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
