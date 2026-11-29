{{--
    Kolom formulir (prototipe ui.js field()): label selalu terlihat, petunjuk, galat dengan role="alert".
    Kontrol diletakkan di slot dan wajib memakai id = $id serta aria-invalid/aria-describedby sendiri.
--}}
@props(['id', 'label', 'error' => null, 'required' => false, 'hint' => null])

<div {{ $attributes }}>
    <label for="{{ $id }}" class="mb-1 block text-sm font-semibold text-ink">
        {{ $label }}@if ($required)<span class="text-bad-fg" aria-hidden="true"> *</span>@endif
    </label>
    {{ $slot }}
    @if ($error)
        <p id="{{ $id }}-err" class="mt-1 flex items-start gap-1 text-sm font-medium text-bad-fg" role="alert">
            <x-icon name="circle-alert" class="mt-0.5 h-4 w-4" />{{ $error }}
        </p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-xs text-ink-mute">{{ $hint }}</p>
    @endif
</div>
