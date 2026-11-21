{{-- State galat dengan aksi "Coba lagi" (F.3). --}}
@props(['retryHref' => null])
<x-empty-state icon="cloud-off" title="Data belum bisa dimuat"
    text="Server tidak merespons. Periksa koneksi, lalu coba lagi. Data Anda yang tersimpan tidak terpengaruh.">
    <x-button variant="secondary" :href="$retryHref ?? url()->current()">Coba lagi</x-button>
</x-empty-state>
