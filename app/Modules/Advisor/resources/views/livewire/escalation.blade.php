{{-- Eskalasi kasus (ADV-F-07, ADV-UC-07): formulir dengan persetujuan eksplisit dan riwayat kasus. --}}
@php($input = 'mt-1 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/30')
<div>
    <x-page-header title="Eskalasi" subtitle="Teruskan kendala ke Dosen PA atau helpdesk, cukup sekali bercerita. Data hanya dikirim setelah Anda menyetujuinya." />

    @if ($sentMessage)
        <div role="status" class="mb-4 rounded-card bg-ok-bg px-4 py-3 text-sm text-ok-fg ring-1 ring-ok-line" data-testid="esc-sent">{{ $sentMessage }}</div>
    @endif

    @unless ($formOpen)
        <x-card title="Pilih tujuan eskalasi">
            <div class="grid gap-3 md:grid-cols-2">
                <div class="flex flex-col rounded-ctl p-4 ring-1 ring-line">
                    <p class="font-semibold text-ink">Dosen PA</p>
                    <p class="mt-1 flex-1 text-sm text-ink-soft">Isu akademik strategis: rencana studi, risiko studi, early warning, pilihan jalur.
                        @if ($lecturer) Dosen PA Anda: <span class="font-semibold text-ink">{{ $lecturer->name }}</span>. @endif
                    </p>
                    <div class="mt-3">
                        @if ($lecturer)
                            <x-button size="sm" wire:click="open('dosen_pa')">Eskalasi ke Dosen PA</x-button>
                        @else
                            <p class="text-sm text-ink-mute">Dosen PA belum ditetapkan, hubungi bagian akademik.</p>
                        @endif
                    </div>
                </div>
                <div class="flex flex-col rounded-ctl p-4 ring-1 ring-line">
                    <p class="font-semibold text-ink">Helpdesk</p>
                    <p class="mt-1 flex-1 text-sm text-ink-soft">Pengecualian administratif: KRS di luar jadwal, transkrip, SKM, keuangan. Diteruskan sebagai tiket di Portal atas nama Anda.</p>
                    <div class="mt-3">
                        <x-button size="sm" variant="secondary" wire:click="open('helpdesk')">Teruskan ke helpdesk</x-button>
                    </div>
                </div>
            </div>
        </x-card>
    @else
        <x-card title="Formulir eskalasi" data-testid="esc-form">
            <form wire:submit="submit" class="space-y-4">
                <fieldset>
                    <legend class="text-sm font-semibold text-ink">Tujuan</legend>
                    <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        @foreach (\App\Modules\Advisor\Models\Escalation::TYPES as $value => $label)
                            <label class="flex items-center gap-2">
                                <input type="radio" wire:model.live="type" value="{{ $value }}" name="esc-type" class="h-4 w-4 text-brand-700 focus:ring-brand-700/30">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                @if ($type === 'helpdesk')
                    <div>
                        <label for="esc-category" class="text-sm font-semibold text-ink">Kategori helpdesk</label>
                        <select id="esc-category" wire:model="category" class="{{ $input }}">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c }}">{{ $c }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="esc-topic" class="text-sm font-semibold text-ink">Judul kasus</label>
                    <input id="esc-topic" type="text" wire:model="topic" maxlength="120" class="{{ $input }}" placeholder="Mis. Rencana pemulihan setelah IP semester rendah">
                </div>

                <div>
                    <label for="esc-summary" class="text-sm font-semibold text-ink">Ringkasan kasus</label>
                    <textarea id="esc-summary" wire:model="summary" rows="4" maxlength="2000" class="{{ $input }}" aria-describedby="esc-summary-help"></textarea>
                    <p id="esc-summary-help" class="mt-1 text-xs text-ink-mute">Tuliskan kendala, yang sudah Anda coba, dan bantuan yang dibutuhkan (20–2000 karakter).</p>
                </div>

                @if ($data)
                    <section aria-labelledby="esc-data-title" class="rounded-ctl bg-brand-50/60 p-3 ring-1 ring-line" data-testid="esc-data">
                        <h3 id="esc-data-title" class="text-sm font-semibold text-ink">Data yang akan dikirim bersama kasus</h3>
                        <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-sm sm:grid-cols-3">
                            <div><dt class="text-xs text-ink-mute">Nama</dt><dd>{{ $data['nama'] }}</dd></div>
                            <div><dt class="text-xs text-ink-mute">NIM</dt><dd class="tabular-nums">{{ $data['nim'] }}</dd></div>
                            <div><dt class="text-xs text-ink-mute">Semester</dt><dd class="tabular-nums">{{ $data['semester'] ?? '–' }}</dd></div>
                            <div><dt class="text-xs text-ink-mute">IPK</dt><dd class="tabular-nums">{{ $data['ipk'] !== null ? number_format($data['ipk'], 2, ',', '.') : '–' }}</dd></div>
                            <div><dt class="text-xs text-ink-mute">SKS lulus</dt><dd class="tabular-nums">{{ $data['sks_lulus'] ?? '–' }}{{ $data['sks_syarat'] ? ' / '.$data['sks_syarat'] : '' }}</dd></div>
                            <div><dt class="text-xs text-ink-mute">Early warning</dt><dd>{{ $data['early_warning'] ? implode('; ', $data['early_warning']) : 'Tidak ada' }}</dd></div>
                        </dl>
                    </section>
                @endif

                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model.live="consent" class="mt-0.5 h-4 w-4 rounded text-brand-700 focus:ring-brand-700/30" data-testid="esc-consent">
                    <span>Saya menyetujui pengiriman ringkasan kasus dan data di atas ke {{ $type === 'helpdesk' ? 'helpdesk (dibuat tiket atas nama saya)' : ($type === 'dosen_pa' ? 'Dosen PA saya' : 'tujuan yang saya pilih') }}.</span>
                </label>

                @if ($errorMessage)
                    <p role="alert" class="rounded-ctl bg-bad-bg px-3 py-2 text-sm text-bad-fg ring-1 ring-bad-line">{{ $errorMessage }}</p>
                @endif

                <div class="flex flex-wrap gap-2 border-t border-line pt-4">
                    <x-button type="submit" :disabled="! $consent" wire:loading.attr="disabled">Kirim eskalasi</x-button>
                    <x-button type="button" variant="secondary" wire:click="close">Batal</x-button>
                </div>
                <p class="text-xs text-ink-mute">Bila Anda membatalkan, tidak ada data yang dikirim.</p>
            </form>
        </x-card>
    @endunless

    <x-card title="Riwayat kasus" class="mt-4">
        @if ($cases->isEmpty())
            <p class="text-sm text-ink-soft">Belum ada kasus eskalasi.</p>
        @else
            <ul class="-mx-4 -my-4 divide-y divide-line text-sm" aria-label="Riwayat kasus eskalasi" data-testid="esc-history">
                @foreach ($cases as $case)
                    <li class="px-4 py-3" wire:key="esc-{{ $case->id }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="min-w-0">
                                <span class="font-semibold text-ink">{{ $case->topic }}</span>
                                <span class="block text-xs text-ink-mute tabular-nums">
                                    {{ $case->reference() }} · {{ $case->typeLabel() }}{{ $case->category ? ' · '.$case->category : '' }} · {{ $case->created_at->translatedFormat('d M Y, H.i') }}
                                </span>
                            </span>
                            <x-tag :tone="$case->statusTone()">{{ $case->status }}</x-tag>
                        </div>
                        @if ($case->response)
                            <p class="mt-2 rounded-ctl bg-ok-bg/60 px-3 py-2 text-ink ring-1 ring-ok-line">
                                <span class="font-semibold">Jawaban Dosen PA:</span> {{ $case->response }}
                            </p>
                        @elseif ($case->type === 'helpdesk' && Route::has('portal.tickets.index'))
                            <p class="mt-1 text-xs text-ink-soft">Tiket dibuat di Portal dengan ID kasus {{ $case->reference() }}.
                                <a href="{{ route('portal.tickets.index') }}" class="font-semibold text-brand-700 underline-offset-2 hover:underline">Lihat di Tiket saya</a></p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>
