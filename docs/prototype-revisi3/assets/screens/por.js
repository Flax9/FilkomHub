// POR: Smart Portal Campus. Pengumuman, notifikasi, kalender, helpdesk (alur B), layar penerbit/petugas/admin.

const POR = {
  s: { q: '', cat: '', from: '', to: '' },
  notifTab: 'semua',
  ticketTab: 'aktif',
  chat: [],
  pubTab: 'buat',
  calCat: '',
  reminders: [],
  unanswered: [{ q: 'Apakah bisa cuti akademik di semester 6?', at: '2026-11-21T19:20', count: 4 }, { q: 'Cara ganti dosen pembimbing skripsi', at: '2026-11-20T10:02', count: 3 }],
  routingAudit: [{ at: '2026-11-10T09:00', by: 'Yoga Pratama', text: 'Peminjaman alat laboratorium: Umum dan Sarana Prasarana → Laboratorium' }],

  cat: id => DB.ticket_categories.find(c => c.id === id),
  isRead: id => (DB.announcement_reads[App.state.user] || []).includes(id),
  markRead(id) { const a = DB.announcement_reads[App.state.user] = DB.announcement_reads[App.state.user] || []; if (!a.includes(id)) { a.push(id); const an = DB.announcements.find(x => x.id === id); an && an.readers++; } },
  forMe(a) {
    const u = App.me, now = nowISO();
    if (a.publishedAt > now) return false;
    if (u.roles.includes('mahasiswa')) return ['Mahasiswa', 'Semua'].includes(a.audience.peran) && ['Semua', u.prodi].includes(a.audience.prodi) && ['Semua', String(u.angkatan)].includes(a.audience.angkatan);
    return ['Semua', 'Dosen & tendik'].includes(a.audience.peran);
  },
  searchFromHeader(q) { POR.s.q = q; App.go('beranda'); },
  slaDue(t) { const c = POR.cat(t.cat); return c && c.slaDays ? c.slaDays + ' hari kerja' : '–'; },
};

