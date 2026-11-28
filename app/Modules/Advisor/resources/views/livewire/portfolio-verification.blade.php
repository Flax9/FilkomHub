{{-- Antrean verifikasi portofolio Staf ULT (ADV-F-08). Tertua lebih dulu. --}}
<div>
    <x-page-header title="Verifikasi portofolio" subtitle="Periksa dokumen mahasiswa. Hanya dokumen terverifikasi yang dihitung sebagai poin SKM.">
        <x-slot:figure>
            <div class="text-right text-white">
                <div class="text-sm text-white/80">Menunggu</div>
                <div class="font-display text-4xl font-bold tabular-nums">{{ $counts[\App\Modules\Advisor\Models\PortfolioDocument::STATUS_MENUNGGU] ?? 0 }}</div>
            </div>
        </x-slot:figure>
    </x-page-header>

    @php($input = 'w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/30')

    <div class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Saring status">
        @foreach (\App\Modules\Advisor\Models\PortfolioDocument::STATUSES as $option)
            <button type="button" wire:click="$set('status', '{{ $option }}')" aria-pressed="{{ $status === $option ? 'true' : 'false' }}"
                    class="inline-flex min-h-9 items-center gap-2 rounded-ctl px-3 py-2 text-sm font-semibold {{ $status === $option ? 'bg-brand-700 text-white' : 'bg-white text-brand-700 ring-1 ring-inset ring-brand-200 hover:bg-brand-50' }}">
                {{ $option }}
                <span class="tabular-nums {{ $status === $option ? 'text-white/80' : 'text-ink-mute' }}">{{ $counts[$option] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <x-card>
        @if ($documents->isEmpty())
            <x-empty-state icon="circle-check" title="Tidak ada dokumen {{ strtolower($status) }}">
                @if ($status === \App\Modules\Advisor\Models\PortfolioDocument::STATUS_MENUNGGU)
                    Semua dokumen sudah diperiksa.
                @endif
            </x-empty-state>
        @else
            <ul class="divide-y divide-line">
                @foreach ($documents as $doc)
                    @php($student = $students->get($doc->profile?->student_id))
                    <li class="py-3 first:pt-0 last:pb-0" wire:key="q-{{ $doc->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">{{ $doc->title }}</p>
                                <p class="text-sm text-ink-soft">
                                    {{ $student?->name ?? 'Mahasiswa' }}
                                    <span class="tabular-nums text-ink-mute">· {{ $doc->profile?->nim }}</span>
                                </p>
                                <p class="text-xs text-ink-mute">
                                    {{ $doc->categoryLabel() }}
                                    @if ($doc->cluster) · {{ $clusters[$doc->cluster] ?? $doc->cluster }} @endif
                                    @if ($doc->levelLabel()) · {{ $doc->levelLabel() }} @endif
                                    · usulan {{ $doc->requestedPoints() }} poin
                                    · diunggah {{ $doc->created_at->translatedFormat('d M Y, H.i') }}
                                </p>
                                @if (! $doc->isPending())
                                    <p class="mt-1 text-sm text-ink-soft">
                                        <x-tag :tone="$doc->statusTone()">{{ $doc->status }}</x-tag>
                                        @if ($doc->status === \App\Modules\Advisor\Models\PortfolioDocument::STATUS_TERVERIFIKASI)
                                            {{ $doc->skm_points }} poin
                                        @else
                                            {{ $doc->rejection_reason }}
                                        @endif
                                        @if ($doc->verified_at)
                                            <span class="text-xs text-ink-mute">· {{ $doc->verified_at->translatedFormat('d M Y') }}</span>
                                        @endif
                                    </p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($doc->file_path)
                                    <x-button variant="ghost" size="sm" :href="route('advisor.portfolio.file', $doc)" target="_blank" rel="noopener">
                                        Buka berkas<span class="sr-only"> {{ $doc->title }}</span>
                                    </x-button>
                                @else
                                    <span class="text-xs text-ink-mute">Tanpa berkas</span>
                                @endif
                                @if ($doc->isPending() && $reviewingId !== $doc->id)
                                    <x-button variant="secondary" size="sm" wire:click="review({{ $doc->id }})">
                                        Tinjau<span class="sr-only"> {{ $doc->title }}</span>
                                    </x-button>
                                @endif
                            </div>
                        </div>

                        @if ($reviewing && $reviewing->id === $doc->id)
                            <div class="mt-3 rounded-ctl bg-brand-50/60 p-3 ring-1 ring-line" role="region" aria-label="Tinjau {{ $doc->title }}">
                                <div class="grid gap-3 sm:grid-cols-[140px_minmax(0,1fr)]">
                                    <div>
                                        <label for="v-points" class="text-sm font-semibold text-ink">Poin SKM</label>
                                        <input id="v-points" type="number" min="0" max="100" wire:model="points" class="{{ $input }} mt-1 tabular-nums" aria-describedby="v-points-help">
                                        <p id="v-points-help" class="mt-1 text-xs text-ink-mute">Ubah bila tidak sesuai pedoman SKM.</p>
                                        @error('points') <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="v-reason" class="text-sm font-semibold text-ink">Alasan penolakan <span class="font-normal text-ink-mute">(wajib bila menolak)</span></label>
                                        <textarea id="v-reason" rows="2" wire:model="reason" maxlength="1000" class="{{ $input }} mt-1"></textarea>
                                    </div>
                                </div>

                                @if ($errorMessage)
                                    <p role="alert" class="mt-2 text-sm text-bad-fg">{{ $errorMessage }}</p>
                                @endif

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <x-button size="sm" wire:click="approve" wire:loading.attr="disabled">Setujui</x-button>
                                    <x-button variant="danger" size="sm" wire:click="reject" wire:loading.attr="disabled">Tolak</x-button>
                                    <x-button variant="ghost" size="sm" wire:click="closeReview">Batal</x-button>
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>
