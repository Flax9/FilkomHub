<div>
    <x-page-header title="Pengumuman" subtitle="Terbitkan pengumuman tertarget, jadwalkan waktu terbit, dan pantau jumlah pembaca.">
        <x-slot:figure>
            <p><b>{{ $statsAnnouncements->count() }}</b><span>pengumuman tercatat</span></p>
        </x-slot:figure>
    </x-page-header>

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="flex flex-wrap border-b border-line px-3" role="tablist" aria-label="Menu pengelolaan pengumuman">
            @php
                $tabs = [
                    'buat' => 'Buat pengumuman',
                    'statistik' => 'Statistik baca',
                ];
                if ($canApproveLolso) {
                    $tabs['lolso'] = 'Antrean LO/LSO ('.$pendingLolsoCount.')';
                }
                if ($isAdminPortal) {
                    $tabs['penerbit'] = 'Hak penerbit';
                }
            @endphp
            @foreach ($tabs as $key => $label)
                <button type="button"
                        role="tab"
                        aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        wire:click="setTab('{{ $key }}')"
                        class="min-h-11 border-b-2 px-4 py-2.5 text-sm font-semibold transition {{ $tab === $key ? 'border-brand-700 text-brand-700' : 'border-transparent text-ink-soft hover:text-ink' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($tab === 'buat')
            <form wire:submit.prevent="previewPublish" class="grid gap-5 p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="min-w-0 space-y-4">
                    <div>
                        <label for="ann-title" class="mb-1 block text-sm font-semibold text-ink">Judul <span class="text-bad-fg">*</span></label>
                        <input id="ann-title" type="text" wire:model="title" placeholder="mis. Perubahan jadwal UAS"
                               class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                        @error('title') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="ann-body" class="mb-1 block text-sm font-semibold text-ink">Isi pengumuman <span class="text-bad-fg">*</span></label>
                        <textarea id="ann-body" rows="6" wire:model="body"
                                  class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                        @error('body') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="ann-cat" class="mb-1 block text-sm font-semibold text-ink">Kategori <span class="text-bad-fg">*</span></label>
                            <select id="ann-cat" wire:model="category" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                            @error('category') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="ann-exp" class="mb-1 block text-sm font-semibold text-ink">Berlaku sampai</label>
                            <input id="ann-exp" type="date" wire:model="expiresAt" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            <p class="mt-1 text-xs text-ink-mute">Kosongkan bila tidak ada batas tanggal.</p>
                            @error('expiresAt') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="ann-file" class="mb-1 block text-sm font-semibold text-ink">
                            Lampiran <span class="font-normal text-ink-mute">(opsional)</span>
                        </label>
                        <input id="ann-file" type="file" wire:model="attachment" accept=".pdf,.jpg,.jpeg,.png"
                               class="block w-full text-sm file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                        <p class="mt-1 text-xs text-ink-mute">PDF, JPG, atau PNG, maksimal 10 MB.</p>
                        @error('attachment') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="h-fit space-y-4 rounded-card bg-ground p-4">
                    <div>
                        <p class="font-semibold text-ink">Audiens</p>
                        <p class="text-xs text-ink-soft">Lingkup: {{ $publisher->displayName() }}</p>
                    </div>

                    <div>
                        <label for="aud-prodi" class="mb-1 block text-sm font-semibold text-ink">Program studi</label>
                        <select id="aud-prodi" wire:model="prodi" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            @foreach ($allowedProdis as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        @error('prodi') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="aud-ang" class="mb-1 block text-sm font-semibold text-ink">Angkatan</label>
                        <select id="aud-ang" wire:model="angkatan" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            @foreach ($angkatanOptions as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        @error('angkatan') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="aud-role" class="mb-1 block text-sm font-semibold text-ink">Peran</label>
                        <select id="aud-role" wire:model="audienceRole" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            @foreach ($allowedRoles as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        @error('audienceRole') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-start gap-2.5 text-sm text-ink">
                        <input type="checkbox" wire:model="isMandatory" class="mt-1 h-4 w-4 rounded border-line text-brand-700">
                        <span>
                            <span class="block font-semibold">Tandai Wajib dibaca</span>
                            <span class="block text-xs text-ink-soft">Tampil di urutan teratas sampai dibaca; notifikasi tidak dapat dimatikan.</span>
                        </span>
                    </label>

                    <div>
                        <label for="pub-mode" class="mb-1 block text-sm font-semibold text-ink">Waktu terbit</label>
                        <select id="pub-mode" wire:model.live="publishMode" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            <option value="now">Terbitkan sekarang</option>
                            <option value="later">Jadwalkan</option>
                        </select>
                    </div>

                    @if ($publishMode === 'later')
                        <div>
                            <label for="pub-at" class="mb-1 block text-sm font-semibold text-ink">Tanggal dan jam terbit</label>
                            <input id="pub-at" type="datetime-local" wire:model="publishedAt" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            @error('publishedAt') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <x-button type="submit" class="w-full">Terbitkan</x-button>
                </div>
            </form>
        @elseif ($tab === 'statistik')
            <div class="scroll-x">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-ground text-left font-semibold text-ink-soft">
                        <tr>
                            <th class="px-4 py-2.5">Pengumuman</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Penerima</th>
                            <th class="px-4 py-2.5 text-right">Pembaca</th>
                            <th class="w-44 px-4 py-2.5">Dibaca</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($statsAnnouncements as $item)
                            @php
                                $readers = (int) ($item->reads_count ?? 0);
                                $recipients = max(0, (int) $item->estimated_recipients);
                                $pct = $recipients > 0 ? min(100, (int) round(($readers / $recipients) * 100)) : 0;
                                $tone = match ($item->status) {
                                    'Terbit' => 'ok',
                                    'Terjadwal' => 'info',
                                    'Menunggu Persetujuan' => 'warn',
                                    'Ditolak' => 'bad',
                                    default => 'idle',
                                };
                            @endphp
                            <tr class="border-t border-line">
                                <td class="px-4 py-3">
                                    <a href="{{ route('portal.announcements.show', $item) }}" wire:navigate class="font-semibold text-brand-700 hover:underline">
                                        {{ $item->title }}
                                    </a>
                                    <p class="text-xs text-ink-soft">
                                        {{ $item->published_at?->translatedFormat('d M Y, H.i') }} WIB{{ $item->is_mandatory ? ' · Wajib' : '' }}
                                    </p>
                                </td>
                                <td class="px-4 py-3"><x-tag :tone="$tone">{{ $item->status }}</x-tag></td>
                                <td class="tabular px-4 py-3 text-right">{{ number_format($recipients, 0, ',', '.') }}</td>
                                <td class="tabular px-4 py-3 text-right">{{ number_format($readers, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-ground">
                                            <div class="h-full rounded-full bg-brand-600" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <span class="tabular w-10 text-right font-semibold">{{ $pct }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-ink-soft">Belum ada pengumuman yang dibuat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif ($tab === 'lolso' && $canApproveLolso)
            <ul class="divide-y divide-line">
                @forelse ($lolsoItems as $submission)
                    <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $submission->title }}</p>
                            <p class="text-sm text-ink-soft">
                                {{ $submission->publisher?->displayName() ?? 'LO/LSO' }} · {{ $submission->created_at?->diffForHumans() }}
                            </p>
                            @if ($submission->rejection_reason)
                                <p class="mt-1 text-xs text-bad-fg">Alasan penolakan: {{ $submission->rejection_reason }}</p>
                            @endif
                        </div>
                        @if ($submission->status === 'Menunggu Persetujuan')
                            <div class="flex flex-wrap gap-2">
                                <x-button type="button" variant="danger" size="sm" wire:click="openRejectModal({{ $submission->id }})">
                                    Tolak
                                </x-button>
                                <x-button type="button" size="sm" wire:click="approveLolso({{ $submission->id }})">
                                    Setujui dan terbitkan
                                </x-button>
                            </div>
                        @else
                            <x-tag :tone="$submission->status === 'Terbit' ? 'ok' : ($submission->status === 'Ditolak' ? 'bad' : 'info')">
                                {{ $submission->status }}
                            </x-tag>
                        @endif
                    </li>
                @empty
                    <li class="p-6 text-center text-sm text-ink-soft">Tidak ada pengajuan kegiatan LO/LSO saat ini.</li>
                @endforelse
            </ul>
        @elseif ($tab === 'penerbit' && $isAdminPortal)
            <div class="grid gap-5 p-4 sm:p-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="space-y-3">
                    <h2 class="font-display text-base font-bold text-ink">Daftar hak penerbit &amp; akun LO/LSO</h2>
                    <div class="scroll-x rounded-card ring-1 ring-line">
                        <table class="w-full min-w-[540px] text-sm">
                            <thead class="bg-ground text-left font-semibold text-ink-soft">
                                <tr>
                                    <th class="px-4 py-2">Nama / Organisasi</th>
                                    <th class="px-4 py-2">Tipe</th>
                                    <th class="px-4 py-2">Lingkup</th>
                                    <th class="px-4 py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($publishers as $pub)
                                    <tr class="border-t border-line">
                                        <td class="px-4 py-2.5">
                                            <p class="font-semibold text-ink">{{ $pub->displayName() }}</p>
                                            <p class="text-xs text-ink-mute">User ID: <x-kode>{{ $pub->user_id }}</x-kode></p>
                                        </td>
                                        <td class="px-4 py-2.5"><x-tag tone="idle">{{ strtoupper($pub->publisher_type) }}</x-tag></td>
                                        <td class="px-4 py-2.5 text-ink-soft">
                                            {{ $pub->scope_type === 'all' ? 'Seluruh FILKOM' : ($pub->scope_value ?: $pub->scope_type) }}
                                        </td>
                                        <td class="px-4 py-2.5 text-right">
                                            @if ($pub->publisher_type === 'lolso')
                                                <x-button type="button" variant="secondary" size="sm" wire:click="startTransfer({{ $pub->id }})">
                                                    Alihkan pengurus
                                                </x-button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <form wire:submit.prevent="savePublisher" class="h-fit space-y-3 rounded-card bg-ground p-4">
                    <h3 class="font-display text-base font-bold text-ink">Tetapkan hak penerbit</h3>
                    <div>
                        <label for="pub-user" class="mb-1 block text-sm font-semibold text-ink">Pengguna</label>
                        <select id="pub-user" wire:model="publisherUserId" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            <option value="">Pilih pengguna</option>
                            @foreach ($allUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>
                            @endforeach
                        </select>
                        @error('publisherUserId') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="pub-type" class="mb-1 block text-sm font-semibold text-ink">Tipe penerbit</label>
                        <select id="pub-type" wire:model="publisherType" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            <option value="humas">Humas</option>
                            <option value="kaprodi">Kaprodi</option>
                            <option value="unit">Unit Layanan</option>
                            <option value="lolso">Pengurus LO/LSO</option>
                        </select>
                    </div>
                    <div>
                        <label for="pub-org" class="mb-1 block text-sm font-semibold text-ink">Nama organisasi / unit</label>
                        <input id="pub-org" type="text" wire:model="organizationName" placeholder="mis. BEM FILKOM"
                               class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                    </div>
                    <div>
                        <label for="pub-scope-type" class="mb-1 block text-sm font-semibold text-ink">Jenis lingkup</label>
                        <select id="pub-scope-type" wire:model="scopeType" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            <option value="all">Seluruh FILKOM</option>
                            <option value="prodi">Program studi tertentu</option>
                            <option value="department">Departemen tertentu</option>
                        </select>
                    </div>
                    <div>
                        <label for="pub-scope-val" class="mb-1 block text-sm font-semibold text-ink">Nilai lingkup (jika bukan Semua)</label>
                        <input id="pub-scope-val" type="text" wire:model="scopeValue" placeholder="mis. Teknik Informatika"
                               class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                    </div>
                    <x-button type="submit" class="w-full">Simpan hak penerbit</x-button>
                </form>
            </div>
        @endif
    </section>

    @if ($showConfirmModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-publish-title">
            <div class="w-full max-w-md rounded-card bg-white p-5 shadow-pop">
                <h2 id="confirm-publish-title" class="font-display text-lg font-bold text-ink">Konfirmasi penerbitan</h2>
                <p class="mt-3 text-sm text-ink-soft">Perkiraan penerima</p>
                <p class="tabular font-display text-3xl font-extrabold text-brand-800">
                    {{ number_format($estimatedRecipients, 0, ',', '.') }} orang
                </p>
                <p class="mt-1 text-sm text-ink">{{ $prodi }} · angkatan {{ $angkatan }} · {{ $audienceRole }}</p>

                @if ($isMandatory)
                    <div class="mt-3 rounded-ctl bg-warn-bg p-3 text-sm text-warn-fg ring-1 ring-warn-line">
                        <b>Ditandai Wajib:</b> tampil paling atas di beranda penerima sampai dibaca.
                    </div>
                @endif

                <p class="mt-3 text-sm text-ink-soft">
                    @if ($publisher->publisher_type === 'lolso')
                        Pengajuan akan diteruskan ke Humas untuk disetujui sebelum terbit.
                    @elseif ($publishMode === 'later')
                        Dijadwalkan terbit pada {{ $publishedAt }}. Sebelum waktu itu penerima belum dapat melihatnya.
                    @else
                        Pengumuman langsung terbit setelah Anda menekan konfirmasi.
                    @endif
                </p>

                <div class="mt-5 flex justify-end gap-2">
                    <x-button type="button" variant="secondary" wire:click="cancelConfirm">Ubah lagi</x-button>
                    <x-button type="button" wire:click="confirmPublish">
                        {{ $publishMode === 'later' ? 'Jadwalkan' : 'Terbitkan sekarang' }}
                    </x-button>
                </div>
            </div>
        </div>
    @endif

    @if ($rejectingId !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="reject-lolso-title">
            <form wire:submit.prevent="confirmReject" class="w-full max-w-md rounded-card bg-white p-5 shadow-pop">
                <h2 id="reject-lolso-title" class="font-display text-lg font-bold text-ink">Tolak usulan kegiatan LO/LSO</h2>
                <div class="mt-3">
                    <label for="reject-reason" class="mb-1 block text-sm font-semibold text-ink">Alasan penolakan <span class="text-bad-fg">*</span></label>
                    <textarea id="reject-reason" rows="3" wire:model="rejectionReason" placeholder="Jelaskan alasan agar pengurus dapat memperbaiki usulan."
                              class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                    @error('rejectionReason') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <x-button type="button" variant="secondary" wire:click="cancelReject">Batal</x-button>
                    <x-button type="submit" variant="danger">Tolak pengajuan</x-button>
                </div>
            </form>
        </div>
    @endif

    @if ($transferPublisherId !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="transfer-lolso-title">
            <form wire:submit.prevent="confirmTransfer" class="w-full max-w-md rounded-card bg-white p-5 shadow-pop">
                <h2 id="transfer-lolso-title" class="font-display text-lg font-bold text-ink">Alihkan akun penerbit LO/LSO</h2>
                <div class="mt-3">
                    <label for="transfer-user" class="mb-1 block text-sm font-semibold text-ink">Pengurus baru</label>
                    <select id="transfer-user" wire:model="transferUserId" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                        <option value="">Pilih pengurus baru</option>
                        @foreach ($allUsers as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->nim_nip }})</option>
                        @endforeach
                    </select>
                    @error('transferUserId') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <x-button type="button" variant="secondary" wire:click="$set('transferPublisherId', null)">Batal</x-button>
                    <x-button type="submit">Alihkan akun</x-button>
                </div>
            </form>
        </div>
    @endif
</div>
