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
                            @php $catProdiRules = $prodiRules[$cat->id] ?? []; @endphp
                            <tr class="border-t border-line">
                                <td class="px-4 py-2.5 font-medium text-ink">
                                    {{ $cat->name }}
                                    @if ($cat->route_by_prodi || $catProdiRules !== [])
                                        <span class="ml-1.5 inline-block rounded bg-ground px-1.5 py-0.5 text-[11px] font-medium text-ink-soft">
                                            Fallback (prodi = Lainnya)
                                        </span>
                                    @endif
                                </td>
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
                            @foreach ($catProdiRules as $prodiName => $prodiRow)
                                <tr class="border-t border-line/60 bg-ground/40">
                                    <td class="py-2 pl-8 pr-4 text-xs font-medium text-ink-soft">
                                        ↳ Prodi: <span class="text-ink">{{ $prodiName }}</span>
                                    </td>
                                    <td class="px-4 py-2">
                                        <label for="rt-{{ $cat->id }}-{{ Str::slug($prodiName) }}" class="sr-only">Unit untuk {{ $cat->name }} ({{ $prodiName }})</label>
                                        <select id="rt-{{ $cat->id }}-{{ Str::slug($prodiName) }}"
                                                wire:model="prodiRules.{{ $cat->id }}.{{ $prodiName }}.service_unit_id"
                                                class="min-h-9 w-full rounded-ctl border border-line bg-white px-3 py-1 text-sm text-ink">
                                            <option value="">Triase admin</option>
                                            @foreach ($units as $unit)
                                                <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-4 py-2">
                                        <label for="sla-{{ $cat->id }}-{{ Str::slug($prodiName) }}" class="sr-only">SLA {{ $cat->name }} ({{ $prodiName }})</label>
                                        <input id="sla-{{ $cat->id }}-{{ Str::slug($prodiName) }}"
                                               type="number"
                                               min="1"
                                               max="30"
                                               wire:model="prodiRules.{{ $cat->id }}.{{ $prodiName }}.sla_business_days"
                                               class="min-h-9 w-full rounded-ctl border border-line bg-white px-3 py-1 text-sm text-ink">
                                    </td>
                                </tr>
                            @endforeach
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
                    @php $freq = (int) ($cand->frequency ?? 1); @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium text-ink">"{{ $cand->question }}"</p>
                                <x-tag :tone="$freq > 1 ? 'warn' : 'idle'">{{ $freq }}x ditanyakan</x-tag>
                            </div>
                            <p class="mt-0.5 text-xs text-ink-mute">{{ $cand->created_at?->diffForHumans() }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-button type="button" variant="secondary" size="sm" wire:click="startPromote({{ $cand->id }}, @js($cand->question))">
                                Jadikan FAQ
                            </x-button>
                            <x-button type="button" variant="ghost" size="sm" wire:click="dismissCandidate({{ $cand->id }})">
                                Abaikan
                            </x-button>
                        </div>
                    </li>
                @empty
                    <li class="text-sm text-ink-soft">Tidak ada pertanyaan tak terjawab saat ini.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card :title="$editingFaqId !== null ? 'Edit FAQ' : 'Tambah / kelola FAQ'">
            <form wire:submit.prevent="saveFaq" class="space-y-3">
                @if ($promotingLogId !== null)
                    <div class="flex items-center justify-between rounded-ctl bg-info-bg p-2.5 text-xs text-info-fg">
                        <span>Menyusun FAQ dari kandidat pertanyaan pengguna.</span>
                        <button type="button" wire:click="cancelFaqEdit" class="font-semibold underline">Batal</button>
                    </div>
                @elseif ($editingFaqId !== null)
                    <div class="flex items-center justify-between rounded-ctl bg-info-bg p-2.5 text-xs text-info-fg">
                        <span>Sedang menyunting FAQ #{{ $editingFaqId }}.</span>
                        <button type="button" wire:click="cancelFaqEdit" class="font-semibold underline">Batal edit</button>
                    </div>
                @endif

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="faq-cat" class="mb-1 block text-xs font-semibold text-ink">Kategori</label>
                        <select id="faq-cat" wire:model.live="faqCategoryId" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                            <option value="">Umum</option>
                            @foreach ($categories->where('is_active', true)->groupBy(fn ($cat) => $cat->group_name ?: 'Lainnya') as $groupName => $groupCats)
                                <optgroup label="{{ $groupName }}">
                                    @foreach ($groupCats as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('faqCategoryId') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="faq-unit" class="mb-1 block text-xs font-semibold text-ink">Unit layanan terkait</label>
                        <select id="faq-unit" wire:model="faqServiceUnitId" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                            <option value="">Umum / semua unit</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                            @endforeach
                        </select>
                        @error('faqServiceUnitId') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>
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

                <label class="inline-flex items-center gap-2 text-xs font-medium text-ink">
                    <input type="checkbox" wire:model="faqIsFeatured" class="h-4 w-4 rounded border-line text-brand-700">
                    <span>Tampilkan sebagai FAQ unggulan di Pusat Bantuan</span>
                </label>

                <div class="rounded-ctl border border-line bg-ground/40 p-3 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-ink">Tautan referensi (opsional)</span>
                        <button type="button" wire:click="addReferenceLink" class="text-xs font-semibold text-brand-700 hover:underline">
                            + Tambah tautan
                        </button>
                    </div>
                    @foreach ($faqReferenceLinks as $idx => $link)
                        <div class="grid gap-2 sm:grid-cols-12 items-start">
                            <div class="sm:col-span-5">
                                <input type="text"
                                       wire:model="faqReferenceLinks.{{ $idx }}.label"
                                       placeholder="Label tautan"
                                       class="min-h-9 w-full rounded-ctl border border-line bg-white px-2.5 py-1 text-xs text-ink">
                            </div>
                            <div class="sm:col-span-6">
                                <input type="url"
                                       wire:model="faqReferenceLinks.{{ $idx }}.url"
                                       placeholder="https://filkom.ub.ac.id/..."
                                       class="min-h-9 w-full rounded-ctl border border-line bg-white px-2.5 py-1 text-xs text-ink">
                                @error("faqReferenceLinks.{$idx}.url")
                                    <p role="alert" class="mt-0.5 text-[11px] font-semibold text-bad-fg">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="sm:col-span-1 flex justify-end">
                                <button type="button" wire:click="removeReferenceLink({{ $idx }})" class="min-h-9 px-2 text-xs font-semibold text-bad-fg hover:underline">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="rounded-ctl border border-line bg-ground/40 p-3 space-y-2">
                    <label for="faq-pdf" class="block text-xs font-semibold text-ink">Lampiran panduan PDF (opsional, maks. 5 MB)</label>
                    @if ($existingFaqAttachmentName)
                        <div class="flex items-center justify-between rounded-ctl bg-white px-2.5 py-1.5 text-xs ring-1 ring-line">
                            <span class="truncate text-ink">Berkas saat ini: <strong>{{ $existingFaqAttachmentName }}</strong></span>
                            <button type="button" wire:click="markRemoveFaqAttachment" class="ml-2 shrink-0 font-semibold text-bad-fg hover:underline">
                                Hapus lampiran
                            </button>
                        </div>
                    @endif
                    <input id="faq-pdf" type="file" accept=".pdf,application/pdf" wire:model="faqAttachment" class="block w-full text-xs text-ink-soft file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-700 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                    <div wire:loading wire:target="faqAttachment" class="text-xs text-ink-soft">Mengunggah berkas...</div>
                    @error('faqAttachment') <p role="alert" class="text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <x-button type="submit" size="sm">
                        {{ $editingFaqId !== null ? 'Simpan perubahan FAQ' : 'Simpan FAQ' }}
                    </x-button>
                    @if ($editingFaqId !== null || $promotingLogId !== null)
                        <x-button type="button" variant="secondary" size="sm" wire:click="cancelFaqEdit">Batal</x-button>
                    @endif
                </div>
            </form>
        </x-card>
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-card title="Daftar FAQ aktif / nonaktif">
            <ul class="divide-y divide-line text-sm">
                @foreach ($faqs as $faq)
                    <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <p class="font-semibold text-ink">{{ $faq->question }}</p>
                                @if ($faq->is_featured)
                                    <x-tag tone="ok">Unggulan</x-tag>
                                @endif
                                @if ($faq->hasAttachment())
                                    <x-tag tone="idle">PDF</x-tag>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-ink-soft">
                                {{ $faq->category?->name ?? 'Umum' }}
                                @if ($faq->serviceUnit)
                                    · {{ $faq->serviceUnit->code }}
                                @endif
                                @if (! $faq->is_active)
                                    · <span class="text-bad-fg">Nonaktif</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <x-button type="button" size="sm" variant="secondary" wire:click="startEditFaq({{ $faq->id }})">
                                Edit
                            </x-button>
                            <x-button type="button" size="sm" variant="ghost" wire:click="toggleFaq({{ $faq->id }})">
                                {{ $faq->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </x-button>
                        </div>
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
                                · {{ $audit->new_values['category'] }}
                                @if (! empty($audit->new_values['prodi']))
                                    ({{ $audit->new_values['prodi'] }})
                                @endif
                                (SLA {{ $audit->new_values['sla_business_days'] ?? '-' }} hari)
                            @elseif (! empty($audit->new_values['question']))
                                · {{ $audit->new_values['question'] }}
                            @elseif (! empty($audit->new_values['user_name']))
                                · {{ $audit->new_values['user_name'] }}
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

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <x-card title="Metadata unit layanan">
            <form wire:submit.prevent="saveUnitMetadata" class="space-y-3">
                <div>
                    <label for="meta-unit" class="mb-1 block text-xs font-semibold text-ink">Pilih unit layanan</label>
                    <select id="meta-unit" wire:model.live="selectedUnitId" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->code }} — {{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="meta-name" class="mb-1 block text-xs font-semibold text-ink">Nama unit <span class="text-bad-fg">*</span></label>
                    <input id="meta-name" type="text" wire:model="unitName" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                    @error('unitName') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="meta-hours" class="mb-1 block text-xs font-semibold text-ink">Jam operasional</label>
                        <input id="meta-hours" type="text" wire:model="unitOperationalHours" placeholder="Senin–Jumat, 08.00–16.00 WIB" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                    </div>
                    <div>
                        <label for="meta-loc" class="mb-1 block text-xs font-semibold text-ink">Lokasi layanan</label>
                        <input id="meta-loc" type="text" wire:model="unitLocation" placeholder="Gedung F Lt. 1" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                    </div>
                </div>

                <div>
                    <label for="meta-contact" class="mb-1 block text-xs font-semibold text-ink">Kontak / kanal resmi</label>
                    <input id="meta-contact" type="text" wire:model="unitContactInfo" placeholder="akademik.filkom@ub.ac.id" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                </div>

                <div>
                    <label for="meta-desc" class="mb-1 block text-xs font-semibold text-ink">Deskripsi singkat</label>
                    <textarea id="meta-desc" rows="2" wire:model="unitDescription" class="w-full rounded-ctl border border-line bg-white px-3 py-2 text-sm text-ink"></textarea>
                </div>

                <x-button type="submit" size="sm">Simpan metadata unit</x-button>
            </form>
        </x-card>

        <x-card title="Anggota &amp; koordinator unit layanan">
            <div class="space-y-4">
                <form wire:submit.prevent="addUnitMember" class="space-y-2.5 rounded-ctl border border-line bg-ground/40 p-3">
                    <div>
                        <label for="member-user" class="mb-1 block text-xs font-semibold text-ink">Tambah petugas ke unit terpilih</label>
                        <select id="member-user" wire:model="newMemberUserId" class="min-h-10 w-full rounded-ctl border border-line bg-white px-3 py-1.5 text-sm text-ink">
                            <option value="">Pilih pengguna...</option>
                            @foreach ($availableUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                        @error('newMemberUserId') <p role="alert" class="mt-1 text-xs font-semibold text-bad-fg">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-ink">
                            <input type="checkbox" wire:model="newMemberIsCoordinator" class="h-4 w-4 rounded border-line text-brand-700">
                            <span>Tandai sebagai koordinator unit</span>
                        </label>
                        <x-button type="submit" size="sm" variant="secondary">Tambah anggota</x-button>
                    </div>
                </form>

                <ul class="divide-y divide-line text-sm">
                    @forelse ($selectedUnitMembers as $member)
                        @php $memberUser = $memberUsers[$member->user_id] ?? null; @endphp
                        <li class="flex items-center justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-ink">{{ $memberUser?->name ?? 'Pengguna #'.$member->user_id }}</p>
                                    @if ($member->is_coordinator)
                                        <x-tag tone="ok">Koordinator</x-tag>
                                    @endif
                                </div>
                                @if ($memberUser?->email)
                                    <p class="text-xs text-ink-mute">{{ $memberUser->email }}</p>
                                @endif
                            </div>
                            <x-button type="button" size="sm" variant="ghost" wire:click="removeUnitMember({{ $member->user_id }})">
                                Hapus
                            </x-button>
                        </li>
                    @empty
                        <li class="text-sm text-ink-soft">Belum ada anggota terdaftar pada unit ini.</li>
                    @endforelse
                </ul>
            </div>
        </x-card>
    </div>
</div>
