/*
 * Reis CMS — Medya Kütüphanesi yöneticisi.
 * Blok editörü seçicisiyle (be-media.js) aynı uçları kullanır:
 *   GET  admin/blocks/media           → liste (kind, q, sort, page, per_page)
 *   PATCH admin/blocks/media/{id}      → başlık / alt metin / alt yazı
 *   POST admin/medias/create-ajax      → yükleme (alan: file)
 *   DELETE admin/media/delete/{id}     → tekil sil
 *   POST admin/media/delete-multiple   → toplu sil ({ ids })
 */
(function () {
  'use strict';
  const root = document.getElementById('media-manager');
  if (!root) return;

  const cfg = root.dataset;
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const fmtSize = (b) => (!b ? '' : b < 1048576 ? Math.max(1, Math.round(b / 1024)) + ' KB' : (b / 1048576).toFixed(1).replace('.', ',') + ' MB');
  const fmtDim = (m) => (m && m.w && m.h ? m.w + '×' + m.h : '');
  const debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  const grid = document.getElementById('media-grid');
  const emptyEl = document.getElementById('media-empty');
  const statusEl = document.getElementById('media-status');
  const sentinel = document.getElementById('media-sentinel');
  const mainEl = document.getElementById('media-main');
  const drawer = document.getElementById('media-drawer');
  const body = root.querySelector('.ya-media-body');
  const bulk = document.getElementById('media-bulk');
  const bulkCount = document.getElementById('media-bulk-count');
  const fileInput = document.getElementById('media-file-input');

  const state = { kind: 'image', q: '', sort: 'new', page: 0, last: 1, loading: false, done: false };
  const items = new Map();            // id → summary
  const selected = new Set();         // id'ler
  let activeId = null;

  const KIND_ICON = { video: 'ti-video', audio: 'ti-music', file: 'ti-file-text' };
  const kindOf = (mime) => {
    mime = String(mime || '');
    if (mime.startsWith('video/')) return 'video';
    if (mime.startsWith('audio/')) return 'audio';
    if (mime === 'application/pdf') return 'file';
    return 'image';
  };
  const kindLabel = (mime, name) => {
    const ext = (name || '').split('.').pop().toUpperCase();
    const k = kindOf(mime);
    if (k === 'image') return ext && ext.length <= 4 ? ext : 'IMG';
    if (k === 'video') return 'VIDEO';
    if (k === 'audio') return 'SES';
    return ext === 'PDF' ? 'PDF' : 'DOSYA';
  };

  // ── Tile ─────────────────────────────────────────────────────
  function tileHtml(m) {
    const k = kindOf(m.mime);
    const thumb = k === 'image'
      ? `<span class="be-pk-thumb"><img src="${esc(m.thumb || m.url)}" alt="" loading="lazy"></span>`
      : `<span class="be-pk-thumb"><span class="be-pk-ico"><i class="ti ${KIND_ICON[k] || 'ti-file'}"></i></span></span>`;
    const meta = [fmtDim(m), fmtSize(m.size)].filter(Boolean).join(' · ');
    return `${thumb}
      <span class="be-pk-cap">
        <span class="be-pk-title">${esc(m.title || m.name)}</span>
        <span class="be-pk-dim">${esc(meta)}</span>
      </span>
      <span class="be-pk-kind">${esc(kindLabel(m.mime, m.name))}</span>
      <span class="ya-tile-check" data-check><i class="ti ti-check"></i></span>`;
  }

  function addTile(m) {
    items.set(m.id, m);
    const el = document.createElement('button');
    el.type = 'button';
    el.className = 'be-pk-tile';
    el.dataset.id = m.id;
    el.innerHTML = tileHtml(m);
    if (selected.has(m.id)) el.classList.add('is-selected');
    if (m.id === activeId) el.classList.add('is-active');
    grid.appendChild(el);
    return el;
  }

  function refreshTile(m) {
    items.set(m.id, m);
    const el = grid.querySelector(`.be-pk-tile[data-id="${m.id}"]`);
    if (el) {
      const wasSel = el.classList.contains('is-selected');
      el.innerHTML = tileHtml(m);
      if (wasSel) el.classList.add('is-selected');
    }
  }

  // ── Liste yükleme ────────────────────────────────────────────
  function reset() {
    state.page = 0; state.done = false; grid.innerHTML = ''; items.clear();
    statusEl.textContent = ''; emptyEl.hidden = true;
    load();
  }

  async function load() {
    if (state.loading || state.done) return;
    state.loading = true;
    statusEl.textContent = 'Yükleniyor…';
    const url = new URL(cfg.listUrl, location.origin);
    url.searchParams.set('kind', state.kind);
    url.searchParams.set('q', state.q);
    url.searchParams.set('sort', state.sort);
    url.searchParams.set('page', state.page + 1);
    url.searchParams.set('per_page', 36);
    try {
      const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const json = await res.json();
      state.page = json.page || state.page + 1;
      state.last = json.last_page || 1;
      (json.data || []).forEach(addTile);
      state.done = state.page >= state.last;
      statusEl.textContent = state.done && grid.children.length ? `${json.total} dosya` : '';
      emptyEl.hidden = grid.children.length > 0;
    } catch (e) {
      statusEl.textContent = 'Liste yüklenemedi.';
    } finally {
      state.loading = false;
    }
  }

  const io = new IntersectionObserver((ents) => { if (ents.some((e) => e.isIntersecting)) load(); }, { rootMargin: '400px' });
  io.observe(sentinel);

  // ── Detay çekmecesi ──────────────────────────────────────────
  function openDetail(id) {
    const m = items.get(id);
    if (!m) return;
    activeId = id;
    grid.querySelectorAll('.be-pk-tile.is-active').forEach((t) => t.classList.remove('is-active'));
    grid.querySelector(`.be-pk-tile[data-id="${id}"]`)?.classList.add('is-active');
    const k = kindOf(m.mime);
    const preview = k === 'image'
      ? `<img src="${esc(m.url)}" alt="">`
      : `<span class="be-pk-ico"><i class="ti ${KIND_ICON[k] || 'ti-file'}" style="font-size:3rem"></i></span>`;
    const meta = [fmtDim(m), fmtSize(m.size), (m.mime || '').toUpperCase(), m.date].filter(Boolean).join(' · ');
    drawer.innerHTML = `
      <div class="ya-dw-head"><strong>Dosya ayrıntıları</strong><button type="button" class="ya-dw-close" data-close>&times;</button></div>
      <div class="ya-dw-body">
        <div class="be-pk-prev">${preview}</div>
        <div>
          <a class="be-pk-fname" href="${cfg.downloadBase}/${m.id}">${esc(m.name)}</a>
          <div class="be-pk-meta">${esc(meta)}</div>
        </div>
        <div class="be-pk-form">
          ${k === 'image' ? `<label>Alt metin <small>Görselin ne gösterdiğini kısaca yazın; görme engelliler ve arama motorları için.</small>
            <textarea class="form-control" rows="2" data-field="alt" placeholder="ör. Fen laboratuvarında deney yapan öğrenciler">${esc(m.alt)}</textarea></label>` : ''}
          <label>Başlık <input class="form-control" data-field="title" value="${esc(m.title)}"></label>
          <div class="be-pk-saved" data-saved></div>
        </div>
        <div class="ya-dw-actions">
          <a class="btn btn-sm btn-label-secondary" href="${cfg.downloadBase}/${m.id}"><i class="ti ti-download me-1"></i>İndir</a>
          <button type="button" class="btn btn-sm btn-label-danger" data-delete><i class="ti ti-trash me-1"></i>Sil</button>
        </div>
      </div>`;
    body.classList.add('has-drawer');
  }

  function closeDetail() {
    activeId = null;
    body.classList.remove('has-drawer');
    grid.querySelectorAll('.be-pk-tile.is-active').forEach((t) => t.classList.remove('is-active'));
    drawer.innerHTML = '';
  }

  const saveField = debounce(async (field, value) => {
    if (!activeId) return;
    const savedEl = drawer.querySelector('[data-saved]');
    try {
      const res = await fetch(`${cfg.updateBase}/${activeId}`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
        body: JSON.stringify({ [field]: value }),
      });
      const m = await res.json();
      if (m && m.id) { refreshTile(m); if (savedEl) savedEl.textContent = 'Kaydedildi ✓'; }
    } catch (e) { if (savedEl) savedEl.textContent = 'Kaydedilemedi'; }
  }, 500);

  // ── Seçim + toplu ────────────────────────────────────────────
  function toggleSelect(id) {
    const el = grid.querySelector(`.be-pk-tile[data-id="${id}"]`);
    if (selected.has(id)) { selected.delete(id); el?.classList.remove('is-selected'); }
    else { selected.add(id); el?.classList.add('is-selected'); }
    root.classList.toggle('is-selecting', selected.size > 0);
    bulk.hidden = selected.size === 0;
    bulkCount.textContent = `${selected.size} seçili`;
  }
  function clearSelection() {
    selected.forEach((id) => grid.querySelector(`.be-pk-tile[data-id="${id}"]`)?.classList.remove('is-selected'));
    selected.clear();
    root.classList.remove('is-selecting');
    bulk.hidden = true;
  }

  async function deleteIds(ids) {
    if (!ids.length) return;
    if (ids.length === 1) {
      await fetch(`${cfg.deleteBase}/${ids[0]}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' } });
    } else {
      await fetch(cfg.deleteMultiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
        body: JSON.stringify({ ids }),
      });
    }
    ids.forEach((id) => {
      grid.querySelector(`.be-pk-tile[data-id="${id}"]`)?.remove();
      items.delete(id); selected.delete(id);
      if (id === activeId) closeDetail();
    });
    clearSelection();
    emptyEl.hidden = grid.children.length > 0;
  }

  // ── Yükleme ──────────────────────────────────────────────────
  async function uploadFiles(files) {
    const list = Array.from(files || []);
    if (!list.length) return;
    statusEl.textContent = `${list.length} dosya yükleniyor…`;
    for (const file of list) {
      const fd = new FormData();
      fd.append('file', file);
      fd.append('_token', csrf());
      try {
        await fetch(cfg.uploadUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }, body: fd });
      } catch (e) { /* tek dosya hatası listeyi durdurmasın */ }
    }
    reset(); // en yeniler önce → yüklenenler görünür
  }

  // ── Olaylar ──────────────────────────────────────────────────
  grid.addEventListener('click', (e) => {
    const tile = e.target.closest('.be-pk-tile');
    if (!tile) return;
    const id = +tile.dataset.id;
    if (e.target.closest('[data-check]')) { toggleSelect(id); return; }
    if (root.classList.contains('is-selecting')) { toggleSelect(id); return; }
    openDetail(id);
  });

  drawer.addEventListener('input', (e) => {
    const f = e.target.dataset.field;
    if (f) { drawer.querySelector('[data-saved]').textContent = 'Kaydediliyor…'; saveField(f, e.target.value); }
  });
  drawer.addEventListener('click', (e) => {
    if (e.target.closest('[data-close]')) closeDetail();
    if (e.target.closest('[data-delete]')) {
      if (confirm('Bu dosya silinsin mi?')) deleteIds([activeId]);
    }
  });

  document.getElementById('media-filters').addEventListener('click', (e) => {
    const chip = e.target.closest('.ya-chip');
    if (!chip) return;
    document.querySelectorAll('.ya-chip').forEach((c) => c.classList.toggle('is-on', c === chip));
    state.kind = chip.dataset.kind;
    clearSelection(); closeDetail(); reset();
  });
  document.getElementById('media-search').addEventListener('input', debounce((e) => { state.q = e.target.value.trim(); reset(); }, 300));
  document.getElementById('media-sort').addEventListener('change', (e) => { state.sort = e.target.value; reset(); });

  document.getElementById('media-upload-btn').addEventListener('click', () => fileInput.click());
  fileInput.addEventListener('change', () => { uploadFiles(fileInput.files); fileInput.value = ''; });

  document.getElementById('media-bulk-clear').addEventListener('click', clearSelection);
  document.getElementById('media-bulk-delete').addEventListener('click', () => {
    if (selected.size && confirm(`${selected.size} dosya silinsin mi?`)) deleteIds(Array.from(selected));
  });

  // Sürükle-bırak yükleme
  let dragN = 0;
  ['dragenter', 'dragover'].forEach((ev) => mainEl.addEventListener(ev, (e) => { e.preventDefault(); if (ev === 'dragenter') dragN++; mainEl.classList.add('is-drag'); }));
  ['dragleave', 'drop'].forEach((ev) => mainEl.addEventListener(ev, (e) => {
    e.preventDefault();
    if (ev === 'dragleave') { dragN--; if (dragN > 0) return; }
    dragN = 0; mainEl.classList.remove('is-drag');
    if (ev === 'drop' && e.dataTransfer?.files?.length) uploadFiles(e.dataTransfer.files);
  }));

  load();
})();
