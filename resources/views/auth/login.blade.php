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
            <p class="band-title text-[clamp(2.25rem,1.3rem+2.8vw,3.5rem)] lg:mt-10">Satu pintu untuk pengumuman, ruang, dan studi di FILKOM.</p>
            <dl class="mt-10 grid gap-3 sm:grid-cols-3">
                @foreach ([['Portal', 'Pengumuman, notifikasi, helpdesk'], ['Fasilitas', 'Cari dan booking ruang'], ['Akademik', 'Dasbor dan rencana studi']] as [$name, $desc])
                    <div class="rounded-card bg-white/10 p-4 ring-1 ring-white/15">
                        <dt class="font-display text-lg font-bold">{{ $name }}</dt>
                        <dd class="mt-1 text-sm text-white/85">{{ $desc }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="gutter relative order-1 flex flex-col justify-center overflow-hidden bg-white py-12 lg:order-2" aria-labelledby="masuk-judul">
        <x-sulur class="absolute -bottom-6 right-0 hidden h-[26rem] w-80 text-brand-800 lg:block" :opacity="0.22" />
        <div class="relative mx-auto w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="grid h-10 w-10 place-items-center rounded-card bg-brand-800 font-display text-base font-extrabold text-white">FH</span>
                <span class="font-display text-xl font-bold text-brand-800">FilkomHub</span>
            </div>
            <p class="border-l-4 border-warn-solid pl-3 text-sm font-medium leading-snug text-ink-soft">Universitas Brawijaya<br>Fakultas Ilmu Komputer</p>
            <h1 id="masuk-judul" class="band-title mt-8 text-ink">Masuk ke FilkomHub</h1>
            <p class="mt-3 text-ink-soft">Pakai akun SSO Universitas Brawijaya. FilkomHub tidak menyimpan kata sandi Anda.</p>

            @error('sso')
                <div class="mt-5 flex items-start gap-3 rounded-card bg-bad-bg p-4 text-sm text-bad-fg ring-1 ring-bad-line" role="alert">
                    <x-icon name="circle-alert" class="mt-0.5 h-5 w-5" />
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <a href="{{ route('sso.redirect') }}"
               class="mt-7 flex min-h-12 w-full items-center justify-center rounded-ctl bg-warn-solid px-4 py-3 text-base font-bold text-brand-900 hover:bg-[#f5a04a] active:bg-warn-ring">Masuk dengan SSO UB</a>
            <p class="mt-4 text-sm text-ink-soft">Butuh bantuan masuk? Hubungi PSIK FILKOM di Gedung F lantai 1.</p>

            @if (config('filkomhub.sso_driver') === 'dummy')
                <p class="mt-12 flex items-start gap-2 border-t border-line pt-4 text-sm text-ink-soft">
                    <x-icon name="flask-conical" class="mt-0.5 h-4 w-4" />
                    <span>Mode development: SSO di sini dummy. Setelah menekan tombol, pilih akun demo.</span>
                </p>
            @endif
        </div>
    </section>
</div>
@endsection
