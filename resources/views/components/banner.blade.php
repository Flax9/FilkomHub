{{--
    Banner kondisi (prototipe ui.js banner()). Tone: ok, warn, bad, info, idle.
    bad/warn memakai role="alert", lainnya role="status".
--}}
@props(['tone' => 'info', 'icon' => 'info', 'title'])

@php
    $tones = [
        'ok' => 'bg-ok-bg text-ok-fg ring-ok-line',
        'warn' => 'bg-warn-bg text-warn-fg ring-warn-line',
        'bad' => 'bg-bad-bg text-bad-fg ring-bad-line',
        'info' => 'bg-info-bg text-info-fg ring-info-line',
        'idle' => 'bg-idle-bg text-idle-fg ring-idle-line',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-start gap-3 rounded-card px-4 py-3 ring-1 ring-inset '.($tones[$tone] ?? $tones['info'])]) }}
     role="{{ in_array($tone, ['bad', 'warn'], true) ? 'alert' : 'status' }}">
    <span class="mt-0.5"><x-icon :name="$icon" class="h-5 w-5" /></span>
    <div class="min-w-[12rem] flex-1">
        <p class="font-semibold">{{ $title }}</p>
        @if (trim($slot))
            <p class="text-sm opacity-90">{{ $slot }}</p>
        @endif
    </div>
    {{ $action ?? '' }}
</div>
