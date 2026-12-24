/*
 * Reis CMS — blok editörü medya katmanı.
 *
 * - BEMedia.upload()        : dosya yükler (ilerleme bildirimi), kütüphane kaydı özetini döndürür
 * - BEMedia.lookup(değer)   : alanda saklanan kütüphane kimliğini ya da adresi kütüphane kaydıyla eşler (boyut, küçük resim, alt metin); toplu istek
 * - BEMedia.openPicker()    : medya seçici penceresi (arama, sonsuz kaydırma, sürükle-bırak yükleme, çoklu seçim, alt metin düzenleme)
 * - BEMedia.imageField()    : görsel alanı denetimi (büyük önizleme, çözünürlük uyarısı, alt metin, odak noktası, yapıştır / sürükle)
 *
 * block-editor.js bu dosyadan sonra yüklenir; yapılandırma BlockEditor kurulurken BEMedia.configure() ile verilir.
 * Sunucu uçları: app/Http/Controllers/Admin/AdminMediaPickerController.php, AdminBlockController@upload.
 */
(function () {
  'use strict';
  if (window.BEMedia) return;

  // ── Yardımcılar ──────────────────────────────────────────────────
  const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const node = (html) => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstElementChild; };
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const getModal = (el, opts) => (window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(el, opts) : null);
  const debounce = (fn, ms) => {
    let t = null;
    const d = (...a) => { clearTimeout(t); t = setTimeout(() => { t = null; fn(...a); }, ms); };
    d.cancel = () => { clearTimeout(t); t = null; };
    d.flush = () => { if (t) { clearTimeout(t); t = null; fn(); } };
    return d;
  };
  const fileName = (v) => { try { return decodeURIComponent(String(v ?? '').split('?')[0].split('/').pop()); } catch (e) { return String(v ?? ''); } };
  const fmtSize = (b) => (!b ? '' : b < 1048576 ? Math.max(1, Math.round(b / 1024)) + ' KB' : (b / 1048576).toFixed(1).replace('.', ',') + ' MB');
  const fmtDim = (m) => (m && m.w && m.h ? m.w + '×' + m.h : '');
  const mediaUrl = (v) => {
    v = String(v ?? '').trim();
    if (!v) return '';
    if (isId(v)) return (BEMedia.cache.get(v) || {}).url || ''; // kütüphane kimliği
    if (/^(https?:)?\/\//.test(v) || v.startsWith('/') || v.startsWith('data:')) return v;
    if (v.startsWith('public/')) return '/storage/' + v.slice(7);
    return '/' + v;
  };
  const isId = (v) => /^\d+$/.test(v);
  const parseRatio = (r) => {
    const m = String(r || '').match(/^(\d+(?:\.\d+)?)\s*[:/]\s*(\d+(?:\.\d+)?)$/);
    return m && +m[1] > 0 && +m[2] > 0 ? { w: +m[1], h: +m[2], value: +m[1] / +m[2], label: m[1] + ':' + m[2] } : null;
  };
  const parseFocus = (v) => {
    const m = String(v || '').match(/^\s*(\d{1,3}(?:\.\d+)?)%\s+(\d{1,3}(?:\.\d+)?)%\s*$/);
    return m ? { x: Math.min(100, +m[1]), y: Math.min(100, +m[2]) } : null;
  };

  // Alan türleri: kabul edilen dosyalar, kütüphane süzgeci, simge, adlar.
  const KINDS = {
    image: { accept: 'image/*', test: (f) => f.type.startsWith('image/'), icon: 'ti-photo', noun: 'görsel', title: 'Görsel seç' },
    video: { accept: 'video/mp4,video/webm', test: (f) => /^video\/(mp4|webm)$/.test(f.type), icon: 'ti-movie', noun: 'video', title: 'Video seç' },
    audio: { accept: 'audio/*,.mp3,.m4a,.ogg,.wav', test: (f) => f.type.startsWith('audio/') || /\.(mp3|m4a|ogg|wav)$/i.test(f.name), icon: 'ti-music', noun: 'ses dosyası', title: 'Ses dosyası seç' },
    file: { accept: '.pdf,application/pdf', test: (f) => f.type === 'application/pdf', icon: 'ti-file-type-pdf', noun: 'PDF', title: 'Dosya seç' },
  };

  // ════════════════════════════════════════════════════════════════
  const BEMedia = {
    cfg: {},
    cache: new Map(), // kimlik / adres → kütüphane özeti | null (kütüphanede yok)
    pending: new Map(),
    timer: null,
    listeners: [],
    active: null, // yapıştırma hedefi (son üzerine gelinen / odaklanan görsel alanı)
    notify: (message, kind) => { if (kind === 'error') console.error(message); },
    KINDS,
    fmtSize,
    fmtDim,
    mediaUrl,

    configure(cfg) { Object.assign(this.cfg, cfg || {}); },

    on(fn) { this.listeners.push(fn); },
    emit(summary) {
      this.listeners = this.listeners.filter((fn) => fn(summary) !== false);
    },

    remember(summary) {
      if (!summary || !summary.url) return;
      this.cache.set(summary.url, summary);
      this.cache.set(String(summary.id), summary);
    },

    /** Önbellekteki küçük resim adresi; bilinmiyorsa '' döner ve arka planda sorgular (hazır olunca onReady çağrılır). */
    thumb(url, onReady) {
      url = String(url || '').trim();
      if (!url) return '';
      if (this.cache.has(url)) { const m = this.cache.get(url); return m ? m.thumb : mediaUrl(url); }
      this.lookup(url).then(() => onReady && onReady());
      return '';
    },

    lookup(url) {
      url = String(url || '').trim();
      if (!url) return Promise.resolve(null);
      if (this.cache.has(url)) return Promise.resolve(this.cache.get(url));
      if (/^(https?:)?\/\//.test(url) || url.startsWith('data:') || !this.cfg.lookup) { this.cache.set(url, null); return Promise.resolve(null); }
      return new Promise((resolve) => {
        (this.pending.get(url) || this.pending.set(url, []).get(url)).push(resolve);
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.flush(), 25);
      });
    },

    flush() {
      const batch = [...this.pending.entries()];
      this.pending = new Map();
      if (!batch.length) return;
      fetch(this.cfg.lookup, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ urls: batch.map((b) => b[0]) }),
      })
        .then((r) => (r.ok ? r.json() : {}))
        .catch(() => ({}))
        .then((map) => batch.forEach(([url, resolvers]) => {
          const m = (map && map[url]) || null;
          this.cache.set(url, m);
          resolvers.forEach((r) => r(m));
        }));
    },

    /** Dosya yükler; yanıt kütüphane kaydı özetidir ({id, url, thumb, w, h, size, alt…}). */
    upload(file, onProgress) {
      return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', this.cfg.upload);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
        xhr.setRequestHeader('Accept', 'application/json');
        if (onProgress) xhr.upload.onprogress = (e) => e.lengthComputable && onProgress(e.loaded / e.total);
        xhr.onload = () => {
          let d = {};
          try { d = JSON.parse(xhr.responseText); } catch (e) { /* boş yanıt */ }
          if (xhr.status >= 200 && xhr.status < 300 && d.url) {
            this.remember(d);
            resolve(d);
          } else {
            const first = d.errors && Object.values(d.errors)[0];
            reject(new Error((first && first[0]) || d.message || (xhr.status === 413 ? 'Dosya çok büyük.' : 'Yükleme başarısız.')));
          }
        };
        xhr.onerror = () => reject(new Error('Ağ hatası: dosya yüklenemedi.'));
        const fd = new FormData();
        fd.append('file', file);
        xhr.send(fd);
      });
    },

    /** Kütüphane kaydını günceller (alt metin, başlık, alt yazı). */
    update(id, fields) {
      return fetch(this.cfg.update + '/' + id, {
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(fields),
      })
        .then((r) => (r.ok ? r.json() : Promise.reject(new Error('Kaydedilemedi.'))))
        .then((summary) => { this.remember(summary); this.emit(summary); return summary; });
    },

    openPicker(opts) { Picker.open(opts); },
    imageField(ctx) { return imageField(ctx); },
  };

  // ════════════════════════════════════════════════════════════════
  // Medya seçici penceresi
  const Picker = {
    el: null,
    st: null,

    build() {
      this.el = node(`<div class="modal fade be-ui be-picker" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">
            <div class="modal-header gap-2 flex-wrap">
              <h5 class="modal-title text-nowrap me-2" data-title>Görsel seç</h5>
              <label class="be-search flex-grow-1 mb-0"><i class="ti ti-search"></i><input type="search" class="form-control" placeholder="Ara… (başlık, dosya adı, alt metin)" autocomplete="off"></label>
              <select class="form-select w-auto" data-sort aria-label="Sırala">
                <option value="new">En yeni</option><option value="old">En eski</option><option value="name">Ada göre</option>
              </select>
              <button type="button" class="btn btn-outline-primary" data-upload><i class="ti ti-upload me-1"></i>Yükle</button>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body p-0">
              <div class="be-pk">
                <div class="be-pk-main" data-scroll>
                  <div class="be-pk-grid" data-grid></div>
                  <div class="be-pk-status" data-status></div>
                  <div class="be-pk-sentinel" data-sentinel></div>
                  <div class="be-pk-dropshade"><i class="ti ti-cloud-upload"></i><strong>Bırakın, kütüphaneye yüklensin</strong></div>
                </div>
                <aside class="be-pk-side" data-side></aside>
              </div>
            </div>
            <div class="modal-footer justify-content-between">
              <span class="small text-muted" data-count></span>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Vazgeç</button>
                <button type="button" class="btn btn-primary" data-confirm disabled>Seç</button>
              </div>
            </div>
            <input type="file" hidden multiple data-file>
          </div></div></div>`);
      document.body.appendChild(this.el);
      const $ = (s) => this.el.querySelector(s);
      this.grid = $('[data-grid]');
      this.status = $('[data-status]');
      this.side = $('[data-side]');
      this.scroller = $('[data-scroll]');
      this.fileInput = $('[data-file]');
      this.search = $('input[type="search"]');

      this.search.addEventListener('input', debounce(() => { this.st.q = this.search.value.trim(); this.reload(); }, 250));
      $('[data-sort]').addEventListener('change', (e) => { this.st.sort = e.target.value; this.reload(); });
      $('[data-upload]').addEventListener('click', () => this.fileInput.click());
      this.fileInput.addEventListener('change', () => { this.uploadFiles(this.fileInput.files); this.fileInput.value = ''; });
      $('[data-confirm]').addEventListener('click', () => this.confirm());
      this.grid.addEventListener('click', (e) => this.onTile(e));
      this.grid.addEventListener('dblclick', (e) => {
        const tile = e.target.closest('[data-id]');
        if (tile && !this.st.multiple) { this.onTile(e); this.confirm(); }
      });
      this.el.addEventListener('shown.bs.modal', () => { this.search.focus(); this.fillView(); });

      // Sürükle-bırak yükleme (pencerenin her yerine)
      let depth = 0;
      const hasFiles = (e) => e.dataTransfer && [...e.dataTransfer.types].includes('Files');
      this.el.addEventListener('dragenter', (e) => { if (hasFiles(e)) { e.preventDefault(); depth++; this.el.classList.add('is-drag'); } });
      this.el.addEventListener('dragover', (e) => { if (hasFiles(e)) e.preventDefault(); });
      this.el.addEventListener('dragleave', () => { depth = Math.max(0, depth - 1); if (!depth) this.el.classList.remove('is-drag'); });
      this.el.addEventListener('drop', (e) => {
        if (!hasFiles(e)) return;
        e.preventDefault();
        depth = 0;
        this.el.classList.remove('is-drag');
        this.uploadFiles(e.dataTransfer.files);
      });
      // Panodan yapıştırma
      this.el.addEventListener('paste', (e) => {
        const files = [...(e.clipboardData?.files || [])];
        if (files.length) { e.preventDefault(); this.uploadFiles(files); }
      });
      // Sonsuz kaydırma (IntersectionObserver gizli sekmelerde tetiklenmediği için kaydırma olayı)
      this.scroller.addEventListener('scroll', () => {
        if (this.scroller.scrollTop + this.scroller.clientHeight > this.scroller.scrollHeight - 400) this.more();
      }, { passive: true });
      this.el.addEventListener('hidden.bs.modal', () => { this.st = Object.assign(this.st || {}, { onPick: null }); });
    },

    /**
     * opts: kind ('image'|'video'|'audio'|'file'), multiple, current (seçili adres), minWidth, onPick(özetler[])
     */
    open(opts) {
      // Aynı tıklama iki dinleyiciyi tetikleyebilir (ör. kart + bağlantı); art arda açılışları yok say.
      if (this.openedAt && Date.now() - this.openedAt < 500) return;
      this.openedAt = Date.now();
      if (!this.el) this.build();
      const kind = KINDS[opts.kind] ? opts.kind : 'image';
      this.st = {
        kind, multiple: !!opts.multiple, minWidth: +opts.minWidth || 0, onPick: opts.onPick || null, current: String(opts.current || '').trim(),
        q: '', sort: 'new', page: 0, last: 1, loading: false, items: [], byId: new Map(), selected: [], focused: null, token: 0,
      };
      const k = KINDS[kind];
      this.el.querySelector('[data-title]').textContent = opts.multiple ? k.title.replace(' seç', ' ekle') : k.title;
      this.fileInput.accept = k.accept;
      this.fileInput.multiple = true;
      this.search.value = '';
      this.el.querySelector('[data-sort]').value = 'new';
      this.side.innerHTML = '';
      this.updateFooter();
      this.grid.innerHTML = '';
      const modal = getModal(this.el);
      if (!modal) { BEMedia.notify('Pencere açılamadı; sayfayı yenileyip tekrar deneyin.', 'error'); return; }
      modal.show();
      this.reload();
      // Alanda seçili olan görsel (ilk sayfada olmayabilir): ayrıntı panelinde gösterilir ve seçili sayılır.
      if (this.st.current && !this.st.multiple) {
        const token = this.st.token;
        BEMedia.lookup(this.st.current).then((m) => {
          if (m && this.st && this.st.token === token && !this.st.selected.length) { this.st.byId.set(m.id, m); this.select(m, false); this.focus(m); }
        });
      }
    },

    reload() {
      const st = this.st;
      st.token++;
      st.loading = false;
      st.page = 0;
      st.last = 1;
      st.items = [];
      this.grid.innerHTML = '';
      this.scroller.scrollTop = 0;
      this.more();
    },

    more() {
      const st = this.st;
      if (!st || st.loading || st.page >= st.last) return;
      st.loading = true;
      const token = st.token;
      this.status.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Yükleniyor…';
      const params = new URLSearchParams({ kind: st.kind, page: st.page + 1, per_page: 36, sort: st.sort });
      if (st.q) params.set('q', st.q);
      fetch(BEMedia.cfg.list + '?' + params, { headers: { Accept: 'application/json' } })
        .then((r) => (r.ok ? r.json() : Promise.reject(new Error('Liste alınamadı.'))))
        .then((d) => {
          if (token !== st.token || this.st !== st) return;
          st.page = d.page;
          st.last = d.last_page;
          st.total = d.total;
          d.data.forEach((m) => { BEMedia.remember(m); st.byId.set(m.id, m); });
          const known = new Set(st.items.map((m) => m.id));
          const fresh = d.data.filter((m) => !known.has(m.id));
          st.items.push(...fresh);
          this.grid.insertAdjacentHTML('beforeend', fresh.map((m) => this.tile(m)).join(''));
          this.status.innerHTML = '';
          this.paintEmpty();
          this.updateFooter();
        })
        .catch((err) => { if (token === st.token && this.st === st) { this.status.innerHTML = `<span class="text-danger">${esc(err.message)}</span>`; st.page = st.last; } })
        .finally(() => { if (token === st.token && this.st === st) { st.loading = false; this.fillView(); } });
    },

    /** Liste kaydırma alanını doldurmuyorsa sıradaki sayfayı da getir (gözlemci tetiklenmez). */
    fillView() {
      const st = this.st;
      // Pencere henüz görünür değilken (açılış animasyonu) ölçüm 0 çıkar; o durumda dokunma.
      if (st && st.page < st.last && this.scroller.clientHeight > 0 && this.scroller.scrollHeight <= this.scroller.clientHeight + 40) this.more();
    },

    paintEmpty() {
      const st = this.st;
      const empty = this.grid.querySelector('.be-pk-tile:not(.is-uploading)') === null && !this.grid.querySelector('.is-uploading');
      let el = this.scroller.querySelector('.be-pk-empty');
      if (empty && !st.loading) {
        if (!el) { el = node('<div class="be-pk-empty"></div>'); this.status.before(el); }
        el.innerHTML = st.q
          ? `<i class="ti ti-search-off"></i><strong>“${esc(st.q)}” için sonuç yok</strong><span>Başka bir kelime deneyin ya da dosyayı sürükleyip yükleyin.</span>`
          : `<i class="ti ti-photo-plus"></i><strong>Kütüphane boş</strong><span>${esc(KINDS[st.kind].noun)} dosyalarını bu pencereye sürükleyin ya da “Yükle”ye basın.</span>`;
      } else if (el) {
        el.remove();
      }
    },

    tile(m) {
      const st = this.st;
      const k = KINDS[st.kind];
      const low = st.kind === 'image' && st.minWidth && m.w && m.w < st.minWidth;
      const at = st.selected.findIndex((x) => x.id === m.id);
      const thumb = st.kind === 'image'
        ? `<img src="${esc(m.thumb)}" alt="" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='${esc(m.url)}'">`
        : `<span class="be-pk-ico"><i class="ti ${k.icon}"></i></span>`;
      return `<button type="button" class="be-pk-tile${at > -1 ? ' is-selected' : ''}${low ? ' is-low' : ''}" data-id="${m.id}" title="${esc(m.name)}">
          <span class="be-pk-thumb">${thumb}</span>
          <span class="be-pk-check"><i class="ti ti-check"></i><b>${st.multiple && at > -1 && st.selected.length > 1 ? at + 1 : ''}</b></span>
          ${low ? '<span class="be-pk-low" title="Düşük çözünürlük"><i class="ti ti-alert-triangle"></i></span>' : ''}
          <span class="be-pk-cap"><span class="be-pk-title">${esc(m.title || m.name)}</span><span class="be-pk-dim">${esc(fmtDim(m) || fmtSize(m.size))}</span></span>
        </button>`;
    },

    repaintTile(m) {
      const el = this.grid.querySelector(`[data-id="${m.id}"]`);
      if (el) el.outerHTML = this.tile(m);
    },

    onTile(e) {
      const el = e.target.closest('[data-id]');
      if (!el || el.classList.contains('is-uploading')) return;
      const m = this.st.byId.get(+el.dataset.id);
      if (!m) return;
      this.select(m, this.st.multiple);
      this.focus(m);
    },

    select(m, toggle) {
      const st = this.st;
      const at = st.selected.findIndex((x) => x.id === m.id);
      const before = st.selected.slice();
      if (!st.multiple) st.selected = [m];
      else if (at > -1) { if (toggle) st.selected.splice(at, 1); } else st.selected.push(m);
      [...before, ...st.selected].forEach((x) => this.repaintTile(x));
      this.updateFooter();
    },

    focus(m) {
      this.st.focused = m;
      this.paintSide();
    },

    updateFooter() {
      const st = this.st;
      const btn = this.el.querySelector('[data-confirm]');
      const n = st.selected.length;
      btn.disabled = !n;
      btn.textContent = st.multiple ? (n ? `${n} ${KINDS[st.kind].noun} ekle` : 'Ekle') : 'Seç';
      this.el.querySelector('[data-count]').textContent = st.total != null ? `${st.total} kayıt${n && st.multiple ? ' · ' + n + ' seçili' : ''}` : '';
    },

    confirm() {
      const st = this.st;
      if (!st.selected.length) return;
      const cb = st.onPick;
      const picked = st.selected.slice();
      getModal(this.el)?.hide();
      cb && cb(picked);
    },

    // ── Ayrıntı paneli ──
    paintSide() {
      const st = this.st;
      const m = st.focused;
      if (!m) { this.side.innerHTML = ''; return; }
      const k = KINDS[st.kind];
      const low = st.kind === 'image' && st.minWidth && m.w && m.w < st.minWidth;
      this.side.innerHTML = `
        <div class="be-pk-prev">${st.kind === 'image' ? `<img src="${esc(m.url)}" alt="">` : `<span class="be-pk-ico"><i class="ti ${k.icon}"></i></span>`}</div>
        <div class="be-pk-info">
          <a class="be-pk-fname" href="${esc(m.url)}" target="_blank" rel="noopener" title="Dosyayı yeni sekmede aç">${esc(m.name)}</a>
          <div class="be-pk-meta">${[fmtDim(m), fmtSize(m.size), m.date].filter(Boolean).map(esc).join(' · ')}</div>
          ${low ? `<div class="be-flag warn"><i class="ti ti-alert-triangle"></i> Düşük çözünürlük: bu alan için en az ${st.minWidth} px önerilir.</div>` : ''}
        </div>
        <div class="be-pk-form">
          ${st.kind === 'image' ? `<label>Alt metin<small>Görselin ne gösterdiğini kısaca yazın; görme engelliler ve arama motorları için. Süs görselse boş bırakın.</small>
            <textarea class="form-control form-control-sm" rows="3" data-f="alt" maxlength="300" placeholder="ör. Fen laboratuvarında deney yapan öğrenciler">${esc(m.alt)}</textarea></label>` : ''}
          <label>Başlık<input type="text" class="form-control form-control-sm" data-f="title" maxlength="190" value="${esc(m.title)}"></label>
          <div class="be-pk-saved" data-saved></div>
        </div>`;
      const saved = this.side.querySelector('[data-saved]');
      const save = debounce(() => {
        const body = {};
        this.side.querySelectorAll('[data-f]').forEach((f) => { body[f.dataset.f] = f.value; });
        saved.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Kaydediliyor…';
        BEMedia.update(m.id, body).then((s) => {
          Object.assign(m, s);
          this.repaintTile(m);
          saved.innerHTML = '<i class="ti ti-circle-check text-success"></i> Kütüphaneye kaydedildi';
        }).catch((err) => { saved.innerHTML = `<span class="text-danger">${esc(err.message)}</span>`; });
      }, 600);
      this.side.querySelectorAll('[data-f]').forEach((f) => f.addEventListener('input', save));
      this.side.querySelectorAll('[data-f]').forEach((f) => f.addEventListener('blur', () => save.flush()));
    },

    // ── Yükleme ──
    uploadFiles(files) {
      const st = this.st;
      const k = KINDS[st.kind];
      const list = [...files].filter((f) => k.test(f));
      const skipped = files.length - list.length;
      if (skipped) BEMedia.notify(list.length ? `${skipped} dosya bu alana uygun olmadığı için atlandı.` : `Bu alana yalnızca ${k.noun} yüklenebilir.`, 'error');
      if (!list.length) return;
      // Yer tutucular hemen eklenir; dosyalar sırayla yüklenir.
      if (this.search.value) { this.search.value = ''; st.q = ''; }
      const jobs = list.map((file) => {
        const ph = node(`<div class="be-pk-tile is-uploading"><span class="be-pk-thumb"><span class="be-pk-ico"><i class="ti ${k.icon}"></i></span></span><span class="be-pk-cap"><span class="be-pk-title">${esc(file.name)}</span><span class="be-pk-dim">Yükleniyor…</span></span><span class="be-progress"><span></span></span></div>`);
        this.grid.prepend(ph);
        return { file, ph };
      });
      this.paintEmpty();
      this.scroller.scrollTop = 0;
      (async () => {
        let failed = 0;
        for (const { file, ph } of jobs) {
          try {
            const m = await BEMedia.upload(file, (p) => { ph.querySelector('.be-progress span').style.width = Math.max(4, p * 100) + '%'; });
            st.byId.set(m.id, m);
            st.items.unshift(m);
            st.total = (st.total || 0) + 1;
            ph.outerHTML = this.tile(m);
            this.select(m, false);
            this.focus(m);
          } catch (err) {
            failed++;
            ph.remove();
            BEMedia.notify(`${file.name}: ${err.message}`, 'error');
          }
        }
        this.paintEmpty();
        this.updateFooter();
        if (!failed && jobs.length > 1 && !st.multiple) BEMedia.notify(`${jobs.length} dosya yüklendi; sonuncusu seçildi.`);
      })();
    },
  };

  // ════════════════════════════════════════════════════════════════
  // Görsel alanı
  function imageField({ f, obj, key, id, scope }) {
    const ratio = parseRatio(f.ratio) || { w: 4, h: 3, value: 4 / 3, label: '4:3' };
    const stageW = ratio.value >= 1 ? 172 : Math.round(150 * ratio.value);
    const hasFocus = !!f.focus;
    const w = node(`<div class="be-img is-empty" style="--be-ratio:${ratio.w} / ${ratio.h};--be-stage-w:${stageW}px">
        <div class="be-img-main">
          <div class="be-img-stage" role="button" tabindex="0" aria-label="Görsel seç veya değiştir">
            <img class="be-img-pic" alt="" hidden>
            <span class="be-img-pin" hidden></span>
            <div class="be-img-empty"><i class="ti ti-photo-plus"></i><span>Görsel seç</span><small>ya da sürükleyin · Ctrl+V</small></div>
            <div class="be-img-busy" hidden><span class="be-progress"><span></span></span></div>
          </div>
          <div class="be-img-side">
            <div class="be-img-name"></div>
            <div class="be-img-meta"></div>
            <div class="be-img-flags"></div>
            <div class="be-img-actions">
              <button type="button" class="btn btn-sm btn-primary" data-act="pick" id="${id}"><i class="ti ti-photo me-1"></i><span>Kütüphane</span></button>
              <button type="button" class="btn btn-sm btn-outline-primary" data-act="upload"><i class="ti ti-upload me-1"></i>Yükle</button>
              <button type="button" class="btn btn-sm btn-outline-secondary" data-act="more" aria-expanded="false"><i class="ti ti-adjustments me-1"></i><span>${hasFocus ? 'Alt metin ve odak' : 'Alt metin'}</span></button>
              <button type="button" class="btn btn-sm btn-icon btn-label-secondary" data-act="url" title="Adresi elle gir"><i class="ti ti-link"></i></button>
              <button type="button" class="btn btn-sm btn-icon btn-label-danger" data-act="clear" title="Kaldır"><i class="ti ti-trash"></i></button>
            </div>
            <input type="text" class="form-control form-control-sm mt-2" data-url hidden spellcheck="false" placeholder="/storage/... veya https://...">
          </div>
        </div>
        <div class="be-img-more" hidden>
          <div class="be-img-alt">
            <label>Alt metin <small>${f.alt ? '(yalnızca bu bölüm için)' : '(kütüphanedeki görsele kaydedilir)'}</small></label>
            <input type="text" class="form-control form-control-sm" data-alt maxlength="300" placeholder="Görselin ne gösterdiğini kısaca yazın">
            <div class="be-help" data-alt-help></div>
          </div>
          ${hasFocus ? `<div class="be-img-focus">
            <label>Odak noktası <small>Kırpılırken görünmesi gereken yere (ör. yüze) tıklayın ya da sürükleyin</small></label>
            <div class="be-img-ftop">
              <div class="be-img-fstage"><img alt="" draggable="false"><span class="be-img-fpin"></span></div>
              <div class="be-img-crops"></div>
            </div>
            <button type="button" class="btn btn-sm btn-text-secondary" data-act="reset-focus"><i class="ti ti-refresh me-1"></i>Sıfırla</button>
          </div>` : ''}
        </div>
        <input type="file" hidden accept="image/*">
      </div>`);

    const $ = (s) => w.querySelector(s);
    const pic = $('.be-img-pic');
    const pin = $('.be-img-pin');
    const stage = $('.be-img-stage');
    const busy = $('.be-img-busy');
    const fileInput = $('input[type="file"]');
    const urlInput = $('[data-url]');
    const more = $('.be-img-more');
    const altInput = $('[data-alt]');
    const fstage = $('.be-img-fstage');
    const fimg = fstage && fstage.querySelector('img');
    const fpin = fstage && fstage.querySelector('.be-img-fpin');
    const crops = $('.be-img-crops');
    let m = null; // kütüphane kaydı (varsa)
    let natural = null; // kütüphanede olmayan görselin gerçek boyutu
    let shown = '';
    let token = 0;

    const value = () => String(obj[key] ?? '').trim();
    const focusOf = () => parseFocus(f.focus ? obj[f.focus] : '');
    const dims = () => (m && m.w && m.h ? { w: m.w, h: m.h } : natural);
    const altValue = () => (f.alt ? String(obj[f.alt] ?? '') : (m ? m.alt : ''));

    const paintCrops = (url) => {
      if (!crops) return;
      const fp = focusOf() || { x: 50, y: 50 };
      const wanted = [ratio.label, '16:9', '1:1', '4:5'].filter((v, i, a) => a.indexOf(v) === i).slice(0, 3);
      crops.innerHTML = wanted.map((label) => {
        const r = parseRatio(label);
        const tall = r.value < 1;
        return `<div class="be-img-crop"><span style="aspect-ratio:${r.w}/${r.h};width:${tall ? 54 : 96}px;background-image:url('${esc(url)}');background-position:${fp.x}% ${fp.y}%"></span><small>${esc(label)}</small></div>`;
      }).join('');
    };

    const paint = () => {
      const v = value();
      const url = mediaUrl(v);
      w.classList.toggle('is-empty', !v);
      $('[data-act="clear"]').hidden = !v;
      $('[data-act="more"]').hidden = !v;
      $('[data-act="pick"] span').textContent = v ? 'Değiştir' : 'Kütüphane';
      if (!v) more.hidden = true;

      // Önizleme: küçük resim (kütüphanede varsa), yoksa özgün dosya.
      const src = v ? ((m && m.thumb) || url) : '';
      pic.hidden = !v;
      if (src !== shown) {
        shown = src;
        pic.onerror = () => { if (pic.getAttribute('src') !== url) pic.src = url; };
        if (src) pic.src = src; else pic.removeAttribute('src');
      }
      const fp = focusOf();
      pic.style.objectPosition = fp ? `${fp.x}% ${fp.y}%` : '';
      pin.hidden = !(fp && v && !(fp.x === 50 && fp.y === 50));
      if (!pin.hidden) { pin.style.left = fp.x + '%'; pin.style.top = fp.y + '%'; }

      // Ad, boyut, uyarılar
      const nameEl = $('.be-img-name');
      nameEl.innerHTML = v ? `<a href="${esc(url)}" target="_blank" rel="noopener" title="${esc(v)}">${esc(m ? (m.title || m.name) : isId(v) ? `Görsel #${v}` : fileName(v))}</a>` : '<span class="text-muted">Görsel seçilmedi</span>';
      const d = dims();
      const bits = [d ? `${d.w}×${d.h}` : '', m ? fmtSize(m.size) : ''].filter(Boolean);
      $('.be-img-meta').textContent = v ? bits.join(' · ') : '';
      const flags = [];
      if (v && f.min_width && d && d.w < f.min_width) flags.push(`<span class="be-flag warn"><i class="ti ti-alert-triangle"></i> Düşük çözünürlük · en az ${f.min_width} px önerilir</span>`);
      if (v && hasFocus && d && Math.abs(d.w / d.h - ratio.value) / ratio.value > 0.15) flags.push(`<span class="be-flag info"><i class="ti ti-crop"></i> ${esc(ratio.label)} kırpılır${fp ? '' : ' — odak noktasını ayarlayın'}</span>`);
      if (v && f.alt && !altValue().trim() && !(m && m.alt)) flags.push('<button type="button" class="be-flag soft" data-act="more"><i class="ti ti-accessible"></i> Alt metin yok</button>');
      if (v && !m && natural && !/^(https?:)?\/\//.test(v)) flags.push('<span class="be-flag soft" title="Bu dosya medya kütüphanesinde kayıtlı değil"><i class="ti ti-info-circle"></i> Kütüphanede yok</span>');
      if (v && !m && isId(v) && BEMedia.cache.has(v)) flags.push('<span class="be-flag warn"><i class="ti ti-alert-triangle"></i> Görsel kütüphaneden silinmiş; yenisini seçin</span>');
      $('.be-img-flags').innerHTML = flags.join('');

      // Ayrıntılar
      if (!more.hidden) paintMore(url);
    };

    const paintMore = (url) => {
      url = url || mediaUrl(value());
      if (document.activeElement !== altInput) altInput.value = altValue();
      altInput.placeholder = f.alt && m && m.alt ? m.alt : 'Görselin ne gösterdiğini kısaca yazın';
      altInput.disabled = !f.alt && !m;
      $('[data-alt-help]').textContent = !f.alt && !m ? 'Bu dosya medya kütüphanesinde değil; alt metin yalnızca kütüphane görselleri için kaydedilir.'
        : f.alt ? 'Boşsa kütüphanedeki alt metin kullanılır.' : 'Görsel sitede her kullanıldığında aynı alt metinle gelir. Süs amaçlı görselse boş bırakın.';
      if (fimg) {
        if (fimg.getAttribute('src') !== url) fimg.src = url;
        const fp = focusOf() || { x: 50, y: 50 };
        fpin.style.left = fp.x + '%';
        fpin.style.top = fp.y + '%';
        paintCrops((m && m.thumb) || url);
      }
    };

    const load = () => {
      const v = value();
      const mine = ++token;
      m = null;
      natural = null;
      if (!v) { paint(); return; }
      if (BEMedia.cache.has(v)) m = BEMedia.cache.get(v);
      paint();
      BEMedia.lookup(v).then((found) => {
        if (mine !== token) return;
        m = found;
        paint();
        if (!found && !isId(v)) {
          const probe = new Image();
          probe.onload = () => { if (mine === token) { natural = { w: probe.naturalWidth, h: probe.naturalHeight }; paint(); } };
          probe.src = mediaUrl(v);
        }
      });
    };

    // Kütüphane görseli kimliğiyle, elle girilen dış adres olduğu gibi saklanır.
    const set = (next, picked) => {
      const changed = String(next) !== value();
      obj[key] = next;
      if (changed && f.focus) obj[f.focus] = '';
      if (picked) { BEMedia.remember(picked); }
      scope.changed(key);
      load();
    };

    const doUpload = (file) => {
      if (!file) return;
      if (!KINDS.image.test(file)) { BEMedia.notify('Bu alana yalnızca görsel yüklenebilir.', 'error'); return; }
      busy.hidden = false;
      w.classList.add('is-busy');
      const bar = busy.querySelector('.be-progress span');
      bar.style.width = '4%';
      BEMedia.upload(file, (p) => (bar.style.width = Math.max(4, p * 100) + '%'))
        .then((summary) => set(summary.id, summary))
        .catch((err) => BEMedia.notify(err.message, 'error'))
        .finally(() => { busy.hidden = true; w.classList.remove('is-busy'); });
    };

    const openPicker = () => BEMedia.openPicker({
      kind: 'image', current: value(), minWidth: f.min_width,
      onPick: ([item]) => item && set(item.id, item),
    });

    // Odak noktası: tıkla / sürükle
    if (fstage) {
      const move = (e) => {
        const r = fimg.getBoundingClientRect();
        const x = Math.max(0, Math.min(100, Math.round(((e.clientX - r.left) / r.width) * 100)));
        const y = Math.max(0, Math.min(100, Math.round(((e.clientY - r.top) / r.height) * 100)));
        obj[f.focus] = `${x}% ${y}%`;
        scope.changed(f.focus);
        paint();
      };
      fstage.addEventListener('pointerdown', (e) => {
        e.preventDefault();
        fstage.setPointerCapture(e.pointerId);
        fstage.classList.add('is-drag');
        move(e);
        const up = () => { fstage.classList.remove('is-drag'); fstage.removeEventListener('pointermove', move); fstage.removeEventListener('pointerup', up); fstage.removeEventListener('pointercancel', up); };
        fstage.addEventListener('pointermove', move);
        fstage.addEventListener('pointerup', up);
        fstage.addEventListener('pointercancel', up);
      });
    }

    w.addEventListener('click', (e) => {
      const act = e.target.closest('[data-act]');
      if (!act) return;
      const a = act.dataset.act;
      if (a === 'pick') openPicker();
      else if (a === 'upload') fileInput.click();
      else if (a === 'clear') set('');
      else if (a === 'url') { urlInput.hidden = !urlInput.hidden; if (!urlInput.hidden) { urlInput.value = mediaUrl(value()); urlInput.focus(); } }
      else if (a === 'more') {
        more.hidden = !more.hidden;
        w.querySelector('[data-act="more"][aria-expanded]').setAttribute('aria-expanded', String(!more.hidden));
        w.classList.toggle('is-open', !more.hidden);
        if (!more.hidden) { paintMore(); altInput.focus({ preventScroll: true }); }
      } else if (a === 'reset-focus') { obj[f.focus] = ''; scope.changed(f.focus); paint(); }
    });
    stage.addEventListener('click', openPicker);
    stage.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openPicker(); } });
    fileInput.addEventListener('change', () => { doUpload(fileInput.files[0]); fileInput.value = ''; });
    urlInput.addEventListener('input', debounce(() => {
      const url = urlInput.value.trim();
      BEMedia.lookup(url).then((found) => { if (urlInput.value.trim() === url) set(found ? found.id : url, found); });
    }, 450));

    // Alt metin: bölüme özel (eş alan) ya da kütüphane düzeyinde
    const saveAlt = debounce(() => {
      if (!m) return;
      BEMedia.update(m.id, { alt: altInput.value }).then((s) => { m = s; paint(); }).catch((err) => BEMedia.notify(err.message, 'error'));
    }, 600);
    altInput.addEventListener('input', () => {
      if (f.alt) { obj[f.alt] = altInput.value; scope.changed(f.alt); paint(); } else saveAlt();
    });
    altInput.addEventListener('blur', () => saveAlt.flush());

    // Sürükle-bırak ve yapıştır
    ['dragenter', 'dragover'].forEach((ev) => w.addEventListener(ev, (e) => {
      if (!e.dataTransfer || ![...e.dataTransfer.types].includes('Files')) return;
      e.preventDefault();
      w.classList.add('is-drag');
    }));
    w.addEventListener('dragleave', (e) => { if (!w.contains(e.relatedTarget)) w.classList.remove('is-drag'); });
    w.addEventListener('drop', (e) => {
      w.classList.remove('is-drag');
      if (!e.dataTransfer || !e.dataTransfer.files.length) return;
      e.preventDefault();
      e.stopPropagation(); // üstteki toplu yükleme alanı (galeri) yakalamasın
      doUpload(e.dataTransfer.files[0]);
    });
    w._paste = (file) => doUpload(file);
    ['pointerenter', 'focusin'].forEach((ev) => w.addEventListener(ev, () => { BEMedia.active = w; }));

    // Kütüphanede alt metin / başlık değişince yenile
    BEMedia.on((s) => {
      if (!w.isConnected) return w.__everConnected ? false : true;
      w.__everConnected = true;
      if (m && s.id === m.id) { m = s; paint(); }
      return true;
    });

    load();
    return w;
  }

  // Panodan görsel yapıştırma: son etkin görsel alanına yüklenir (metin alanlarına yapıştırma etkilenmez).
  document.addEventListener('paste', (e) => {
    const w = BEMedia.active;
    if (!w || !w.isConnected || document.querySelector('.be-picker.show')) return;
    const t = e.target;
    if (t && (t.closest('input, textarea, [contenteditable="true"], .cke_editable') || t.isContentEditable)) return;
    const file = [...(e.clipboardData?.files || [])].find((x) => KINDS.image.test(x));
    if (!file || !w._paste) return;
    e.preventDefault();
    w._paste(file);
  });

  window.BEMedia = BEMedia;
})();
