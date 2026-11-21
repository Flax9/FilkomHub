{{-- Kartu. Opsional judul (title) dan slot "actions" di kanan kepala kartu. --}}
@props(['title' => null])
<section {{ $attributes->class('rounded-card bg-white ring-1 ring-line') }}>
    @if ($title)
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
            <h2 class="font-display text-base font-bold">{{ $title }}</h2>
            {{ $actions ?? '' }}
        </div>
    @endif
    {{ $slot }}
</section>
