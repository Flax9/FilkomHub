<x-layouts.app title="Notifikasi">
    <x-page-header title="Notifikasi" sub="Semua pemberitahuan dari Portal, Facility, dan Advisor di satu tempat.">
        @if ($notifications->contains(fn ($n) => $n->read_at === null))
            <x-slot:actions>
                <form method="POST" action="{{ route('portal.notifikasi.baca-semua') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">Tandai semua dibaca</x-button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-card>
        @forelse ($notifications as $n)
            <a href="{{ route('portal.notifikasi.buka', $n->id) }}"
                @class(['flex gap-3 border-b border-line px-4 py-3 last:border-b-0 hover:bg-ground', 'bg-brand-50/50' => ! $n->read_at])>
                <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-transparent' : 'bg-brand-700' }}">
                    <span class="sr-only">{{ $n->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                        <x-tag :tone="['Portal' => 'brand', 'Facility' => 'info', 'Advisor' => 'idle'][$n->sumber]"
                            :icon="['Portal' => 'megaphone', 'Facility' => 'door-open', 'Advisor' => 'graduation-cap'][$n->sumber]">{{ $n->sumber }}</x-tag>
                        <x-badge kind="level" :status="$n->tingkat" />
                        <span class="text-xs text-ink-mute">{{ $n->created_at->translatedFormat('j M Y, H.i') }}</span>
                    </span>
                    <span @class(['mt-1 block', 'font-bold' => ! $n->read_at, 'font-medium' => $n->read_at])>{{ $n->judul }}</span>
                    <span class="block text-sm text-ink-soft">{{ $n->isi }}</span>
                </span>
            </a>
        @empty
            <x-empty-state icon="bell" title="Belum ada notifikasi"
                text="Pemberitahuan status booking, tiket, dan studi Anda akan muncul di sini." />
        @endforelse
    </x-card>

    <div class="mt-4">{{ $notifications->links() }}</div>
</x-layouts.app>