// ---------- Beranda pengumuman (POR-UC-01) ----------
App.screen('beranda', {
  title: 'Beranda', list: true,
  after() { if (POR.focusSearch) { POR.focusSearch = false; const el = document.getElementById('sq'); el && el.focus(); } },
  render() {
    const s = POR.s, u = App.me;
    let list = DB.announcements.filter(a => POR.forMe(a));
    if (s.q) list = list.filter(a => (a.title + ' ' + a.body).toLowerCase().includes(s.q.toLowerCase()));
    if (s.cat) list = list.filter(a => a.cat === s.cat);
    if (s.from) list = list.filter(a => a.publishedAt.slice(0, 10) >= s.from);
    if (s.to) list = list.filter(a => a.publishedAt.slice(0, 10) <= s.to);
    list.sort((a, b) => {
      const wa = a.wajib && !POR.isRead(a.id), wb = b.wajib && !POR.isRead(b.id);
      return wa !== wb ? (wa ? -1 : 1) : b.publishedAt.localeCompare(a.publishedAt);
    });
    const filtered = s.q || s.cat || s.from || s.to;
    const nextBk = DB.bookings.filter(b => b.user === App.state.user && b.status === 'Disetujui' && b.date >= nowISO().slice(0, 10)).sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start))[0];
    const activeTk = DB.tickets.filter(t => t.user === App.state.user && t.status !== 'Selesai');
    return `
    <section class="band relative mb-5 overflow-hidden px-5 pb-7 pt-6 text-white sm:px-7">
      ${ubBand('bottom-0 right-4 h-20 w-16 sm:right-10 sm:h-[90%] sm:w-[26%]')}
      <div class="relative max-w-[15rem] sm:max-w-md">
        <p class="text-sm text-white/80">${fmtDateLong(nowISO())}</p>
        <h1 class="band-title mt-1">Halo, ${esc(u.short)}</h1>
        ${u.prodi ? `<p class="mt-1 text-white/90">Pengumuman untuk ${esc(u.prodi)} angkatan ${u.angkatan} dan seluruh FILKOM.</p>` : ''}
        ${(n => n ? `<a href="#beranda" onclick="document.querySelector('#main-inner ul a')?.focus(); return false;" class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-ctl bg-white px-3 text-sm font-bold text-brand-800 hover:bg-brand-50">${icon('badge-alert', 'h-4 w-4 text-warn-fg')}${n} pengumuman wajib belum dibaca</a>` : '')(list.filter(a => a.wajib && !POR.isRead(a.id)).length)}
      </div>
    </section>
    <div class="grid gap-5 lg:grid-cols-[1fr_300px]">
      <div class="min-w-0 space-y-4">
        <form role="search" class="rounded-card bg-white ring-1 ring-line p-3 grid gap-3 sm:grid-cols-[1fr_auto]" onsubmit="event.preventDefault(); POR.s.q=this.sq.value; App.refresh()">
          <div class="min-w-0"><label for="sq" class="${labelCls}">Cari pengumuman</label><input id="sq" name="sq" type="search" value="${esc(s.q)}" placeholder="mis. UAS, UKT, seminar" class="${ctlCls}"></div>
          <div class="flex gap-2 sm:self-end">${btn('Cari', { type: 'submit' })}<button type="button" onclick="document.getElementById('adv-search').classList.toggle('hidden')" class="rounded-ctl px-3 text-sm font-semibold text-brand-700 hover:bg-brand-50" aria-controls="adv-search">${icon('sliders-horizontal', 'inline h-4 w-4')} Filter</button></div>
          <div id="adv-search" class="${s.cat || s.from || s.to ? '' : 'hidden'} sm:col-span-2 grid gap-3 sm:grid-cols-3">
            ${select('s-cat', 'Kategori', [['', 'Semua kategori'], ...[...new Set(DB.announcements.map(a => a.cat))].map(c => [c, c])], { value: s.cat, attrs: `onchange="POR.s.cat=this.value; App.refresh()"` })}
            ${input('s-from', 'Dari tanggal', { type: 'date', value: s.from, attrs: `onchange="POR.s.from=this.value; App.refresh()"` })}
            ${input('s-to', 'Sampai tanggal', { type: 'date', value: s.to, attrs: `onchange="POR.s.to=this.value; App.refresh()"` })}
          </div>
        </form>
        ${filtered ? `<div class="flex items-center gap-2 text-sm"><span class="text-ink-soft">${list.length} hasil</span><button class="font-semibold text-brand-700 underline" onclick="POR.s={q:'',cat:'',from:'',to:''}; App.refresh()">Hapus pencarian</button></div>` : ''}
        ${list.length ? `<ul class="space-y-3">${list.map(a => {
          const unread = !POR.isRead(a.id), hot = a.wajib && unread;
          return `<li><a href="#pengumuman" onclick="App.state.params={id:'${a.id}'}" class="block rounded-card bg-white p-4 ring-1 ${hot ? 'ring-2 ring-warn-solid' : 'ring-line'} hover:ring-brand-500">
            <div class="flex flex-wrap items-center gap-2">${a.wajib ? tag('Wajib dibaca', 'warn', 'badge-alert') : ''}${tag(a.cat, 'idle')}${unread ? '<span class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700"><span class="h-2 w-2 rounded-full bg-brand-600"></span>Belum dibaca</span>' : ''}</div>
            <h2 class="mt-2 font-display text-[17px] font-bold ${unread ? '' : 'text-ink-soft'}">${esc(a.title)}</h2>
            <p class="mt-1 text-sm text-ink-soft line-clamp-2">${esc(a.body)}</p>
            <p class="mt-2 text-xs text-ink-mute">${meta([esc(a.publisher), ['clock', relTime(a.publishedAt)], a.attachment ? ['paperclip', 'Lampiran'] : null])}</p>
          </a></li>`; }).join('')}</ul>`
        : card(emptyState('megaphone', filtered ? 'Tidak ada pengumuman yang cocok' : 'Belum ada pengumuman', filtered ? 'Coba kata kunci lain atau hapus filter tanggal.' : 'Pengumuman untuk prodi dan angkatan Anda akan muncul di sini.'))}
      </div>
      <aside class="space-y-4 min-w-0">
        ${card(`${cardHead(NOW.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }), '<a href="#kalender" class="inline-flex min-h-10 items-center text-sm font-semibold text-brand-700 hover:underline">Kalender</a>')}${miniCalendar(NOW.getFullYear(), NOW.getMonth(), Object.fromEntries(DB.events.map(e => [e.date, e.title])), nowISO().slice(0, 10))}`)}
        ${u.roles.includes('mahasiswa') ? card(`${cardHead('Agenda Anda')}<ul class="divide-y divide-line text-sm">
          <li class="flex gap-3 p-4">${icon('door-open', 'h-5 w-5 text-brand-600 mt-0.5')}<div class="min-w-0">${nextBk ? `<p class="font-semibold">${esc(nextBk.title)}</p><p class="text-ink-soft">${esc(FAC.room(nextBk.room).name)}, ${fmtDate(nextBk.date)} ${hm(nextBk.start)}</p>` : '<p class="text-ink-soft">Tidak ada booking mendatang</p>'}<a href="#ruang" class="inline-flex min-h-10 items-center font-semibold text-brand-700 hover:underline">Cari ruang</a></div></li>
          <li class="flex gap-3 p-4">${icon('life-buoy', 'h-5 w-5 text-brand-600 mt-0.5')}<div><p class="font-semibold">${activeTk.length} tiket aktif</p>${activeTk.some(t => t.slaBreached) ? `<p class="text-bad-fg">1 tiket lewat SLA</p>` : ''}<a href="#tiket" class="inline-flex min-h-10 items-center font-semibold text-brand-700 hover:underline">Lihat tiket</a></div></li>
          <li class="flex gap-3 p-4">${icon('graduation-cap', 'h-5 w-5 text-brand-600 mt-0.5')}<div><p class="font-semibold">SKS ${DB.academic_profiles['u-rani'].sksPassed}/${DB.academic_profiles['u-rani'].sksRequired}</p><p class="text-ink-soft">Rencana studi masih draf</p><a href="#akademik" class="inline-flex min-h-10 items-center font-semibold text-brand-700 hover:underline">Buka dasbor studi</a></div></li>
        </ul>`) : ''}
        ${card(`${cardHead('Kegiatan terdekat', '<a href="#kalender" class="inline-flex min-h-10 items-center text-sm font-semibold text-brand-700 hover:underline">Kalender</a>')}<ul class="divide-y divide-line text-sm">${DB.events.slice(0, 3).map(e => `<li class="flex gap-3 p-3"><div class="w-12 shrink-0 rounded-ctl bg-brand-50 py-1 text-center"><p class="text-xs font-semibold text-brand-700">${dt(e.date).toLocaleDateString('id-ID', { month: 'short' })}</p><p class="font-display text-lg font-bold leading-none text-brand-800">${dt(e.date).getDate()}</p></div><div class="min-w-0"><p class="font-semibold">${esc(e.title)}</p><p class="text-ink-soft">${meta([['clock', e.time], ['map-pin', esc(e.place)]])}</p></div></li>`).join('')}</ul>`)}
      </aside>
    </div>`;
  },
});

// ---------- Detail pengumuman ----------
App.screen('pengumuman', {
  title: 'Pengumuman',
  render(p) {
    const a = DB.announcements.find(x => x.id === p.id) || DB.announcements[0];
    if (!POR.forMe(a) && !App.has('penerbit')) return App.routes['akses-ditolak'].render();
    POR.markRead(a.id);
    (DB.notifications[App.state.user] || []).filter(n => n.link && n.link.id === a.id).forEach(n => n.read = true);
    const pct = Math.round(a.readers / a.recipients * 100);
    return pageHeader('', '', '', { label: 'Beranda', route: 'beranda' }) + `
    <article class="rounded-card bg-white ring-1 ring-line p-5 sm:p-7 max-w-3xl">
      <div class="flex flex-wrap gap-2">${a.wajib ? tag('Wajib dibaca', 'warn', 'badge-alert') : ''}${tag(a.cat, 'idle')}${tag('Sudah dibaca', 'ok', 'check')}</div>
      <h1 class="mt-3 font-display text-2xl font-bold">${esc(a.title)}</h1>
      <p class="mt-1 text-sm text-ink-soft">${meta([esc(a.publisher), ['clock', fmtDT(a.publishedAt)], a.expiresAt ? ['calendar-x', 'Berlaku sampai ' + fmtDate(a.expiresAt)] : null])}</p>
      <p class="mt-5 leading-relaxed">${esc(a.body)}</p>
      ${a.attachment ? `<button onclick="toast('Lampiran dibuka (simulasi).','info')" class="mt-5 flex w-full max-w-sm items-center gap-3 rounded-ctl p-3 text-left ring-1 ring-line hover:bg-ground">${icon('file-text', 'h-6 w-6 text-brand-600')}<span class="min-w-0"><span class="block truncate font-semibold">${esc(a.attachment.split(' (')[0])}</span><span class="text-xs text-ink-soft">${a.attachment.split(' (')[1].replace(')', '')}</span></span></button>` : ''}
      <p class="mt-5 border-t border-line pt-3 text-xs text-ink-mute">Audiens: ${a.audience.prodi}, angkatan ${a.audience.angkatan}, ${a.audience.peran}</p>
    </article>
    ${App.has('penerbit') ? card(`${cardHead('Statistik baca')}<div class="grid grid-cols-3 gap-4 p-4">${stat('Penerima', a.recipients.toLocaleString('id-ID'))}${stat('Pembaca', a.readers.toLocaleString('id-ID'))}${stat('Persentase', pct + '%')}</div>`, 'mt-5 max-w-3xl') : ''}`;
  },
});

// ---------- Pusat notifikasi (POR-UC-03) ----------
App.screen('notifikasi', {
  title: 'Notifikasi', list: true,
  render() {
    const all = DB.notifications[App.state.user] || [];
    const list = all.filter(n => POR.notifTab === 'semua' || (POR.notifTab === 'belum' && !n.read) || (POR.notifTab === 'penting' && n.level === 'Penting'));
    return pageHeader('Notifikasi', 'Semua kabar dari Portal, Facility, dan Advisor di satu tempat.', all.some(n => !n.read) ? btn('Tandai semua dibaca', { variant: 'secondary', ic: 'check-check', onclick: 'POR.readAll()' }) : '') +
      card(tabs([['semua', `Semua (${all.length})`], ['belum', `Belum dibaca (${all.filter(n => !n.read).length})`], ['penting', 'Penting']], POR.notifTab, 'POR.setNotifTab') +
        (list.length ? `<ul class="divide-y divide-line">${list.map(n => `
        <li><button onclick="POR.openNotif('${n.id}')" class="flex w-full gap-3 p-4 text-left hover:bg-ground ${n.read ? '' : 'bg-brand-50/60'}">
          <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ${n.read ? 'bg-transparent' : 'bg-brand-600'}" aria-hidden="true"></span>
          <span class="min-w-0 flex-1">
            <span class="flex flex-wrap items-center gap-2">${srcTag(n.src)}${badge('level', n.level)}<span class="text-xs text-ink-mute">${relTime(n.at)}</span>${n.read ? '' : '<span class="sr-only">Belum dibaca</span>'}</span>
            <span class="mt-1 block font-semibold ${n.read ? 'text-ink-soft' : ''}">${esc(n.title)}</span>
            <span class="block text-sm text-ink-soft">${esc(n.body)}</span>
          </span>
          ${icon('chevron-right', 'h-5 w-5 self-center text-ink-mute')}
        </button></li>`).join('')}</ul>` : emptyState('bell-off', 'Tidak ada notifikasi di sini', POR.notifTab === 'belum' ? 'Semua notifikasi sudah dibaca.' : 'Notifikasi baru akan muncul di sini.'))) +
      `<p class="mt-3 text-sm text-ink-soft">Atur kanal email di <a href="#preferensi" class="font-semibold text-brand-700">Preferensi notifikasi</a>. Notifikasi Penting selalu dikirim ke aplikasi dan email.</p>`;
  },
});
POR.setNotifTab = t => { POR.notifTab = t; App.refresh(); };
POR.readAll = () => { (DB.notifications[App.state.user] || []).forEach(n => n.read = true); toast('Semua notifikasi ditandai dibaca.', 'ok'); App.refresh(); };
POR.openNotif = id => { const n = DB.notifications[App.state.user].find(x => x.id === id); n.read = true; n.link ? App.go(n.link.route, { id: n.link.id }) : App.refresh(); };

// ---------- Kalender kegiatan (POR-UC-02) ----------
App.screen('kalender', {
  title: 'Kalender', list: true,
  render() {
    const cats = ['Akademik', 'Seminar', 'LO/LSO', 'Libur'];
    const list = DB.events.filter(e => !POR.calCat || e.cat === POR.calCat);
    const tone = { Akademik: 'brand', Seminar: 'info', 'LO/LSO': 'ok', Libur: 'idle' };
    const today = nowISO().slice(0, 10), nx = DB.events.filter(e => e.date >= today).sort((a, b) => a.date.localeCompare(b.date))[0], nxDays = nx ? Math.round((dt(nx.date) - dt(today)) / 864e5) : 0;
    return pageHeader('Kalender kegiatan', 'Kegiatan akademik, seminar, LO/LSO, dan libur FILKOM.', '', '', { figure: nx ? bandFigure(nxDays === 0 ? 'Hari ini' : nxDays, nxDays === 0 ? '' : 'hari lagi', esc(nx.title) + ', ' + esc(nx.place)) : '' }) +
      `<div class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Filter kategori">${[['', 'Semua'], ...cats.map(c => [c, c])].map(([v, l]) => `<button onclick="POR.calCat='${v}'; App.refresh()" aria-pressed="${POR.calCat === v}" class="rounded-ctl min-h-10 px-3 py-1.5 text-sm font-semibold ring-1 ring-inset ${POR.calCat === v ? 'bg-brand-700 text-white ring-brand-700' : 'bg-white text-ink-soft ring-line hover:ring-brand-500'}">${l}</button>`).join('')}</div>` +
      card(list.length ? `<ul class="divide-y divide-line">${list.map(e => `<li class="flex flex-wrap items-center gap-4 p-4">
        <div class="date-plate w-14 shrink-0 text-center"><p class="text-xs font-semibold text-white/85">${dt(e.date).toLocaleDateString('id-ID', { month: 'short' })}</p><p class="mt-0.5 font-display text-2xl font-extrabold leading-none">${dt(e.date).getDate()}</p></div>
        <div class="min-w-0 flex-1"><div class="flex items-center gap-2">${tag(e.cat, tone[e.cat])}</div><p class="mt-1 font-semibold">${esc(e.title)}</p><p class="text-sm text-ink-soft">${meta([['calendar', fmtDate(e.date)], ['clock', e.time], ['map-pin', esc(e.place)]])}</p></div>
        <div class="flex gap-2">${btn(POR.reminders.includes(e.id) ? 'Pengingat aktif' : 'Ingatkan saya', { size: 'sm', variant: POR.reminders.includes(e.id) ? 'secondary' : 'ghost', ic: POR.reminders.includes(e.id) ? 'bell-ring' : 'bell-plus', onclick: `POR.toggleRem('${e.id}')` })}${btn('.ics', { size: 'sm', variant: 'ghost', ic: 'calendar-plus', onclick: `toast('Berkas ${esc(e.title)}.ics diunduh (simulasi).','info')`, attrs: `aria-label="Tambahkan ${esc(e.title)} ke kalender"` })}</div>
      </li>`).join('')}</ul>` : emptyState('calendar-x', 'Tidak ada kegiatan', 'Belum ada kegiatan untuk kategori ini.'));
  },
});
POR.toggleRem = id => { const r = POR.reminders; r.includes(id) ? r.splice(r.indexOf(id), 1) : r.push(id); toast(r.includes(id) ? 'Pengingat dipasang. Notifikasi dikirim sehari sebelumnya.' : 'Pengingat dihapus.', 'ok'); App.refresh(); };

