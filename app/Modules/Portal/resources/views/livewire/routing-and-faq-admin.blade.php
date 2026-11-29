<div>
    <x-page-header title="Routing dan SLA" subtitle="Perubahan unit tujuan dan target SLA langsung berlaku untuk tiket baru tanpa deploy ulang dan tercatat di audit log." />

    <section class="rounded-card bg-white ring-1 ring-line">
        <div class="scroll-x">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-ground text-left font-semibold text-ink-soft">
                    <tr>
                        <th class="px-4 py-2.5">Kategori</th>
                        <th class="px-4 py-2.5">Unit tujuan</th>
                        <th class="w-40 px-4 py-2.5">SLA (hari kerja)</th>
                    </tr>
                </thead>
                <tbody>
                    @php $currentGroup = null; @endphp
                    @foreach ($categories as $cat)
                        @php $groupLabel = $cat->group_name ?: 'Lainnya'; @endphp
                        @if ($currentGroup !== $groupLabel)
                            @php $currentGroup = $groupLabel; @endphp
                            <tr class="border-t border-line bg-ground">
                                <td colspan="3" class="px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-ink-soft">
                                    {{ $groupLabel }}
                                </td>
                            </tr>
                        @endif
                        @if ($cat->redirect_url !== null)
                            <tr class="border-t border-line bg-ground/60">
                                <td class="px-4 py-2.5 text-ink-soft">{{ $cat->name }}</td>
                                <td colspan="2" class="px-4 py-2.5 text-ink-soft">
                                    Diarahkan ke formulir Facility (tidak membuat tiket helpdesk)
                                </td>
                            </tr>
                        @else
                            <tr class="border-t border-line">
                                <td class="px-4 py-2.5 font-medium text-ink">{{ $cat->name }}</td>
                                <td class="px-4 py-2.5">
                                    <label for="rt-{{ $cat->id }}" class="sr-only">Unit untuk {{ $cat->name }}</label>
                                    <select id="rt-{{ $cat->id }}"
                                            wire:model="rules.{{ $cat->id }}.service_unit_id"
                                            class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                                        <option value="">Triase admin</option>
                                        @foreach ($units as $unit)
                                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-2.5">
                                    <label for="sla-{{ $cat->id }}" class="sr-only">SLA {{ $cat->name }}</label>
                                    <input id="sla-{{ $cat->id }}"
                                           type="number"
                                           min="1"
                                           max="30"
                                           wire:model="rules.{{ $cat->id }}.sla_business_days"
                                           class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="flex justify-end border-t border-line p-3">
            <x-button type="button" wire:click="saveRouting">Simpan perubahan</x-button>
        </div>
    </section>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-card title="Kandidat FAQ dari pertanyaan tak terjawab">
            <ul class="divide-y divide-line">
                @forelse ($candidates as $cand)
                    <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">"{{ $cand->question }}"</p>
                            <p class="text-xs text-ink-mute">{{ $cand->created_at?->diffForHumans() }}</p>
                        </div>
                        <x-button type="button" variant="secondary" size="sm" wire:click="startPromote({{ $cand->id }}, @js($cand->question))">
                            Jadikan FAQ
                        </x-button>
                    </li>
                @empty
                    <li class="text-sm text-ink-soft">Tidak ada pertanyaan tak terjawab saat ini.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card title="Tambah / kelola FAQ">
            <form wire:submit.prevent="saveFaq" class="space-y-3">
                @if ($promotingLogId !== null)
                    <div class="rounded-ctl bg-info-bg p-2.5 text-xs text-info-fg">
                        Menyusun FAQ dari kandidat pertanyaan pengguna.
                    </div>
                @endif
                <div>
                    <label for="faq-cat" class="mb-1 block text-xs font-semibold text-ink">Kategori</label>
                    <select id="faq-cat" wire:model="faqCategoryId" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                        <option value="">Umum</option>
                        @foreach ($categories->whereNull('redirect_url')->groupBy(fn ($cat) => $cat->group_name ?: 'Lainnya') as $groupName => $groupCats)
                            <optgroup label="{{ $groupName }}">
                                @foreach ($groupCats as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="faq-q" class="mb-1 block text-xs font-semibold text-ink">Pertanyaan <span class="text-bad-fg">*</span></label>
                    <input id="faq-q" type="text" wire:model="faqQuestion" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                    @error('faqQuestion') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="faq-a" class="mb-1 block text-xs font-semibold text-ink">Jawaban resmi <span class="text-bad-fg">*</span></label>
                    <textarea id="faq-a" rows="3" wire:model="faqAnswer" class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                    @error('faqAnswer') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="faq-kw" class="mb-1 block text-xs font-semibold text-ink">Kata kunci (pisahkan spasi)</label>
                    <input id="faq-kw" type="text" wire:model="faqKeywords" placeholder="mis. cuti akademik semester" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                </div>
                <x-button type="submit" size="sm">Simpan FAQ</x-button>
            </form>
        </x-card>
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-card title="Daftar FAQ aktif / nonaktif">
            <ul class="divide-y divide-line text-sm">
                @foreach ($faqs as $faq)
                    <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $faq->question }}</p>
                            <p class="text-xs text-ink-soft">{{ $faq->category?->name ?? 'Umum' }}</p>
                        </div>
                        <x-button type="button" size="sm" variant="secondary" wire:click="toggleFaq({{ $faq->id }})">
                            {{ $faq->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </x-button>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <x-card title="Audit log routing &amp; FAQ">
            <ul class="divide-y divide-line text-sm">
                @forelse ($audits as $audit)
                    <li class="py-3 first:pt-0 last:pb-0">
                        <p class="font-medium text-ink">
                            {{ $audit->action }}
                            @if (! empty($audit->new_values['category']))
                                · {{ $audit->new_values['category'] }} (SLA {{ $audit->new_values['sla_business_days'] ?? '-' }} hari)
                            @elseif (! empty($audit->new_values['question']))
                                · {{ $audit->new_values['question'] }}
                            @endif
                        </p>
                        <p class="text-xs text-ink-mute">
                            {{ $actorNames[$audit->actor_id] ?? 'Sistem' }} · {{ $audit->created_at?->translatedFormat('d M Y, H.i') }}
                        </p>
                    </li>
                @empty
                    <li class="text-sm text-ink-soft">Belum ada perubahan aturan yang tercatat.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</div>
