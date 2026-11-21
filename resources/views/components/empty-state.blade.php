{{-- State kosong / informasi (F.4.6). Slot default = aksi opsional. --}}
@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->class('flex flex-col items-center gap-2 px-6 py-12 text-center') }}>
    <div class="grid h-12 w-12 place-items-center rounded-full bg-brand-50 text-brand-700"><x-ui-icon :name="$icon" class="h-6 w-6" /></div>
    <h3 class="mt-1 font-display text-base font-bold">{{ $title }}</h3>
    @if ($text)
        <p class="max-w-sm text-sm text-ink-soft">{{ $text }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
