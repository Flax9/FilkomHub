{{-- Indikator proses saat skill gap dihitung (ADV-NF-01). --}}
<div>
    <x-card title="Skill gap">
        <p role="status" aria-live="polite" class="text-sm text-ink-soft">Memuat skill gap… Model AI sedang menghitung jalur mahasiswa.</p>
        <div class="mt-3 space-y-3" aria-hidden="true">
            @for ($i = 0; $i < 3; $i++)
                <div class="h-3 animate-pulse rounded-full bg-idle-bg"></div>
            @endfor
        </div>
    </x-card>
</div>
