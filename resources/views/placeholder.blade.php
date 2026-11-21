{{--
    Halaman sementara untuk layar yang sudah punya rute, menu, dan RBAC, tetapi fiturnya
    belum diimplementasikan. Dipakai lewat Route::view('/x', 'placeholder', [...]).
    Variabel: $title, $sub, $refs (FR/UC/SCR dari dokumen Tahap 4), $module.
--}}
<x-layouts.app :title="$title">
    <x-page-header :title="$title" :sub="$sub ?? null" />
    <x-card>
        <x-empty-state icon="construction" title="Layar ini sedang dikembangkan"
            text="Rute, menu, dan hak akses sudah aktif. Isi layar dikerjakan pada iterasi fitur modul {{ $module }} sesuai rancangan Tahap 4.">
            @if (! empty($refs))
                <p class="text-xs text-ink-mute">Rujukan: {{ $refs }}</p>
            @endif
        </x-empty-state>
    </x-card>
</x-layouts.app>
