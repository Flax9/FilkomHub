<div>
    <x-page-header title="Ruang" subtitle="Modul Fasilitas: cari dan booking ruang FILKOM.">
        <x-slot:actions>
            <x-button wire:click="sendTestNotification" wire:loading.attr="disabled">Kirim notifikasi uji</x-button>
        </x-slot:actions>
        <x-slot:figure>
            <p><b>{{ $rooms->count() }}</b><span>ruang aktif</span></p>
        </x-slot:figure>
    </x-page-header>

    <div class="grid gap-5 lg:grid-cols-2">
        <x-card title="Ruang (schema facility)">
            @forelse ($rooms as $room)
                <div class="flex items-center gap-3 border-b border-line py-3 first:pt-0 last:border-0 last:pb-0">
                    <span class="plate"><b>{{ $room->code }}</b><small>Lantai {{ $room->floor }}</small></span>
                    <div class="min-w-0">
                        <p class="font-semibold text-ink">{{ $room->name }}</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                            <span>{{ $room->building }}</span>
                            <span class="inline-flex items-center gap-1"><x-icon name="users" class="h-4 w-4" />{{ $room->capacity }} orang</span>
                        </p>
                    </div>
                </div>
            @empty
                <x-empty-state icon="door-open" title="Belum ada ruang">Jalankan seeder untuk mengisi ruang contoh.</x-empty-state>
            @endforelse
        </x-card>

        <x-card title="Jadwal kuliah hari ini">
            <p class="mb-3 text-sm text-ink-soft">Dari kontrak AcademicSystem (adapter dummy).</p>
            @forelse ($schedules as $schedule)
                <div class="flex items-start gap-3 border-b border-line py-3 last:border-0 last:pb-0">
                    <x-kode>{{ $schedule->roomCode }}</x-kode>
                    <div class="min-w-0">
                        <p class="font-semibold text-ink">{{ $schedule->courseName }}, kelas {{ $schedule->className }}</p>
                        <p class="tabular text-sm text-ink-soft">{{ $schedule->startsAt }}–{{ $schedule->endsAt }}</p>
                    </div>
                </div>
            @empty
                <x-empty-state icon="calendar-days" title="Tidak ada kuliah hari ini">Jadwal dummy hanya berisi Senin sampai Jumat.</x-empty-state>
            @endforelse
        </x-card>
    </div>
</div>
