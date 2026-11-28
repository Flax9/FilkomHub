// ADV: Smart Student Advisor. Alur C: dasbor → rencana studi → rekomendasi → eskalasi.

const ADV = {
  recState: 'idle', // idle | loading | done
  recFeedback: {},
  plan: () => DB.study_plans[App.state.user] || (DB.study_plans[App.state.user] = { status: 'Draf', items: [], savedAt: null }),
  prof: () => DB.academic_profiles['u-rani'],
  course: c => DB.curricula.find(x => x.code === c),
  limitFor(ipk) { const today = nowISO().slice(0, 10); return DB.regulation_params.filter(r => r.from <= today && ipk >= r.min && ipk <= r.max + 0.0099).sort((a, b) => b.from.localeCompare(a.from))[0]; },
  // Validasi rencana studi terhadap regulasi (ADV-AC-09.x)
  validate() {
    const p = ADV.plan(), prof = ADV.prof(), lim = ADV.limitFor(prof.ipk);
    const total = p.items.reduce((s, c) => s + ADV.course(c).sks, 0);
    const issues = [];
    if (total > lim.sks) issues.push({ type: 'sks', text: `Total ${total} SKS melebihi batas ${lim.sks} SKS untuk ${lim.range} (IPK Anda ${prof.ipk.toFixed(2).replace('.', ',')}).` });
    p.items.forEach(c => { const k = ADV.course(c); const miss = k.prereq.filter(x => !DB.passed_courses.includes(x)); if (miss.length) issues.push({ type: 'prereq', code: c, text: `${k.name}: prasyarat ${miss.map(m => DB.courseNames[m]).join(', ')} belum lulus.` }); });
    return { total, lim, issues };
  },
  autosaveTimer: null,
  touchPlan() {
    const p = ADV.plan(); p.dirty = true;
    const el = document.getElementById('save-state');
    if (el) el.innerHTML = `${icon('loader', 'h-4 w-4 animate-spin')}Menyimpan…`, App.icons();
    clearTimeout(ADV.autosaveTimer);
    // ADV-AC-08.1: draf tersimpan otomatis ≤ 10 detik setelah perubahan terakhir (demo: 2 detik)
    ADV.autosaveTimer = setTimeout(() => {
      if (App.state.demo.offline) { p.localOnly = true; const e = document.getElementById('save-state'); if (e) { e.innerHTML = `${icon('wifi-off', 'h-4 w-4')}Tersimpan di perangkat, menunggu koneksi`; App.icons(); } return; }
      p.savedAt = nowISO(); p.dirty = false;
      const e = document.getElementById('save-state'); if (e) { e.innerHTML = `${icon('cloud-check', 'h-4 w-4')}Draf tersimpan ${fmtTime(p.savedAt)}`; App.icons(); }
    }, 2000);
  },
  reconnect() { const p = ADV.plan(); if (p.localOnly) { p.localOnly = false; p.savedAt = nowISO(); p.recovered = true; } },
};

