@use('App\Modules\Facility\Services\UtilizationReport')
@php
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200';
    $h = fn (int $minutes) => UtilizationReport::hours($minutes);
    $p = fn (?float $value) => UtilizationReport::percent($value);
@endphp

<div>
    <x-page-header title="Laporan utilisasi ruang"
                   subtitle="Jam terpakai (kuliah dan booking disetujui) dibagi jam tersedia (jam operasional dikurangi perawatan), setiap hari termasuk akhir pekan. Hanya data agregat, tanpa identitas pemesan.">
        @if ($report)
            <x-slot:figure>
                <p><b>{{ $p($report->total['utilization']) }}</b><span>utilisasi</span></p>
                <p class="mt-2 font-sans text-sm text-white/80">{{ $report->days() }} hari, {{ count($report->rows) }} ruang</p>
            </x-slot:figure>
            <x-slot:actions>
                <x-button variant="secondary" :href="route('facility.reports.export', ['format' => 'csv'] + $downloadQuery)">Unduh CSV</x-button>
                <x-button variant="secondary" :href="route('facility.reports.export', ['format' => 'xlsx'] + $downloadQuery)">Unduh XLSX</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <form wire:submit.prevent class="mb-5 grid gap-3 rounded-card bg-white p-4 ring-1 ring-line sm:grid-cols-3" aria-label="Filter laporan">
        <div>
            <label for="r-from" class="mb-1 block text-sm font-semibold text-ink">Dari tanggal</label>
            <input id="r-from" type="date" wire:model.live="from" class="{{ $ctl }}">
        </div>
        <div>
            <label for="r-to" class="mb-1 block text-sm font-semibold text-ink">Sampai tanggal</label>
            <input id="r-to" type="date" wire:model.live="to" class="{{ $ctl }}" @if ($error) aria-invalid="true" aria-describedby="r-err" @endif>
        </div>
        <div>
            <label for="r-unit" class="mb-1 block text-sm font-semibold text-ink">Unit</label>
            @if ($isLeader)
                <select id="r-unit" wire:model.live="unit" class="{{ $ctl }}">
                    <option value="">Semua unit</option>
                    @foreach ($units as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
            @else
                <p id="r-unit" class="flex min-h-11 items-center text-ink">{{ auth()->user()->unitLabel() }}</p>
            @endif
        </div>
        @if ($error)
            <p id="r-err" class="text-sm font-medium text-bad-fg sm:col-span-3" role="alert">{{ $error }}</p>
        @endif
    </form>

    <section class="rounded-card bg-white ring-1 ring-line">
        @if (! $report || $report->rows === [])
            <x-empty-state icon="building-2" title="Belum ada data">Pilih periode yang valid. Ruang di unit yang dipilih akan tampil di sini.</x-empty-state>
        @else
            <div class="scroll-x" tabindex="0" role="region" aria-label="Tabel utilisasi ruang">
                <table class="w-full min-w-[860px] text-sm">
                    <caption class="sr-only">Utilisasi ruang {{ $report->from->toDateString() }} sampai {{ $report->to->toDateString() }}</caption>
                    <thead class="bg-ground text-left text-sm font-semibold text-ink-soft">
                        <tr>
                            <th scope="col" class="px-4 py-2">Ruang</th>
                            <th scope="col" class="px-4 py-2 text-right">Kapasitas</th>
                            <th scope="col" class="px-4 py-2 text-right">Jam tersedia</th>
                            <th scope="col" class="px-4 py-2 text-right">Jam kuliah</th>
                            <th scope="col" class="px-4 py-2 text-right">Jam booking</th>
                            <th scope="col" class="px-4 py-2 text-right">Jam terpakai</th>
                            <th scope="col" class="px-4 py-2 text-right">Jumlah booking</th>
                            <th scope="col" class="px-4 py-2 text-right">Utilisasi</th>
                        </tr>
                    </thead>
                    @foreach (collect($report->rows)->groupBy('unit') as $unitCode => $rows)
                        @php($totals = $report->unitTotals[$unitCode])
                        <tbody>
                            <tr class="border-t border-line bg-ground/60">
                                <th scope="rowgroup" colspan="8" class="px-4 py-2 text-left font-semibold text-ink">Unit {{ $totals['unit_label'] }}</th>
                            </tr>
                            @foreach ($rows as $row)
                                <tr class="border-t border-line">
                                    <th scope="row" class="px-4 py-2 text-left font-normal">
                                        <span class="inline-flex flex-wrap items-center gap-2">
                                            <x-kode>{{ $row['code'] }}</x-kode><span class="text-ink">{{ $row['name'] }}</span>
                                            @unless ($row['active'])<x-tag tone="idle">Nonaktif</x-tag>@endunless
                                        </span>
                                    </th>
                                    <td class="tabular px-4 py-2 text-right">{{ $row['capacity'] }}</td>
                                    <td class="tabular px-4 py-2 text-right">{{ $h($row['available']) }}</td>
                                    <td class="tabular px-4 py-2 text-right">{{ $h($row['class']) }}</td>
                                    <td class="tabular px-4 py-2 text-right">{{ $h($row['booking']) }}</td>
                                    <td class="tabular px-4 py-2 text-right">{{ $h($row['used']) }}</td>
                                    <td class="tabular px-4 py-2 text-right">{{ $row['bookings'] }}</td>
                                    <td class="tabular px-4 py-2 text-right font-semibold">{{ $p($row['utilization']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="border-t border-line font-semibold">
                                <th scope="row" class="px-4 py-2 text-left">Subtotal {{ $totals['unit_label'] }}</th>
                                <td></td>
                                <td class="tabular px-4 py-2 text-right">{{ $h($totals['available']) }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $h($totals['class']) }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $h($totals['booking']) }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $h($totals['used']) }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $totals['bookings'] }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $p($totals['utilization']) }}</td>
                            </tr>
                        </tbody>
                    @endforeach
                    @if (count($report->unitTotals) > 1)
                        <tfoot>
                            <tr class="border-t-2 border-line bg-ground font-bold">
                                <th scope="row" class="px-4 py-2 text-left">Total</th>
                                <td></td>
                                <td class="tabular px-4 py-2 text-right">{{ $h($report->total['available']) }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $h($report->total['class']) }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $h($report->total['booking']) }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $h($report->total['used']) }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $report->total['bookings'] }}</td>
                                <td class="tabular px-4 py-2 text-right">{{ $p($report->total['utilization']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @endif
    </section>
</div>
