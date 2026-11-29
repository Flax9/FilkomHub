{{--
    Layout bersama halaman yang butuh login (shell prototype revisi 3).
    Desktop: sidebar navy berisi menu per modul. Mobile (360 px): header + navigasi bawah.
    Menu berasal dari NavigationRegistry yang diisi ServiceProvider tiap modul.
--}}
@php
    $user = auth()->user();
    $menu = app(\App\Core\Services\NavigationRegistry::class)->for($user);
    $flatMenu = collect($menu)->flatten(1)->take(4);
    $inbox = app()->bound(\App\Core\Contracts\NotificationInbox::class)
        ? app(\App\Core\Contracts\NotificationInbox::class)
        : null;
    $unread = $inbox?->unreadCount($user->id) ?? 0;
    $firstName = \Illuminate\Support\Str::before($user->name, ' ');
@endphp
<!doctype html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>
<body class="min-h-screen">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-[80] focus:m-2 focus:rounded-ctl focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>
<div class="ub-watermark" aria-hidden="true"></div>

<div class="relative z-[1] min-h-screen lg:flex lg:gap-5 lg:p-4">
    <aside class="relative hidden w-64 shrink-0 flex-col overflow-hidden rounded-card bg-brand-800 text-white lg:sticky lg:top-4 lg:flex lg:h-[calc(100vh-2rem)]" aria-label="Navigasi utama">
        <x-sulur class="sulur-sidebar absolute bottom-0 left-0 h-80 w-full text-white" :opacity="0.26" />
        {{-- Nama aksesibel memuat teks yang terlihat (WCAG 2.5.3, DEF-06). --}}
        <a href="{{ route('home') }}" class="relative flex items-center gap-3 px-5 pb-4 pt-6">
            <span class="grid h-10 w-10 place-items-center rounded-ctl bg-white font-display text-base font-extrabold text-brand-800">FH</span>
            <span class="leading-tight">
                <span class="block font-display text-lg font-bold">FilkomHub</span>
                <span class="block text-xs text-white/70">Fakultas Ilmu Komputer UB</span>
            </span>
            <span class="sr-only">, ke halaman awal</span>
        </a>
        <nav class="relative flex-1 overflow-y-auto px-3 pb-6">
            @foreach ($menu as $group => $items)
                <p class="px-3 pb-1 pt-4 text-sm font-medium text-white/70">{{ $group }}</p>
                <div class="flex flex-col gap-0.5">
                    @foreach ($items as $item)
                        @php($active = request()->routeIs($item['active']))
                        <a href="{{ route($item['route']) }}" wire:navigate
                           @class([
                               'flex min-h-11 items-center gap-3 rounded-ctl px-3 py-2 text-sm',
                               'bg-white font-bold text-brand-800' => $active,
                               'font-medium text-white/85 hover:bg-white/10 hover:text-white' => ! $active,
                           ])
                           @if ($active) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" class="h-5 w-5" />
                            <span class="flex-1">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="app-header sticky z-40 bg-canvas/95 backdrop-blur lg:static lg:bg-transparent">
            <div class="gutter flex h-16 items-center gap-3 lg:px-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2 lg:hidden">
                    <span class="grid h-9 w-9 place-items-center rounded-ctl bg-brand-800 font-display text-sm font-extrabold text-white">FH</span>
                    <span class="font-display text-lg font-bold text-brand-800">FilkomHub</span>
                    <span class="sr-only">, ke halaman awal</span>
                </a>
                <div class="ml-auto flex items-center gap-1">
                    <a href="{{ route('portal.dashboard') }}" wire:navigate class="relative rounded-ctl p-2 text-brand-800 hover:bg-white"
                       aria-label="Notifikasi, {{ $unread }} belum dibaca">
                        <x-icon name="bell" class="h-5 w-5" />
                        @if ($unread > 0)
                            <span class="tabular absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-warn-solid px-1 text-[11px] font-bold text-brand-900 ring-2 ring-canvas">{{ $unread }}</span>
                        @endif
                    </a>
                    <details class="relative" id="profile-menu">
                        <summary class="flex items-center gap-2 rounded-ctl p-1.5 hover:bg-white" data-menu="profil">
                            <span class="hidden text-right leading-tight sm:block">
                                <span class="block text-sm font-bold text-brand-800">Halo, {{ $firstName }}</span>
                                <span class="block text-xs text-ink-soft">{{ $user->roleLabel() }}</span>
                            </span>
                            <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-800 text-sm font-bold text-white">{{ mb_substr($firstName, 0, 1) }}</span>
                            <span class="sr-only">Menu profil</span>
                        </summary>
                        <div class="absolute right-0 mt-2 w-72 rounded-card bg-white p-2 text-ink shadow-pop ring-1 ring-line">
                            <div class="mb-1 border-b border-line px-3 py-2">
                                <p class="font-semibold">{{ $user->name }}</p>
                                <p class="mt-0.5 text-xs text-ink-soft"><x-kode>{{ $user->nim_nip }}</x-kode></p>
                                @if ($user->unitLabel())
                                    <p class="mt-1 text-xs text-ink-soft">{{ $user->roleLabel() }}, unit {{ $user->unitLabel() }}</p>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex min-h-10 w-full items-center gap-3 rounded-ctl px-3 py-2 text-left text-sm font-medium hover:bg-ground">
                                    <x-icon name="log-out" class="h-4 w-4 text-ink-soft" />Keluar
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            </div>
        </header>

        <main id="main" tabindex="-1" class="gutter min-w-0 flex-1 pb-8 pt-2 focus:outline-none lg:px-0">
            <div class="mx-auto max-w-6xl">{{ $slot }}</div>
        </main>

        <footer class="gutter pb-28 pt-2 text-sm text-ink-soft lg:px-0 lg:pb-2">
            <p class="mx-auto max-w-6xl">FilkomHub, Rekayasa Perangkat Lunak FILKOM UB. Data di lingkungan development adalah data contoh.</p>
        </footer>
    </div>
</div>

<nav class="bottom-nav fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white lg:hidden" aria-label="Navigasi bawah">
    <div class="gutter flex">
        @foreach ($flatMenu as $item)
            @php($active = request()->routeIs($item['active']))
            <a href="{{ route($item['route']) }}" wire:navigate
               @class([
                   'relative flex flex-1 flex-col items-center gap-0.5 border-t-[3px] pb-2 pt-1.5 text-[11px]',
                   'border-brand-800 font-bold text-brand-800' => $active,
                   'border-transparent font-medium text-ink-soft hover:text-ink' => ! $active,
               ])
               @if ($active) aria-current="page" @endif>
                <x-icon :name="$item['icon']" class="h-5 w-5" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>

@include('layouts.partials.toast')
</body>
</html>
