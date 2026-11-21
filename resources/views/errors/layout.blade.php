{{-- Kerangka halaman galat. Tidak bergantung pada sesi, jadi aman untuk tamu maupun pengguna login. --}}
<x-layouts.guest :title="$title">
    <main class="gutter grid min-h-screen place-items-center py-10">
        <div class="w-full max-w-lg">
            <a href="{{ route('home') }}" class="mb-6 flex items-center justify-center gap-2" aria-label="FilkomHub">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-brand-800 font-display text-sm font-extrabold text-white">FH</span>
                <span class="font-display text-lg font-bold">FilkomHub</span>
            </a>
            <x-card>
                <div class="flex flex-col items-center gap-2 px-6 py-10 text-center">
                    <div class="grid h-12 w-12 place-items-center rounded-full bg-brand-50 text-brand-700"><x-ui-icon :name="$icon" class="h-6 w-6" /></div>
                    <h1 class="mt-1 font-display text-xl font-bold">{{ $heading }}</h1>
                    <p class="max-w-sm text-sm text-ink-soft">{{ $text }}</p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2">
                        <x-button :href="$actionHref ?? route('home')">{{ $actionLabel ?? 'Ke halaman awal' }}</x-button>
                    </div>
                </div>
            </x-card>
            <p class="mt-3 text-center text-xs text-ink-mute">Kode {{ $code }}</p>
        </div>
    </main>
</x-layouts.guest>
