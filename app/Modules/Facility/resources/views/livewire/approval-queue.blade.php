@use('App\Modules\Facility\Models\Booking')
@use('App\Modules\Facility\Services\BookingRuleChecker')
@use('App\Modules\Facility\Services\TimeSlot')
@php
    $unitLabel = $admin->unitLabel();
    $count = $queue->count();
    $subtitle = $unitLabel === null
        ? 'Akun Anda belum terhubung ke unit pengelola ruang. Hubungi admin sistem.'
        : "Unit {$unitLabel}: ".($count ? "{$count} pengajuan menunggu".($soon ? ", {$soon} di antaranya mulai dalam 3 hari" : '').'. Terurut dari waktu mulai terdekat; pengajuan yang bentrok dikelompokkan.' : 'tidak ada pengajuan menunggu.')
            .' Hanya ruang milik unit Anda yang tampil.';
    $ctl = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-slate-500 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg';
@endphp

<div>
    <x-page-header title="Persetujuan booking" :subtitle="$subtitle" />

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="flex gap-1 overflow-x-auto border-b border-line px-2" role="tablist" aria-label="Persetujuan booking">
            @foreach (['antrean' => "Antrean ({$count})", 'riwayat' => 'Riwayat keputusan'] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')"
                        @class([
                            'min-h-11 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-semibold',
                            'border-brand-700 text-brand-700' => $tab === $key,
                            'border-transparent text-ink-soft hover:text-ink' => $tab !== $key,
                        ])>{{ $label }}</button>
            @endforeach
        </div>

        @if ($tab === 'antrean')
            @if ($queue->isEmpty())
                <x-empty-state icon="inbox" title="Antrean kosong">Semua pengajuan sudah diputuskan. Pengajuan baru akan muncul di sini.</x-empty-state>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($queue as ['booking' => $booking, 'clash' => $clash, 'priority' => $priority])
                        @php
                            $room = $booking->room;
                            $rule = $room->rule;
                            $academic = $booking->activity_type === Booking::ACTIVITY_AKADEMIK;
                        @endphp
                        <li class="p-4" wire:key="q-{{ $booking->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($academic)
                                            <x-tag tone="brand" icon="graduation-cap">Akademik</x-tag>
                                        @else
                                            <x-tag tone="idle">Non-akademik</x-tag>
                                        @endif
                                        @if ($priority)
                                            <x-tag tone="ok">Prioritas: akademik</x-tag>
                                        @endif
                                        @if ($clash)
                                            <x-tag tone="warn" icon="circle-alert">Bentrok dengan pengajuan lain</x-tag>
                                        @endif
                                        @if (in_array($booking->user_id, $organizationIds, true))
                                            <x-tag tone="idle" icon="users">Organisasi</x-tag>
                                        @endif
                                    </div>
                                    <p class="mt-2 break-words font-semibold text-ink">{{ $booking->title }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                                        <span class="inline-flex items-center gap-1.5"><x-kode>{{ $room->code }}</x-kode>{{ $room->name }}</span>
                                        <span class="inline-flex items-center gap-1"><x-icon name="calendar-days" class="h-4 w-4" />{{ $booking->scheduleLabel() }}</span>
                                        <span class="inline-flex items-center gap-1"><x-icon name="users" class="h-4 w-4" />{{ $booking->participants }} peserta (kapasitas {{ $room->capacity }})</span>
                                    </p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                                        <span>Pemesan <b class="font-medium text-ink">{{ $people[$booking->user_id]->name ?? 'Tidak dikenal' }}</b></span>
                                        <span>PJ <b class="font-medium text-ink">{{ $booking->person_in_charge }}</b></span>
                                        <span>Diajukan {{ $booking->created_at->locale('id')->translatedFormat('j M, H.i') }}</span>
                                        <x-kode>{{ $booking->code }}</x-kode>
                                    </p>
                                    @if ($booking->note)
                                        <p class="mt-1 text-sm text-ink-soft">Catatan pemesan: {{ $booking->note }}</p>
                                    @endif
                                    @if ($rule)
                                        <details class="mt-2 text-sm">
                                            <summary class="inline-flex min-h-10 items-center font-semibold text-brand-700">Aturan ruang</summary>
                                            <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-ink-soft">
                                                <span class="inline-flex items-center gap-1"><x-icon name="clock" class="h-4 w-4" />Buka {{ TimeSlot::format($rule->opensAtMinutes()) }}–{{ TimeSlot::format($rule->closesAtMinutes()) }}</span>
                                                <span class="inline-flex items-center gap-1"><x-icon name="hourglass" class="h-4 w-4" />Maks {{ BookingRuleChecker::duration($rule->max_duration_minutes) }}</span>
                                                <span class="inline-flex items-center gap-1"><x-icon name="calendar-clock" class="h-4 w-4" />{{ $rule->lead_days ? "Ajukan paling lambat H-{$rule->lead_days}" : 'Tanpa batas pengajuan' }}</span>
                                            </p>
                                        </details>
                                    @endif
                                    @error("decision-{$booking->id}")
                                        <div class="mt-2"><x-banner tone="bad" icon="circle-alert" title="Keputusan belum bisa disimpan">{{ $message }}</x-banner></div>
                                    @enderror
                                </div>

                                @if ($rejectingId !== $booking->id)
                                    <div class="flex w-full gap-2 sm:w-auto">
                                        {{-- Prototipe memakai varian dangerSoft untuk Tolak; menunggu varian di x-button (catatan T-05). --}}
                                        <x-button variant="secondary" size="sm" class="flex-1 sm:flex-none" wire:click="startReject({{ $booking->id }})">Tolak</x-button>
                                        <x-button size="sm" class="flex-1 sm:flex-none" wire:click="approve({{ $booking->id }})"
                                                  wire:loading.attr="disabled" wire:target="approve({{ $booking->id }})">Setujui</x-button>
                                    </div>
                                @endif
                            </div>

                            @if ($rejectingId === $booking->id)
                                <form wire:submit="reject" class="mt-3 space-y-3 rounded-card bg-ground p-4 ring-1 ring-line" aria-label="Tolak booking {{ $booking->code }}">
                                    <x-facility::field id="reason" label="Alasan penolakan" :error="$errors->first('reason')" required
                                                       hint="Alasan dikirim ke pemesan lewat notifikasi Penting dan email.">
                                        <textarea id="reason" rows="3" wire:model="reason" maxlength="500"
                                                  placeholder="mis. Ruang dipakai rapat pimpinan. Silakan pilih Ruang Seminar A2.5."
                                                  class="{{ $ctl }}" aria-required="true"
                                                  @if ($errors->has('reason')) aria-invalid="true" aria-describedby="reason-err" @endif></textarea>
                                    </x-facility::field>
                                    <div class="flex flex-wrap gap-2">
                                        <x-button type="submit" variant="danger" size="sm" wire:loading.attr="disabled" wire:target="reject">Tolak booking</x-button>
                                        <x-button variant="secondary" size="sm" wire:click="closePanel">Batal</x-button>
                                    </div>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @else
            @if ($decisions->isEmpty())
                <x-empty-state icon="inbox" title="Belum ada keputusan">Keputusan yang Anda buat akan tercatat di sini beserta waktu dan identitas.</x-empty-state>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($decisions as $booking)
                        <li class="p-4" wire:key="d-{{ $booking->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="break-words font-semibold text-ink">{{ $booking->title }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                                        <span class="inline-flex items-center gap-1.5"><x-kode>{{ $booking->room->code }}</x-kode>{{ $booking->room->name }}</span>
                                        <span class="inline-flex items-center gap-1"><x-icon name="calendar-days" class="h-4 w-4" />{{ $booking->scheduleLabel() }}</span>
                                        <span>Pemesan <b class="font-medium text-ink">{{ $people[$booking->user_id]->name ?? 'Tidak dikenal' }}</b></span>
                                        <x-kode>{{ $booking->code }}</x-kode>
                                    </p>
                                </div>
                                <x-tag :tone="$booking->statusTone()">{{ $booking->statusLabel() }}</x-tag>
                            </div>
                            <p class="mt-2 text-sm text-ink-soft">
                                Diputuskan oleh {{ $booking->decided_by ? ($people[$booking->decided_by]->name ?? 'admin') : 'sistem' }},
                                {{ $booking->decided_at->locale('id')->translatedFormat('j M Y, H.i') }}.
                                @if ($booking->rejection_reason)
                                    Alasan: {{ $booking->rejection_reason }}
                                @elseif ($booking->status === Booking::STATUS_KEDALUWARSA)
                                    Tidak diputuskan sebelum waktu mulai.
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </section>
</div>
