{{--
    Tombol berlabel tanpa ikon. Varian: primary, secondary, ghost, danger.
    Jadi <a> bila diberi href.
--}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null])

@php
    $variants = [
        'primary' => 'bg-brand-700 text-white hover:bg-brand-800 active:bg-brand-900',
        'secondary' => 'bg-white text-brand-700 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 active:bg-brand-100',
        'ghost' => 'text-brand-700 hover:bg-brand-50 active:bg-brand-100',
        'danger' => 'bg-bad-fg text-white hover:bg-red-800 active:bg-red-900',
    ];
    $sizes = ['sm' => 'px-3 py-2 text-sm min-h-9', 'md' => 'px-4 py-2.5 text-sm min-h-11'];
    $class = 'inline-flex items-center justify-center gap-2 rounded-ctl font-semibold disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $class]) }}>{{ $slot }}</button>
@endif
