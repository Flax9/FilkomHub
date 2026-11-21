<x-layouts.guest title="SSO UB (dummy)">
    <main class="gutter mx-auto max-w-2xl py-10">
        <x-page-header title="SSO UB (dummy): pilih akun demo"
            sub="Pada sistem nyata, identitas dan peran dikirim oleh SSO UB. Pilih satu akun untuk melihat menu sesuai perannya." />
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($accounts as $account)
                <a href="{{ $account['url'] }}" class="flex items-start gap-3 rounded-card bg-white p-3 text-left ring-1 ring-line hover:bg-brand-50 hover:ring-brand-500">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-100 font-bold text-brand-800">{{ mb_substr($account['nama'], 0, 1) }}</span>
                    <span class="min-w-0">
                        <span class="block font-semibold">{{ $account['persona'] }}</span>
                        <span class="block truncate text-sm text-ink-soft">{{ $account['nama'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
        <p class="mt-6 text-sm text-ink-soft"><a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline">Batal, kembali ke halaman masuk</a></p>
    </main>
</x-layouts.guest>
