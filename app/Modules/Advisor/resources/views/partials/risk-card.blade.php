{{--
    Kartu "Prediksi risiko studi" (C-3 T8; ringkas DEF-ADV-019). Model A = model + aturan konsistensi label.
    Terpisah dari banner early warning; tidak memicu notifikasi. Dipakai di dasbor mahasiswa dan detail
    bimbingan Dosen PA.
    Tampil langsung: lencana sumber, tingkat, keyakinan, batang peluang 3 tingkat, 1 faktor teratas,
    kotak Tinggi (+ kontak Dosen PA). Dalam satu <details> "Lihat faktor dan penjelasan": faktor lain,
    penyesuaian, keyakinan rendah, beda dengan early warning, sumber model, waktu pembaruan
    (rasionalisasi ADV-AC-03.2). Detail teknis fallback (fallback_detail) TIDAK ditampilkan.
    Parameter: $risk (?StudyRiskPrediction), $audience ('mahasiswa'|'dosen'), $lecturer (?User),
    $nim (string), $hasEarlyWarning (bool), $stretch (bool, opsional: kartu setinggi baris, aksi di bawah).
--}}
@php
    $spec = app(\App\Modules\Advisor\Services\Ai\FeatureSpec::class);
    $toneText = ['ok' => 'text-ok-fg', 'warn' => 'text-warn-fg', 'bad' => 'text-bad-fg'];
    $toneBar = ['ok' => 'bg-ok-fg', 'warn' => 'bg-warn-ring', 'bad' => 'bg-bad-fg'];
    $cardClass = ($stretch ?? false) ? 'flex h-full flex-col [&>div:last-child]:flex [&>div:last-child]:flex-1 [&>div:last-child]:flex-col' : '';
@endphp
<x-card title="Prediksi risiko studi" :class="$cardClass">
    @if (! $risk)
        <p class="text-sm text-ink-soft">Prediksi belum tersedia. Prediksi dibuat setelah sinkron data akademik berikutnya.</p>
    @else
        @php($factors = $risk->factorSentences($spec))
        <div class="flex flex-1 flex-col gap-3 text-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-display text-3xl font-bold leading-tight {{ $toneText[$risk->tone()] ?? 'text-ink' }}">
                        {{ $risk->label() }}<span class="sr-only"> (tingkat risiko studi, prediksi)</span>
                    </p>
                    @if ($risk->confidence() !== null)
                        <p class="mt-0.5 text-ink-soft">Keyakinan <span class="font-semibold tabular-nums">{{ number_format($risk->confidence() * 100, 0) }}%</span></p>
                    @endif
                </div>
                @include('advisor::partials.source-badge', ['isAi' => $risk->isAi(), 'fallbackCode' => $risk->fallback_code])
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

            @if ($factors !== [])
                <div>
                    <h3 class="text-xs font-semibold text-ink-mute">{{ $risk->isAi() ? 'Faktor utama' : 'Aturan yang terpenuhi' }}</h3>
                    <p class="mt-0.5 text-ink">{{ $factors[0] }}</p>
                </div>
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

            <div class="mt-auto space-y-2 border-t border-line pt-2">
                <details class="text-xs text-ink-soft">
                    <summary class="cursor-pointer font-semibold text-brand-700 underline-offset-2 hover:underline">Lihat faktor dan penjelasan</summary>
                    <div class="mt-2 space-y-2">
                        @if (count($factors) > 1)
                            <div>
                                <p class="font-semibold text-ink-mute">{{ $risk->isAi() ? 'Faktor lain (jalur keputusan model)' : 'Aturan lain yang terpenuhi' }}</p>
                                <ul class="mt-0.5 list-disc space-y-0.5 pl-4">
                                    @foreach (array_slice($factors, 1) as $factor)
                                        <li>{{ $factor }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($risk->adjustment)
                            @php($limit = app(\App\Modules\Advisor\Services\Ai\LabelConsistency::class)->rule()['semester_rendah_maks'])
                            @php($before = $risk->adjustment['tingkat_sebelum'] ?? null)
                            @php($beforeLabel = \App\Modules\Advisor\Models\StudyRiskPrediction::LEVELS[$before] ?? $before)
                            <p class="text-info-fg">
                                Disesuaikan dengan aturan konsistensi{{ $before && $before !== $risk->level ? ' (sebelumnya '.$beforeLabel.')' : '' }}.
                                Lulus &le; semester {{ $limit }} tidak lagi mungkin, sehingga tingkat Rendah tidak dipakai. Perkiraan sebelum penyesuaian: {{ $beforeLabel }}.
                                <span class="block">{{ $risk->adjustmentReason() }}</span>
                            </p>
                        @endif

                        @if ($risk->warningLabels() !== [])
                            @php($subjectText = $audience === 'mahasiswa' ? 'sebagian data Anda' : 'sebagian data mahasiswa ini')
                            <p class="text-warn-fg">Keyakinan rendah: {{ $subjectText }} berbeda dari data latih model ({{ implode(', ', $risk->warningLabels()) }}).</p>
                        @endif

                        @if (($hasEarlyWarning && $risk->level === 'rendah') || (! $hasEarlyWarning && $risk->level === 'tinggi'))
                            <p>Prediksi ini berbeda dengan status early warning: early warning memeriksa ambang pada kondisi sekarang, sedangkan prediksi memperkirakan pola sampai lulus.</p>
                        @endif

                        <p>{{ $risk->sourceMessage() }}@unless ($risk->isAi()) Mode aturan cenderung memberi tingkat risiko lebih tinggi daripada model AI.@endunless</p>
                        <p>Diperbarui {{ $risk->predicted_at->translatedFormat('d F Y, H.i') }}.</p>
                    </div>
                </details>
                <p class="text-xs text-ink-mute">Hasil prediksi, bukan keputusan akademik.</p>
            </div>
        </div>
    @endif
</x-card>
