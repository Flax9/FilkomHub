<div>
    <x-page-header title="Notifikasi" subtitle="Semua kabar dari Portal, Facility, dan Advisor di satu tempat.">
        <x-slot:actions>
            @if ($counts['unread'] > 0)
                <x-button type="button" variant="secondary" size="sm" wire:click="markAllRead">
                    <x-icon name="circle-check" class="h-4 w-4" />
                    Tandai semua dibaca
                </x-button>
            @endif
        </x-slot:actions>
        <x-slot:figure>
            <p><b>{{ $counts['unread'] }}</b><span>belum dibaca</span></p>
        </x-slot:figure>
    </x-page-header>

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="flex flex-wrap border-b border-line px-3" role="tablist" aria-label="Filter notifikasi">
            @foreach ([
                'semua' => 'Semua ('.$counts['all'].')',
                'belum' => 'Belum dibaca ('.$counts['unread'].')',
                'penting' => 'Penting ('.$counts['important'].')',
            ] as $key => $label)
                <button type="button"
                        role="tab"
                        aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        wire:click="setTab('{{ $key }}')"
                        class="min-h-11 border-b-2 px-4 py-2.5 text-sm font-semibold transition {{ $tab === $key ? 'border-brand-700 text-brand-700' : 'border-transparent text-ink-soft hover:text-ink' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($notifications->count() > 0)
            <ul class="divide-y divide-line">
                @foreach ($notifications as $notification)
                    @php
                        $isUnread = $notification->read_at === null;
                        $srcTone = match ($notification->source_module) {
                            'facility' => 'info',
                            'advisor' => 'brand',
                            default => 'idle',
                        };
                    @endphp
                    <li>
                        <button type="button"
                                wire:click="openNotification({{ $notification->id }})"
                                class="flex w-full items-start gap-3 p-4 text-left transition hover:bg-ground {{ $isUnread ? 'bg-brand-50/60' : '' }}">
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $isUnread ? 'bg-brand-600' : 'bg-transparent' }}" aria-hidden="true"></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <x-tag :tone="$srcTone">{{ ucfirst($notification->source_module) }}</x-tag>
                                    <x-tag :tone="$notification->level === 'Penting' ? 'bad' : 'info'">{{ $notification->level }}</x-tag>
                                    <span class="text-xs text-ink-mute">{{ $notification->created_at?->diffForHumans() }}</span>
                                    @if ($isUnread)
                                        <span class="sr-only">Belum dibaca</span>
                                    @endif
                                </span>
                                <span class="mt-1 block font-semibold {{ $isUnread ? 'text-ink' : 'text-ink-soft' }}">
                                    {{ $notification->title }}
                                </span>
                                <span class="block text-sm text-ink-soft">{{ $notification->message }}</span>
                            </span>
                            @if ($notification->url)
                                <span class="self-center text-sm font-semibold text-brand-700">&rarr;</span>
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>

            @if ($notifications->hasPages())
                <div class="border-t border-line px-4 py-3">
                    {{ $notifications->links() }}
                </div>
            @endif
        @else
            <x-empty-state icon="bell" title="Tidak ada notifikasi di sini">
                {{ $tab === 'belum' ? 'Semua notifikasi sudah dibaca.' : 'Notifikasi baru akan muncul di sini.' }}
            </x-empty-state>
        @endif
    </section>

    <p class="mt-3 text-sm text-ink-soft">
        Atur kanal email di
        <a href="{{ route('portal.preferences') }}" wire:navigate class="font-semibold text-brand-700 hover:underline">
            Preferensi notifikasi
        </a>. Notifikasi Penting selalu dikirim ke aplikasi dan email.
    </p>
</div>
