// Layar umum (Modul Auth): masuk, 403, 404, preferensi notifikasi.

App.screen('masuk', {
  title: 'Masuk', public: true,
  render() {
    const down = App.state.demo.ssoDown;
    return `
    <div class="min-h-screen grid lg:grid-cols-2">
      <div class="gutter flex flex-col justify-center py-10 bg-brand-800 text-white">
        <div class="mx-auto w-full max-w-md">
          <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-white font-display text-lg font-extrabold text-brand-800">FH</span>
            <span class="font-display text-2xl font-bold">FilkomHub</span>
          </div>
          <h1 class="mt-8 font-display text-3xl sm:text-4xl font-extrabold leading-tight">Satu pintu untuk pengumuman, ruang, dan studi di FILKOM.</h1>
          <ul class="mt-6 space-y-3 text-white/90">
            <li class="flex gap-3">${icon('megaphone', 'h-5 w-5 mt-0.5 text-brand-200')}<span><b class="text-white">Portal</b>: pengumuman sesuai prodi, notifikasi terpadu, helpdesk tiket</span></li>
            <li class="flex gap-3">${icon('door-open', 'h-5 w-5 mt-0.5 text-brand-200')}<span><b class="text-white">Facility</b>: cek ruang kosong dan booking dalam 3 langkah</span></li>
            <li class="flex gap-3">${icon('graduation-cap', 'h-5 w-5 mt-0.5 text-brand-200')}<span><b class="text-white">Advisor</b>: kemajuan studi, validasi rencana studi, rekomendasi</span></li>
          </ul>
        </div>
      </div>
      <div class="gutter flex flex-col justify-center py-10 bg-white">
        <div class="mx-auto w-full max-w-sm">
          <h2 class="font-display text-2xl font-bold">Masuk</h2>
          <p class="mt-1 text-ink-soft">Gunakan akun SSO Universitas Brawijaya. FilkomHub tidak menyimpan kata sandi Anda.</p>
          ${down ? `<div class="mt-5">${banner('bad', 'server-crash', 'Layanan SSO UB sedang tidak tersedia', 'Coba lagi beberapa menit lagi. Data Anda di FilkomHub tidak terpengaruh.')}</div>` : ''}
          <button onclick="AUTH.sso()" class="mt-6 flex w-full items-center justify-center gap-3 rounded-ctl bg-brand-700 px-4 py-3 font-semibold text-white hover:bg-brand-800 active:bg-brand-900">Masuk dengan SSO UB</button>
          <p class="mt-4 text-sm text-ink-soft">Butuh bantuan masuk? Hubungi PSIK FILKOM di Gedung F lantai 1, atau ajukan tiket <b>Reset akun SSO</b> setelah masuk.</p>
          <div class="mt-8 rounded-card bg-ground p-4 text-sm">
            <p class="font-semibold flex items-center gap-2">${icon('flask-conical', 'h-4 w-4')}Mode prototype</p>
            <p class="mt-1 text-ink-soft">SSO UB di sini adalah dummy. Setelah menekan tombol, pilih akun demo.</p>
            <div class="mt-3 flex flex-wrap gap-2">${btn('Panduan alur', { size: 'sm', variant: 'secondary', ic: 'map', onclick: 'App.guide()' })}${btn(down ? 'Pulihkan SSO' : 'Simulasikan SSO down', { size: 'sm', variant: 'ghost', onclick: 'App.state.demo.ssoDown=!App.state.demo.ssoDown; App.render()' })}</div>
          </div>
        </div>
      </div>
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
