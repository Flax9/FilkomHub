<div>
    <x-page-header title="Bantuan" subtitle="Tanya dulu ke FAQ resmi FILKOM. Jika belum terjawab, ajukan tiket ke unit layanan yang tepat.">
        <x-slot:actions>
            <x-button :href="route('portal.tickets.create')" variant="secondary" size="sm" wire:navigate>
                Ajukan tiket
            </x-button>
        </x-slot:actions>
        <x-slot:figure>
            <p><b>{{ $activeCount }}</b><span>tiket aktif</span></p>
        </x-slot:figure>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="flex min-h-[420px] min-w-0 flex-col rounded-card bg-white ring-1 ring-line" aria-label="Chatbot FAQ">
            <div class="flex items-center gap-3 border-b border-line px-4 py-3">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-700 text-white">
                    <x-icon name="info" class="h-5 w-5" />
                </span>
                <div>
                    <p class="font-semibold text-ink">Asisten FAQ FILKOM</p>
                    <p class="text-xs text-ink-soft">Menjawab dari FAQ resmi unit layanan, maksimal 3 jawaban</p>
                </div>
            </div>

            <div class="flex-1 space-y-3 overflow-y-auto p-4" aria-live="polite">
                @foreach ($messages as $idx => $msg)
                    @if ($msg['from'] === 'me')
                        <div class="flex justify-end">
                            <p class="max-w-[85%] rounded-2xl rounded-br-sm bg-brand-700 px-4 py-2 text-sm text-white">
                                {{ $msg['text'] }}
                            </p>
                        </div>
                    @else
                        <div class="flex">
                            <div class="max-w-[92%] space-y-2">
                                <p class="rounded-2xl rounded-bl-sm bg-ground px-4 py-2 text-sm text-ink">
                                    {{ $msg['text'] }}
                                </p>

                                @if (! empty($msg['answers']))
                                    @foreach ($msg['answers'] as $ans)
                                        <div class="rounded-card bg-white p-3 ring-1 ring-line">
                                            <p class="text-sm font-semibold text-ink">{{ $ans['question'] }}</p>
                                            <p class="mt-1 text-sm text-ink-soft">{{ $ans['answer'] }}</p>
                                        </div>
                                    @endforeach

                                    @if (empty($msg['feedback_done']))
                                        <div class="flex flex-wrap items-center gap-2 text-sm">
                                            <span class="text-ink-soft">Apakah jawaban ini membantu?</span>
                                            <x-button type="button" size="sm" variant="secondary" wire:click="giveFeedback({{ $idx }}, true)">
                                                Membantu
                                            </x-button>
                                            <x-button type="button" size="sm" variant="secondary" wire:click="giveFeedback({{ $idx }}, false)">
                                                Tidak membantu
                                            </x-button>
                                        </div>
                                    @endif
                                @endif

                                @if (! empty($msg['offer_ticket']))
                                    <div>
                                        <x-button type="button" size="sm" wire:click="createTicketFromMessage({{ $idx }})">
                                            Buat tiket dari percakapan ini
                                        </x-button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach

                @if (count($messages) === 1)
                    <div class="pt-2">
                        <p class="mb-2 text-sm font-semibold text-ink-soft">Sering ditanyakan</p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($quickQuestions as [$qText, $unitHint])
                                <button type="button"
                                        wire:click="askQuick('{{ $qText }}')"
                                        class="flex min-h-14 items-center gap-3 rounded-ctl bg-ground px-3 py-2.5 text-left transition hover:bg-brand-50">
                                    <x-icon name="info" class="h-5 w-5 text-brand-700" />
                                    <span>
                                        <span class="block text-sm font-semibold text-ink">{{ $qText }}</span>
                                        <span class="block text-xs text-ink-soft">{{ $unitHint }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <form wire:submit.prevent="ask" class="border-t border-line p-3">
                <label for="chat-question" class="mb-1 block text-sm font-semibold text-ink">Pertanyaan Anda</label>
                <div class="flex gap-2">
                    <input id="chat-question"
                           type="text"
                           wire:model="questionInput"
                           autocomplete="off"
                           placeholder="mis. KRS tidak bisa disimpan karena kelas penuh"
                           class="min-h-11 flex-1 rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                    <x-button type="submit">Kirim</x-button>
                </div>
            </form>
        </section>

        <aside class="min-w-0 space-y-4">
            <x-card title="Tiket saya">
                <x-slot:right>
                    <a href="{{ route('portal.tickets.index') }}" wire:navigate class="text-sm font-semibold text-brand-700 hover:underline">
                        Semua tiket
                    </a>
                </x-slot:right>

                @forelse ($recentTickets as $ticket)
                    <a href="{{ route('portal.tickets.show', $ticket) }}" wire:navigate class="block border-b border-line py-3 first:pt-0 last:border-0 last:pb-0 hover:bg-ground/60">
                        <div class="flex items-center justify-between gap-2">
                            <x-kode>{{ $ticket->ticket_number ?? '#'.$ticket->id }}</x-kode>
                            <x-tag :tone="$ticket->status === 'Selesai' ? 'ok' : ($ticket->status === 'Diproses' ? 'warn' : 'info')">
                                {{ $ticket->status }}
                            </x-tag>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-ink">{{ $ticket->topic }}</p>
                        @if ($ticket->sla_breached_at && $ticket->status !== 'Selesai')
                            <div class="mt-1">
                                <x-tag tone="bad" icon="circle-alert">Lewat SLA</x-tag>
                            </div>
                        @endif
                    </a>
                @empty
                    <x-empty-state icon="inbox" title="Belum ada tiket">
                        Tiket yang Anda ajukan akan tampil di sini.
                    </x-empty-state>
                @endforelse
            </x-card>

            <x-card title="Butuh ruang atau lapor rusak?">
                <p class="text-sm text-ink-soft">Peminjaman ruang dan kerusakan fasilitas ditangani langsung oleh modul Facility tanpa membuat tiket ganda.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-button :href="$facilityBookingUrl" variant="secondary" size="sm">
                        <x-icon name="door-open" class="h-4 w-4" />
                        Pinjam ruang
                    </x-button>
                    <x-button :href="$facilityDamageUrl" variant="secondary" size="sm">
                        <x-icon name="circle-alert" class="h-4 w-4" />
                        Lapor kerusakan
                    </x-button>
                </div>
            </x-card>
        </aside>
    </div>
</div>
