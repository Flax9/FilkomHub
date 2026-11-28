<div>
    <div class="mb-4">
        <a href="{{ route('portal.dashboard') }}" wire:navigate class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
            &larr; Kembali ke Beranda
        </a>
    </div>

    <div class="max-w-3xl space-y-5">
        <article class="rounded-card bg-white p-5 ring-1 ring-line sm:p-7">
            <div class="flex flex-wrap items-center gap-2">
                @if ($announcement->is_mandatory)
                    <x-tag tone="warn" icon="circle-alert">Wajib dibaca</x-tag>
                @endif
                <x-tag tone="idle">{{ $announcement->category }}</x-tag>
                <x-tag tone="ok" icon="circle-check">Sudah dibaca</x-tag>
            </div>

            <h1 class="mt-3 font-display text-2xl font-bold text-ink">{{ $announcement->title }}</h1>

            <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-soft">
                <span>{{ $announcement->publisher?->displayName() ?? 'Portal FILKOM' }}</span>
                <span>{{ $announcement->published_at?->translatedFormat('l, d M Y · H.i') }} WIB</span>
                @if ($announcement->expires_at)
                    <span>Berlaku sampai {{ $announcement->expires_at->translatedFormat('d M Y') }}</span>
                @endif
            </p>

            <div class="mt-5 whitespace-pre-line text-[15px] leading-relaxed text-ink">{{ $announcement->body }}</div>

            @if ($announcement->attachment_path)
                <div class="mt-5">
                    <a href="{{ route('portal.announcements.attachment', $announcement) }}"
                       class="inline-flex min-h-11 items-center gap-3 rounded-ctl bg-ground px-4 py-2.5 text-sm font-semibold text-brand-800 ring-1 ring-line hover:bg-brand-50">
                        <x-icon name="inbox" class="h-5 w-5 text-brand-700" />
                        <span>
                            <span class="block">{{ $announcement->attachment_name }}</span>
                            @if ($announcement->attachment_size)
                                <span class="block text-xs font-normal text-ink-soft">
                                    {{ number_format(max(1, (int) round($announcement->attachment_size / 1024)), 0, ',', '.') }} KB · Unduh lampiran
                                </span>
                            @endif
                        </span>
                    </a>
                </div>
            @endif

            @php
                $aud = $announcement->audiences->first();
            @endphp
            @if ($aud)
                <p class="mt-6 border-t border-line pt-3 text-xs text-ink-mute">
                    Audiens: {{ $aud->prodi }} · angkatan {{ $aud->angkatan }} · {{ $aud->role }}
                </p>
            @endif
        </article>

        @if ($canSeeStats && $stats !== null)
            <x-card title="Statistik baca">
                <div class="grid grid-cols-3 gap-4 text-center sm:text-left">
                    <div>
                        <p class="text-xs font-medium text-ink-mute">Perkiraan penerima</p>
                        <p class="tabular mt-1 font-display text-2xl font-bold text-ink">
                            {{ number_format($stats['recipients'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-ink-mute">Sudah membaca</p>
                        <p class="tabular mt-1 font-display text-2xl font-bold text-ink">
                            {{ number_format($stats['readers'], 0, ',', '.') }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-ink-mute">Persentase</p>
                        <p class="tabular mt-1 font-display text-2xl font-bold text-brand-700">
                            {{ $stats['percentage'] }}%
                        </p>
                    </div>
                </div>
                <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-ground">
                    <div class="h-full rounded-full bg-brand-600" style="width: {{ $stats['percentage'] }}%"></div>
                </div>
            </x-card>
        @endif
    </div>
</div>
