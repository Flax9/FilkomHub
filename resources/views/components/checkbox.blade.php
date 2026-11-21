@props(['name', 'label', 'hint' => null, 'checked' => false, 'value' => '1'])
@php($id = $attributes->get('id', $name))
<label for="{{ $id }}" class="flex cursor-pointer items-start gap-3">
    <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @checked(old($name, $checked))
        {{ $attributes->except('id')->class('mt-0.5 h-5 w-5 rounded border-slate-400 text-brand-700 focus:ring-brand-500') }}>
    <span>
        <span class="text-sm font-medium text-ink">{{ $label }}</span>
        @if ($hint)<span class="block text-xs text-ink-mute">{{ $hint }}</span>@endif
    </span>
</label>