// ---------- Dasbor kemajuan studi (ADV-UC-02) ----------
App.screen('akademik', {
  title: 'Dasbor studi', roles: ['mahasiswa'],
  render() {
    const pr = ADV.prof(), d = App.state.demo, docs = DB.portfolio_documents['u-rani'], p = ADV.plan();
    const unmet = [...new Set(DB.curricula.flatMap(c => c.prereq).filter(x => !DB.passed_courses.includes(x)))];
    const sksPct = Math.round(pr.sksPassed / pr.sksRequired * 100), sksLeft = pr.sksRequired - pr.sksPassed;
    return `
    ${d.earlyWarning ? `<div class="mb-4">${banner('bad', 'siren', 'Early warning akademik', `IPS semester lalu ${pr.ipsLast.toFixed(2).replace('.', ',')} dan SKS Anda tertinggal 12 dari target angkatan. Data dasar: sinkron ${fmtDT(pr.syncedAt)}. Diskusikan rencana pemulihan dengan Dosen PA.`, linkBtn('Eskalasi ke Dosen PA', 'eskalasi', { size: 'sm', variant: 'danger' }))}</div>` : ''}
    ${d.akademikDown ? `<div class="mb-4">${banner('warn', 'cloud-off', 'Sistem akademik sedang tidak tersedia', `Menampilkan data sinkron terakhir: ${fmtDT(pr.syncedAt)}. Draf rencana studi tetap bisa disimpan dan divalidasi ulang setelah data tersedia.`)}</div>` : ''}
    ${pageHeader('Dasbor studi', meta([['graduation-cap', esc(App.me.prodi)], ['calendar', 'Semester ' + pr.semester], ['user', 'Dosen PA ' + esc(DB.users[pr.advisor].name)]]), linkBtn('Susun rencana studi', 'rencana-studi', { ic: 'list-checks' }) + btn('Ringkasan PDF', { variant: 'secondary', ic: 'file-down', onclick: `toast('Ringkasan studi PDF diunduh (simulasi). Setiap halaman berlabel “Dokumen tidak resmi”.','info')` }), '', { figure: ringFigure(pr.sksPassed, pr.sksRequired, 'SKS', 'IPK ' + pr.ipk.toFixed(2).replace('.', ',') + '. ' + sksLeft + ' SKS lagi untuk lulus.') })}
    <div class="grid items-start gap-5 lg:grid-cols-[1fr_320px]">
      ${card(`<div class="border-b border-line px-5 py-4">
          <h2 class="font-display text-lg font-bold">Yang masih kurang untuk lulus</h2>
          <p class="mt-1 text-ink-soft"><b class="text-ink">${sksLeft} SKS</b>, <b class="text-ink">${pr.skmRequired - pr.skm} poin SKM</b>, ${unmet.length} prasyarat yang belum lulus, serta Kerja Praktik dan Skripsi.</p>
        </div>
        <ul class="divide-y divide-line">
        <li class="px-5 py-4"><div class="flex justify-between gap-3 text-sm"><span class="font-semibold">SKS kelulusan</span><span class="tabular text-ink-soft">${pr.sksPassed} dari ${pr.sksRequired} (${sksPct}%)</span></div><div class="mt-2">${progress(pr.sksPassed, pr.sksRequired, 'bg-brand-600', 'SKS kelulusan')}</div></li>
        <li class="px-5 py-4"><div class="flex justify-between gap-3 text-sm"><span class="font-semibold">Satuan Kredit Mahasiswa (SKM)</span><span class="tabular text-ink-soft">${pr.skm} dari ${pr.skmRequired}</span></div><div class="mt-2">${progress(pr.skm, pr.skmRequired, 'bg-brand-600', 'SKM')}</div><p class="mt-1 text-sm text-ink-soft">${pr.skmPending} poin dari sertifikat yang menunggu verifikasi belum dihitung.</p></li>
        ${unmet.map(u => `<li class="flex gap-3 px-5 py-4">${icon('circle-alert', 'h-5 w-5 text-warn-fg mt-0.5')}<div><p class="font-semibold">Prasyarat belum lulus: ${DB.courseNames[u]}</p><p class="text-sm text-ink-soft">Menghalangi ${DB.curricula.filter(c => c.prereq.includes(u)).map(c => c.name).join(' dan ')}. Bisa diulang semester ini.</p></div></li>`).join('')}
        <li class="flex gap-3 px-5 py-4">${icon('circle-dashed', 'h-5 w-5 text-ink-mute mt-0.5')}<div><p class="font-semibold">Kerja Praktik dan Skripsi</p><p class="text-sm text-ink-soft">Belum diambil. Kerja Praktik bisa masuk rencana semester ini.</p></div></li>
      </ul>`)}
      <div class="space-y-5 min-w-0">
        ${card(`${cardHead('Ringkasan akademik')}<dl class="grid grid-cols-2 gap-4 p-4">${kv('IPK', `<span class="font-display text-3xl font-extrabold tabular">${pr.ipk.toFixed(2).replace('.', ',')}</span>`)}${kv('IPS terakhir', `<span class="font-display text-3xl font-extrabold tabular">${pr.ipsLast.toFixed(2).replace('.', ',')}</span>`)}${kv('Batas SKS semester depan', `${ADV.limitFor(pr.ipk).sks} SKS <span class="text-sm text-ink-soft">(${ADV.limitFor(pr.ipk).range})</span>`)}${kv('Sinkron terakhir', fmtDT(pr.syncedAt))}</dl>`)}
        ${card(`${cardHead('Rencana studi', badge('plan', p.status))}<div class="p-4 text-sm"><p>${p.items.length} mata kuliah, ${ADV.validate().total} SKS</p>${ADV.validate().issues.length ? `<p class="mt-1 text-bad-fg font-semibold">${ADV.validate().issues.length} pelanggaran aturan</p>` : '<p class="mt-1 text-ok-fg font-semibold">Lolos validasi</p>'}<div class="mt-3 flex flex-wrap gap-2">${linkBtn('Buka rencana', 'rencana-studi', { size: 'sm', variant: 'secondary' })}${linkBtn('Lihat rekomendasi', 'rekomendasi', { size: 'sm', variant: 'ghost' })}</div></div>`)}
        ${card(`${cardHead('Portofolio')}<ul class="divide-y divide-line text-sm">${docs.map(x => `<li class="flex items-center justify-between gap-2 px-4 py-2.5"><span class="min-w-0">${esc(x.name)}<span class="block text-xs text-ink-mute">${x.skm} poin SKM</span></span>${badge('doc', x.status)}</li>`).join('')}</ul><div class="border-t border-line p-3">${btn('Unggah dokumen', { size: 'sm', variant: 'ghost', onclick: 'ADV.upload()' })}</div>`)}
      </div>
    </div>`;
  },
});
ADV.upload = () => modal({ title: 'Unggah dokumen portofolio', body: `<div class="space-y-3">${input('pf-name', 'Nama kegiatan atau sertifikat', { req: true })}${field('pf-file', 'Berkas', `<input id="pf-file" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-sm file:mr-3 file:rounded-ctl file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">`, { req: true, hint: 'PDF, JPG, atau PNG, maksimal 5 MB. Diverifikasi Staf ULT sebelum dihitung.' })}</div>`,
  actions: btn('Batal', { variant: 'secondary', onclick: 'closeModal()' }) + btn('Unggah', { onclick: 'ADV.doUpload()' }) });
