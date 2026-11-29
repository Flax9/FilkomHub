<div>
    <x-page-header title="Laporan kinerja layanan" subtitle="Ringkasan volume tiket, waktu respon, kepatuhan SLA, dan rating kepuasan per unit layanan.">
        <x-slot:actions>
            <x-button :href="$csvUrl" variant="secondary" size="sm">
                Unduh CSV
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex items-start gap-2 rounded-ctl border border-line bg-ground px-3.5 py-2.5 text-xs text-ink-soft">
        <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-brand-700" />
        <p>
            Laporan hanya menampilkan data agregat tingkat unit layanan. Identitas pribadi pelapor tidak ditampilkan maupun disertakan dalam ekspor CSV.
        </p>
    </div>

    @if ($openTriageCount !== null)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-ctl border border-line bg-white px-4 py-3 text-sm ring-1 ring-line">
            <div class="flex items-center gap-2.5">
                <x-icon :name="$openTriageCount > 0 ? 'circle-alert' : 'circle-check'" class="h-4 w-4 shrink-0 {{ $openTriageCount > 0 ? 'text-warn-fg' : 'text-ok-fg' }}" />
                <p class="text-ink">
                    @if ($openTriageCount > 0)
                        Terdapat <span class="tabular font-bold">{{ $openTriageCount }}</span> tiket terbuka yang menunggu triase admin.
                    @else
                        Tidak ada tiket terbuka yang menunggu triase admin (<span class="tabular font-semibold">0</span>).
                    @endif
                </p>
            </div>
            <x-button :href="route('portal.manage.triage')" variant="secondary" size="sm">
                Buka triase
            </x-button>
        </div>
    @endif

    <section class="mb-6 rounded-card bg-white p-4 ring-1 ring-line">
        <div class="grid gap-3 md:grid-cols-4">
            <div>
                <label for="laporan-dari" class="mb-1 block text-xs font-medium text-ink-soft">Dari tanggal</label>
                <input
                    id="laporan-dari"
                    type="date"
                    wire:model.live="fromDate"
                    class="w-full rounded-ctl border border-line px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none"
                >
            </div>
            <div>
                <label for="laporan-sampai" class="mb-1 block text-xs font-medium text-ink-soft">Sampai tanggal</label>
                <input
                    id="laporan-sampai"
                    type="date"
                    wire:model.live="toDate"
                    class="w-full rounded-ctl border border-line px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none"
                >
            </div>
            <div class="md:col-span-2">
                <label for="laporan-unit" class="mb-1 block text-xs font-medium text-ink-soft">Unit layanan</label>
                <select
                    id="laporan-unit"
                    wire:model.live="unitId"
                    class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink focus:border-brand-700 focus:outline-none"
                >
                    @if ($units->count() > 1)
                        <option value="">Semua unit yang dapat diakses</option>
                    @endif
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="text-xs text-ink-mute">Rentang cepat:</span>
            <x-button type="button" wire:click="applyPreset('7d')" variant="secondary" size="sm">7 hari</x-button>
            <x-button type="button" wire:click="applyPreset('30d')" variant="secondary" size="sm">30 hari</x-button>
            <x-button type="button" wire:click="applyPreset('90d')" variant="secondary" size="sm">90 hari</x-button>
            <x-button type="button" wire:click="applyPreset('all')" variant="secondary" size="sm">Semua waktu</x-button>
        </div>
    </section>

    <section class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-card title="Total tiket">
            <p class="tabular text-2xl font-bold text-ink">{{ $summary['total_tickets'] }}</p>
            <p class="mt-1 text-xs text-ink-soft">
                <span class="tabular font-medium text-ink">{{ $summary['resolved_tickets'] }}</span> tiket selesai
            </p>
        </x-card>

        <x-card title="Kepatuhan SLA">
            <p class="tabular text-2xl font-bold text-ink">
                {{ $summary['sla_compliance_pct'] !== null ? number_format((float) $summary['sla_compliance_pct'], 1, ',', '.').'%' : '–' }}
            </p>
            <p class="mt-1 text-xs text-ink-soft">
                <span class="tabular font-medium text-ink">{{ $summary['sla_compliant_count'] }}</span> dari {{ $summary['total_tickets'] }} tiket patuh SLA
            </p>
        </x-card>

        <x-card title="Rata-rata respon pertama">
            <p class="tabular text-2xl font-bold text-ink">
                {{ $summary['avg_first_response_hours'] !== null ? number_format((float) $summary['avg_first_response_hours'], 2, ',', '.').' jam' : '–' }}
            </p>
            <p class="mt-1 text-xs text-ink-soft">
                Penyelesaian: <span class="tabular font-medium text-ink">{{ $summary['avg_resolution_hours'] !== null ? number_format((float) $summary['avg_resolution_hours'], 2, ',', '.').' jam' : '–' }}</span>
            </p>
        </x-card>

        <x-card title="Rata-rata kepuasan">
            <p class="tabular text-2xl font-bold text-ink">
                {{ $summary['avg_rating'] !== null ? number_format((float) $summary['avg_rating'], 2, ',', '.').' / 5' : '–' }}
            </p>
            <p class="mt-1 text-xs text-ink-soft">
                Dari <span class="tabular font-medium text-ink">{{ $summary['rating_count'] }}</span> penilaian pelapor
            </p>
        </x-card>
    </section>

    @php
        $typeCounts = $summary['service_type_counts'] ?? [];
        $totalTyped = array_sum(array_map('intval', $typeCounts));
        $serviceTypeLabels = [
            \App\Modules\Portal\Models\Ticket::SERVICE_TYPE_PERTANYAAN,
            \App\Modules\Portal\Models\Ticket::SERVICE_TYPE_BANTUAN,
            \App\Modules\Portal\Models\Ticket::SERVICE_TYPE_KELUHAN,
        ];
    @endphp

    <section class="mb-6 grid gap-5 lg:grid-cols-2">
        <x-card title="Distribusi jenis layanan">
            <ul class="space-y-3 text-sm">
                @foreach ($serviceTypeLabels as $typeLabel)
                    @php
                        $count = (int) ($typeCounts[$typeLabel] ?? 0);
                        $pct = $totalTyped > 0 ? round(($count / $totalTyped) * 100, 1) : 0.0;
                    @endphp
                    <li>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <span class="font-medium text-ink">{{ $typeLabel }}</span>
                            <span class="tabular text-xs text-ink-soft">
                                <strong class="text-ink">{{ $count }}</strong> tiket ({{ number_format($pct, 1, ',', '.') }}%)
                            </span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-ground">
                            <div class="h-full rounded-full bg-brand-700" style="width: {{ min(100, $pct) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <x-card title="Efektivitas Self-Service KB &amp; Chatbot">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-ctl bg-ground/60 p-2.5">
                    <p class="text-[11px] font-medium text-ink-soft">Total interaksi</p>
                    <p class="tabular mt-0.5 text-lg font-bold text-ink">{{ $chatbotSummary['chatbot_total'] }}</p>
                </div>
                <div class="rounded-ctl bg-ground/60 p-2.5">
                    <p class="text-[11px] font-medium text-ink-soft">Terbantu</p>
                    <p class="tabular mt-0.5 text-lg font-bold text-ink">
                        {{ $chatbotSummary['helpful_pct'] !== null ? number_format((float) $chatbotSummary['helpful_pct'], 1, ',', '.').'%' : '–' }}
                    </p>
                </div>
                <div class="rounded-ctl bg-ground/60 p-2.5">
                    <p class="text-[11px] font-medium text-ink-soft">Jadi tiket</p>
                    <p class="tabular mt-0.5 text-lg font-bold text-ink">{{ $chatbotSummary['converted_count'] }}</p>
                </div>
                <div class="rounded-ctl bg-ground/60 p-2.5">
                    <p class="text-[11px] font-medium text-ink-soft">Defleksi tiket</p>
                    <p class="tabular mt-0.5 text-lg font-bold text-ink">
                        {{ $chatbotSummary['deflection_pct'] !== null ? number_format((float) $chatbotSummary['deflection_pct'], 1, ',', '.').'%' : '–' }}
                    </p>
                </div>
            </div>

            <div class="mt-4">
                <p class="mb-2 text-xs font-semibold text-ink-soft">5 FAQ teratas unit ini</p>
                @if ($chatbotSummary['top_faqs'] !== [])
                    <ul class="divide-y divide-line text-xs">
                        @foreach ($chatbotSummary['top_faqs'] as $faq)
                            <li class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                                <span class="min-w-0 truncate font-medium text-ink">{{ $faq['question'] }}</span>
                                <span class="tabular shrink-0 text-ink-soft">
                                    {{ $faq['view_count'] }} dilihat · {{ $faq['helpful_count'] }} terbantu
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-ink-soft">Belum ada data FAQ teratas untuk lingkup unit ini.</p>
                @endif
            </div>
        </x-card>
    </section>

    <section class="rounded-card bg-white ring-1 ring-line">
        @if ($rows !== [])
            <div class="scroll-x">
                <table class="w-full min-w-[760px] text-sm">
                    <thead class="bg-ground text-left font-semibold text-ink-soft">
                        <tr>
                            <th class="px-4 py-2.5">Unit layanan</th>
                            <th class="px-4 py-2.5 text-right">Total tiket</th>
                            <th class="px-4 py-2.5 text-right">Selesai</th>
                            <th class="px-4 py-2.5 text-right">Respon pertama (jam)</th>
                            <th class="px-4 py-2.5 text-right">Penyelesaian (jam)</th>
                            <th class="px-4 py-2.5 text-right">Kepatuhan SLA</th>
                            <th class="px-4 py-2.5 text-right">Rating rata-rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $slaTone = match (true) {
                                    $row['sla_compliance_pct'] === null => 'idle',
                                    $row['sla_compliance_pct'] >= 80 => 'ok',
                                    $row['sla_compliance_pct'] >= 60 => 'warn',
                                    default => 'bad',
                                };
                            @endphp
                            <tr class="border-t border-line">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <x-kode>{{ $row['unit_code'] }}</x-kode>
                                        <span class="font-medium text-ink">{{ $row['unit_name'] }}</span>
                                    </div>
                                </td>
                                <td class="tabular px-4 py-3 text-right text-ink">{{ $row['total_tickets'] }}</td>
                                <td class="tabular px-4 py-3 text-right text-ink-soft">{{ $row['resolved_tickets'] }}</td>
                                <td class="tabular px-4 py-3 text-right text-ink-soft">
                                    {{ $row['avg_first_response_hours'] !== null ? number_format((float) $row['avg_first_response_hours'], 2, ',', '.') : '–' }}
                                </td>
                                <td class="tabular px-4 py-3 text-right text-ink-soft">
                                    {{ $row['avg_resolution_hours'] !== null ? number_format((float) $row['avg_resolution_hours'], 2, ',', '.') : '–' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <x-tag :tone="$slaTone">
                                        {{ $row['sla_compliance_pct'] !== null ? number_format((float) $row['sla_compliance_pct'], 1, ',', '.').'%' : 'Belum ada data' }}
                                    </x-tag>
                                </td>
                                <td class="tabular px-4 py-3 text-right text-ink">
                                    @if ($row['avg_rating'] !== null)
                                        {{ number_format((float) $row['avg_rating'], 2, ',', '.') }}
                                        <span class="text-xs text-ink-mute">({{ $row['rating_count'] }})</span>
                                    @else
                                        –
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-empty-state icon="inbox" title="Belum ada unit layanan">
                Tidak ada unit layanan yang dapat ditampilkan untuk filter ini.
            </x-empty-state>
        @endif
    </section>
</div>
