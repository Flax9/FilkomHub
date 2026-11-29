<div>
    <x-page-header title="Preferensi notifikasi" subtitle="Atur kanal penerimaan per kategori. Notifikasi di aplikasi selalu aktif; email bisa dimatikan." />

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="scroll-x">
            <table class="w-full min-w-[480px] text-sm">
                <thead class="bg-ground text-sm font-semibold text-ink-soft">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Kategori</th>
                        <th class="px-4 py-2.5 text-center">Aplikasi</th>
                        <th class="px-4 py-2.5 text-center">Email</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-t border-line">
                            <th scope="row" class="px-4 py-3 text-left font-medium text-ink">
                                {{ $row['category'] }}
                                @if ($row['hint'])
                                    <span class="block text-xs font-normal text-ink-mute">{{ $row['hint'] }}</span>
                                @endif
                            </th>
                            @if ($row['locked'])
                                <td class="px-4 py-3 text-center text-sm text-ink-soft">
                                    <span class="inline-flex items-center gap-1"><x-icon name="circle-check" class="h-4 w-4 text-ok-fg" />Selalu aktif</span>
                                </td>
                                <td class="px-4 py-3 text-center text-sm text-ink-soft">
                                    <span class="inline-flex items-center gap-1"><x-icon name="circle-check" class="h-4 w-4 text-ok-fg" />Selalu aktif</span>
                                </td>
                            @else
                                <td class="px-4 py-3 text-center">
                                    <input type="checkbox"
                                           checked
                                           disabled
                                           aria-label="{{ $row['category'] }}, aplikasi selalu aktif"
                                           class="h-5 w-5 rounded border-line text-brand-700">
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <input type="checkbox"
                                           aria-label="{{ $row['category'] }}, email"
                                           @checked($row['email'])
                                           wire:click="toggleEmail('{{ $row['category'] }}', $event.target.checked)"
                                           class="h-5 w-5 rounded border-line text-brand-700">
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <p class="mt-3 flex items-center gap-2 text-sm text-ink-soft">
        <x-icon name="info" class="h-4 w-4 text-brand-700" />
        <span>Perubahan tersimpan otomatis. Email yang gagal dikirim akan dicoba ulang hingga 3 kali.</span>
    </p>
</div>
