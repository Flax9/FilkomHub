{{--
    Kartu "Prediksi risiko studi" (C-3 T8; desain ulang DEF-ADV-015, gaya halaman Rekomendasi).
    Model A = model + aturan konsistensi label. Terpisah dari banner early warning (aturan pada kondisi
    sekarang). Tidak memicu notifikasi. Dipakai di dasbor mahasiswa dan detail bimbingan Dosen PA.
    Parameter: $risk (?StudyRiskPrediction), $audience ('mahasiswa'|'dosen'), $lecturer (?User),
    $nim (string), $hasEarlyWarning (bool).
    Detail teknis fallback (fallback_detail) TIDAK ditampilkan; hanya kalimat ramah dari kode.
--}}
@php
    $spec = app(\App\Modules\Advisor\Services\Ai\FeatureSpec::class);
    $toneText = ['ok' => 'text-ok-fg', 'warn' => 'text-warn-fg', 'bad' => 'text-bad-fg'];
    $toneBar = ['ok' => 'bg-ok-fg', 'warn' => 'bg-warn-ring', 'bad' => 'bg-bad-fg'];
@endphp
<x-card title="Prediksi risiko studi">
    @if (! $risk)
        <p class="text-sm text-ink-soft">Prediksi belum tersedia. Prediksi dibuat setelah sinkron data akademik berikutnya.</p>
    @else
        <x-slot:right>
            <x-tag :tone="$risk->isAi() ? 'info' : 'idle'">{{ $risk->isAi() ? 'Sumber: AI' : 'Sumber: aturan' }}</x-tag>
        </x-slot:right>

        <div class="space-y-4 text-sm">
            <div>
                <p class="font-display text-3xl font-bold leading-tight {{ $toneText[$risk->tone()] ?? 'text-ink' }}">
                    {{ $risk->label() }}<span class="sr-only"> (tingkat risiko studi, prediksi)</span>
                </p>
                <p class="mt-0.5 text-ink-soft">
                    @if ($risk->confidence() !== null)
                        Keyakinan <span class="font-semibold tabular-nums">{{ number_format($risk->confidence() * 100, 0) }}%</span> · prediksi model pada data contoh
                    @else
                        Berbasis aturan · prediksi pada data contoh
                    @endif
                </p>
            </div>

            @if ($risk->levelBars() !== [])
                <ul class="space-y-1.5" aria-label="Peluang tiap tingkat risiko">
                    @foreach ($risk->levelBars() as $bar)
                        <li class="grid grid-cols-[4rem_minmax(0,1fr)_2.75rem] items-center gap-2">
                            <span class="{{ $bar['terpilih'] ? 'font-semibold text-ink' : 'text-ink-soft' }}">
                                {{ $bar['label'] }}@if ($bar['terpilih'])<span class="sr-only"> (tingkat terprediksi)</span>@endif
                            </span>
                            <span class="{{ $bar['terpilih'] ? 'h-3' : 'h-2' }} overflow-hidden rounded-full bg-idle-bg" aria-hidden="true">
                                <span class="block h-full rounded-full {{ $bar['terpilih'] ? ($toneBar[$bar['tone']] ?? 'bg-brand-700') : 'bg-ink-mute/45' }}" style="width: {{ $bar['persen'] }}%"></span>
                            </span>
                            <span class="text-right tabular-nums {{ $bar['terpilih'] ? 'font-semibold text-ink' : 'text-ink-soft' }}">{{ $bar['persen'] }}%</span>
                        </li>
                    @endforeach
                </ul>
            @endif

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
                    <h3 class="text-xs font-semibold text-ink-mute">{{ $risk->isAi() ? 'Faktor utama (jalur keputusan model)' : 'Aturan yang terpenuhi' }}</h3>
                    <ul class="mt-1 space-y-1 text-ink">
                        @foreach ($factors as $factor)
                            <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-ink-mute" aria-hidden="true"></span><span>{{ $factor }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($risk->adjustment)
                @php($limit = app(\App\Modules\Advisor\Services\Ai\LabelConsistency::class)->rule()['semester_rendah_maks'])
                @php($before = $risk->adjustment['tingkat_sebelum'] ?? null)
                <div class="rounded-ctl bg-info-bg px-3 py-2 text-info-fg ring-1 ring-info-line">
                    @php($beforeLabel = \App\Modules\Advisor\Models\StudyRiskPrediction::LEVELS[$before] ?? $before)
                    <p>Disesuaikan dengan aturan konsistensi{{ $before && $before !== $risk->level ? ' (sebelumnya '.$beforeLabel.')' : '' }}.</p>
                    <details class="mt-1">
                        <summary class="cursor-pointer text-xs font-semibold underline-offset-2 hover:underline">Lihat penjelasan<span class="sr-only"> penyesuaian</span></summary>
                        <p class="mt-1 text-xs">Lulus &le; semester {{ $limit }} tidak lagi mungkin, sehingga tingkat Rendah tidak dipakai. Perkiraan sebelum penyesuaian: {{ $beforeLabel }}.</p>
                        <p class="mt-1 text-xs">{{ $risk->adjustmentReason() }}</p>
                    </details>
                </div>
            @endif

            @if ($risk->warningLabels() !== [])
                @php($subjectText = $audience === 'mahasiswa' ? 'sebagian data Anda' : 'sebagian data mahasiswa ini')
                <div class="text-warn-fg">
                    <p>Keyakinan rendah: {{ $subjectText }} berbeda dari data contoh model.</p>
                    <details class="mt-1">
                        <summary class="cursor-pointer text-xs font-semibold underline-offset-2 hover:underline">Lihat penjelasan<span class="sr-only"> keyakinan rendah</span></summary>
                        <p class="mt-1 text-xs">Data yang berada di luar rentang data contoh model: {{ implode(', ', $risk->warningLabels()) }}. Model belum pernah melihat nilai seperti ini, jadi perlakukan prediksi sebagai perkiraan kasar.</p>
                    </details>
                </div>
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
