{{-- Profil mahasiswa bimbingan untuk Dosen PA (ADV-AC-05.1, 05.2). --}}
<div>
    <x-page-header :title="$student->name" subtitle="Kemajuan studi dan rencana studi mahasiswa bimbingan.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('advisor.supervision')">Kembali ke daftar</x-button>
            @if ($summary)
                <x-button variant="secondary" size="sm" :href="route('advisor.summary.pdf', $student->id)">Unduh ringkasan studi (PDF)</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('advisor::partials.early-warning', ['warnings' => $warnings, 'audience' => 'dosen', 'lecturer' => null, 'nim' => $student->nim_nip])

    <div class="grid gap-4 lg:grid-cols-2">
        <x-card title="Kemajuan studi">
            @if ($summary)
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-ink-mute">NIM</dt><dd><x-kode>{{ $summary->nim }}</x-kode></dd></div>
                    <div><dt class="text-ink-mute">Semester</dt><dd class="font-semibold">{{ $summary->currentSemester }}</dd></div>
                    <div><dt class="text-ink-mute">IPK</dt><dd class="font-semibold tabular-nums">{{ number_format($summary->ipk, 2, ',', '.') }}</dd></div>
                    <div><dt class="text-ink-mute">SKS lulus</dt><dd class="tabular-nums">{{ $summary->creditsPassed }} dari {{ $summary->minCredits }}</dd></div>
                    <div><dt class="text-ink-mute">SKM terverifikasi</dt><dd class="tabular-nums">{{ $summary->skmVerified }} dari {{ $summary->minSkm }}</dd></div>
                    <div><dt class="text-ink-mute">MK wajib belum lulus</dt><dd class="tabular-nums">{{ count($summary->outstandingMandatory) }}</dd></div>
                </dl>
            @else
                <p class="text-sm text-ink-soft">Data akademik mahasiswa ini belum tersinkron.</p>
            @endif
        </x-card>

        <x-card title="Rencana studi">
            @if (! $plan)
                <p class="text-sm text-ink-soft">Mahasiswa belum menyusun rencana studi.</p>
            @else
                @php($tones = ['Draf' => 'idle', 'Diajukan' => 'info', 'Disetujui' => 'ok', 'Perlu revisi' => 'warn'])
                <x-slot:right>
                    <x-tag :tone="$tones[$plan->status] ?? 'idle'">{{ $plan->status }}</x-tag>
                </x-slot:right>

                <p class="text-sm text-ink-soft">{{ $plan->semester }} · {{ $validation?->totalCredits ?? 0 }} SKS dari batas {{ $validation?->creditLimit ?? 0 }} SKS</p>

                <ul class="mt-3 divide-y divide-line rounded-ctl ring-1 ring-line">
                    @forelse ($plan->courseCodes() as $code)
                        <li class="flex flex-wrap items-center gap-2 px-3 py-2 text-sm">
                            <x-kode>{{ $code }}</x-kode>
                            <span>{{ $catalog[$code]->name ?? $code }}</span>
                            <span class="text-ink-mute">· {{ $catalog[$code]->credits ?? '?' }} SKS</span>
                        </li>
                    @empty
                        <li class="px-3 py-2 text-sm text-ink-soft">Belum ada mata kuliah.</li>
                    @endforelse
                </ul>

                @if ($validation && ! $validation->passes())
                    <div class="mt-3 space-y-1">
                        @foreach ($validation->violations as $issue)
                            <p class="text-sm text-bad-fg">{{ $issue->message }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($plan->lecturer_note)
                    <p class="mt-3 text-sm"><span class="text-ink-mute">Catatan terakhir:</span> {{ $plan->lecturer_note }}</p>
                @endif

                @if ($plan->status === \App\Modules\Advisor\Models\StudyPlan::STATUS_DIAJUKAN)
                    <div class="mt-4 border-t border-line pt-4">
                        <label for="note" class="text-sm font-semibold text-ink">Catatan untuk mahasiswa</label>
                        <textarea id="note" wire:model="note" rows="3"
                                  class="mt-1 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/30"
                                  placeholder="Wajib diisi bila meminta revisi"></textarea>
                        @if ($errorMessage)
                            <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $errorMessage }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap gap-2">
                            <x-button wire:click="approve" wire:loading.attr="disabled">Setujui rencana</x-button>
                            <x-button variant="secondary" wire:click="requestRevision" wire:loading.attr="disabled">Minta revisi</x-button>
                        </div>
                    </div>
                @endif
            @endif
        </x-card>
    </div>

    {{-- Kasus eskalasi ke Dosen PA (ADV-AC-10.1, 10.4). --}}
    <x-card title="Eskalasi" class="mt-4" data-testid="sv-escalations">
        @if ($escalations->isEmpty())
            <p class="text-sm text-ink-soft">Belum ada kasus eskalasi dari mahasiswa ini.</p>
        @else
            <ul class="-mx-4 -my-4 divide-y divide-line text-sm" aria-label="Kasus eskalasi mahasiswa">
                @foreach ($escalations as $case)
                    <li class="px-4 py-3" wire:key="sv-esc-{{ $case->id }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="min-w-0">
                                <span class="font-semibold text-ink">{{ $case->topic }}</span>
                                <span class="block text-xs text-ink-mute tabular-nums">{{ $case->reference() }} · {{ $case->created_at->translatedFormat('d M Y, H.i') }} · disetujui mahasiswa {{ $case->consented_at->translatedFormat('d M Y, H.i') }}</span>
                            </span>
                            <x-tag :tone="$case->statusTone()">{{ $case->status }}</x-tag>
                        </div>
                        <p class="mt-2 whitespace-pre-line text-ink">{{ $case->summary }}</p>
                        @php($d = $case->data_snapshot)
                        <p class="mt-1 text-xs text-ink-soft">Data saat dikirim: semester {{ $d['semester'] ?? '–' }} · IPK {{ isset($d['ipk']) ? number_format($d['ipk'], 2, ',', '.') : '–' }} · {{ $d['sks_lulus'] ?? '–' }}/{{ $d['sks_syarat'] ?? '–' }} SKS · early warning: {{ ($d['early_warning'] ?? []) ? implode('; ', $d['early_warning']) : 'tidak ada' }}</p>
                        @if ($case->response)
                            <p class="mt-2 rounded-ctl bg-ok-bg/60 px-3 py-2 ring-1 ring-ok-line"><span class="font-semibold">Jawaban Anda:</span> {{ $case->response }}</p>
                        @else
                            <div class="mt-3">
                                <label for="answer-{{ $case->id }}" class="text-sm font-semibold text-ink">Jawaban untuk mahasiswa</label>
                                <textarea id="answer-{{ $case->id }}" wire:model="answers.{{ $case->id }}" rows="3"
                                          class="mt-1 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/30"></textarea>
                                @if ($answerErrors[$case->id] ?? null)
                                    <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $answerErrors[$case->id] }}</p>
                                @endif
                                <x-button size="sm" class="mt-2" wire:click="answer({{ $case->id }})" wire:loading.attr="disabled">Kirim jawaban</x-button>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <div class="mt-4">
        <livewire:advisor.supervision-skill-gap :student-id="$studentId" />
    </div>

    <div class="mt-4">
        @include('advisor::partials.risk-card', ['risk' => $risk, 'audience' => 'dosen', 'lecturer' => null, 'nim' => $student->nim_nip, 'hasEarlyWarning' => $warnings->isNotEmpty()])
    </div>

    <x-card title="Portofolio" class="mt-4">
        @if ($documents->isEmpty())
            <p class="text-sm text-ink-soft">Mahasiswa belum mengunggah dokumen portofolio.</p>
        @else
            <ul class="-mx-4 -my-4 divide-y divide-line text-sm" aria-label="Dokumen portofolio mahasiswa">
                @foreach ($documents as $doc)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5" wire:key="sv-doc-{{ $doc->id }}">
                        <span class="min-w-0">
                            <span class="font-semibold text-ink">{{ $doc->title }}</span>
                            <span class="block text-xs text-ink-mute tabular-nums">
                                {{ $doc->categoryLabel() }} ·
                                {{ $doc->status === \App\Modules\Advisor\Models\PortfolioDocument::STATUS_TERVERIFIKASI ? $doc->skm_points : $doc->requestedPoints() }} poin SKM
                            </span>
                        </span>
                        <span class="flex items-center gap-3">
                            <x-tag :tone="$doc->statusTone()">{{ $doc->statusLabel() }}</x-tag>
                            @if ($doc->file_path)
                                <a href="{{ route('advisor.portfolio.file', $doc) }}" target="_blank" rel="noopener"
                                   class="font-semibold text-brand-700 underline-offset-2 hover:underline">
                                    Unduh<span class="sr-only"> {{ $doc->title }}</span>
                                </a>
                            @else
                                <span class="text-xs text-ink-mute">Tanpa berkas</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>
