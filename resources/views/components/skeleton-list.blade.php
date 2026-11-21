{{-- Skeleton saat memuat (P95 <= 2 detik). Dipakai dengan wire:loading di komponen Livewire. --}}
@props(['rows' => 4, 'what' => 'data'])
<div class="space-y-3 p-4" aria-busy="true">
    <p class="text-sm text-ink-soft">Memuat {{ $what }}…</p>
    @for ($i = 0; $i < $rows; $i++)
        <div class="flex gap-3">
            <div class="skeleton h-10 w-10 shrink-0"></div>
            <div class="flex-1 space-y-2"><div class="skeleton h-4 w-2/3"></div><div class="skeleton h-3 w-1/2"></div></div>
        </div>
    @endfor
</div>
