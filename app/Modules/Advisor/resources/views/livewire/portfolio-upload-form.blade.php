{{--
    Modal "Unggah dokumen portofolio" (prototipe ADV.upload). Aksesibilitas (WCAG 2.4.3, 2.1.2):
    fokus pindah ke field pertama saat dibuka dan tertahan di modal (x-trap), Esc menutup,
    lalu fokus kembali ke tombol "Unggah dokumen". Konten lain dibuat inert selama modal terbuka.

    Overlay di-teleport ke <body> (DEF-ADV-011): di dalam layout, modal berada dalam stacking
    context `relative z-[1]` sehingga z-[70] kalah dari bottom navigation (z-40) di 360 px.
    @teleport Livewire menjaga wire:model/wire:submit dan scope Alpine (open, hide) tetap jalan.
--}}
<div x-data="{
        open: false,
        show() { this.open = true; this.$nextTick(() => document.getElementById('pf-title')?.focus()); },
        hide(cancel = true) {
            if (! this.open) return;
            this.open = false;
            if (cancel) $wire.cancel();
            this.$nextTick(() => this.$refs.trigger.focus());
        },
     }"
     x-on:keydown.escape.window="hide()"
     x-on:portfolio-uploaded.window="hide(false)">
    <x-button variant="ghost" size="sm" x-ref="trigger" x-on:click="show()" aria-haspopup="dialog">Unggah dokumen</x-button>

    @php($input = 'w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm focus:border-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-700/30')

    @teleport('body')
    <div x-show="open" x-cloak x-transition.opacity
         class="fixed inset-0 z-[70] flex items-end justify-center bg-brand-900/50 p-0 sm:items-center sm:p-4"
         x-on:click.self="hide()">
        <div role="dialog" aria-modal="true" aria-labelledby="pf-modal-title" x-trap.inert.noscroll="open"
             class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white shadow-pop sm:rounded-card">
            <form wire:submit="submit" novalidate>
                <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                    <h2 id="pf-modal-title" class="font-display text-lg font-bold">Unggah dokumen portofolio</h2>
                    <button type="button" x-on:click="hide()" class="grid h-9 w-9 place-items-center rounded-ctl text-xl leading-none text-ink-soft hover:bg-ground" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="space-y-3 px-5 py-4">
                    <div>
                        <label for="pf-title" class="text-sm font-semibold text-ink">Nama kegiatan atau sertifikat</label>
                        <input id="pf-title" type="text" wire:model="title" maxlength="200" class="{{ $input }} mt-1"
                               @error('title') aria-invalid="true" aria-describedby="pf-title-error" @enderror>
                        @error('title') <p id="pf-title-error" role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pf-category" class="text-sm font-semibold text-ink">Kategori</label>
                        <select id="pf-category" wire:model.live="category" class="{{ $input }} mt-1">
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category') <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="pf-level" class="text-sm font-semibold text-ink">
                                Tingkat @if ($category !== 'prestasi')<span class="font-normal text-ink-mute">(opsional)</span>@endif
                            </label>
                            <select id="pf-level" wire:model="level" class="{{ $input }} mt-1">
                                <option value="">Pilih</option>
                                @foreach ($levels as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('level') <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="pf-points" class="text-sm font-semibold text-ink">Usulan poin SKM</label>
                            <input id="pf-points" type="number" min="1" max="100" wire:model="points" class="{{ $input }} mt-1 tabular-nums">
                            @error('points') <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="pf-cluster" class="text-sm font-semibold text-ink">Rumpun kompetensi <span class="font-normal text-ink-mute">(opsional)</span></label>
                        <select id="pf-cluster" wire:model="cluster" class="{{ $input }} mt-1" aria-describedby="pf-cluster-help">
                            <option value="">Tidak terkait rumpun tertentu</option>
                            @foreach ($clusters as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p id="pf-cluster-help" class="mt-1 text-xs text-ink-mute">Dipakai untuk analisis jalur karier dan rekomendasi.</p>
                        @error('cluster') <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pf-file" class="text-sm font-semibold text-ink">Berkas</label>
                        <input id="pf-file" type="file" wire:model="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                               aria-describedby="pf-file-help"
                               class="mt-1 block w-full text-sm file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                        <p id="pf-file-help" class="mt-1 text-xs text-ink-mute">PDF, JPG, atau PNG, maksimal 5 MB. Diverifikasi Staf ULT sebelum dihitung.</p>
                        <p wire:loading wire:target="file" class="mt-1 text-xs text-ink-soft" role="status">Mengunggah berkas…</p>
                        @error('file') <p role="alert" class="mt-1 text-sm text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    @if ($errorMessage)
                        <p role="alert" class="rounded-ctl bg-bad-bg px-3 py-2 text-sm text-bad-fg ring-1 ring-bad-line">{{ $errorMessage }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap justify-end gap-2 border-t border-line px-5 py-3">
                    <x-button variant="secondary" x-on:click="hide()">Batal</x-button>
                    <x-button type="submit" wire:loading.attr="disabled" wire:target="file,submit">Unggah</x-button>
                </div>
            </form>
        </div>
    </div>
    @endteleport
</div>
