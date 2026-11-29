{{--
    Kartu ringkas "Rekomendasi jalur" di dasbor (DEF-ADV-015): jalur teratas + keyakinan + tautan ke
    halaman Rekomendasi. Parameter: $career (?CareerPrediction). Detail teknis fallback tidak ditampilkan.
--}}
<x-card title="Rekomendasi jalur">
    @if (! $career)
        <p class="text-sm text-ink-soft">Rekomendasi jalur tersedia setelah data akademik tersinkron.</p>
    @else
        <x-slot:right>
            <x-tag :tone="$career->isAi() ? 'info' : 'idle'">{{ $career->isAi() ? 'Sumber: AI' : 'Sumber: aturan' }}</x-tag>
        </x-slot:right>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs text-ink-mute">Jalur karier paling sesuai</p>
                <p class="font-display text-2xl font-bold leading-tight text-brand-700">{{ $career->label }}</p>
                <p class="mt-0.5 text-sm text-ink-soft">
                    @if ($career->isAi() && isset($career->probabilitas[$career->kelas]))
                        Keyakinan <span class="font-semibold tabular-nums">{{ number_format($career->probabilitas[$career->kelas] * 100, 0) }}%</span> · model pada data contoh
                    @else
                        {{ \App\Modules\Advisor\Services\Ai\FallbackReason::message(\App\Modules\Advisor\Services\Ai\FallbackReason::code($career->fallbackReason)) }}
                    @endif
                </p>
            </div>
            @if (\Illuminate\Support\Facades\Route::has('advisor.recommendation'))
                <x-button size="sm" :href="route('advisor.recommendation')">Lihat rekomendasi</x-button>
            @endif
        </div>
    @endif
</x-card>
