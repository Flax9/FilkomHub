// Layar umum (Modul Auth): masuk, 403, 404, preferensi notifikasi.

App.screen('masuk', {
  title: 'Masuk', public: true,
  // Revisi 3: halaman masuk memperlihatkan produk ("Hari ini di FILKOM", data publik tanpa login),
  // sosok lambang UB sebagai garis putih di panel navy, dan satu aksi utama oranye.
  render() {
    const down = App.state.demo.ssoDown;
    const date = nowISO().slice(0, 10), now = nowISO().slice(11, 16);
    const end = pad(Math.min(23, Number(now.slice(0, 2)) + 1)) + ':' + now.slice(3, 5);
    const rows = DB.rooms.map(r => ({ r, st: FAC.status(r, date, now, end) }));
    const free = rows.filter(x => x.st.s === 'Tersedia');
    const pick = (free.find(x => x.r.id === 'F2.3') || free[0] || rows[0]).r;
    const until = FAC.freeUntil(pick, date, now);
    const nx = DB.events.filter(e => e.date >= date).sort((a, b) => a.date.localeCompare(b.date))[0];
    const nxDays = nx ? Math.round((dt(nx.date) - dt(date)) / 864e5) : 0;
    const tile = 'rounded-card bg-white p-4 text-ink';
    return `
    <div class="min-h-screen grid lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
      <section class="batik-kisi gutter relative order-2 flex flex-col justify-center overflow-hidden bg-brand-800 py-12 text-white lg:order-1 lg:min-h-screen lg:px-14 xl:px-20" aria-label="Tentang FilkomHub">
        <div class="ub-figure-panel" aria-hidden="true"></div>
        <div class="relative w-full max-w-xl">
          <div class="hidden items-center gap-3 lg:flex">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-white font-display text-lg font-extrabold text-brand-800">FH</span>
            <span class="font-display text-2xl font-bold">FilkomHub</span>
          </div>
          <h1 class="band-title lg:mt-10 text-[clamp(2.25rem,1.3rem+2.8vw,3.5rem)]">Satu pintu untuk pengumuman, ruang, dan studi di FILKOM.</h1>

          <h2 class="mt-10 text-base font-semibold text-white/85" style="font-family:'Plus Jakarta Sans',sans-serif">Hari ini di FILKOM, ${fmtDateLong(nowISO())}</h2>
          <div class="scroll-x -mx-4 mt-3 px-4 lg:mx-0 lg:px-0">
            <div class="grid min-w-[34rem] grid-cols-2 gap-3 lg:min-w-0">
              <div class="${tile} col-span-2">
                <div class="flex items-start gap-3">
                  ${roomPlate(pick)}
                  <div class="min-w-0 flex-1">
                    <p class="font-display text-lg font-bold leading-tight">${esc(roomName(pick))}</p>
                    <p class="mt-1 text-sm font-semibold text-ok-fg">${icon('circle-check', 'inline h-4 w-4 -mt-0.5')} Kosong sekarang sampai ${hm(until)}</p>
                  </div>
                </div>
                ${FAC.dayline(pick, date, now, until)}
              </div>
              <div class="${tile}">
                <p class="band-figure"><b class="!text-brand-800">${free.length}</b><span>ruang kosong</span></p>
                <p class="mt-2 text-sm text-ink-soft">Pukul ${hm(now)}–${hm(end)}, dari ${DB.rooms.length} ruang yang bisa dibooking</p>
              </div>
              <div class="${tile}">
                ${nx ? `<p class="band-figure"><b class="!text-brand-800">${nxDays === 0 ? 'Hari ini' : nxDays}</b>${nxDays === 0 ? '' : '<span>hari lagi</span>'}</p>
                <p class="mt-2 text-sm text-ink-soft"><b class="font-semibold text-ink">${esc(nx.title)}</b>, ${esc(nx.place)}</p>` : '<p class="text-sm text-ink-soft">Belum ada kegiatan terjadwal.</p>'}
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="gutter relative order-1 flex flex-col justify-center overflow-hidden bg-white py-12 lg:order-2" aria-labelledby="masuk-judul">
        ${sulurPojok('absolute bottom-0 right-0 hidden aspect-[600/500] text-brand-800 lg:block lg:w-[min(64%,480px)] xl:w-[min(76%,600px)] 2xl:w-[min(92%,680px)]')}
        <div class="relative mx-auto w-full max-w-sm">
          <div class="mb-8 flex items-center gap-3 lg:hidden"><span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-800 font-display text-base font-extrabold text-white">FH</span><span class="font-display text-xl font-bold text-brand-800">FilkomHub</span></div>
          <p class="border-l-4 border-warn-solid pl-3 text-sm font-medium leading-snug text-ink-soft">Universitas Brawijaya<br>Fakultas Ilmu Komputer</p>
          <h2 id="masuk-judul" class="band-title mt-8 text-ink">Masuk ke FilkomHub</h2>
          <p class="mt-3 text-ink-soft">Pakai akun SSO Universitas Brawijaya. FilkomHub tidak menyimpan kata sandi Anda.</p>
          ${down ? `<div class="mt-5">${banner('bad', 'server-crash', 'Layanan SSO UB sedang tidak tersedia', 'Coba lagi beberapa menit lagi. Data Anda di FilkomHub tidak terpengaruh.')}</div>` : ''}
          <button onclick="AUTH.sso()" class="mt-7 flex min-h-12 w-full items-center justify-center rounded-ctl bg-warn-solid px-4 py-3 text-base font-bold text-brand-900 hover:bg-[#f5a04a] active:bg-warn-ring">Masuk dengan SSO UB</button>
          <p class="mt-4 text-sm text-ink-soft">Butuh bantuan masuk? Hubungi PSIK FILKOM di Gedung F lantai 1, atau ajukan tiket <b class="font-semibold text-ink">Reset akun SSO</b> setelah masuk.</p>
          <div class="mt-12 border-t border-line pt-4 text-sm text-ink-soft">
            <p class="flex items-start gap-2">${icon('flask-conical', 'h-4 w-4 mt-0.5')}<span>Mode prototype: SSO di sini dummy. Setelah menekan tombol, pilih akun demo.</span></p>
            <div class="mt-1 flex flex-wrap gap-x-5 pl-6">
              <button onclick="App.guide()" class="min-h-10 font-semibold text-brand-700 hover:underline">Panduan alur</button>
              <button onclick="App.state.demo.ssoDown=!App.state.demo.ssoDown; App.render()" class="min-h-10 font-semibold text-brand-700 hover:underline">${down ? 'Pulihkan SSO' : 'Simulasikan SSO down'}</button>
            </div>
          </div>
        </div>
      </section>
    </div>`;
  },
});

