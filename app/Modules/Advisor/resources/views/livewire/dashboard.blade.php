{{-- Dasbor kemajuan studi (SCR-19). Fokus utama: sisa syarat kelulusan. --}}
<div>
    <x-page-header title="Dasbor studi" subtitle="Kemajuan studi, sisa syarat kelulusan, dan riwayat IP semester.">
        @if ($isStudent && $summary)
            <x-slot:figure>
                <div class="text-right text-white">
                    <div class="text-sm text-white/80">IPK</div>
                    <div class="font-display text-4xl font-bold tabular-nums">{{ number_format($summary->ipk, 2, ',', '.') }}</div>
                </div>
            </x-slot:figure>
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
        @include('advisor::partials.early-warning', ['warnings' => $warnings, 'audience' => 'mahasiswa', 'lecturer' => $lecturer, 'nim' => $summary->nim])

        @unless ($summary->academicSystemAvailable)
            <div role="status" class="mb-4 rounded-card bg-warn-bg px-4 py-3 text-sm text-warn-fg ring-1 ring-warn-line">
                Sistem akademik sedang tidak tersedia. Menampilkan data sinkron terakhir
                @if ($summary->syncedAt)
                    pada {{ $summary->syncedAt->translatedFormat('d F Y, H.i') }} WIB.
                @endif
            </div>
        @endunless

        {{-- items-start: kartu tidak meregang setinggi kolom kanan (DEF-ADV-010). --}}
        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            {{-- Fokus utama: sisa syarat kelulusan (ADV-US-02) --}}
            <x-card title="Sisa syarat kelulusan">
                <x-slot:right>
                    @if ($summary->meetsGraduationRequirements())
                        <x-tag tone="ok">Memenuhi syarat kelulusan</x-tag>
                    @else
                        <x-tag tone="warn">Belum memenuhi</x-tag>
                    @endif
                </x-slot:right>

                <div class="space-y-5">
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

            <div class="space-y-4">
                @include('advisor::partials.risk-card', ['risk' => $risk, 'audience' => 'mahasiswa', 'lecturer' => $lecturer, 'nim' => $summary->nim, 'hasEarlyWarning' => $warnings->isNotEmpty()])

                <x-card title="Ringkasan akademik">
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-ink-mute">NIM</dt><dd><x-kode>{{ $summary->nim }}</x-kode></dd></div>
                        <div><dt class="text-ink-mute">Semester</dt><dd class="font-semibold tabular-nums">{{ $summary->currentSemester }}</dd></div>
                        <div class="col-span-2"><dt class="text-ink-mute">Program studi</dt><dd class="font-semibold">{{ $summary->prodi }}</dd></div>
                        <div class="col-span-2">
                            <dt class="text-ink-mute">Sinkron terakhir</dt>
                            <dd>{{ $summary->syncedAt?->translatedFormat('d F Y, H.i') ?? 'Belum pernah' }}</dd>
                        </div>
                    </dl>
                </x-card>

                {{-- Kartu Portofolio sesuai prototipe: badge status + modal unggah (ADV-F-08). --}}
                <x-card title="Portofolio">
                    <x-slot:right>
                        <a href="{{ route('advisor.portfolio') }}" class="text-sm font-semibold text-brand-700 underline-offset-2 hover:underline">Lihat semua</a>
                    </x-slot:right>
                    @if ($documents->isEmpty())
                        <p class="text-sm text-ink-soft">Belum ada dokumen portofolio.</p>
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
                    <div class="-mx-4 -mb-4 mt-4 border-t border-line p-3">
                        <livewire:advisor.portfolio-upload-form />
                    </div>
                </x-card>

                {{-- Tren IP semester: batang CSS + angka, terbaca tanpa grafik (WCAG). --}}
                <x-card title="IP per semester">
                    <ol class="space-y-2" aria-label="IP per semester">
                        @foreach ($summary->semesterGpa as $semester => $gpa)
                            <li class="grid grid-cols-[4.5rem_minmax(0,1fr)_2.5rem] items-center gap-2 text-sm">
                                <span class="text-ink-mute">Smt {{ $semester }}</span>
                                <span class="h-2.5 overflow-hidden rounded-full bg-idle-bg" aria-hidden="true">
                                    <span class="block h-full rounded-full {{ $gpa < $lowGpaThreshold ? 'bg-bad-fg' : 'bg-brand-700' }}" style="width: {{ round($gpa / 4 * 100) }}%"></span>
                                </span>
                                <span class="text-right font-semibold tabular-nums">{{ number_format($gpa, 2, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ol>
                </x-card>
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <x-button variant="ghost" size="sm" wire:click="sendTestEscalation" wire:loading.attr="disabled">Kirim eskalasi uji</x-button>
        </div>
    @endif
</div>
