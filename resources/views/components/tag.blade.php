{{-- Label kecil bertone (ok | warn | bad | info | idle | brand), opsional dengan ikon. --}}
@props(['tone' => 'idle', 'icon' => null])
<span {{ $attributes->class('inline-flex items-center gap-1 rounded-label px-2 py-0.5 text-xs font-semibold ring-1 ring-inset whitespace-nowrap '.\App\Shared\Ui\StatusTone::classes($tone)) }}>@if ($icon)<x-ui-icon :name="$icon" class="h-3.5 w-3.5" />@endif{{ $slot }}</span>