const AUTH = {
  sso() {
    if (App.state.demo.ssoDown) { toast('SSO UB tidak merespons. Coba lagi nanti.', 'bad'); return; }
    modal({
      title: 'SSO UB (dummy): pilih akun demo', size: 'max-w-xl',
      body: `<p class="text-sm text-ink-soft mb-3">Pada sistem nyata, identitas dan peran dikirim oleh SSO UB. Pilih satu akun untuk melihat menu sesuai perannya.</p>
      <div class="grid sm:grid-cols-2 gap-2">${Object.entries(DB.users).map(([id, u]) => `
        <button onclick="App.login('${id}')" class="flex items-start gap-3 rounded-card p-3 text-left ring-1 ring-line hover:ring-brand-500 hover:bg-brand-50">
          <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-100 font-bold text-brand-800">${esc(u.short[0])}</span>
          <span class="min-w-0"><span class="block font-semibold">${esc(u.persona)}</span><span class="block text-sm text-ink-soft truncate">${esc(u.name)}</span></span>
        </button>`).join('')}</div>`,
    });
  },
};

App.screen('akses-ditolak', {
  title: 'Akses ditolak',
  render() {
    return card(emptyState('shield-x', 'Anda tidak punya akses ke halaman ini',
      `Halaman ini hanya untuk peran tertentu. Peran Anda saat ini: <b>${esc(App.me.persona)}</b>. Percobaan akses sudah dicatat. Jika Anda merasa seharusnya punya akses, hubungi Admin Portal.`,
      `<div class="flex flex-wrap justify-center gap-2">${linkBtn('Ke beranda', App.homeFor(App.state.user), { ic: 'house' })}${btn('Kembali', { variant: 'secondary', onclick: 'history.back()' })}</div>`)) +
      `<p class="mt-3 text-center text-xs text-ink-mute">Kode 403</p>`;
  },
});

