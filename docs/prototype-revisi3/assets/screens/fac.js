// FAC: Smart Facility. Alur A (booking ≤ 3 layar): 1 Cari ruang → 2 Formulir → 3 Hasil.

const FAC = {
  q: { date: '2026-11-23', start: '13:00', end: '15:00', type: '', cap: '', building: '', facilities: [] },
  form: null,
  lastResult: null,
  approvalTab: 'antrean',
  bookingTab: 'mendatang',

  room: id => DB.rooms.find(r => r.id === id),
  weekday: date => dt(date).getDay(),
  overlap: (a1, a2, b1, b2) => toMin(a1) < toMin(b2) && toMin(b1) < toMin(a2),

  // Status ruang pada rentang waktu tertentu, beserta penyebabnya (FAC-AC-01.1, 01.4)
  status(room, date, start, end, ignoreId = null) {
    if (!room.active) return { s: 'Tidak tersedia', why: 'Ruang nonaktif: ' + room.inactiveReason, kind: 'nonaktif' };
    if (toMin(start) < toMin(room.open) || toMin(end) > toMin(room.close)) return { s: 'Tidak tersedia', why: `Di luar jam operasional (${hm(room.open)}–${hm(room.close)})`, kind: 'jam' };
    const m = DB.maintenance_schedules.find(x => x.room === room.id && x.date === date && this.overlap(start, end, x.start, x.end));
    if (m) return { s: 'Tidak tersedia', why: `Jadwal perawatan: ${m.note} (${hm(m.start)}–${hm(m.end)})`, kind: 'perawatan' };
    const c = DB.class_schedules.find(x => x.room === room.id && x.day === this.weekday(date) && this.overlap(start, end, x.start, x.end));
    if (c) return { s: 'Tidak tersedia', why: `Jadwal kuliah: ${c.course} (${hm(c.start)}–${hm(c.end)})`, kind: 'kuliah' };
    const b = DB.bookings.find(x => x.id !== ignoreId && x.room === room.id && x.date === date && ['Disetujui', 'Diajukan'].includes(x.status) && this.overlap(start, end, x.start, x.end));
    if (b) return { s: 'Terpakai', why: `Sudah dibooking ${hm(b.start)}–${hm(b.end)}${b.status === 'Diajukan' ? ' (menunggu persetujuan)' : ''}`, kind: 'booking' };
    return { s: 'Tersedia', why: '' };
  },

  // Validasi aturan ruang + bentrok (FAC-AC-02.2, 02.3, 14.1, 14.2)
  validate(f, room, ignoreId = null) {
    const e = {}, rules = [];
    ['title', 'kind', 'date', 'start', 'end', 'people', 'pic'].forEach(k => { if (!String(f[k] ?? '').trim()) e[k] = 'Wajib diisi.'; });
    if (f.start && f.end && toMin(f.end) <= toMin(f.start)) e.end = 'Waktu selesai harus setelah waktu mulai.';
    const today = nowISO().slice(0, 10);
    if (f.date && f.date < today) e.date = 'Tanggal sudah lewat.';
    if (f.date === today && f.start && toMin(f.start) < toMin(nowISO().slice(11))) e.start = 'Waktu mulai sudah lewat.';
    if (room && f.date && f.start && f.end && !e.end) {
      const inHours = toMin(f.start) >= toMin(room.open) && toMin(f.end) <= toMin(room.close);
      const dur = (toMin(f.end) - toMin(f.start)) / 60;
      const lead = Math.round((dt(f.date) - dt(today)) / 864e5);
      rules.push([`Jam operasional ${hm(room.open)}–${hm(room.close)}`, inHours]);
      rules.push([`Durasi maksimum ${room.maxHours} jam`, dur <= room.maxHours]);
      rules.push([room.leadDays ? `Diajukan paling lambat H-${room.leadDays}` : 'Boleh diajukan di hari yang sama', lead >= room.leadDays]);
      if (!inHours) e.start = `Di luar jam operasional ruang ini (${hm(room.open)}–${hm(room.close)}).`;
      else if (dur > room.maxHours) e.end = `Durasi ${dur} jam melebihi batas ruang ini (maksimum ${room.maxHours} jam).`;
      if (lead < room.leadDays && !e.date) {
        const d = dt(f.date); d.setDate(d.getDate() - room.leadDays); // tanggal lokal, bukan UTC
        const dl = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        e.date = `Ruang ini harus diajukan paling lambat H-${room.leadDays}, yaitu ${fmtDate(dl)}. Pilih tanggal lain atau ruang lain.`;
      }
      if (inHours) {
        const st = this.status(room, f.date, f.start, f.end, ignoreId);
        if (st.s !== 'Tersedia') e.conflict = st.kind === 'booking' ? `Bentrok dengan booking lain: ${st.why.replace('Sudah dibooking ', '')}.` : `Bentrok dengan ${st.why.charAt(0).toLowerCase() + st.why.slice(1)}.`;
        rules.push(['Tidak bentrok dengan booking, kuliah, atau perawatan', st.s === 'Tersedia']);
      }
    }
    if (room && f.people && Number(f.people) > room.cap) e.people = `Melebihi kapasitas ruang (${room.cap} orang).`;
    if (room && f.people) rules.push([`Kapasitas ${room.cap} orang`, Number(f.people) <= room.cap]);
    return { e, rules, ok: !Object.keys(e).length };
  },

  needsApproval: room => room.approval || App.has('lolso'),

  stepper(n) {
    const steps = ['Pilih ruang', 'Isi data kegiatan', 'Selesai'];
    return `<ol class="mb-5 flex items-center gap-2 text-sm" aria-label="Langkah booking">${steps.map((s, i) => `
      <li class="flex items-center gap-2 ${i + 1 === n ? 'font-semibold text-brand-700' : i + 1 < n ? 'text-ok-fg' : 'text-ink-mute'}" ${i + 1 === n ? 'aria-current="step"' : ''}>
        <span class="grid h-6 w-6 place-items-center rounded-full text-xs font-bold ${i + 1 === n ? 'bg-brand-700 text-white' : i + 1 < n ? 'bg-ok-bg text-ok-fg' : 'bg-idle-bg'}">${i + 1 < n ? '✓' : i + 1}</span>
        <span class="${i + 1 === n ? '' : 'hidden sm:inline'}">${s}</span>
      </li>${i < 2 ? '<li aria-hidden="true" class="h-px w-6 bg-line"></li>' : ''}`).join('')}</ol>`;
  },
};

