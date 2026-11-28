// Shell aplikasi: sesi, peran, navigasi berbasis peran, router hash, notifikasi lintas modul.

const App = {
  routes: {},
  state: {
    user: null,
    route: 'masuk',
    params: {},
    loading: false,
    demo: { akademikDown: false, aiOff: false, offline: false, serverError: false, earlyWarning: false, ssoDown: false },
    lastActive: Date.now(),
  },

  // ---------- registrasi layar ----------
  screen(name, def) { this.routes[name] = def; },

  // ---------- sesi ----------
  get me() { return DB.users[this.state.user]; },
  has(...roles) { const u = this.me; return !!u && roles.some(r => u.roles.includes(r)); },
  login(uid) {
    this.state.user = uid;
    closeModal();
    toast(`Masuk sebagai ${esc(DB.users[uid].name)} (${esc(DB.users[uid].persona)})`, 'ok');
    this.go(this.homeFor(uid));
  },
  logout() { this.state.user = null; this.go('masuk'); },
  switchPersona(uid) { if (!uid) return; this.state.user = uid; toast(`Sekarang melihat sebagai ${esc(DB.users[uid].persona)}`, 'info'); this.go(this.homeFor(uid)); },
  homeFor(uid) {
    const r = DB.users[uid].roles;
    if (r.includes('mahasiswa') || r.includes('dosen')) return r.includes('dosen_pa') ? 'bimbingan' : 'beranda';
    if (r.includes('admin_fac')) return 'persetujuan';
    if (r.includes('petugas')) return 'antrean-tiket';
    if (r.includes('penerbit')) return 'penerbit-buat';
    if (r.includes('admin_portal')) return 'triase';
    if (r.includes('staf_akademik')) return 'regulasi';
    return 'beranda';
  },

  // ---------- navigasi berbasis peran ----------
  nav() {
    const all = [
      { group: 'Utama', items: [
        { r: 'beranda', l: 'Beranda', ic: 'house' },
        { r: 'kalender', l: 'Kalender', ic: 'calendar-days' },
        { r: 'ruang', l: 'Ruang', ic: 'door-open', roles: ['mahasiswa', 'dosen', 'lolso'] },
        { r: 'akademik', l: 'Akademik', ic: 'graduation-cap', roles: ['mahasiswa'] },
        { r: 'bantuan', l: 'Bantuan', ic: 'life-buoy' },
      ] },
      { group: 'Pekerjaan saya', items: [
        { r: 'penerbit-buat', l: 'Buat pengumuman', ic: 'megaphone', roles: ['penerbit'] },
        { r: 'antrean-tiket', l: 'Antrean tiket', ic: 'inbox', roles: ['petugas'] },
        { r: 'triase', l: 'Triase tiket', ic: 'split', roles: ['admin_portal'] },
        { r: 'routing', l: 'Routing & SLA', ic: 'route', roles: ['admin_portal'] },
        { r: 'persetujuan', l: 'Persetujuan booking', ic: 'clipboard-check', roles: ['admin_fac'] },
        { r: 'kelola-ruang', l: 'Kelola ruang', ic: 'building-2', roles: ['admin_fac'] },
        { r: 'bimbingan', l: 'Mahasiswa bimbingan', ic: 'users', roles: ['dosen_pa'] },
        { r: 'regulasi', l: 'Parameter regulasi', ic: 'scale', roles: ['staf_akademik'] },
      ] },
    ];
    return all.map(g => ({ ...g, items: g.items.filter(i => !i.roles || this.has(...i.roles)) })).filter(g => g.items.length);
  },
  bottomNav() {
    const flat = this.nav().flatMap(g => g.items);
    let pick;
    if (this.has('mahasiswa')) pick = ['beranda', 'ruang', 'akademik', 'bantuan'];
    else { const work = flat.find(i => !['beranda', 'kalender', 'ruang', 'akademik', 'bantuan'].includes(i.r)); pick = ['beranda', work && work.r, 'bantuan'].filter(Boolean); if (this.has('dosen')) pick.splice(1, 0, 'ruang'); }
    return pick.map(r => flat.find(i => i.r === r)).filter(Boolean).slice(0, 4);
  },
  sectionOf(route) {
    const map = { 'pengumuman': 'beranda', 'notifikasi': '', 'tiket': 'bantuan', 'tiket-detail': 'bantuan', 'tiket-baru': 'bantuan', 'ruang-detail': 'ruang', 'booking-baru': 'ruang', 'booking-hasil': 'ruang', 'booking': 'ruang', 'lapor-kerusakan': 'ruang', 'rencana-studi': 'akademik', 'rekomendasi': 'akademik', 'eskalasi': 'akademik' };
    return map[route] ?? route;
  },

  // ---------- notifikasi lintas modul (event FAC/ADV -> pusat notifikasi POR) ----------
  notify(uid, n) {
    DB.notifications[uid] = DB.notifications[uid] || [];
    if (n.key && DB.notifications[uid].some(x => x.key === n.key)) return; // kunci idempotensi
    DB.notifications[uid].unshift({ id: 'n-' + Math.random().toString(36).slice(2, 8), at: nowISO(), read: false, ...n });
  },
  unread() { return (DB.notifications[this.state.user] || []).filter(n => !n.read).length; },

  // ---------- router ----------
  go(route, params = {}) {
    this.state.params = params;
    if (location.hash.slice(1) === route) this.render(); else location.hash = route;
  },
  refresh() { this.render(true); },
  onHash() { this.render(); },
  render(skipLoading = false) {
    const name = location.hash.slice(1) || (this.state.user ? this.homeFor(this.state.user) : 'masuk');
    this.state.route = this.routes[name] ? name : 'tidak-ditemukan';
    const def = this.routes[this.state.route];
    const root = document.getElementById('app');
    if (!this.state.user && !def.public) { this.state.route = 'masuk'; }
    const cur = this.routes[this.state.route];
    document.title = (cur.title ? cur.title + ' · ' : '') + 'FilkomHub';
    if (cur.public) { root.innerHTML = cur.render(this.state.params); this.icons(); cur.after && cur.after(); return; }
    const allowed = !cur.roles || this.has(...cur.roles);
    root.innerHTML = this.shell();
    const main = document.getElementById('main-inner');
    const paint = () => {
      if (!allowed) main.innerHTML = this.routes['akses-ditolak'].render();
      else if (this.state.demo.serverError && cur.list) main.innerHTML = card(errorState());
      else main.innerHTML = cur.render(this.state.params);
      this.icons();
      document.getElementById('main').focus({ preventScroll: true });
      allowed && cur.after && cur.after(this.state.params);
    };
    if (skipLoading) { paint(); return; }
    main.innerHTML = `<div class="skeleton h-8 w-60 mb-5"></div>${card(skeletonList(4, (cur.title || 'halaman').toLowerCase()))}`;
    window.scrollTo(0, 0);
    clearTimeout(this._t); this._t = setTimeout(paint, 220);
  },
  icons() { try { window.lucide && lucide.createIcons(); } catch (e) { /* ikon opsional */ } },

  // ---------- shell ----------
  shell() {
    const u = this.me, unread = this.unread(), sec = this.sectionOf(this.state.route);
    const count = r => this.navCount(r);
    const navLink = (i, mobile = false) => {
      const active = sec === i.r, n = count(i.r);
      return mobile
        ? `<a href="#${i.r}" class="relative flex flex-1 flex-col items-center gap-0.5 border-t-[3px] pb-2 pt-1.5 text-[11px] ${active ? 'border-brand-800 font-bold text-brand-800' : 'border-transparent font-medium text-ink-soft hover:text-ink'}" ${active ? 'aria-current="page"' : ''}>${icon(i.ic, 'h-5 w-5')}<span>${i.l}</span>${n ? `<span class="absolute right-[calc(50%-1.4rem)] top-1 grid h-4 min-w-4 place-items-center rounded-full bg-warn-solid px-1 text-[10px] font-bold text-brand-900 tabular">${n}</span>` : ''}</a>`
        // Sidebar navy: item aktif = latar putih + huruf tebal (bentuk, bukan warna saja).
        : `<a href="#${i.r}" class="flex min-h-11 items-center gap-3 rounded-ctl px-3 py-2 text-sm ${active ? 'bg-white font-bold text-brand-800' : 'font-medium text-white/85 hover:bg-white/10 hover:text-white'}" ${active ? 'aria-current="page"' : ''}>${icon(i.ic, 'h-5 w-5')}<span class="flex-1">${i.l}</span>${n ? `<span class="grid h-5 min-w-5 place-items-center rounded-full bg-warn-solid px-1.5 text-[11px] font-bold text-brand-900 tabular" aria-label="${n} perlu ditindaklanjuti">${n}</span>` : ''}</a>`;
    };
    const personas = Object.entries(DB.users).map(([id, x]) => [id, x.persona + ' (' + x.short + ')']);
    return `
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-[80] focus:m-2 focus:rounded focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>
    <div class="ub-watermark" aria-hidden="true"></div>
    <div class="relative z-[1] min-h-screen lg:flex lg:gap-5 lg:p-4">
      <aside class="relative hidden w-64 shrink-0 flex-col overflow-hidden rounded-card bg-brand-800 text-white lg:sticky lg:top-4 lg:flex lg:h-[calc(100vh-2rem)]" aria-label="Navigasi utama">
        ${sulur('sulur-sidebar absolute bottom-0 left-0 h-80 w-full text-white', .26)}
        <a href="#${this.homeFor(this.state.user)}" class="relative flex items-center gap-3 px-5 pb-4 pt-6" aria-label="FilkomHub, ke beranda">
          <span class="grid h-10 w-10 place-items-center rounded-ctl bg-white font-display text-base font-extrabold text-brand-800">FH</span>
          <span class="leading-tight"><span class="block font-display text-lg font-bold">FilkomHub</span><span class="block text-xs text-white/70">Fakultas Ilmu Komputer UB</span></span>
        </a>
        <nav class="relative flex-1 overflow-y-auto px-3 pb-6">
          ${this.nav().map(g => `<p class="px-3 pb-1 pt-4 text-sm font-medium text-white/70">${g.group}</p><div class="flex flex-col gap-0.5">${g.items.map(i => navLink(i)).join('')}</div>`).join('')}
        </nav>
      </aside>

      <div class="flex min-w-0 flex-1 flex-col">
        <header class="app-header sticky z-40 bg-canvas/95 backdrop-blur lg:static lg:bg-transparent">
          <div class="gutter flex h-16 items-center gap-3 lg:px-0">
            <a href="#${this.homeFor(this.state.user)}" class="flex items-center gap-2 lg:hidden" aria-label="FilkomHub, ke beranda">
              <span class="grid h-9 w-9 place-items-center rounded-ctl bg-brand-800 font-display text-sm font-extrabold text-white">FH</span>
              <span class="font-display text-lg font-bold text-brand-800">FilkomHub</span>
            </a>
            <a href="#beranda" onclick="event.preventDefault(); POR.focusSearch=true; App.go('beranda')" class="hidden min-h-11 w-full max-w-sm items-center gap-2 rounded-ctl bg-white px-3 text-sm text-ink-mute ring-1 ring-line hover:ring-brand-500 md:flex">${icon('search', 'h-4 w-4 text-ink-soft')}Cari pengumuman</a>
            <span class="hidden rounded-label bg-white px-2 py-0.5 text-xs font-medium text-ink-soft ring-1 ring-line xl:inline">Prototype revisi 3, data contoh</span>
            <div class="ml-auto flex items-center gap-1">
              <button onclick="App.guide()" class="hidden min-h-10 items-center rounded-ctl px-3 text-sm font-semibold text-brand-800 hover:bg-white sm:inline-flex">Panduan alur</button>
              <a href="#notifikasi" class="relative rounded-ctl p-2 text-brand-800 hover:bg-white" aria-label="Notifikasi, ${unread} belum dibaca">
                ${icon('bell', 'h-5 w-5')}
                ${unread ? `<span class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-warn-solid px-1 text-[11px] font-bold text-brand-900 ring-2 ring-canvas tabular">${unread}</span>` : ''}
              </a>
              <details class="relative" id="profile-menu">
                <summary class="flex items-center gap-2 rounded-ctl p-1.5 hover:bg-white" aria-label="Menu profil">
                  <span class="hidden text-right leading-tight sm:block"><span class="block text-sm font-bold text-brand-800">Halo, ${esc(u.short)}</span><span class="block text-xs text-ink-soft">${esc(u.persona)}</span></span>
                  <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-800 text-sm font-bold text-white">${esc(u.short[0])}</span>
                </summary>
                <div class="absolute right-0 mt-2 w-72 rounded-card bg-white p-2 text-ink shadow-pop ring-1 ring-line">
                  <div class="px-3 py-2 border-b border-line mb-1"><p class="font-semibold">${esc(u.name)}</p><p class="text-xs text-ink-soft">${esc(u.detail)}</p></div>
                  <div class="px-3 py-2">
                    <label for="persona" class="text-sm font-medium text-ink-mute">Lihat sebagai (demo)</label>
                    <select id="persona" class="${ctlCls} mt-1 !py-1.5 text-sm" onchange="App.switchPersona(this.value)">${personas.map(([id, l]) => `<option value="${id}" ${id === this.state.user ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select>
                  </div>
                  ${[['preferensi', 'sliders-horizontal', 'Preferensi notifikasi', ''], ['', 'flask-conical', 'Panel simulasi kondisi', 'App.demoPanel()'], ['', 'timer-off', 'Simulasikan sesi berakhir', 'App.sessionExpired()'], ['', 'map', 'Panduan prototype', 'App.guide()'], ['', 'log-out', 'Keluar', 'App.logout()']]
                    .map(([r, ic, l, fn]) => `<button onclick="document.getElementById('profile-menu').open=false; ${fn || `App.go('${r}')`}" class="flex w-full items-center gap-3 rounded-ctl px-3 py-2 text-left text-sm font-medium hover:bg-ground">${icon(ic, 'h-4 w-4 text-ink-soft')}${l}</button>`).join('')}
                </div>
              </details>
            </div>
          </div>
        </header>
        ${this.demoStrip()}
        <main id="main" tabindex="-1" class="gutter flex-1 min-w-0 pb-8 pt-2 focus:outline-none lg:px-0"><div id="main-inner" class="mx-auto max-w-6xl"></div></main>
        <footer class="gutter pb-28 pt-2 text-sm text-ink-soft lg:px-0 lg:pb-2">
          <p class="mx-auto max-w-6xl">FilkomHub, prototype Tahap 4 (revisi 3) Rekayasa Perangkat Lunak FILKOM UB. Semua nama, nomor, dan angka adalah data contoh.</p>
        </footer>
      </div>
    </div>
    <nav class="bottom-nav lg:hidden fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white" aria-label="Navigasi bawah">
      <div class="flex gutter">${this.bottomNav().map(i => navLink(i, true)).join('')}
        <button onclick="App.moreSheet()" class="flex flex-1 flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-ink-soft">${icon('layout-grid', 'h-5 w-5')}<span>Lainnya</span></button>
      </div>
    </nav>`;
  },
  // Jumlah pekerjaan yang menunggu per menu (badge oranye = perlu perhatian).
  navCount(r) {
    const uid = this.state.user, me = this.me;
    const open = t => t.status !== 'Selesai';
    switch (r) {
      case 'bantuan': return DB.tickets.filter(t => t.user === uid && open(t)).length;
      case 'antrean-tiket': return DB.tickets.filter(t => t.unit && t.unit === me.unit && open(t)).length;
      case 'triase': return DB.tickets.filter(t => !t.unit && open(t)).length;
      case 'persetujuan': return DB.bookings.filter(b => b.status === 'Diajukan' && (!me.facUnit || FAC.room(b.room).unit === me.facUnit)).length;
      default: return 0;
    }
  },
  demoStrip() {
    const d = this.state.demo, on = Object.entries({ akademikDown: 'Sistem akademik tidak tersedia', aiOff: 'Lapisan AI dimatikan', offline: 'Koneksi terputus', serverError: 'Galat server', earlyWarning: 'Early warning aktif' }).filter(([k]) => d[k]);
    if (!on.length) return '';
    return `<div class="gutter bg-warn-bg py-1.5 text-sm text-warn-fg flex flex-wrap items-center gap-2 border-b border-warn-line">${icon('flask-conical', 'h-4 w-4')}<span class="font-semibold">Simulasi aktif:</span>${on.map(([, l]) => `<span>${l}</span>`).join(', ')}<button class="ml-auto font-semibold underline" onclick="App.demoPanel()">Ubah</button></div>`;
  },
  moreSheet() {
    modal({ title: 'Menu', body: this.nav().map(g => `<p class="pb-1 pt-2 text-sm font-medium text-ink-mute">${g.group}</p><div class="grid grid-cols-2 gap-2">${g.items.map(i => `<a href="#${i.r}" onclick="closeModal()" class="flex items-center gap-2 rounded-ctl bg-ground px-3 py-3 text-sm font-semibold">${icon(i.ic, 'h-5 w-5 text-brand-700')}${i.l}</a>`).join('')}</div>`).join('') +
      `<div class="mt-4 grid grid-cols-2 gap-2">${[['notifikasi', 'bell', 'Notifikasi'], ['preferensi', 'sliders-horizontal', 'Preferensi']].map(([r, ic, l]) => `<a href="#${r}" onclick="closeModal()" class="flex items-center gap-2 rounded-ctl ring-1 ring-line px-3 py-3 text-sm font-semibold">${icon(ic, 'h-5 w-5 text-brand-700')}${l}</a>`).join('')}
       <button onclick="App.guide()" class="flex items-center gap-2 rounded-ctl ring-1 ring-line px-3 py-3 text-sm font-semibold">${icon('map', 'h-5 w-5 text-brand-700')}Panduan</button>
       <button onclick="App.demoPanel()" class="flex items-center gap-2 rounded-ctl ring-1 ring-line px-3 py-3 text-sm font-semibold">${icon('flask-conical', 'h-5 w-5 text-brand-700')}Simulasi</button></div>` });
  },

  // ---------- panel simulasi kondisi tepi ----------
  demoPanel() {
    const d = this.state.demo;
    const rows = [
      ['akademikDown', 'Sistem akademik tidak tersedia', 'Dasbor ADV menampilkan data sinkron terakhir (ADV-AC-02.3)'],
      ['aiOff', 'Lapisan AI dimatikan', 'Rekomendasi beralih ke berbasis aturan (ADV-AC-03.4)'],
      ['offline', 'Koneksi terputus', 'Draf rencana studi disimpan lokal lalu dipulihkan (ADV-AC-08.2)'],
      ['earlyWarning', 'Early warning untuk Rani', 'Banner Penting di dasbor (ADV-AC-11.1)'],
      ['serverError', 'Galat server pada halaman daftar', 'Menampilkan state galat dengan tombol coba lagi'],
      ['ssoDown', 'SSO UB tidak tersedia', 'Halaman masuk menampilkan pesan jelas (FAC-AC-11.4)'],
    ];
    modal({ title: 'Panel simulasi kondisi', body: `<p class="text-sm text-ink-soft mb-4">Nyalakan kondisi tepi untuk melihat state yang didesain. Hanya untuk demo prototype.</p><div class="space-y-4">${rows.map(([k, l, h]) => checkbox('demo-' + k, l, { checked: d[k], hint: h, attrs: `onchange="App.state.demo['${k}']=this.checked; if('${k}'==='offline' && !this.checked) ADV.reconnect();"` })).join('')}</div>`,
      actions: btn('Selesai', { onclick: 'closeModal(); App.refresh()' }) });
  },
  sessionExpired() {
    modal({ title: 'Sesi Anda berakhir', dismissable: false, body: `<div class="flex gap-3">${icon('timer-off', 'h-6 w-6 text-warn-fg mt-0.5')}<div><p>Anda tidak aktif selama 30 menit, jadi kami keluarkan demi keamanan akun.</p><p class="mt-2 text-sm text-ink-soft">Draf rencana studi dan isian formulir yang belum terkirim tetap tersimpan. Masuk lagi untuk melanjutkan.</p></div></div>`,
      actions: btn('Masuk lagi dengan SSO UB', { ic: 'log-in', onclick: `closeModal(); App.state.user=null; App.go('masuk')` }) });
  },

  // ---------- panduan prototype: alur A-D ----------
  guide() {
    const flows = [
      ['A', 'Booking ruang sampai persetujuan', 'Rani cari ruang → isi formulir (≤ 3 layar) → Sari (Admin Sarpras) menyetujui → Rani menerima notifikasi.', 'u-rani', 'ruang', 'FAC-UC-01..07'],
      ['B', 'Helpdesk: chatbot sampai rating', 'Rani bertanya ke chatbot → tidak membantu → tiket terisi otomatis → Dimas memproses → Selesai → Rani memberi rating.', 'u-rani', 'bantuan', 'POR-UC-05..08, 14'],
      ['C', 'Konsultasi akademik', 'Rani buka dasbor → susun rencana studi (validasi + draf otomatis) → minta rekomendasi → eskalasi ke Dosen PA.', 'u-rani', 'akademik', 'ADV-UC-02..07'],
      ['D', 'Masuk lewat SSO', 'Halaman masuk → SSO UB (dummy) → beranda sesuai peran. Coba juga persona lain.', null, 'masuk', 'FAC-UC-18, ADV-UC-01'],
    ];
    modal({ title: 'Panduan prototype FilkomHub', size: 'max-w-2xl', body: `
      <p class="text-sm text-ink-soft">Prototype interaktif Tahap 4. Data fiktif, tersimpan di memori (muat ulang = data awal). Ganti persona lewat menu profil → <b>Lihat sebagai</b>.</p>
      <ol class="mt-4 space-y-3">${flows.map(([k, t, d, uid, r, ref]) => `
        <li class="flex gap-3 rounded-card ring-1 ring-line p-3">
          <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand-700 font-display font-bold text-white">${k}</span>
          <div class="flex-1 min-w-0"><p class="font-semibold">${t}</p><p class="text-sm text-ink-soft">${d}</p><p class="mt-1 text-xs text-ink-mute">${ref}</p></div>
          <div class="self-center">${btn('Mulai', { size: 'sm', variant: 'secondary', onclick: uid ? `closeModal(); App.state.user='${uid}'; App.go('${r}')` : `closeModal(); App.state.user=null; App.go('masuk')` })}</div>
        </li>`).join('')}</ol>
      <p class="mt-4 text-sm text-ink-soft">Kondisi tepi (sistem akademik down, AI mati, koneksi putus, galat server) bisa dinyalakan dari menu profil → <b>Panel simulasi kondisi</b>.</p>` });
  },

  start() {
    window.addEventListener('hashchange', () => this.onHash());
    ['click', 'keydown'].forEach(ev => document.addEventListener(ev, () => {
      if (this.state.user && Date.now() - this.state.lastActive > 30 * 60 * 1000) this.sessionExpired();
      this.state.lastActive = Date.now();
    }, true));
    document.addEventListener('click', e => { const m = document.getElementById('profile-menu'); if (m && m.open && !m.contains(e.target)) m.open = false; });
    this.render();
  },
};
