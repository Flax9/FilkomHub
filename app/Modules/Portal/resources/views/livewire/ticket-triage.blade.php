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
                    @php
                        $suggestion = $suggestions[$ticket->id] ?? null;
                    @endphp
                    <li class="grid gap-4 p-4 md:grid-cols-[minmax(0,1fr)_21rem] md:items-start">
                        <div class="min-w-0">
                            <a href="{{ route('portal.tickets.show', $ticket) }}" wire:navigate class="font-semibold text-brand-700 hover:underline">
                                {{ $ticket->topic }}
                            </a>
                            <p class="mt-0.5 text-sm text-ink-soft">{{ $ticket->description }}</p>
                            <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-mute">
                                <x-kode>{{ $ticket->ticket_number ?? '#'.$ticket->id }}</x-kode>
                                @if ($ticket->category)
                                    <span>{{ $ticket->category->name }}</span>
                                @endif
                                @if ($ticket->service_type)
                                    <x-tag tone="idle">{{ $ticket->service_type }}</x-tag>
                                @endif
                                @if ($ticket->requester_prodi)
                                    <span>{{ $ticket->requester_prodi }}</span>
                                @endif
                                <span>{{ $requesterNames[$ticket->student_id] ?? 'Pengaju' }}</span>
                                <span>{{ $ticket->created_at?->diffForHumans() }}</span>
                            </p>

                            @if ($suggestion !== null)
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <span class="text-xs text-ink-soft">Saran topik:</span>
                                    <button type="button"
                                            wire:click="applySuggestion({{ $ticket->id }}, {{ $suggestion['id'] }}, {{ $suggestion['suggested_unit_id'] }})"
                                            title="{{ $suggestion['reason'] }}"
                                            class="inline-flex min-h-7 items-center gap-1 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                                        <x-icon name="zap" class="h-3.5 w-3.5" />
                                        <span>{{ $suggestion['name'] }}</span>
                                        <span class="opacity-80">· Terapkan</span>
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="space-y-2">
                            <div>
                                <label for="tr-cat-{{ $ticket->id }}" class="mb-1 block text-xs font-semibold text-ink-soft">
                                    Koreksi kategori <span class="font-normal text-ink-mute">(opsional)</span>
                                </label>
                                <select id="tr-cat-{{ $ticket->id }}"
                                        wire:model="selectedCategory.{{ $ticket->id }}"
                                        class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                                    <option value="">Tetap ({{ $ticket->category?->name ?? 'Tanpa kategori' }})</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                @error("selectedCategory.{$ticket->id}")
                                    <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p>
                                @enderror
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
