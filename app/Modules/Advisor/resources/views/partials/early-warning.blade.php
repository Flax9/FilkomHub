{{--
    Banner early warning akademik (ADV-F-12, ADV-AC-11.4): penyebab, data dasar, waktu sinkron,
    dan tautan ke Dosen PA.
    Parameter: $warnings (Collection<EarlyWarning> Aktif), $audience ('mahasiswa'|'dosen'),
    $lecturer (?User, Dosen PA), $nim (string).

    "Eskalasi ke Dosen PA" membuka formulir eskalasi dengan persetujuan eksplisit (ADV-F-07);
    "Hubungi Dosen PA" tetap tersedia sebagai kontak email langsung.
--}}
@if ($warnings->isNotEmpty())
    {{-- role="region", bukan "alert": banner tampil saat halaman dimuat, bukan pesan dinamis. --}}
    <section role="region" aria-labelledby="ew-title" class="mb-4 rounded-card bg-bad-bg px-4 py-4 text-bad-fg ring-1 ring-bad-line">
        <div class="flex items-start gap-3">
            <x-icon name="circle-alert" class="mt-0.5 h-5 w-5 shrink-0" />
            <div class="min-w-0 flex-1">
                <h2 id="ew-title" class="font-display text-base font-bold">Early warning akademik</h2>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($warnings as $warning)
                        <li wire:key="ew-{{ $warning->id }}">
                            <span class="font-semibold">{{ $warning->label() }}.</span>
                            <span class="text-ink">{{ $warning->basis() }}</span>
                        </li>
                    @endforeach
                </ul>
                @php($syncedAt = $warnings->first()->details['sinkron'] ?? null)
                <p class="mt-2 text-xs text-ink-soft">
                    Data dasar: sinkron sistem akademik
                    {{ $syncedAt ? \Illuminate\Support\Carbon::parse($syncedAt)->translatedFormat('d F Y, H.i') : '–' }}
                    · terdeteksi {{ $warnings->min('detected_at')->translatedFormat('d F Y') }}
                    · ambang menurut parameter regulasi yang berlaku.
                </p>

                @if ($audience === 'mahasiswa')
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if ($lecturer)
                            @php($subject = 'Early warning akademik - NIM '.$nim)
                            @php($body = "Yth. {$lecturer->name},\n\nSaya menerima early warning akademik:\n".$warnings->map(fn ($w) => '- '.$w->label().': '.$w->basis())->implode("\n")."\n\nMohon waktu untuk berdiskusi tentang rencana pemulihan.\n\nTerima kasih.")
                            <x-button variant="danger" size="sm" href="mailto:{{ $lecturer->email }}?subject={{ rawurlencode($subject) }}&body={{ rawurlencode($body) }}">
                                Hubungi Dosen PA ({{ $lecturer->name }})
                            </x-button>
                        @else
                            <span class="text-sm">Dosen PA belum ditetapkan, hubungi bagian akademik.</span>
                        @endif
                        @if ($lecturer)
                            <x-button variant="secondary" size="sm" :href="route('advisor.escalation', ['tujuan' => 'dosen_pa'])">Eskalasi ke Dosen PA</x-button>
                        @endif
                        <x-button variant="secondary" size="sm" :href="route('advisor.plan')">Susun rencana studi</x-button>
                    </div>
                @else
                    <p class="mt-2 text-sm text-ink">Mahasiswa dan Anda menerima notifikasi penting untuk peringatan ini.</p>
                @endif
            </div>
        </div>
    </section>
@endif
