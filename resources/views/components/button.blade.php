{{--
    Tombol (F.3): primary | secondary | ghost | danger | danger-soft; ukuran md (>= 44 px) atau sm (>= 36 px).
    Bila diberi href, dirender sebagai <a>. Tombol ikon wajib diberi aria-label dan atribut icon.
--}}
@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'href' => null, 'icon' => null])
@php
    $variants = [
        'primary' => 'bg-brand-700 text-white hover:bg-brand-800 active:bg-brand-900',
        'secondary' => 'bg-white text-brand-700 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 active:bg-brand-100',
        'ghost' => 'text-brand-700 hover:bg-brand-50 active:bg-brand-100',
        'danger' => 'bg-bad-fg text-white hover:bg-red-800 active:bg-red-900',
        'danger-soft' => 'bg-white text-bad-fg ring-1 ring-inset ring-bad-line hover:bg-bad-bg active:bg-bad-line',
    ];
    $sizes = ['sm' => 'px-3 py-2 text-sm min-h-9', 'md' => 'px-4 py-2.5 text-sm min-h-11'];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-ctl font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed '
        .$sizes[$size].' '.$variants[$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>@if ($icon && $slot->isEmpty())<x-ui-icon :name="$icon" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>@if ($icon && $slot->isEmpty())<x-ui-icon :name="$icon" />@endif{{ $slot }}</button>
@endif