// ---------- Bantuan: chatbot FAQ (POR-UC-05) ----------
App.screen('bantuan', {
  title: 'Bantuan',
  render() {
    const mine = DB.tickets.filter(t => t.user === App.state.user);
    if (!POR.chat.length) POR.chat.push({ from: 'bot', text: `Halo ${esc(App.me.short)}, tulis pertanyaan Anda. Saya mencarikan jawaban dari FAQ resmi unit layanan FILKOM.` });
    return pageHeader('Bantuan', 'Tanya dulu ke FAQ. Jika belum terjawab, ajukan tiket ke unit layanan yang tepat.', linkBtn('Ajukan tiket', 'tiket-baru', { ic: 'plus', variant: 'secondary' }), '', { figure: (a => bandFigure(a.length, 'tiket aktif', a.some(t => t.slaBreached) ? a.filter(t => t.slaBreached).length + ' lewat target waktu' : 'Semua sesuai target waktu'))(mine.filter(t => t.status !== 'Selesai')) }) + `
    <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
      <section class="flex flex-col rounded-card bg-white ring-1 ring-line min-h-[380px] min-w-0" aria-label="Chatbot FAQ">
        <div class="flex items-center gap-3 border-b border-line px-4 py-3"><span class="grid h-9 w-9 place-items-center rounded-full bg-brand-700 text-white">${icon('message-circle-question', 'h-5 w-5')}</span><div><p class="font-semibold">Asisten FAQ FILKOM</p><p class="text-xs text-ink-soft">Menjawab dari FAQ resmi, maksimal 3 jawaban</p></div></div>
        <div id="chat-log" class="flex-1 space-y-3 overflow-y-auto p-4" aria-live="polite">${POR.chat.map(POR.renderMsg).join('')}${POR.chat.length === 1 ? `<div class="pt-2"><p class="mb-2 text-sm font-semibold text-ink-soft">Sering ditanyakan</p><div class="grid gap-2 sm:grid-cols-2">${[['file-text', 'Cara mencetak KHS', 'Akademik'], ['key-round', 'Lupa kata sandi SSO', 'Layanan TI'], ['users', 'Kelas penuh saat KRS', 'Akademik'], ['stamp', 'Legalisir transkrip', 'Akademik']].map(([ic, q, u]) => `<button onclick="document.getElementById('chat-q').value='${q}'; POR.ask()" class="flex min-h-14 items-center gap-3 rounded-ctl bg-ground px-3 py-2.5 text-left hover:bg-brand-50">${icon(ic, 'h-5 w-5 text-brand-700')}<span><span class="block font-semibold">${q}</span><span class="block text-xs text-ink-soft">${u}</span></span></button>`).join('')}</div></div>` : ''}</div>
        <form class="border-t border-line p-3" onsubmit="POR.ask(event)">
          <label for="chat-q" class="${labelCls}">Pertanyaan Anda</label>
          <div class="flex gap-2"><input id="chat-q" autocomplete="off" placeholder="mis. KRS tidak bisa disimpan karena kelas penuh" class="${ctlCls}">
          ${btn('', { type: 'submit', ic: 'send', attrs: 'aria-label="Kirim pertanyaan"' })}</div>
        </form>
        ${POR.chat.length > 1 ? `<div class="flex flex-wrap gap-2 px-3 pb-3">${['Cara mencetak KHS', 'Lupa kata sandi SSO', 'Kelas penuh saat KRS'].map(s => `<button onclick="document.getElementById('chat-q').value='${s}'; POR.ask()" class="min-h-10 rounded-ctl bg-ground px-3 py-2 text-sm font-medium text-ink-soft hover:bg-brand-50 hover:text-brand-700">${s}</button>`).join('')}</div>` : ''}
      </section>
      <aside class="space-y-4 min-w-0">${card(`${cardHead('Tiket saya', '<a href="#tiket" class="inline-flex min-h-10 items-center text-sm font-semibold text-brand-700 hover:underline">Semua tiket</a>')}${mine.length ? `<ul class="divide-y divide-line">${mine.slice(0, 3).map(t => `<li><a href="#tiket-detail" onclick="App.state.params={id:'${t.id}'}" class="block p-3 hover:bg-ground"><div class="flex items-center justify-between gap-2">${kode(t.id)}${badge('ticket', t.status)}</div><p class="mt-1 text-sm font-semibold">${esc(t.title)}</p>${t.slaBreached && t.status !== 'Selesai' ? `<div class="mt-1">${slaFlag()}</div>` : ''}</a></li>`).join('')}</ul>` : emptyState('inbox', 'Belum ada tiket', 'Tiket yang Anda ajukan tampil di sini.')}`)}
      ${card(`<div class="p-4 text-sm"><p class="font-semibold">Butuh ruang atau ada fasilitas rusak?</p><p class="mt-1 text-ink-soft">Langsung gunakan formulir Facility agar cepat ditangani.</p><div class="mt-3 flex flex-wrap gap-2">${linkBtn('Pinjam ruang', 'ruang', { size: 'sm', variant: 'secondary' })}${linkBtn('Lapor kerusakan', 'lapor-kerusakan', { size: 'sm', variant: 'secondary' })}</div></div>`)}</aside>
    </div>`;
  },
  after() { const l = document.getElementById('chat-log'); l && (l.scrollTop = l.scrollHeight); },
});
POR.renderMsg = m => {
  if (m.from === 'me') return `<div class="flex justify-end"><p class="max-w-[85%] rounded-2xl rounded-br-sm bg-brand-700 px-4 py-2 text-white">${esc(m.text)}</p></div>`;
  if (m.typing) return `<div class="flex"><p class="rounded-2xl bg-ground px-4 py-2 text-ink-soft">Mencari di FAQ…</p></div>`;
  let h = `<div class="flex"><div class="max-w-[92%] space-y-2"><p class="rounded-2xl rounded-bl-sm bg-ground px-4 py-2">${m.text}</p>`;
  if (m.answers) h += m.answers.map(f => `<div class="rounded-card bg-white p-3 ring-1 ring-line"><p class="font-semibold">${esc(f.q)}</p><p class="mt-1 text-sm text-ink-soft">${esc(f.a)}</p></div>`).join('');
  if (m.ask) h += m.ask === 'pending' ? `<div class="flex flex-wrap items-center gap-2 text-sm"><span class="text-ink-soft">Apakah jawaban ini membantu?</span>${btn('Membantu', { size: 'sm', variant: 'secondary', ic: 'thumbs-up', onclick: `POR.feedback(${m.idx}, true)` })}${btn('Tidak membantu', { size: 'sm', variant: 'secondary', ic: 'thumbs-down', onclick: `POR.feedback(${m.idx}, false)` })}</div>` : '';
  if (m.offer) h += `<div class="flex flex-wrap gap-2">${btn('Buat tiket dari percakapan ini', { size: 'sm', ic: 'ticket', onclick: `POR.ticketFromChat(${m.offer})` })}</div>`;
  return h + '</div></div>';
};
POR.ask = e => {
  e && e.preventDefault();
  const el = document.getElementById('chat-q'), q = el.value.trim();
  if (!q) return;
  POR.chat.push({ from: 'me', text: q }, { from: 'bot', typing: true });
  App.refresh();
  setTimeout(() => {
    POR.chat.pop();
    const words = q.toLowerCase().split(/\W+/).filter(w => w.length > 2);
    const scored = DB.faqs.map(f => ({ f, s: f.keys.filter(k => words.some(w => w.startsWith(k) || k.startsWith(w))).length })).filter(x => x.s > 0).sort((a, b) => b.s - a.s).slice(0, 3);
    const idx = POR.chat.length;
    if (scored.length) POR.chat.push({ from: 'bot', idx, q, text: `Saya menemukan ${scored.length} jawaban yang mungkin sesuai:`, answers: scored.map(x => x.f), ask: 'pending', cat: scored[0].f.cat });
    else { POR.unanswered.unshift({ q, at: nowISO(), count: 1 }); POR.chat.push({ from: 'bot', idx, q, text: 'Belum ada FAQ yang cocok dengan pertanyaan ini. Pertanyaan Anda dicatat sebagai kandidat FAQ baru. Anda bisa langsung mengajukan tiket.', offer: idx, cat: 'lainnya' }); }
    App.refresh();
  }, 650);
};
POR.feedback = (i, ok) => {
  const m = POR.chat[i]; m.ask = 'done';
  if (ok) POR.chat.push({ from: 'bot', text: 'Terima kasih. Senang bisa membantu.' });
  else POR.chat.push({ from: 'bot', text: 'Maaf jawabannya belum tepat. Saya bisa membuatkan tiket dengan judul dan deskripsi dari percakapan ini.', offer: i });
  App.refresh();
};
POR.ticketFromChat = i => {
  const m = POR.chat[i];
  POR.draft = { cat: m.cat === 'ruang' ? '' : m.cat, title: m.q.length > 60 ? m.q.slice(0, 57) + '…' : m.q.charAt(0).toUpperCase() + m.q.slice(1), desc: `Pertanyaan di chatbot: "${m.q}". Jawaban FAQ belum menyelesaikan masalah saya.`, fromChat: true };
  App.go('tiket-baru');
};

