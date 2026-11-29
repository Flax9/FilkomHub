<div>
    <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-xs font-medium text-ink-soft" aria-label="Breadcrumb">
        <a href="{{ route('portal.help') }}" wire:navigate class="hover:text-brand-700 hover:underline">Bantuan</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('portal.help.kb') }}" wire:navigate class="hover:text-brand-700 hover:underline">Basis Pengetahuan</a>
        @if ($faq->category?->group_name)
            <span aria-hidden="true">/</span>
            <a href="{{ route('portal.help.kb', ['grup' => $faq->category->group_name]) }}" wire:navigate class="hover:text-brand-700 hover:underline">
                {{ $faq->category->group_name }}
            </a>
        @endif
    </nav>

    <x-page-header :title="$faq->question">
        <x-slot:actions>
            <x-button :href="route('portal.help.kb')" variant="secondary" size="sm" wire:navigate>
                <x-icon name="arrow-left" class="h-4 w-4" />
                Basis Pengetahuan
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-5">
            <x-card>
                <div class="mb-4 flex flex-wrap items-center gap-2 border-b border-line pb-3 text-xs text-ink-soft">
                    @if ($faq->category)
                        <x-tag tone="info">{{ $faq->category->name }}</x-tag>
                    @endif
                    @if ($faq->serviceUnit)
                        <span class="inline-flex items-center gap-1 font-medium text-ink">
                            <x-icon name="building-2" class="h-3.5 w-3.5 text-brand-700" />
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

                <div class="prose prose-sm max-w-none leading-relaxed text-ink">
                    {!! nl2br(e($faq->answer)) !!}
                </div>

                @if ($faq->hasAttachment())
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-ctl bg-ground p-3 ring-1 ring-line">
                        <div>
                            <p class="text-sm font-semibold text-ink">Lampiran Panduan Resmi (PDF)</p>
                            <p class="text-xs text-ink-soft">{{ $faq->attachment_name ?: 'Dokumen panduan PDF' }}</p>
                        </div>
                        <x-button :href="route('portal.help.faq.attachment', $faq)" size="sm" variant="secondary">
                            Unduh PDF
                        </x-button>
                    </div>
                @endif

                @if ($referenceLinks !== [])
                    <div class="mt-5 border-t border-line pt-4">
                        <h2 class="mb-2 text-sm font-bold text-ink">Tautan Resmi</h2>
                        <ul class="space-y-1.5 text-sm">
                            @foreach ($referenceLinks as $link)
                                <li>
                                    <a href="{{ $link['url'] }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 font-medium text-brand-700 hover:underline">
                                        <x-icon name="info" class="h-4 w-4 shrink-0" />
                                        <span>{{ $link['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-5 border-t border-line pt-4">
                    <p class="mb-2 text-sm font-semibold text-ink">Apakah artikel ini membantu?</p>
                    @if ($feedbackChoice === null)
                        <div class="flex flex-wrap gap-2">
                            <x-button type="button" size="sm" variant="secondary" wire:click="giveFeedback(true)">
                                <x-icon name="circle-check" class="h-4 w-4" />
                                Ya, membantu
                            </x-button>
                            <x-button type="button" size="sm" variant="secondary" wire:click="giveFeedback(false)">
                                Tidak
                            </x-button>
                        </div>
                    @else
                        <p class="text-sm text-ink-soft">
                            Terima kasih atas masukan Anda ({{ $feedbackChoice === 'ya' ? 'Membantu' : 'Belum membantu' }}).
                        </p>
                    @endif
                </div>
            </x-card>

            @if ($relatedFaqs->isNotEmpty())
                <section aria-label="Artikel terkait">
                    <h2 class="mb-3 text-base font-bold text-ink">Artikel Terkait</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($relatedFaqs as $related)
                            <a href="{{ route('portal.help.faq', $related) }}"
                               wire:navigate
                               class="block rounded-card bg-white p-4 ring-1 ring-line transition hover:bg-ground/60">
                                @if ($related->category)
                                    <x-tag tone="idle">{{ $related->category->name }}</x-tag>
                                @endif
                                <p class="mt-2 text-sm font-semibold text-ink">{{ $related->question }}</p>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="min-w-0 space-y-4">
            <x-card title="Masih butuh bantuan?">
                @php
                    $slug = $faq->category?->slug;
                    $isFacility = in_array($slug, ['ruang', 'kerusakan'], true) || ! empty($faq->category?->redirect_url);
                @endphp

                @if ($isFacility)
                    <p class="text-sm text-ink-soft">
                        Topik ini ditangani langsung melalui modul Facility agar pemrosesan lebih cepat tanpa tiket ganda.
                    </p>
                    <div class="mt-3 flex flex-col gap-2">
                        @if ($slug === 'ruang')
                            <x-button :href="$facilityBookingUrl" size="sm">
                                <x-icon name="door-open" class="h-4 w-4" />
                                Pinjam ruang
                            </x-button>
                        @elseif ($slug === 'kerusakan')
                            <x-button :href="$facilityDamageUrl" size="sm">
                                <x-icon name="circle-alert" class="h-4 w-4" />
                                Lapor kerusakan
                            </x-button>
                        @else
                            <x-button :href="$faq->category->redirect_url" size="sm">
                                {{ $faq->category->redirect_label ?: 'Buka Layanan Terkait' }}
                            </x-button>
                        @endif
                    </div>
                @else
                    <p class="text-sm text-ink-soft">
                        Jika panduan ini belum menyelesaikan kendala Anda, ajukan tiket langsung ke unit layanan terkait.
                    </p>
                    <div class="mt-3">
                        <x-button :href="route('portal.tickets.create', array_filter(['kategori' => $slug, 'judul' => \Illuminate\Support\Str::limit($faq->question, 80, '')]))"
                                  size="sm"
                                  class="w-full"
                                  wire:navigate>
                            Ajukan tiket topik ini
                        </x-button>
                    </div>
                @endif
            </x-card>

            @if ($faq->serviceUnit)
                <x-card title="Unit Pengampu">
                    <p class="text-sm font-semibold text-ink">{{ $faq->serviceUnit->name }}</p>
                    @if ($unitStatus)
                        <p class="mt-1 text-xs text-ink-soft">Status saat ini: {{ $unitStatus }}</p>
                    @endif
                    <p class="mt-2 text-xs text-ink-soft">
                        Jam operasional: {{ $faq->serviceUnit->operational_hours ?: 'Senin–Jumat, 08:00–16:00 WIB' }}
                    </p>
                    @if ($faq->serviceUnit->location)
                        <p class="mt-1 text-xs text-ink-soft">Lokasi: {{ $faq->serviceUnit->location }}</p>
                    @endif
                </x-card>
            @endif
        </aside>
    </div>
</div>
