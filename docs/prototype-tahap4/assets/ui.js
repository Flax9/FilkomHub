// Komponen dasar FilkomHub. Setiap fungsi mengembalikan string HTML (Tailwind),
// supaya mudah dipetakan ke komponen Blade (<x-badge>, <x-button>, ...) di Tahap 5.

const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const icon = (name, cls = '') => `<i data-lucide="${name}" class="${cls}" aria-hidden="true"></i>`;

// ---------- Badge status (warna + titik + teks; tidak mengandalkan warna saja) ----------
const TONES = {
  ok: 'bg-ok-bg text-ok-fg ring-ok-line', warn: 'bg-warn-bg text-warn-fg ring-warn-line', bad: 'bg-bad-bg text-bad-fg ring-bad-line',
  info: 'bg-info-bg text-info-fg ring-info-line', idle: 'bg-idle-bg text-idle-fg ring-idle-line', brand: 'bg-brand-700 text-white ring-brand-700',
};
const STATUS_TONE = {
  booking: { 'Diajukan': ['warn', 'Menunggu persetujuan'], 'Disetujui': ['ok'], 'Ditolak': ['bad'], 'Dibatalkan': ['idle'], 'Kedaluwarsa': ['idle'], 'Selesai': ['info'] },
  ticket: { 'Diajukan': ['info'], 'Diproses': ['warn'], 'Selesai': ['ok'] },
  damage: { 'Baru': ['info'], 'Diproses': ['warn'], 'Selesai': ['ok'] },
  room: { 'Tersedia': ['ok'], 'Terpakai': ['warn'], 'Tidak tersedia': ['idle'] },
  doc: { 'Menunggu': ['warn', 'Menunggu verifikasi'], 'Terverifikasi': ['ok'], 'Ditolak': ['bad'] },
  level: { 'Penting': ['bad'], 'Info': ['info'] },
  plan: { 'Draf': ['idle'], 'Diajukan': ['warn', 'Diajukan ke Dosen PA'], 'Disetujui': ['ok'], 'Perlu revisi': ['bad'] },
  esc: { 'Menunggu jawaban': ['warn'], 'Dijawab': ['ok'] },
};
function badge(kind, status, extra = '') {
  const [tone, label] = (STATUS_TONE[kind] || {})[status] || ['idle'];
  return `<span class="inline-flex items-center rounded-label px-2 py-0.5 text-xs font-semibold ring-1 ring-inset whitespace-nowrap ${TONES[tone]} ${extra}">${esc(label || status)}</span>`;
}
const tag = (text, tone = 'idle', ic = '') => `<span class="inline-flex items-center gap-1 rounded-label px-2 py-0.5 text-xs font-semibold ring-1 ring-inset whitespace-nowrap ${TONES[tone]}">${ic ? icon(ic, 'h-3.5 w-3.5') : ''}${esc(text)}</span>`;
const srcTag = src => tag(src, { Portal: 'brand', Facility: 'info', Advisor: 'idle' }[src] || 'idle', { Portal: 'megaphone', Facility: 'door-open', Advisor: 'graduation-cap' }[src]);
const slaFlag = () => tag('Lewat SLA', 'bad', 'alarm-clock');

