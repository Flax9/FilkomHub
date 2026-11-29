{{--
    Halaman Rekomendasi (C-3 T10, ADV-F-05; tema terang). Tiga kartu berurutan: jalur karier paling
    sesuai, skill gap terhadap jalur, mata kuliah pilihan yang disarankan. Batang selalu disertai teks
    angka (WCAG); detail teknis fallback tidak ditampilkan (hanya kalimat FallbackReason).
--}}
@php
    use App\Modules\Advisor\Services\Ai\FallbackReason;
    $num = fn (float $v) => number_format($v, 2, ',', '.');
@endphp
<div>
    <x-page-header title="Rekomendasi" subtitle="Jalur karier, skill gap, dan mata kuliah pilihan berdasarkan nilai dan portofolio Anda." />

    @if (! $rec)
        <x-card>
            <x-empty-state icon="inbox" title="Data akademik belum tersedia">
                Rekomendasi dibuat dari data akademik. Coba lagi setelah sinkronisasi berikutnya.
            </x-empty-state>
        </x-card>
    @else
        @php($career = $rec->career)

        @unless ($career->isAi())
            <div role="status" class="mb-4 rounded-card bg-warn-bg px-4 py-3 text-sm text-warn-fg ring-1 ring-warn-line" data-testid="fallback-banner">
                {{ FallbackReason::message(FallbackReason::code($career->fallbackReason), 'Rekomendasi AI') }}
            </div>
        @endunless

        <div class="space-y-4">
            {{-- a. Jalur karier paling sesuai --}}
            <x-card title="Jalur karier paling sesuai">
                <div class="grid gap-6 lg:grid-cols-2">
                    <div>
                        {{-- Lencana di badan kartu agar judul tidak patah di 360 px (DEF-ADV-019). --}}
                        <div class="mb-2">@include('advisor::partials.source-badge', ['isAi' => $career->isAi(), 'fallbackCode' => FallbackReason::code($career->fallbackReason)])</div>
                        @php($second = $rec->secondPath())
                        <p class="font-display text-3xl font-bold leading-tight text-brand-700">
                            {{ $career->label }}
                            @if ($second)
                                <span class="text-ink-mute">atau</span> {{ $second['label'] }}
                            @endif
                        </p>
                        <p class="mt-1 text-sm text-ink-soft">
                            @if ($career->isAi())
                                Keyakinan <span class="font-semibold tabular-nums">{{ number_format(($rec->confidence() ?? 0) * 100, 0) }}%</span>
                                · {{ $career->modelVersion }}
                            @else
                                Jalur dari rumpun dengan nilai tertinggi
                            @endif
                        </p>
                        @if ($second)
                            <p class="mt-2 text-sm text-ink-soft" data-testid="two-paths">
                                Dua jalur teratas ditampilkan karena peluangnya berdekatan atau keyakinan di bawah 50%:
                                {{ $rec->paths[0]['label'] }} {{ $rec->paths[0]['persen'] }}%, {{ $second['label'] }} {{ $second['persen'] }}%.
                            </p>
                        @endif

                        @if ($rec->factors !== [])
                            <h3 class="mt-4 text-xs font-semibold text-ink-mute">Faktor utama</h3>
                            <ul class="mt-1 space-y-1 text-sm text-ink">
                                @foreach ($rec->factors as $factor)
                                    <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-ink-mute" aria-hidden="true"></span><span>{{ $factor }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    @if ($rec->paths[0]['persen'] !== null)
                        <div>
                            <h3 class="text-xs font-semibold text-ink-mute">Peluang tiap jalur</h3>
                            <ul class="mt-2 space-y-2" aria-label="Peluang tiap jalur karier">
                                @foreach ($rec->paths as $i => $path)
                                    @php($top = $i === 0 || ($second && $i === 1))
                                    <li class="grid grid-cols-[minmax(6rem,10rem)_minmax(0,1fr)_2.75rem] items-center gap-2 text-sm">
                                        {{-- Label jalur boleh membungkus, tidak dipotong (DEF-ADV-018). --}}
                                        <span class="break-words {{ $top ? 'font-semibold text-ink' : 'text-ink-soft' }}">{{ $path['label'] }}</span>
                                        <span class="{{ $i === 0 ? 'h-3' : 'h-2' }} overflow-hidden rounded-full bg-idle-bg" aria-hidden="true">
                                            <span class="block h-full rounded-full {{ $top ? 'bg-brand-700' : 'bg-ink-mute/45' }}" style="width: {{ $path['persen'] }}%"></span>
                                        </span>
                                        <span class="text-right tabular-nums {{ $top ? 'font-semibold text-ink' : 'text-ink-soft' }}">{{ $path['persen'] }}%</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
                {{-- Penilaian rekomendasi (ADV-AC-03.5, DEF-ADV-024); boleh diubah. --}}
                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-3 text-sm" role="group" aria-labelledby="rec-feedback-label" data-testid="rec-feedback">
                    <span id="rec-feedback-label" class="mr-1 text-ink">Apakah rekomendasi ini membantu?</span>
                    @foreach (\App\Modules\Advisor\Models\RecommendationFeedback::VALUES as $value => $label)
                        @php($chosen = $feedback?->value === $value)
                        <x-button size="sm" :variant="$chosen ? 'primary' : 'secondary'" wire:click="rate('{{ $value }}')" wire:loading.attr="disabled"
                                  aria-pressed="{{ $chosen ? 'true' : 'false' }}">{{ $label }}</x-button>
                    @endforeach
                    @if ($feedback)
                        <span class="text-xs text-ink-mute" role="status">Penilaian Anda: {{ $feedback->label() }}. Anda dapat mengubahnya.</span>
                    @endif
                </div>
                <p class="mt-3 text-xs text-ink-mute">Hasil rekomendasi, bukan keputusan akademik. Diskusikan pilihan jalur dengan Dosen PA.</p>
            </x-card>

            {{-- b. Skill gap terhadap jalur. Mode cadangan: disembunyikan disertai pesan (SCR-21b, ADV-AC-03.4, DEF-ADV-023). --}}
            @unless ($career->isAi())
                <x-card title="Skill gap">
                    <p class="text-sm text-ink-soft" data-testid="skill-gap-hidden">Analisis skill gap tersedia saat model AI aktif. Saat ini rekomendasi dihitung dengan aturan sederhana.</p>
                </x-card>
            @else
            {{-- Judul pendek agar tidak patah di 360 px (DEF-ADV-019); nama jalur di kalimat pertama. --}}
            <x-card title="Skill gap" data-testid="skill-gap">
                <p class="mb-2 text-sm text-ink">Nilai rumpun Anda dibanding target jalur <span class="font-semibold">{{ $rec->targetLabel }}</span>.</p>
                <p class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-mute">
                    <span class="flex items-center gap-1.5"><span class="inline-block h-3 w-0.5 bg-ink" aria-hidden="true"></span>Garis = target jalur</span>
                    <span class="flex items-center gap-1.5"><span class="inline-block h-2 w-4 rounded-full bg-warn-ring" aria-hidden="true"></span>Di bawah target</span>
                    <span class="flex items-center gap-1.5"><span class="inline-block h-2 w-4 rounded-full bg-brand-700" aria-hidden="true"></span>Memenuhi target</span>
                </p>
                <ul class="space-y-3" aria-label="Nilai rumpun dibanding target jalur">
                    @foreach ($rec->gaps as $g)
                        <li class="text-sm">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                                <span class="font-semibold text-ink">{{ $g['label'] }}</span>
                                <span class="tabular-nums text-ink-soft">
                                    @if ($g['ada_nilai'])
                                        {{ $num($g['nilai']) }}
                                    @else
                                        belum ada nilai
                                    @endif
                                    / target {{ $num($g['target']) }}
                                </span>
                            </div>
                            <div class="relative mt-1.5 h-3 rounded-full bg-idle-bg" aria-hidden="true">
                                <div class="h-full rounded-full {{ $g['gap'] > 0 ? 'bg-warn-ring' : 'bg-brand-700' }}" style="width: {{ round($g['nilai'] / 4 * 100, 2) }}%"></div>
                                <div class="absolute -inset-y-1 w-0.5 bg-ink" style="left: {{ round($g['target'] / 4 * 100, 2) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 text-sm text-ink">
                    @if ($rec->largestGap)
                        Gap terbesar: <span class="font-semibold">{{ $rec->largestGap['label'] }}</span>
                        ({{ $num($rec->largestGap['nilai']) }} dari target {{ $num($rec->largestGap['target']) }}, kurang {{ $num($rec->largestGap['gap']) }}).
                    @else
                        Semua rumpun sudah memenuhi target jalur {{ $rec->targetLabel }}.
                    @endif
                </p>
                <details class="mt-3 text-sm">
                    <summary class="cursor-pointer text-xs font-semibold text-brand-700 underline-offset-2 hover:underline">Lihat tabel angka</summary>
                    <table class="mt-2 w-full text-left text-sm">
                        <caption class="sr-only">Nilai rumpun, target jalur {{ $rec->targetLabel }}, dan gap (skala 0–4)</caption>
                        <thead class="text-xs text-ink-mute">
                            <tr><th scope="col" class="py-1 pr-2 font-semibold">Rumpun</th><th scope="col" class="py-1 pr-2 text-right font-semibold">Nilai</th><th scope="col" class="py-1 pr-2 text-right font-semibold">Target</th><th scope="col" class="py-1 text-right font-semibold">Gap</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line tabular-nums">
                            @foreach ($rec->gaps as $g)
                                <tr>
                                    <th scope="row" class="py-1 pr-2 font-normal">{{ $g['label'] }}</th>
                                    <td class="py-1 pr-2 text-right">{{ $g['ada_nilai'] ? $num($g['nilai']) : '–' }}</td>
                                    <td class="py-1 pr-2 text-right">{{ $num($g['target']) }}</td>
                                    <td class="py-1 text-right">{{ $num($g['gap']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            </x-card>
            @endunless

            {{-- c. Mata kuliah pilihan yang disarankan --}}
            <x-card title="Mata kuliah pilihan yang disarankan">
                <div aria-live="polite">
                    @if ($message)
                        <p role="status" class="mb-3 rounded-ctl px-3 py-2 text-sm ring-1 {{ $messageOk ? 'bg-ok-bg text-ok-fg ring-ok-line' : 'bg-bad-bg text-bad-fg ring-bad-line' }}">{{ $message }}</p>
                    @endif
                </div>

                @unless ($rec->planEditable)
                    <p class="mb-3 text-sm text-ink-soft">Rencana studi semester berikutnya berstatus {{ $rec->planStatus }}, sehingga mata kuliah tidak dapat ditambahkan dari halaman ini.</p>
                @endunless

                @if ($rec->courses === [])
                    <p class="text-sm text-ink-soft">Belum ada mata kuliah pilihan yang dapat disarankan dan lolos validasi terhadap draf rencana studi Anda (misalnya semua sudah lulus, sedang diambil, atau batas SKS sudah penuh).</p>
                @else
                    <ul class="-mx-4 -mb-4 divide-y divide-line" aria-label="Mata kuliah pilihan yang disarankan">
                        @foreach ($rec->courses as $course)
                            <li class="flex flex-wrap items-start justify-between gap-3 px-4 py-3 text-sm" wire:key="rec-{{ $course['code'] }}">
                                {{-- Lebar minimum: di layar sempit lencana + tombol turun ke baris berikutnya (DEF-ADV-019). --}}
                                <div class="min-w-[14rem] flex-1">
                                    <p>
                                        <x-kode>{{ $course['code'] }}</x-kode>
                                        <span class="ml-1 font-semibold text-ink">{{ $course['name'] }}</span>
                                        <span class="text-ink-mute">· {{ $course['credits'] }} SKS</span>
                                    </p>
                                    <p class="mt-0.5 text-ink-soft">{{ $course['reason'] }}</p>
                                    @foreach ($course['issues'] as $issue)
                                        <p class="mt-0.5 text-bad-fg">{{ $issue }}</p>
                                    @endforeach
                                </div>
                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    @if ($course['in_plan'])
                                        <x-tag tone="info">Sudah di rencana</x-tag>
                                    @elseif ($course['valid'])
                                        <x-tag tone="ok">Lolos validasi</x-tag>
                                    @else
                                        <x-tag tone="warn">Belum lolos validasi</x-tag>
                                    @endif
                                    @unless ($course['in_plan'])
                                        <x-button size="sm" variant="secondary" wire:click="add('{{ $course['code'] }}')" wire:loading.attr="disabled"
                                                  :disabled="! $course['valid'] || ! $rec->planEditable">
                                            Tambah ke rencana<span class="sr-only"> {{ $course['name'] }}</span>
                                        </x-button>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>
    @endif
</div>
