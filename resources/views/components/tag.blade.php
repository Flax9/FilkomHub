{{-- Label status kecil. Tone: ok, warn, bad, info, idle, brand. --}}
@props(['tone' => 'idle', 'icon' => null])

@php
    $tones = [
        'ok' => 'bg-ok-bg text-ok-fg ring-ok-line',
        'warn' => 'bg-warn-bg text-warn-fg ring-warn-line',
        'bad' => 'bg-bad-bg text-bad-fg ring-bad-line',
        'info' => 'bg-info-bg text-info-fg ring-info-line',
        'idle' => 'bg-idle-bg text-idle-fg ring-idle-line',
        'brand' => 'bg-brand-700 text-white ring-brand-700',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-label px-2 py-0.5 text-xs font-semibold ring-1 ring-inset '.($tones[$tone] ?? $tones['idle'])]) }}>
    @if ($icon)
        <x-icon :name="$icon" class="h-3.5 w-3.5" />
    @endif
    {{ $slot }}
</span>