// ---------- Ajukan tiket (POR-UC-06) ----------
App.screen('tiket-baru', {
  title: 'Ajukan tiket',
  render() {
    const d = POR.draft || { cat: '', title: '', desc: '' }, c = POR.cat(d.cat);
    return pageHeader('Ajukan tiket', 'Tiket langsung diteruskan ke unit layanan sesuai kategori.', '', { label: 'Bantuan', route: 'bantuan' }) + `
    <form id="tk-form" novalidate onsubmit="POR.submitTicket(event)" class="max-w-2xl rounded-card bg-white ring-1 ring-line p-4 sm:p-5 space-y-4">
      ${d.fromChat ? banner('info', 'message-circle', 'Diisi dari percakapan chatbot', 'Periksa dan lengkapi sebelum mengirim.') : ''}
      ${select('tk-cat', 'Kategori', DB.ticket_categories.map(x => [x.id, x.name]), { value: d.cat, req: true, placeholder: 'Pilih kategori', attrs: `onchange="POR.draft=Object.assign(POR.draft||{}, {cat:this.value, title:document.getElementById('tk-title').value, desc:document.getElementById('tk-desc').value}); App.refresh()"` })}
      ${c && c.redirect ? banner('info', 'arrow-right-left', c.redirect === 'booking' ? 'Peminjaman ruang ditangani modul Facility' : 'Kerusakan fasilitas ditangani modul Facility', 'Anda diarahkan ke formulir Facility dengan isian terbawa. Tiket helpdesk tidak dibuat, jadi tidak ada laporan ganda.', btn('Lanjut ke formulir', { size: 'sm', ic: 'arrow-right', onclick: `POR.toFac('${c.redirect}')` })) : ''}
      ${c && !c.redirect ? `<p class="-mt-2 text-sm text-ink-soft">${icon('route', 'inline h-4 w-4 -mt-0.5')} Diteruskan ke <b>${c.unit ? DB.units[c.unit] : 'Admin Portal (triase)'}</b> · target selesai ${c.slaDays} hari kerja</p>` : ''}
      <div class="${c && c.redirect ? 'opacity-50 pointer-events-none' : ''} space-y-4" ${c && c.redirect ? 'aria-hidden="true"' : ''}>
        ${input('tk-title', 'Judul', { value: d.title, req: true, ph: 'Ringkas, mis. KRS tidak bisa disimpan' })}
        ${textarea('tk-desc', 'Deskripsi', { value: d.desc, req: true, rows: 5, ph: 'Jelaskan masalah, kapan terjadi, dan apa yang sudah dicoba.' })}
        ${field('tk-files', 'Lampiran <span class="font-normal text-ink-mute">(opsional)</span>', `<input id="tk-files" type="file" multiple accept=".pdf,.jpg,.jpeg,.png" onchange="POR.checkFiles(this)" class="block w-full text-sm file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">`, { hint: 'Maksimal 3 berkas PDF, JPG, atau PNG, masing-masing 5 MB.' })}
        ${btn('Kirim tiket', { type: 'submit', ic: 'send' })}
      </div>
    </form>`;
  },
});
POR.toFac = kind => { POR.draft = null; if (kind === 'booking') App.go('ruang'); else { DMG.fromHelpdesk = true; App.go('lapor-kerusakan'); } };
POR.checkFiles = el => { const fs = [...el.files]; const bad = fs.length > 3 ? 'Maksimal 3 berkas.' : fs.some(f => f.size > 5 * 1024 * 1024) ? 'Setiap berkas maksimal 5 MB.' : fs.some(f => !/\.(pdf|jpe?g|png)$/i.test(f.name)) ? 'Hanya PDF, JPG, atau PNG.' : ''; setFieldError('tk-files', bad); if (bad) el.value = ''; };
POR.submitTicket = e => {
  e.preventDefault();
  const cat = document.getElementById('tk-cat').value, title = document.getElementById('tk-title').value.trim(), desc = document.getElementById('tk-desc').value.trim();
  setFieldError('tk-cat', cat ? '' : 'Pilih kategori.'); setFieldError('tk-title', title ? '' : 'Judul wajib diisi.'); setFieldError('tk-desc', desc ? '' : 'Deskripsi wajib diisi.');
  if (!cat || !title || !desc) { document.getElementById(!cat ? 'tk-cat' : !title ? 'tk-title' : 'tk-desc').focus(); return; }
  const c = POR.cat(cat), files = [...document.getElementById('tk-files').files].map(f => `${f.name} (${Math.round(f.size / 1024)} KB)`);
  const t = { id: newId('TK'), user: App.state.user, cat, unit: c.unit, title, desc, status: 'Diajukan', createdAt: nowISO(), slaBreached: false, rating: null, attachments: files, comments: [],
    history: [{ at: nowISO(), text: c.unit ? `Tiket diajukan, masuk antrean ${DB.units[c.unit]}` : 'Tiket diajukan, masuk antrean triase admin' }] };
  DB.tickets.unshift(t); POR.draft = null;
  App.notify(App.state.user, { key: t.id, src: 'Portal', level: 'Info', title: `Tiket ${t.id} diterima`, body: `${title}. Diteruskan ke ${c.unit ? DB.units[c.unit] : 'Admin Portal'}.`, link: { route: 'tiket-detail', id: t.id } });
  modal({ title: 'Tiket terkirim', body: `<div class="text-center"><div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-ok-bg text-ok-fg icon-lg">${icon('circle-check')}</div><p class="mt-3">Nomor tiket Anda</p><p class="font-mono text-2xl font-bold tracking-wide">${t.id}</p><p class="mt-2 text-sm text-ink-soft">Status <b>Diajukan</b> · ditangani ${c.unit ? DB.units[c.unit] : 'Admin Portal'} · target ${c.slaDays} hari kerja. Konfirmasi juga dikirim ke email UB Anda.</p></div>`,
    actions: btn('Lihat tiket', { onclick: `closeModal(); App.go('tiket-detail',{id:'${t.id}'})` }) });
};

