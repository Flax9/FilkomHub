@extends('layouts.guest')

@section('title', 'SSO UB (dummy)')

@section('content')
<main class="gutter min-h-screen bg-canvas py-10">
    <div class="mx-auto w-full max-w-xl">
        <div class="flex items-center gap-3">
            <span class="ub-mark" aria-hidden="true"></span>
            <p class="text-sm font-medium leading-snug text-ink-soft">SSO Universitas Brawijaya<br>Simulasi untuk development</p>
        </div>
        <h1 class="band-title mt-6 text-ink">Pilih akun demo</h1>
        <p class="mt-2 text-ink-soft">Tidak ada kata sandi. Nama dan NIM/NIP berikut adalah data sintetis.</p>

        @if ($users->isEmpty())
            <x-card class="mt-6">
                <x-empty-state icon="users" title="Belum ada akun demo">
                    Jalankan <code class="kode">php artisan db:seed</code> lalu muat ulang halaman ini.
                </x-empty-state>
            </x-card>
        @else
            <ul class="mt-6 flex flex-col gap-3">
                @foreach ($users as $user)
                    <li>
                        <form method="POST" action="{{ route('sso.callback') }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $user->id }}">
                            <button type="submit" class="flex w-full items-center gap-4 rounded-card bg-white p-4 text-left ring-1 ring-line hover:ring-brand-500">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-800 font-bold text-white">{{ mb_substr($user->name, 0, 1) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-ink">{{ $user->name }}</span>
                                    <span class="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink-soft">
                                        <x-kode>{{ $user->nim_nip }}</x-kode>
                                        <x-tag tone="info">{{ $user->roleLabel() }}</x-tag>
                                    </span>
                                </span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <a href="{{ route('login') }}" class="mt-6 inline-flex min-h-10 items-center text-sm font-semibold text-brand-700 hover:underline">Kembali ke halaman masuk</a>
    </div>
</main>
@endsection
