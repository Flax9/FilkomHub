{{-- Daftar mahasiswa bimbingan (SCR-23). Hanya mahasiswa bimbingan dosen yang masuk. --}}
<div>
    <x-page-header title="Mahasiswa bimbingan" subtitle="Pantau kemajuan studi dan tinjau rencana studi mahasiswa bimbingan Anda." />

    <x-card>
        @if ($rows->isEmpty())
            <x-empty-state icon="users" title="Belum ada mahasiswa bimbingan">
                Penugasan Dosen PA diatur oleh Staf Akademik.
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="border-b border-line text-ink-mute">
                        <tr>
                            <th scope="col" class="py-2 pr-3 font-medium">Mahasiswa</th>
                            <th scope="col" class="py-2 pr-3 font-medium">Semester</th>
                            <th scope="col" class="py-2 pr-3 font-medium">IPK</th>
                            <th scope="col" class="py-2 pr-3 font-medium">SKS lulus</th>
                            <th scope="col" class="py-2 pr-3 font-medium">Rencana studi</th>
                            <th scope="col" class="py-2 font-medium">Risiko (prediksi)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @php($tones = ['Draf' => 'idle', 'Diajukan' => 'info', 'Disetujui' => 'ok', 'Perlu revisi' => 'warn'])
                        @foreach ($rows as $row)
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <a href="{{ route('advisor.supervision.show', $row['student']->id) }}" class="font-semibold text-brand-700 hover:underline">{{ $row['student']->name }}</a>
                                    <div><x-kode>{{ $row['student']->nim_nip }}</x-kode></div>
                                    @if ($row['open_escalations'] > 0)
                                        <div class="mt-1"><x-tag tone="warn">Eskalasi menunggu jawaban: {{ $row['open_escalations'] }}</x-tag></div>
                                    @endif
                                    @if ($row['warnings']->isNotEmpty())
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            <x-tag tone="bad" icon="circle-alert">Early warning</x-tag>
                                            @foreach ($row['warnings'] as $warning)
                                                <span class="text-xs text-bad-fg">{{ $warning->label() }}@unless ($loop->last);@endunless</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3 tabular-nums">{{ $row['profile']?->current_semester ?? '–' }}</td>
                                <td class="py-2.5 pr-3 tabular-nums">{{ $row['profile'] ? number_format((float) $row['profile']->ipk, 2, ',', '.') : '–' }}</td>
                                <td class="py-2.5 pr-3 tabular-nums">{{ $row['profile']?->credits_passed ?? '–' }}</td>
                                <td class="py-2.5 pr-3">
                                    @if ($row['plan'])
                                        <x-tag :tone="$tones[$row['plan']->status] ?? 'idle'">{{ $row['plan']->status }}</x-tag>
                                    @else
                                        <span class="text-ink-mute">Belum ada</span>
                                    @endif
                                </td>
                                <td class="py-2.5">
                                    @if ($row['risk'])
                                        <x-tag :tone="$row['risk']->tone()">{{ $row['risk']->label() }}</x-tag>
                                        @unless ($row['risk']->isAi())
                                            <span class="block text-xs text-ink-mute">berbasis aturan</span>
                                        @endunless
                                    @else
                                        <span class="text-ink-mute">Belum ada</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</div>