// ---------- Tiket saya (POR-UC-07) ----------
App.screen('tiket', {
  title: 'Tiket saya', list: true,
  render() {
    const mine = DB.tickets.filter(t => t.user === App.state.user);
    const list = mine.filter(t => POR.ticketTab === 'aktif' ? t.status !== 'Selesai' : t.status === 'Selesai');
    return pageHeader('Tiket saya', 'Pantau status, balas komentar petugas, dan beri rating setelah selesai.', linkBtn('Ajukan tiket', 'tiket-baru', { ic: 'plus' })) +
      card(tabs([['aktif', `Aktif (${mine.filter(t => t.status !== 'Selesai').length})`], ['selesai', `Selesai (${mine.filter(t => t.status === 'Selesai').length})`]], POR.ticketTab, 'POR.setTicketTab') + (list.length ? `<ul class="divide-y divide-line">${list.map(t => `
        <li><a href="#tiket-detail" onclick="App.state.params={id:'${t.id}'}" class="flex flex-wrap items-start justify-between gap-2 p-4 hover:bg-ground">
          <div class="min-w-0"><p class="font-semibold">${esc(t.title)}</p><p class="mt-1 text-sm text-ink-soft">${meta([kode(t.id), ['tag', esc(POR.cat(t.cat).name)], ['inbox', t.unit ? DB.units[t.unit] : 'Triase']])}</p><p class="text-xs text-ink-mute">Diperbarui ${relTime(t.history[t.history.length - 1].at)}</p></div>
          <div class="flex flex-wrap items-center gap-2">${t.slaBreached && t.status !== 'Selesai' ? slaFlag() : ''}${badge('ticket', t.status)}${t.status === 'Selesai' && !t.rating ? tag('Beri rating', 'warn', 'star') : ''}</div>
        </a></li>`).join('')}</ul>` : emptyState('inbox', POR.ticketTab === 'aktif' ? 'Tidak ada tiket aktif' : 'Belum ada tiket selesai', 'Coba tanya chatbot dulu; banyak pertanyaan sudah ada jawabannya.', linkBtn('Buka bantuan', 'bantuan', { variant: 'secondary' }))));
  },
});
POR.setTicketTab = t => { POR.ticketTab = t; App.refresh(); };

