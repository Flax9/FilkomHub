<div>
    <x-page-header title="Triase tiket" subtitle="Tiket kategori Lainnya, eskalasi Advisor, atau tanpa aturan routing. Teruskan ke unit yang tepat.">
        <x-slot:actions>
            <x-button :href="route('portal.manage.routing')" variant="secondary" size="sm" wire:navigate>
                Routing &amp; SLA
            </x-button>
        </x-slot:actions>
        <x-slot:figure>
            <p><b>{{ $tickets->count() }}</b><span>menunggu triase</span></p>
        </x-slot:figure>
    </x-page-header>

    <section class="rounded-card bg-white ring-1 ring-line">
        @if ($tickets->isNotEmpty())
            <ul class="divide-y divide-line">
                @foreach ($tickets as $ticket)
                    <li class="grid gap-3 p-4 md:grid-cols-[minmax(0,1fr)_18rem] md:items-center">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $ticket->topic }}</p>
                            <p class="mt-0.5 text-sm text-ink-soft">{{ $ticket->description }}</p>
                            <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-mute">
                                <x-kode>{{ $ticket->ticket_number ?? '#'.$ticket->id }}</x-kode>
                                @if ($ticket->service_type)
                                    <x-tag tone="idle">{{ $ticket->service_type }}</x-tag>
                                @endif
                                @if ($ticket->requester_prodi)
                                    <span>{{ $ticket->requester_prodi }}</span>
                                @endif
                                <span>{{ $requesterNames[$ticket->student_id] ?? 'Pengaju' }}</span>
                                <span>{{ $ticket->created_at?->diffForHumans() }}</span>
                            </p>
                        </div>

                        <div>
                            <label for="tr-{{ $ticket->id }}" class="mb-1 block text-xs font-semibold text-ink-soft">Teruskan ke unit</label>
                            <div class="flex gap-2">
                                <select id="tr-{{ $ticket->id }}"
                                        wire:model="selectedUnit.{{ $ticket->id }}"
                                        class="min-h-10 flex-1 rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                                    <option value="">Pilih unit</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                <x-button type="button" size="sm" wire:click="assign({{ $ticket->id }})">
                                    Teruskan
                                </x-button>
                            </div>
                            @error("selectedUnit.{$ticket->id}")
                                <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p>
                            @enderror
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <x-empty-state icon="circle-check" title="Triase bersih">
                Semua tiket sudah memiliki unit penanganan.
            </x-empty-state>
        @endif
    </section>
</div>
