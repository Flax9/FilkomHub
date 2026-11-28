{{-- Kartu putih dengan judul opsional. --}}
@props(['title' => null])

<section {{ $attributes->merge(['class' => 'rounded-card bg-white ring-1 ring-line']) }}>
    @if ($title)
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
            <h2 class="font-display text-base font-bold">{{ $title }}</h2>
            {{ $right ?? '' }}
        </div>
    @endif
    <div class="p-4">{{ $slot }}</div>
</section>
