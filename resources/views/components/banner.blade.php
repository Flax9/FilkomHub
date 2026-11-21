{{-- Banner status (mis. early warning, SSO down). tone: ok | warn | bad | info | idle. Slot = teks tambahan. --}}
@props(['tone' => 'info', 'icon' => 'info', 'title'])
<div {{ $attributes->class('flex flex-wrap items-start gap-3 rounded-card px-4 py-3 ring-1 ring-inset '.\App\Shared\Ui\StatusTone::classes($tone)) }}
    role="{{ in_array($tone, ['bad', 'warn'], true) ? 'alert' : 'status' }}">
    <span class="mt-0.5"><x-ui-icon :name="$icon" class="h-5 w-5" /></span>
    <div class="min-w-[12rem] flex-1">
        <p class="font-semibold">{{ $title }}</p>
        @if ($slot->isNotEmpty())
            <p class="text-sm opacity-90">{{ $slot }}</p>
        @endif
    </div>
    {{ $action ?? '' }}
</div>
