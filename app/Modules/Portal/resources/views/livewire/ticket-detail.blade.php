<div>
    <div class="mb-4">
        <a href="{{ $isOwner ? route('portal.tickets.index') : route('portal.manage.queue') }}"
           wire:navigate
           class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
            &larr; {{ $isOwner ? 'Tiket saya' : 'Antrean tiket' }}
        </a>
    </div>

    <x-page-header :title="$ticket->topic">
        <x-slot:subtitle>
            <div class="flex flex-wrap items-center gap-2 text-sm text-white/85">
                <x-kode>{{ $ticket->ticket_number ?? '#'.$ticket->id }}</x-kode>
                <span>{{ $ticket->category?->name ?? 'Eskalasi / Umum' }}</span>
                @if ($ticket->service_type)
                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-medium text-white">{{ $ticket->service_type }}</span>
                @endif
            </div>
        </x-slot:subtitle>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-5">
            @if ($canRate)
                <form wire:submit.prevent="submitRating" class="rounded-card bg-white p-4 ring-2 ring-warn-line sm:p-5">
                    <p class="font-semibold text-ink">Bagaimana penanganan tiket ini?</p>
                    <div class="mt-2 flex flex-wrap gap-2" role="radiogroup" aria-label="Rating 1 sampai 5">
                        @foreach ([1, 2, 3, 4, 5] as $star)
                            <button type="button"
                                    wire:click="$set('ratingScore', {{ $star }})"
                                    class="min-h-10 rounded-ctl px-3 py-1.5 text-sm font-semibold ring-1 ring-inset transition {{ $ratingScore >= $star ? 'bg-warn-bg text-warn-fg ring-warn-solid' : 'bg-white text-ink-soft ring-line hover:ring-brand-500' }}">
                                {{ $star }} ★
                            </button>
                        @endforeach
                    </div>
                    @error('ratingScore') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror

                    <div class="mt-3">
                        <label for="rt-comment" class="mb-1 block text-sm font-semibold text-ink">Komentar <span class="font-normal text-ink-mute">(opsional)</span></label>
                        <textarea id="rt-comment" rows="2" wire:model="ratingComment" class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                    </div>
                    <div class="mt-3">
                        <x-button type="submit" size="sm">Kirim rating</x-button>
                    </div>
                </form>
            @endif

            <x-card>
                <p class="whitespace-pre-line text-[15px] text-ink">{{ $ticket->description }}</p>

                @if ($ticket->initialAttachments->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-3">
                        @foreach ($ticket->initialAttachments as $att)
                            <a href="{{ route('portal.tickets.attachment', $att) }}"
                               class="inline-flex items-center gap-2 rounded-ctl bg-ground px-3 py-1.5 text-sm font-medium text-brand-700 ring-1 ring-line hover:bg-brand-50">
                                <x-icon name="inbox" class="h-4 w-4" />
                                {{ $att->original_name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Percakapan">
                <ul class="space-y-3">
                    @forelse ($ticket->comments as $comment)
                        @php
                            $authorName = $userNames[$comment->user_id] ?? 'Pengguna';
                        @endphp
                        <li class="flex gap-3">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-bold {{ $comment->is_staff ? 'bg-ok-bg text-ok-fg' : 'bg-brand-100 text-brand-800' }}">
                                {{ mb_substr($authorName, 0, 1) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm">
                                    <b class="text-ink">{{ $authorName }}</b>
                                    <span class="text-ink-mute">· {{ $comment->created_at?->translatedFormat('d M Y, H.i') }}</span>
                                </p>
                                <p class="mt-0.5 whitespace-pre-line text-sm text-ink">{{ $comment->body }}</p>
                                @if ($comment->attachments->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($comment->attachments as $cAtt)
                                            <a href="{{ route('portal.tickets.attachment', $cAtt) }}"
                                               class="inline-flex items-center gap-1.5 rounded-ctl bg-ground px-2.5 py-1 text-xs font-medium text-brand-700 ring-1 ring-line hover:bg-brand-50">
                                                <x-icon name="inbox" class="h-3.5 w-3.5" />
                                                {{ $cAtt->original_name }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-ink-soft">Belum ada komentar pada tiket ini.</li>
                    @endforelse
                </ul>

                @if ($ticket->status !== 'Selesai' || $canHandle)
                    <form wire:submit.prevent="sendComment" class="mt-4 space-y-3 border-t border-line pt-3">
                        @if ($canHandle && $quickFaqs->isNotEmpty())
                            <div class="rounded-ctl bg-ground p-3 ring-1 ring-line">
                                <label for="tk-faq-picker" class="mb-1 block text-xs font-semibold text-ink-soft">Sisipkan jawaban FAQ</label>
                                <div class="flex flex-wrap gap-2">
                                    <select id="tk-faq-picker" wire:model="selectedFaqId"
                                            class="min-h-10 min-w-[14rem] flex-1 rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                                        <option value="">— Pilih artikel FAQ —</option>
                                        @foreach ($quickFaqs as $qFaq)
                                            <option value="{{ $qFaq->id }}">{{ $qFaq->question }}</option>
                                        @endforeach
                                    </select>
                                    <x-button type="button" variant="secondary" size="sm" wire:click="insertFaqAnswer">
                                        Sisipkan jawaban FAQ
                                    </x-button>
                                </div>
                            </div>
                        @endif

                        <div>
                            <label for="tk-comment" class="mb-1 block text-sm font-semibold text-ink">Balas di percakapan</label>
                            <textarea id="tk-comment" rows="3" wire:model="commentBody"
                                      placeholder="Tulis balasan Anda..."
                                      class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                            @error('commentBody') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <label for="tk-comment-files" class="mb-1 block text-xs font-semibold text-ink-soft">
                                    Lampiran balasan <span class="font-normal text-ink-mute">(opsional, maks 2 berkas PDF/JPG/PNG @ 5 MB)</span>
                                </label>
                                <input id="tk-comment-files" type="file" multiple wire:model="commentAttachments" accept=".pdf,.jpg,.jpeg,.png"
                                       class="block w-full text-xs file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-semibold file:text-brand-700">
                                @error('commentAttachments') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                                @error('commentAttachments.*') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                            </div>
                            <x-button type="submit" size="sm">Kirim</x-button>
                        </div>
                    </form>
                @endif
            </x-card>
        </div>

        <aside class="min-w-0 space-y-4">
            <x-card>
                <div class="flex flex-wrap gap-2">
                    <x-tag :tone="$ticket->status === 'Selesai' ? 'ok' : ($ticket->status === 'Diproses' ? 'warn' : 'info')">
                        {{ $ticket->status }}
                    </x-tag>
                    @if ($ticket->sla_breached_at && $ticket->status !== 'Selesai')
                        <x-tag tone="bad" icon="circle-alert">Lewat SLA</x-tag>
                    @endif
                </div>

                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-medium text-ink-mute">Unit penanganan</dt>
                        <dd class="font-semibold text-ink">{{ $ticket->serviceUnit?->name ?? 'Belum ditentukan (triase)' }}</dd>
                    </div>
                    @if ($ticket->requester_prodi)
                        <div>
                            <dt class="text-xs font-medium text-ink-mute">Program studi</dt>
                            <dd class="text-ink">{{ $ticket->requester_prodi }}</dd>
                        </div>
                    @endif
                    @if ($ticket->sla_due_at)
                        <div>
                            <dt class="text-xs font-medium text-ink-mute">Target SLA</dt>
                            <dd class="text-ink">{{ $ticket->sla_due_at->translatedFormat('d M Y, H.i') }} WIB</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-medium text-ink-mute">Diajukan</dt>
                        <dd class="text-ink">
                            {{ $ticket->created_at?->translatedFormat('d M Y, H.i') }} WIB
                            @if ($canHandle)
                                oleh {{ $userNames[$ticket->student_id] ?? 'Pengaju' }}
                            @endif
                        </dd>
                    </div>
                    @if ($ticket->rating)
                        <div>
                            <dt class="text-xs font-medium text-ink-mute">Rating kepuasan</dt>
                            <dd class="font-semibold text-warn-fg">{{ $ticket->rating->score }}/5 ★</dd>
                        </div>
                    @endif
                </dl>

                @if ($canReopen)
                    <div class="mt-4 border-t border-line pt-3">
                        <p class="mb-2 text-xs text-ink-soft">Masih bermasalah? Tiket bisa dibuka kembali maksimal 7 hari setelah selesai.</p>
                        <x-button type="button" variant="secondary" size="sm" wire:click="openReopenModal">
                            Buka kembali
                        </x-button>
                    </div>
                @elseif ($isOwner && $ticket->status === 'Selesai')
                    <p class="mt-4 border-t border-line pt-3 text-xs text-ink-mute">
                        Batas 7 hari pembukaan kembali sudah lewat. Ajukan tiket baru bila masalah berulang.
                    </p>
                @endif
            </x-card>

            @if ($canHandle)
                <x-card title="Tindakan petugas">
                    <div class="space-y-2">
                        @if ($ticket->status === 'Diajukan')
                            <x-button type="button" class="w-full" wire:click="startProcessing">
                                Mulai proses
                            </x-button>
                        @endif
                        @if ($ticket->status === 'Diproses')
                            <x-button type="button" class="w-full" wire:click="markDone">
                                Tandai selesai
                            </x-button>
                        @endif
                        @if ($ticket->status !== 'Selesai' && $otherUnits->isNotEmpty())
                            <x-button type="button" variant="secondary" class="w-full" wire:click="openMoveModal">
                                Pindahkan ke unit lain
                            </x-button>
                        @endif
                    </div>
                </x-card>
            @endif

            <x-card title="Riwayat">
                <ol class="space-y-3 text-sm">
                    @foreach ($ticket->histories as $history)
                        <li class="flex gap-2.5">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-600"></span>
                            <div>
                                <p class="text-ink">{{ $history->reason ?: $history->status }}</p>
                                <p class="text-xs text-ink-mute">{{ $history->occurred_at?->translatedFormat('d M Y, H.i') }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </aside>
    </div>

    @if ($showReopenModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="reopen-title">
            <form wire:submit.prevent="confirmReopen" class="w-full max-w-md space-y-4 rounded-card bg-white p-5 shadow-pop">
                <h2 id="reopen-title" class="font-display text-lg font-bold text-ink">Buka kembali tiket</h2>
                <div>
                    <label for="ro-reason" class="mb-1 block text-sm font-semibold text-ink">Apa yang masih bermasalah? <span class="text-bad-fg">*</span></label>
                    <textarea id="ro-reason" rows="3" wire:model="reopenReason" class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                    @error('reopenReason') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="secondary" wire:click="$set('showReopenModal', false)">Batal</x-button>
                    <x-button type="submit">Buka kembali</x-button>
                </div>
            </form>
        </div>
    @endif

    @if ($showMoveModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="move-unit-title">
            <form wire:submit.prevent="confirmMoveUnit" class="w-full max-w-md space-y-4 rounded-card bg-white p-5 shadow-pop">
                <h2 id="move-unit-title" class="font-display text-lg font-bold text-ink">Pindahkan tiket ke unit lain</h2>
                <div>
                    <label for="mv-unit" class="mb-1 block text-sm font-semibold text-ink">Unit tujuan <span class="text-bad-fg">*</span></label>
                    <select id="mv-unit" wire:model="moveUnitId" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                        <option value="">Pilih unit tujuan</option>
                        @foreach ($otherUnits as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                    @error('moveUnitId') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="mv-reason" class="mb-1 block text-sm font-semibold text-ink">Alasan pemindahan <span class="text-bad-fg">*</span></label>
                    <textarea id="mv-reason" rows="3" wire:model="moveReason" placeholder="mis. Kendala jaringan, bukan KRS" class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                    @error('moveReason') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="secondary" wire:click="$set('showMoveModal', false)">Batal</x-button>
                    <x-button type="submit">Pindahkan</x-button>
                </div>
            </form>
        </div>
    @endif
</div>