ADV.doUpload = () => {
  const n = document.getElementById('pf-name').value.trim(), f = document.getElementById('pf-file').files[0];
  setFieldError('pf-name', n ? '' : 'Nama wajib diisi.');
  const bad = !f ? 'Pilih berkas.' : (f.size > 5 * 1024 * 1024 || !/\.(pdf|jpe?g|png)$/i.test(f.name)) ? 'Berkas harus PDF, JPG, atau PNG dan maksimal 5 MB.' : '';
  setFieldError('pf-file', bad); if (!n || bad) return;
  DB.portfolio_documents['u-rani'].push({ name: n, skm: 0, status: 'Menunggu' }); closeModal(); toast('Dokumen terunggah dan masuk antrean verifikasi Staf ULT.', 'ok'); App.refresh();
};

// ---------- Rencana studi (ADV-UC-04) ----------
App.screen('rencana-studi', {
  title: 'Rencana studi', roles: ['mahasiswa'],
  render() {
    const p = ADV.plan(), v = ADV.validate(), pr = ADV.prof();
    const avail = DB.curricula.filter(c => !p.items.includes(c.code));
    const locked = p.status === 'Diajukan' || p.status === 'Disetujui';
    const issueFor = c => v.issues.find(i => i.code === c);
    const recovered = p.recovered; p.recovered = false;
    return pageHeader('Rencana studi', `Semester genap 2026/2027. Batas SKS mengikuti IPK (${pr.ipk.toFixed(2).replace('.', ',')}) dan aturan regulasi yang berlaku.`, '', { label: 'Dasbor studi', route: 'akademik' }) + `
    ${recovered ? `<div class="mb-4">${banner('ok', 'cloud-check', 'Koneksi pulih, draf dipulihkan', 'Semua isian Anda aman dan sudah tersinkron ke server.')}</div>` : ''}
    ${App.state.demo.offline ? `<div class="mb-4">${banner('warn', 'wifi-off', 'Koneksi terputus', 'Perubahan disimpan di perangkat ini dan dikirim otomatis saat koneksi pulih.')}</div>` : ''}
    ${p.status === 'Perlu revisi' && p.note ? `<div class="mb-4">${banner('warn', 'message-square', 'Catatan Dosen PA', esc(p.note))}</div>` : ''}
    <div class="grid gap-5 lg:grid-cols-[1fr_340px]">
      <div class="space-y-5 min-w-0">
        ${card(`${cardHead(`Mata kuliah dipilih <span class="font-normal text-ink-soft">(${p.items.length})</span>`, `<span id="save-state" class="flex items-center gap-1.5 text-xs text-ink-soft" aria-live="polite">${p.savedAt ? icon('cloud-check', 'h-4 w-4') + 'Draf tersimpan ' + fmtTime(p.savedAt) : ''}</span>`)}
          ${p.items.length ? `<ul class="divide-y divide-line">${p.items.map(c => { const k = ADV.course(c), iss = issueFor(c); return `<li class="flex items-start gap-3 p-4 ${iss ? 'bg-bad-bg/50' : ''}">
            <div class="min-w-0 flex-1"><p class="font-semibold">${esc(k.name)}</p><p class="text-sm text-ink-soft">${meta([kode(k.code), k.sks + ' SKS', k.type])}</p>${iss ? `<p class="mt-1 text-sm font-medium text-bad-fg">${icon('circle-x', 'inline h-4 w-4 -mt-0.5')} ${esc(iss.text)}</p>` : ''}</div>
            ${locked ? '' : btn('', { size: 'sm', variant: 'ghost', ic: 'trash-2', onclick: `ADV.remove('${c}')`, attrs: `aria-label="Hapus ${esc(k.name)}"` })}
          </li>`; }).join('')}</ul>` : emptyState('list-plus', 'Belum ada mata kuliah', 'Tambahkan dari daftar kurikulum di bawah.')}`)}
        ${locked ? '' : card(`${cardHead('Tambah dari kurikulum')}<ul class="divide-y divide-line">${avail.map(k => { const miss = k.prereq.filter(x => !DB.passed_courses.includes(x)); return `<li class="flex items-center gap-3 px-4 py-3"><div class="min-w-0 flex-1"><p class="font-medium">${esc(k.name)}</p><p class="text-xs text-ink-soft">${k.code}, ${k.sks} SKS, ${k.type}${miss.length ? `. <span class="text-warn-fg font-semibold">prasyarat ${miss.map(m => DB.courseNames[m]).join(', ')} belum lulus</span>` : ''}</p></div>${btn('Tambah', { size: 'sm', variant: 'secondary', ic: 'plus', onclick: `ADV.add('${k.code}')` })}</li>`; }).join('')}</ul>`)}
      </div>
      <aside class="space-y-4 min-w-0 lg:sticky lg:top-20 h-fit">
        ${card(`<div class="p-4">
          <p class="text-sm font-medium text-ink-mute">Total SKS</p>
          <p class="font-display text-3xl font-bold tabular ${v.total > v.lim.sks ? 'text-bad-fg' : ''}">${v.total}<span class="text-lg text-ink-mute"> / ${v.lim.sks}</span></p>
          <div class="mt-2">${progress(Math.min(v.total, v.lim.sks), v.lim.sks, v.total > v.lim.sks ? 'bg-bad-fg' : 'bg-brand-600', 'Total SKS terhadap batas')}</div>
          <p class="mt-2 text-xs text-ink-soft">Aturan berlaku: ${v.lim.range} → maks ${v.lim.sks} SKS (sejak ${fmtDate(v.lim.from)})</p>
        </div>
        <div class="border-t border-line p-4">${v.issues.length ? `<p class="font-semibold text-bad-fg flex items-center gap-2">${icon('circle-x', 'h-5 w-5')}${v.issues.length} pelanggaran</p><ul class="mt-2 space-y-1.5 text-sm">${v.issues.map(i => `<li class="flex gap-2">${icon(i.type === 'sks' ? 'scale' : 'link-2-off', 'h-4 w-4 mt-0.5 text-bad-fg')}<span>${esc(i.text)}</span></li>`).join('')}</ul>` : `<p class="font-semibold text-ok-fg flex items-center gap-2">${icon('circle-check', 'h-5 w-5')}Lolos validasi regulasi</p><p class="mt-1 text-sm text-ink-soft">Rencana siap diajukan ke Dosen PA.</p>`}</div>
        <div class="border-t border-line p-4 space-y-2">
          ${locked ? `<div class="flex items-center gap-2">${badge('plan', p.status)}</div><p class="text-sm text-ink-soft">Rencana dikunci selama ditinjau Dosen PA.</p>` : btn('Ajukan ke Dosen PA', { ic: 'send', cls: 'w-full', disabled: !!v.issues.length || !p.items.length, onclick: 'ADV.submitPlan()' })}
          ${linkBtn('Minta rekomendasi', 'rekomendasi', { variant: 'secondary', ic: 'list-checks', cls: 'w-full' })}
        </div>`)}
      </aside>
    </div>`;
  },
});
ADV.add = c => { ADV.plan().items.push(c); App.refresh(); ADV.touchPlan(); };
ADV.remove = c => { const a = ADV.plan().items; a.splice(a.indexOf(c), 1); App.refresh(); ADV.touchPlan(); };
ADV.submitPlan = () => {
  const p = ADV.plan(); p.status = 'Diajukan'; p.savedAt = nowISO();
  DB.advisor_assignments['u-budi'].find(s => s.id === 'u-rani').plan = 'Diajukan';
  App.notify('u-budi', { key: 'plan-rani-' + p.items.length, src: 'Advisor', level: 'Info', title: 'Rencana studi diajukan: Rani Pramesti', body: `${p.items.length} mata kuliah, ${ADV.validate().total} SKS, lolos validasi.`, link: { route: 'bimbingan' } });
  toast('Rencana studi diajukan. Dosen PA menerima notifikasi.', 'ok'); App.refresh();
};

