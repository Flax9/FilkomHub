{{-- Rencana studi (SCR-20): validasi regulasi langsung + autosave + pemulihan draf. --}}
<div>
    <x-page-header title="Rencana studi" subtitle="Susun mata kuliah semester depan. Sistem memeriksa batas SKS dan prasyarat setiap kali Anda memilih." />

    @if (! $profile)
        <x-card>
            <x-empty-state icon="inbox" title="Data akademik belum tersedia">
                Rencana studi dapat disusun setelah data Anda tersinkron dari sistem akademik.
            </x-empty-state>
        </x-card>
    @else
        @php($editable = $plan->isEditable())

        {{-- Cadangan draf lokal saat koneksi terputus (ADV-NF-04, ADV-AC-08.2). --}}
        <div
            x-data="{
                key: 'filkomhub.adv.plan.' + @js($plan->id),
                read() { try { return JSON.parse(localStorage.getItem(this.key)) } catch (e) { return null } },
                write(value) { try { localStorage.setItem(this.key, JSON.stringify(value)) } catch (e) {} },
                rememberLocal() {
                    const codes = [...$root.querySelectorAll('input[type=checkbox]:checked')].map(el => el.value);
                    this.write({ codes, synced: false });
                },
                markSynced() { const local = this.read(); if (local) this.write({ ...local, synced: true }) },
                restorePending() { const p = this.read(); if (p && !p.synced) $wire.restoreDraft(p.codes) },
                init() {
                    const server = @js($plan->courseCodes()).sort().join(',');
                    const local = this.read();
                    if (@js($editable) && local && !local.synced && [...local.codes].sort().join(',') !== server) $wire.restoreDraft(local.codes);
                    window.addEventListener('online', () => this.restorePending());
                },
            }"
            x-on:draft-saved.window="markSynced()"
            x-on:change="rememberLocal()"
        >
            <div wire:offline role="status" class="mb-4 rounded-card bg-warn-bg px-4 py-3 text-sm text-warn-fg ring-1 ring-warn-line">
                Koneksi terputus. Pilihan Anda disimpan sementara di perangkat ini dan akan dipulihkan saat koneksi kembali.
            </div>

            @if ($recoveryMessage)
                <div role="status" class="mb-4 rounded-card bg-ok-bg px-4 py-3 text-sm text-ok-fg ring-1 ring-ok-line">{{ $recoveryMessage }}</div>
            @endif

            @if ($plan->status === \App\Modules\Advisor\Models\StudyPlan::STATUS_PERLU_REVISI && $plan->lecturer_note)
                <div role="status" class="mb-4 rounded-card bg-warn-bg px-4 py-3 text-sm text-warn-fg ring-1 ring-warn-line">
                    <strong>Catatan Dosen PA:</strong> {{ $plan->lecturer_note }}
                </div>
            @endif

            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div class="space-y-4">
                    @foreach (['wajib' => 'Mata kuliah wajib', 'pilihan' => 'Mata kuliah pilihan'] as $type => $heading)
                        <x-card :title="$heading">
                            @if (($options[$type] ?? collect())->isEmpty())
                                <p class="text-sm text-ink-soft">Tidak ada mata kuliah {{ $type }} yang perlu diambil.</p>
                            @else
                                <ul class="divide-y divide-line">
                                    @foreach ($options[$type] as $course)
                                        @php($issues = $validation->forCourse($course['code']))
                                        <li class="py-2.5">
                                            <label class="flex cursor-pointer items-start gap-3 {{ $editable ? '' : 'cursor-not-allowed opacity-80' }}">
                                                <input type="checkbox" value="{{ $course['code'] }}" wire:model.live="selected"
                                                       @disabled(! $editable)
                                                       aria-invalid="{{ $issues ? 'true' : 'false' }}"
                                                       class="mt-1 h-4 w-4 rounded border-line text-brand-700 focus:ring-brand-700">
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                                        <x-kode>{{ $course['code'] }}</x-kode>
                                                        <span class="font-medium text-ink">{{ $course['name'] }}</span>
                                                    </span>
                                                    <span class="mt-0.5 block text-xs text-ink-mute">
                                                        {{ $course['credits'] }} SKS · anjuran semester {{ $course['semester'] }}
                                                        @unless ($course['prerequisites_met'])
                                                            · <span class="text-warn-fg">prasyarat belum lulus</span>
                                                        @endunless
                                                    </span>
                                                    @foreach ($issues as $issue)
                                                        <span role="alert" class="mt-1 block text-sm text-bad-fg">{{ $issue->message }}</span>
                                                    @endforeach
                                                </span>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </x-card>
                    @endforeach
                </div>

                <div class="space-y-4 lg:sticky lg:top-4 lg:self-start">
                    <x-card title="Ringkasan rencana">
                        <x-slot:right>
                            @php($tones = ['Draf' => 'idle', 'Diajukan' => 'info', 'Disetujui' => 'ok', 'Perlu revisi' => 'warn'])
                            <x-tag :tone="$tones[$plan->status] ?? 'idle'">{{ $plan->status }}</x-tag>
                        </x-slot:right>

                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between"><dt class="text-ink-mute">Semester</dt><dd class="font-semibold">{{ $plan->semester }}</dd></div>
                            <div class="flex justify-between">
                                <dt class="text-ink-mute">Total SKS</dt>
                                <dd class="font-semibold tabular-nums {{ $validation->totalCredits > $validation->creditLimit ? 'text-bad-fg' : '' }}">
                                    {{ $validation->totalCredits }} / {{ $validation->creditLimit }}
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-ink-mute">IP semester sebelumnya</dt>
                                <dd class="tabular-nums">{{ number_format($previousIp, 2, ',', '.') }}</dd>
                            </div>
                        </dl>

                        <div class="mt-4" aria-live="polite">
                            @if ($validation->passes())
                                <x-tag tone="ok">Lolos validasi</x-tag>
                            @else
                                <x-tag tone="bad">{{ count($validation->violations) }} pelanggaran aturan</x-tag>
                                @foreach ($validation->planLevel() as $issue)
                                    <p role="alert" class="mt-2 text-sm text-bad-fg">{{ $issue->message }}</p>
                                @endforeach
                            @endif
                        </div>

                        <p class="mt-3 text-xs text-ink-mute" aria-live="polite">
                            <span wire:loading.remove wire:target="selected">
                                @if ($plan->draft_saved_at)
                                    Draf tersimpan otomatis pukul {{ $plan->draft_saved_at->format('H.i.s') }}.
                                @else
                                    Perubahan disimpan otomatis.
                                @endif
                            </span>
                            <span wire:loading wire:target="selected">Menyimpan draf…</span>
                        </p>

                        @if ($errorMessage)
                            <p role="alert" class="mt-3 text-sm text-bad-fg">{{ $errorMessage }}</p>
                        @endif

                        @if ($editable)
                            <x-button class="mt-4 w-full" wire:click="submit" wire:loading.attr="disabled"
                                      :disabled="! $validation->passes() || $validation->totalCredits === 0">
                                Ajukan ke Dosen PA
                            </x-button>
                        @elseif ($plan->status === \App\Modules\Advisor\Models\StudyPlan::STATUS_DIAJUKAN)
                            <p class="mt-4 text-sm text-ink-soft">Menunggu tinjauan Dosen PA.</p>
                        @endif
                    </x-card>
                </div>
            </div>
        </div>

    @endif
</div>
