@props(['title' => null])
<x-layouts.base :title="$title ?? null">
    {{ $slot }}
</x-layouts.base>