// ---------- Rekomendasi & rasionalisasi (ADV-UC-05) ----------
App.screen('rekomendasi', {
  title: 'Rekomendasi', roles: ['mahasiswa'],
  render() {
    const ai = !App.state.demo.aiOff, r = DB.recommendations.ai, st = ADV.recState;
    const pct = x => Math.round(x * 100) + '%';
    const body = st === 'idle' ? card(emptyState('list-checks', 'Rekomendasi untuk semester depan', ai ? 'Kami menganalisis riwayat nilai, rencana studi, dan portofolio Anda. Proses paling lama 5 detik.' : 'Lapisan AI sedang dimatikan. Rekomendasi dibuat dari aturan kurikulum dan prasyarat.', btn('Buat rekomendasi', { ic: 'list-checks', onclick: 'ADV.runRec()' })))
      : st === 'loading' ? card(`<div class="p-6" aria-busy="true"><p class="flex items-center gap-2 font-semibold">${icon('loader', 'h-5 w-5 animate-spin')}${ai ? 'Menganalisis data akademik…' : 'Mencocokkan aturan kurikulum…'}</p><p class="text-sm text-ink-soft mt-1">Biasanya selesai dalam 2–5 detik.</p>${skeletonList(3)}</div>`)
      : `
      <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <div class="space-y-3 min-w-0">
          <h2 class="font-display text-lg font-bold">Mata kuliah yang disarankan</h2>
          ${r.courses.map(c => { const k = ADV.course(c.code), fb = ADV.recFeedback[c.code]; return card(`<div class="p-4">
            <div class="flex flex-wrap items-start justify-between gap-2"><div class="min-w-0"><p class="font-semibold">${esc(k.name)}</p><p class="text-sm text-ink-soft">${meta([kode(k.code), k.sks + ' SKS', k.type])}</p></div>
              ${ai ? `<div class="text-right"><p class="text-sm font-medium text-ink-mute">Keyakinan</p><p class="font-display text-xl font-bold tabular ${c.confidence >= .75 ? 'text-ok-fg' : 'text-warn-fg'}">${pct(c.confidence)}</p></div>` : tag('Berbasis aturan', 'idle', 'scale')}</div>
            <details class="mt-3 rounded-ctl bg-ground p-3 text-sm" ${c === r.courses[0] ? 'open' : ''}><summary class="font-semibold text-brand-700">Mengapa disarankan?</summary>
              <dl class="mt-2 grid gap-2">${kv('Aturan yang dipakai', esc(c.rule))}${kv('Data dasar', esc(c.basis))}${ai ? kv('Tingkat keyakinan', pct(c.confidence) + ' (klasifikasi sederhana, bisa dimatikan)') : ''}</dl></details>
            <div class="mt-3 flex flex-wrap items-center gap-2">
              ${ADV.plan().items.includes(c.code) ? tag('Sudah di rencana', 'ok', 'check') : btn('Tambah ke rencana', { size: 'sm', variant: 'secondary', ic: 'plus', onclick: `ADV.plan().items.push('${c.code}'); ADV.plan().savedAt=nowISO(); toast('Ditambahkan ke rencana studi dan divalidasi ulang.','ok'); App.refresh()` })}
              <span class="ml-auto text-sm text-ink-soft">${fb ? (fb === 'y' ? 'Terima kasih, dicatat membantu.' : 'Terima kasih, dicatat untuk evaluasi.') : `Membantu? <button class="font-semibold text-brand-700 underline" onclick="ADV.recFeedback['${c.code}']='y'; App.refresh()">Ya</button> · <button class="font-semibold text-brand-700 underline" onclick="ADV.recFeedback['${c.code}']='n'; App.refresh()">Tidak</button>`}</span>
            </div></div>`); }).join('')}
          <p class="text-sm text-ink-soft">${icon('shield-check', 'inline h-4 w-4 -mt-0.5')} Semua saran sudah lolos validasi prasyarat dan batas SKS.</p>
        </div>
        <aside class="space-y-4 min-w-0">
          ${ai ? card(`${cardHead('Skill gap')}<ul class="space-y-3 p-4">${r.gaps.map(g => `<li><div class="flex justify-between text-sm"><span class="font-medium">${g.skill}</span><span class="tabular text-ink-soft">${g.level}/${g.target}</span></div><div class="mt-1">${progress(g.level, 100, g.level < g.target - 20 ? 'bg-warn-solid' : 'bg-brand-600', g.skill)}</div></li>`).join('')}</ul>`) + card(`${cardHead('Proyeksi karier')}<ul class="divide-y divide-line">${r.careers.map(c => `<li class="p-4"><div class="flex justify-between gap-2"><p class="font-semibold">${c.name}</p><span class="font-bold tabular">${pct(c.fit)}</span></div><p class="text-sm text-ink-soft">${esc(c.why)}</p></li>`).join('')}</ul>`)
            : card(`<div class="p-4">${banner('info', 'info', 'Skill gap dan proyeksi karier sementara tidak tersedia', 'Fitur ini butuh lapisan AI. Dasbor dan validasi rencana studi tetap berjalan normal.')}</div>`)}
          ${card(`<div class="p-4 text-sm"><p class="font-semibold">Ragu dengan saran ini?</p><p class="text-ink-soft mt-1">Diskusikan dengan Dosen PA atau ajukan pengecualian ke Layanan Akademik.</p><div class="mt-3">${linkBtn('Eskalasi', 'eskalasi', { size: 'sm', variant: 'secondary', ic: 'arrow-up-right' })}</div></div>`)}
        </aside>
      </div>`;
    return pageHeader('Rekomendasi studi', ai ? 'Saran mata kuliah, skill gap, dan proyeksi karier beserta alasannya.' : 'Mode berbasis aturan: lapisan AI sedang dimatikan.', st === 'done' ? btn('Buat ulang', { variant: 'secondary', ic: 'rotate-cw', onclick: 'ADV.runRec()' }) : '', { label: 'Rencana studi', route: 'rencana-studi' }) +
      (App.state.demo.aiOff ? `<div class="mb-4">${banner('warn', 'bot-off', 'Rekomendasi AI sementara tidak tersedia', 'Saran di bawah dibuat dari aturan prasyarat dan kurikulum. Dasbor dan validasi tetap berjalan.')}</div>` : '') + body;
  },
});
ADV.runRec = () => { ADV.recState = 'loading'; App.refresh(); setTimeout(() => { ADV.recState = 'done'; App.refresh(); }, 1600); };

