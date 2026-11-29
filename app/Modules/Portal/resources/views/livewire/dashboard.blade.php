<div>
    <x-page-header title="Beranda" subtitle="Modul Portal: pengumuman, pusat notifikasi, dan helpdesk.">
        <x-slot:figure>
            <p><b>{{ $ticketCount }}</b><span>tiket saya</span></p>
        </x-slot:figure>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <x-card title="Notifikasi terbaru">
            @forelse ($notifications as $notification)
                <article class="flex items-start gap-3 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0">
                    <x-tag :tone="$notification->source_module === 'facility' ? 'info' : 'idle'">{{ ucfirst($notification->source_module) }}</x-tag>
                    <div class="min-w-0 flex-1">
                        <h3 class="flex flex-wrap items-center gap-2 font-sans text-[15px] font-semibold text-ink">
                            {{ $notification->title }}
                            @if ($notification->level === 'Penting')
                                <x-tag tone="bad">Penting</x-tag>
                            @endif
                        </h3>
                        <p class="text-sm text-ink-soft">{{ $notification->message }}</p>
                        <p class="mt-1 text-xs text-ink-mute">{{ $notification->created_at?->diffForHumans() }}</p>
                    </div>
                </article>
            @empty
                <x-empty-state icon="bell" title="Belum ada notifikasi">
                    Notifikasi dari Fasilitas dan Akademik akan muncul di sini.
                </x-empty-state>
            @endforelse
        </x-card>

        <x-card title="Status fondasi">
            <p class="text-sm text-ink-soft">Halaman ini placeholder. Tim POR mengganti isinya dengan beranda pengumuman.</p>
            <dl class="mt-3 flex flex-col gap-2 text-sm">
                <div><dt class="font-medium text-ink-mute">Schema</dt><dd><x-kode>portal</x-kode></dd></div>
                <div><dt class="font-medium text-ink-mute">Mendengarkan</dt><dd>NotificationRequested, EscalationTicketRequested</dd></div>
            </dl>
        </x-card>
    </div>
</div>
