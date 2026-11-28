<div>
    <x-page-header title="Tiket saya" subtitle="Pantau status penanganan, balas komentar petugas, dan beri rating setelah selesai.">
        <x-slot:actions>
            <x-button :href="route('portal.tickets.create')" size="sm" wire:navigate>
                Ajukan tiket
            </x-button>
        </x-slot:actions>
        <x-slot:figure>
            <p><b>{{ $activeCount }}</b><span>tiket aktif</span></p>
        </x-slot:figure>
    </x-page-header>

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="flex border-b border-line px-3" role="tablist" aria-label="Filter status tiket">
            <button type="button"
                    role="tab"
                    aria-selected="{{ $tab === 'aktif' ? 'true' : 'false' }}"
                    wire:click="setTab('aktif')"
                    class="min-h-11 border-b-2 px-4 py-2.5 text-sm font-semibold {{ $tab === 'aktif' ? 'border-brand-700 text-brand-700' : 'border-transparent text-ink-soft hover:text-ink' }}">
                Aktif ({{ $activeCount }})
            </button>
            <button type="button"
                    role="tab"
                    aria-selected="{{ $tab === 'selesai' ? 'true' : 'false' }}"
                    wire:click="setTab('selesai')"
                    class="min-h-11 border-b-2 px-4 py-2.5 text-sm font-semibold {{ $tab === 'selesai' ? 'border-brand-700 text-brand-700' : 'border-transparent text-ink-soft hover:text-ink' }}">
                Selesai ({{ $doneCount }})
            </button>
        </div>

        @if ($tickets->isNotEmpty())
            <ul class="divide-y divide-line">
                @foreach ($tickets as $ticket)
                    <li>
                        <a href="{{ route('portal.tickets.show', $ticket) }}" wire:navigate class="flex flex-wrap items-start justify-between gap-3 p-4 hover:bg-ground">
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">{{ $ticket->topic }}</p>
                                <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-soft">
                                    <x-kode>{{ $ticket->ticket_number ?? '#'.$ticket->id }}</x-kode>
                                    @if ($ticket->category)
                                        <span>{{ $ticket->category->name }}</span>
                                    @endif
                                    @if ($ticket->service_type)
                                        <x-tag tone="idle">{{ $ticket->service_type }}</x-tag>
                                    @endif
                                    <span>{{ $ticket->serviceUnit?->name ?? 'Menunggu triase admin' }}</span>
                                </p>
                                <p class="mt-1 text-xs text-ink-mute">Diperbarui {{ $ticket->updated_at?->diffForHumans() }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($ticket->sla_breached_at && $ticket->status !== 'Selesai')
                                    <x-tag tone="bad" icon="circle-alert">Lewat SLA</x-tag>
                                @endif
                                <x-tag :tone="$ticket->status === 'Selesai' ? 'ok' : ($ticket->status === 'Diproses' ? 'warn' : 'info')">
                                    {{ $ticket->status }}
                                </x-tag>
                                @if ($ticket->status === 'Selesai' && $ticket->rating === null)
                                    <x-tag tone="warn">Beri rating</x-tag>
                                @endif
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <x-empty-state icon="inbox" :title="$tab === 'aktif' ? 'Tidak ada tiket aktif' : 'Belum ada tiket selesai'">
                Coba tanya chatbot FAQ dulu sebelum mengajukan tiket baru.
                <div class="mt-3">
                    <x-button :href="route('portal.help')" variant="secondary" size="sm" wire:navigate>Buka bantuan</x-button>
                </div>
            </x-empty-state>
        @endif
    </section>
</div>