// ---------- Eskalasi (ADV-UC-07) ----------
App.screen('eskalasi', {
  title: 'Eskalasi', roles: ['mahasiswa'],
  render() {
    const pr = ADV.prof(), v = ADV.validate(), mine = DB.escalations.filter(e => e.student === App.state.user);
    const t = ADV.escType || 'pa';
    const summary = `IPK ${pr.ipk.toFixed(2).replace('.', ',')}, IPS terakhir ${pr.ipsLast.toFixed(2).replace('.', ',')}, ${pr.sksPassed}/${pr.sksRequired} SKS. Rencana studi: ${ADV.plan().items.length} mata kuliah, ${v.total} SKS${v.issues.length ? `, ${v.issues.length} pelanggaran (${v.issues.map(i => i.text).join(' ')})` : ', lolos validasi'}.`;
    return pageHeader('Eskalasi', 'Bawa kasus Anda ke orang yang tepat. Data hanya dikirim setelah Anda menyetujui.', '', { label: 'Dasbor studi', route: 'akademik' }) + `
    <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
      <form novalidate onsubmit="ADV.sendEsc(event)" class="rounded-card bg-white ring-1 ring-line p-4 sm:p-5 space-y-4 min-w-0">
        <fieldset><legend class="${labelCls}">Ke mana kasus ini dikirim?</legend>
          <div class="grid gap-2 sm:grid-cols-2">${[['pa', 'user-round', 'Dosen PA', 'Isu strategis: beban studi, strategi mengulang, arah karier'], ['tiket', 'ticket', 'Tiket helpdesk', 'Pengecualian administratif, mis. ambil SKS di atas batas']].map(([k, ic, l, h]) => `
            <label class="flex cursor-pointer gap-3 rounded-card p-3 ring-1 ring-inset ${t === k ? 'ring-2 ring-brand-500 bg-brand-50' : 'ring-line'}"><input type="radio" name="esc-type" value="${k}" ${t === k ? 'checked' : ''} onchange="ADV.escType='${k}'; App.refresh()" class="mt-1 h-4 w-4 text-brand-700"><span>${icon(ic, 'h-5 w-5 text-brand-700')}<span class="block font-semibold mt-1">${l}</span><span class="block text-sm text-ink-soft">${h}</span></span></label>`).join('')}</div>
        </fieldset>
        ${t === 'tiket' ? select('esc-cat', 'Kategori tiket', DB.ticket_categories.filter(c => !c.redirect && c.unit).map(c => [c.id, c.name]), { value: 'krs' }) : ''}
        ${textarea('esc-q', 'Pertanyaan atau permintaan Anda', { req: true, rows: 3, ph: t === 'pa' ? 'mis. Apakah sebaiknya saya mengulang Probabilitas dan Statistika semester ini?' : 'mis. Saya mohon izin mengambil 23 SKS karena Kerja Praktik wajib semester ini.' })}
        <div><p class="${labelCls}">Ringkasan data yang akan dikirim</p><p class="rounded-ctl bg-ground p-3 text-sm text-ink-soft">${esc(summary)}</p></div>
        ${checkbox('esc-consent', `Saya setuju data di atas dikirim ke ${t === 'pa' ? 'Dosen PA saya (' + esc(DB.users[pr.advisor].name) + ')' : 'unit layanan melalui tiket helpdesk'}.`, { hint: 'Tanpa persetujuan ini tidak ada data yang dikirim.', attrs: `onchange="document.getElementById('esc-send').disabled=!this.checked"` })}
        <div class="flex flex-wrap gap-2 border-t border-line pt-4">${btn(t === 'pa' ? 'Kirim ke Dosen PA' : 'Buat tiket', { type: 'submit', ic: 'send', disabled: true, attrs: 'id="esc-send"' })}${btn('Batal', { variant: 'ghost', onclick: `toast('Eskalasi dibatalkan. Tidak ada data yang dikirim.','info'); App.go('akademik')` })}</div>
      </form>
      ${card(`${cardHead('Riwayat eskalasi')}${mine.length ? `<ul class="divide-y divide-line">${mine.map(e => `<li class="p-4 text-sm"><div class="flex justify-between gap-2">${kode(e.id)}${badge('esc', e.status)}</div><p class="mt-1">${esc(e.summary)}</p>${e.ticket ? `<p class="mt-1">Tiket: <a href="#tiket-detail" onclick="App.state.params={id:'${e.ticket}'}" class="font-mono font-semibold text-brand-700">${e.ticket}</a></p>` : ''}${e.answer ? `<p class="mt-2 rounded-ctl bg-ok-bg p-2 text-ok-fg"><b>Dosen PA:</b> ${esc(e.answer)}</p>` : ''}</li>`).join('')}</ul>` : emptyState('messages-square', 'Belum ada eskalasi', 'Kasus yang Anda kirim akan muncul di sini beserta jawabannya.')}`)}
    </div>`;
  },
});
ADV.sendEsc = e => {
  e.preventDefault();
  if (!document.getElementById('esc-consent').checked) return;
  const q = document.getElementById('esc-q').value.trim(); setFieldError('esc-q', q ? '' : 'Tulis pertanyaan atau permintaan Anda.'); if (!q) return;
  const t = ADV.escType || 'pa', id = 'ES-2611-' + (++__seq);
  if (t === 'pa') {
    DB.escalations.unshift({ id, student: App.state.user, studentName: App.me.name, type: 'Dosen PA', summary: q, status: 'Menunggu jawaban', at: nowISO() });
    App.notify('u-budi', { key: id, src: 'Advisor', level: 'Info', title: `Eskalasi baru dari ${App.me.name}`, body: q.slice(0, 80), link: { route: 'bimbingan' } });
    toast('Kasus terkirim ke Dosen PA. Anda akan diberi tahu saat dijawab.', 'ok');
  } else {
    const cat = document.getElementById('esc-cat').value, c = POR.cat(cat), tk = { id: newId('TK'), user: App.state.user, cat, unit: c.unit, title: 'Eskalasi Advisor: ' + q.slice(0, 50), desc: q + '\n\nRingkasan dari Advisor (dikirim dengan persetujuan mahasiswa).', status: 'Diajukan', createdAt: nowISO(), slaBreached: false, rating: null, attachments: [], comments: [], history: [{ at: nowISO(), text: `Dibuat dari eskalasi ${id}, masuk antrean ${DB.units[c.unit]}` }] };
    DB.tickets.unshift(tk);
    DB.escalations.unshift({ id, student: App.state.user, type: 'Tiket', summary: q, status: 'Menunggu jawaban', at: nowISO(), ticket: tk.id });
    toast(`Tiket ${tk.id} dibuat di Portal dan tercatat di riwayat eskalasi.`, 'ok');
  }
  App.refresh();
};

