{{-- Parameter regulasi (SCR-24). Perubahan disimpan sebagai versi bertanggal, tanpa deploy ulang. --}}
<div>
    <x-page-header title="Parameter regulasi" subtitle="Batas SKS, target studi, dan ambang early warning. Aturan baru berlaku mulai tanggal yang Anda tetapkan." />

    @php($input = 'w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm tabular-nums focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/30')

    <x-card class="mb-4">
        <label for="effective-from" class="text-sm font-semibold text-ink">Berlaku mulai</label>
        <div class="mt-1 max-w-xs">
            <input id="effective-from" type="date" wire:model="effectiveFrom" class="{{ $input }}" aria-describedby="effective-help">
        </div>
        <p id="effective-help" class="mt-1 text-xs text-ink-mute">Dipakai untuk setiap penyimpanan di bawah. Tanggal mendatang disimpan sebagai Terjadwal; aturan lama tetap berlaku sampai tanggal itu.</p>
        @error('effectiveFrom') <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
    </x-card>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-card title="Batas SKS per IP semester sebelumnya">
            <form wire:submit="saveCreditLimits" class="space-y-2">
                <div class="grid grid-cols-[1fr_1fr_auto] gap-2 text-xs font-medium text-ink-mute">
                    <span>IP minimal</span><span>Batas SKS</span><span class="sr-only">Aksi</span>
                </div>
                @foreach ($creditLimits as $i => $row)
                    <div class="grid grid-cols-[1fr_1fr_auto] items-start gap-2" wire:key="limit-{{ $i }}">
                        <div>
                            <input type="number" step="0.01" min="0" max="4" aria-label="IP minimal baris {{ $i + 1 }}" wire:model="creditLimits.{{ $i }}.min_ip" class="{{ $input }}">
                            @error("creditLimits.$i.min_ip") <p role="alert" class="mt-1 text-xs text-bad-fg">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <input type="number" min="1" max="30" aria-label="Batas SKS baris {{ $i + 1 }}" wire:model="creditLimits.{{ $i }}.max_credits" class="{{ $input }}">
                            @error("creditLimits.$i.max_credits") <p role="alert" class="mt-1 text-xs text-bad-fg">{{ $message }}</p> @enderror
                        </div>
                        <x-button variant="ghost" size="sm" wire:click="removeLimitRow({{ $i }})">Hapus</x-button>
                    </div>
                @endforeach
                <div class="flex flex-wrap gap-2 pt-2">
                    <x-button variant="secondary" size="sm" wire:click="addLimitRow">Tambah baris</x-button>
                    <x-button type="submit" size="sm">Simpan versi baru</x-button>
                </div>
            </form>
        </x-card>

        <div class="space-y-4">
            <x-card title="Target SKS lulus per semester">
                <form wire:submit="saveCreditsPerSemester" class="flex flex-wrap items-end gap-2">
                    <div class="w-32">
                        <label for="cps" class="text-xs font-medium text-ink-mute">SKS per semester</label>
                        <input id="cps" type="number" min="1" max="30" wire:model="creditsPerSemester" class="{{ $input }}">
                    </div>
                    <x-button type="submit" size="sm">Simpan versi baru</x-button>
                </form>
                @error('creditsPerSemester') <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
            </x-card>

            <x-card title="Ambang early warning">
                <form wire:submit="saveEarlyWarning" class="space-y-2">
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="ew-ip" class="text-xs font-medium text-ink-mute">IP semester &lt;</label>
                            <input id="ew-ip" type="number" step="0.01" min="0" max="4" wire:model="ewMinIp" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="ew-sks" class="text-xs font-medium text-ink-mute">SKS tertinggal ≥</label>
                            <input id="ew-sks" type="number" min="1" wire:model="ewCreditsBehind" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="ew-sem" class="text-xs font-medium text-ink-mute">Sisa semester ≤</label>
                            <input id="ew-sem" type="number" min="1" wire:model="ewSemestersLeft" class="{{ $input }}">
                        </div>
                    </div>
                    @foreach (['ewMinIp', 'ewCreditsBehind', 'ewSemestersLeft'] as $field)
                        @error($field) <p role="alert" class="text-sm text-bad-fg">{{ $message }}</p> @enderror
                    @endforeach
                    <x-button type="submit" size="sm">Simpan versi baru</x-button>
                </form>
            </x-card>
        </div>
    </div>

    <x-card title="Riwayat versi" class="mt-4">
        <div class="space-y-5">
            @php($tones = ['Berlaku' => 'ok', 'Terjadwal' => 'info', 'Lampau' => 'idle'])
            @foreach ($histories as $key => $history)
                <section>
                    <h3 class="text-sm font-semibold text-ink">{{ $history['label'] }}</h3>
                    <ul class="mt-2 divide-y divide-line rounded-ctl ring-1 ring-line">
                        @forelse ($history['versions'] as $version)
                            <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm">
                                <span class="min-w-0 text-ink">{{ \App\Modules\Advisor\Services\RegulationAdminService::describe($key, $version['param']->value) }}</span>
                                <span class="flex items-center gap-2">
                                    <span class="text-ink-mute">mulai {{ $version['param']->effective_from->translatedFormat('d M Y') }}</span>
                                    <x-tag :tone="$tones[$version['status']]">{{ $version['status'] }}</x-tag>
                                </span>
                            </li>
                        @empty
                            <li class="px-3 py-2 text-sm text-ink-soft">Belum ada versi.</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>
    </x-card>
</div>
