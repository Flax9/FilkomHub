<x-layouts.guest title="Masuk">
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="gutter flex flex-col justify-center bg-brand-800 py-10 text-white">
            <div class="mx-auto w-full max-w-md">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-white font-display text-lg font-extrabold text-brand-800">FH</span>
                    <span class="font-display text-2xl font-bold">FilkomHub</span>
                </div>
                <p class="mt-8 font-display text-3xl font-extrabold leading-tight sm:text-4xl">Satu pintu untuk pengumuman, ruang, dan studi di FILKOM.</p>
                <ul class="mt-6 space-y-3 text-white/90">
                    <li class="flex gap-3"><x-ui-icon name="megaphone" class="mt-0.5 h-5 w-5 text-brand-200" /><span><b class="text-white">Portal</b>: pengumuman sesuai prodi, notifikasi terpadu, helpdesk tiket</span></li>
                    <li class="flex gap-3"><x-ui-icon name="door-open" class="mt-0.5 h-5 w-5 text-brand-200" /><span><b class="text-white">Facility</b>: cek ruang kosong dan booking dalam 3 langkah</span></li>
                    <li class="flex gap-3"><x-ui-icon name="graduation-cap" class="mt-0.5 h-5 w-5 text-brand-200" /><span><b class="text-white">Advisor</b>: kemajuan studi, validasi rencana studi, rekomendasi</span></li>
                </ul>
            </div>
        </div>
        <main class="gutter flex flex-col justify-center bg-white py-10">
            <div class="mx-auto w-full max-w-sm">
                <h1 class="font-display text-2xl font-bold">Masuk</h1>
                <p class="mt-1 text-ink-soft">Gunakan akun SSO Universitas Brawijaya. FilkomHub tidak menyimpan kata sandi Anda.</p>

                @if (session('sso_error'))
                    <x-banner class="mt-5" tone="bad" icon="server-crash" title="Tidak dapat masuk">{{ session('sso_error') }}</x-banner>
                @endif

                <form method="POST" action="{{ route('auth.sso.redirect') }}" class="mt-6">
                    @csrf
                    <x-button type="submit" class="w-full py-3">Masuk dengan SSO UB</x-button>
                </form>
                <p class="mt-4 text-sm text-ink-soft">Butuh bantuan masuk? Hubungi PSIK FILKOM di Gedung F lantai 1.</p>

                @if (config('filkomhub.integrations.sso_provider') === 'dummy')
                    <div class="mt-8 rounded-card bg-ground p-4 text-sm">
                        <p class="flex items-center gap-2 font-semibold"><x-ui-icon name="flask-conical" class="h-4 w-4" />Mode development</p>
                        <p class="mt-1 text-ink-soft">SSO UB di lingkungan ini adalah dummy. Setelah menekan tombol, pilih akun demo.</p>
                    </div>
                @endif
            </div>
        </main>
    </div>
</x-layouts.guest>
