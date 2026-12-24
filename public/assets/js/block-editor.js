/*
 * Reis CMS — şema tabanlı blok editörü.
 *
 * Blade: resources/views/components/block-editor.blade.php (kök öğe + yapılandırma)
 * Şema:  app/Support/Blocks/BlockDefinitions.php → BlockService::editorConfig()
 *
 * Durum tek bir dizi: [{id, type, data, hidden?}]. Alanlar veriyi doğrudan nesne
 * referansı üzerinden günceller; liste yeniden çizilmez (odak, kaydırma ve açık
 * editörler korunur). Gizli input yalnızca kayıt anında / kısa gecikmeyle yazılır.
 */
(function () {
  'use strict';
  if (window.BlockEditor) return;

  // ── Yardımcılar ──────────────────────────────────────────────────
  const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const uid = () => 'b_' + Math.random().toString(36).slice(2, 12);
  const clone = (v) => JSON.parse(JSON.stringify(v ?? null));
  const plain = (v) => String(v ?? '').replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
  const fold = (v) => String(v ?? '').toLocaleLowerCase('tr').replace(/ı/g, 'i').replace(/ğ/g, 'g').replace(/ü/g, 'u').replace(/ş/g, 's').replace(/ö/g, 'o').replace(/ç/g, 'c');
  const node = (html) => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstElementChild; };
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const getModal = (el, opts) => (window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(el, opts) : null);
  const visible = (el) => !!(el && el.offsetParent !== null);
  const debounce = (fn, ms) => {
    let t = null;
    const d = (...a) => { clearTimeout(t); t = setTimeout(() => { t = null; fn(...a); }, ms); };
    d.cancel = () => { clearTimeout(t); t = null; };
    d.flush = () => { if (t) { clearTimeout(t); t = null; fn(); } };
    return d;
  };
  const mediaUrl = (v) => {
    v = String(v ?? '').trim();
    if (!v) return '';
    if (/^(https?:)?\/\//.test(v) || v.startsWith('/') || v.startsWith('data:')) return v;
    if (v.startsWith('public/')) return '/storage/' + v.slice(7);
    return '/' + v;
  };
  const fileName = (v) => { try { return decodeURIComponent(String(v ?? '').split('?')[0].split('/').pop()); } catch (e) { return String(v ?? ''); } };
  const store = {
    get(k) { try { return JSON.parse(sessionStorage.getItem(k) || 'null'); } catch (e) { return null; } },
    set(k, v) { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* özel pencere */ } },
  };
  const matches = (value, expected) => {
    if (Array.isArray(expected)) return expected.map(String).includes(String(value ?? ''));
    if (typeof expected === 'boolean') return !!value === expected;
    return String(value ?? '') === String(expected);
  };

  // ── Bildirim (geri al) ───────────────────────────────────────────
  const Toast = {
    el: null,
    timer: null,
    show(message, action, kind) {
      if (!this.el) {
        this.el = node('<div class="be-ui be-toast" role="status" aria-live="polite"><i class="ti ti-info-circle be-toast-ico"></i><span class="be-toast-msg"></span><button type="button" class="be-toast-btn"></button><button type="button" class="be-toast-x" aria-label="Kapat"><i class="ti ti-x"></i></button></div>');
        document.body.appendChild(this.el);
        this.el.querySelector('.be-toast-x').addEventListener('click', () => this.hide());
      }
      this.el.classList.toggle('is-error', kind === 'error');
      this.el.querySelector('.be-toast-msg').textContent = message;
      const btn = this.el.querySelector('.be-toast-btn');
      btn.hidden = !action;
      if (action) btn.textContent = action.label;
      btn.onclick = () => { this.hide(); action && action.run(); };
      this.el.classList.add('show');
      clearTimeout(this.timer);
      this.timer = setTimeout(() => this.hide(), action ? 10000 : 4500);
    },
    hide() { this.el && this.el.classList.remove('show'); },
  };

  // ── İkonlar (Lucide: önerilenler satır içi, tümü sprite + arama dizini) ──
  const Icons = {
    curated: {},
    sprite: '',
    indexUrl: '',
    list: null,
    loading: null,
    configure(cfg) {
      Object.assign(this.curated, cfg.icons || {});
      this.sprite = this.sprite || cfg.iconSprite || '';
      this.indexUrl = this.indexUrl || cfg.iconIndex || '';
    },
    svg(name, size = 18) {
      if (!name) return '';
      const a = `width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"`;
      const c = this.curated[name];
      return c ? `<svg ${a}>${c.svg}</svg>` : `<svg ${a}><use href="${esc(this.sprite)}#i-${esc(name)}"></use></svg>`;
    },
    label(name) { return (this.curated[name] && this.curated[name].label) || name; },
    load() {
      if (!this.loading) {
        this.loading = fetch(this.indexUrl).then((r) => r.json()).then((d) => (this.list = d.icons || [])).catch(() => (this.list = []));
      }
      return this.loading;
    },
  };

  const IconPicker = {
    modal: null,
    onPick: null,
    current: '',
    results: [],
    rendered: 0,
    build() {
      this.modal = node(`<div class="modal fade be-ui be-icon-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
          <div class="modal-header gap-3">
            <h5 class="modal-title text-nowrap">İkon seç</h5>
            <label class="be-search flex-grow-1 mb-0"><i class="ti ti-search"></i><input type="search" class="form-control" placeholder="İkon ara… (ör. kar, fabrika, telefon, gear)" autocomplete="off"></label>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
          </div>
          <div class="modal-body">
            <section data-curated><div class="be-icon-title">Önerilen</div><div class="be-icon-grid" data-curated-grid></div></section>
            <section><div class="be-icon-title"><span data-all-title>Tüm ikonlar</span> <span class="text-muted fw-normal" data-count></span></div><div class="be-icon-grid" data-all></div></section>
          </div>
          <div class="modal-footer justify-content-between">
            <div class="d-flex align-items-center gap-2 small" data-current></div>
            <div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-label-danger" data-clear><i class="ti ti-x me-1"></i>İkonu kaldır</button><button type="button" class="btn btn-sm btn-label-secondary" data-bs-dismiss="modal">Vazgeç</button></div>
          </div>
        </div></div></div>`);
      document.body.appendChild(this.modal);
      const input = this.modal.querySelector('input');
      input.addEventListener('input', debounce(() => this.filter(input.value), 120));
      input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); const first = this.modal.querySelector('[data-all] [data-icon]'); first && this.pick(first.dataset.icon); }
      });
      this.modal.addEventListener('click', (e) => {
        const tile = e.target.closest('[data-icon]');
        if (tile) this.pick(tile.dataset.icon);
        else if (e.target.closest('[data-clear]')) this.pick('');
      });
      this.modal.addEventListener('shown.bs.modal', () => input.focus());
      const body = this.modal.querySelector('.modal-body');
      body.addEventListener('scroll', () => { if (body.scrollTop + body.clientHeight > body.scrollHeight - 400) this.renderMore(); }, { passive: true });
    },
    tile(name) {
      return `<button type="button" class="be-icon-tile${name === this.current ? ' active' : ''}" data-icon="${esc(name)}" title="${esc(name)}">${Icons.svg(name, 22)}<span>${esc(Icons.curated[name] ? Icons.curated[name].label : name)}</span></button>`;
    },
    open(current, onPick) {
      if (!this.modal) this.build();
      this.current = current || '';
      this.onPick = onPick;
      this.modal.querySelector('input').value = '';
      this.modal.querySelector('[data-curated-grid]').innerHTML = Object.keys(Icons.curated).map((n) => this.tile(n)).join('');
      this.modal.querySelector('[data-current]').innerHTML = this.current
        ? `<span class="be-icon-chip">${Icons.svg(this.current, 18)}</span><span class="text-muted">Seçili:</span> <strong>${esc(this.current)}</strong>`
        : '<span class="text-muted">İkon seçilmedi</span>';
      this.modal.querySelector('[data-clear]').hidden = !this.current;
      this.modal.querySelector('[data-all]').innerHTML = '<div class="text-muted small p-2">Yükleniyor…</div>';
      Icons.load().then(() => this.filter(''));
      getModal(this.modal) && getModal(this.modal).show();
    },
    filter(q) {
      const words = fold(q).trim().split(/\s+/).filter(Boolean);
      const list = Icons.list || [];
      // Kelime başı eşleşmesi: "kar" → snowflake (kar), "yukarı" değil.
      this.results = !words.length ? list : list
        .map((icon) => {
          if (!icon._tok) icon._tok = [...new Set((icon.n + ' ' + fold(icon.t)).split(/[\s-]+/))];
          if (!words.every((w) => icon._tok.some((t) => t.startsWith(w)))) return null;
          let score = 0;
          if (icon.n === words.join('-')) score += 100;
          if (words.every((w) => icon._tok.includes(w))) score += 30;
          if (icon.n.startsWith(words[0])) score += 20;
          if (icon.n.includes(words[0])) score += 10;
          return [score, icon];
        })
        .filter(Boolean)
        .sort((a, b) => b[0] - a[0])
        .map((x) => x[1]);
      this.modal.querySelector('[data-curated]').hidden = words.length > 0;
      this.modal.querySelector('[data-all-title]').textContent = words.length ? 'Sonuçlar' : 'Tüm ikonlar';
      this.modal.querySelector('[data-count]').textContent = '(' + this.results.length + ')';
      const grid = this.modal.querySelector('[data-all]');
      grid.innerHTML = this.results.length ? '' : '<div class="text-muted small p-2">Sonuç bulunamadı. İngilizce adla da arayabilirsiniz (ör. "snowflake", "factory").</div>';
      this.rendered = 0;
      this.renderMore();
      this.modal.querySelector('.modal-body').scrollTop = 0;
    },
    renderMore() {
      if (this.rendered >= this.results.length) return;
      const next = this.results.slice(this.rendered, this.rendered + 240);
      this.rendered += next.length;
      this.modal.querySelector('[data-all]').insertAdjacentHTML('beforeend', next.map((i) => this.tile(i.n)).join(''));
    },
    pick(name) {
      const cb = this.onPick;
      this.onPick = null;
      getModal(this.modal) && getModal(this.modal).hide();
      cb && cb(name);
    },
  };

  // ── Bağlantı önerileri (sayfa, ürün, kategori, sektör, blog) ──────
  const LinkMenu = {
    el: null,
    input: null,
    items: [],
    active: -1,
    onPick: null,
    build() {
      this.el = node('<div class="be-ui be-link-menu" role="listbox"></div>');
      document.body.appendChild(this.el);
      this.el.addEventListener('mousedown', (e) => {
        e.preventDefault();
        const opt = e.target.closest('[data-i]');
        if (opt) this.choose(+opt.dataset.i);
      });
      window.addEventListener('scroll', () => this.place(), true);
      window.addEventListener('resize', () => this.place());
    },
    open(input, links, onPick, filter) {
      if (!this.el) this.build();
      this.input = input;
      this.links = links;
      this.onPick = onPick;
      const q = filter ? fold(input.value).trim() : '';
      this.items = links.filter((l) => !q || fold(l.label + ' ' + l.url + ' ' + l.group).includes(q)).slice(0, 250);
      this.active = this.items.findIndex((l) => l.url === input.value.trim());
      if (!this.items.length) { this.close(); return; }
      let html = '';
      let group = null;
      this.items.forEach((l, i) => {
        if (l.group !== group) { group = l.group; html += `<div class="be-link-group">${esc(group)}</div>`; }
        html += `<div class="be-link-opt${i === this.active ? ' active' : ''}" data-i="${i}" role="option"><span>${esc(l.label)}</span><code>${esc(l.url)}</code></div>`;
      });
      this.el.innerHTML = html;
      this.el.classList.add('show');
      this.place();
      this.el.querySelector('.active')?.scrollIntoView({ block: 'nearest' });
    },
    place() {
      if (!this.input || !this.el || !this.el.classList.contains('show')) return;
      if (!visible(this.input)) { this.close(); return; }
      const r = this.input.getBoundingClientRect();
      const width = Math.max(r.width, 340);
      const below = window.innerHeight - r.bottom;
      const height = Math.min(320, this.el.scrollHeight);
      this.el.style.width = width + 'px';
      this.el.style.left = Math.min(r.left, window.innerWidth - width - 8) + 'px';
      this.el.style.top = (below < height + 12 && r.top > height + 12 ? r.top - height - 4 : r.bottom + 4) + 'px';
    },
    key(e) {
      if (!this.el || !this.el.classList.contains('show')) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        this.active = (this.active + (e.key === 'ArrowDown' ? 1 : -1) + this.items.length) % this.items.length;
        this.el.querySelectorAll('.be-link-opt').forEach((o, i) => o.classList.toggle('active', i === this.active));
        this.el.querySelector('.be-link-opt.active')?.scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter' && this.active >= 0) {
        e.preventDefault();
        this.choose(this.active);
      } else if (e.key === 'Escape') {
        this.close();
      }
    },
    choose(i) {
      const l = this.items[i];
      const cb = this.onPick;
      this.close();
      l && cb && cb(l.url);
    },
    close() { this.el && this.el.classList.remove('show'); this.active = -1; },
  };

  // ── Dosya yükleme (ilerleme çubuğu için XHR) ─────────────────────
  const upload = (url, file, onProgress) => new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', url);
    xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.upload.onprogress = (e) => e.lengthComputable && onProgress(e.loaded / e.total);
    xhr.onload = () => {
      let d = {};
      try { d = JSON.parse(xhr.responseText); } catch (e) { /* boş yanıt */ }
      if (xhr.status >= 200 && xhr.status < 300 && d.url) resolve(d);
      else reject(new Error((d.errors && Object.values(d.errors)[0] && Object.values(d.errors)[0][0]) || d.message || 'Yükleme başarısız.'));
    };
    xhr.onerror = () => reject(new Error('Ağ hatası: dosya yüklenemedi.'));
    const fd = new FormData();
    fd.append('file', file);
    xhr.send(fd);
  });

  // "Görsel ekle" düğmesi: yeni medya seçiciyle açılır, görseli alt metniyle birlikte ekler.
  if (window.CKEDITOR && !window.CKEDITOR.plugins.get('beimage')) {
    const icon = '/assets/icons/be-image.svg';
    window.CKEDITOR.plugins.add('beimage', {
      init(editor) {
        editor.addCommand('beImage', {
          exec(ed) {
            if (!window.BEMedia) return;
            window.BEMedia.openPicker({
              kind: 'image',
              multiple: true,
              // Eklenen görsel varsayılan olarak ortalanmış ve çerçeveli gelir; hizası düğmelerle değişir.
              onPick: (picked) => picked.forEach((m) => ed.insertHtml(`<p><img class="aligncenter" src="${esc(m.url)}" alt="${esc(m.alt || '')}"${m.w && m.h ? ` width="${m.w}" height="${m.h}"` : ''}></p>`)),
            });
          },
        });
        editor.ui.addButton('BeImage', { label: 'Görsel ekle', command: 'beImage', toolbar: 'insert', icon });

        // Seçili görselin hizasını / genişliğini ayarlayan düğmeler (sola yaslı, ortalı, sağa yaslı, tam genişlik).
        const ALIGN = ['alignleft', 'aligncenter', 'alignright', 'alignfull'];
        const selectedImg = (ed) => {
          const sel = ed.getSelection();
          if (!sel) return null;
          const el = sel.getSelectedElement();
          if (el && el.is && el.is('img')) return el;
          const start = sel.getStartElement && sel.getStartElement();
          if (start) {
            if (start.is('img')) return start;
            const asc = start.getAscendant && start.getAscendant('img', true);
            if (asc) return asc;
            const found = start.findOne && start.findOne('img');
            if (found) return found;
          }
          return null;
        };
        const alignCmd = (cls) => ({
          exec(ed) {
            const img = selectedImg(ed);
            if (!img) { editor.showNotification ? editor.showNotification('Önce bir görsele tıklayın.', 'warning', 2500) : 0; return; }
            ALIGN.forEach((c) => img.removeClass(c));
            if (cls) img.addClass(cls);
            ed.fire('change');
          },
        });
        const alignBtns = [
          ['BeImgLeft', 'beImgLeft', 'alignleft', 'be-align-left', 'Seçili görseli sola yaslar (metin sağından sarar)'],
          ['BeImgCenter', 'beImgCenter', 'aligncenter', 'be-align-center', 'Seçili görseli ortalar'],
          ['BeImgRight', 'beImgRight', 'alignright', 'be-align-right', 'Seçili görseli sağa yaslar (metin solundan sarar)'],
          ['BeImgFull', 'beImgFull', 'alignfull', 'be-align-full', 'Seçili görseli tam genişlik yapar'],
        ];
        alignBtns.forEach(([btn, cmd, cls, iconName, tip]) => {
          editor.addCommand(cmd, alignCmd(cls));
          editor.ui.addButton(btn, { label: tip, title: tip, command: cmd, toolbar: 'image', icon: `/assets/icons/${iconName}.svg` });
        });
      },
    });
  }

  const RICH_CONFIG = {
    customConfig: '',
    language: 'tr',
    // Yönetici içeriği güvenilirdir ve içe aktarılan makaleler görsel, tablo, sınıf gibi öğeler taşır;
    // süzgeç açık kalırsa CKEditor bunları sessizce siler (kaydedince kalıcı veri kaybı).
    allowedContent: true,
    extraPlugins: 'divarea,autogrow,sourcedialog,beimage',
    removePlugins: 'exportpdf,resize,elementspath,sourcearea',
    autoGrow_minHeight: 220,
    autoGrow_maxHeight: 640,
    autoGrow_onStartup: true,
    removeButtons: '',
    // Türkçe karakterler &ouml; gibi varlıklara çevrilmeden kaydedilir.
    entities: false,
    entities_latin: false,
    entities_greek: false,
    format_tags: 'p;h2;h3;h4',
    toolbar: [
      { name: 'styles', items: ['Format'] },
      { name: 'basic', items: ['Bold', 'Italic', 'Underline', 'RemoveFormat'] },
      { name: 'para', items: ['NumberedList', 'BulletedList', 'Blockquote'] },
      { name: 'links', items: ['Link', 'Unlink'] },
      { name: 'insert', items: ['BeImage', 'Table', 'HorizontalRule'] },
      { name: 'image', items: ['BeImgLeft', 'BeImgCenter', 'BeImgRight', 'BeImgFull'] },
      { name: 'tools', items: ['Sourcedialog', 'Maximize'] },
    ],
  };

  const GROUP_LABELS = { content: 'İçerik', media: 'Görseller', items: 'Öğeler', settings: 'Ayarlar' };
  // ── Görsel seçici simgeleri: seçenek değerinden küçük bir yerleşim şeması çizer (f.visual = tür) ──
  const VI = (() => {
    const svg = (inner) => `<svg viewBox="0 0 56 40" aria-hidden="true">${inner}</svg>`;
    const r = (x, y, w, h, c = 'i', rx = 2) => `<rect class="vi-${c}" x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${w.toFixed(1)}" height="${h.toFixed(1)}" rx="${rx}"/>`;
    const lines = (x, y, w, n = 3) => Array.from({ length: n }, (_, i) => r(x, y + i * 5, i === n - 1 ? w * 0.65 : w, 2, 't', 1)).join('');
    const icon = (cls) => `<i class="ti ${cls} vi-ico"></i>`;
    const frac = { third: 1 / 3, 'two-fifths': 0.4, half: 0.5, 'three-fifths': 0.6 };
    const draw = {
      cols: (v) => {
        const parts = String(v).split('-').map(Number);
        const total = parts.reduce((a, b) => a + b, 0), gap = 3, avail = 48 - gap * (parts.length - 1);
        let x = 4;
        return svg(parts.map((p) => { const w = (avail * p) / total; const o = r(x, 6, w, 28, 'i', 3); x += w + gap; return o; }).join(''));
      },
      imgpos: (v) => (v === 'left' ? svg(r(4, 6, 22, 28) + lines(31, 8, 21, 5)) : v === 'right' ? svg(lines(4, 8, 21, 5) + r(30, 6, 22, 28)) : v === 'top' ? svg(r(4, 4, 48, 17) + lines(4, 26, 48, 3)) : svg(lines(4, 5, 48, 3) + r(4, 19, 48, 17))),
      imgw: (v) => { const w = 48 * (frac[v] || 0.4); return svg(lines(4, 8, 48 - w - 4, 5) + r(52 - w, 6, w, 28)); },
      valign: (v) => svg(lines(4, 6, 24, 5) + r(32, v === 'top' ? 5 : v === 'center' ? 13 : 21, 20, 14)),
      ratio: (v) => {
        if (v === 'auto') return svg('<rect class="vi-d" x="10" y="8" width="36" height="24" rx="3"/>');
        const [a, b] = String(v).split(':').map(Number);
        let w = 38, h = (w * b) / a;
        if (h > 30) { h = 30; w = (h * a) / b; }
        return svg(r(28 - w / 2, 20 - h / 2, w, h, 'i', 3));
      },
      imgstyle: (v) => (v === 'circle' ? svg('<circle class="vi-i" cx="28" cy="20" r="13"/>') : v === 'square' ? svg(r(14, 8, 28, 24, 'i', 0)) : v === 'plain' ? svg(r(14, 8, 28, 24, 'i', 5)) : svg(r(17, 11, 28, 24, 's', 5) + r(13, 7, 28, 24, 'i', 5))),
      space: (v) => { const g = { none: 1, small: 5, normal: 10, large: 16 }[v] ?? 10; return svg(r(8, 19.5 - g / 2 - 8, 40, 8, 'i', 2) + r(8, 19.5 + g / 2, 40, 8, 'i', 2)); },
      bg: (v) => svg(`<rect class="vi-bg vi-bg-${esc(v)}" x="6" y="7" width="44" height="26" rx="4"/>` + (v === 'navy' ? lines(12, 13, 32, 3).replace(/vi-t/g, 'vi-w') : lines(12, 13, 32, 3))),
      align: (v) => svg(v === 'center' ? r(14, 9, 28, 2, 't', 1) + r(8, 15, 40, 2, 't', 1) + r(12, 21, 32, 2, 't', 1) + r(17, 27, 22, 2, 't', 1) : r(8, 9, 28, 2, 't', 1) + r(8, 15, 40, 2, 't', 1) + r(8, 21, 34, 2, 't', 1) + r(8, 27, 22, 2, 't', 1)),
      device: (v) => icon(v === 'mobile' ? 'ti-device-mobile-off' : v === 'desktop' ? 'ti-device-desktop-off' : 'ti-devices'),
      textcols: (v) => (String(v) === '2' ? svg(lines(5, 7, 20, 6) + lines(31, 7, 20, 6)) : svg(lines(8, 7, 40, 6))),
      colkind: (v) => icon({ text: 'ti-align-left', image: 'ti-photo', video: 'ti-brand-youtube', card: 'ti-id', list: 'ti-list-check', stat: 'ti-number-1', quote: 'ti-quote', button: 'ti-click' }[v] || 'ti-square'),
      postlayout: (v) => (v === 'tiles' ? svg(r(4, 4, 22, 12, 'i', 2) + lines(7, 19, 16, 1) + r(30, 4, 22, 12, 'i', 2) + lines(33, 19, 16, 1) + r(4, 24, 22, 8, 'i', 2) + r(30, 24, 22, 8, 'i', 2)) : v === 'grid' ? svg(r(4, 5, 14, 11, 'i', 2) + lines(4, 20, 14, 2) + r(21, 5, 14, 11, 'i', 2) + lines(21, 20, 14, 2) + r(38, 5, 14, 11, 'i', 2) + lines(38, 20, 14, 2)) : v === 'compact' ? svg(lines(4, 6, 36, 1) + r(44, 6, 8, 2, 't', 1) + lines(4, 16, 36, 1) + r(44, 16, 8, 2, 't', 1) + lines(4, 26, 36, 1) + r(44, 26, 8, 2, 't', 1)) : svg(r(4, 5, 16, 11, 'i', 2) + lines(24, 6, 28, 2) + r(4, 21, 16, 11, 'i', 2) + lines(24, 22, 28, 2))),
      cardvar: (v) => (v === 'row' ? svg(r(4, 6, 20, 12, 'i', 3) + lines(28, 7, 24, 2) + r(4, 22, 20, 12, 'i', 3) + lines(28, 23, 24, 2)) : v === 'compact' ? svg(r(4, 5, 48, 8, 'i', 3) + r(4, 16, 48, 8, 'i', 3) + r(4, 27, 48, 8, 'i', 3)) : svg(r(4, 4, 22, 15, 'i', 3) + lines(4, 23, 22, 2) + r(30, 4, 22, 15, 'i', 3) + lines(30, 23, 22, 2))),
      cardtone: (v) => svg(`<rect class="vi-bg vi-bg-${v === 'navy' ? 'navy' : v === 'outline' ? 'outline' : 'soft'}" x="6" y="7" width="44" height="26" rx="4"/>` + (v === 'navy' ? lines(12, 13, 32, 3).replace(/vi-t/g, 'vi-w') : lines(12, 13, 32, 3))),
      entries: (v) => {
        const row = (y, side) => (side === 'r' ? lines(4, y + 1, 26, 2) + r(34, y, 18, 9) : r(4, y, 18, 9) + lines(26, y + 1, 26, 2));
        if (v === 'grid-2') return svg(r(4, 5, 22, 14) + lines(4, 23, 22, 2) + r(30, 5, 22, 14) + lines(30, 23, 22, 2));
        if (v === 'grid-3') return svg(r(3, 5, 15, 12) + lines(3, 21, 15, 2) + r(20.5, 5, 15, 12) + lines(20.5, 21, 15, 2) + r(38, 5, 15, 12) + lines(38, 21, 15, 2));
        if (v === 'compact') return svg(r(4, 4, 9, 9) + lines(17, 5, 35, 2) + r(4, 16, 9, 9) + lines(17, 17, 35, 2) + r(4, 28, 9, 9) + lines(17, 29, 35, 2));
        if (v === 'list-right') return svg(row(4, 'r') + row(16, 'r') + row(28, 'r'));
        if (v === 'alternate') return svg(row(4, 'l') + row(16, 'r') + row(28, 'l'));
        return svg(row(4, 'l') + row(16, 'l') + row(28, 'l'));
      },
    };
    return (kind, value) => (draw[kind] ? draw[kind](value) : '');
  })();

  const widthClass = (f) => ({ half: 'col-md-6', third: 'col-md-4', quarter: 'col-md-3', twothirds: 'col-md-8' }[f.width] || 'col-12');

  // ════════════════════════════════════════════════════════════════
  class BlockEditor {
    constructor(root, cfg) {
      this.root = root;
      this.cfg = cfg;
      this.module = cfg.module;
      this.types = cfg.types || {};
      this.required = cfg.required || [];
      this.groupLabels = Object.assign({}, GROUP_LABELS, cfg.groups || {});
      Icons.configure(cfg);
      if (window.BEMedia) {
        window.BEMedia.configure(Object.assign({ upload: cfg.uploadUrl }, cfg.media));
        window.BEMedia.notify = (message, kind) => Toast.show(message, null, kind);
      }

      this.input = root.querySelector('[data-be-input]');
      this.list = root.querySelector('[data-be-list]');
      this.emptyEl = root.querySelector('[data-be-empty]');
      this.countEl = root.querySelector('[data-be-count]');
      this.rich = [];
      this.cards = [];
      this.dirty = false;
      this.submitting = false;
      this.storeKey = 'be:' + location.pathname + ':' + this.module;

      let state = [];
      try { state = JSON.parse(this.input.value || '[]'); } catch (e) { state = []; }
      this.state = this.normalizeState(state);

      const openIds = store.get(this.storeKey);
      this.state.forEach((block) => {
        const open = openIds ? openIds.includes(block.id) : this.state.length === 1;
        const card = this.makeCard(block, open);
        this.cards.push(card);
        this.list.appendChild(card.el);
      });
      this.cards.filter((c) => c.open).forEach((c) => this.activate(c.body));
      // Editör gizli bir sihirbaz adımındayken başlatılan zengin metin alanları, adım açılınca başlasın.
      if (window.IntersectionObserver) {
        new IntersectionObserver((entries) => {
          if (entries.some((e) => e.isIntersecting)) this.cards.filter((c) => c.open).forEach((c) => this.activate(c.body));
        }).observe(this.root);
      }

      this.syncSoon = debounce(() => this.sync(), 250);
      this.bindToolbar();
      this.bindSortable();
      this.bindForm();
      this.paint();
      this.sync();
      if (this.initTools) this.initTools();

      // Formdaki tek satırlı alanlarda Enter formu göndermesin.
      root.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT' && !e.defaultPrevented) e.preventDefault();
      });
    }

    // ── Durum ──
    /** Kayıtlı / geri alınan blok listesini editör durumuna çevirir (bilinmeyen tipler atılır, sabit bölümler eklenir). */
    normalizeState(list) {
      const state = (Array.isArray(list) ? list : []).filter((b) => b && this.types[b.type]).map((b) => ({
        id: b.id || uid(), type: b.type, data: b.data && typeof b.data === 'object' && !Array.isArray(b.data) ? b.data : {}, hidden: !!b.hidden,
      }));
      this.required.forEach((type) => {
        if (this.types[type] && !state.some((b) => b.type === type)) state.unshift({ id: uid(), type, data: clone(this.types[type].defaults), hidden: false });
      });

      return state;
    }

    changed() {
      this.dirty = true;
      this.syncSoon();
      this.preview && this.preview.changed();
      if (this.onChange) this.onChange();
    }

    flushRich() {
      this.rich.forEach((r) => { if (r.ck) r.obj[r.key] = r.ck.getData(); });
    }

    serialize() {
      this.flushRich();
      return this.state.map((b) => (b.hidden ? { id: b.id, type: b.type, data: b.data, hidden: true } : { id: b.id, type: b.type, data: b.data }));
    }

    sync() {
      this.input.value = JSON.stringify(this.serialize());
    }

    saveOpenState() {
      store.set(this.storeKey, this.cards.filter((c) => c.open).map((c) => c.block.id));
    }

    defaultsFor(fields) {
      const d = {};
      Object.entries(fields || {}).forEach(([name, f]) => {
        if ('default' in f) d[name] = clone(f.default);
        else if (['list', 'repeater', 'multiselect', 'posts', 'blocks'].includes(f.type)) d[name] = [];
        else if (f.type === 'toggle') d[name] = false;
        else d[name] = '';
      });
      return d;
    }

    // ── Zengin metin ──
    activate(container) {
      if (!container) return;
      container.querySelectorAll('textarea.be-autosize').forEach((t) => t._fit && t._fit());
      if (typeof window.CKEDITOR === 'undefined') return;
      this.rich.forEach((r) => {
        if (r.ck || !container.contains(r.textarea) || !visible(r.textarea)) return;
        r.ck = window.CKEDITOR.replace(r.textarea, Object.assign({}, RICH_CONFIG, r.height ? { height: r.height } : {}));
        const save = debounce(() => { r.obj[r.key] = r.ck.getData(); r.scope.changed(r.key); }, 300);
        r.ck.on('change', save);
        r.ck.on('blur', () => save.flush());
      });
    }

    destroyRich(container) {
      this.rich = this.rich.filter((r) => {
        if (!container.contains(r.textarea) && !(r.ck && r.ck.container && container.contains(r.ck.container.$))) return true;
        if (r.ck) {
          r.obj[r.key] = r.ck.getData();
          try { r.ck.destroy(); } catch (e) { /* zaten kaldırılmış */ }
        }
        return false;
      });
    }

    // ── Alanlar ──
    renderFields(container, fields, obj, scope, opts = {}) {
      // Eş alanlar (görselin alt metni / odak noktası) gizlidir: değerini görsel denetimi yönetir.
      const entries = Object.entries(fields || {}).filter(([, f]) => !f.hidden);
      const conditional = [];
      const build = (list) => {
        const row = node('<div class="row g-3"></div>');
        list.forEach(([name, f]) => {
          const w = this.renderField(name, f, obj, scope);
          if (f.show_if) conditional.push([w, f.show_if]);
          // f.heading: bu alanın üstüne ayraç başlığı (ör. "Görsel yerleşimi")
          if (f.heading) row.appendChild(node(`<h6 class="be-fieldset col-12">${esc(f.heading)}</h6>`));
          row.appendChild(w);
        });
        return row;
      };
      const groups = {};
      entries.forEach(([n, f]) => { (groups[f.group || 'content'] = groups[f.group || 'content'] || []).push([n, f]); });
      // "İçerik" her zaman ilk, "Ayarlar" her zaman son sekme.
      const keys = Object.keys(groups).sort((a, b) => (a === 'content' ? -1 : b === 'content' ? 1 : a === 'settings' ? 1 : b === 'settings' ? -1 : 0));

      if (keys.length > 1 && opts.tabs !== false) {
        const nav = node('<div class="be-tabs" role="tablist"></div>');
        const panes = [];
        keys.forEach((k, i) => {
          // Sekmede tek bir öğe listesi varsa sekme o listenin adını ve öğe sayısını taşır.
          const only = groups[k].length === 1 && ['repeater', 'list'].includes(groups[k][0][1].type) ? groups[k][0] : null;
          const label = only && k !== 'settings' ? only[1].label : (this.groupLabels[k] || k);
          const count = only ? (Array.isArray(obj[only[0]]) ? obj[only[0]].length : 0) : groups[k].length;
          const b = node(`<button type="button" class="be-tab${i === 0 ? ' active' : ''}" role="tab">${esc(label)}<span class="be-tab-count">${count}</span></button>`);
          if (only) b._count = () => (b.querySelector('.be-tab-count').textContent = Array.isArray(obj[only[0]]) ? obj[only[0]].length : 0);
          const pane = node(`<div class="be-pane"${i === 0 ? '' : ' hidden'}></div>`);
          pane.appendChild(build(groups[k]));
          b.addEventListener('click', () => {
            nav.querySelectorAll('.be-tab').forEach((x) => x.classList.toggle('active', x === b));
            panes.forEach((p) => (p.hidden = p !== pane));
            this.activate(pane);
          });
          nav.appendChild(b);
          panes.push(pane);
        });
        container.appendChild(nav);
        panes.forEach((p) => container.appendChild(p));
      } else {
        container.appendChild(build(entries));
      }

      const tabCounters = [...container.querySelectorAll(':scope > .be-tabs .be-tab')].filter((b) => b._count);
      const refresh = () => conditional.forEach(([w, cond]) => {
        const show = Object.entries(cond).every(([k, v]) => matches(obj[k] ?? (fields[k] ? fields[k].default : undefined), v));
        if (w.hidden === show) {
          w.hidden = !show;
          if (show) this.activate(w);
        }
      });
      const update = () => { refresh(); tabCounters.forEach((b) => b._count()); };
      update();
      return update;
    }

    renderField(name, f, obj, scope) {
      // Kayıtta olmayan alan (şemaya sonradan eklenmiş) varsayılanıyla başlar; sitede de aynısı kullanılır.
      if (obj[name] === undefined && 'default' in f) obj[name] = clone(f.default);
      const id = 'bef_' + Math.random().toString(36).slice(2, 10);
      const wrap = node(`<div class="be-field ${widthClass(f)} be-field-${esc(f.type)}${f.required ? ' is-required' : ''}" data-field="${esc(name)}"></div>`);
      if (f.required) wrap._ref = { obj, key: name };
      if (f.type !== 'toggle') {
        wrap.appendChild(node(`<label class="be-label" for="${id}">${esc(f.label || name)}</label>`));
      }
      const control = this['c_' + f.type] || this.c_text;
      wrap.appendChild(control.call(this, { f, obj, key: name, id, scope }));
      if (f.help) wrap.appendChild(node(`<div class="be-help">${esc(f.help)}</div>`));
      return wrap;
    }

    c_text({ f, obj, key, id, scope }) {
      const i = node(`<input type="text" class="form-control" id="${id}" autocomplete="off">`);
      if (f.placeholder) i.placeholder = f.placeholder;
      i.value = obj[key] ?? '';
      i.addEventListener('input', () => { obj[key] = i.value; scope.changed(key); });

      // suggest: aynı listedeki diğer öğelerde yazılmış değerler önerilir (ör. albüm adları).
      if (f.suggest && scope.siblings) {
        const list = node(`<datalist id="${id}_list"></datalist>`);
        i.setAttribute('list', list.id);
        i.addEventListener('focus', () => {
          const values = [...new Set(scope.siblings().map((x) => String((x && x[key]) || '').trim()).filter(Boolean))];
          list.innerHTML = values.map((v) => `<option value="${esc(v)}"></option>`).join('');
        });
        const w = node('<div></div>');
        w.append(i, list);
        return w;
      }

      // format: video-url → YouTube / Vimeo bağlantısı tanınır.
      if (f.format === 'video-url') {
        const w = node('<div></div>');
        const hint = node('<div class="be-link-hint"></div>');
        const paint = () => {
          const v = String(obj[key] ?? '').trim();
          const yt = v.match(/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
          const vm = v.match(/vimeo\.com\/(?:video\/)?(\d{6,})/);
          hint.innerHTML = !v ? '' : yt ? `<i class="ti ti-brand-youtube text-danger"></i> YouTube videosu tanındı <img src="https://i.ytimg.com/vi/${yt[1]}/default.jpg" alt="" style="height:22px;border-radius:3px;margin-left:.35rem;vertical-align:middle">`
            : vm ? '<i class="ti ti-brand-vimeo text-info"></i> Vimeo videosu tanındı — kapak görseli seçmeyi unutmayın'
            : '<i class="ti ti-alert-triangle text-warning"></i> YouTube veya Vimeo bağlantısı tanınmadı';
        };
        i.addEventListener('input', paint);
        paint();
        w.append(i, hint);
        return w;
      }
      return i;
    }

    c_textarea({ f, obj, key, id, scope }) {
      const rows = f.rows || 3;
      const t = node(`<textarea class="form-control be-autosize" id="${id}" rows="${rows}"></textarea>`);
      if (f.placeholder) t.placeholder = f.placeholder;
      t.value = obj[key] ?? '';
      t._fit = () => {
        if (!visible(t)) return;
        t.style.height = 'auto';
        t.style.height = t.scrollHeight + 2 + 'px';
      };
      t.addEventListener('input', () => { obj[key] = t.value; t._fit(); scope.changed(key); });
      t.addEventListener('focus', () => t._fit());
      return t;
    }

    // Kod alanı (ör. Bağımsız HTML Sayfa): sabit yükseklikli, kaydırmalı, eş aralıklı yazı; dosya yükle / indir ve belge denetimi.
    c_code({ f, obj, key, id, scope }) {
      const w = node(`<div class="be-code">
          <div class="be-code-bar">
            <button type="button" class="btn btn-sm btn-label-primary" data-code-upload><i class="ti ti-upload me-1"></i>HTML dosyası yükle</button>
            <button type="button" class="btn btn-sm btn-label-secondary" data-code-download><i class="ti ti-download me-1"></i>Dosya olarak indir</button>
            <button type="button" class="btn btn-sm btn-label-secondary" data-code-wrap aria-pressed="false"><i class="ti ti-text-wrap me-1"></i>Satırları sar</button>
            <button type="button" class="btn btn-sm btn-text-danger ms-auto" data-code-clear><i class="ti ti-eraser me-1"></i>Temizle</button>
            <input type="file" hidden accept=".html,.htm,text/html">
          </div>
          <textarea class="form-control be-code-area" id="${id}" rows="${f.rows || 14}" wrap="off" spellcheck="false" autocomplete="off" autocapitalize="off"></textarea>
          <div class="be-code-status" role="status" aria-live="polite"></div>
        </div>`);
      const t = w.querySelector('textarea');
      const status = w.querySelector('.be-code-status');
      const fileInput = w.querySelector('input[type=file]');
      t.value = obj[key] ?? '';

      const bytes = (v) => new TextEncoder().encode(v).length;
      const size = (n) => (n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : (n / 1024).toFixed(1) + ' KB').replace('.', ',');
      const paint = () => {
        const v = t.value;
        if (!v.trim()) { status.innerHTML = '<span class="be-code-note"><i class="ti ti-info-circle"></i> Boş: HTML yapıştırın ya da yukarıdan dosya yükleyin.</span>'; return; }
        const full = /<!doctype html|<html[\s>]/i.test(v) && /<\/body>/i.test(v);
        const title = ((v.match(/<title[^>]*>([\s\S]*?)<\/title>/i) || [])[1] || '').replace(/\s+/g, ' ').trim();
        const http = (v.match(/<(?:script|link|img|iframe|source|video|audio)\b[^>]*?(?:src|href)\s*=\s*["']http:\/\/[^"']+/gi) || []).length;
        const hosts = [...new Set([...v.matchAll(/<(?:script|link|iframe)\b[^>]*?(?:src|href)\s*=\s*["']https:\/\/([^\/"'?#]+)/gi)].map((m) => m[1]))];
        const lines = [];
        lines.push(full
          ? `<span class="be-code-ok"><i class="ti ti-circle-check"></i> Tam HTML belgesi · ${size(bytes(v))} · ${v.split('\n').length} satır</span>`
          : '<span class="be-code-warn"><i class="ti ti-alert-triangle"></i> Tam bir HTML belgesi gibi görünmüyor (<code>&lt;!doctype html&gt;</code> … <code>&lt;/body&gt;</code> bekleniyor)</span>');
        lines.push(title ? `<span class="be-code-note"><i class="ti ti-heading"></i> Sekme başlığı: ${esc(title)}</span>` : '<span class="be-code-warn"><i class="ti ti-alert-triangle"></i> <code>&lt;title&gt;</code> yok: sekme başlığı boş görünür</span>');
        if (http) lines.push(`<span class="be-code-warn"><i class="ti ti-alert-triangle"></i> ${http} kaynak <code>http://</code> ile çağrılıyor; güvenli sitede engellenir, <code>https://</code> kullanın</span>`);
        if (hosts.length) lines.push(`<span class="be-code-note"><i class="ti ti-world"></i> Dış kaynaklar: ${hosts.slice(0, 4).map(esc).join(', ')}${hosts.length > 4 ? ' …' : ''}</span>`);
        status.innerHTML = lines.join('');
      };
      const paintSoon = debounce(paint, 250);
      paint();

      t.addEventListener('input', () => { obj[key] = t.value; scope.changed(key); paintSoon(); });

      const set = (v) => { t.value = v; obj[key] = v; scope.changed(key); paint(); };
      w.querySelector('[data-code-upload]').addEventListener('click', () => fileInput.click());
      fileInput.addEventListener('change', async () => {
        const file = fileInput.files && fileInput.files[0];
        fileInput.value = '';
        if (!file) return;
        if (file.size > 8 * 1024 * 1024) { Toast.show('Dosya 8 MB sınırını aşıyor.', null, 'error'); return; }
        if (t.value.trim() && !window.confirm('Alandaki mevcut HTML bu dosyayla değiştirilecek. Devam edilsin mi?')) return;
        let text = await file.text();
        if (text.charCodeAt(0) === 0xFEFF) text = text.slice(1); // BOM
        if (text.includes('�')) Toast.show('Dosya UTF-8 olmayabilir: bozuk karakterler var. UTF-8 olarak kaydedip yeniden yükleyin.', null, 'error');
        set(text);
      });
      w.querySelector('[data-code-download]').addEventListener('click', () => {
        const v = t.value;
        if (!v.trim()) { Toast.show('İndirilecek HTML yok.', null, 'error'); return; }
        const title = ((v.match(/<title[^>]*>([\s\S]*?)<\/title>/i) || [])[1] || 'sayfa').trim();
        const name = (fold(title).replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60) || 'sayfa') + '.html';
        const url = URL.createObjectURL(new Blob([v], { type: 'text/html;charset=utf-8' }));
        const a = document.createElement('a');
        a.href = url; a.download = name; document.body.appendChild(a); a.click(); a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 2000);
      });
      const wrapBtn = w.querySelector('[data-code-wrap]');
      wrapBtn.addEventListener('click', () => {
        const on = t.getAttribute('wrap') === 'off';
        t.setAttribute('wrap', on ? 'soft' : 'off');
        wrapBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
        wrapBtn.classList.toggle('active', on);
      });
      w.querySelector('[data-code-clear]').addEventListener('click', () => {
        if (!t.value.trim() || window.confirm('Alandaki HTML tamamen silinsin mi? (Ctrl+Z ile geri alınabilir)')) set('');
      });
      return w;
    }

    c_richtext({ f, obj, key, id, scope }) {
      const t = node(`<textarea class="form-control" id="${id}" rows="10"></textarea>`);
      t.value = obj[key] ?? '';
      t.addEventListener('input', () => { obj[key] = t.value; scope.changed(key); });
      this.rich.push({ textarea: t, obj, key, scope, ck: null, height: f.height });
      return t;
    }

    c_number({ f, obj, key, id, scope }) {
      const w = node(`<div class="input-group be-number">
          <button type="button" class="btn btn-outline-secondary" data-step="-1" aria-label="Azalt"><i class="ti ti-minus"></i></button>
          <input type="number" class="form-control text-center" id="${id}" inputmode="numeric">
          <button type="button" class="btn btn-outline-secondary" data-step="1" aria-label="Artır"><i class="ti ti-plus"></i></button>
          ${f.suffix ? `<span class="input-group-text">${esc(f.suffix)}</span>` : ''}
        </div>`);
      const i = w.querySelector('input');
      if (f.min != null) i.min = f.min;
      if (f.max != null) i.max = f.max;
      i.value = obj[key] ?? '';
      const clamp = (v) => {
        if (v === '' || isNaN(v)) return '';
        v = Number(v);
        if (f.min != null) v = Math.max(Number(f.min), v);
        if (f.max != null) v = Math.min(Number(f.max), v);
        return v;
      };
      i.addEventListener('input', () => { obj[key] = i.value === '' ? '' : Number(i.value); scope.changed(key); });
      i.addEventListener('change', () => { obj[key] = clamp(i.value); i.value = obj[key]; scope.changed(key); });
      w.querySelectorAll('[data-step]').forEach((b) => b.addEventListener('click', () => {
        obj[key] = clamp((Number(i.value) || 0) + Number(b.dataset.step));
        i.value = obj[key];
        scope.changed(key);
      }));
      return w;
    }

    c_date({ obj, key, id, scope }) {
      const i = node(`<input type="date" class="form-control" id="${id}">`);
      i.value = obj[key] ?? '';
      i.addEventListener('input', () => { obj[key] = i.value; scope.changed(key); });
      return i;
    }

    c_toggle({ f, obj, key, id, scope }) {
      const w = node(`<div class="form-check form-switch be-switch"><input class="form-check-input" type="checkbox" role="switch" id="${id}"><label class="form-check-label" for="${id}">${esc(f.label || key)}</label></div>`);
      const c = w.querySelector('input');
      c.checked = !!obj[key];
      c.addEventListener('change', () => { obj[key] = c.checked; scope.changed(key); });
      return w;
    }

    c_select({ f, obj, key, id, scope }) {
      const opts = Object.entries(f.options || {});
      const keys = opts.map(([v]) => String(v));
      const current = () => {
        const v = obj[key];
        if (v === undefined || v === null || !keys.includes(String(v))) return String(f.default ?? (keys[0] ?? ''));
        return String(v);
      };
      // Düzen seçenekleri (f.visual): şema çizimli kartlar.
      if (f.visual && typeof f.visual === 'string' && opts.length > 1) {
        const g = node(`<div class="be-visual" role="radiogroup" id="${id}"></div>`);
        opts.forEach(([v, l]) => {
          const b = node('<button type="button" class="be-vcard" role="radio"><span class="be-vcard-fig"></span><span class="be-vcard-label"></span></button>');
          b.dataset.value = v;
          b.querySelector('.be-vcard-fig').innerHTML = VI(f.visual, v);
          b.querySelector('.be-vcard-label').textContent = l;
          b.title = l;
          g.appendChild(b);
        });
        const paint = () => g.querySelectorAll('button').forEach((b) => {
          const on = b.dataset.value === current();
          b.classList.toggle('active', on);
          b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        g.addEventListener('click', (e) => {
          const b = e.target.closest('button');
          if (!b) return;
          obj[key] = b.dataset.value;
          paint();
          scope.changed(key);
        });
        paint();
        return g;
      }
      const short = opts.length > 1 && opts.length <= 4 && opts.reduce((n, [, l]) => n + String(l).length, 0) <= 46;
      if (short) {
        const g = node(`<div class="be-seg" role="radiogroup" id="${id}"></div>`);
        opts.forEach(([v, l]) => {
          const b = node('<button type="button" class="be-seg-btn" role="radio"></button>');
          b.textContent = l;
          b.dataset.value = v;
          g.appendChild(b);
        });
        const paint = () => g.querySelectorAll('button').forEach((b) => {
          const on = b.dataset.value === current();
          b.classList.toggle('active', on);
          b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        g.addEventListener('click', (e) => {
          const b = e.target.closest('button');
          if (!b) return;
          obj[key] = b.dataset.value;
          paint();
          scope.changed(key);
        });
        paint();
        return g;
      }
      const s = node(`<select class="form-select" id="${id}"></select>`);
      opts.forEach(([v, l]) => { const o = document.createElement('option'); o.value = v; o.textContent = l; s.appendChild(o); });
      s.value = current();
      s.addEventListener('change', () => { obj[key] = s.value; scope.changed(key); });
      return s;
    }

    c_multiselect({ f, obj, key, id, scope }) {
      // Çoklu seçim: seçim sırası korunur (ör. Katalog Izgarası'nda kategorilerin listelenme sırası).
      const opts = Object.entries(f.options || {});
      if (!opts.length) return node('<div class="form-text">Seçenek yok.</div>');
      const g = node(`<div class="be-multi" id="${id}" role="group"></div>`);
      opts.forEach(([v, l]) => {
        const b = node('<button type="button" class="be-multi-btn"><i class="ti ti-check"></i><span></span><b></b></button>');
        b.querySelector('span').textContent = l;
        b.dataset.value = v;
        g.appendChild(b);
      });
      const value = () => (Array.isArray(obj[key]) ? obj[key].map(String) : []);
      const paint = () => {
        const v = value();
        g.querySelectorAll('button').forEach((b) => {
          const at = v.indexOf(b.dataset.value);
          b.classList.toggle('active', at > -1);
          b.setAttribute('aria-pressed', at > -1 ? 'true' : 'false');
          b.querySelector('b').textContent = at > -1 && v.length > 1 ? String(at + 1) : '';
        });
      };
      g.addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        const v = value();
        const at = v.indexOf(b.dataset.value);
        if (at > -1) v.splice(at, 1);
        else v.push(b.dataset.value);
        obj[key] = v;
        paint();
        scope.changed(key);
      });
      paint();
      return g;
    }

    c_posts({ f, obj, key, id, scope }) {
      // Haber / duyuru seçici: yazılar aranabilir pencereden seçilir, kimlikleri sıralı dizi olarak saklanır (be-posts.js).
      if (!window.BEPosts) return node('<div class="form-text text-danger">Haber seçici yüklenemedi.</div>');
      window.BEPosts.configure(this.cfg.posts || {});
      const w = window.BEPosts.field({
        obj, key,
        kindOf: () => obj[f.kind_field || 'kind'] || 'post',
        lang: () => this.cfg.language || '',
        onChange: () => scope.changed(key),
      });
      w.id = id;
      return w;
    }

    c_link({ f, obj, key, id, scope }) {
      const links = this.cfg.links || [];
      const w = node(`<div class="be-link">
          <div class="input-group">
            <span class="input-group-text"><i class="ti ti-link"></i></span>
            <input type="text" class="form-control" id="${id}" autocomplete="off" spellcheck="false">
            <button type="button" class="btn btn-outline-secondary" data-list title="Sayfa listesini aç"><i class="ti ti-list-search"></i></button>
            <a class="btn btn-outline-secondary" target="_blank" rel="noopener" title="Bağlantıyı yeni sekmede aç"><i class="ti ti-external-link"></i></a>
          </div>
          <div class="be-link-hint"></div>
        </div>`);
      const i = w.querySelector('input');
      const open = w.querySelector('a');
      const hint = w.querySelector('.be-link-hint');
      i.placeholder = f.placeholder || 'Sayfa seçin ya da adres yazın (/teklif-al, https://…)';
      i.value = obj[key] ?? '';
      const paint = () => {
        const v = String(obj[key] ?? '').trim();
        const m = links.find((l) => l.url === v);
        let h = '';
        if (!v) h = '';
        else if (m) h = `<i class="ti ti-circle-check text-success"></i> ${esc(m.group)} › ${esc(m.label)}`;
        else if (/^https?:\/\//.test(v)) h = '<i class="ti ti-world"></i> Dış bağlantı (yeni sekmede açılmaz, aynı sekmede gider)';
        else if (/^(tel:|mailto:)/.test(v)) h = '<i class="ti ti-phone"></i> Telefon / e-posta bağlantısı';
        else if (v.includes('#')) h = '<i class="ti ti-hash"></i> Sayfa içi bölüm bağlantısı';
        else h = '<i class="ti ti-alert-triangle text-warning"></i> Bu adres sitedeki sayfalar arasında yok — yazımını kontrol edin.';
        hint.innerHTML = h;
        hint.classList.toggle('is-warn', h.includes('text-warning'));
        open.href = v && v !== '#' ? v : '#';
        open.classList.toggle('disabled', !v);
      };
      const pick = (url) => { i.value = url; obj[key] = url; paint(); scope.changed(key); };
      i.addEventListener('focus', () => LinkMenu.open(i, links, pick, false));
      i.addEventListener('input', () => { obj[key] = i.value; paint(); scope.changed(key); LinkMenu.open(i, links, pick, true); });
      i.addEventListener('keydown', (e) => LinkMenu.key(e));
      i.addEventListener('blur', () => setTimeout(() => { if (LinkMenu.input === i) LinkMenu.close(); }, 150));
      w.querySelector('[data-list]').addEventListener('click', () => { i.focus(); LinkMenu.open(i, links, pick, false); });
      paint();
      return w;
    }

    c_icon({ obj, key, id, scope }) {
      const b = node(`<button type="button" class="be-icon-btn" id="${id}"><span class="be-icon-chip"></span><span class="be-icon-name"></span><span class="be-icon-change">Değiştir</span></button>`);
      const paint = () => {
        const v = obj[key] || '';
        b.querySelector('.be-icon-chip').innerHTML = v ? Icons.svg(v, 18) : '<i class="ti ti-icons"></i>';
        b.querySelector('.be-icon-name').textContent = v ? Icons.label(v) : 'İkon seçilmedi';
        b.classList.toggle('is-empty', !v);
      };
      b.addEventListener('click', () => IconPicker.open(obj[key], (name) => { obj[key] = name; paint(); scope.changed(key); }));
      paint();
      return b;
    }

    c_image(args) { return window.BEMedia ? window.BEMedia.imageField(args) : this.mediaControl('image', args); }
    c_video(args) { return this.mediaControl('video', args); }
    c_file(args) { return this.mediaControl('file', args); }
    c_audio(args) { return this.mediaControl('audio', args); }

    // Video, ses ve PDF alanları: kütüphaneden seç, yükle (sürükle-bırak dahil) ya da adres gir.
    mediaControl(kind, { f, obj, key, id, scope }) {
      const K = window.BEMedia.KINDS[kind];
      const empty = { video: 'Video sürükleyip bırakın (MP4/WebM)', audio: 'Ses dosyası sürükleyip bırakın (MP3)', file: 'PDF sürükleyip bırakın' }[kind];
      const w = node(`<div class="be-media be-media-${kind}">
          <div class="be-media-preview"></div>
          <div class="be-media-body">
            <div class="be-media-name"></div>
            <div class="be-media-actions">
              <button type="button" class="btn btn-sm btn-label-primary" data-act="library"><i class="ti ti-photo me-1"></i>Kütüphane</button>
              <button type="button" class="btn btn-sm btn-outline-primary" data-act="upload"><i class="ti ti-upload me-1"></i>Yükle</button>
              <button type="button" class="btn btn-sm btn-icon btn-label-secondary" data-act="url" title="Adresi elle gir"><i class="ti ti-link"></i></button>
              <button type="button" class="btn btn-sm btn-icon btn-label-danger" data-act="clear" title="Kaldır"><i class="ti ti-trash"></i></button>
            </div>
            <input type="text" class="form-control form-control-sm mt-2" id="${id}" hidden spellcheck="false" placeholder="/storage/... veya https://...">
            <div class="be-progress" hidden><span></span></div>
          </div>
          <input type="file" hidden accept="${K.accept}">
        </div>`);
      const preview = w.querySelector('.be-media-preview');
      const nameEl = w.querySelector('.be-media-name');
      const urlInput = w.querySelector('input[type="text"]');
      const fileInput = w.querySelector('input[type="file"]');
      const progress = w.querySelector('.be-progress');
      let info = null;

      const paint = () => {
        const v = String(obj[key] ?? '').trim();
        const url = mediaUrl(v);
        w.classList.toggle('is-empty', !v);
        if (!v) {
          preview.innerHTML = `<div class="be-media-empty"><i class="ti ${kind === 'video' ? 'ti-movie' : kind === 'audio' ? 'ti-music' : 'ti-file-upload'}"></i><span>${empty}</span></div>`;
        } else if (kind === 'video') {
          preview.innerHTML = `<video src="${esc(url)}" muted loop playsinline preload="metadata"></video><span class="be-media-play"><i class="ti ti-player-play-filled"></i></span>`;
        } else if (kind === 'audio') {
          preview.innerHTML = `<audio src="${esc(url)}" controls preload="none" style="width:100%"></audio>`;
        } else {
          const ext = (fileName(v).split('.').pop() || '').toUpperCase();
          preview.innerHTML = `<div class="be-media-file"><i class="ti ti-file-text"></i><span>${esc(ext)}</span></div>`;
        }
        const size = info && info.size ? ` <span class="text-muted">· ${esc(window.BEMedia.fmtSize(info.size))}</span>` : '';
        nameEl.innerHTML = v ? `<a href="${esc(url)}" target="_blank" rel="noopener" title="${esc(v)}">${esc(fileName(v))}</a>${size}` : `<span class="text-muted">${kind === 'video' ? 'Video seçilmedi' : kind === 'audio' ? 'Ses dosyası seçilmedi' : 'Dosya seçilmedi'}</span>`;
        w.querySelector('[data-act="clear"]').hidden = !v;
        if (urlInput !== document.activeElement) urlInput.value = v;
      };
      const set = (v, picked) => {
        obj[key] = v;
        info = picked || null;
        paint();
        scope.changed(key);
        if (v && !picked) window.BEMedia.lookup(v).then((m) => { if (m && String(obj[key] ?? '').trim() === v) { info = m; paint(); } });
      };
      const doUpload = (file) => {
        if (!file) return;
        const ok = K.test(file) || (kind === 'file' && file.type.startsWith('image/'));
        if (!ok) { Toast.show('Bu alana bu dosya türü yüklenemez.', null, 'error'); return; }
        progress.hidden = false;
        w.classList.add('is-busy');
        const bar = progress.querySelector('span');
        bar.style.width = '4%';
        window.BEMedia.upload(file, (p) => (bar.style.width = Math.max(4, p * 100) + '%'))
          .then((d) => set(d.url, d))
          .catch((err) => Toast.show(err.message, null, 'error'))
          .finally(() => { progress.hidden = true; w.classList.remove('is-busy'); });
      };

      w.addEventListener('click', (e) => {
        const act = e.target.closest('[data-act]');
        if (!act) {
          if (e.target.closest('.be-media-preview') && !obj[key]) fileInput.click();
          return;
        }
        if (act.dataset.act === 'upload') fileInput.click();
        if (act.dataset.act === 'clear') set('');
        if (act.dataset.act === 'url') { urlInput.hidden = !urlInput.hidden; if (!urlInput.hidden) urlInput.focus(); }
        if (act.dataset.act === 'library') window.BEMedia.openPicker({ kind, current: obj[key], onPick: ([item]) => item && set(item.url, item) });
      });
      fileInput.addEventListener('change', () => { doUpload(fileInput.files[0]); fileInput.value = ''; });
      urlInput.addEventListener('input', debounce(() => set(urlInput.value.trim()), 400));
      ['dragenter', 'dragover'].forEach((ev) => w.addEventListener(ev, (e) => {
        if (!e.dataTransfer || ![...e.dataTransfer.types].includes('Files')) return;
        e.preventDefault();
        w.classList.add('is-drag');
      }));
      ['dragleave', 'drop'].forEach((ev) => w.addEventListener(ev, () => w.classList.remove('is-drag')));
      w.addEventListener('drop', (e) => {
        if (!e.dataTransfer || !e.dataTransfer.files.length) return;
        e.preventDefault();
        doUpload(e.dataTransfer.files[0]);
      });
      if (kind === 'video') {
        preview.addEventListener('mouseenter', () => { const v = preview.querySelector('video'); v && v.play().catch(() => {}); });
        preview.addEventListener('mouseleave', () => { const v = preview.querySelector('video'); v && v.pause(); });
      }
      paint();
      if (obj[key]) window.BEMedia.lookup(String(obj[key]).trim()).then((m) => { if (m) { info = m; paint(); } });
      return w;
    }

    c_list({ f, obj, key, scope }) {
      if (!Array.isArray(obj[key])) obj[key] = [];
      const arr = obj[key];
      const w = node(`<div class="be-list">
          <div class="be-list-rows"></div>
          <div class="be-list-foot"><button type="button" class="btn btn-sm btn-label-primary" data-add><i class="ti ti-plus me-1"></i>${esc(f.add_label || 'Satır ekle')}</button><span class="be-hint">Enter: yeni satır · Çok satırlı metni yapıştırabilirsiniz</span></div>
        </div>`);
      const rows = w.querySelector('.be-list-rows');
      const row = (value) => {
        const r = node('<div class="be-list-row"><span class="be-row-handle" title="Sürükleyerek sırala"><i class="ti ti-grip-vertical"></i></span><input type="text" class="form-control form-control-sm"><button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-del title="Sil"><i class="ti ti-x"></i></button></div>');
        r.querySelector('input').value = value ?? '';
        if (f.placeholder) r.querySelector('input').placeholder = f.placeholder;
        return r;
      };
      const idx = (r) => [...rows.children].indexOf(r);
      const insert = (i, value, focus) => {
        arr.splice(i, 0, value);
        const r = row(value);
        rows.insertBefore(r, rows.children[i] || null);
        if (focus) r.querySelector('input').focus();
        scope.changed(key);
      };
      arr.forEach((v) => rows.appendChild(row(v)));
      rows.addEventListener('input', (e) => { const r = e.target.closest('.be-list-row'); arr[idx(r)] = e.target.value; scope.changed(key); });
      rows.addEventListener('keydown', (e) => {
        const r = e.target.closest('.be-list-row');
        if (!r || e.target.tagName !== 'INPUT') return;
        const i = idx(r);
        if (e.key === 'Enter') {
          e.preventDefault();
          insert(i + 1, '', true);
        } else if (e.key === 'Backspace' && e.target.value === '' && arr.length > 0) {
          e.preventDefault();
          arr.splice(i, 1);
          r.remove();
          const prev = rows.children[Math.max(0, i - 1)];
          prev && prev.querySelector('input').focus();
          scope.changed(key);
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          const to = rows.children[i + (e.key === 'ArrowDown' ? 1 : -1)];
          if (to) { e.preventDefault(); to.querySelector('input').focus(); }
        }
      });
      rows.addEventListener('paste', (e) => {
        const text = (e.clipboardData && e.clipboardData.getData('text')) || '';
        if (!/\r?\n/.test(text.trim())) return;
        e.preventDefault();
        const lines = text.split(/\r?\n/).map((s) => s.replace(/^[-•*\d.)\s]+/, '').trim()).filter(Boolean);
        const r = e.target.closest('.be-list-row');
        let i = idx(r);
        if (e.target.value.trim() === '') { arr[i] = lines.shift(); e.target.value = arr[i]; }
        lines.forEach((l) => insert(++i, l, false));
        scope.changed(key);
      });
      rows.addEventListener('click', (e) => {
        const b = e.target.closest('[data-del]');
        if (!b) return;
        const r = b.closest('.be-list-row');
        arr.splice(idx(r), 1);
        r.remove();
        scope.changed(key);
      });
      w.querySelector('[data-add]').addEventListener('click', () => insert(arr.length, '', true));
      if (window.Sortable) {
        window.Sortable.create(rows, {
          handle: '.be-row-handle', animation: 150, ghostClass: 'be-ghost',
          onEnd: (e) => { if (e.oldIndex === e.newIndex) return; const [m] = arr.splice(e.oldIndex, 1); arr.splice(e.newIndex, 0, m); scope.changed(key); },
        });
      }
      return w;
    }

    /**
     * Tablo: ilk satır sütun başlıkları, ilk sütun satır başlıkları. Hücredeki düğme biçimi (kalın, var, yok…) ve bağlantıyı açar.
     * Excel / E-Tablolar'dan kopyalanan hücreler yapıştırılınca tabloya dağılır.
     * Değer: {columns: [{text, url}], rows: [{cells: [{text, style, url}]}]}
     */
    c_table({ obj, key, scope }) {
      const STYLES = { '': 'Düz yazı', bold: 'Kalın', yes: 'Var (yeşil onay)', no: 'Yok (soluk)', number: 'Büyük rakam + birim' };
      const cell = () => ({ text: '', style: '', url: '' });
      let t = obj[key];
      if (!t || typeof t !== 'object' || Array.isArray(t)) t = obj[key] = { columns: [], rows: [] };
      if (!Array.isArray(t.columns) || !t.columns.length) t.columns = [{ text: '', url: '' }, { text: '', url: '' }];
      if (!Array.isArray(t.rows)) t.rows = [];
      // Her satırda sütun sayısı kadar hücre bulunur.
      const fit = () => t.rows.forEach((r) => {
        if (!Array.isArray(r.cells)) r.cells = [];
        while (r.cells.length < t.columns.length) r.cells.push(cell());
        r.cells.length = t.columns.length;
      });
      const w = node(`<div class="be-table">
          <div class="be-table-scroll"><table><thead></thead><tbody></tbody></table></div>
          <div class="be-table-detail" hidden></div>
          <div class="be-list-foot">
            <button type="button" class="btn btn-sm btn-label-primary" data-add-row><i class="ti ti-row-insert-bottom me-1"></i>Satır ekle</button>
            <button type="button" class="btn btn-sm btn-label-primary" data-add-col><i class="ti ti-column-insert-right me-1"></i>Sütun ekle</button>
            <span class="be-hint">Excel'den kopyaladığınız hücreleri yapıştırabilirsiniz</span>
          </div>
        </div>`);
      const thead = w.querySelector('thead');
      const tbody = w.querySelector('tbody');
      const detail = w.querySelector('.be-table-detail');
      const at = (r, c) => (r < 0 ? t.columns[c] : t.rows[r].cells[c]);
      const changed = () => scope.changed(key);
      const tool = (act, icon, title, off) => `<button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="${act}" title="${title}" aria-label="${title}"${off ? ' disabled' : ''}><i class="ti ${icon}"></i></button>`;
      const field = (r, c) => {
        const v = at(r, c);
        const name = `${r < 0 ? 'Başlık' : `${r + 1}. satır`}, ${c + 1}. sütun`;
        return `<div class="be-cell${v.style ? ' is-' + esc(v.style) : ''}${v.url ? ' has-url' : ''}" data-r="${r}" data-c="${c}"><input type="text" class="form-control form-control-sm" value="${esc(v.text ?? '')}" aria-label="${name}">${tool('cell', v.url ? 'ti-link' : 'ti-dots-vertical', 'Biçim ve bağlantı')}</div>`;
      };
      const paint = () => {
        fit();
        detail.hidden = true;
        const cols = t.columns.length;
        thead.innerHTML = `<tr>${t.columns.map((_, c) => `<th>${field(-1, c)}<div class="be-table-tools" data-c="${c}">${c ? tool('col-left', 'ti-chevron-left', 'Sütunu sola taşı', c === 1) + tool('col-right', 'ti-chevron-right', 'Sütunu sağa taşı', c === cols - 1) + tool('col-del', 'ti-trash', 'Sütunu sil', cols <= 2) : ''}</div></th>`).join('')}<th></th></tr>`;
        tbody.innerHTML = t.rows.map((row, r) => `<tr>${row.cells.map((_, c) => `<td>${field(r, c)}</td>`).join('')}<td><div class="be-table-tools" data-r="${r}">${tool('row-up', 'ti-chevron-up', 'Satırı yukarı taşı', r === 0)}${tool('row-down', 'ti-chevron-down', 'Satırı aşağı taşı', r === t.rows.length - 1)}${tool('row-del', 'ti-trash', 'Satırı sil')}</div></td></tr>`).join('');
      };
      const focus = (r, c) => { const i = w.querySelector(`.be-cell[data-r="${r}"][data-c="${c}"] input`); if (i) i.focus(); };
      const openDetail = (r, c) => {
        const v = at(r, c);
        detail.innerHTML = '';
        detail.hidden = false;
        detail.appendChild(node(`<div class="be-table-detail-head"><strong>${esc(v.text || 'Boş hücre')}</strong><button type="button" class="btn-close" aria-label="Kapat" data-close></button></div>`));
        const row = node('<div class="row g-3"></div>');
        const inner = { changed: () => {
          const el = w.querySelector(`.be-cell[data-r="${r}"][data-c="${c}"]`);
          if (el) {
            el.className = `be-cell${v.style ? ' is-' + v.style : ''}${v.url ? ' has-url' : ''}`;
            el.querySelector('i').className = `ti ${v.url ? 'ti-link' : 'ti-dots-vertical'}`;
          }
          changed();
        } };
        if (r >= 0 && c > 0) row.appendChild(this.renderField('style', { type: 'select', label: 'Biçim', options: STYLES, width: 'half' }, v, inner));
        row.appendChild(this.renderField('url', { type: 'link', label: 'Bağlantı (isteğe bağlı)', width: 'half' }, v, inner));
        detail.appendChild(row);
      };
      const move = (list, i, j) => { const [x] = list.splice(i, 1); list.splice(j, 0, x); };

      w.addEventListener('input', (e) => {
        const c = e.target.closest('.be-cell');
        if (!c) return;
        at(+c.dataset.r, +c.dataset.c).text = e.target.value;
        changed();
      });
      w.addEventListener('keydown', (e) => {
        const c = e.target.closest('.be-cell');
        if (!c || e.target.tagName !== 'INPUT' || e.key !== 'Enter') return;
        e.preventDefault();
        const r = +c.dataset.r + 1;
        if (r >= t.rows.length) { t.rows.push({ cells: [] }); paint(); changed(); }
        focus(r, +c.dataset.c);
      });
      w.addEventListener('paste', (e) => {
        const c = e.target.closest('.be-cell');
        const text = (e.clipboardData && e.clipboardData.getData('text')) || '';
        if (!c || !/[\t\n]/.test(text.replace(/\r?\n$/, ''))) return;
        e.preventDefault();
        const grid = text.replace(/\r/g, '').replace(/\n$/, '').split('\n').map((l) => l.split('\t'));
        const r0 = +c.dataset.r;
        const c0 = +c.dataset.c;
        grid.forEach((line, i) => {
          if (r0 + i >= t.rows.length) t.rows.push({ cells: [] });
          line.forEach((v, j) => {
            if (c0 + j >= t.columns.length) t.columns.push({ text: '', url: '' });
            fit();
            at(r0 + i, c0 + j).text = v.trim();
          });
        });
        paint();
        changed();
      });
      w.addEventListener('click', (e) => {
        if (e.target.closest('[data-close]')) { detail.hidden = true; return; }
        const b = e.target.closest('[data-act]');
        if (!b) return;
        const act = b.dataset.act;
        if (act === 'cell') { const c = b.closest('.be-cell'); openDetail(+c.dataset.r, +c.dataset.c); return; }
        const host = b.closest('.be-table-tools');
        if (act.startsWith('row')) {
          const r = +host.dataset.r;
          if (act === 'row-del') t.rows.splice(r, 1);
          else move(t.rows, r, r + (act === 'row-up' ? -1 : 1));
        } else {
          const c = +host.dataset.c;
          [t.columns, ...t.rows.map((x) => x.cells)].forEach((list) => {
            if (act === 'col-del') list.splice(c, 1);
            else move(list, c, c + (act === 'col-left' ? -1 : 1));
          });
        }
        paint();
        changed();
      });
      w.querySelector('[data-add-row]').addEventListener('click', () => { t.rows.push({ cells: [] }); paint(); changed(); focus(t.rows.length - 1, 0); });
      w.querySelector('[data-add-col]').addEventListener('click', () => { t.columns.push({ text: '', url: '' }); paint(); changed(); focus(-1, t.columns.length - 1); });
      paint();
      return w;
    }

    c_repeater({ f, obj, key, scope }) {
      if (!Array.isArray(obj[key])) obj[key] = [];
      const arr = obj[key];
      const self = this;
      const w = node(`<div class="be-repeater">
          <div class="be-items"></div>
          <div class="be-repeater-foot">
            ${f.bulk ? `<button type="button" class="btn btn-sm btn-primary" data-bulk><i class="ti ti-photo-up me-1"></i>${esc(f.bulk_label || 'Toplu yükle')}</button>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bulk-lib><i class="ti ti-photo me-1"></i>Kütüphaneden ekle</button>` : ''}
            <button type="button" class="btn btn-sm btn-label-primary" data-add><i class="ti ti-plus me-1"></i>${esc(f.add_label || 'Öğe ekle')}</button>
            <span class="be-hint" data-count></span>
            <button type="button" class="btn btn-sm btn-text-secondary ms-auto" data-toggle-all>Tümünü aç</button>
          </div>
        </div>`);
      const itemsEl = w.querySelector('.be-items');
      // Düğmeler / sayaç bu listenin alt çubuğundan alınır (öğelerin içindeki iç içe listelerinkinden değil).
      const foot = w.querySelector('.be-repeater-foot');
      const items = [];
      const iconKey = Object.keys(f.fields || {}).find((k) => f.fields[k].type === 'icon');
      const titleOf = (item, i) => plain(item[f.item_label]) || plain(item[f.item_fallback]) || `${f.item_name || 'Öğe'} ${i + 1}`;
      const thumbOf = (item, onReady) => {
        const isVideo = item.media_type === 'video' || item.type === 'video';
        if (f.thumb && item[f.thumb]) {
          // Küçük resim kütüphaneden gelir (özgün dosyayı indirmeden); henüz bilinmiyorsa kısa süre yer tutucu görünür.
          const src = window.BEMedia ? window.BEMedia.thumb(item[f.thumb], onReady) : mediaUrl(item[f.thumb]);
          return src ? `<img src="${esc(src)}" alt="" loading="lazy">` + (isVideo ? '<span class="be-thumb-play"><i class="ti ti-player-play-filled"></i></span>' : '') : '<i class="ti ti-photo"></i>';
        }
        const yt = isVideo && String(item.video_url || '').match(/(?:v=|youtu\.be\/|embed\/|shorts\/)([A-Za-z0-9_-]{11})/);
        if (yt) return `<img src="https://i.ytimg.com/vi/${yt[1]}/default.jpg" alt="" loading="lazy"><span class="be-thumb-play"><i class="ti ti-player-play-filled"></i></span>`;
        if (isVideo && (item.video || item.video_url)) return '<i class="ti ti-movie"></i>';
        if (iconKey && item[iconKey]) return Icons.svg(item[iconKey], 16);
        return '';
      };

      const paintAll = () => {
        items.forEach((r) => r.paintHead());
        foot.querySelector('[data-count]').textContent = arr.length ? `${arr.length} öğe${f.max ? ' / en fazla ' + f.max : ''}` : 'Henüz öğe yok';
        foot.querySelector('[data-add]').disabled = !!(f.max && arr.length >= f.max);
        foot.querySelector('[data-toggle-all]').hidden = arr.length < 2 || !!f.inline;
        foot.querySelector('[data-toggle-all]').textContent = items.every((r) => r.el.classList.contains('open')) ? 'Tümünü kapat' : 'Tümünü aç';
        items.forEach((r) => (r.el.querySelector('[data-act="del"]').disabled = !!(f.min && arr.length <= f.min)));
      };

      const makeItem = (item, open) => {
        if (f.inline) return makeInline(item);
        const el = node(`<div class="be-item">
            <div class="be-item-head">
              <span class="be-item-handle" title="Sürükleyerek sırala"><i class="ti ti-grip-vertical"></i></span>
              <span class="be-item-no"></span>
              <span class="be-item-thumb"></span>
              <span class="be-item-title"></span>
              <span class="be-item-badge" hidden></span>
              <span class="be-item-actions">
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="dup" title="Çoğalt"><i class="ti ti-copy"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-text-danger" data-act="del" title="Sil"><i class="ti ti-trash"></i></button>
                <span class="be-chevron"><i class="ti ti-chevron-down"></i></span>
              </span>
            </div>
            <div class="be-item-body"></div>
          </div>`);
        const body = el.querySelector('.be-item-body');
        const rec = { data: item, el, built: false };
        rec.paintHead = () => {
          const i = items.indexOf(rec);
          el.querySelector('.be-item-no').textContent = i + 1;
          el.querySelector('.be-item-title').textContent = titleOf(item, i);
          const t = thumbOf(item, () => rec.paintHead());
          const th = el.querySelector('.be-item-thumb');
          th.innerHTML = t;
          th.hidden = !t;
          // item_badge: öğe başlığının yanında kısa etiket (ör. galeride albüm adı)
          const badge = el.querySelector('.be-item-badge');
          // Rozet bir seçim alanıysa (ör. sütun türü) ham değer yerine seçeneğin etiketi gösterilir.
          const badgeOpts = f.item_badge && f.fields && f.fields[f.item_badge] && f.fields[f.item_badge].options;
          const bv = f.item_badge ? (badgeOpts && !Array.isArray(badgeOpts) && badgeOpts[item[f.item_badge]] ? plain(badgeOpts[item[f.item_badge]]) : plain(item[f.item_badge])) : '';
          badge.textContent = bv;
          badge.hidden = !bv;
        };
        const paintSoon = debounce(() => { rec.paintHead(); }, 120);
        rec.build = () => {
          if (rec.built) return;
          rec.built = true;
          let refresh = null;
          const sub = { changed: (k) => { refresh && refresh(); paintSoon(); scope.changed(key); }, siblings: () => arr };
          refresh = self.renderFields(body, f.fields, item, sub, { tabs: false });
        };
        rec.toggle = (open) => {
          open = open ?? !el.classList.contains('open');
          if (open) rec.build();
          el.classList.toggle('open', open);
          if (open) self.activate(body);
          paintAll();
        };
        el.querySelector('.be-item-head').addEventListener('click', (e) => {
          const act = e.target.closest('[data-act]');
          if (act) {
            e.stopPropagation();
            if (act.dataset.act === 'dup') duplicate(rec);
            if (act.dataset.act === 'del') remove(rec);
            return;
          }
          if (e.target.closest('.be-item-handle')) return;
          rec.toggle();
        });
        if (open) { rec.build(); el.classList.add('open'); }
        return rec;
      };

      // Satır içi öğe (ör. bağlantı: metin + link): alanlar her zaman açık, tek satırda.
      const makeInline = (item) => {
        const el = node(`<div class="be-item be-item-inline open">
            <span class="be-item-handle" title="Sürükleyerek sırala"><i class="ti ti-grip-vertical"></i></span>
            <div class="be-item-body"></div>
            <span class="be-item-actions">
              <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="dup" title="Çoğalt"><i class="ti ti-copy"></i></button>
              <button type="button" class="btn btn-sm btn-icon btn-text-danger" data-act="del" title="Sil"><i class="ti ti-trash"></i></button>
            </span>
          </div>`);
        const rec = { data: item, el, built: true, paintHead: () => {}, toggle: () => {} };
        self.renderFields(el.querySelector('.be-item-body'), f.fields, item, { changed: () => scope.changed(key), siblings: () => arr }, { tabs: false });
        el.querySelector('.be-item-actions').addEventListener('click', (e) => {
          const act = e.target.closest('[data-act]');
          if (act && act.dataset.act === 'dup') duplicate(rec);
          if (act && act.dataset.act === 'del') remove(rec);
        });
        return rec;
      };

      const place = (rec, i) => {
        items.splice(i, 0, rec);
        itemsEl.insertBefore(rec.el, itemsEl.children[i] || null);
      };
      const reveal = (rec) => {
        self.activate(rec.el);
        rec.el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        const first = rec.el.querySelector('.be-item-body input:not([type=file]):not([hidden]), .be-item-body textarea');
        first && first.focus({ preventScroll: true });
        rec.el.classList.add('be-flash');
        setTimeout(() => rec.el.classList.remove('be-flash'), 1200);
      };
      const add = () => {
        const item = self.defaultsFor(f.fields);
        arr.push(item);
        const rec = makeItem(item, true);
        place(rec, items.length);
        paintAll();
        scope.changed(key);
        reveal(rec);
      };
      const duplicate = (rec) => {
        if (f.max && arr.length >= f.max) return;
        self.flushRich();
        const i = items.indexOf(rec);
        const copy = clone(rec.data);
        arr.splice(i + 1, 0, copy);
        const r = makeItem(copy, true);
        place(r, i + 1);
        paintAll();
        scope.changed(key);
        reveal(r);
      };
      const remove = (rec) => {
        if (f.min && arr.length <= f.min) { Toast.show(`En az ${f.min} öğe olmalı.`, null, 'error'); return; }
        const i = items.indexOf(rec);
        const title = titleOf(rec.data, i);
        self.destroyRich(rec.el);
        arr.splice(i, 1);
        items.splice(i, 1);
        rec.el.remove();
        paintAll();
        scope.changed(key);
        Toast.show(`"${title}" silindi.`, {
          label: 'Geri al',
          run: () => {
            const at = Math.min(i, arr.length);
            arr.splice(at, 0, rec.data);
            const r = makeItem(rec.data, true);
            place(r, at);
            paintAll();
            scope.changed(key);
            reveal(r);
          },
        });
      };

      const startOpen = arr.length === 1;
      arr.forEach((item) => {
        if (!item || typeof item !== 'object') return;
        const rec = makeItem(item, startOpen);
        items.push(rec);
        itemsEl.appendChild(rec.el);
      });
      foot.querySelector('[data-add]').addEventListener('click', add);

      if (f.bulk) {
        const picker = node('<input type="file" accept="image/*" multiple hidden>');
        w.appendChild(picker);
        const drop = node(`<div class="be-bulk-drop"><i class="ti ti-cloud-upload"></i><strong>Fotoğrafları buraya sürükleyin</strong><span>ya da "${esc(f.bulk_label || 'Toplu yükle')}" düğmesiyle birden çok dosya seçin. Her fotoğraf bir öğe olur.</span></div>`);
        w.insertBefore(drop, foot);
        const bulkUpload = async (files) => {
          files = [...files].filter((file) => file.type.startsWith('image/'));
          if (!files.length) { Toast.show('Yalnızca görsel dosyaları toplu yüklenebilir.', null, 'error'); return; }
          if (f.max && arr.length + files.length > f.max) files = files.slice(0, Math.max(0, f.max - arr.length));
          // Önce tüm öğeler eklenir (yükleniyor durumunda), sonra dosyalar sırayla yüklenir.
          const queue = files.map((file) => {
            const item = self.defaultsFor(f.fields);
            arr.push(item);
            const rec = makeItem(item, false);
            place(rec, items.length);
            rec.el.classList.add('is-uploading');
            rec.el.querySelector('.be-item-title').textContent = file.name + ' — yükleniyor…';
            return { file, item, rec };
          });
          paintAll();
          scope.changed(key);
          let done = 0;
          let failed = 0;
          for (const job of queue) {
            try {
              const res = await upload(self.cfg.uploadUrl, job.file, () => {});
              job.item[f.bulk] = res.id;
              window.BEMedia.remember(res);
              done++;
            } catch (err) {
              failed++;
              const i = items.indexOf(job.rec);
              if (i >= 0) { arr.splice(i, 1); items.splice(i, 1); job.rec.el.remove(); }
            }
            job.rec.el.classList.remove('is-uploading');
            job.rec.paintHead();
            paintAll();
            scope.changed(key);
            foot.querySelector('[data-count]').textContent = `${done + failed} / ${queue.length} dosya işlendi…`;
          }
          paintAll();
          Toast.show(failed ? `${done} fotoğraf eklendi, ${failed} dosya yüklenemedi.` : `${done} fotoğraf eklendi. Başlık ve albüm için öğelere tıklayın.`, null, failed ? 'error' : null);
        };
        foot.querySelector('[data-bulk]').addEventListener('click', () => picker.click());
        foot.querySelector('[data-bulk-lib]').addEventListener('click', () => window.BEMedia.openPicker({
          kind: 'image',
          multiple: true,
          onPick: (picked) => {
            let list = picked;
            if (f.max && arr.length + list.length > f.max) list = list.slice(0, Math.max(0, f.max - arr.length));
            list.forEach((m) => {
              const item = self.defaultsFor(f.fields);
              item[f.bulk] = m.id;
              arr.push(item);
              place(makeItem(item, false), items.length);
            });
            paintAll();
            scope.changed(key);
            Toast.show(`${list.length} fotoğraf eklendi. Başlık ve albüm için öğelere tıklayın.`);
          },
        }));
        picker.addEventListener('change', () => { bulkUpload(picker.files); picker.value = ''; });
        ['dragenter', 'dragover'].forEach((ev) => w.addEventListener(ev, (e) => {
          if (!e.dataTransfer || ![...e.dataTransfer.types].includes('Files') || e.target.closest('.be-media')) return;
          e.preventDefault();
          w.classList.add('is-drag');
        }));
        ['dragleave', 'drop'].forEach((ev) => w.addEventListener(ev, (e) => { if (ev === 'drop' || !w.contains(e.relatedTarget)) w.classList.remove('is-drag'); }));
        w.addEventListener('drop', (e) => {
          if (!e.dataTransfer || !e.dataTransfer.files.length || e.target.closest('.be-media')) return;
          e.preventDefault();
          bulkUpload(e.dataTransfer.files);
        });
      }
      foot.querySelector('[data-toggle-all]').addEventListener('click', () => {
        const open = !items.every((r) => r.el.classList.contains('open'));
        items.forEach((r) => r.toggle(open));
      });
      if (window.Sortable) {
        window.Sortable.create(itemsEl, {
          handle: '.be-item-handle', animation: 150, ghostClass: 'be-ghost',
          onEnd: (e) => {
            if (e.oldIndex === e.newIndex) return;
            const [d] = arr.splice(e.oldIndex, 1); arr.splice(e.newIndex, 0, d);
            const [r] = items.splice(e.oldIndex, 1); items.splice(e.newIndex, 0, r);
            paintAll();
            scope.changed(key);
          },
        });
      }
      paintAll();
      return w;
    }

    /**
     * İç içe blok listesi (alan tipi "blocks": akordeon / sekme başlığının içeriği). Sayfadaki bölüm kartlarının küçük bir
     * karşılığı: "Bölüm ekle" penceresi (yalnızca f.allow tipleri), sırala, gizle, çoğalt, sil; alanlar aynı renderFields ile çizilir.
     */
    c_blocks({ f, obj, key, scope }) {
      if (!Array.isArray(obj[key])) obj[key] = [];
      const arr = obj[key];
      const allow = (f.allow || Object.keys(this.types)).filter((t) => this.types[t]);
      const seen = (this._nestedIds = this._nestedIds || new Set());
      const w = node(`<div class="be-nested">
          <div class="be-nested-list"></div>
          <div class="be-nested-empty" hidden><i class="ti ti-layout-rows"></i> Bu başlıkta henüz içerik yok. Metin, galeri, görsel + metin, dergi rafı… ekleyin.</div>
          <div class="be-nested-foot">
            <button type="button" class="btn btn-sm btn-primary" data-nested-add><i class="ti ti-plus me-1"></i>Bölüm ekle</button>
            <span class="be-hint" data-nested-count></span>
          </div>
        </div>`);
      const listEl = w.querySelector('.be-nested-list');
      const cards = [];
      const notify = () => { paint(); scope.changed(key); };

      const paint = () => {
        const n = arr.length;
        w.querySelector('.be-nested-empty').hidden = n > 0;
        w.querySelector('[data-nested-count]').textContent = n ? `${n} bölüm` : '';
        cards.forEach((c, i) => {
          c.el.querySelector('[data-act="up"]').disabled = i === 0;
          c.el.querySelector('[data-act="down"]').disabled = i === cards.length - 1;
        });
      };

      const makeCard = (block, open) => {
        const def = this.types[block.type];
        const el = node(`<div class="be-nblock">
            <div class="be-nblock-head">
              <span class="be-nblock-handle" title="Sürükleyerek sırala"><i class="ti ti-grip-vertical"></i></span>
              <span class="be-block-icon"><i class="${esc(def.icon)}"></i></span>
              <div class="be-block-titles">
                <div class="be-block-name">${esc(def.name)}<span class="be-badge be-badge-hidden"><i class="ti ti-eye-off"></i> Sitede gizli</span></div>
                <div class="be-block-summary"></div>
              </div>
              <div class="be-block-actions">
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="hide" title="Sitede gizle / göster"><i class="ti ti-eye"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="up" title="Yukarı taşı"><i class="ti ti-arrow-up"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="down" title="Aşağı taşı"><i class="ti ti-arrow-down"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="dup" title="Çoğalt"><i class="ti ti-copy"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-text-danger" data-act="del" title="Sil"><i class="ti ti-trash"></i></button>
                <span class="be-chevron"><i class="ti ti-chevron-down"></i></span>
              </div>
            </div>
            <div class="be-nblock-body"></div>
          </div>`);
        const card = { block, el, body: el.querySelector('.be-nblock-body'), built: false };
        card.paintHead = () => {
          el.querySelector('.be-block-summary').textContent = this.summaryOf(block);
          el.classList.toggle('is-hidden', !!block.hidden);
          el.querySelector('[data-act="hide"]').innerHTML = `<i class="ti ${block.hidden ? 'ti-eye-off' : 'ti-eye'}"></i>`;
        };
        const paintSoon = debounce(card.paintHead, 150);
        card.toggle = (open) => {
          open = open ?? !el.classList.contains('open');
          if (open && !card.built) {
            card.built = true;
            let refresh = null;
            refresh = this.renderFields(card.body, def.fields, block.data, { changed: () => { refresh && refresh(); paintSoon(); scope.changed(key); } });
          }
          el.classList.toggle('open', open);
          if (open) this.activate(card.body);
        };
        el.querySelector('.be-nblock-head').addEventListener('click', (e) => {
          const act = e.target.closest('[data-act]');
          if (!act) { if (!e.target.closest('.be-nblock-handle')) card.toggle(); return; }
          e.stopPropagation();
          const i = cards.indexOf(card);
          if (act.dataset.act === 'hide') { block.hidden = !block.hidden; card.paintHead(); notify(); }
          if (act.dataset.act === 'up' || act.dataset.act === 'down') move(i, i + (act.dataset.act === 'up' ? -1 : 1));
          if (act.dataset.act === 'dup') {
            this.flushRich();
            insert({ id: uid(), type: block.type, data: clone(block.data), hidden: !!block.hidden }, i + 1);
          }
          if (act.dataset.act === 'del') {
            this.destroyRich(el);
            arr.splice(i, 1);
            cards.splice(i, 1);
            el.remove();
            notify();
            Toast.show(`"${def.name}" bölümü silindi.`, { label: 'Geri al', run: () => insert(block, Math.min(i, arr.length)) });
          }
        });
        card.paintHead();
        if (open) card.toggle(true);
        return card;
      };

      const place = (card, at) => {
        cards.splice(at, 0, card);
        listEl.insertBefore(card.el, listEl.children[at] || null);
      };
      const insert = (block, at) => {
        arr.splice(at, 0, block);
        const card = makeCard(block, true);
        place(card, at);
        notify();
        card.el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        card.el.classList.add('be-flash');
        setTimeout(() => card.el.classList.remove('be-flash'), 1200);
      };
      const move = (i, j) => {
        if (j < 0 || j >= arr.length) return;
        const [b] = arr.splice(i, 1); arr.splice(j, 0, b);
        const [c] = cards.splice(i, 1); cards.splice(j, 0, c);
        listEl.insertBefore(c.el, listEl.children[j + (j > i ? 1 : 0)] || null);
        notify();
      };

      // Bilinmeyen tipteki bloklar listede kalır (kaydedilir) ama editörde gösterilmez.
      arr.forEach((block) => {
        if (!block || typeof block !== 'object' || !this.types[block.type]) return;
        if (!block.data || typeof block.data !== 'object' || Array.isArray(block.data)) block.data = {};
        // Çoğaltılmış başlıklardan gelen aynı kimlik yenilenir.
        if (!block.id || seen.has(block.id)) block.id = uid();
        seen.add(block.id);
        const card = makeCard(block, false);
        cards.push(card);
        listEl.appendChild(card.el);
      });
      w.querySelector('[data-nested-add]').addEventListener('click', () => this.openAdd(null, {
        allow,
        title: 'Başlığın içeriğine bölüm ekle',
        onPick: (block) => insert(block, arr.length),
      }));
      if (window.Sortable) {
        window.Sortable.create(listEl, {
          handle: '.be-nblock-handle', animation: 150, ghostClass: 'be-ghost', draggable: '.be-nblock',
          onEnd: (e) => {
            if (e.oldIndex === e.newIndex) return;
            const [b] = arr.splice(e.oldIndex, 1); arr.splice(e.newIndex, 0, b);
            const [c] = cards.splice(e.oldIndex, 1); cards.splice(e.newIndex, 0, c);
            notify();
          },
        });
      }
      paint();
      return w;
    }

    // ── Bölüm kartları ──
    summaryOf(block) {
      const d = block.data || {};
      // Bağımsız HTML sayfa: kart başlığında belgenin <title>'ı ve boyutu (96 KB'lık metni özetlemeye çalışmaz).
      if (block.type === 'html-page') {
        const html = typeof d.html === 'string' ? d.html : '';
        if (!html.trim()) return 'Boş';
        const m = html.match(/<title[^>]*>([\s\S]*?)<\/title>/i);
        return [m ? plain(m[1]) : 'Başlıksız HTML belgesi', (new TextEncoder().encode(html).length / 1024).toFixed(0) + ' KB'].join(' · ');
      }
      const pick = ['title', 'heading', 'eyebrow', 'badge', 'subtitle', 'text'].map((k) => d[k]).find((v) => typeof v === 'string' && plain(v));
      const parts = [];
      if (pick) parts.push(plain(pick));
      if (Array.isArray(d.slides)) parts.push(d.slides.length + ' slayt');
      else if (Array.isArray(d.items) && d.items.length) parts.push(d.items.length + ' öğe');
      if (!parts.length && typeof d.content === 'string') parts.push(plain(d.content).slice(0, 110));
      return parts.join(' · ');
    }

    makeCard(block, open) {
      const def = this.types[block.type];
      const locked = this.required.includes(block.type);
      const el = node(`<div class="be-block${locked ? ' is-locked' : ''}" data-id="${esc(block.id)}">
          <div class="be-block-head">
            <span class="be-block-handle" title="Sürükleyerek sırala"><i class="ti ti-grip-vertical"></i></span>
            <span class="be-block-icon"><i class="${esc(def.icon)}"></i></span>
            <div class="be-block-titles">
              <div class="be-block-name">${esc(def.name)}<span class="be-badge be-badge-hidden"><i class="ti ti-eye-off"></i> Sitede gizli</span>${locked ? '<span class="be-badge"><i class="ti ti-lock"></i> Sabit</span>' : ''}</div>
              <div class="be-block-summary"></div>
            </div>
            <div class="be-block-actions">
              ${this.cfg.previewUrl ? '<button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="preview" title="Bu bölümü önizle"><i class="ti ti-device-desktop-search"></i></button>' : ''}
              ${locked ? '' : '<button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="hide" title="Sitede gizle / göster"><i class="ti ti-eye"></i></button>'}
              <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="up" title="Yukarı taşı"><i class="ti ti-arrow-up"></i></button>
              <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="down" title="Aşağı taşı"><i class="ti ti-arrow-down"></i></button>
              ${locked ? '' : '<button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-act="menu" title="Diğer işlemler (çoğalt, kopyala…)" aria-haspopup="menu"><i class="ti ti-dots-vertical"></i></button>'}
              ${locked ? '' : '<button type="button" class="btn btn-sm btn-icon btn-text-danger" data-act="del" title="Sil"><i class="ti ti-trash"></i></button>'}
              <span class="be-chevron"><i class="ti ti-chevron-down"></i></span>
            </div>
          </div>
          <div class="be-block-body"></div>
          <button type="button" class="be-insert" title="Buraya bölüm ekle" aria-label="Buraya bölüm ekle"><i class="ti ti-plus"></i></button>
        </div>`);
      const card = { block, el, body: el.querySelector('.be-block-body'), open: false, built: false };
      const summary = el.querySelector('.be-block-summary');
      card.paintHead = () => {
        summary.textContent = this.summaryOf(block);
        if (this.decorateCard) this.decorateCard(card);
        el.classList.toggle('is-hidden', !!block.hidden);
        const hb = el.querySelector('[data-act="hide"]');
        if (hb) {
          hb.innerHTML = `<i class="ti ${block.hidden ? 'ti-eye-off' : 'ti-eye'}"></i>`;
          hb.title = block.hidden ? 'Gizli — sitede göstermek için tıklayın' : 'Sitede görünüyor — gizlemek için tıklayın';
        }
      };
      const paintSoon = debounce(card.paintHead, 150);
      card.build = () => {
        if (card.built) return;
        card.built = true;
        let refresh = null;
        const scope = { changed: () => { refresh && refresh(); paintSoon(); this.changed(); } };
        refresh = this.renderFields(card.body, def.fields, block.data, scope);
      };
      card.toggle = (open) => {
        open = open ?? !card.open;
        card.open = open;
        if (open) card.build();
        el.classList.toggle('open', open);
        if (open) this.activate(card.body);
        this.saveOpenState();
        this.paint();
      };
      el.querySelector('.be-block-head').addEventListener('click', (e) => {
        const act = e.target.closest('[data-act]');
        if (act) { e.stopPropagation(); this.cardAction(card, act.dataset.act, act); return; }
        if (e.target.closest('.be-block-handle')) return;
        card.toggle();
      });
      el.querySelector('.be-insert').addEventListener('click', () => this.openAdd(this.cards.indexOf(card) + 1));
      if (open) { card.open = true; card.build(); el.classList.add('open'); }
      card.paintHead();
      return card;
    }

    cardAction(card, act, anchor) {
      const i = this.cards.indexOf(card);
      if (act === 'menu') { this.openCardMenu && this.openCardMenu(card, anchor); return; }
      if (act === 'preview') { this.openPreview(card.block.id); return; }
      if (act === 'hide') { card.block.hidden = !card.block.hidden; card.paintHead(); this.paint(); this.changed(); return; }
      if (act === 'up' || act === 'down') {
        const j = i + (act === 'up' ? -1 : 1);
        if (j < 0 || j >= this.cards.length) return;
        this.moveCard(i, j);
        card.el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        return;
      }
      if (act === 'dup') {
        this.flushRich();
        const copy = { id: uid(), type: card.block.type, data: clone(card.block.data), hidden: card.block.hidden };
        this.insertBlock(copy, i + 1);
        return;
      }
      if (act === 'del') {
        const name = this.types[card.block.type].name;
        this.destroyRich(card.el);
        this.state.splice(i, 1);
        this.cards.splice(i, 1);
        card.el.remove();
        this.paint();
        this.saveOpenState();
        this.changed();
        Toast.show(`"${name}" bölümü silindi.`, {
          label: 'Geri al',
          run: () => this.insertBlock(card.block, Math.min(i, this.state.length)),
        });
      }
    }

    moveCard(i, j) {
      const [b] = this.state.splice(i, 1); this.state.splice(j, 0, b);
      const [c] = this.cards.splice(i, 1); this.cards.splice(j, 0, c);
      this.list.insertBefore(c.el, this.cards[j + 1] ? this.cards[j + 1].el : null);
      this.paint();
      this.changed();
    }

    insertBlock(block, at) {
      this.state.splice(at, 0, block);
      const card = this.makeCard(block, true);
      this.cards.splice(at, 0, card);
      this.list.insertBefore(card.el, this.cards[at + 1] ? this.cards[at + 1].el : null);
      this.activate(card.body);
      this.paint();
      this.saveOpenState();
      this.changed();
      setTimeout(() => {
        card.el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        card.el.classList.add('be-flash');
        setTimeout(() => card.el.classList.remove('be-flash'), 1400);
      }, 60);
      return card;
    }

    paint() {
      const n = this.state.length;
      const hidden = this.state.filter((b) => b.hidden).length;
      this.countEl.textContent = n ? `${n} bölüm${hidden ? ` · ${hidden} gizli` : ''}` : '';
      this.emptyEl.hidden = n > 0;
      this.cards.forEach((c, i) => {
        const up = c.el.querySelector('[data-act="up"]');
        const down = c.el.querySelector('[data-act="down"]');
        if (up) { up.disabled = i === 0; up.hidden = n < 2; }
        if (down) { down.disabled = i === n - 1; down.hidden = n < 2; }
        c.el.querySelector('.be-block-handle').hidden = n < 2;
      });
      const addable = Object.entries(this.types).some(([type, def]) => !def.unique || !this.state.some((b) => b.type === type));
      this.root.querySelectorAll('[data-be-add]').forEach((b) => (b.hidden = !addable));
      this.root.classList.toggle('be-fixed', !addable);
      const fixedNote = this.root.querySelector('[data-be-fixed]');
      if (fixedNote) fixedNote.hidden = addable || n === 0;
      const toggleAll = this.root.querySelector('[data-be-toggle-all]');
      if (toggleAll) {
        toggleAll.hidden = n < 2;
        const allOpen = this.cards.every((c) => c.open);
        toggleAll.innerHTML = allOpen ? '<i class="ti ti-arrows-minimize me-1"></i>Tümünü daralt' : '<i class="ti ti-arrows-maximize me-1"></i>Tümünü aç';
      }
    }

    bindToolbar() {
      this.root.querySelectorAll('[data-be-add]').forEach((b) => b.addEventListener('click', () => this.openAdd(this.state.length)));
      this.root.querySelector('[data-be-preview]')?.addEventListener('click', () => this.openPreview());
      this.root.querySelector('[data-be-toggle-all]')?.addEventListener('click', () => {
        const open = !this.cards.every((c) => c.open);
        this.cards.forEach((c) => c.toggle(open));
      });
    }

    bindSortable() {
      if (!window.Sortable) return;
      window.Sortable.create(this.list, {
        handle: '.be-block-handle', animation: 180, ghostClass: 'be-ghost', draggable: '.be-block',
        onEnd: (e) => {
          if (e.oldIndex === e.newIndex) return;
          const [b] = this.state.splice(e.oldIndex, 1); this.state.splice(e.newIndex, 0, b);
          const [c] = this.cards.splice(e.oldIndex, 1); this.cards.splice(e.newIndex, 0, c);
          this.paint();
          this.changed();
        },
      });
    }

    bindForm() {
      const form = this.input.form || this.root.closest('form');
      const beforeSave = () => {
        this.syncSoon.cancel();
        this.sync();
        this.submitting = true;
        if (this.onSubmit) this.onSubmit();
        setTimeout(() => (this.submitting = false), 4000);
      };
      if (form) form.addEventListener('submit', beforeSave, true);
      // Sihirbazın Yayınla/Taslak düğmeleri (public/js/admin.js) form.submit() çağırır; submit olayı tetiklenmez.
      document.addEventListener('click', (e) => {
        if (e.target.closest('#save-active, #save-draft, #update-active, #update-draft, button[type="submit"], input[type="submit"]')) beforeSave();
      }, true);
      window.addEventListener('beforeunload', (e) => {
        if (this.dirty && !this.submitting) { e.preventDefault(); e.returnValue = ''; }
      });
    }

    // ── Bölüm ekle penceresi ──
    buildAddModal() {
      const m = node(`<div class="modal fade be-ui be-add-modal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header gap-3">
              <h5 class="modal-title text-nowrap">Bölüm ekle</h5>
              <label class="be-search flex-grow-1 mb-0"><i class="ti ti-search"></i><input type="search" class="form-control" placeholder="Bölüm ara…" autocomplete="off"></label>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body"><div data-grid></div><div class="be-add-none text-muted text-center py-5" hidden>Aramanızla eşleşen bölüm yok.</div></div>
            <div class="modal-footer justify-content-start small text-muted"><i class="ti ti-info-circle"></i> Tasarımı görmek için kartlardaki <i class="ti ti-info-circle mx-1"></i> simgesinin üzerine gelin.</div>
          </div></div>
          <div class="be-pop" hidden></div>
        </div>`);
      document.body.appendChild(m);
      this.addModal = m;
      const input = m.querySelector('input');
      const pop = m.querySelector('.be-pop');
      input.addEventListener('input', () => { pop.hidden = true; this.filterAdd(input.value); });
      input.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const first = [...m.querySelectorAll('.be-type:not([hidden]) [data-add-type]:not(:disabled), .be-type:not([hidden]) [data-add-preset]')][0];
        first && first.click();
      });
      m.addEventListener('shown.bs.modal', () => input.focus());
      m.addEventListener('hide.bs.modal', () => (pop.hidden = true));
      m.addEventListener('click', (e) => {
        const info = e.target.closest('[data-info]');
        if (info) {
          // Farede üzerine gelmek yeterli; dokunmatik ekranda dokunuş aç/kapa yapar.
          e.preventDefault();
          if (e.pointerType === 'mouse') return;
          if (!pop.hidden && pop.dataset.for === info.dataset.info) pop.hidden = true;
          else this.showPop(info);
          return;
        }
        const preset = e.target.closest('[data-add-preset]');
        if (preset) {
          const p = (this.cfg.presets || [])[+preset.dataset.addPreset];
          if (!p || !this.types[p.type]) return;
          getModal(m) && getModal(m).hide();
          this.addPicked({ id: uid(), type: p.type, data: Object.assign(clone(this.types[p.type].defaults), clone(p.data || {})), hidden: false });
          return;
        }
        const add = e.target.closest('[data-add-type]');
        if (!add || add.disabled) return;
        const type = add.dataset.addType;
        getModal(m) && getModal(m).hide();
        this.addPicked({ id: uid(), type, data: clone(this.types[type].defaults), hidden: false });
      });
      m.addEventListener('mouseover', (e) => { const info = e.target.closest('[data-info]'); if (info) this.showPop(info); });
      m.addEventListener('mouseout', (e) => { const info = e.target.closest('[data-info]'); if (info && !info.contains(e.relatedTarget)) pop.hidden = true; });
      m.addEventListener('focusin', (e) => { const info = e.target.closest('[data-info]'); if (info) this.showPop(info); });
      m.addEventListener('focusout', (e) => { if (e.target.closest('[data-info]')) pop.hidden = true; });
      m.querySelector('.modal-body').addEventListener('scroll', () => (pop.hidden = true), { passive: true });
    }

    /** Seçilen bölüm: iç içe listeden açıldıysa ona (opts.onPick), yoksa sayfadaki sıraya eklenir. */
    addPicked(block) {
      if (this.addTarget) this.addTarget(block);
      else this.insertBlock(block, this.insertAt);
    }

    /** opts (iç içe liste): { allow: [tipler], onPick(block), title } */
    openAdd(at, opts = null) {
      if (!this.addModal) this.buildAddModal();
      this.insertAt = Math.max(0, Math.min(at ?? this.state.length, this.state.length));
      this.addTarget = opts ? opts.onPick : null;
      const allowed = opts && opts.allow ? new Set(opts.allow) : null;
      const groups = {};
      Object.entries(this.types).forEach(([type, def]) => {
        if (this.required.includes(type) || (allowed && !allowed.has(type))) return;
        (groups[def.category] = groups[def.category] || []).push([type, def]);
      });
      const cats = Object.assign({}, this.cfg.categories || {});
      Object.keys(groups).forEach((c) => { if (!cats[c]) cats[c] = c; });
      const presets = (this.cfg.presets || []).map((p, i) => [p, i]).filter(([p]) => this.types[p.type] && (!allowed || allowed.has(p.type)));
      const presetHtml = presets.length ? `<section class="be-add-cat be-add-presets"><h6>Hazır düzenler <small>— tek tıkla ekleyin, sonra düzenleyin</small></h6><div class="be-add-grid">${presets.map(([p, i]) => `
            <div class="be-type" data-search="${esc(fold('hazır düzen şablon ' + p.name + ' ' + p.description))}">
              <button type="button" class="be-type-main" data-add-preset="${i}">
                <span class="be-type-icon"><i class="${esc(p.icon || this.types[p.type].icon)}"></i></span>
                <span class="be-type-text"><strong>${esc(p.name)}</strong><small>${esc(p.description)}</small></span>
              </button>
            </div>`).join('')}</div></section>` : '';
      this.addModal.querySelector('[data-grid]').innerHTML = presetHtml + Object.entries(cats).filter(([c]) => groups[c]).map(([cat, label]) => `
          <section class="be-add-cat"><h6>${esc(label)}</h6><div class="be-add-grid">${groups[cat].map(([type, def]) => {
            const used = !allowed && def.unique && this.state.some((b) => b.type === type);
            return `<div class="be-type${used ? ' is-used' : ''}" data-search="${esc(fold(def.name + ' ' + def.description + ' ' + label))}">
                <button type="button" class="be-type-main" data-add-type="${esc(type)}"${used ? ' disabled' : ''}>
                  <span class="be-type-icon"><i class="${esc(def.icon)}"></i></span>
                  <span class="be-type-text"><strong>${esc(def.name)}</strong><small>${esc(def.description)}</small>${used ? '<em>Bu sayfada zaten var</em>' : ''}</span>
                </button>
                <button type="button" class="be-type-info" data-info="${esc(type)}" aria-label="${esc(def.name)} tasarımını göster"><i class="ti ti-info-circle"></i></button>
              </div>`;
          }).join('')}</div></section>`).join('');
      const input = this.addModal.querySelector('input');
      input.value = '';
      this.filterAdd('');
      this.addModal.querySelector('.modal-title').textContent = opts && opts.title ? opts.title : this.insertAt < this.state.length ? `Bölüm ekle — ${this.insertAt + 1}. sıraya` : 'Bölüm ekle';
      const modal = getModal(this.addModal);
      if (modal) modal.show();
      else Toast.show('Pencere açılamadı; sayfayı yenileyip tekrar deneyin.', null, 'error');
    }

    filterAdd(q) {
      const words = fold(q).trim().split(/\s+/).filter(Boolean);
      let any = false;
      this.addModal.querySelectorAll('.be-add-cat').forEach((sec) => {
        let shown = 0;
        sec.querySelectorAll('.be-type').forEach((t) => {
          const ok = words.every((w) => t.dataset.search.includes(w));
          t.hidden = !ok;
          shown += ok ? 1 : 0;
        });
        sec.hidden = !shown;
        any = any || shown > 0;
      });
      this.addModal.querySelector('.be-add-none').hidden = any;
    }

    showPop(info) {
      const pop = this.addModal.querySelector('.be-pop');
      const type = info.dataset.info;
      const def = this.types[type];
      if (!def) return false;
      const img = def.preview;
      const width = Math.min(560, window.innerWidth - 32);
      const imgH = img && img.width ? Math.min(Math.round(width * img.height / img.width), Math.round(window.innerHeight * 0.6)) : 0;
      pop.dataset.for = type;
      pop.style.width = width + 'px';
      pop.innerHTML = (img
        ? `<div class="be-pop-img" style="height:${imgH}px"><img src="${esc(img.url)}" alt="${esc(def.name)} tasarımı"></div>`
        : '<div class="be-pop-noimg"><i class="ti ti-photo-off"></i><span>Bu bölümün tasarım görseli henüz yok.<br><code>php artisan blocks:previews</code> ile üretilir.</span></div>')
        + `<div class="be-pop-text"><strong><i class="${esc(def.icon)}"></i> ${esc(def.name)}</strong><p>${esc(def.description)}</p>${def.unique ? '<span class="be-badge"><i class="ti ti-lock"></i> Sayfada bir kez kullanılabilir</span>' : ''}</div>`;
      pop.hidden = false;
      const r = info.getBoundingClientRect();
      const h = pop.offsetHeight;
      let left = r.right + 14;
      if (left + width > window.innerWidth - 12) left = r.left - width - 14;
      if (left < 12) left = Math.max(12, (window.innerWidth - width) / 2);
      const top = Math.max(12, Math.min(r.top - 24, window.innerHeight - h - 12));
      pop.style.left = left + 'px';
      pop.style.top = top + 'px';
      return true;
    }

    // ── Önizleme ──
    openPreview(focusId) {
      if (!this.cfg.previewUrl) return;
      if (!this.preview) this.preview = new Preview(this);
      this.preview.open(focusId);
    }
  }

  // ════════════════════════════════════════════════════════════════
  // Önizleme paneli: tam ekran ya da sağa yerleşik. İki iframe ile titremeden yenilenir,
  // kaydırma konumu korunur; değişiklikler panel açıkken otomatik yansır.
  const DEVICES = { desktop: { w: 1440, label: 'Masaüstü', icon: 'ti-device-desktop' }, tablet: { w: 820, label: 'Tablet', icon: 'ti-device-tablet' }, mobile: { w: 390, label: 'Mobil', icon: 'ti-device-mobile' } };

  class Preview {
    constructor(editor) {
      this.editor = editor;
      this.device = store.get('be:pv:device') || 'desktop';
      this.docked = !!store.get('be:pv:docked');
      this.focusId = null;
      this.loading = false;
      this.queued = false;
      const name = 'be_pv_' + Math.random().toString(36).slice(2, 8);
      this.el = node(`<div class="be-ui be-pv" hidden role="dialog" aria-modal="true" aria-label="Önizleme">
          <div class="be-pv-shade"></div>
          <div class="be-pv-panel">
            <div class="be-pv-head">
              <div class="be-pv-title"><i class="ti ti-eye"></i> Önizleme <span class="be-badge be-badge-warn">Kaydedilmemiş hâli</span></div>
              <div class="be-seg be-pv-devices">${Object.entries(DEVICES).map(([k, d]) => `<button type="button" class="be-seg-btn" data-device="${k}" title="${d.label} (${d.w}px)"><i class="ti ${d.icon}"></i><span>${d.label}</span></button>`).join('')}</div>
              <div class="be-pv-status" data-status></div>
              <span class="be-pv-scale" data-scale title="Görünüm alana sığması için küçültüldü"></span>
              <div class="be-pv-tools">
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-pv="refresh" title="Yenile"><i class="ti ti-refresh"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-pv="dock" title="Yan panel / tam ekran"><i class="ti ti-layout-sidebar-right"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-pv="tab" title="Yeni sekmede aç"><i class="ti ti-external-link"></i></button>
                <button type="button" class="btn btn-sm btn-icon btn-text-secondary" data-pv="close" title="Kapat (Esc)"><i class="ti ti-x"></i></button>
              </div>
            </div>
            <div class="be-pv-stage"><div class="be-pv-frame">
              <iframe name="${name}_a" title="Önizleme" class="is-front"></iframe>
              <iframe name="${name}_b" title="Önizleme" aria-hidden="true"></iframe>
              <div class="be-pv-spinner"><span class="spinner-border spinner-border-sm"></span> Hazırlanıyor…</div>
            </div></div>
          </div>
        </div>`);
      document.body.appendChild(this.el);
      this.frames = [...this.el.querySelectorAll('iframe')];
      this.stage = this.el.querySelector('.be-pv-stage');
      this.frameWrap = this.el.querySelector('.be-pv-frame');
      this.statusEl = this.el.querySelector('[data-status]');
      this.refreshSoon = debounce(() => this.refresh(), 700);
      this.frames.forEach((f) => f.addEventListener('load', () => this.loaded(f)));
      this.el.addEventListener('click', (e) => {
        // Kök öğenin kendisi de data-device taşır (CSS için); yalnızca cihaz düğmeleri aranmalı, yoksa panel içindeki her tık cihaz seçimi sayılır.
        const d = e.target.closest('.be-seg-btn[data-device]');
        if (d) { this.setDevice(d.dataset.device); return; }
        const b = e.target.closest('[data-pv]');
        if (b) {
          const a = b.dataset.pv;
          if (a === 'refresh') this.refresh();
          if (a === 'dock') this.setDocked(!this.docked);
          if (a === 'tab') this.submit('_blank');
          if (a === 'close') this.close();
          return;
        }
        if (e.target.classList.contains('be-pv-shade')) this.close();
      });
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && this.isOpen && !this.docked) this.close(); });
      if (window.ResizeObserver) new ResizeObserver(() => this.fit()).observe(this.stage);
      this.setDevice(this.device, true);
      this.setDocked(this.docked, true);
    }

    get isOpen() { return !this.el.hidden; }

    // Yan panelde editöre yer açmak için sol menü daraltılır; panel kapanınca eski hâline döner.
    layout() {
      const html = document.documentElement;
      const docked = this.isOpen && this.docked;
      document.body.classList.toggle('be-pv-open', this.isOpen);
      document.body.classList.toggle('be-pv-docked', docked);
      if (docked && !this.collapsedMenu) {
        this.collapsedMenu = true;
        this.menuWasCollapsed = html.classList.contains('layout-menu-collapsed');
        html.classList.add('layout-menu-collapsed');
      } else if (!docked && this.collapsedMenu) {
        this.collapsedMenu = false;
        if (!this.menuWasCollapsed) html.classList.remove('layout-menu-collapsed');
      }
    }

    open(focusId) {
      this.focusId = focusId || null;
      this.el.hidden = false;
      this.layout();
      setTimeout(() => { this.el.classList.add('show'); this.fit(); }, 10);
      this.refresh();
    }

    close() {
      this.el.classList.remove('show');
      setTimeout(() => { this.el.hidden = true; this.layout(); }, 180);
    }

    setDevice(device, silent) {
      this.device = DEVICES[device] ? device : 'desktop';
      store.set('be:pv:device', this.device);
      this.el.querySelectorAll('.be-seg-btn[data-device]').forEach((b) => b.classList.toggle('active', b.dataset.device === this.device));
      this.el.dataset.device = this.device;
      if (!silent) this.fit();
    }

    setDocked(docked, silent) {
      this.docked = docked;
      store.set('be:pv:docked', docked);
      this.el.classList.toggle('is-docked', docked);
      const b = this.el.querySelector('[data-pv="dock"]');
      b.innerHTML = `<i class="ti ${docked ? 'ti-arrows-maximize' : 'ti-layout-sidebar-right'}"></i>`;
      b.title = docked ? 'Tam ekran' : 'Yan panelde aç (düzenlerken canlı izleyin)';
      if (!silent) this.layout();
      setTimeout(() => this.fit(), 200);
    }

    // Cihaz genişliği alana sığmıyorsa iframe ölçeklenir; masaüstü tasarımı dar panelde de doğru görünür.
    fit() {
      if (!this.isOpen) return;
      const pad = this.device === 'desktop' ? 0 : 24;
      const W = this.stage.clientWidth - pad * 2;
      const H = this.stage.clientHeight - pad * 2;
      let width = DEVICES[this.device].w;
      if (this.device === 'desktop') width = W >= 1100 ? W : 1280;
      const scale = Math.min(1, W / width);
      this.frameWrap.style.top = pad + 'px';
      this.frameWrap.style.width = width + 'px';
      this.frameWrap.style.height = Math.round(H / scale) + 'px';
      this.frameWrap.style.transform = `translateX(-50%) scale(${scale})`;
      this.stage.classList.toggle('is-scaled', scale < 1);
      this.el.querySelector('[data-scale]').textContent = scale < 1 ? `%${Math.round(scale * 100)}` : '';
    }

    changed() { if (this.isOpen) { this.setStatus('pending'); this.refreshSoon(); } }

    setStatus(state) {
      const now = new Date();
      const time = now.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      this.statusEl.dataset.state = state;
      this.statusEl.innerHTML = {
        pending: '<i class="ti ti-pencil"></i> Değişiklik var…',
        loading: '<span class="spinner-border spinner-border-sm"></span> Güncelleniyor…',
        ready: `<i class="ti ti-circle-check"></i> Güncel · ${time}`,
        error: '<i class="ti ti-alert-triangle"></i> Önizleme yüklenemedi',
      }[state] || '';
    }

    payload() {
      const ed = this.editor;
      const fields = [];
      const form = ed.input.form || ed.root.closest('form');
      if (form) {
        new FormData(form).forEach((v, k) => {
          if (v instanceof File || k === '_method' || k === ed.input.name) return;
          fields.push([k, v]);
        });
      }
      const set = (k, v) => { const i = fields.findIndex((x) => x[0] === k); if (i >= 0) fields.splice(i, 1); fields.push([k, v]); };
      set('_token', csrf());
      set('module', ed.module);
      set('id', ed.cfg.itemId || '');
      set('page_type', ed.cfg.pageType || '');
      set('blocks_json', JSON.stringify(ed.serialize()));
      return fields;
    }

    submit(target) {
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = this.editor.cfg.previewUrl;
      form.target = target;
      form.hidden = true;
      this.payload().forEach(([k, v]) => {
        const i = document.createElement('input');
        i.type = 'hidden';
        i.name = k;
        i.value = v;
        form.appendChild(i);
      });
      document.body.appendChild(form);
      form.submit();
      form.remove();
    }

    refresh() {
      this.refreshSoon.cancel();
      if (this.loading) { this.queued = true; return; }
      this.loading = true;
      this.setStatus('loading');
      const back = this.frames.find((f) => !f.classList.contains('is-front'));
      this.pending = back;
      this.el.classList.toggle('is-first', !this.frames.some((f) => f.dataset.ready));
      this.submit(back.name);
    }

    loaded(frame) {
      if (frame !== this.pending) return;
      this.pending = null;
      this.loading = false;
      const front = this.frames.find((f) => f.classList.contains('is-front'));
      let doc = null;
      try { doc = frame.contentDocument; } catch (e) { doc = null; }
      if (!doc || !doc.body) { this.setStatus('error'); return; }
      frame.dataset.ready = '1';

      // Önizlemede bağlantılar ve formlar sayfadan çıkarmasın.
      doc.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a) return;
        const href = a.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('tel:') || href.startsWith('mailto:')) return;
        e.preventDefault();
        Toast.show('Önizlemede bağlantılar devre dışı.');
      }, true);
      doc.addEventListener('submit', (e) => { e.preventDefault(); Toast.show('Önizlemede formlar gönderilmez.'); }, true);

      const win = frame.contentWindow;
      const target = this.focusId ? this.findMarker(doc, this.focusId) : null;
      if (target) {
        // Yapışkan başlık bölümün üstünü örtmesin.
        const header = doc.getElementById('site-header');
        const offset = header && ['fixed', 'sticky'].includes(win.getComputedStyle(header).position) ? header.offsetHeight : 0;
        win.scrollTo(0, target.getBoundingClientRect().top + win.scrollY - offset);
        target.style.transition = 'box-shadow .3s';
        target.style.boxShadow = 'inset 0 0 0 4px #7367f0';
        setTimeout(() => (target.style.boxShadow = ''), 1600);
      } else if (front && front.dataset.ready) {
        try { win.scrollTo(0, front.contentWindow.scrollY); } catch (e) { /* farklı köken */ }
      } else if (this.editor.module === 'footer') {
        const footer = doc.querySelector('footer');
        footer && win.scrollTo(0, footer.getBoundingClientRect().top + win.scrollY);
      }
      this.focusId = null;
      // Kaydırma uygulandıktan sonra çerçeveler yer değiştirir (sekme arka plandayken de çalışsın diye rAF kullanılmaz).
      frame.classList.add('is-front');
      frame.removeAttribute('aria-hidden');
      if (front && front !== frame) { front.classList.remove('is-front'); front.setAttribute('aria-hidden', 'true'); }
      this.el.classList.remove('is-first');
      this.setStatus('ready');
      if (this.queued) { this.queued = false; this.refresh(); }
    }

    findMarker(doc, id) {
      const walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_COMMENT);
      let n;
      while ((n = walker.nextNode())) {
        if (n.nodeValue === 'be:' + id) {
          let el = n.nextSibling;
          while (el && el.nodeType !== 1) el = el.nextSibling;
          return el;
        }
      }
      return null;
    }
  }

  BlockEditor.util = { esc, node, uid, clone, plain, fold, debounce, visible, store, matches, Toast, csrf };

  BlockEditor.init = (root, cfg) => {
    if (!root || root._blockEditor) return root && root._blockEditor;
    root._blockEditor = new BlockEditor(root, cfg);
    return root._blockEditor;
  };
  window.BlockEditor = BlockEditor;
})();
