{{--
    Isi kartu skill gap (ADV-F-05, ADV-AC-05.1): nilai rumpun vs target jalur, batang + teks angka, gap
    terbesar, dan tabel. Dipakai halaman Rekomendasi (mahasiswa) dan detail mahasiswa bimbingan (Dosen PA,
    DEF-ADV-025). Hanya untuk mode AI (SCR-21b, DEF-ADV-023).
    Parameter: $rec (Recommendation), $subject ('Anda' | 'mahasiswa').
--}}
@php($num = fn (float $v) => number_format($v, 2, ',', '.'))
<p class="mb-2 text-sm text-ink">Nilai rumpun {{ $subject }} dibanding target jalur <span class="font-semibold">{{ $rec->targetLabel }}</span>.</p>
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
