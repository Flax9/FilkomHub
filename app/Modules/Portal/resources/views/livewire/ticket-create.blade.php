<div>
    <div class="mb-4">
        <a href="{{ route('portal.help') }}" wire:navigate class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
            &larr; Kembali ke Bantuan
        </a>
    </div>

    <x-page-header title="Ajukan tiket" subtitle="Tiket otomatis diteruskan ke unit layanan sesuai kategori dan target SLA." />

    <form wire:submit.prevent="submit" class="max-w-2xl space-y-4 rounded-card bg-white p-4 ring-1 ring-line sm:p-5">
        @if ($fromChatbot)
            <div class="rounded-ctl bg-info-bg p-3 text-sm text-info-fg ring-1 ring-info-line">
                <b>Diisi dari percakapan chatbot:</b> periksa dan lengkapi detail masalah sebelum mengirim.
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="tk-cat" class="mb-1 block text-sm font-semibold text-ink">Topik Bantuan <span class="text-bad-fg">*</span></label>
                <select id="tk-cat" wire:model.live="categoryId" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                    <option value="">— Pilih Topik Bantuan —</option>
                    @foreach ($groupedCategories as $groupName => $items)
                        <optgroup label="{{ $groupName }}">
                            @foreach ($items as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('categoryId') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="tk-prodi" class="mb-1 block text-sm font-semibold text-ink">Program Studi <span class="text-bad-fg">*</span></label>
                <select id="tk-prodi" wire:model.live="requesterProdi" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                    @foreach ($prodiOptions as $prodiOpt)
                        <option value="{{ $prodiOpt }}">{{ $prodiOpt }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-ink-mute">Terdeteksi otomatis dari akun SSO; sesuaikan jika mengajukan atas prodi lain.</p>
                @error('requesterProdi') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
            </div>
        </div>

        @if ($routing !== null && $routing['redirect_url'] !== null)
            <div class="rounded-card bg-info-bg p-4 text-sm text-info-fg ring-1 ring-info-line">
                <p class="font-semibold">Layanan ini ditangani modul Facility</p>
                <p class="mt-1">
                    Anda diarahkan langsung ke formulir Facility sehingga tidak ada tiket ganda.
                </p>
                <div class="mt-3 max-w-xs">
                    <label for="tk-room" class="mb-1 block text-xs font-semibold text-info-fg">Kode ruang (opsional, mis. F2.3)</label>
                    <input id="tk-room" type="text" wire:model.live.debounce.300ms="facilityRoomCode" placeholder="Kosongkan jika belum tahu"
                           class="min-h-10 w-full rounded-ctl border border-info-line bg-white px-3 py-1.5 text-sm text-ink">
                </div>
                <div class="mt-3">
                    <x-button :href="$routing['redirect_url']" size="sm">
                        {{ $routing['redirect_label'] ?: 'Lanjut ke Facility' }}
                    </x-button>
                </div>
            </div>
        @elseif ($routing !== null)
            <p class="text-sm text-ink-soft">
                Diteruskan ke <b class="text-ink">{{ $routing['service_unit_name'] ?? 'Admin Portal (triase manual)' }}</b>
                · target selesai <b class="text-ink">{{ $routing['sla_business_days'] }} hari kerja</b>
            </p>
        @endif

        <div class="space-y-4 {{ $routing !== null && $routing['redirect_url'] !== null ? 'pointer-events-none opacity-50' : '' }}">
            <div>
                <label for="tk-service-type" class="mb-1 block text-sm font-semibold text-ink">Jenis Layanan <span class="text-bad-fg">*</span></label>
                <select id="tk-service-type" wire:model="serviceType" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                    <option value="">— Pilih jenis layanan —</option>
                    @foreach ($serviceTypes as $type)
                        <option value="{{ $type }}">{{ $type }}</option>
                    @endforeach
                </select>
                @error('serviceType') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="tk-topic" class="mb-1 block text-sm font-semibold text-ink">Judul <span class="text-bad-fg">*</span></label>
                <input id="tk-topic" type="text" wire:model="topic" placeholder="Ringkas, mis. KRS tidak bisa disimpan"
                       class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                @error('topic') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="tk-desc" class="mb-1 block text-sm font-semibold text-ink">Deskripsi <span class="text-bad-fg">*</span></label>
                <textarea id="tk-desc" rows="5" wire:model="description"
                          placeholder="Jelaskan masalah, kapan terjadi, dan apa yang sudah dicoba."
                          class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                @error('description') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="tk-files" class="mb-1 block text-sm font-semibold text-ink">
                    Lampiran <span class="font-normal text-ink-mute">(opsional)</span>
                </label>
                <input id="tk-files" type="file" multiple wire:model="attachments" accept=".pdf,.jpg,.jpeg,.png"
                       class="block w-full text-sm file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                <p class="mt-1 text-xs text-ink-mute">Maksimal 3 berkas PDF, JPG, atau PNG, masing-masing maksimal 5 MB.</p>
                @error('attachments') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                @error('attachments.*') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
            </div>

            <x-button type="submit" :disabled="$routing !== null && $routing['redirect_url'] !== null">
                Kirim tiket
            </x-button>
        </div>
    </form>

    @if ($createdTicketId !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="ticket-created-title">
            <div class="w-full max-w-md rounded-card bg-white p-6 text-center shadow-pop">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-ok-bg text-ok-fg">
                    <x-icon name="circle-check" class="h-6 w-6" />
                </div>
                <h2 id="ticket-created-title" class="mt-3 font-display text-lg font-bold text-ink">Tiket terkirim</h2>
                <p class="mt-1 text-sm text-ink-soft">Nomor tiket Anda</p>
                <p class="mt-1"><x-kode class="kode-lg">{{ $createdTicketNumber }}</x-kode></p>
                @if ($createdServiceType !== '')
                    <p class="mt-2"><x-tag tone="info">{{ $createdServiceType }}</x-tag></p>
                @endif
                <p class="mt-3 text-sm text-ink-soft">
                    Status <b class="text-ink">Diajukan</b> · ditangani <b class="text-ink">{{ $createdUnitName }}</b> · target {{ $createdSlaDays }} hari kerja.
                </p>
                <div class="mt-5 flex justify-center gap-2">
                    <x-button :href="route('portal.tickets.index')" variant="secondary" wire:navigate>Tiket saya</x-button>
                    <x-button :href="route('portal.tickets.show', $createdTicketId)" wire:navigate>Lihat tiket</x-button>
                </div>
            </div>
        </div>
    @endif
</div>