// ---------- Dosen PA: mahasiswa bimbingan (ADV-UC-06) ----------
App.screen('bimbingan', {
  title: 'Mahasiswa bimbingan', list: true, roles: ['dosen_pa'],
  render(p) {
    const list = DB.advisor_assignments[App.state.user] || [], sel = list.find(s => s.id === (p.id || ADV.pickStudent)) || null;
    const esc2 = DB.escalations.filter(e => e.type === 'Dosen PA' && list.some(s => s.id === e.student));
    return pageHeader('Mahasiswa bimbingan', 'Hanya mahasiswa bimbingan Anda yang tampil. Setiap akses tercatat di audit trail.') + `
    ${esc2.filter(e => e.status === 'Menunggu jawaban').length ? `<div class="mb-5">${banner('warn', 'messages-square', `${esc2.filter(e => e.status === 'Menunggu jawaban').length} eskalasi menunggu jawaban`, 'Jawab dari kartu Eskalasi di bawah.')}</div>` : ''}
    <div class="grid gap-5 lg:grid-cols-[1fr_380px]">
      ${card(`<div class="scroll-x"><table class="w-full min-w-[560px] text-sm"><thead class="bg-ground text-left text-sm font-semibold text-ink-soft"><tr><th class="px-4 py-2">Mahasiswa</th><th class="px-4 py-2 text-right">IPK</th><th class="px-4 py-2 text-right">SKS</th><th class="px-4 py-2">Rencana</th><th class="px-4 py-2"><span class="sr-only">Aksi</span></th></tr></thead><tbody>${list.map(s => `
        <tr class="border-t border-line ${sel && sel.id === s.id ? 'bg-brand-50' : ''}"><td class="px-4 py-3"><p class="font-semibold">${esc(s.name)}</p><p class="mt-0.5">${kode(s.nim)}</p>${s.warning ? `<p class="mt-1">${tag('Early warning: ' + s.warning, 'bad', 'siren')}</p>` : ''}</td>
        <td class="px-4 py-3 text-right tabular">${s.ipk.toFixed(2).replace('.', ',')}</td><td class="px-4 py-3 text-right tabular">${s.sks}</td><td class="px-4 py-3">${badge('plan', s.plan)}</td>
        <td class="px-4 py-3 text-right">${btn('Tinjau', { size: 'sm', variant: 'secondary', onclick: `ADV.pickStudent='${s.id}'; App.refresh()` })}</td></tr>`).join('')}</tbody></table></div>`)}
      <div class="space-y-5 min-w-0">
        ${sel ? card(`${cardHead('Tinjau: ' + esc(sel.name), badge('plan', sel.plan))}<div class="p-4 text-sm space-y-3">
          ${sel.id === 'u-rani' ? `<ul class="space-y-1">${ADV.plan().items.map(c => `<li class="flex justify-between gap-2"><span>${esc(ADV.course(c).name)}</span><span class="tabular text-ink-soft">${ADV.course(c).sks} SKS</span></li>`).join('')}</ul><p class="font-semibold">Total ${ADV.validate().total} SKS · ${ADV.validate().issues.length ? `<span class="text-bad-fg">${ADV.validate().issues.length} pelanggaran</span>` : '<span class="text-ok-fg">lolos validasi</span>'}</p>
            <div><p class="font-semibold">Skill gap utama</p><p class="text-ink-soft">${DB.recommendations.ai.gaps.map(g => g.skill + ' (' + g.level + '/' + g.target + ')').join(', ')}</p></div>` : `<p class="text-ink-soft">Rencana studi ${esc(sel.name)}: 7 mata kuliah, 20 SKS (contoh data).</p>`}
          ${sel.plan === 'Diajukan' ? `${textarea('pa-note', 'Catatan untuk mahasiswa <span class="font-normal text-ink-mute">(wajib bila minta revisi)</span>', { rows: 3 })}<div class="flex gap-2">${btn('Minta revisi', { size: 'sm', variant: 'dangerSoft', onclick: `ADV.review('${sel.id}', false)` })}${btn('Setujui rencana', { size: 'sm', ic: 'check', onclick: `ADV.review('${sel.id}', true)` })}</div>` : `<p class="text-ink-soft">${sel.plan === 'Draf' ? 'Rencana masih draf, belum diajukan mahasiswa.' : 'Rencana sudah disetujui.'}</p>`}
        </div>`) : card(emptyState('user-round-search', 'Pilih mahasiswa', 'Tekan Tinjau untuk melihat dasbor, skill gap, dan rencana studinya.'))}
        ${card(`${cardHead('Eskalasi')}${esc2.length ? `<ul class="divide-y divide-line">${esc2.map(e => `<li class="p-4 text-sm"><div class="flex justify-between gap-2"><b>${esc(e.studentName)}</b>${badge('esc', e.status)}</div><p class="mt-1">${esc(e.summary)}</p><p class="text-xs text-ink-mute">${fmtDT(e.at)}</p>${e.status === 'Menunggu jawaban' ? `<div class="mt-2"><label for="ans-${e.id}" class="${labelCls}">Arahan untuk mahasiswa</label><div class="flex gap-2"><input id="ans-${e.id}" class="${ctlCls} !py-1.5 text-sm">${btn('Jawab', { size: 'sm', onclick: `ADV.answer('${e.id}')` })}</div></div>` : `<p class="mt-2 rounded-ctl bg-ok-bg p-2 text-ok-fg">${esc(e.answer)}</p>`}</li>`).join('')}</ul>` : emptyState('messages-square', 'Tidak ada eskalasi', 'Kasus dari mahasiswa bimbingan muncul di sini.')}`)}
      </div>
    </div>`;
  },
});
ADV.review = (sid, ok) => {
  const note = (document.getElementById('pa-note') || {}).value || '';
  if (!ok && !note.trim()) { setFieldError('pa-note', 'Tulis catatan agar mahasiswa tahu apa yang perlu diubah.'); return; }
  const s = DB.advisor_assignments[App.state.user].find(x => x.id === sid); s.plan = ok ? 'Disetujui' : 'Perlu revisi';
  if (sid === 'u-rani') { const p = DB.study_plans['u-rani']; p.status = s.plan; p.note = note || null; App.notify('u-rani', { key: 'review-' + Date.now(), src: 'Advisor', level: 'Info', title: ok ? 'Rencana studi disetujui Dosen PA' : 'Rencana studi perlu revisi', body: note || 'Rencana studi Anda sudah ditinjau.', link: { route: 'rencana-studi' } }); }
  toast(ok ? 'Rencana disetujui. Mahasiswa menerima notifikasi.' : 'Catatan revisi terkirim ke mahasiswa.', 'ok'); App.refresh();
};
ADV.answer = id => {
  const v = document.getElementById('ans-' + id).value.trim(); if (!v) { toast('Tulis arahan dulu.', 'warn'); return; }
  const e = DB.escalations.find(x => x.id === id); e.answer = v; e.status = 'Dijawab';
  if (DB.users[e.student]) App.notify(e.student, { key: id + ':ans', src: 'Advisor', level: 'Info', title: 'Dosen PA menjawab eskalasi Anda', body: v.slice(0, 80), link: { route: 'eskalasi' } });
  toast('Jawaban terkirim. Mahasiswa diberi tahu lewat Portal.', 'ok'); App.refresh();
};

