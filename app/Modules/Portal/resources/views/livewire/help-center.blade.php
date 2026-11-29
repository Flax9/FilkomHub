<div>
    <x-page-header title="Bantuan" subtitle="Tanya dulu ke FAQ resmi FILKOM atau jelajahi Basis Pengetahuan. Jika belum terjawab, ajukan tiket ke unit layanan yang tepat.">
        <x-slot:actions>
            <x-button :href="route('portal.help.kb')" variant="secondary" size="sm" wire:navigate>
                Basis Pengetahuan
            </x-button>
            <x-button :href="route('portal.tickets.create')" size="sm" wire:navigate>
                Ajukan tiket
            </x-button>
        </x-slot:actions>
        <x-slot:figure>
            <p><b>{{ $activeCount }}</b><span>tiket aktif</span></p>
        </x-slot:figure>
    </x-page-header>

    @if ($serviceAlerts->isNotEmpty())
        <div class="mb-5 space-y-2.5" aria-label="Peringatan layanan aktif">
            @foreach ($serviceAlerts as $alert)
                <x-banner :tone="$alert['is_mandatory'] ? 'warn' : 'info'"
                          :icon="$alert['is_mandatory'] ? 'circle-alert' : 'info'"
                          :title="$alert['title']">
                    {{ $alert['summary'] }}
                    @if (! empty($alert['url']))
                        <x-slot:action>
                            <x-button :href="$alert['url']" size="sm" variant="secondary" wire:navigate>
                                Lihat detail
                            </x-button>
                        </x-slot:action>
                    @endif
                </x-banner>
            @endforeach
        </div>
    @endif

    <div class="mb-5 space-y-4">
        <form method="GET" action="{{ route('portal.help.kb') }}" class="rounded-card bg-white p-3 ring-1 ring-line">
            <label for="kb-quick-search" class="mb-1.5 block text-xs font-semibold text-ink-soft">
                Cari cepat di Basis Pengetahuan FILKOM
            </label>
            <div class="flex gap-2">
                <input id="kb-quick-search"
                       type="search"
                       name="q"
                       placeholder="Cari panduan KRS, UKT, SSO, magang, atau layanan unit..."
                       class="min-h-10 flex-1 rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                <x-button type="submit" size="sm" variant="secondary">Cari KB</x-button>
            </div>
        </form>

        <div class="grid gap-3 sm:grid-cols-3">
            <a href="{{ route('portal.tickets.create') }}"
               wire:navigate
               class="flex items-start gap-3 rounded-card bg-white p-4 ring-1 ring-line transition hover:bg-brand-50/40">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-ctl bg-brand-700 text-white">
                    <x-icon name="zap" class="h-4 w-4" />
                </span>
                <span>
                    <span class="block text-sm font-bold text-ink">Ajukan Tiket Baru</span>
                    <span class="mt-0.5 block text-xs text-ink-soft">Sampaikan kendala ke unit layanan terkait</span>
                </span>
            </a>

            <a href="{{ route('portal.help.kb') }}"
               wire:navigate
               class="flex items-start gap-3 rounded-card bg-white p-4 ring-1 ring-line transition hover:bg-brand-50/40">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-ctl bg-brand-100 text-brand-700">
                    <x-icon name="info" class="h-4 w-4" />
                </span>
                <span>
                    <span class="block text-sm font-bold text-ink">Basis Pengetahuan</span>
                    <span class="mt-0.5 block text-xs text-ink-soft">Direktori panduan &amp; SLA 13 unit layanan</span>
                </span>
            </a>

            <a href="#cek-tiket"
               class="flex items-start gap-3 rounded-card bg-white p-4 ring-1 ring-line transition hover:bg-brand-50/40">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-ctl bg-brand-100 text-brand-700">
                    <x-icon name="clock" class="h-4 w-4" />
                </span>
                <span>
                    <span class="block text-sm font-bold text-ink">Cek Cepat Status Tiket</span>
                    <span class="mt-0.5 block text-xs text-ink-soft">Lacak progres berdasarkan nomor tiket</span>
                </span>
            </a>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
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
                                            <div class="flex flex-wrap items-start justify-between gap-2">
                                                <a href="{{ route('portal.help.faq', $ans['id']) }}"
                                                   wire:navigate
                                                   class="text-sm font-semibold text-ink hover:text-brand-700 hover:underline">
                                                    {{ $ans['question'] }}
                                                </a>
                                                @if (! empty($ans['has_attachment']))
                                                    <a href="{{ route('portal.help.faq.attachment', $ans['id']) }}"
                                                       class="inline-flex items-center rounded-ctl bg-ok-bg px-2 py-0.5 text-xs font-semibold text-ok-fg ring-1 ring-inset ring-ok-line">
                                                        PDF
                                                    </a>
                                                @endif
                                            </div>

                                            <p class="mt-1 text-sm text-ink-soft">{{ $ans['answer'] }}</p>

                                            @if (! empty($ans['reference_links']))
                                                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                                                    @foreach ($ans['reference_links'] as $link)
                                                        <a href="{{ $link['url'] }}"
                                                           target="_blank"
                                                           rel="noopener noreferrer"
                                                           class="font-medium text-brand-700 hover:underline">
                                                            {{ $link['label'] }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif

                                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                                <a href="{{ route('portal.help.faq', $ans['id']) }}"
                                                   wire:navigate
                                                   class="text-xs font-semibold text-brand-700 hover:underline">
                                                    Baca detail artikel
                                                </a>

                                                @if (($ans['category_slug'] ?? null) === 'ruang')
                                                    <x-button :href="$facilityBookingUrl" size="sm" variant="secondary">
                                                        <x-icon name="door-open" class="h-3.5 w-3.5" />
                                                        Pinjam ruang
                                                    </x-button>
                                                @elseif (($ans['category_slug'] ?? null) === 'kerusakan')
                                                    <x-button :href="$facilityDamageUrl" size="sm" variant="secondary">
                                                        <x-icon name="circle-alert" class="h-3.5 w-3.5" />
                                                        Lapor kerusakan
                                                    </x-button>
                                                @endif
                                            </div>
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
                                        wire:click="askQuick(@js($qText))"
                                        class="flex min-h-14 items-center gap-3 rounded-ctl bg-ground px-3 py-2.5 text-left transition hover:bg-brand-50">
                                    <x-icon name="info" class="h-5 w-5 shrink-0 text-brand-700" />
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
            @if ($featuredFaqs->isNotEmpty())
                <x-card title="Pertanyaan Unggulan">
                    <x-slot:right>
                        <a href="{{ route('portal.help.kb') }}" wire:navigate class="text-xs font-semibold text-brand-700 hover:underline">
                            Semua artikel
                        </a>
                    </x-slot:right>
                    <ul class="space-y-2 text-sm">
                        @foreach ($featuredFaqs as $featured)
                            <li class="border-b border-line pb-2 last:border-0 last:pb-0">
                                <a href="{{ route('portal.help.faq', $featured) }}" wire:navigate class="font-medium text-ink hover:text-brand-700 hover:underline">
                                    {{ $featured->question }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif

            @if (! empty($kbGroups))
                <x-card title="Kategori Layanan">
                    <div class="space-y-1.5">
                        @foreach ($kbGroups as $groupBucket)
                            <details class="rounded-ctl border border-line bg-ground/40 px-3 py-2">
                                <summary class="flex cursor-pointer items-center justify-between text-xs font-semibold text-ink">
                                    <span>{{ $groupBucket['group_name'] }}</span>
                                    <span class="text-ink-soft">{{ $groupBucket['articles']->count() }}</span>
                                </summary>
                                <div class="mt-2 space-y-1 border-t border-line pt-2 text-xs">
                                    @foreach ($groupBucket['articles']->take(3) as $art)
                                        <a href="{{ route('portal.help.faq', $art) }}" wire:navigate class="block text-ink-soft hover:text-brand-700 hover:underline">
                                            {{ $art->question }}
                                        </a>
                                    @endforeach
                                    <a href="{{ route('portal.help.kb', ['grup' => $groupBucket['group_name']]) }}" wire:navigate class="mt-1 inline-block font-semibold text-brand-700 hover:underline">
                                        Lihat kelompok ini
                                    </a>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </x-card>
            @endif

            <div id="cek-tiket">
                <x-card title="Cek Cepat Status Tiket">
                    <x-slot:right>
                        <a href="{{ route('portal.tickets.index') }}" wire:navigate class="text-xs font-semibold text-brand-700 hover:underline">
                            Semua tiket
                        </a>
                    </x-slot:right>

                    <form wire:submit.prevent="lookupTicket" class="mb-3 flex gap-2">
                        <label for="lookup-ticket-number" class="sr-only">Nomor tiket</label>
                        <input id="lookup-ticket-number"
                               type="text"
                               wire:model="lookupNumber"
                               placeholder="mis. TKT-2026-0001"
                               class="min-h-9 flex-1 rounded-ctl border border-line bg-white px-2.5 py-1.5 text-xs text-ink">
                        <x-button type="submit" size="sm" variant="secondary">Cek</x-button>
                    </form>

                    @if ($lookupSearched)
                        @if ($lookupResult)
                            <a href="{{ route('portal.tickets.show', $lookupResult['id']) }}"
                               wire:navigate
                               class="mb-3 block rounded-ctl bg-ground p-2.5 ring-1 ring-line hover:bg-brand-50/40">
                                <div class="flex items-center justify-between gap-2">
                                    <x-kode>{{ $lookupResult['ticket_number'] }}</x-kode>
                                    <x-tag :tone="$lookupResult['status'] === 'Selesai' ? 'ok' : ($lookupResult['status'] === 'Diproses' ? 'warn' : 'info')">
                                        {{ $lookupResult['status'] }}
                                    </x-tag>
                                </div>
                                <p class="mt-1 text-xs font-semibold text-ink">{{ $lookupResult['topic'] }}</p>
                                @if ($lookupResult['unit_name'])
                                    <p class="mt-0.5 text-xs text-ink-soft">{{ $lookupResult['unit_name'] }}</p>
                                @endif
                            </a>
                        @else
                            <p class="mb-3 rounded-ctl bg-ground px-2.5 py-2 text-xs text-ink-soft">
                                Tiket tidak ditemukan atau Anda tidak memiliki akses.
                            </p>
                        @endif
                    @endif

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
            </div>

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

            <x-card title="Kanal Pengaduan Resmi">
                <p class="text-xs text-ink-soft">Saluran pengaduan eksternal terintegrasi UB &amp; Nasional:</p>
                <ul class="mt-2.5 space-y-2 text-sm">
                    <li>
                        <a href="https://silapetro.ub.ac.id/" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">
                            SILA PETRO UB
                        </a>
                    </li>
                    <li>
                        <a href="https://sippn.menpan.go.id/" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">
                            SIPPN KemenPAN-RB
                        </a>
                    </li>
                    <li>
                        <a href="https://lapor.go.id/" target="_blank" rel="noopener noreferrer" class="font-semibold text-brand-700 hover:underline">
                            SP4N-LAPOR!
                        </a>
                    </li>
                </ul>
            </x-card>
        </aside>
    </div>
</div>