// ---------- Detail tiket (pengaju dan petugas) ----------
App.screen('tiket-detail', {
  title: 'Detail tiket',
  render(p) {
    const t = DB.tickets.find(x => x.id === p.id);
    if (!t) return card(emptyState('file-question', 'Tiket tidak ditemukan', 'Nomor tiket tidak dikenal.', linkBtn('Tiket saya', 'tiket', { variant: 'secondary' })));
    const owner = t.user === App.state.user, staff = (App.has('petugas') && App.me.unit === t.unit) || App.has('admin_portal');
    if (!owner && !staff) return App.routes['akses-ditolak'].render();
    const daysSince = t.doneAt ? (dt(nowISO()) - dt(t.doneAt)) / 864e5 : 99;
    const canReopen = owner && t.status === 'Selesai' && daysSince <= 7;
    const who = id => DB.users[id] ? DB.users[id].name : (t.userName || 'Pengaju');
    return pageHeader(esc(t.title), meta([kode(t.id), ['tag', esc(POR.cat(t.cat).name)]]), '', owner ? { label: 'Tiket saya', route: 'tiket' } : { label: 'Antrean tiket', route: App.has('admin_portal') ? 'triase' : 'antrean-tiket' }) + `
    <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
      <div class="space-y-5 min-w-0">
        ${owner && t.status === 'Selesai' && !t.rating ? card(`<form class="p-4" onsubmit="POR.rate(event,'${t.id}')"><p class="font-semibold">Bagaimana penanganan tiket ini?</p><fieldset class="mt-2"><legend class="sr-only">Rating 1 sampai 5</legend><div class="flex gap-1" id="stars">${[1, 2, 3, 4, 5].map(n => `<label class="cursor-pointer"><input type="radio" name="star" value="${n}" class="peer sr-only" onchange="POR.paintStars(${n})"><span data-star="${n}" class="grid h-10 w-10 place-items-center rounded-ctl text-slate-300 ring-1 ring-line peer-focus-visible:ring-2 peer-focus-visible:ring-warn-solid">${icon('star', 'h-6 w-6')}</span><span class="sr-only">${n} bintang</span></label>`).join('')}</div></fieldset><div class="mt-3">${textarea('rt-note', 'Komentar <span class="font-normal text-ink-mute">(opsional)</span>', { rows: 2 })}</div><div class="mt-3">${btn('Kirim rating', { type: 'submit', size: 'sm' })}</div></form>`, 'ring-2 ring-warn-line') : ''}
        ${card(`<div class="p-4 sm:p-5"><p class="whitespace-pre-line">${esc(t.desc)}</p>${t.attachments.length ? `<div class="mt-3 flex flex-wrap gap-2">${t.attachments.map(a => `<span class="inline-flex items-center gap-2 rounded-ctl bg-ground px-3 py-1.5 text-sm">${icon('paperclip', 'h-4 w-4')}${esc(a)}</span>`).join('')}</div>` : ''}</div>`)}
        ${card(`${cardHead('Percakapan')}<ul class="space-y-3 p-4">${t.comments.length ? t.comments.map(c => `<li class="flex gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full ${c.by === t.user ? 'bg-brand-100 text-brand-800' : 'bg-ok-bg text-ok-fg'} text-sm font-bold">${esc(who(c.by)[0])}</span><div class="min-w-0"><p class="text-sm"><b>${esc(who(c.by))}</b> <span class="text-ink-mute">· ${fmtDT(c.at)}</span></p><p class="mt-0.5">${esc(c.text)}</p></div></li>`).join('') : '<li class="text-sm text-ink-soft">Belum ada komentar.</li>'}</ul>
          ${t.status !== 'Selesai' || staff ? `<form class="border-t border-line p-3" onsubmit="POR.comment(event,'${t.id}')"><label for="cm" class="${labelCls}">Balas di percakapan</label><div class="flex gap-2"><input id="cm" class="${ctlCls}">${btn('Kirim', { type: 'submit', size: 'sm' })}</div></form>` : ''}`)}
      </div>
      <aside class="space-y-4 min-w-0">
        ${card(`<div class="p-4 space-y-3"><div class="flex flex-wrap gap-2">${badge('ticket', t.status)}${t.slaBreached && t.status !== 'Selesai' ? slaFlag() : ''}</div>
          <dl class="grid gap-3">${kv('Unit', t.unit ? DB.units[t.unit] : 'Belum ditentukan (triase)')}${kv('Target SLA', POR.slaDue(t))}${kv('Diajukan', fmtDT(t.createdAt) + (staff ? ' oleh ' + esc(who(t.user)) : ''))}${t.rating ? kv('Rating', '★'.repeat(t.rating) + '<span class="text-slate-300">' + '★'.repeat(5 - t.rating) + '</span>') : ''}</dl>
          ${canReopen ? `<div class="border-t border-line pt-3"><p class="text-sm text-ink-soft mb-2">Masih bermasalah? Tiket bisa dibuka kembali sampai 7 hari setelah selesai.</p>${btn('Buka kembali', { variant: 'secondary', size: 'sm', ic: 'rotate-ccw', onclick: `POR.reopen('${t.id}')` })}</div>` : ''}
          ${owner && t.status === 'Selesai' && !canReopen ? '<p class="text-xs text-ink-mute border-t border-line pt-3">Lebih dari 7 hari sejak selesai. Ajukan tiket baru bila masalah berulang.</p>' : ''}
        </div>`)}
        ${staff ? card(`${cardHead('Tindakan petugas')}<div class="p-4 space-y-2">
          ${t.status === 'Diajukan' ? btn('Mulai proses', { ic: 'play', cls: 'w-full', onclick: `POR.setStatus('${t.id}','Diproses')` }) : ''}
          ${t.status === 'Diproses' ? btn('Tandai selesai', { ic: 'check', cls: 'w-full', onclick: `POR.setStatus('${t.id}','Selesai')` }) : ''}
          ${t.status !== 'Selesai' ? btn('Pindahkan ke unit lain', { variant: 'secondary', ic: 'arrow-right-left', cls: 'w-full', onclick: `POR.moveUnit('${t.id}')` }) : ''}
        </div>`) : ''}
        ${card(`${cardHead('Riwayat')}<ol class="relative space-y-3 p-4 text-sm">${t.history.slice().reverse().map(h => `<li class="flex gap-3"><span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-500"></span><div><p>${esc(h.text)}</p><p class="text-xs text-ink-mute">${fmtDT(h.at)}</p></div></li>`).join('')}</ol>`)}
      </aside>
    </div>`;
  },
});
POR.paintStars = n => document.querySelectorAll('[data-star]').forEach(s => { const on = Number(s.dataset.star) <= n; s.classList.toggle('text-warn-solid', on); s.classList.toggle('bg-warn-bg', on); s.classList.toggle('text-slate-300', !on); });
POR.rate = (e, id) => {
  e.preventDefault(); const v = (e.target.querySelector('input[name=star]:checked') || {}).value;
  if (!v) { toast('Pilih jumlah bintang dulu.', 'warn'); return; }
  const t = DB.tickets.find(x => x.id === id); t.rating = Number(v); t.history.push({ at: nowISO(), text: `Pengaju memberi rating ${v}/5` });
  toast('Terima kasih. Rating Anda membantu unit layanan berbenah.', 'ok'); App.refresh();
};
POR.comment = (e, id) => {
  e.preventDefault(); const el = document.getElementById('cm'), txt = el.value.trim(); if (!txt) return;
  const t = DB.tickets.find(x => x.id === id); t.comments.push({ by: App.state.user, at: nowISO(), text: txt });
  if (t.user !== App.state.user && DB.users[t.user]) App.notify(t.user, { src: 'Portal', level: 'Info', title: `Komentar baru di tiket ${t.id}`, body: `${App.me.name}: "${txt.slice(0, 60)}"`, link: { route: 'tiket-detail', id } });
  App.refresh();
};
POR.setStatus = (id, s) => {
  const t = DB.tickets.find(x => x.id === id); t.status = s; if (s === 'Selesai') { t.doneAt = nowISO(); t.rating = null; }
  t.history.push({ at: nowISO(), text: `Status menjadi ${s} oleh ${App.me.name}` });
  if (DB.users[t.user]) App.notify(t.user, { key: id + ':' + s + ':' + t.history.length, src: 'Portal', level: 'Info', title: `Tiket ${id}: ${s}`, body: s === 'Selesai' ? 'Tiket selesai. Beri rating penanganan, atau buka kembali dalam 7 hari bila masih bermasalah.' : `${t.title} sedang diproses ${DB.units[t.unit]}.`, link: { route: 'tiket-detail', id } });
  toast(`Tiket ${id} → ${s}. Pengaju sudah diberi tahu.`, 'ok'); App.refresh();
};
POR.reopen = id => modal({ title: 'Buka kembali tiket', body: textarea('ro-reason', 'Apa yang masih bermasalah?', { req: true, rows: 3 }), actions: btn('Batal', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Buka kembali', { onclick: `POR.doReopen('${id}')` }) });
POR.doReopen = id => {
  const r = document.getElementById('ro-reason').value.trim(); if (!r) { setFieldError('ro-reason', 'Jelaskan alasannya agar petugas bisa menindaklanjuti.'); return; }
  const t = DB.tickets.find(x => x.id === id); Object.assign(t, { status: 'Diproses', doneAt: null }); t.history.push({ at: nowISO(), text: 'Dibuka kembali oleh pengaju: ' + r }); t.comments.push({ by: App.state.user, at: nowISO(), text: r });
  closeModal(); toast('Tiket dibuka kembali dan kembali ke status Diproses.', 'ok'); App.refresh();
};
POR.moveUnit = id => {
  const t = DB.tickets.find(x => x.id === id);
  modal({ title: 'Pindahkan tiket ' + id, body: `<div class="space-y-3">${select('mv-unit', 'Unit tujuan', Object.entries(DB.units).filter(([k]) => k !== t.unit), { req: true, placeholder: 'Pilih unit' })}${textarea('mv-reason', 'Alasan pemindahan', { req: true, rows: 3, ph: 'mis. Masalah jaringan, bukan KRS.' })}</div><p class="mt-3 text-sm text-ink-soft">Riwayat mencatat pemindahan dan pengaju diberi tahu.</p>`,
    actions: btn('Batal', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Pindahkan', { onclick: `POR.doMove('${id}')` }) });
};
POR.doMove = id => {
  const u = document.getElementById('mv-unit').value, r = document.getElementById('mv-reason').value.trim();
  setFieldError('mv-unit', u ? '' : 'Pilih unit tujuan.'); setFieldError('mv-reason', r ? '' : 'Alasan wajib diisi.'); if (!u || !r) return;
  const t = DB.tickets.find(x => x.id === id), from = t.unit ? DB.units[t.unit] : 'Triase';
  t.unit = u; t.history.push({ at: nowISO(), text: `Dipindahkan dari ${from} ke ${DB.units[u]}: ${r}` });
  if (DB.users[t.user]) App.notify(t.user, { src: 'Portal', level: 'Info', title: `Tiket ${id} dipindahkan`, body: `Kini ditangani ${DB.units[u]}.`, link: { route: 'tiket-detail', id } });
  closeModal(); toast(`Tiket dipindahkan ke ${DB.units[u]}.`, 'ok'); App.go(App.has('admin_portal') ? 'triase' : 'antrean-tiket');
};

// ---------- Petugas: antrean tiket unit (POR-UC-14) ----------
App.screen('antrean-tiket', {
  title: 'Antrean tiket', list: true, roles: ['petugas'],
  render() {
    const unit = App.me.unit, all = DB.tickets.filter(t => t.unit === unit);
    const open = all.filter(t => t.status !== 'Selesai').sort((a, b) => (b.slaBreached - a.slaBreached) || a.createdAt.localeCompare(b.createdAt));
    // Keputusan di layar ini: tiket mana yang ditangani dulu. Urutan (lewat SLA di atas) menjawabnya; tidak perlu kartu angka.
    const late = open.filter(t => t.slaBreached).length;
    return pageHeader('Antrean tiket', `Unit ${DB.units[unit]}: <b class="text-ink">${open.length} tiket terbuka</b>${late ? `, <b class="text-bad-fg">${late} lewat SLA</b> ditaruh paling atas` : ''}. Sisanya terurut dari yang paling lama menunggu.`) +
      card(open.length ? `<div class="scroll-x"><table class="w-full min-w-[720px] text-sm"><thead class="bg-ground text-left text-sm font-semibold text-ink-soft"><tr><th class="px-4 py-2">Tiket</th><th class="px-4 py-2">Kategori</th><th class="px-4 py-2">Pengaju</th><th class="px-4 py-2">Masuk</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"><span class="sr-only">Aksi</span></th></tr></thead><tbody>${open.map(t => `
        <tr class="border-t border-line ${t.slaBreached ? 'bg-bad-bg/40' : ''}">
          <td class="px-4 py-3"><a href="#tiket-detail" onclick="App.state.params={id:'${t.id}'}" class="font-semibold text-brand-700 hover:underline">${esc(t.title)}</a><p class="mt-0.5">${kode(t.id)}</p>${t.note ? `<p class="text-xs text-warn-fg">${esc(t.note)}</p>` : ''}</td>
          <td class="px-4 py-3">${esc(POR.cat(t.cat).name)}</td><td class="px-4 py-3">${esc(DB.users[t.user] ? DB.users[t.user].name : t.userName)}</td><td class="px-4 py-3 whitespace-nowrap">${relTime(t.createdAt)}</td>
          <td class="px-4 py-3"><div class="flex flex-wrap gap-1">${badge('ticket', t.status)}${t.slaBreached ? slaFlag() : ''}</div></td>
          <td class="px-4 py-3 text-right">${btn('Buka', { size: 'sm', variant: 'secondary', onclick: `App.go('tiket-detail',{id:'${t.id}'})` })}</td>
        </tr>`).join('')}</tbody></table></div>` : emptyState('inbox', 'Antrean kosong', 'Tidak ada tiket terbuka untuk unit Anda.'));
  },
});

// ---------- Admin Portal: triase (POR-F-28) ----------
App.screen('triase', {
  title: 'Triase tiket', list: true, roles: ['admin_portal'],
  render() {
    const list = DB.tickets.filter(t => !t.unit && t.status !== 'Selesai');
    return pageHeader('Triase tiket', 'Tiket kategori Lainnya atau tanpa aturan routing. Teruskan ke unit yang tepat.', linkBtn('Routing & SLA', 'routing', { variant: 'secondary', ic: 'route' })) +
      card(list.length ? `<ul class="divide-y divide-line">${list.map(t => `<li class="grid gap-3 p-4 md:grid-cols-[1fr_260px] md:items-center">
        <div class="min-w-0"><p class="font-semibold">${esc(t.title)}</p><p class="text-sm text-ink-soft">${esc(t.desc)}</p><p class="text-xs text-ink-mute mt-1">${meta([kode(t.id), ['user', esc(t.userName || '')], ['clock', relTime(t.createdAt)]])}</p></div>
        <div><label for="tr-${t.id}" class="${labelCls}">Teruskan ke unit</label><div class="flex gap-2"><select id="tr-${t.id}" class="${ctlCls} !py-2 text-sm"><option value="">Pilih unit</option>${Object.entries(DB.units).map(([k, v]) => `<option value="${k}">${v}</option>`).join('')}</select>${btn('Teruskan', { size: 'sm', onclick: `POR.assign('${t.id}')` })}</div></div>
      </li>`).join('')}</ul>` : emptyState('check-check', 'Triase bersih', 'Semua tiket sudah punya unit penanganan.'));
  },
});
POR.assign = id => { const u = document.getElementById('tr-' + id).value; if (!u) { toast('Pilih unit tujuan dulu.', 'warn'); return; } const t = DB.tickets.find(x => x.id === id); t.unit = u; t.history.push({ at: nowISO(), text: `Diteruskan admin ke ${DB.units[u]}` }); toast(`Tiket ${id} diteruskan ke ${DB.units[u]}.`, 'ok'); App.refresh(); };

// ---------- Admin Portal: routing, SLA, kandidat FAQ (POR-UC-12) ----------
App.screen('routing', {
  title: 'Routing & SLA', list: true, roles: ['admin_portal'],
  render() {
    const cats = DB.ticket_categories.filter(c => !c.redirect);
    return pageHeader('Routing dan SLA', 'Perubahan berlaku untuk tiket baru tanpa deploy ulang dan tercatat di audit log.') +
      card(`<div class="scroll-x"><table class="w-full min-w-[620px] text-sm"><thead class="bg-ground text-left text-sm font-semibold text-ink-soft"><tr><th class="px-4 py-2">Kategori</th><th class="px-4 py-2">Unit tujuan</th><th class="px-4 py-2 w-40">SLA (hari kerja)</th></tr></thead><tbody>${cats.map(c => `
        <tr class="border-t border-line"><td class="px-4 py-2.5 font-medium">${esc(c.name)}</td>
        <td class="px-4 py-2.5"><label for="rt-${c.id}" class="sr-only">Unit untuk ${esc(c.name)}</label><select id="rt-${c.id}" class="${ctlCls} !py-1.5 text-sm"><option value="">Triase admin</option>${Object.entries(DB.units).map(([k, v]) => `<option value="${k}" ${c.unit === k ? 'selected' : ''}>${v}</option>`).join('')}</select></td>
        <td class="px-4 py-2.5"><label for="sla-${c.id}" class="sr-only">SLA ${esc(c.name)}</label><input id="sla-${c.id}" type="number" min="1" value="${c.slaDays}" class="${ctlCls} !py-1.5 text-sm"></td></tr>`).join('')}
        <tr class="border-t border-line bg-ground/60"><td class="px-4 py-2.5 text-ink-soft">Peminjaman ruang, Kerusakan fasilitas</td><td colspan="2" class="px-4 py-2.5 text-ink-soft">Diarahkan ke formulir Facility (tidak membuat tiket)</td></tr>
      </tbody></table></div><div class="flex justify-end border-t border-line p-3">${btn('Simpan perubahan', { ic: 'save', onclick: 'POR.saveRouting()' })}</div>`) + `
      <div class="mt-5 grid gap-5 lg:grid-cols-2">
        ${card(`${cardHead('Kandidat FAQ dari pertanyaan tak terjawab')}<ul class="divide-y divide-line">${POR.unanswered.map((u, i) => `<li class="flex items-center justify-between gap-3 p-4"><div class="min-w-0"><p class="font-medium">"${esc(u.q)}"</p><p class="text-xs text-ink-mute">${u.count}× ditanyakan · terakhir ${relTime(u.at)}</p></div>${btn('Jadikan FAQ', { size: 'sm', variant: 'secondary', onclick: `POR.unanswered.splice(${i},1); toast('Draf FAQ dibuat. Lengkapi jawaban dan pilih unit pemilik.','ok'); App.refresh()` })}</li>`).join('') || '<li class="p-4 text-sm text-ink-soft">Tidak ada kandidat.</li>'}</ul>`)}
        ${card(`${cardHead('Audit log routing')}<ul class="divide-y divide-line text-sm">${POR.routingAudit.map(a => `<li class="p-4"><p>${esc(a.text)}</p><p class="text-xs text-ink-mute">${esc(a.by)} · ${fmtDT(a.at)}</p></li>`).join('')}</ul>`)}
      </div>`;
  },
});
POR.saveRouting = () => {
  let n = 0;
  DB.ticket_categories.filter(c => !c.redirect).forEach(c => {
    const u = document.getElementById('rt-' + c.id).value || null, s = Number(document.getElementById('sla-' + c.id).value);
    if (u !== c.unit || s !== c.slaDays) { POR.routingAudit.unshift({ at: nowISO(), by: App.me.name, text: `${c.name}: ${c.unit ? DB.units[c.unit] : 'Triase'} → ${u ? DB.units[u] : 'Triase'}, SLA ${c.slaDays} → ${s} hari` }); c.unit = u; c.slaDays = s; n++; }
  });
  toast(n ? `${n} aturan diperbarui dan berlaku untuk tiket baru.` : 'Tidak ada perubahan.', n ? 'ok' : 'info'); App.refresh();
};

// ---------- Penerbit: buat pengumuman, statistik, antrean LO/LSO (POR-UC-09, 10) ----------
const PRODI = { 'Teknik Informatika': 2310, 'Sistem Informasi': 1180, 'Teknik Komputer': 620, 'Pendidikan Teknologi Informasi': 540, 'Teknologi Informasi': 362 };
App.screen('penerbit-buat', {
  title: 'Pengumuman', roles: ['penerbit'],
  render() {
    const mine = DB.announcements.slice().sort((a, b) => b.publishedAt.localeCompare(a.publishedAt));
    return pageHeader('Pengumuman', 'Terbitkan pengumuman tertarget dan pantau berapa yang sudah membaca.') + card(tabs([['buat', 'Buat pengumuman'], ['statistik', 'Statistik baca'], ['lolso', `Antrean LO/LSO (${DB.lolso_submissions.filter(s => s.status === 'Menunggu').length})`]], POR.pubTab, 'POR.setPubTab') + (
      POR.pubTab === 'buat' ? `<form id="pub" novalidate onsubmit="POR.previewPublish(event)" class="grid gap-4 p-4 sm:p-5 lg:grid-cols-[1fr_300px]">
        <div class="space-y-4 min-w-0">
          ${input('p-title', 'Judul', { req: true, ph: 'mis. Perubahan jadwal UAS' })}
          ${textarea('p-body', 'Isi pengumuman', { req: true, rows: 6 })}
          <div class="grid gap-3 sm:grid-cols-2">${select('p-cat', 'Kategori', ['Akademik', 'Keuangan', 'Umum', 'Kegiatan LO/LSO'], { req: true })}${input('p-exp', 'Berlaku sampai', { type: 'date', hint: 'Kosongkan bila tidak kedaluwarsa' })}</div>
          ${field('p-file', 'Lampiran <span class="font-normal text-ink-mute">(opsional)</span>', `<input id="p-file" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700" onchange="if(this.files[0]&&this.files[0].size>10485760){setFieldError('p-file','Lampiran maksimal 10 MB.'); this.value=''} else setFieldError('p-file','')">`, { hint: 'PDF, JPG, atau PNG, maksimal 10 MB' })}
        </div>
        <div class="space-y-4 rounded-card bg-ground p-4 h-fit">
          <p class="font-semibold">Audiens</p>
          ${select('p-prodi', 'Program studi', ['Semua', ...Object.keys(PRODI)])}
          ${select('p-ang', 'Angkatan', ['Semua', '2026', '2025', '2024', '2023', '2022'])}
          ${select('p-peran', 'Peran', ['Mahasiswa', 'Dosen & tendik', 'Semua'])}
          ${checkbox('p-wajib', 'Tandai Wajib dibaca', { hint: 'Tampil paling atas sampai dibaca; notifikasi tidak bisa dimatikan penerima.' })}
          ${select('p-when', 'Waktu terbit', [['now', 'Terbitkan sekarang'], ['later', 'Jadwalkan']], { attrs: `onchange="document.getElementById('wrap-p-at').classList.toggle('hidden', this.value!=='later')"` })}
          <div id="wrap-p-at" class="hidden">${input('p-at', 'Tanggal dan jam terbit', { type: 'datetime-local', value: '2026-11-24T08:00' })}</div>
          ${btn('Terbitkan', { type: 'submit', ic: 'send', cls: 'w-full' })}
        </div>
      </form>`
      : POR.pubTab === 'statistik' ? `<div class="scroll-x"><table class="w-full min-w-[620px] text-sm"><thead class="bg-ground text-left text-sm font-semibold text-ink-soft"><tr><th class="px-4 py-2">Pengumuman</th><th class="px-4 py-2 text-right">Penerima</th><th class="px-4 py-2 text-right">Pembaca</th><th class="px-4 py-2 w-48">Dibaca</th></tr></thead><tbody>${mine.map(a => { const pct = a.recipients ? Math.round(a.readers / a.recipients * 100) : 0; return `<tr class="border-t border-line"><td class="px-4 py-3"><a href="#pengumuman" onclick="App.state.params={id:'${a.id}'}" class="font-semibold text-brand-700 hover:underline">${esc(a.title)}</a><p class="text-xs text-ink-soft">${a.scheduled && a.publishedAt > nowISO() ? 'Terjadwal ' + fmtDT(a.publishedAt) : fmtDT(a.publishedAt)}${a.wajib ? ' · Wajib' : ''}</p></td><td class="px-4 py-3 text-right tabular">${a.recipients.toLocaleString('id-ID')}</td><td class="px-4 py-3 text-right tabular">${a.readers.toLocaleString('id-ID')}</td><td class="px-4 py-3"><div class="flex items-center gap-2">${progress(a.readers, a.recipients, 'bg-brand-600', 'Persentase dibaca')}<span class="w-10 text-right tabular font-semibold">${pct}%</span></div></td></tr>`; }).join('')}</tbody></table></div>`
      : `<ul class="divide-y divide-line">${DB.lolso_submissions.map(s => `<li class="flex flex-wrap items-center justify-between gap-3 p-4"><div><p class="font-semibold">${esc(s.title)}</p><p class="text-sm text-ink-soft">${esc(s.org)} · diajukan ${relTime(s.submittedAt)}</p></div>${s.status === 'Menunggu' ? `<div class="flex gap-2">${btn('Tolak', { size: 'sm', variant: 'dangerSoft', onclick: `s=DB.lolso_submissions.find(x=>x.id==='${s.id}'); s.status='Ditolak'; toast('Ditolak. Pengurus menerima alasan lewat notifikasi.','ok'); App.refresh()` })}${btn('Setujui dan terbitkan', { size: 'sm', onclick: `s=DB.lolso_submissions.find(x=>x.id==='${s.id}'); s.status='Disetujui'; toast('Kegiatan LO/LSO disetujui dan terbit.','ok'); App.refresh()` })}</div>` : tag(s.status, s.status === 'Disetujui' ? 'ok' : 'bad')}</li>`).join('')}</ul>`));
  },
});
POR.setPubTab = t => { POR.pubTab = t; App.refresh(); };
POR.estimate = (prodi, ang, peran) => {
  let m = prodi === 'Semua' ? Object.values(PRODI).reduce((a, b) => a + b, 0) : PRODI[prodi];
  if (ang !== 'Semua') m = Math.round(m / 5);
  return peran === 'Mahasiswa' ? m : peran === 'Dosen & tendik' ? 170 : m + 170;
};
POR.previewPublish = e => {
  e.preventDefault();
  const g = id => document.getElementById(id), title = g('p-title').value.trim(), body = g('p-body').value.trim();
  setFieldError('p-title', title ? '' : 'Judul wajib diisi.'); setFieldError('p-body', body ? '' : 'Isi pengumuman wajib diisi.');
  if (!title || !body) return;
  const a = { prodi: g('p-prodi').value, angkatan: g('p-ang').value, peran: g('p-peran').value };
  const n = POR.estimate(a.prodi, a.angkatan, a.peran), later = g('p-when').value === 'later';
  POR.pending = { title, body, cat: g('p-cat').value, audience: a, wajib: g('p-wajib').checked, expiresAt: g('p-exp').value || null, publishedAt: later ? g('p-at').value : nowISO(), scheduled: later, recipients: n };
  modal({ title: 'Konfirmasi penerbitan', body: `<p class="text-sm text-ink-soft">Perkiraan penerima</p><p class="font-display text-3xl font-bold tabular">${n.toLocaleString('id-ID')} orang</p><p class="mt-1 text-sm">${a.prodi} · angkatan ${a.angkatan} · ${a.peran}</p>${POR.pending.wajib ? `<div class="mt-3">${banner('warn', 'badge-alert', 'Ditandai Wajib', 'Tampil paling atas di beranda penerima sampai dibaca.')}</div>` : ''}<p class="mt-3 text-sm text-ink-soft">${later ? 'Terbit otomatis ' + fmtDT(POR.pending.publishedAt) + '. Sebelum waktu itu penerima belum bisa melihatnya.' : 'Langsung terbit setelah dikonfirmasi.'}</p>`,
    actions: btn('Ubah lagi', { variant: 'secondary', onclick: 'closeModal()' }) + btn(later ? 'Jadwalkan' : 'Terbitkan sekarang', { onclick: 'POR.publish()' }) });
};
POR.publish = () => {
  const p = POR.pending, an = { id: 'an-' + (++__seq), publisher: App.me.name, attachment: null, readers: 0, ...p };
  DB.announcements.unshift(an);
  if (!p.scheduled) Object.keys(DB.users).forEach(uid => { const save = App.state.user; App.state.user = uid; const ok = POR.forMe(an); App.state.user = save; if (ok && uid !== save) App.notify(uid, { key: an.id, src: 'Portal', level: p.wajib ? 'Penting' : 'Info', title: (p.wajib ? 'Pengumuman Wajib: ' : 'Pengumuman: ') + p.title, body: App.me.name, link: { route: 'pengumuman', id: an.id } }); });
  closeModal(); toast(p.scheduled ? 'Pengumuman dijadwalkan.' : `Pengumuman terbit untuk ${p.recipients.toLocaleString('id-ID')} penerima.`, 'ok');
  POR.pubTab = 'statistik'; App.refresh();
};