// ---------- 1. Cari ruang (FAC-UC-01, UC-02) ----------
App.screen('ruang', {
  title: 'Cari ruang', list: true, roles: ['mahasiswa', 'dosen', 'lolso'],
  render() {
    const q = FAC.q;
    const allFac = [...new Set(DB.rooms.flatMap(r => r.facilities))];
    const rows = DB.rooms.filter(r => (!q.type || r.type === q.type) && (!q.cap || r.cap >= Number(q.cap)) && (!q.building || r.building === q.building) && q.facilities.every(f => r.facilities.includes(f)))
      .map(r => ({ r, st: FAC.status(r, q.date, q.start, q.end) }))
      .sort((a, b) => ['Tersedia', 'Terpakai', 'Tidak tersedia'].indexOf(a.st.s) - ['Tersedia', 'Terpakai', 'Tidak tersedia'].indexOf(b.st.s));
    const avail = rows.filter(x => x.st.s === 'Tersedia').length;
    return FAC.stepper(1) + pageHeader('Cari ruang', 'Pilih tanggal dan jam, lalu pilih ruang yang tersedia. Status diperbarui langsung dari jadwal kuliah, perawatan, dan booking.', linkBtn('Booking saya', 'booking', { variant: 'secondary', ic: 'calendar-check' }) + linkBtn('Lapor kerusakan', 'lapor-kerusakan', { variant: 'ghost', ic: 'wrench' }), '', { figure: bandFigure(avail, avail === 1 ? 'ruang kosong' : 'ruang kosong', fmtDate(q.date) + ', ' + hm(q.start) + '–' + hm(q.end)) }) + `
    <div class="grid gap-5 lg:grid-cols-[280px_1fr]">
      <form class="rounded-card bg-white ring-1 ring-line p-4 space-y-4 h-fit" onsubmit="event.preventDefault()" aria-label="Filter ruang">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-1">
          <div class="col-span-2 lg:col-span-1">${input('q-date', 'Tanggal', { type: 'date', value: q.date, attrs: `min="2026-11-23" onchange="FAC.setQ('date',this.value)"` })}</div>
          ${input('q-start', 'Mulai', { type: 'time', value: q.start, attrs: `step="1800" onchange="FAC.setQ('start',this.value)"` })}
          ${input('q-end', 'Selesai', { type: 'time', value: q.end, attrs: `step="1800" onchange="FAC.setQ('end',this.value)"` })}
        </div>
        <details class="lg:open" ${window.innerWidth >= 1024 ? 'open' : ''}>
          <summary class="flex items-center justify-between text-sm font-semibold text-brand-700">${icon('sliders-horizontal', 'h-4 w-4')}<span class="flex-1 ml-2">Filter lainnya</span>${icon('chevron-down', 'h-4 w-4')}</summary>
          <div class="mt-3 space-y-3">
            ${select('q-type', 'Jenis ruang', [['', 'Semua jenis'], ...[...new Set(DB.rooms.map(r => r.type))].map(t => [t, t])], { value: q.type, attrs: `onchange="FAC.setQ('type',this.value)"` })}
            ${input('q-cap', 'Kapasitas minimal', { type: 'number', value: q.cap, ph: 'mis. 30', attrs: `min="1" inputmode="numeric" onchange="FAC.setQ('cap',this.value)"` })}
            ${select('q-building', 'Gedung', [['', 'Semua gedung'], ...[...new Set(DB.rooms.map(r => r.building))].sort().map(t => [t, t])], { value: q.building, attrs: `onchange="FAC.setQ('building',this.value)"` })}
            <fieldset><legend class="${labelCls}">Fasilitas</legend><div class="grid grid-cols-2 gap-2">${allFac.map(f => checkbox('qf-' + f.replace(/\s/g, ''), f, { checked: q.facilities.includes(f), attrs: `onchange="FAC.toggleFac('${f}')"` })).join('')}</div></fieldset>
            ${btn('Reset filter', { variant: 'ghost', size: 'sm', ic: 'rotate-ccw', onclick: 'FAC.resetQ()' })}
          </div>
        </details>
      </form>
      <div class="min-w-0">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2"><p class="text-sm font-semibold text-ink">${rows.length} ruang sesuai filter</p><div class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-ink-soft">${FAC.legend()}</div></div>
        ${rows.length ? `<ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">${rows.map(({ r, st }) => `
          <li class="flex flex-col rounded-card bg-white ring-1 ring-line p-4">
            <div class="flex items-start gap-3">
              ${roomPlate(r)}
              <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2"><h3 class="text-lg font-bold leading-tight">${esc(roomName(r))}</h3>${badge('room', st.s)}</div>
                <p class="mt-1 text-sm text-ink-soft">${meta([['building-2', r.building], ['users', r.cap + ' orang']])}</p>
              </div>
            </div>
            ${FAC.dayline(r, q.date, q.start, q.end, st)}
            ${st.s === 'Tersedia' ? `<p class="mt-3 text-sm font-semibold text-ok-fg">${icon('circle-check', 'inline h-4 w-4 -mt-0.5')} Kosong ${hm(q.start)}–${hm(q.end)}</p>` : st.why ? `<p class="mt-3 text-sm font-medium text-ink">${icon('info', 'inline h-4 w-4 -mt-0.5 text-ink-soft')} ${esc(st.why)}</p>` : ''}
            <div class="mt-2 flex flex-wrap gap-1.5">${r.facilities.map(f => `<span class="rounded-label bg-ground px-2 py-0.5 text-xs text-ink-soft">${f}</span>`).join('')}${r.approval ? tag('Perlu persetujuan', 'warn', 'user-check') : tag('Langsung disetujui', 'ok', 'zap')}</div>
            <div class="mt-4 flex gap-2 pt-1 mt-auto">
              ${btn('Detail', { variant: 'secondary', size: 'sm', onclick: `App.go('ruang-detail',{id:'${r.id}'})` })}
              ${st.s === 'Tersedia' ? btn('Pilih ruang ini', { size: 'sm', ic: 'arrow-right', onclick: `FAC.startForm('${r.id}')`, cls: 'flex-1' }) : ''}
            </div>
          </li>`).join('')}</ul>`
        : card(emptyState('search-x', 'Tidak ada ruang yang sesuai', 'Coba longgarkan filter: kurangi kapasitas minimal, hapus filter fasilitas, atau pilih gedung lain.', btn('Reset filter', { variant: 'secondary', onclick: 'FAC.resetQ()' })))}
      </div>
    </div>`;
  },
});
FAC.setQ = (k, v) => { FAC.q[k] = v; App.refresh(); };
// Garis waktu pemakaian ruang (revisi 3). Sumbu tetap 07.00-22.00 supaya antar-ruang bisa dibandingkan.
FAC.dayline = (r, date, s, e, st) => {
  const A = 420, B = 1320, pos = m => ((Math.max(A, Math.min(B, m)) - A) / (B - A) * 100);
  const f = m => String(Math.floor(m / 60)).padStart(2, '0') + '.' + String(m % 60).padStart(2, '0');
  const segs = [];
  if (!r.active) segs.push([A, B, 'tutup', 'Ruang nonaktif']);
  else {
    if (toMin(r.open) > A) segs.push([A, toMin(r.open), 'tutup', 'Tutup']);
    if (toMin(r.close) < B) segs.push([toMin(r.close), B, 'tutup', 'Tutup']);
    DB.class_schedules.filter(x => x.room === r.id && x.day === FAC.weekday(date)).forEach(x => segs.push([toMin(x.start), toMin(x.end), 'kuliah', 'Kuliah ' + x.course]));
    DB.maintenance_schedules.filter(x => x.room === r.id && x.date === date).forEach(x => segs.push([toMin(x.start), toMin(x.end), 'rawat', 'Perawatan: ' + x.note]));
    DB.bookings.filter(x => x.room === r.id && x.date === date && ['Disetujui', 'Diajukan'].includes(x.status)).forEach(x => segs.push([toMin(x.start), toMin(x.end), 'booking', 'Booking']));
  }
  const used = segs.filter(x => x[2] !== 'tutup').map(x => `${x[3]} ${f(x[0])}–${f(x[1])}`);
  const ps = toMin(s), pe = toMin(e);
  const desc = `Pemakaian ${r.id}: ${used.length ? used.join('; ') : 'belum ada'}. Jam buka ${hm(r.open)}–${hm(r.close)}. Pilihan Anda ${f(ps)}–${f(pe)}.`;
  return `<div class="dayline" role="img" aria-label="${esc(desc)}">
    <div class="dayline-track">${segs.map(([a, b, k, t]) => `<span class="seg-${k}" style="left:${pos(a)}%;width:${pos(b) - pos(a)}%" title="${esc(t + ' ' + f(a) + '–' + f(b))}"></span>`).join('')}</div>
    <span class="dayline-pick" style="left:calc(${pos(ps)}% - 3px);width:calc(${pos(pe) - pos(ps)}% + 6px)"></span>
    <div class="dayline-axis" aria-hidden="true">${['07', '10', '13', '16', '19', '22'].map(h => `<span>${h}</span>`).join('')}</div>
  </div>`;
};
// Ruang kosong sampai jam berapa (kegiatan berikutnya atau jam tutup).
FAC.freeUntil = (r, date, time) => {
  const t = toMin(time), cands = [toMin(r.close)];
  DB.class_schedules.filter(x => x.room === r.id && x.day === FAC.weekday(date)).forEach(x => cands.push(toMin(x.start)));
  DB.maintenance_schedules.filter(x => x.room === r.id && x.date === date).forEach(x => cands.push(toMin(x.start)));
  DB.bookings.filter(x => x.room === r.id && x.date === date && ['Disetujui', 'Diajukan'].includes(x.status)).forEach(x => cands.push(toMin(x.start)));
  const m = Math.min(...cands.filter(c => c > t));
  return pad(Math.floor(m / 60)) + ':' + pad(m % 60);
};
FAC.legend = () => [['seg-free', 'Kosong'], ['seg-kuliah', 'Kuliah'], ['seg-booking', 'Booking'], ['seg-rawat', 'Perawatan'], ['seg-tutup', 'Tutup'], ['swatch-pick', 'Jam pilihan Anda']]
  .map(([c, l]) => `<span class="inline-flex items-center gap-1.5"><span class="swatch ${c}"></span>${l}</span>`).join('');
FAC.toggleFac = f => { const a = FAC.q.facilities; a.includes(f) ? a.splice(a.indexOf(f), 1) : a.push(f); App.refresh(); };
FAC.resetQ = () => { Object.assign(FAC.q, { type: '', cap: '', building: '', facilities: [] }); App.refresh(); };
FAC.startForm = (roomId, prefill = {}) => {
  const u = App.me;
  FAC.form = { room: roomId, title: '', kind: '', date: FAC.q.date, start: FAC.q.start, end: FAC.q.end, people: '', pic: u.name.replace(/,.*$/, ''), needs: [], note: '', ...prefill };
  App.go('booking-baru');
};

// ---------- Detail ruang (grid ketersediaan) ----------
App.screen('ruang-detail', {
  title: 'Detail ruang', roles: ['mahasiswa', 'dosen', 'lolso'],
  render(p) {
    const r = FAC.room(p.id || 'F2.3'), date = FAC.q.date;
    const hours = []; for (let h = toMin(r.open); h < toMin(r.close); h += 60) hours.push(pad(h / 60) + ':00');
    const cell = h => { const st = FAC.status(r, date, h, pad(toMin(h) / 60 + 1) + ':00'); return { st, cls: st.s === 'Tersedia' ? 'bg-ok-bg text-ok-fg ring-ok-line' : st.s === 'Terpakai' ? 'bg-warn-bg text-warn-fg ring-warn-line' : 'bg-idle-bg text-idle-fg ring-idle-line' }; };
    return pageHeader(roomTitle(r), meta([['building-2', r.building], ['door-open', r.type], ['shield-check', 'Dikelola Unit ' + DB.facUnits[r.unit]]]), btn('Booking ruang ini', { ic: 'calendar-plus', onclick: `FAC.startForm('${r.id}')`, disabled: !r.active }) + btn('Lapor kerusakan', { variant: 'secondary', ic: 'wrench', onclick: `DMG.room='${r.id}'; App.go('lapor-kerusakan')` }), { label: 'Cari ruang', route: 'ruang' }) + `
    <div class="grid gap-5 lg:grid-cols-3">
      ${card(`${cardHead('Informasi ruang')}<dl class="grid grid-cols-2 gap-4 p-4">${kv('Kapasitas', r.cap + ' orang')}${kv('Gedung', r.building)}${kv('Fasilitas', r.facilities.join(', '))}${kv('Unit pengelola', DB.facUnits[r.unit])}</dl>`, 'lg:col-span-1')}
      ${card(`${cardHead('Aturan penggunaan')}<ul class="space-y-2 p-4 text-sm">
        <li class="flex gap-2">${icon('clock', 'h-4 w-4 mt-0.5 text-brand-600')}Jam operasional ${hm(r.open)}–${hm(r.close)}</li>
        <li class="flex gap-2">${icon('hourglass', 'h-4 w-4 mt-0.5 text-brand-600')}Durasi maksimum ${r.maxHours} jam per booking</li>
        <li class="flex gap-2">${icon('calendar-clock', 'h-4 w-4 mt-0.5 text-brand-600')}${r.leadDays ? `Diajukan paling lambat H-${r.leadDays}` : 'Boleh diajukan di hari yang sama'}</li>
        <li class="flex gap-2">${icon('user-check', 'h-4 w-4 mt-0.5 text-brand-600')}${r.approval ? 'Perlu persetujuan admin unit' : 'Langsung disetujui bila tidak bentrok'}; booking organisasi selalu lewat persetujuan</li>
        <li class="flex gap-2">${icon('graduation-cap', 'h-4 w-4 mt-0.5 text-brand-600')}Kegiatan akademik diprioritaskan saat antrean bersamaan</li>
      </ul>`, 'lg:col-span-2')}
    </div>
    ${card(`${cardHead('Ketersediaan per jam', `<div class="w-44">${input('d-date', 'Tanggal', { type: 'date', value: date, attrs: `onchange="FAC.q.date=this.value; App.refresh()"` })}</div>`)}
      <div class="p-4">
        <p class="text-sm text-ink-soft mb-3">${fmtDateLong(date)}. Pilih jam yang tersedia untuk langsung mengisi formulir.</p>
        <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-8 gap-2">${hours.map(h => { const c = cell(h); return `<button ${c.st.s !== 'Tersedia' ? 'disabled' : ''} onclick="FAC.q.start='${h}'; FAC.q.end='${pad(toMin(h) / 60 + 1)}:00'; FAC.startForm('${r.id}')" title="${esc(c.st.why || 'Tersedia')}" class="rounded-ctl px-2 py-2 text-left text-xs ring-1 ring-inset ${c.cls} disabled:cursor-not-allowed"><span class="block font-bold tabular">${hm(h)}</span><span class="block truncate">${c.st.s === 'Tersedia' ? 'Tersedia' : c.st.kind === 'kuliah' ? 'Kuliah' : c.st.kind === 'perawatan' ? 'Perawatan' : c.st.s}</span></button>`; }).join('')}</div>
        <div class="mt-3 flex flex-wrap gap-3 text-xs text-ink-soft">${badge('room', 'Tersedia')}${badge('room', 'Terpakai')}${badge('room', 'Tidak tersedia')}</div>
      </div>`, 'mt-5')}`;
  },
});

// ---------- 2. Formulir booking (FAC-UC-03, UC-05, UC-08) ----------
App.screen('booking-baru', {
  title: 'Formulir booking', roles: ['mahasiswa', 'dosen', 'lolso'],
  render() {
    if (!FAC.form) FAC.startFormSilent();
    const f = FAC.form, r = FAC.room(f.room), v = FAC.validate(f, r), touched = FAC.touched || {};
    const err = k => (touched[k] || FAC.submitted) ? v.e[k] || '' : '';
    const appr = FAC.needsApproval(r);
    return FAC.stepper(2) + pageHeader('Isi data kegiatan', '', '', { label: 'Ganti ruang', route: 'ruang' }) + `
    <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
      <form id="bk-form" novalidate onsubmit="FAC.submit(event)" class="rounded-card bg-white ring-1 ring-line p-4 sm:p-5 space-y-4 min-w-0" oninput="FAC.onInput(event)" onchange="FAC.onInput(event)">
        ${(FAC.submitted && v.e.conflict) ? banner('bad', 'calendar-x', 'Waktu yang dipilih bentrok', esc(v.e.conflict) + ' Pilih jam lain atau ruang lain.', btn('Lihat jam kosong', { size: 'sm', variant: 'secondary', onclick: `App.go('ruang-detail',{id:'${r.id}'})` })) : ''}
        ${(!FAC.submitted && v.e.conflict && touched.start) ? banner('warn', 'calendar-x', 'Jam ini tidak tersedia', esc(v.e.conflict)) : ''}
        ${input('title', 'Nama kegiatan', { value: f.title, req: true, ph: 'mis. Rapat koordinasi panitia', error: err('title') })}
        <fieldset>
          <legend class="${labelCls}">Jenis kegiatan <span class="text-bad-fg" aria-hidden="true">*</span></legend>
          <div class="grid grid-cols-2 gap-2">${['Akademik', 'Non-akademik'].map(k => `<label class="flex items-center gap-2 rounded-ctl px-3 py-2.5 ring-1 ring-inset cursor-pointer ${f.kind === k ? 'ring-brand-500 bg-brand-50' : 'ring-slate-300'}"><input type="radio" name="kind" value="${k}" ${f.kind === k ? 'checked' : ''} class="h-4 w-4 text-brand-700">${k}</label>`).join('')}</div>
          <p class="mt-1 text-xs text-ink-mute">Kegiatan akademik (kuliah pengganti, seminar, sidang) diprioritaskan.</p>
          <p class="mt-1 text-sm font-medium text-bad-fg ${err('kind') ? '' : 'hidden'}" id="kind-err" role="alert">${err('kind') ? icon('circle-alert', 'inline h-4 w-4 -mt-0.5 mr-1') + 'Pilih jenis kegiatan.' : ''}</p>
        </fieldset>
        <div class="grid gap-3 sm:grid-cols-3">
          ${input('date', 'Tanggal', { type: 'date', value: f.date, req: true, error: err('date'), attrs: 'min="2026-11-23"' })}
          ${input('start', 'Mulai', { type: 'time', value: f.start, req: true, error: err('start'), attrs: 'step="1800"' })}
          ${input('end', 'Selesai', { type: 'time', value: f.end, req: true, error: err('end'), attrs: 'step="1800"' })}
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          ${input('people', 'Jumlah peserta', { type: 'number', value: f.people, req: true, error: err('people'), attrs: `min="1" inputmode="numeric"`, hint: `Kapasitas ruang ${r.cap} orang` })}
          ${input('pic', 'Penanggung jawab', { value: f.pic, req: true, error: err('pic') })}
        </div>
        <fieldset><legend class="${labelCls}">Kebutuhan fasilitas <span class="font-normal text-ink-mute">(opsional)</span></legend>
          <div class="grid grid-cols-2 gap-2">${r.facilities.map(x => checkbox('need-' + x.replace(/\s/g, ''), x, { checked: f.needs.includes(x), attrs: `data-need="${x}"` })).join('')}</div>
        </fieldset>
        ${App.has('lolso') ? banner('info', 'info', 'Booking atas nama organisasi', `Sebagai pengurus ${esc(App.me.org)}, booking Anda selalu ditinjau admin unit terlebih dulu.`) : ''}
        <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-line">
          ${btn(appr ? 'Ajukan booking' : 'Booking sekarang', { type: 'submit', ic: 'send', cls: 'w-full sm:w-auto' })}
          <p class="text-sm text-ink-soft">${appr ? 'Status awal: <b>Menunggu persetujuan</b> admin unit.' : 'Langsung <b>Disetujui</b> bila semua aturan terpenuhi.'}</p>
        </div>
      </form>
      <aside class="space-y-4 min-w-0">
        ${card(`<div class="p-4"><p class="text-sm font-medium text-ink-mute">Ruang dipilih</p><p class="mt-1 font-display text-lg font-bold">${roomTitle(r)}</p><p class="mt-1 text-sm text-ink-soft">${meta([['building-2', r.building], ['users', r.cap + ' orang'], ['shield-check', DB.facUnits[r.unit]]])}</p>
          <p class="mt-2 text-sm">${f.date ? fmtDate(f.date) : '–'}, ${f.start ? hm(f.start) : '–'}–${f.end ? hm(f.end) : '–'}</p></div>`)}
        ${card(`${cardHead('Cek aturan ruang')}<ul class="p-4 space-y-2 text-sm" aria-live="polite">${v.rules.map(([t, ok]) => `<li class="flex gap-2 ${ok ? 'text-ok-fg' : 'text-bad-fg font-semibold'}">${icon(ok ? 'circle-check' : 'circle-x', 'h-4 w-4 mt-0.5')}<span>${t}</span></li>`).join('') || '<li class="text-ink-soft">Isi tanggal dan jam untuk memeriksa aturan.</li>'}</ul>`)}
      </aside>
    </div>`;
  },
});
FAC.startFormSilent = () => { FAC.form = { room: 'F2.3', title: '', kind: '', date: FAC.q.date, start: FAC.q.start, end: FAC.q.end, people: '', pic: App.me.name.replace(/,.*$/, ''), needs: [] }; };
FAC.onInput = e => {
  const t = e.target, f = FAC.form;
  if (t.name === 'kind') f.kind = t.value;
  else if (t.dataset.need) { const n = t.dataset.need; t.checked ? f.needs.push(n) : f.needs.splice(f.needs.indexOf(n), 1); return; }
  else if (t.id in f) f[t.id] = t.value;
  FAC.touched = FAC.touched || {};
  if (e.type === 'change') {
    FAC.touched[t.name || t.id] = true;
    if (['date', 'start', 'end', 'people', 'kind'].includes(t.name || t.id)) { const pos = t.id; App.refresh(); const el = document.getElementById(pos); el && el.focus(); }
  }
};
FAC.submit = e => {
  e.preventDefault();
  const f = FAC.form, r = FAC.room(f.room), v = FAC.validate(f, r);
  FAC.submitted = true;
  if (!v.ok) {
    App.refresh();
    const first = ['title', 'date', 'start', 'end', 'people', 'pic'].find(k => v.e[k]);
    if (first) document.getElementById(first).focus();
    toast(v.e.conflict && Object.keys(v.e).length === 1 ? 'Booking ditolak: waktu bentrok.' : 'Periksa kolom yang ditandai merah.', 'bad');
    return;
  }
  const appr = FAC.needsApproval(r);
  const b = { id: newId('BK'), room: r.id, user: App.state.user, title: f.title, kind: f.kind, date: f.date, start: f.start, end: f.end, people: Number(f.people), pic: f.pic, needs: f.needs, status: appr ? 'Diajukan' : 'Disetujui', createdAt: nowISO() };
  DB.bookings.push(b);
  App.notify(App.state.user, { key: b.id + ':created', src: 'Facility', level: appr ? 'Info' : 'Penting', title: appr ? `Booking diajukan: ${b.title}` : `Booking disetujui: ${b.title}`, body: `${r.name}, ${fmtDate(b.date)} ${hm(b.start)}–${hm(b.end)}.`, link: { route: 'booking', id: b.id } });
  FAC.lastResult = b.id; FAC.form = null; FAC.submitted = false; FAC.touched = {};
  App.go('booking-hasil');
};

// ---------- 3. Hasil booking ----------
App.screen('booking-hasil', {
  title: 'Booking terkirim', roles: ['mahasiswa', 'dosen', 'lolso'],
  render() {
    const b = DB.bookings.find(x => x.id === FAC.lastResult);
    if (!b) return card(emptyState('calendar', 'Belum ada booking baru', 'Mulai dari pencarian ruang.', linkBtn('Cari ruang', 'ruang')));
    const r = FAC.room(b.room), ok = b.status === 'Disetujui';
    return FAC.stepper(3) + `
    <div class="mx-auto max-w-2xl">${card(`
      <div class="p-6 text-center">
        <div class="mx-auto grid h-14 w-14 place-items-center rounded-full ${ok ? 'bg-ok-bg text-ok-fg' : 'bg-warn-bg text-warn-fg'} icon-lg">${icon(ok ? 'circle-check' : 'hourglass')}</div>
        <h1 class="mt-3 font-display text-2xl font-bold">${ok ? 'Booking disetujui' : 'Booking diajukan'}</h1>
        <p class="mt-1 text-ink-soft">${ok ? 'Ruang sudah tercatat untuk kegiatan Anda. Pengingat dikirim 1 jam sebelum mulai.' : `Menunggu persetujuan admin Unit ${DB.facUnits[r.unit]}. Anda akan menerima notifikasi saat diputuskan.`}</p>
        <div class="mt-3">${badge('booking', b.status)}</div>
      </div>
      <dl class="grid grid-cols-2 gap-4 border-t border-line p-5">${kv('Nomor booking', `${kode(b.id)}`)}${kv('Ruang', esc(r.name))}${kv('Waktu', `${fmtDate(b.date)}, ${hm(b.start)}–${hm(b.end)}`)}${kv('Kegiatan', esc(b.title) + ` (${b.kind})`)}${kv('Peserta', b.people + ' orang')}${kv('Penanggung jawab', esc(b.pic))}</dl>
      <div class="flex flex-wrap justify-center gap-2 border-t border-line p-4">${linkBtn('Lihat booking saya', 'booking', { ic: 'calendar-check' })}${linkBtn('Booking ruang lain', 'ruang', { variant: 'secondary' })}</div>`)}
      ${!ok ? `<p class="mt-3 text-center text-sm text-ink-soft">${icon('flask-conical', 'inline h-4 w-4 -mt-0.5')} Demo: ganti persona ke <button class="font-semibold text-brand-700 underline" onclick="App.switchPersona('u-sari')">Admin Sarana Prasarana</button> untuk menyetujui booking ini${r.unit === 'Lab' ? ' (ruang lab dikelola Admin Laboratorium, tidak ada di persona demo)' : ''}.</p>` : ''}
    </div>`;
  },
});

// ---------- Booking saya (FAC-UC-04) ----------
App.screen('booking', {
  title: 'Booking saya', list: true, roles: ['mahasiswa', 'dosen', 'lolso'],
  render(p) {
    const mine = DB.bookings.filter(b => b.user === App.state.user).sort((a, b) => (b.date + b.start).localeCompare(a.date + a.start));
    const today = nowISO().slice(0, 10);
    const up = mine.filter(b => ['Diajukan', 'Disetujui'].includes(b.status) && b.date >= today), past = mine.filter(b => !up.includes(b));
    const list = FAC.bookingTab === 'mendatang' ? up : past;
    const sel = p.id ? mine.find(b => b.id === p.id) : null;
    if (sel && !up.includes(sel)) FAC.bookingTab = 'riwayat';
    return pageHeader('Booking saya', 'Ubah atau batalkan booking sebelum waktu mulai. Ruang yang dibatalkan langsung tersedia untuk orang lain.', linkBtn('Booking baru', 'ruang', { ic: 'plus' })) +
      card(tabs([['mendatang', `Mendatang (${up.length})`], ['riwayat', `Riwayat (${past.length})`]], FAC.bookingTab, 'FAC.setBookingTab') + (list.length ? `<ul class="divide-y divide-line">${list.map(b => {
        const r = FAC.room(b.room), canEdit = ['Diajukan', 'Disetujui'].includes(b.status) && b.date >= today;
        return `<li id="bk-${b.id}" class="p-4 ${sel && sel.id === b.id ? 'bg-brand-50' : ''}">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0"><p class="font-semibold">${esc(b.title)}</p><p class="mt-1 text-sm text-ink-soft">${meta([kode(r.id) + ' ' + esc(roomName(r)), ['calendar', fmtDate(b.date) + ', ' + hm(b.start) + '–' + hm(b.end)], kode(b.id)])}</p></div>
            ${badge('booking', b.status)}
          </div>
          ${b.status === 'Ditolak' ? `<p class="mt-2 rounded-ctl bg-bad-bg px-3 py-2 text-sm text-bad-fg"><b>Alasan penolakan:</b> ${esc(b.reason)}</p>` : ''}
          ${b.status === 'Kedaluwarsa' ? `<p class="mt-2 text-sm text-ink-soft">Tidak diputuskan admin sebelum waktu mulai, jadi otomatis kedaluwarsa.</p>` : ''}
          ${canEdit ? `<div class="mt-3 flex gap-2">${btn('Ubah waktu', { size: 'sm', variant: 'secondary', ic: 'pencil', onclick: `FAC.editBooking('${b.id}')` })}${btn('Batalkan', { size: 'sm', variant: 'dangerSoft', ic: 'x', onclick: `FAC.cancelBooking('${b.id}')` })}</div>` : ''}
        </li>`; }).join('')}</ul>` : emptyState('calendar', FAC.bookingTab === 'mendatang' ? 'Belum ada booking mendatang' : 'Belum ada riwayat', 'Booking yang Anda buat akan muncul di sini.', linkBtn('Cari ruang', 'ruang', { variant: 'secondary' }))));
  },
  after(p) { if (p.id) { const el = document.getElementById('bk-' + p.id); el && el.scrollIntoView({ block: 'center' }); } },
});
FAC.setBookingTab = t => { FAC.bookingTab = t; App.state.params = {}; App.refresh(); };
FAC.cancelBooking = id => {
  const b = DB.bookings.find(x => x.id === id);
  modal({ title: 'Batalkan booking?', body: `<p>Booking <b>${esc(b.title)}</b> di ${esc(FAC.room(b.room).name)}, ${fmtDate(b.date)} ${hm(b.start)}–${hm(b.end)} akan dibatalkan.</p><p class="mt-2 text-sm text-ink-soft">Ruang langsung tersedia untuk orang lain. Tindakan ini tidak bisa dibatalkan.</p>`,
    actions: btn('Kembali', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Ya, batalkan', { variant: 'danger', onclick: `FAC.doCancel('${id}')` }) });
};
FAC.doCancel = id => {
  const b = DB.bookings.find(x => x.id === id); b.status = 'Dibatalkan';
  App.notify(b.user, { key: id + ':cancel', src: 'Facility', level: 'Info', title: `Booking dibatalkan: ${b.title}`, body: `${FAC.room(b.room).name} kini tersedia kembali.`, link: { route: 'booking', id } });
  closeModal(); toast('Booking dibatalkan. Ruang langsung tersedia kembali.', 'ok'); App.refresh();
};
FAC.editBooking = id => {
  const b = DB.bookings.find(x => x.id === id);
  modal({ title: 'Ubah waktu booking', body: `<form id="edit-bk" class="space-y-3" onsubmit="event.preventDefault(); FAC.saveEdit('${id}')">
      <p class="text-sm text-ink-soft">${esc(FAC.room(b.room).name)}. Waktu baru diperiksa ulang terhadap aturan dan jadwal lain.</p>
      ${input('e-date', 'Tanggal', { type: 'date', value: b.date })}
      <div class="grid grid-cols-2 gap-3">${input('e-start', 'Mulai', { type: 'time', value: b.start })}${input('e-end', 'Selesai', { type: 'time', value: b.end })}</div>
      <div id="e-msg"></div></form>`,
    actions: btn('Batal', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Simpan perubahan', { onclick: `FAC.saveEdit('${id}')` }) });
};
FAC.saveEdit = id => {
  const b = DB.bookings.find(x => x.id === id), r = FAC.room(b.room);
  const f = { ...b, date: document.getElementById('e-date').value, start: document.getElementById('e-start').value, end: document.getElementById('e-end').value };
  const v = FAC.validate(f, r, id);
  if (!v.ok) { document.getElementById('e-msg').innerHTML = banner('bad', 'calendar-x', 'Waktu baru belum bisa dipakai', esc(Object.values(v.e)[0])); App.icons(); return; }
  Object.assign(b, { date: f.date, start: f.start, end: f.end });
  if (FAC.needsApproval(r)) b.status = 'Diajukan';
  closeModal(); toast(b.status === 'Diajukan' ? 'Waktu diubah. Booking diajukan ulang untuk persetujuan.' : 'Waktu booking diperbarui.', 'ok'); App.refresh();
};

// ---------- Lapor kerusakan (FAC-UC-13) ----------
const DMG = { room: '' };
App.screen('lapor-kerusakan', {
  title: 'Lapor kerusakan', roles: ['mahasiswa', 'dosen', 'lolso'],
  render() {
    const mine = DB.damage_reports.filter(d => d.user === App.state.user);
    return pageHeader('Lapor kerusakan fasilitas', 'Laporan langsung masuk ke antrean Petugas Pemeliharaan. Status dikirim lewat notifikasi.', '', { label: 'Ruang', route: 'ruang' }) + `
    <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
      <form class="rounded-card bg-white ring-1 ring-line p-4 sm:p-5 space-y-4" novalidate onsubmit="DMG.submit(event)">
        ${DMG.fromHelpdesk ? banner('info', 'arrow-right-left', 'Diarahkan dari helpdesk', 'Kerusakan fasilitas ditangani lewat formulir ini, jadi tidak dibuat tiket helpdesk ganda.') : ''}
        ${select('d-room', 'Ruang', DB.rooms.map(r => [r.id, `${r.name} (${r.building})`]), { value: DMG.room, req: true, placeholder: 'Pilih ruang' })}
        ${textarea('d-desc', 'Deskripsi kerusakan', { req: true, ph: 'mis. Proyektor tidak menyala, kabel HDMI putus', value: DMG.desc || '' })}
        ${field('d-photo', 'Foto <span class="font-normal text-ink-mute">(opsional)</span>', `<input id="d-photo" type="file" accept="image/jpeg,image/png" class="block w-full text-sm file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700" onchange="DMG.checkFile(this)">`, { hint: 'JPG atau PNG, maksimal 5 MB' })}
        ${btn('Kirim laporan', { type: 'submit', ic: 'send' })}
      </form>
      ${card(`${cardHead('Laporan saya')}${mine.length ? `<ul class="divide-y divide-line">${mine.map(d => `<li class="p-4"><div class="flex justify-between gap-2"><p class="font-semibold">${esc(FAC.room(d.room).name)}</p>${badge('damage', d.status)}</div><p class="text-sm text-ink-soft">${esc(d.desc)}</p><p class="text-xs text-ink-mute mt-1">${d.id} · ${fmtDT(d.createdAt)}</p></li>`).join('')}</ul>` : emptyState('wrench', 'Belum ada laporan', 'Laporan yang Anda kirim akan tampil di sini.')}`)}
    </div>`;
  },
});
DMG.checkFile = el => { const f = el.files[0]; if (f && (f.size > 5 * 1024 * 1024 || !/image\/(jpeg|png)/.test(f.type))) { setFieldError('d-photo', 'Berkas harus JPG atau PNG dan maksimal 5 MB.'); el.value = ''; } else setFieldError('d-photo', ''); };
DMG.submit = e => {
  e.preventDefault();
  const room = document.getElementById('d-room').value, desc = document.getElementById('d-desc').value.trim();
  setFieldError('d-room', room ? '' : 'Pilih ruang yang rusak.'); setFieldError('d-desc', desc ? '' : 'Jelaskan kerusakannya.');
  if (!room || !desc) return;
  const d = { id: newId('DR'), room, user: App.state.user, desc, status: 'Baru', createdAt: nowISO() };
  DB.damage_reports.unshift(d); DMG.room = ''; DMG.desc = ''; DMG.fromHelpdesk = false;
  App.notify(App.state.user, { key: d.id, src: 'Facility', level: 'Info', title: 'Laporan kerusakan diterima', body: `${FAC.room(room).name}: status Baru.`, link: { route: 'lapor-kerusakan' } });
  toast(`Laporan ${d.id} terkirim ke Petugas Pemeliharaan.`, 'ok'); App.refresh();
};

// ---------- Admin: antrean persetujuan (FAC-UC-07) ----------
App.screen('persetujuan', {
  title: 'Persetujuan booking', list: true, roles: ['admin_fac'],
  render() {
    const unit = App.me.facUnit;
    const mineUnit = DB.bookings.filter(b => FAC.room(b.room).unit === unit);
    const queue = mineUnit.filter(b => b.status === 'Diajukan').sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start));
    const done = mineUnit.filter(b => b.decidedBy).sort((a, b) => b.decidedAt.localeCompare(a.decidedAt));
    const clash = b => queue.some(o => o.id !== b.id && o.room === b.room && o.date === b.date && FAC.overlap(b.start, b.end, o.start, o.end));
    const list = FAC.approvalTab === 'antrean' ? queue : done;
    // Layar ini untuk satu keputusan: setujui atau tolak. Antrean adalah halamannya; jumlah cukup disebut di subjudul.
    const soon = queue.filter(b => (dt(b.date) - dt(nowISO().slice(0, 10))) / 864e5 <= 3).length;
    return pageHeader('Persetujuan booking', `Unit ${DB.facUnits[unit]}: ${queue.length ? `<b class="text-ink">${queue.length} pengajuan menunggu</b>${soon ? `, ${soon} di antaranya mulai dalam 3 hari` : ''}. Terurut dari waktu mulai terdekat.` : 'tidak ada pengajuan menunggu.'} Hanya ruang milik unit Anda yang tampil.`) +
      card(tabs([['antrean', `Antrean (${queue.length})`], ['riwayat', 'Riwayat keputusan']], FAC.approvalTab, 'FAC.setApprovalTab') + (list.length ? `<ul class="divide-y divide-line">${list.map(b => {
        const r = FAC.room(b.room), u = DB.users[b.user];
        return `<li class="p-4">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">${tag(b.kind, b.kind === 'Akademik' ? 'brand' : 'idle', b.kind === 'Akademik' ? 'graduation-cap' : '')}${clash(b) && b.kind === 'Akademik' ? tag('Prioritas: akademik', 'ok', 'arrow-up') : ''}${clash(b) ? tag('Bentrok dengan pengajuan lain', 'warn', 'git-compare') : ''}${u.roles.includes('lolso') ? tag('Organisasi: ' + u.org, 'idle', 'users') : ''}</div>
              <p class="mt-2 font-semibold">${esc(b.title)}</p>
              <p class="mt-1 text-sm text-ink-soft">${meta([kode(r.id) + ' ' + esc(roomName(r)), ['calendar', fmtDate(b.date) + ', ' + hm(b.start) + '–' + hm(b.end)], ['users', b.people + ' peserta (kapasitas ' + r.cap + ')']])}</p>
              <p class="mt-1 text-sm text-ink-soft">${meta(['Pemesan <b class="font-medium text-ink">' + esc(u.name) + '</b>', 'PJ <b class="font-medium text-ink">' + esc(b.pic) + '</b>', kode(b.id)])}</p>
              <details class="mt-2 text-sm"><summary class="font-semibold text-brand-700">Aturan ruang</summary><div class="mt-1 text-ink-soft">${meta([['clock', 'Buka ' + hm(r.open) + '–' + hm(r.close)], ['timer', 'Maks ' + r.maxHours + ' jam'], ['calendar-clock', r.leadDays ? 'Ajukan paling lambat H-' + r.leadDays : 'Tanpa batas pengajuan'], [r.approval ? 'user-check' : 'zap', r.approval ? 'Perlu persetujuan' : 'Langsung disetujui']])}</div></details>
              ${b.decidedBy ? `<p class="mt-2 text-sm">${badge('booking', b.status)} <span class="text-ink-soft">oleh ${esc(b.decidedBy)}, ${fmtDT(b.decidedAt)}${b.reason ? '. Alasan: ' + esc(b.reason) : ''}</span></p>` : ''}
            </div>
            ${b.status === 'Diajukan' ? `<div class="flex gap-2 w-full sm:w-auto">${btn('Tolak', { variant: 'dangerSoft', size: 'sm', ic: 'x', onclick: `FAC.reject('${b.id}')`, cls: 'flex-1 sm:flex-none' })}${btn('Setujui', { size: 'sm', ic: 'check', onclick: `FAC.approve('${b.id}')`, cls: 'flex-1 sm:flex-none' })}</div>` : ''}
          </div></li>`; }).join('')}</ul>` : emptyState('clipboard-check', FAC.approvalTab === 'antrean' ? 'Antrean kosong' : 'Belum ada keputusan', FAC.approvalTab === 'antrean' ? 'Semua pengajuan sudah diputuskan. Pengajuan baru akan muncul di sini.' : 'Keputusan yang Anda buat akan tercatat di sini beserta waktu dan identitas.')));
  },
});
FAC.setApprovalTab = t => { FAC.approvalTab = t; App.refresh(); };
FAC.approve = id => {
  const b = DB.bookings.find(x => x.id === id), r = FAC.room(b.room);
  Object.assign(b, { status: 'Disetujui', decidedBy: App.me.name, decidedAt: nowISO() });
  App.notify(b.user, { key: id + ':approved', src: 'Facility', level: 'Penting', title: `Booking disetujui: ${b.title}`, body: `${r.name}, ${fmtDate(b.date)} ${hm(b.start)}–${hm(b.end)}. Pengingat dikirim 1 jam sebelum mulai.`, link: { route: 'booking', id } });
  toast(`Booking ${id} disetujui. Pemesan sudah diberi tahu.`, 'ok'); App.refresh();
};
FAC.reject = id => {
  const b = DB.bookings.find(x => x.id === id);
  modal({ title: 'Tolak booking', body: `<p class="mb-3 text-sm text-ink-soft">${esc(b.title)} · ${fmtDate(b.date)}, ${hm(b.start)}–${hm(b.end)}</p>${textarea('rj-reason', 'Alasan penolakan', { req: true, rows: 3, ph: 'mis. Ruang dipakai rapat pimpinan. Silakan pilih Ruang Seminar A2.5.', hint: 'Alasan dikirim ke pemesan lewat notifikasi Penting dan email.' })}`,
    actions: btn('Batal', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Tolak booking', { variant: 'danger', onclick: `FAC.doReject('${id}')` }) });
};
FAC.doReject = id => {
  const reason = document.getElementById('rj-reason').value.trim();
  if (!reason) { setFieldError('rj-reason', 'Alasan wajib diisi saat menolak.'); document.getElementById('rj-reason').focus(); return; }
  const b = DB.bookings.find(x => x.id === id);
  Object.assign(b, { status: 'Ditolak', reason, decidedBy: App.me.name, decidedAt: nowISO() });
  App.notify(b.user, { key: id + ':rejected', src: 'Facility', level: 'Penting', title: `Booking ditolak: ${b.title}`, body: 'Alasan: ' + reason, link: { route: 'booking', id } });
  closeModal(); toast(`Booking ${id} ditolak. Alasan dikirim ke pemesan.`, 'ok'); App.refresh();
};

// ---------- Admin: kelola ruang & aturan (FAC-UC-09) ----------
App.screen('kelola-ruang', {
  title: 'Kelola ruang', list: true, roles: ['admin_fac'],
  render() {
    const unit = App.me.facUnit, rooms = DB.rooms.filter(r => r.unit === unit);
    return pageHeader('Kelola ruang dan aturan', `Ruang milik Unit ${DB.facUnits[unit]}. Perubahan langsung tampil di pencarian dan berlaku untuk booking baru.`, btn('Tambah ruang', { onclick: 'FAC.addRoom()' })) +
      card(`<div class="scroll-x"><table class="w-full min-w-[760px] text-sm">
        <thead class="bg-ground text-left text-sm font-semibold text-ink-soft"><tr><th class="px-4 py-2">Ruang</th><th class="px-4 py-2">Kapasitas</th><th class="px-4 py-2">Jam</th><th class="px-4 py-2">Maks</th><th class="px-4 py-2">Batas</th><th class="px-4 py-2">Persetujuan</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"><span class="sr-only">Aksi</span></th></tr></thead>
        <tbody>${rooms.map(r => `<tr class="border-t border-line">
          <td class="px-4 py-3"><p class="font-semibold">${esc(r.name)}</p><p class="text-xs text-ink-soft">${r.building} · ${r.type}</p></td>
          <td class="px-4 py-3 tabular">${r.cap}</td><td class="px-4 py-3 tabular">${hm(r.open)}–${hm(r.close)}</td><td class="px-4 py-3 tabular">${r.maxHours} jam</td><td class="px-4 py-3">${r.leadDays ? 'H-' + r.leadDays : '–'}</td>
          <td class="px-4 py-3">${r.approval ? 'Perlu' : 'Otomatis'}</td>
          <td class="px-4 py-3">${r.active ? badge('room', 'Tersedia').replace('Tersedia', 'Aktif') : badge('room', 'Tidak tersedia').replace('Tidak tersedia', 'Nonaktif')}</td>
          <td class="px-4 py-3"><div class="flex justify-end gap-1">${btn('Ubah aturan', { size: 'sm', variant: 'ghost', ic: 'pencil', onclick: `FAC.editRoom('${r.id}')` })}${btn(r.active ? 'Nonaktifkan' : 'Aktifkan', { size: 'sm', variant: r.active ? 'dangerSoft' : 'secondary', onclick: `FAC.toggleRoom('${r.id}')` })}</div></td>
        </tr>`).join('')}</tbody></table></div>`);
  },
});
FAC.addRoom = () => {
  const types = [...new Set(DB.rooms.map(r => r.type))], blds = [...new Set(DB.rooms.map(r => r.building))].sort();
  modal({ title: 'Tambah ruang', body: `<form id="add-room" novalidate class="grid grid-cols-2 gap-3" onsubmit="event.preventDefault(); FAC.saveNewRoom()">
      <div class="col-span-2">${input('n-code', 'Kode ruang', { req: true, ph: 'mis. F3.7', hint: 'Kode gedung dan nomor ruang, harus unik' })}</div>
      <div class="col-span-2">${input('n-name', 'Nama ruang', { req: true, ph: 'mis. Ruang Kelas F3.7' })}</div>
      ${select('n-type', 'Jenis', types)}${select('n-bld', 'Gedung', blds)}
      ${input('n-cap', 'Kapasitas', { type: 'number', req: true, attrs: 'min="1" inputmode="numeric"' })}${input('n-max', 'Durasi maks (jam)', { type: 'number', value: 4, attrs: 'min="1"' })}
      ${input('n-open', 'Buka', { type: 'time', value: '07:00' })}${input('n-close', 'Tutup', { type: 'time', value: '21:00' })}
      ${input('n-lead', 'Batas pengajuan (H-)', { type: 'number', value: 0, attrs: 'min="0"' })}
      <div class="self-end pb-2">${checkbox('n-appr', 'Perlu persetujuan')}</div></form>`,
    actions: btn('Batal', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Simpan ruang', { onclick: 'FAC.saveNewRoom()' }) });
};
FAC.saveNewRoom = () => {
  const g = k => document.getElementById(k), code = g('n-code').value.trim().toUpperCase(), name = g('n-name').value.trim(), cap = Number(g('n-cap').value);
  setFieldError('n-code', !code ? 'Kode ruang wajib diisi.' : FAC.room(code) ? `Kode ${code} sudah dipakai ruang lain.` : '');
  setFieldError('n-name', name ? '' : 'Nama ruang wajib diisi.');
  setFieldError('n-cap', cap > 0 ? '' : 'Isi kapasitas minimal 1 orang.');
  if (!code || FAC.room(code) || !name || !(cap > 0)) return;
  DB.rooms.push({ id: code, name, type: g('n-type').value, building: g('n-bld').value, cap, facilities: [], unit: App.me.facUnit, open: g('n-open').value, close: g('n-close').value, maxHours: Number(g('n-max').value) || 4, leadDays: Number(g('n-lead').value) || 0, approval: g('n-appr').checked, active: true });
  closeModal(); toast(`${esc(name)} ditambahkan dan langsung tampil di pencarian ruang.`, 'ok'); App.refresh();
};
FAC.editRoom = id => {
  const r = FAC.room(id);
  modal({ title: 'Ubah aturan: ' + esc(r.name), body: `<div class="grid grid-cols-2 gap-3">
      ${input('r-cap', 'Kapasitas', { type: 'number', value: r.cap })}${input('r-max', 'Durasi maks (jam)', { type: 'number', value: r.maxHours })}
      ${input('r-open', 'Buka', { type: 'time', value: r.open })}${input('r-close', 'Tutup', { type: 'time', value: r.close })}
      ${input('r-lead', 'Batas pengajuan (H-)', { type: 'number', value: r.leadDays })}
      <div class="self-end pb-2">${checkbox('r-appr', 'Perlu persetujuan', { checked: r.approval })}</div></div>
      <p class="mt-3 text-sm text-ink-soft">Aturan baru berlaku untuk booking baru. Perubahan dicatat di log.</p>`,
    actions: btn('Batal', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Simpan aturan', { onclick: `FAC.saveRoom('${id}')` }) });
};
FAC.saveRoom = id => {
  const r = FAC.room(id), g = k => document.getElementById(k);
  Object.assign(r, { cap: Number(g('r-cap').value), maxHours: Number(g('r-max').value), open: g('r-open').value, close: g('r-close').value, leadDays: Number(g('r-lead').value), approval: g('r-appr').checked });
  closeModal(); toast('Aturan ruang disimpan dan langsung berlaku untuk booking baru.', 'ok'); App.refresh();
};
FAC.toggleRoom = id => {
  const r = FAC.room(id);
  if (!r.active) { r.active = true; toast(`${esc(r.name)} aktif kembali.`, 'ok'); App.refresh(); return; }
  const affected = DB.bookings.filter(b => b.room === id && ['Diajukan', 'Disetujui'].includes(b.status) && b.date >= nowISO().slice(0, 10));
  modal({ title: 'Nonaktifkan ' + esc(r.name) + '?', body: `${affected.length ? banner('warn', 'triangle-alert', `${affected.length} booking mendatang terdampak`, affected.map(b => `${esc(b.title)} (${fmtDate(b.date)})`).join('; ') + '. Pemilik booking akan menerima notifikasi Penting.') : '<p>Tidak ada booking mendatang di ruang ini.</p>'}<div class="mt-3">${input('r-reason', 'Alasan', { ph: 'mis. Renovasi plafon sampai 30 Nov' })}</div>`,
    actions: btn('Batal', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Nonaktifkan', { variant: 'danger', onclick: `FAC.doDeactivate('${id}')` }) });
};
FAC.doDeactivate = id => {
  const r = FAC.room(id); r.active = false; r.inactiveReason = document.getElementById('r-reason').value || 'Dinonaktifkan admin';
  DB.bookings.filter(b => b.room === id && ['Diajukan', 'Disetujui'].includes(b.status) && b.date >= nowISO().slice(0, 10)).forEach(b => App.notify(b.user, { key: b.id + ':roomoff', src: 'Facility', level: 'Penting', title: `Ruang dinonaktifkan: ${b.title}`, body: `${r.name} tidak bisa dipakai (${r.inactiveReason}). Silakan pilih ruang lain.`, link: { route: 'booking', id: b.id } }));
  closeModal(); toast(`${esc(r.name)} dinonaktifkan. Pemilik booking terdampak sudah diberi tahu.`, 'ok'); App.refresh();
};
