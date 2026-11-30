{{-- Skill gap mahasiswa bimbingan untuk Dosen PA (ADV-AC-05.1, DEF-ADV-025). --}}
<div>
    <x-card title="Skill gap" data-testid="sv-skill-gap">
        @if (! $rec)
            <p class="text-sm text-ink-soft">Data akademik mahasiswa ini belum tersinkron.</p>
        @elseif (! $rec->career->isAi())
            <p class="text-sm text-ink-soft" data-testid="sv-skill-gap-hidden">Analisis skill gap tersedia saat model AI aktif. Saat ini rekomendasi dihitung dengan aturan sederhana.</p>
        @else
            @include('advisor::partials.skill-gap', ['rec' => $rec, 'subject' => 'mahasiswa'])
        @endif
    </x-card>
</div>
