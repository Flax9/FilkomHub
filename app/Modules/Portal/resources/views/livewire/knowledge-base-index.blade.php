<div>
    <x-page-header title="Basis Pengetahuan" subtitle="Direktori artikel panduan resmi, standar layanan, dan jam operasional unit FILKOM UB.">
        <x-slot:actions>
            <x-button :href="route('portal.help')" variant="secondary" size="sm" wire:navigate>
                <x-icon name="arrow-left" class="h-4 w-4" />
                Kembali ke Bantuan
            </x-button>
            <x-button :href="route('portal.tickets.create')" size="sm" wire:navigate>
                Ajukan tiket
            </x-button>
        </x-slot:actions>
        <x-slot:figure>
            <p><b>{{ $totalArticles }}</b><span>artikel</span></p>
        </x-slot:figure>
    </x-page-header>

    <div class="mb-5 flex flex-wrap gap-2 border-b border-line pb-3" role="tablist" aria-label="Bagian Basis Pengetahuan">
        <button type="button"
                role="tab"
                aria-selected="{{ $tab === 'artikel' ? 'true' : 'false' }}"
                wire:click="setTab('artikel')"
                class="inline-flex min-h-10 items-center gap-2 rounded-ctl px-4 py-2 text-sm font-semibold transition {{ $tab === 'artikel' ? 'bg-brand-700 text-white' : 'bg-white text-ink ring-1 ring-line hover:bg-ground' }}">
            <x-icon name="info" class="h-4 w-4" />
            Direktori Artikel ({{ $totalArticles }})
        </button>
        <button type="button"
                role="tab"
                aria-selected="{{ $tab === 'unit' ? 'true' : 'false' }}"
                wire:click="setTab('unit')"
                class="inline-flex min-h-10 items-center gap-2 rounded-ctl px-4 py-2 text-sm font-semibold transition {{ $tab === 'unit' ? 'bg-brand-700 text-white' : 'bg-white text-ink ring-1 ring-line hover:bg-ground' }}">
            <x-icon name="building-2" class="h-4 w-4" />
            Standar Layanan &amp; SLA Unit ({{ count($directory) }})
        </button>
    </div>

    @if ($tab === 'artikel')
        <x-card class="mb-5">
            <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="kb-search" class="mb-1 block text-xs font-semibold text-ink-soft">Kata kunci</label>
                    <input id="kb-search"
                           type="text"
                           wire:model.live.debounce.300ms="q"
                           placeholder="Cari judul, kata kunci, atau isi..."
                           class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                </div>

                <div>
                    <label for="kb-grup" class="mb-1 block text-xs font-semibold text-ink-soft">Kelompok layanan</label>
                    <select id="kb-grup"
                            wire:model.live="grup"
                            class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                        <option value="">Semua kelompok</option>
                        @foreach ($groupOptions as $groupName)
                            <option value="{{ $groupName }}">{{ $groupName }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="kb-topik" class="mb-1 block text-xs font-semibold text-ink-soft">Topik kategori</label>
                    <select id="kb-topik"
                            wire:model.live="topik"
                            class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                        <option value="">Semua topik</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="kb-unit" class="mb-1 block text-xs font-semibold text-ink-soft">Unit layanan</label>
                    <select id="kb-unit"
                            wire:model.live="unit"
                            class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                        <option value="">Semua unit</option>
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($q !== '' || $grup !== '' || $topik !== '' || $unit !== '')
                <div class="mt-3 flex items-center justify-between border-t border-line pt-3 text-sm">
                    <span class="text-ink-soft">Menampilkan {{ $totalArticles }} artikel sesuai filter.</span>
                    <button type="button" wire:click="resetFilters" class="font-semibold text-brand-700 hover:underline">
                        Atur ulang filter
                    </button>
                </div>
            @endif
        </x-card>

        @forelse ($groups as $bucket)
            <section class="mb-6" aria-label="{{ $bucket['group_name'] }}">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-ink">{{ $bucket['group_name'] }}</h2>
                    <x-tag tone="idle">{{ $bucket['articles']->count() }} artikel</x-tag>
                </div>

                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($bucket['articles'] as $faq)
                        @php
                            $slaLabel = $faq->service_unit_id ? ($unitSlaMap[$faq->service_unit_id] ?? 'Sesuai kategori') : 'Sesuai kategori';
                            $ticketParams = array_filter([
                                'kategori' => $faq->category?->slug,
                            ]);
                        @endphp
                        <article class="flex flex-col justify-between rounded-card bg-white p-4 ring-1 ring-line">
                            <div>
                                <div class="mb-2 flex flex-wrap items-center gap-1.5">
                                    @if ($faq->category)
                                        <x-tag tone="info">{{ $faq->category->name }}</x-tag>
                                    @endif
                                    @if ($faq->hasAttachment())
                                        <x-tag tone="ok">PDF</x-tag>
                                    @endif
                                </div>

                                <h3 class="text-sm font-bold text-ink">
                                    <a href="{{ route('portal.help.faq', $faq) }}" wire:navigate class="hover:text-brand-700 hover:underline">
                                        {{ $faq->question }}
                                    </a>
                                </h3>

                                <p class="mt-1.5 line-clamp-2 text-sm text-ink-soft">
                                    {{ \Illuminate\Support\Str::limit(strip_tags($faq->answer), 140) }}
                                </p>
                            </div>

                            <div class="mt-4 border-t border-line pt-3">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-soft">
                                    @if ($faq->serviceUnit)
                                        <span class="inline-flex items-center gap-1">
                                            <x-icon name="building-2" class="h-3.5 w-3.5" />
                                            {{ $faq->serviceUnit->name }}
                                        </span>
                                    @endif
                                    <span class="inline-flex items-center gap-1">
                                        <x-icon name="clock" class="h-3.5 w-3.5" />
                                        SLA: {{ $slaLabel }}
                                    </span>
                                    @if ($faq->updated_at)
                                        <span>Terakhir diperbarui: {{ $faq->updated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                                    @endif
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <x-button :href="route('portal.help.faq', $faq)" size="sm" variant="secondary" wire:navigate>
                                        Baca panduan
                                    </x-button>
                                    <x-button :href="route('portal.tickets.create', $ticketParams)" size="sm" variant="ghost" wire:navigate>
                                        Ajukan tiket topik ini
                                    </x-button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <x-card>
                <x-empty-state icon="inbox" title="Tidak ada artikel ditemukan">
                    Coba ubah kata kunci atau atur ulang filter pencarian.
                </x-empty-state>
            </x-card>
        @endforelse
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($directory as $entry)
                @php
                    /** @var \App\Modules\Portal\Models\ServiceUnit $unitItem */
                    $unitItem = $entry['unit'];
                @endphp
                <x-card>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <x-kode>{{ $unitItem->code }}</x-kode>
                                @if ($unitItem->department_prodi)
                                    <span class="text-xs font-medium text-ink-soft">{{ $unitItem->department_prodi }}</span>
                                @endif
                            </div>
                            <h3 class="mt-1 text-base font-bold text-ink">{{ $unitItem->name }}</h3>
                        </div>
                        <x-tag :tone="$entry['is_open'] ? 'ok' : 'warn'" icon="clock">
                            {{ $entry['status_label'] }}
                        </x-tag>
                    </div>

                    @if ($unitItem->description)
                        <p class="mt-2 text-sm text-ink-soft">{{ $unitItem->description }}</p>
                    @endif

                    <dl class="mt-3 space-y-1.5 border-t border-line pt-3 text-xs text-ink-soft">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="font-semibold text-ink">Standar SLA</dt>
                            <dd>{{ $entry['sla_label'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="font-semibold text-ink">Jam Operasional (WIB)</dt>
                            <dd>{{ $unitItem->operational_hours ?: 'Senin–Jumat, 08:00–16:00 WIB' }}</dd>
                        </div>
                        @if ($unitItem->location)
                            <div class="flex items-center justify-between gap-2">
                                <dt class="font-semibold text-ink">Lokasi</dt>
                                <dd>{{ $unitItem->location }}</dd>
                            </div>
                        @endif
                        @if ($unitItem->contact_info)
                            <div class="flex items-center justify-between gap-2">
                                <dt class="font-semibold text-ink">Kontak</dt>
                                <dd>{{ $unitItem->contact_info }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-card>
            @endforeach
        </div>
    @endif
</div>
