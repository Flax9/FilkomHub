{{-- Portofolio mahasiswa (ADV-F-08). Hanya dokumen Terverifikasi yang dihitung SKM. --}}
<div>
    <x-page-header title="Portofolio" subtitle="Unggah sertifikat, prestasi, dan kegiatan. Dokumen dihitung poin SKM setelah diverifikasi Staf ULT." />

    @if (! $profile)
        <x-card>
            <x-empty-state icon="inbox" title="Data akademik belum tersedia">
                Portofolio dapat diunggah setelah data Anda tersinkron dari sistem akademik.
            </x-empty-state>
        </x-card>
    @else
        <x-card title="Dokumen saya">
            <x-slot:right>
                <livewire:advisor.portfolio-upload-form />
            </x-slot:right>

            @if ($documents->isEmpty())
                <x-empty-state icon="inbox" title="Belum ada dokumen">
                    Dokumen yang Anda unggah akan tampil di sini beserta status verifikasinya.
                </x-empty-state>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($documents as $doc)
                        <li class="py-3 first:pt-0 last:pb-0" wire:key="doc-{{ $doc->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $doc->title }}</p>
                                    <p class="text-xs text-ink-mute">
                                        {{ $doc->categoryLabel() }}
                                        @if ($doc->cluster) · {{ $clusters[$doc->cluster] ?? $doc->cluster }} @endif
                                        @if ($doc->levelLabel()) · {{ $doc->levelLabel() }} @endif
                                        · diunggah {{ $doc->created_at->translatedFormat('d M Y') }}
                                    </p>
                                </div>
                                <x-tag :tone="$doc->statusTone()">{{ $doc->statusLabel() }}</x-tag>
                            </div>

                            <p class="mt-1 text-sm text-ink-soft">
                                @if ($doc->status === \App\Modules\Advisor\Models\PortfolioDocument::STATUS_TERVERIFIKASI)
                                    Dihitung <span class="font-semibold tabular-nums text-ink">{{ $doc->skm_points }}</span> poin SKM
                                    @if ($doc->skm_points !== $doc->requestedPoints())
                                        (usulan Anda {{ $doc->requestedPoints() }} poin, disesuaikan Staf ULT)
                                    @endif
                                @elseif ($doc->status === \App\Modules\Advisor\Models\PortfolioDocument::STATUS_DITOLAK)
                                    Usulan {{ $doc->requestedPoints() }} poin, tidak dihitung.
                                @else
                                    Usulan {{ $doc->requestedPoints() }} poin, belum dihitung sampai diverifikasi.
                                @endif
                            </p>

                            @if ($doc->status === \App\Modules\Advisor\Models\PortfolioDocument::STATUS_DITOLAK && $doc->rejection_reason)
                                <p class="mt-2 rounded-ctl bg-bad-bg px-3 py-2 text-sm text-bad-fg ring-1 ring-bad-line">
                                    <span class="font-semibold">Alasan penolakan:</span> {{ $doc->rejection_reason }}
                                    <span class="block text-xs">Perbaiki dokumen lalu unggah sebagai dokumen baru.</span>
                                </p>
                            @endif

                            @if ($doc->file_path)
                                <a href="{{ route('advisor.portfolio.file', $doc) }}" target="_blank" rel="noopener"
                                   class="mt-1 inline-block text-sm font-semibold text-brand-700 underline-offset-2 hover:underline">
                                    Lihat berkas<span class="sr-only"> {{ $doc->title }}</span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    @endif
</div>
