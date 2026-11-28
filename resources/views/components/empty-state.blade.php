@props(['icon' => 'inbox', 'title'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-4 py-8 text-center']) }}>
    <span class="grid h-12 w-12 place-items-center rounded-card bg-brand-50 text-brand-700">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <p class="mt-3 font-semibold text-ink">{{ $title }}</p>
    @if (trim($slot))
        <p class="mt-1 max-w-md text-sm text-ink-soft">{{ $slot }}</p>
    @endif
</div>
