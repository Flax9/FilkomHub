{{--
    Input berlabel dengan validasi inline (F.3). Label selalu terlihat; galat memakai
    aria-invalid dan role="alert". Pesan galat diambil otomatis dari $errors.

    <x-field name="nama_kegiatan" label="Nama kegiatan" required />
    <x-field name="deskripsi" label="Deskripsi" as="textarea" rows="4" />
    <x-field name="jenis" label="Jenis" as="select" :options="['akademik' => 'Akademik']" placeholder="Pilih jenis" />
--}}
@props(['name', 'label', 'as' => 'input', 'type' => 'text', 'value' => null, 'hint' => null,
        'options' => [], 'placeholder' => null, 'required' => false, 'rows' => 4])
@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
    $current = old($name, $value);
    $control = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-slate-500 '
        .'focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg aria-[invalid=true]:ring-bad-bg';
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-err' : ''));
    $common = $attributes->except('id')->merge([
        'id' => $id, 'name' => $name, 'class' => $control,
        'aria-invalid' => $error ? 'true' : 'false',
        'aria-describedby' => $describedBy ?: null,
        'required' => $required ?: null,
    ]);
@endphp
<div class="min-w-0">
    <label for="{{ $id }}" class="mb-1 block text-sm font-semibold text-ink">
        {{ $label }}@if ($required) <span class="text-bad-fg" aria-hidden="true">*</span>@endif
    </label>
    @if ($as === 'textarea')
        <textarea rows="{{ $rows }}" {{ $common }}>{{ $current }}</textarea>
    @elseif ($as === 'select')
        <select {{ $common }}>
            @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $optValue => $optLabel)
                <option value="{{ $optValue }}" @selected((string) $optValue === (string) $current)>{{ $optLabel }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $type }}" value="{{ $current }}" placeholder="{{ $placeholder }}" {{ $common }}>
    @endif
    @if ($hint)
        <p class="mt-1 text-xs text-ink-mute" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="mt-1 flex items-start gap-1 text-sm font-medium text-bad-fg" id="{{ $id }}-err" role="alert">
            <x-ui-icon name="circle-alert" class="mt-0.5 h-4 w-4" />{{ $error }}
        </p>
    @endif
</div>