// ---------- Tombol ----------
const BTN = {
  primary: 'bg-brand-700 text-white hover:bg-brand-800 active:bg-brand-900',
  secondary: 'bg-white text-brand-700 ring-1 ring-inset ring-brand-200 hover:bg-brand-50 active:bg-brand-100',
  ghost: 'text-brand-700 hover:bg-brand-50 active:bg-brand-100',
  danger: 'bg-bad-fg text-white hover:bg-red-800 active:bg-red-900',
  dangerSoft: 'bg-white text-bad-fg ring-1 ring-inset ring-bad-line hover:bg-bad-bg active:bg-bad-line',
};
function btn(label, { variant = 'primary', ic = '', onclick = '', type = 'button', disabled = false, size = 'md', cls = '', attrs = '' } = {}) {
  // Tombol berlabel tidak diberi ikon (labelnya sudah cukup); ikon hanya untuk tombol ikon dengan aria-label.
  // Ukuran sm tetap >= 36 px tinggi, md >= 44 px (target sentuh R-03).
  const sz = size === 'sm' ? 'px-3 py-2 text-sm min-h-9' : 'px-4 py-2.5 text-sm min-h-11';
  return `<button type="${type}" ${onclick ? `onclick="${onclick}"` : ''} ${disabled ? 'disabled' : ''} ${attrs}
    class="inline-flex items-center justify-center gap-2 rounded-ctl font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed ${sz} ${BTN[variant]} ${cls}">${ic && !label ? icon(ic) : ''}${label ? `<span>${label}</span>` : ''}</button>`;
}
const linkBtn = (label, route, opts = {}) => btn(label, { ...opts, onclick: `App.go('${route}'${opts.id ? `,{id:'${opts.id}'}` : ''})` });

// ---------- Kerangka halaman ----------
function pageHeader(title, sub = '', actions = '', back = '') {
  return `<div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div class="min-w-0">
      ${back ? `<button onclick="App.go('${back.route}'${back.id ? `,{id:'${back.id}'}` : ''})" class="-ml-1 mb-1 inline-flex min-h-10 items-center gap-1 rounded-ctl px-1 text-sm font-medium text-brand-600 hover:underline active:bg-brand-50">${icon('arrow-left', 'h-4 w-4')}${esc(back.label)}</button>` : ''}
      ${title ? `<h1 class="text-2xl font-bold text-ink">${title}</h1>` : ''}
      ${sub ? `<p class="mt-1 text-ink-soft max-w-2xl">${sub}</p>` : ''}
    </div>
    ${actions ? `<div class="flex flex-wrap gap-2">${actions}</div>` : ''}
  </div>`;
}
const card = (inner, cls = '') => `<section class="rounded-card bg-white ring-1 ring-line ${cls}">${inner}</section>`;
const cardHead = (title, right = '') => `<div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3"><h2 class="font-display text-base font-bold">${title}</h2>${right}</div>`;
const kode = s => `<span class="kode">${esc(s)}</span>`;
const kv = (k, v) => `<div class="flex flex-col gap-0.5 min-w-0"><dt class="text-sm font-medium text-ink-mute">${k}</dt><dd class="text-ink break-words">${v}</dd></div>`;

// ---------- Form ----------
const labelCls = 'block text-sm font-semibold text-ink mb-1';
const ctlCls = 'block w-full rounded-ctl border border-slate-300 bg-white px-3 py-2.5 text-[15px] text-ink placeholder:text-slate-500 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 aria-[invalid=true]:border-bad-fg aria-[invalid=true]:ring-bad-bg';
function field(id, label, control, { hint = '', error = '', req = false } = {}) {
  return `<div class="min-w-0" id="wrap-${id}">
    <label for="${id}" class="${labelCls}">${label}${req ? ' <span class="text-bad-fg" aria-hidden="true">*</span>' : ''}</label>
    ${control}
    ${hint ? `<p class="mt-1 text-xs text-ink-mute" id="${id}-hint">${hint}</p>` : ''}
    <p class="mt-1 text-sm font-medium text-bad-fg ${error ? '' : 'hidden'}" id="${id}-err" role="alert">${error ? icon('circle-alert', 'inline h-4 w-4 -mt-0.5 mr-1') + esc(error) : ''}</p>
  </div>`;
}
const input = (id, label, { type = 'text', value = '', ph = '', req = false, hint = '', error = '', attrs = '' } = {}) =>
  field(id, label, `<input id="${id}" name="${id}" type="${type}" value="${esc(value)}" placeholder="${esc(ph)}" ${req ? 'required aria-required="true"' : ''} ${error ? 'aria-invalid="true"' : ''} class="${ctlCls}" ${attrs}>`, { hint, error, req });
