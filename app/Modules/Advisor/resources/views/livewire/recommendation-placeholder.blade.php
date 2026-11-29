{{-- Indikator proses halaman Rekomendasi (DEF-ADV-016, ADV-NF-01 "dengan indikator proses"). --}}
<div>
    <x-page-header title="Rekomendasi" subtitle="Jalur karier, skill gap, dan mata kuliah pilihan berdasarkan nilai dan portofolio Anda." />

    <div role="status" aria-live="polite" class="mb-4 flex items-center gap-3 rounded-card bg-info-bg px-4 py-3 text-sm text-info-fg ring-1 ring-info-line" data-testid="rec-loading">
        <span class="h-4 w-4 shrink-0 animate-spin rounded-full border-2 border-info-fg border-t-transparent motion-reduce:animate-none" aria-hidden="true"></span>
        Memuat rekomendasi… Model AI sedang menghitung jalur karier Anda.
    </div>

    <div class="space-y-4" aria-hidden="true">
        @foreach ([['w-1/3', 4], ['w-1/2', 5], ['w-2/5', 3]] as [$titleWidth, $lines])
            <section class="rounded-card bg-white ring-1 ring-line">
                <div class="border-b border-line px-4 py-3"><div class="h-4 {{ $titleWidth }} animate-pulse rounded bg-idle-bg motion-reduce:animate-none"></div></div>
                <div class="space-y-3 p-4">
                    @for ($i = 0; $i < $lines; $i++)
                        <div class="h-3 animate-pulse rounded bg-idle-bg motion-reduce:animate-none" style="width: {{ 90 - $i * 12 }}%"></div>
                    @endfor
                </div>
            </section>
        @endforeach
    </div>
</div>
