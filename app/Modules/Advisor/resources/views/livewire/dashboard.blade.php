<div>
    <x-page-header title="Dasbor studi" subtitle="Modul Akademik: kemajuan studi, rencana studi, dan eskalasi.">
        @if ($isStudent)
            <x-slot:actions>
                <x-button wire:click="sendTestEscalation" wire:loading.attr="disabled">Kirim eskalasi uji</x-button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-card title="Status fondasi">
        <p class="text-sm text-ink-soft">Halaman ini placeholder. Tim ADV mengganti isinya dengan dasbor kemajuan studi.</p>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
            <div><dt class="font-medium text-ink-mute">Schema</dt><dd><x-kode>advisor</x-kode></dd></div>
            <div><dt class="font-medium text-ink-mute">Mengirim</dt><dd>EscalationTicketRequested, NotificationRequested</dd></div>
            <div><dt class="font-medium text-ink-mute">Peran</dt><dd>Mahasiswa, Dosen</dd></div>
        </dl>
    </x-card>
</div>