const textarea = (id, label, { value = '', ph = '', req = false, rows = 4, hint = '', error = '', attrs = '' } = {}) =>
  field(id, label, `<textarea id="${id}" name="${id}" rows="${rows}" placeholder="${esc(ph)}" ${req ? 'required aria-required="true"' : ''} class="${ctlCls}" ${attrs}>${esc(value)}</textarea>`, { hint, error, req });
const select = (id, label, options, { value = '', req = false, hint = '', error = '', attrs = '', placeholder = '' } = {}) =>
  field(id, label, `<select id="${id}" name="${id}" ${req ? 'required aria-required="true"' : ''} class="${ctlCls}" ${attrs}>${placeholder ? `<option value="">${placeholder}</option>` : ''}${options.map(o => { const [v, l] = Array.isArray(o) ? o : [o, o]; return `<option value="${esc(v)}" ${String(v) === String(value) ? 'selected' : ''}>${esc(l)}</option>`; }).join('')}</select>`, { hint, error, req });
const checkbox = (id, label, { checked = false, disabled = false, attrs = '', hint = '' } = {}) =>
  `<label for="${id}" class="flex items-start gap-3 ${disabled ? 'opacity-70' : 'cursor-pointer'}"><input id="${id}" name="${id}" type="checkbox" ${checked ? 'checked' : ''} ${disabled ? 'disabled' : ''} class="mt-0.5 h-5 w-5 rounded border-slate-400 text-brand-700 focus:ring-brand-500" ${attrs}><span><span class="text-sm font-medium text-ink">${label}</span>${hint ? `<span class="block text-xs text-ink-mute">${hint}</span>` : ''}</span></label>`;
function setFieldError(id, msg) {
  const el = document.getElementById(id), err = document.getElementById(id + '-err');
  if (el) el.setAttribute('aria-invalid', msg ? 'true' : 'false');
  if (err) { err.classList.toggle('hidden', !msg); err.innerHTML = msg ? icon('circle-alert', 'inline h-4 w-4 -mt-0.5 mr-1') + esc(msg) : ''; App.icons(); }
}

// ---------- State standar: kosong, galat, memuat, terlarang ----------
function emptyState(ic, title, text, action = '') {
  return `<div class="flex flex-col items-center text-center gap-2 px-6 py-12">
    <div class="grid h-12 w-12 place-items-center rounded-full bg-brand-50 text-brand-700 icon-lg">${icon(ic)}</div>
    <h3 class="font-display text-base font-bold mt-1">${title}</h3>
    <p class="text-sm text-ink-soft max-w-sm">${text}</p>
    ${action ? `<div class="mt-2">${action}</div>` : ''}
  </div>`;
}
function errorState(retry = 'App.refresh()') {
  return emptyState('cloud-off', 'Data belum bisa dimuat', 'Server tidak merespons. Periksa koneksi, lalu coba lagi. Data Anda yang tersimpan tidak terpengaruh.', btn('Coba lagi', { variant: 'secondary', ic: 'rotate-cw', onclick: retry }));
}
function skeletonList(n = 4, what = '') {
  return `<div class="space-y-3 p-4" aria-busy="true"><p class="text-sm text-ink-soft">Memuat ${esc(what || 'data')}…</p>${Array.from({ length: n }, () => `<div class="flex gap-3"><div class="skeleton h-10 w-10 shrink-0"></div><div class="flex-1 space-y-2"><div class="skeleton h-4 w-2/3"></div><div class="skeleton h-3 w-1/2"></div></div></div>`).join('')}</div>`;
}
function banner(tone, ic, title, text = '', action = '') {
  return `<div class="flex flex-wrap items-start gap-3 rounded-card px-4 py-3 ring-1 ring-inset ${TONES[tone]}" role="${tone === 'bad' || tone === 'warn' ? 'alert' : 'status'}">
    <span class="mt-0.5">${icon(ic, 'h-5 w-5')}</span>
    <div class="flex-1 min-w-[12rem]"><p class="font-semibold">${title}</p>${text ? `<p class="text-sm opacity-90">${text}</p>` : ''}</div>
    ${action}
  </div>`;
}

