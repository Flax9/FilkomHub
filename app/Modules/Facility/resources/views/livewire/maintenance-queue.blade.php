@use('App\Modules\Facility\Models\DamageReport')

<div>
    <x-page-header title="Antrean perbaikan"
                   :subtitle="$activeCount ? $activeCount.' laporan aktif'.($newCount ? ', '.$newCount.' di antaranya baru' : '').'. Terurut dari laporan terbaru.' : 'Tidak ada laporan aktif.'" />

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="flex gap-1 overflow-x-auto border-b border-line px-2" role="tablist" aria-label="Laporan kerusakan">
            @foreach (['aktif' => "Aktif ({$activeCount})", 'riwayat' => 'Riwayat'] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')"
                        @class([
                            'min-h-11 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-semibold',
                            'border-brand-700 text-brand-700' => $tab === $key,
                            'border-transparent text-ink-soft hover:text-ink' => $tab !== $key,
                        ])>{{ $label }}</button>
            @endforeach
        </div>

        @if ($list->isEmpty())
            <x-empty-state icon="inbox" :title="$tab === 'aktif' ? 'Tidak ada laporan aktif' : 'Belum ada riwayat'">
                {{ $tab === 'aktif' ? 'Laporan kerusakan baru akan muncul di sini.' : 'Laporan yang sudah ditutup akan tercatat di sini.' }}
            </x-empty-state>
        @else
            <ul class="divide-y divide-line">
                @foreach ($list as $report)
                    <li class="p-4" wire:key="m-{{ $report->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                <span class="plate"><b>{{ $report->room->code }}</b><small>Lantai {{ $report->room->floor }}</small></span>
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $report->room->name }}</p>
                                    <p class="mt-1 break-words text-ink">{{ $report->description }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                                        <span>Pelapor <b class="font-medium text-ink">{{ $reporters[$report->reporter_user_id] ?? 'Tidak dikenal' }}</b></span>
                                        <span>{{ $report->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</span>
                                        <x-kode>{{ $report->code() }}</x-kode>
                                    </p>
                                    @if ($report->photo_path)
                                        <a href="{{ Storage::disk('public')->url($report->photo_path) }}" target="_blank" rel="noopener"
                                           class="mt-2 inline-flex min-h-10 items-center text-sm font-semibold text-brand-700 hover:underline">Lihat foto</a>
                                    @endif
                                </div>
                            </div>
                            <x-tag :tone="$report->statusTone()">{{ $report->status }}</x-tag>
                        </div>

                        @error("report-{$report->id}")
                            <div class="mt-2"><x-banner tone="bad" icon="circle-alert" title="Status belum bisa diubah">{{ $message }}</x-banner></div>
                        @enderror

                        @if (! $report->isClosed())
                            <div class="mt-3 flex flex-wrap gap-2">
                                @if ($report->status === DamageReport::STATUS_BARU)
                                    <x-button size="sm" wire:click="setStatus({{ $report->id }}, 'Diproses')">Proses</x-button>
                                @endif
                                @if (in_array(DamageReport::STATUS_SELESAI, DamageReport::NEXT[$report->status], true))
                                    <x-button size="sm" :variant="$report->status === DamageReport::STATUS_BARU ? 'secondary' : 'primary'"
                                              wire:click="setStatus({{ $report->id }}, 'Selesai')">Tandai selesai</x-button>
                                @endif
                                @if ($report->status === DamageReport::STATUS_SELESAI)
                                    <x-button size="sm" variant="secondary" wire:click="close({{ $report->id }})">Tutup laporan</x-button>
                                @endif
                            </div>
                        @else
                            <p class="mt-2 text-sm text-ink-soft">Ditutup {{ $report->closed_at->locale('id')->translatedFormat('j M Y, H.i') }}.</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
