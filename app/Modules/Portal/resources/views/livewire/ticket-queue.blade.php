<div>
    <x-page-header title="Antrean tiket" subtitle="Tiket yang melewati target SLA ditaruh paling atas, diikuti tiket yang paling lama menunggu.">
        <x-slot:figure>
            <p><b>{{ $tickets->count() }}</b><span>tiket terbuka ({{ $lateCount }} lewat SLA)</span></p>
        </x-slot:figure>
    </x-page-header>

    <section class="rounded-card bg-white ring-1 ring-line">
        @if ($tickets->isNotEmpty())
            <div class="scroll-x">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-ground text-left font-semibold text-ink-soft">
                        <tr>
                            <th class="px-4 py-2.5">Tiket</th>
                            <th class="px-4 py-2.5">Kategori</th>
                            <th class="px-4 py-2.5">Unit</th>
                            <th class="px-4 py-2.5">Pengaju</th>
                            <th class="px-4 py-2.5">Masuk</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr class="border-t border-line {{ $ticket->sla_breached_at ? 'bg-bad-bg/40' : '' }}">
                                <td class="px-4 py-3">
                                    <a href="{{ route('portal.tickets.show', $ticket) }}" wire:navigate class="font-semibold text-brand-700 hover:underline">
                                        {{ $ticket->topic }}
                                    </a>
                                    <p class="mt-0.5"><x-kode>{{ $ticket->ticket_number ?? '#'.$ticket->id }}</x-kode></p>
                                </td>
                                <td class="px-4 py-3 text-ink-soft">
                                    <span>{{ $ticket->category?->name ?? 'Umum' }}</span>
                                    @if ($ticket->service_type)
                                        <span class="mt-0.5 block text-xs text-ink-mute">{{ $ticket->service_type }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-ink-soft">{{ $ticket->serviceUnit?->name ?? '–' }}</td>
                                <td class="px-4 py-3 text-ink">{{ $requesterNames[$ticket->student_id] ?? 'Pengaju' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-ink-soft">{{ $ticket->created_at?->diffForHumans() }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <x-tag :tone="$ticket->status === 'Diproses' ? 'warn' : 'info'">{{ $ticket->status }}</x-tag>
                                        @if ($ticket->sla_breached_at)
                                            <x-tag tone="bad" icon="circle-alert">Lewat SLA</x-tag>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <x-button :href="route('portal.tickets.show', $ticket)" variant="secondary" size="sm" wire:navigate>
                                        Buka
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-empty-state icon="inbox" title="Antrean kosong">
                Tidak ada tiket terbuka untuk unit Anda saat ini.
            </x-empty-state>
        @endif
    </section>
</div>