// ---------- Toast ----------
function toast(msg, tone = 'ok') {
  const root = document.getElementById('toast-root');
  const el = document.createElement('div');
  const ic = { ok: 'circle-check', bad: 'circle-x', warn: 'triangle-alert', info: 'info' }[tone];
  el.className = 'toast-in flex items-start gap-3 rounded-card bg-ink px-4 py-3 text-sm text-white shadow-pop';
  el.setAttribute('role', 'status');
  el.innerHTML = `${icon(ic, 'h-5 w-5 ' + (tone === 'ok' ? 'text-green-300' : tone === 'bad' ? 'text-red-300' : tone === 'warn' ? 'text-amber-300' : 'text-blue-200'))}<span class="flex-1">${msg}</span>`;
  root.appendChild(el); App.icons();
  setTimeout(() => el.remove(), 4200);
}

// ---------- Modal ----------
let __lastFocus = null;
function modal({ title, body, actions = '', size = 'max-w-lg', dismissable = true }) {
  __lastFocus = document.activeElement;
  document.getElementById('modal-root').innerHTML = `
  <div class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center bg-brand-900/50 p-0 sm:p-4" ${dismissable ? 'onclick="if(event.target===this) closeModal()"' : ''}>
    <div role="dialog" aria-modal="true" aria-labelledby="modal-title" class="w-full ${size} max-h-[92vh] overflow-y-auto rounded-t-2xl sm:rounded-card bg-white shadow-pop" style="padding-bottom: env(safe-area-inset-bottom, 0px)">
      <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
        <h2 id="modal-title" class="font-display text-lg font-bold">${title}</h2>
        ${dismissable ? `<button onclick="closeModal()" class="rounded-ctl p-1 text-ink-soft hover:bg-ground" aria-label="Tutup">${icon('x')}</button>` : ''}
      </div>
      <div class="px-5 py-4">${body}</div>
      ${actions ? `<div class="flex flex-wrap justify-end gap-2 border-t border-line px-5 py-3">${actions}</div>` : ''}
    </div>
  </div>`;
  App.icons();
  const first = document.querySelector('#modal-root [role=dialog] textarea, #modal-root [role=dialog] input, #modal-root [role=dialog] select, #modal-root [role=dialog] button');
  first && first.focus();
}
function closeModal() { document.getElementById('modal-root').innerHTML = ''; __lastFocus && __lastFocus.focus && __lastFocus.focus(); }
document.addEventListener('keydown', e => { if (e.key === 'Escape' && document.querySelector('#modal-root [role=dialog]') && document.querySelector('#modal-root [onclick*=closeModal]')) closeModal(); });

// ---------- Angka ringkas ----------
function stat(label, value, sub = '', tone = '') {
  return `<div class="rounded-card bg-white ring-1 ring-line px-4 py-3 min-w-0">
    <p class="text-sm font-medium text-ink-mute">${label}</p>
    <p class="mt-1 font-display text-2xl font-bold tabular ${tone}">${value}</p>
    ${sub ? `<p class="text-sm text-ink-soft">${sub}</p>` : ''}
  </div>`;
}
function progress(value, max, tone = 'bg-brand-600', label = '') {
  const pct = Math.min(100, Math.round(value / max * 100));
  return `<div class="h-2.5 w-full rounded-full bg-idle-bg" role="progressbar" aria-valuenow="${value}" aria-valuemin="0" aria-valuemax="${max}" aria-label="${esc(label)}"><div class="h-2.5 rounded-full ${tone}" style="width:${pct}%"></div></div>`;
}
function tabs(items, active, onclick) {
  return `<div class="flex gap-1 overflow-x-auto border-b border-line" role="tablist">${items.map(([k, l]) => `<button role="tab" aria-selected="${k === active}" onclick="${onclick}('${k}')" class="min-h-11 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-semibold ${k === active ? 'border-brand-700 text-brand-700' : 'border-transparent text-ink-soft hover:text-ink'}">${l}</button>`).join('')}</div>`;
}