App.screen('tidak-ditemukan', {
  title: 'Tidak ditemukan',
  render() {
    return card(emptyState('file-question', 'Halaman tidak ditemukan', 'Tautan yang Anda buka mungkin salah ketik atau sudah tidak berlaku.', linkBtn('Ke beranda', App.state.user ? App.homeFor(App.state.user) : 'masuk', { ic: 'house' }))) +
      `<p class="mt-3 text-center text-xs text-ink-mute">Kode 404</p>`;
  },
});

App.screen('preferensi', {
  title: 'Preferensi notifikasi',
  render() {
    const p = AUTH.prefs();
    const row = (cat, v, locked) => `
      <tr class="border-t border-line">
        <th scope="row" class="px-4 py-3 text-left font-medium">${cat}${locked ? `<span class="block text-xs font-normal text-ink-mute">${locked}</span>` : ''}</th>
        ${['app', 'email'].map(ch => `<td class="px-4 py-3 text-center">${locked
          ? `<span class="inline-flex items-center gap-1 text-sm text-ink-soft">${icon('lock', 'h-4 w-4')}<span class="sr-only">Selalu aktif</span>Aktif</span>`
          : `<input type="checkbox" aria-label="${cat}, ${ch === 'app' ? 'aplikasi' : 'email'}" ${v[ch] ? 'checked' : ''} ${ch === 'app' ? 'disabled' : ''} onchange="AUTH.pref('${cat}','${ch}',this.checked)" class="h-5 w-5 rounded border-slate-400 text-brand-700">`}</td>`).join('')}
      </tr>`;
    return pageHeader('Preferensi notifikasi', 'Atur kanal penerimaan per kategori. Notifikasi di aplikasi selalu aktif; email bisa dimatikan.') +
      card(`<div class="scroll-x"><table class="w-full min-w-[480px] text-sm">
        <thead class="bg-ground text-sm font-semibold text-ink-soft"><tr><th class="px-4 py-2 text-left">Kategori</th><th class="px-4 py-2">Aplikasi</th><th class="px-4 py-2">Email</th></tr></thead>
        <tbody>
          ${row('Notifikasi bertingkat Penting', {}, 'Booking disetujui/ditolak, early warning, dokumen ditolak. Tidak bisa dimatikan.')}
          ${row('Pengumuman Wajib', {}, 'Tidak bisa dimatikan.')}
          ${Object.entries(p).map(([c, v]) => row(c, v)).join('')}
        </tbody></table></div>`) +
      `<p class="mt-3 text-sm text-ink-soft">${icon('info', 'inline h-4 w-4 -mt-0.5')} Perubahan tersimpan otomatis. Email gagal dikirim akan dicoba ulang hingga 3 kali.</p>`;
  },
});
AUTH.prefs = () => DB.notification_preferences[App.state.user] || (DB.notification_preferences[App.state.user] = JSON.parse(JSON.stringify(DB.notification_preferences['u-rani'])));
AUTH.pref = (cat, ch, val) => { AUTH.prefs()[cat][ch] = val; toast(`Email untuk "${esc(cat)}" ${val ? 'dinyalakan' : 'dimatikan'}`, 'ok'); };
