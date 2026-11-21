@props(['value', 'max', 'label', 'tone' => 'bg-brand-600'])
@php($pct = $max > 0 ? min(100, (int) round($value / $max * 100)) : 0)
<div class="h-2.5 w-full rounded-full bg-idle-bg" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-label="{{ $label }}">
    <div class="h-2.5 rounded-full {{ $tone }}" style="width: {{ $pct }}%"></div>
</div>
