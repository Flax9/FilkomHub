{{--
    Application shell (Bagian F.2). Data dari view composer di AuthModuleServiceProvider:
    $me (Identity), $navGroups (menu sidebar per kelompok), $bottomNav (maks 4 item).
    $unreadCount diisi oleh composer modul Portal (pusat notifikasi).
    Pemakaian: <x-layouts.app title="Judul halaman"> ... </x-layouts.app>
--}}
@props(['title' => null])
@php
    $isActive = fn (\App\Shared\Navigation\NavItem $item) => request()->routeIs(...array_map(fn ($p) => $p.'*', $item->activePatterns()));
    $unreadCount = $unreadCount ?? 0;
@endphp
<x-layouts.base :title="$title ?? null">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-[80] focus:m-2 focus:rounded focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>

    <header class="app-header sticky z-40 bg-brand-800 text-white">
        <div class="gutter flex h-14 items-center gap-3">
            <a href="{{ route('home') }}" class="flex min-h-11 shrink-0 items-center gap-2" aria-label="FilkomHub, ke halaman awal">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-white font-display text-sm font-extrabold text-brand-800">FH</span>
                <span class="hidden font-display text-lg font-bold sm:inline">FilkomHub</span>
                @env('local')
                    <span class="hidden rounded-label bg-white/10 px-2 py-0.5 text-xs font-medium text-white/90 md:inline">Development · data contoh</span>
                @endenv
            </a>
            @if (Route::has('portal.beranda'))
                <a href="{{ route('portal.beranda') }}#cari" class="hidden min-h-10 items-center gap-2 rounded-ctl px-3 text-sm font-medium text-white/90 ring-1 ring-white/25 hover:bg-white/10 active:bg-white/20 md:inline-flex">
                    <x-ui-icon name="search" class="h-4 w-4" />Cari pengumuman
                </a>
            @endif
            <div class="ml-auto flex items-center gap-1">
                <a href="{{ Route::has('portal.notifikasi') ? route('portal.notifikasi') : '#' }}" class="relative rounded-ctl p-2 hover:bg-white/10"
                    aria-label="Notifikasi, {{ $unreadCount }} belum dibaca">
                    <x-ui-icon name="bell" class="h-5 w-5" />
                    @if ($unreadCount > 0)
                        <span class="tabular absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-warn-solid px-1 text-[11px] font-bold text-brand-900 ring-2 ring-brand-800">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>
                <details class="relative" x-data @click.outside="$el.open = false">
                    <summary class="flex items-center gap-2 rounded-ctl p-1.5 hover:bg-white/10" aria-label="Menu profil">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-brand-200 text-sm font-bold text-brand-900">{{ mb_substr($me->shortName(), 0, 1) }}</span>
                        <span class="hidden text-left leading-tight lg:block">
                            <span class="block text-sm font-semibold">{{ $me->shortName() }}</span>
                            <span class="block text-xs text-white/80">{{ $me->primaryRoleLabel() }}</span>
                        </span>
                        <x-ui-icon name="chevron-down" class="hidden h-4 w-4 lg:block" />
                    </summary>
                    <div class="absolute right-0 mt-2 w-72 rounded-card bg-white p-2 text-ink shadow-pop ring-1 ring-line">
                        <div class="mb-1 border-b border-line px-3 py-2">
                            <p class="font-semibold">{{ $me->nama }}</p>
                            <p class="text-xs text-ink-soft"><x-kode>{{ $me->nimNip }}</x-kode> {{ $me->prodi }}</p>
                        </div>
                        @if (Route::has('portal.preferensi'))
                            <a href="{{ route('portal.preferensi') }}" class="flex w-full items-center gap-3 rounded-ctl px-3 py-2 text-left text-sm font-medium hover:bg-ground">
                                <x-ui-icon name="sliders-horizontal" class="h-4 w-4 text-ink-soft" />Preferensi notifikasi
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-3 rounded-ctl px-3 py-2 text-left text-sm font-medium hover:bg-ground">
                                <x-ui-icon name="log-out" class="h-4 w-4 text-ink-soft" />Keluar
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <div class="lg:flex">
        <nav class="hidden min-h-[calc(100vh-56px)] w-64 shrink-0 border-r border-line bg-white px-3 py-4 lg:block" aria-label="Navigasi utama">
            @foreach ($navGroups as $group => $items)
                <p class="px-3 pb-1 pt-4 text-sm font-medium text-ink-mute">{{ $group }}</p>
                <div class="flex flex-col gap-0.5">
                    @foreach ($items as $item)
                        @php($active = $isActive($item))
                        <a href="{{ route($item->route) }}" @if ($active) aria-current="page" @endif
                            @class([
                                'relative flex min-h-11 items-center gap-3 rounded-ctl px-3 py-2 text-sm',
                                'bg-brand-50 font-bold text-brand-800 before:absolute before:inset-y-2 before:left-0 before:w-1 before:rounded-r before:bg-brand-700' => $active,
                                'font-medium text-ink-soft hover:bg-ground hover:text-ink active:bg-brand-50' => ! $active,
                            ])>
                            <x-ui-icon :name="$item->icon" class="h-5 w-5" />{{ $item->label }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <main id="main" tabindex="-1" class="gutter min-w-0 flex-1 pb-8 pt-5 focus:outline-none lg:pt-7">
            <div class="mx-auto max-w-6xl">
                {{ $slot }}
            </div>
        </main>
    </div>

    <footer class="gutter border-t border-line bg-white pb-28 pt-4 text-sm text-ink-soft lg:ml-64 lg:pb-5">
        <p class="mx-auto max-w-6xl">FilkomHub, Rekayasa Perangkat Lunak FILKOM UB. Nama, nomor, dan angka di lingkungan development adalah data contoh.</p>
    </footer>

    {{-- Bottom navigation (< 1024 px): maksimal 4 item + Lainnya. Penanda aktif = garis atas + huruf tebal. --}}
    <nav class="bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white lg:hidden" aria-label="Navigasi bawah" x-data="{ more: false }">
        <div class="gutter flex">
            @foreach ($bottomNav as $item)
                @php($active = $isActive($item))
                <a href="{{ route($item->route) }}" @if ($active) aria-current="page" @endif
                    @class([
                        'flex flex-1 flex-col items-center gap-0.5 border-t-[3px] pb-2 pt-1.5 text-[11px]',
                        'border-brand-700 font-bold text-brand-800' => $active,
                        'border-transparent font-medium text-ink-soft hover:text-ink' => ! $active,
                    ])>
                    <x-ui-icon :name="$item->icon" class="h-5 w-5" /><span>{{ $item->label }}</span>
                </a>
            @endforeach
            <button type="button" @click="more = true" class="flex flex-1 flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-ink-soft">
                <x-ui-icon name="layout-grid" class="h-5 w-5" /><span>Lainnya</span>
            </button>
        </div>

        {{-- Menu "Lainnya" sebagai bottom sheet --}}
        <div x-show="more" x-cloak @keydown.escape.window="more = false"
            class="fixed inset-0 z-[70] flex items-end justify-center bg-brand-900/50" @click.self="more = false">
            <div role="dialog" aria-modal="true" aria-labelledby="more-title" class="max-h-[92vh] w-full overflow-y-auto rounded-t-2xl bg-white shadow-pop" x-trap.noscroll="more">
                <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                    <h2 id="more-title" class="font-display text-lg font-bold">Menu</h2>
                    <button type="button" @click="more = false" class="rounded-ctl p-1 text-ink-soft hover:bg-ground" aria-label="Tutup"><x-ui-icon name="x" /></button>
                </div>
                <div class="px-5 py-4">
                    @foreach ($navGroups as $group => $items)
                        <p class="pb-1 pt-2 text-sm font-medium text-ink-mute">{{ $group }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($items as $item)
                                <a href="{{ route($item->route) }}" class="flex items-center gap-2 rounded-ctl bg-ground px-3 py-3 text-sm font-semibold">
                                    <x-ui-icon :name="$item->icon" class="h-5 w-5 text-brand-700" />{{ $item->label }}
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </nav>
</x-layouts.base>
