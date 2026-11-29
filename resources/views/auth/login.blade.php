@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="grid min-h-screen lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
    <section class="batik-kisi gutter relative order-2 flex flex-col justify-center overflow-hidden bg-brand-800 py-12 text-white lg:order-1 lg:min-h-screen lg:px-14 xl:px-20" aria-label="Tentang FilkomHub">
        <div class="ub-figure-panel" aria-hidden="true"></div>
        <div class="relative w-full max-w-xl">
            <div class="hidden items-center gap-3 lg:flex">
                <span class="grid h-11 w-11 place-items-center rounded-card bg-white font-display text-lg font-extrabold text-brand-800">FH</span>
                <span class="font-display text-2xl font-bold">FilkomHub</span>
            </div>
            <h1 class="band-title text-[clamp(2.25rem,1.3rem+2.8vw,3.5rem)] lg:mt-10">Satu pintu untuk pengumuman, ruang, dan studi di FILKOM.</h1>

            {{-- "Hari ini di FILKOM": data publik tanpa login (prototipe revisi 3). Isi dari kontrak Core. --}}
            <h2 class="mt-10 font-sans text-base font-semibold text-white/85">Hari ini di FILKOM, {{ $now->locale('id')->translatedFormat('l, j F Y') }}</h2>
            <div class="scroll-x -mx-4 mt-3 px-4 lg:mx-0 lg:px-0" tabindex="0" role="region" aria-label="Ringkasan hari ini di FILKOM">
                <div class="grid min-w-[34rem] grid-cols-2 gap-3 lg:min-w-0">
                    <div class="col-span-2 rounded-card bg-white p-4 text-ink">
                        @if ($rooms?->roomCode)
                            <div class="flex items-start gap-3">
                                <span class="plate"><b>{{ $rooms->roomCode }}</b><small>Lantai {{ $rooms->roomFloor }}</small></span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-display text-lg font-bold leading-tight">{{ $rooms->roomName }}</p>
                                    <p class="mt-1 flex items-center gap-1 text-sm font-semibold text-ok-fg">
                                        <x-icon name="circle-check" class="h-4 w-4" />Kosong sekarang sampai {{ $rooms->freeUntil }}
                                    </p>
                                </div>
                            </div>
                            <x-dayline :segments="$rooms->segments" :code="$rooms->roomCode" :pick-start="$rooms->pickStart" :pick-end="$rooms->pickEnd" />
                        @elseif ($rooms)
                            <p class="font-display text-lg font-bold leading-tight">Belum ada ruang kosong saat ini</p>
                            <p class="mt-1 text-sm text-ink-soft">Semua ruang sedang dipakai, dirawat, atau di luar jam operasional. Coba cari jam lain setelah masuk.</p>
                        @else
                            <p class="font-display text-lg font-bold leading-tight">Ketersediaan ruang</p>
                            <p class="mt-1 text-sm text-ink-soft">Data ruang sedang tidak bisa dimuat. Anda tetap bisa masuk dan mencari ruang.</p>
                        @endif
                    </div>
                    <div class="rounded-card bg-white p-4 text-ink">
                        @if ($rooms)
                            <p class="band-figure"><b class="!text-brand-800">{{ $rooms->freeCount }}</b><span>ruang kosong</span></p>
                            <p class="mt-2 text-sm text-ink-soft">Pukul {{ $rooms->windowLabel }}, dari {{ $rooms->totalRooms }} ruang yang bisa dibooking</p>
                        @else
                            <p class="text-sm text-ink-soft">Jumlah ruang kosong belum tersedia.</p>
                        @endif
                    </div>
                    <div class="rounded-card bg-white p-4 text-ink">
                        @if ($nextEvent)
                            @php($days = (int) $now->startOfDay()->diffInDays($nextEvent->date->startOfDay()))
                            <p class="band-figure"><b class="!text-brand-800">{{ $days === 0 ? 'Hari ini' : $days }}</b>@if ($days > 0)<span>hari lagi</span>@endif</p>
                            <p class="mt-2 text-sm text-ink-soft"><b class="font-semibold text-ink">{{ $nextEvent->title }}</b>, {{ $nextEvent->place }}</p>
                        @else
                            <p class="text-sm text-ink-soft">Belum ada kegiatan terjadwal.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="gutter relative order-1 flex flex-col justify-center overflow-hidden bg-white py-12 lg:order-2" aria-labelledby="masuk-judul">
        <x-sulur-pojok class="absolute bottom-0 right-0 hidden aspect-[600/500] text-brand-800 lg:block lg:w-[min(64%,480px)] xl:w-[min(76%,600px)] 2xl:w-[min(92%,680px)]" />
        <div class="relative mx-auto w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="grid h-10 w-10 place-items-center rounded-card bg-brand-800 font-display text-base font-extrabold text-white">FH</span>
                <span class="font-display text-xl font-bold text-brand-800">FilkomHub</span>
            </div>
            <p class="border-l-4 border-warn-solid pl-3 text-sm font-medium leading-snug text-ink-soft">Universitas Brawijaya<br>Fakultas Ilmu Komputer</p>
            <h2 id="masuk-judul" class="band-title mt-8 text-ink">Masuk ke FilkomHub</h2>
            <p class="mt-3 text-ink-soft">Pakai akun SSO Universitas Brawijaya. FilkomHub tidak menyimpan kata sandi Anda.</p>

            @if ($ssoDown)
                <x-banner tone="bad" icon="server-crash" title="Layanan SSO UB sedang tidak tersedia" class="mt-5">
                    Coba lagi beberapa menit lagi. Data Anda di FilkomHub tidak terpengaruh.
                </x-banner>
            @endif

            @error('sso')
                <x-banner tone="bad" icon="circle-alert" title="Belum bisa masuk" class="mt-5">{{ $message }}</x-banner>
            @enderror

            <a href="{{ route('sso.redirect') }}"
               class="mt-7 flex min-h-12 w-full items-center justify-center rounded-ctl bg-warn-solid px-4 py-3 text-base font-bold text-brand-900 hover:bg-[#f5a04a] active:bg-warn-ring">Masuk dengan SSO UB</a>
            <p class="mt-4 text-sm text-ink-soft">Butuh bantuan masuk? Hubungi PSIK FILKOM di Gedung F lantai 1, atau ajukan tiket <b class="font-semibold text-ink">Reset akun SSO</b> setelah masuk.</p>

            @if ($isDummy)
                <div class="mt-12 border-t border-line pt-4 text-sm text-ink-soft">
                    <p class="flex items-start gap-2">
                        <x-icon name="flask-conical" class="mt-0.5 h-4 w-4" />
                        <span>Mode development: SSO di sini dummy. Setelah menekan tombol, pilih akun demo.</span>
                    </p>
                    <div class="mt-1 flex flex-wrap gap-x-5 pl-6">
                        <form method="POST" action="{{ route('sso.simulate-down') }}">
                            @csrf
                            <button type="submit" class="min-h-10 font-semibold text-brand-700 hover:underline">{{ $ssoDown ? 'Pulihkan SSO' : 'Simulasikan SSO down' }}</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
