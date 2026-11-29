<div>
    @php
        $subtitle = $profile['role_group'] === 'Mahasiswa'
            ? "Pengumuman untuk {$profile['prodi']} angkatan {$profile['angkatan']} dan seluruh FILKOM."
            : 'Pengumuman resmi dan kabar terbaru Fakultas Ilmu Komputer UB.';
    @endphp

    <x-page-header :title="'Halo, '.$firstName" :subtitle="$subtitle">
        <x-slot:actions>
            @if ($unreadMandatoryCount > 0)
                <x-button href="#daftar-pengumuman" variant="primary" size="sm">
                    <x-icon name="circle-alert" class="h-4 w-4" />
                    {{ $unreadMandatoryCount }} pengumuman wajib belum dibaca
                </x-button>
            @endif
            @if ($canManageAnnouncements)
                <x-button :href="route('portal.manage.announcements')" variant="secondary" size="sm" wire:navigate>
                    Kelola pengumuman
                </x-button>
            @endif
        </x-slot:actions>
        <x-slot:figure>
            <p><b>{{ $unreadNotifications }}</b><span>notifikasi belum dibaca</span></p>
        </x-slot:figure>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-4">
            <x-card>
                <form wire:submit.prevent="$refresh" role="search" class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                    <div class="min-w-0">
                        <label for="portal-search" class="mb-1 block text-sm font-semibold text-ink">Cari pengumuman</label>
                        <input id="portal-search"
                               type="search"
                               wire:model.live.debounce.300ms="q"
                               placeholder="mis. UAS, UKT, seminar"
                               class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink placeholder:text-ink-mute focus:border-brand-600 focus:outline-none">
                    </div>
                    <div class="flex items-end gap-2">
                        <x-button type="submit" size="md">Cari</x-button>
                        <x-button type="button" variant="secondary" size="md" wire:click="toggleFilters" :aria-expanded="$showFilters ? 'true' : 'false'">
                            Filter
                        </x-button>
                    </div>

                    @if ($showFilters || $category !== '' || $dateFrom !== '' || $dateTo !== '')
                        <div class="grid gap-3 border-t border-line pt-3 sm:col-span-2 sm:grid-cols-3">
                            <div>
                                <label for="filter-cat" class="mb-1 block text-sm font-semibold text-ink">Kategori</label>
                                <select id="filter-cat" wire:model.live="category" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                                    <option value="">Semua kategori</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat }}">{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="filter-from" class="mb-1 block text-sm font-semibold text-ink">Dari tanggal</label>
                                <input id="filter-from" type="date" wire:model.live="dateFrom" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            </div>
                            <div>
                                <label for="filter-to" class="mb-1 block text-sm font-semibold text-ink">Sampai tanggal</label>
                                <input id="filter-to" type="date" wire:model.live="dateTo" class="min-h-11 w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink">
                            </div>
                        </div>
                    @endif
                </form>
            </x-card>

            @if ($hasActiveFilter)
                <div class="flex items-center justify-between gap-2 text-sm">
                    <span class="text-ink-soft">{{ $announcements->count() }} pengumuman ditemukan</span>
                    <button type="button" wire:click="resetFilters" class="font-semibold text-brand-700 hover:underline">
                        Hapus pencarian
                    </button>
                </div>
            @endif

            <div id="daftar-pengumuman" class="space-y-3">
                @forelse ($announcements as $announcement)
                    @php
                        $isRead = (bool) $announcement->getAttribute('is_read_by_user');
                        $isHot = $announcement->is_mandatory && ! $isRead;
                    @endphp
                    <a href="{{ route('portal.announcements.show', $announcement) }}"
                       wire:navigate
                       class="block rounded-card bg-white p-4 transition hover:ring-brand-500 {{ $isHot ? 'ring-2 ring-warn-solid' : 'ring-1 ring-line' }}">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($announcement->is_mandatory)
                                <x-tag tone="warn" icon="circle-alert">Wajib dibaca</x-tag>
                            @endif
                            <x-tag tone="idle">{{ $announcement->category }}</x-tag>
                            @if (! $isRead)
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700">
                                    <span class="h-2 w-2 rounded-full bg-brand-600" aria-hidden="true"></span>
                                    Belum dibaca
                                </span>
                            @endif
                        </div>
                        <h2 class="mt-2 font-display text-[17px] font-bold {{ $isRead ? 'text-ink-soft' : 'text-ink' }}">
                            {{ $announcement->title }}
                        </h2>
                        <p class="mt-1 line-clamp-2 text-sm text-ink-soft">{{ $announcement->body }}</p>
                        <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-mute">
                            <span>{{ $announcement->publisher?->displayName() ?? 'Portal FILKOM' }}</span>
                            <span>{{ $announcement->published_at?->diffForHumans() }}</span>
                            @if ($announcement->attachment_name)
                                <span>Lampiran: {{ $announcement->attachment_name }}</span>
                            @endif
                        </p>
                    </a>
                @empty
                    <x-card>
                        <x-empty-state icon="inbox" :title="$hasActiveFilter ? 'Tidak ada pengumuman yang cocok' : 'Belum ada pengumuman'">
                            {{ $hasActiveFilter
                                ? 'Coba kata kunci lain atau hapus filter kategori dan tanggal.'
                                : 'Pengumuman untuk prodi dan angkatan Anda akan tampil di sini.' }}
                        </x-empty-state>
                    </x-card>
                @endforelse
            </div>
        </div>

        <aside class="min-w-0 space-y-5">
            <x-card title="Notifikasi terbaru">
                <x-slot:right>
                    <a href="{{ route('portal.notifications') }}" wire:navigate class="text-sm font-semibold text-brand-700 hover:underline">
                        Semua
                    </a>
                </x-slot:right>

                @forelse ($notifications as $notification)
                    <article class="flex items-start gap-2.5 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0">
                        <x-tag :tone="$notification->source_module === 'facility' ? 'info' : 'idle'">
                            {{ ucfirst($notification->source_module) }}
                        </x-tag>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <h3 class="font-sans text-sm font-semibold text-ink">{{ $notification->title }}</h3>
                                @if ($notification->level === 'Penting')
                                    <x-tag tone="bad" icon="circle-alert">Penting</x-tag>
                                @endif
                            </div>
                            <p class="line-clamp-2 text-xs text-ink-soft">{{ $notification->message }}</p>
                            <p class="mt-1 text-xs text-ink-mute">{{ $notification->created_at?->diffForHumans() }}</p>
                        </div>
                    </article>
                @empty
                    <x-empty-state icon="bell" title="Belum ada notifikasi">
                        Notifikasi dari Portal, Fasilitas, dan Akademik akan muncul di sini.
                    </x-empty-state>
                @endforelse

                <div class="mt-3 border-t border-line pt-3 text-xs text-ink-soft">
                    <a href="{{ route('portal.preferences') }}" wire:navigate class="font-semibold text-brand-700 hover:underline">
                        Atur preferensi notifikasi
                    </a>
                </div>
            </x-card>

            <x-card title="Kegiatan terdekat">
                <x-slot:right>
                    <a href="{{ route('portal.calendar') }}" wire:navigate class="text-sm font-semibold text-brand-700 hover:underline">
                        Kalender
                    </a>
                </x-slot:right>
                @forelse ($upcomingEvents as $event)
                    <div class="flex gap-3 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0">
                        <div class="w-12 shrink-0 rounded-ctl bg-brand-50 py-1 text-center">
                            <p class="text-[11px] font-semibold text-brand-700">{{ $event->starts_at?->translatedFormat('M') }}</p>
                            <p class="font-display text-lg font-bold leading-none text-brand-800">{{ $event->starts_at?->format('d') }}</p>
                        </div>
                        <div class="min-w-0 text-sm">
                            <p class="font-semibold text-ink">{{ $event->title }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-soft">
                                <span class="inline-flex items-center gap-1">
                                    <x-icon name="clock" class="h-3.5 w-3.5 shrink-0" />
                                    {{ $event->starts_at?->format('H.i') }} WIB
                                </span>
                                @if ($event->location)
                                    <span class="inline-flex items-center gap-1">
                                        <x-icon name="building-2" class="h-3.5 w-3.5 shrink-0" />
                                        {{ $event->location }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-ink-soft">Belum ada kegiatan terjadwal dalam waktu dekat.</p>
                @endforelse
            </x-card>

            <x-card title="Ringkasan helpdesk">
                <p class="text-sm text-ink-soft">
                    Tiket Anda tercatat: <b class="tabular text-ink">{{ $ticketCount }}</b> tiket.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-button :href="route('portal.help')" variant="secondary" size="sm" wire:navigate>Buka bantuan</x-button>
                    <x-button :href="route('portal.tickets.index')" variant="ghost" size="sm" wire:navigate>Lihat tiket</x-button>
                </div>
            </x-card>
        </aside>
    </div>
</div>
