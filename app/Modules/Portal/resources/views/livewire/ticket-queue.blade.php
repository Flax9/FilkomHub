<div>
    <x-page-header title="Antrean tiket" subtitle="Tiket yang melewati target SLA ditaruh paling atas, diikuti tiket yang paling lama menunggu.">
        <x-slot:figure>
            <p><b>{{ $tickets->count() }}</b><span>tiket terbuka ({{ $lateCount }} lewat SLA)</span></p>
        </x-slot:figure>
    </x-page-header>

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="flex flex-wrap items-center gap-2 border-b border-line bg-ground/60 px-4 py-3">
            <div class="min-w-[14rem] flex-1">
                <label for="tq-search" class="sr-only">Cari nomor atau judul tiket</label>
                <input id="tq-search" type="search" wire:model.live.debounce.300ms="search"
                       placeholder="Cari nomor tiket atau judul..."
                       class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
            </div>

            @if ($isAdmin)
                <div>
                    <label for="tq-unit" class="sr-only">Filter unit layanan</label>
                    <select id="tq-unit" wire:model.live="serviceUnitFilter"
                            class="min-h-10 rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                        <option value="">Semua unit</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="tq-service-type" class="sr-only">Filter jenis layanan</label>
                <select id="tq-service-type" wire:model.live="serviceTypeFilter"
                        class="min-h-10 rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                    <option value="">Semua jenis layanan</option>
                    @foreach ($serviceTypes as $type)
                        <option value="{{ $type }}">{{ $type }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="tq-sla" class="sr-only">Filter kondisi SLA</label>
                <select id="tq-sla" wire:model.live="slaFilter"
                        class="min-h-10 rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                    <option value="">Semua SLA</option>
                    <option value="breached">Lewat SLA</option>
                    <option value="approaching">Mendekati SLA (&le; 24 jam)</option>
                </select>
            </div>

            @if ($hasActiveFilters)
                <x-button type="button" variant="secondary" size="sm" wire:click="resetFilters">
                    Reset
                </x-button>
            @endif
        </div>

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
                                <td class="px-4 py-3 text-ink">
                                    <span>{{ $requesterNames[$ticket->student_id] ?? 'Pengaju' }}</span>
                                    @if ($ticket->requester_prodi)
                                        <span class="mt-1 block">
                                            <x-tag tone="idle">{{ $ticket->requester_prodi }}</x-tag>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-ink-soft">{{ $ticket->created_at?->diffForHumans() }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <x-tag :tone="$ticket->status === 'Diproses' ? 'warn' : 'info'">{{ $ticket->status }}</x-tag>
                                        @if ($ticket->sla_breached_at)
                                            <x-tag tone="bad" icon="circle-alert">Lewat SLA</x-tag>
                                        @elseif ($ticket->sla_due_at && $ticket->sla_due_at->isFuture() && $ticket->sla_due_at->diffInHours(now()) <= 24)
                                            <x-tag tone="warn" icon="clock">Mendekati SLA</x-tag>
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
        @elseif ($hasActiveFilters)
            <x-empty-state icon="search-x" title="Tidak ada tiket yang cocok">
                Coba ubah kata kunci atau filter antrean yang dipilih.
                <div class="mt-3">
                    <x-button type="button" variant="secondary" size="sm" wire:click="resetFilters">Reset filter</x-button>
                </div>
            </x-empty-state>
        @else
            <x-empty-state icon="inbox" title="Antrean kosong">
                Tidak ada tiket terbuka untuk unit Anda saat ini.
            </x-empty-state>
        @endif
    </section>
</div>