// ---------- Staf Akademik: parameter regulasi (ADV-UC-10) ----------
App.screen('regulasi', {
  title: 'Parameter regulasi', list: true, roles: ['staf_akademik'],
  render() {
    return pageHeader('Parameter regulasi', 'Batas SKS per rentang IPK. Aturan baru berlaku mulai tanggal yang ditentukan tanpa deploy ulang; sebelum tanggal itu aturan lama tetap dipakai.') +
      card(`<div class="scroll-x"><table class="w-full min-w-[560px] text-sm"><thead class="bg-ground text-left text-sm font-semibold text-ink-soft"><tr><th class="px-4 py-2">Rentang IPK</th><th class="px-4 py-2 w-36">Batas SKS</th><th class="px-4 py-2 w-48">Berlaku mulai</th></tr></thead><tbody>${DB.regulation_params.map(r => `
        <tr class="border-t border-line"><td class="px-4 py-3 font-medium">${r.range}${r.next ? `<span class="mt-1 block">${tag(`Terjadwal: ${r.next.sks} SKS mulai ${fmtDate(r.next.from)}`, 'warn', 'calendar-clock')}</span>` : ''}</td>
        <td class="px-4 py-3"><label for="rg-sks-${r.id}" class="sr-only">Batas SKS ${r.range}</label><input id="rg-sks-${r.id}" type="number" min="1" max="24" value="${r.sks}" class="${ctlCls} !py-1.5"></td>
        <td class="px-4 py-3"><label for="rg-from-${r.id}" class="sr-only">Berlaku mulai</label><input id="rg-from-${r.id}" type="date" value="${r.from}" class="${ctlCls} !py-1.5"></td></tr>`).join('')}</tbody></table></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line p-3"><p class="text-sm text-ink-soft">Prasyarat mata kuliah, struktur kurikulum, dan syarat SKM dikelola di tab terpisah (pola layar sama).</p>${btn('Simpan perubahan', { ic: 'save', onclick: 'ADV.saveReg()' })}</div>`) +
      card(`${cardHead('Audit trail')}<ul class="divide-y divide-line text-sm">${DB.regulation_audit.map(a => `<li class="p-4"><p>${esc(a.text)}</p><p class="text-xs text-ink-mute">${meta([['user', esc(a.by)], ['clock', fmtDT(a.at)]])}</p></li>`).join('')}</ul>`, 'mt-5');
  },
});
ADV.saveReg = () => {
  let n = 0;
  DB.regulation_params.forEach(r => {
    const s = Number(document.getElementById('rg-sks-' + r.id).value), f = document.getElementById('rg-from-' + r.id).value;
    if (s === r.sks && f === r.from) return;
    n++;
    DB.regulation_audit.unshift({ at: nowISO(), by: App.me.name, text: `Batas SKS ${r.range}: ${r.sks} → ${s}, berlaku ${fmtDate(f)}` });
    // ADV-AC-07.2: aturan bertanggal masa depan disimpan terpisah; aturan lama tetap dipakai sampai tanggal itu
    if (f > nowISO().slice(0, 10)) r.next = { sks: s, from: f }; else { r.sks = s; r.from = f; r.next = null; }
  });
  toast(n ? `${n} parameter disimpan. Tercatat di audit trail.` : 'Tidak ada perubahan.', n ? 'ok' : 'info'); App.refresh();
};
