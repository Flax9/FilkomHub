{{--
    Dasbor kemajuan studi (SCR-19). Tata letak DEF-ADV-019: strip angka ringkas, banner early warning,
    lalu dua baris berpasangan (A: syarat kelulusan | prediksi risiko; B: IP per semester | portofolio),
    tiap baris grid sendiri dengan items-stretch. Dua kolom minmax(0,1fr) + minmax(340px,400px) mulai xl;
    di bawahnya satu kolom dengan urutan DOM. Dasbor tidak memanggil Model B (DEF-ADV-016).
--}}
@php
    $subtitle = $isStudent && $summary
        ? 'NIM '.$summary->nim.' · '.$summary->prodi.' · Sinkron terakhir '.($summary->syncedAt?->translatedFormat('d F Y, H.i') ?? 'belum pernah')
        : 'Kemajuan studi, sisa syarat kelulusan, dan riwayat IP semester.';
@endphp
<div>
    <x-page-header title="Dasbor studi" :subtitle="$subtitle">
        @if ($isStudent && $summary)
            {{-- Ringkasan studi PDF berlabel dokumen tidak resmi (ADV-F-11). --}}
            <x-slot:actions>
                <x-button variant="secondary" size="sm" :href="route('advisor.summary.pdf', auth()->id())">Unduh ringkasan studi (PDF)</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if (! $isStudent)
        <x-card>
            <x-empty-state icon="graduation-cap" title="Dasbor studi khusus mahasiswa">
                Dosen PA dapat memantau mahasiswa bimbingan melalui menu Mahasiswa bimbingan.
            </x-empty-state>
        </x-card>
    @elseif (! $summary)
        <x-card>
            <x-empty-state icon="inbox" title="Data akademik belum tersedia">
                Data Anda belum tersinkron dari sistem akademik. Coba lagi setelah sinkronisasi berikutnya.
            </x-empty-state>
        </x-card>
    @else
        {{-- Strip angka ringkas (menggantikan kartu "Ringkasan akademik"). --}}
        <dl class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan studi" data-testid="stat-strip">
            @foreach ([
                ['label' => 'IPK', 'value' => number_format($summary->ipk, 2, ',', '.'), 'of' => null],
                ['label' => 'Semester', 'value' => $summary->currentSemester, 'of' => null],
                ['label' => 'SKS lulus', 'value' => $summary->creditsPassed, 'of' => $summary->minCredits],
                ['label' => 'Poin SKM', 'value' => $summary->skmVerified, 'of' => $summary->minSkm],
            ] as $stat)
                <div class="rounded-card bg-white px-4 py-3 ring-1 ring-line">
                    <dt class="text-xs font-medium text-ink-mute">{{ $stat['label'] }}</dt>
                    <dd class="mt-0.5 font-display text-2xl font-bold tabular-nums text-ink">
                        {{ $stat['value'] }}@if ($stat['of'] !== null)<span class="text-base font-semibold text-ink-mute">/{{ $stat['of'] }}</span>@endif
                    </dd>
                </div>
            @endforeach
        </dl>

        @include('advisor::partials.early-warning', ['warnings' => $warnings, 'audience' => 'mahasiswa', 'lecturer' => $lecturer, 'nim' => $summary->nim])

        @unless ($summary->academicSystemAvailable)
            <div role="status" class="mb-4 rounded-card bg-warn-bg px-4 py-3 text-sm text-warn-fg ring-1 ring-warn-line">
                Sistem akademik sedang tidak tersedia. Menampilkan data sinkron terakhir
                @if ($summary->syncedAt)
                    pada {{ $summary->syncedAt->translatedFormat('d F Y, H.i') }} WIB.
                @endif
            </div>
        @endunless

        {{-- DEF-ADV-019: baris berpasangan, tiap baris grid sendiri (items-stretch: kartu sebaris sama tinggi,
             aksi di bawah lewat mt-auto). Dua kolom hanya bila lebar konten cukup (xl); di bawahnya satu kolom
             dengan urutan DOM: syarat -> risiko -> IP -> portofolio (tanpa order CSS). --}}
        @php($stretch = 'flex h-full flex-col [&>div:last-child]:flex [&>div:last-child]:flex-1 [&>div:last-child]:flex-col')
        <div class="grid items-stretch gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(340px,400px)]" data-testid="row-a">
            {{-- Fokus utama: sisa syarat kelulusan (ADV-US-02). Status di badan kartu agar judul tidak patah. --}}
            <x-card title="Sisa syarat kelulusan" :class="$stretch" data-card="syarat">
                <div class="mb-4">
                    @if ($summary->meetsGraduationRequirements())
                        <x-tag tone="ok">Memenuhi syarat kelulusan</x-tag>
                    @else
                        <x-tag tone="warn">Belum memenuhi</x-tag>
                    @endif
                </div>
                <div class="space-y-5">
                    <div class="grid gap-5 sm:grid-cols-2">
                        @foreach ([
                            ['label' => 'SKS lulus', 'value' => $summary->creditsPassed, 'target' => $summary->minCredits, 'percent' => $summary->creditsPercent(), 'remaining' => $summary->creditsRemaining(), 'unit' => 'SKS'],
                            ['label' => 'Poin SKM terverifikasi', 'value' => $summary->skmVerified, 'target' => $summary->minSkm, 'percent' => $summary->skmPercent(), 'remaining' => $summary->skmRemaining(), 'unit' => 'poin'],
                        ] as $item)
                            <div>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="font-semibold text-ink">{{ $item['label'] }}</span>
                                    <span class="tabular-nums text-ink-soft">{{ $item['value'] }} dari {{ $item['target'] }} {{ $item['unit'] }}</span>
                                </div>
                                <div class="mt-2 h-3 overflow-hidden rounded-full bg-idle-bg" role="progressbar"
                                     aria-label="{{ $item['label'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item['percent'] }}">
                                    <div class="h-full rounded-full {{ $item['remaining'] === 0 ? 'bg-ok-fg' : 'bg-brand-700' }}" style="width: {{ $item['percent'] }}%"></div>
                                </div>
                                <p class="mt-1 text-xs text-ink-mute">
                                    @if ($item['remaining'] === 0)
                                        Terpenuhi.
                                    @else
                                        Kurang {{ $item['remaining'] }} {{ $item['unit'] }} ({{ $item['percent'] }}%).
                                    @endif
                                </p>
                            </div>
                        @endforeach
                    </div>

                    @if ($summary->pendingDocuments > 0)
                        <p class="text-sm text-ink-soft">
                            <x-tag tone="warn">Menunggu verifikasi</x-tag>
                            {{ $summary->pendingDocuments }} dokumen portofolio belum dihitung karena belum diverifikasi Staf ULT.
                            <a href="{{ route('advisor.portfolio') }}" class="font-semibold text-brand-700 underline-offset-2 hover:underline">Lihat portofolio</a>
                        </p>
                    @endif

                    <div>
                        <h3 class="text-sm font-semibold text-ink">Mata kuliah wajib yang belum lulus</h3>
                        @if ($summary->outstandingMandatory === [])
                            <p class="mt-1 text-sm text-ink-soft">Semua mata kuliah wajib sudah lulus.</p>
                        @else
                            <ul class="mt-2 divide-y divide-line rounded-ctl ring-1 ring-line">
                                @foreach ($summary->outstandingMandatory as $course)
                                    <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm">
                                        <span class="min-w-0">
                                            <x-kode>{{ $course['code'] }}</x-kode>
                                            <span class="ml-1 text-ink">{{ $course['name'] }}</span>
                                            <span class="text-ink-mute">· {{ $course['credits'] }} SKS · anjuran semester {{ $course['semester'] }}</span>
                                        </span>
                                        @if ($course['in_progress'])
                                            <x-tag tone="info">Sedang diambil</x-tag>
                                        @else
                                            <x-tag tone="warn">Belum diambil</x-tag>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </x-card>

            <div class="min-w-0" data-card="risiko">
                @include('advisor::partials.risk-card', ['risk' => $risk, 'audience' => 'mahasiswa', 'lecturer' => $lecturer, 'nim' => $summary->nim, 'hasEarlyWarning' => $warnings->isNotEmpty(), 'stretch' => true])
            </div>
        </div>

        <div class="mt-4 grid items-stretch gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(340px,400px)]" data-testid="row-b">
            {{-- IP per semester: batang horizontal + garis ambang + teks nilai (terbaca tanpa grafik, WCAG). --}}
            <x-card title="IP per semester" :class="$stretch" data-card="ip">
            @php($thresholdPct = round($lowGpaThreshold / 4 * 100, 2))
            <p class="mb-3 flex items-center gap-2 text-xs text-ink-mute">
                <span class="inline-block h-3 w-0.5 bg-bad-fg" aria-hidden="true"></span>
                Garis merah = batas IP {{ number_format($lowGpaThreshold, 2, ',', '.') }}; batang merah di bawah batas.
            </p>
            <ol class="space-y-2" aria-label="IP per semester">
                @foreach ($summary->semesterGpa as $semester => $gpa)
                    <li class="grid grid-cols-[4.5rem_minmax(0,1fr)_2.75rem] items-center gap-2 text-sm">
                        <span class="text-ink-mute">Smt {{ $semester }}</span>
                        <span class="relative h-3 rounded-full bg-idle-bg" aria-hidden="true">
                            <span class="block h-full rounded-full {{ $gpa < $lowGpaThreshold ? 'bg-bad-fg' : 'bg-brand-700' }}" style="width: {{ round($gpa / 4 * 100) }}%"></span>
                            <span class="absolute -inset-y-1 w-0.5 bg-bad-fg" style="left: {{ $thresholdPct }}%"></span>
                        </span>
                        <span class="text-right font-semibold tabular-nums">
                            {{ number_format($gpa, 2, ',', '.') }}@if ($gpa < $lowGpaThreshold)<span class="sr-only"> (di bawah batas)</span>@endif
                        </span>
                    </li>
                @endforeach
            </ol>
            </x-card>

            {{-- Kartu Portofolio sesuai prototipe: badge status + modal unggah (ADV-F-08); unggah di bawah (mt-auto). --}}
            <x-card title="Portofolio" :class="$stretch" data-card="portofolio">
                <x-slot:right>
                    <a href="{{ route('advisor.portfolio') }}" class="text-sm font-semibold text-brand-700 underline-offset-2 hover:underline">Lihat semua</a>
                </x-slot:right>
                @if ($documents->isEmpty())
                    {{-- Keadaan kosong yang memandu (DEF-ADV-019): poin SKM hanya dari dokumen terverifikasi. --}}
                    <div class="text-sm" data-testid="portfolio-empty">
                        <p class="text-ink-soft">Belum ada dokumen portofolio.</p>
                        @if ($summary->skmRemaining() > 0)
                            <p class="mt-2 text-ink">Anda masih kurang {{ $summary->skmRemaining() }} poin SKM. Unggah bukti kegiatan agar diverifikasi Staf ULT:</p>
                            <ul class="mt-2 grid gap-1.5 text-ink-soft sm:grid-cols-2">
                                @foreach (\App\Modules\Advisor\Models\PortfolioDocument::CATEGORY_LABELS as $categoryLabel)
                                    <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 shrink-0 rounded-full bg-brand-700" aria-hidden="true"></span>{{ $categoryLabel }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @else
                    <ul class="-mx-4 -mt-4 divide-y divide-line text-sm" aria-label="Dokumen portofolio terbaru">
                        @foreach ($documents as $doc)
                            <li class="flex items-center justify-between gap-2 px-4 py-2.5" wire:key="dash-doc-{{ $doc->id }}">
                                <span class="min-w-0">
                                    {{ $doc->title }}
                                    <span class="block text-xs text-ink-mute tabular-nums">
                                        {{ $doc->status === \App\Modules\Advisor\Models\PortfolioDocument::STATUS_TERVERIFIKASI ? $doc->skm_points : $doc->requestedPoints() }} poin SKM
                                    </span>
                                </span>
                                <x-tag :tone="$doc->statusTone()">{{ $doc->statusLabel() }}</x-tag>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="mt-auto pt-4">
                    <div class="-mx-4 -mb-4 border-t border-line p-3">
                        <livewire:advisor.portfolio-upload-form />
                    </div>
                </div>
            </x-card>
        </div>

        <div class="mt-4 flex justify-end">
            <x-button variant="ghost" size="sm" :href="route('advisor.escalation')">Butuh bantuan? Eskalasi ke Dosen PA atau helpdesk</x-button>
        </div>
    @endif
</div>
