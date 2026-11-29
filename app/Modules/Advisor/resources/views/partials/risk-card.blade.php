{{--
    Kartu "Prediksi risiko studi" (C-3 T8, rencana B.7): Model A = model + aturan konsistensi label.
    Terpisah dari banner early warning (aturan pada kondisi sekarang). Tidak memicu notifikasi.
    Parameter: $risk (?StudyRiskPrediction), $audience ('mahasiswa'|'dosen'), $lecturer (?User),
    $nim (string), $hasEarlyWarning (bool).
    Detail teknis fallback (fallback_detail) TIDAK ditampilkan; hanya kalimat ramah dari kode.
--}}
@php($spec = app(\App\Modules\Advisor\Services\Ai\FeatureSpec::class))
<x-card title="Prediksi risiko studi">
    @if (! $risk)
        <p class="text-sm text-ink-soft">Prediksi belum tersedia. Prediksi dibuat setelah sinkron data akademik berikutnya.</p>
    @else
        <x-slot:right>
            <x-tag :tone="$risk->tone()">{{ $risk->label() }}</x-tag>
        </x-slot:right>

        <div class="space-y-3 text-sm">
            <p class="text-ink">
                Tingkat risiko <span class="font-semibold">{{ strtolower($risk->label()) }}</span> (prediksi)
                @if ($risk->confidence() !== null)
                    · keyakinan <span class="font-semibold tabular-nums">{{ number_format($risk->confidence() * 100, 0) }}%</span>
                @endif
            </p>

            @if ($risk->level === 'tinggi')
                <div class="rounded-ctl bg-bad-bg px-3 py-2 text-bad-fg ring-1 ring-bad-line">
                    @if ($audience === 'mahasiswa')
                        <p class="font-semibold">Risiko tinggi (prediksi), sebaiknya diskusikan rencana studi dengan Dosen PA.</p>
                        @if ($lecturer)
                            @php($subject = 'Diskusi rencana studi - NIM '.$nim)
                            <x-button variant="danger" size="sm" class="mt-2" href="mailto:{{ $lecturer->email }}?subject={{ rawurlencode($subject) }}">
                                Hubungi Dosen PA ({{ $lecturer->name }})
                            </x-button>
                        @else
                            <p class="mt-1">Dosen PA belum ditetapkan, hubungi bagian akademik.</p>
                        @endif
                    @else
                        <p class="font-semibold">Risiko tinggi (prediksi): pertimbangkan menjadwalkan diskusi rencana studi dengan mahasiswa ini.</p>
                    @endif
                </div>
            @endif

            @php($factors = $risk->factorSentences($spec))
            @if ($factors !== [])
                <div>
                    <p class="text-xs font-medium text-ink-mute">{{ $risk->isAi() ? 'Faktor utama (jalur keputusan model)' : 'Aturan yang terpenuhi' }}</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5 text-ink-soft">
                        @foreach ($factors as $factor)
                            <li>{{ $factor }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($risk->adjustment)
                @php($limit = app(\App\Modules\Advisor\Services\Ai\LabelConsistency::class)->rule()['semester_rendah_maks'])
                <p class="rounded-ctl bg-info-bg px-3 py-2 text-info-fg ring-1 ring-info-line">
                    Disesuaikan dengan aturan konsistensi: lulus &le; semester {{ $limit }} tidak lagi mungkin.
                    @if (($risk->adjustment['tingkat_sebelum'] ?? null) && $risk->adjustment['tingkat_sebelum'] !== $risk->level)
                        Perkiraan sebelum penyesuaian: {{ \App\Modules\Advisor\Models\StudyRiskPrediction::LEVELS[$risk->adjustment['tingkat_sebelum']] ?? $risk->adjustment['tingkat_sebelum'] }}.
                    @endif
                    <span class="block text-xs">{{ $risk->adjustmentReason() }}</span>
                </p>
            @endif

            @if ($risk->warningLabels() !== [])
                @php($subjectText = $audience === 'mahasiswa' ? 'sebagian data Anda' : 'sebagian data mahasiswa ini')
                <p class="text-warn-fg">Keyakinan rendah: {{ $subjectText }} berbeda dari data contoh model ({{ implode(', ', $risk->warningLabels()) }}).</p>
            @endif

            @if (($hasEarlyWarning && $risk->level === 'rendah') || (! $hasEarlyWarning && $risk->level === 'tinggi'))
                <p class="text-ink-soft">Prediksi ini berbeda dengan status early warning: early warning memeriksa ambang pada kondisi sekarang, sedangkan prediksi memperkirakan pola sampai lulus.</p>
            @endif

            <div class="border-t border-line pt-2 text-xs text-ink-mute">
                <p>{{ $risk->sourceMessage() }}@unless ($risk->isAi()) Mode aturan cenderung memberi tingkat risiko lebih tinggi daripada model AI.@endunless</p>
                <p>Prediksi model pada data contoh, bukan keputusan akademik. Diperbarui {{ $risk->predicted_at->translatedFormat('d F Y, H.i') }}.</p>
            </div>
        </div>
    @endif
</x-card>
