/*
 * Reis CMS — blok editörü haber / duyuru seçicisi.
 *
 * - BEPosts.configure({list, lookup})        : sunucu uçları (BlockService::editorConfig → posts)
 * - BEPosts.lookup(ids)                      : seçili kimliklerin özeti (önbellekli); sıra korunur
 * - BEPosts.openPicker({kind, lang, selected, onPick}) : aranabilir, kategori süzgeçli, sonsuz kaydırmalı seçim penceresi;
 *                                              sağda seçilenler listesi (sürükleyerek sırala, tek tek çıkar)
 * - BEPosts.field({obj, key, kindOf, lang, onChange}) : "Haber seç" düğmesi + seçilen haberlerin sıralanabilir listesi (alan türü `posts`)
 *
 * Sunucu: app/Http/Controllers/Admin/AdminPostPickerController.php. block-editor.js bu dosyadan sonra yüklenir.
 */
(function () {
  'use strict';
  if (window.BEPosts) return;

  const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const node = (html) => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstElementChild; };
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const getModal = (el, opts) => (window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(el, opts) : null);
  const debounce = (fn, ms) => { let t = null; return (...a) => { clearTimeout(t); t = setTimeout(() => { t = null; fn(...a); }, ms); }; };

  let cfg = { list: '', lookup: '' };
  const cache = new Map(); // kimlik → özet

  const headers = (json) => Object.assign({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, json ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() } : {});

  const fetchList = async (params) => {
    const u = new URL(cfg.list, window.location.origin);
    Object.entries(params).forEach(([k, v]) => { if (v !== '' && v != null) u.searchParams.set(k, v); });
    const r = await fetch(u, { headers: headers(false), credentials: 'same-origin' });
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
  };

  const remember = (items) => items.forEach((p) => { if (p && p.id && !p.missing) cache.set(Number(p.id), p); });

  const thumb = (p) => (p && p.thumb ? `<img src="${esc(p.thumb)}" alt="" loading="lazy">` : '<i class="ti ti-news"></i>');
  const meta = (p) => [p.date, p.draft ? 'Taslak' : ''].filter(Boolean).map(esc).join(' · ');

  const BEPosts = {
    configure(c) { cfg = Object.assign({}, cfg, c || {}); },

    /** Seçili kimliklerin özeti: önbellekte olmayanlar tek istekte alınır. @returns {Promise<Array>} */
    async lookup(ids) {
      ids = ids.map(Number).filter(Boolean);
      const missing = ids.filter((id) => !cache.has(id));
      if (missing.length && cfg.lookup) {
        try {
          const r = await fetch(cfg.lookup, { method: 'POST', headers: headers(true), credentials: 'same-origin', body: JSON.stringify({ ids: missing }) });
          if (r.ok) remember((await r.json()).data || []);
        } catch (e) { /* bağlantı yoksa yer tutucu gösterilir */ }
      }
      return ids.map((id) => cache.get(id) || { id, missing: true, title: '#' + id + ' (bulunamadı)' });
    },

    openPicker(opts) { Picker.open(opts); },

    // ── Alan: "Haber seç" + seçilenlerin sıralanabilir listesi ──
    field({ obj, key, kindOf, lang, onChange }) {
      const w = node(`<div class="be-posts">
          <div class="be-posts-bar">
            <button type="button" class="btn btn-sm btn-primary" data-pick><i class="ti ti-news me-1"></i><span>Haber seç</span></button>
            <span class="be-posts-count"></span>
            <button type="button" class="btn btn-sm btn-label-secondary ms-auto" data-clear hidden><i class="ti ti-trash me-1"></i>Hepsini çıkar</button>
          </div>
          <ol class="be-posts-list"></ol>
        </div>`);
      const list = w.querySelector('.be-posts-list');
      const count = w.querySelector('.be-posts-count');
      const clear = w.querySelector('[data-clear]');
      const ids = () => (Array.isArray(obj[key]) ? obj[key].map(Number).filter(Boolean) : []);
      const save = (next) => { obj[key] = next; onChange(); paint(); };
      let token = 0;

      const paint = async () => {
        const current = ids();
        const mine = ++token;
        count.textContent = current.length ? current.length + ' yazı seçili' : 'Henüz yazı seçilmedi';
        clear.hidden = !current.length;
        w.querySelector('[data-pick] span').textContent = current.length ? 'Haberleri düzenle' : 'Haber seç';
        list.innerHTML = current.map((id) => `<li class="be-posts-item" data-id="${id}"><span class="be-posts-grip" title="Sürükleyerek sırala"><i class="ti ti-grip-vertical"></i></span><span class="be-posts-thumb"><i class="ti ti-loader-2"></i></span><span class="be-posts-text"><b>…</b></span></li>`).join('');
        if (!current.length) return;
        const items = await BEPosts.lookup(current);
        if (mine !== token) return;
        list.innerHTML = items.map((p) => `<li class="be-posts-item${p.missing ? ' is-missing' : ''}" data-id="${p.id}">
            <span class="be-posts-grip" title="Sürükleyerek sırala"><i class="ti ti-grip-vertical"></i></span>
            <span class="be-posts-thumb">${thumb(p)}</span>
            <span class="be-posts-text"><b>${esc(p.title)}</b><small>${p.missing ? 'Bu yazı silinmiş; listeden çıkarın.' : meta(p)}</small></span>
            ${p.url ? `<a class="be-posts-open" href="${esc(p.url)}" target="_blank" rel="noopener" title="Yazıyı yeni sekmede aç"><i class="ti ti-external-link"></i></a>` : ''}
            <button type="button" class="be-posts-del" data-del title="Listeden çıkar"><i class="ti ti-x"></i></button>
          </li>`).join('');
      };

      w.querySelector('[data-pick]').addEventListener('click', () => BEPosts.openPicker({ kind: kindOf(), lang: lang(), selected: ids(), onPick: (next) => save(next) }));
      clear.addEventListener('click', () => save([]));
      list.addEventListener('click', (e) => {
        const del = e.target.closest('[data-del]');
        if (!del) return;
        const id = Number(del.closest('[data-id]').dataset.id);
        save(ids().filter((x) => x !== id));
      });
      if (window.Sortable) {
        window.Sortable.create(list, {
          handle: '.be-posts-grip', animation: 150, ghostClass: 'is-ghost',
          onEnd: () => { obj[key] = [...list.querySelectorAll('[data-id]')].map((li) => Number(li.dataset.id)); onChange(); },
        });
      }
      paint();
      return w;
    },
  };

  // ════════════════════════════════════════════════════════════════
  // Seçim penceresi
  const Picker = {
    el: null,
    st: null,

    build() {
      this.el = node(`<div class="modal fade be-ui be-picker be-postpicker" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">
            <div class="modal-header gap-2 flex-wrap">
              <h5 class="modal-title text-nowrap me-2" data-title>Haber seç</h5>
              <label class="be-search flex-grow-1 mb-0"><i class="ti ti-search"></i><input type="search" class="form-control" placeholder="Başlıkta ya da özette ara…" autocomplete="off"></label>
              <select class="form-select w-auto" data-category aria-label="Kategori"><option value="">Tüm kategoriler</option></select>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body p-0">
              <div class="be-pp">
                <div class="be-pp-main" data-scroll>
                  <div class="be-pp-bar"><label class="be-pp-all"><input type="checkbox" data-all> Listelenenlerin hepsini seç</label><span class="be-pp-total" data-total></span></div>
                  <div class="be-pp-list" data-list></div>
                  <div class="be-pp-status" data-status></div>
                </div>
                <aside class="be-pp-side">
                  <div class="be-pp-sidehead"><span>Seçilenler <b data-n>0</b></span><button type="button" class="btn btn-sm btn-text-secondary" data-clear>Temizle</button></div>
                  <ol class="be-pp-picked" data-picked></ol>
                </aside>
              </div>
            </div>
            <div class="modal-footer justify-content-between">
              <span class="small text-muted" data-count></span>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Vazgeç</button>
                <button type="button" class="btn btn-primary" data-confirm>Tamam</button>
              </div>
            </div>
          </div></div></div>`);
      document.body.appendChild(this.el);
      const $ = (s) => this.el.querySelector(s);
      this.list = $('[data-list]');
      this.status = $('[data-status]');
      this.scroller = $('[data-scroll]');
      this.search = $('input[type="search"]');
      this.catSel = $('[data-category]');
      this.picked = $('[data-picked]');
      this.all = $('[data-all]');

      this.search.addEventListener('input', debounce(() => { this.st.q = this.search.value.trim(); this.reload(); }, 250));
      this.catSel.addEventListener('change', () => { this.st.category = this.catSel.value; this.reload(); });
      this.list.addEventListener('click', (e) => {
        const row = e.target.closest('[data-id]');
        if (!row || e.target.closest('a')) return;
        e.preventDefault();
        this.toggle(Number(row.dataset.id));
      });
      this.all.addEventListener('change', () => {
        const on = this.all.checked;
        this.st.items.forEach((p) => { const at = this.st.selected.indexOf(p.id); if (on && at < 0) this.st.selected.push(p.id); if (!on && at > -1) this.st.selected.splice(at, 1); });
        this.paintRows(); this.paintPicked();
      });
      $('[data-clear]').addEventListener('click', () => { this.st.selected = []; this.paintRows(); this.paintPicked(); });
      $('[data-confirm]').addEventListener('click', () => this.confirm());
      this.picked.addEventListener('click', (e) => {
        const del = e.target.closest('[data-del]');
        if (del) this.toggle(Number(del.closest('[data-id]').dataset.id));
      });
      if (window.Sortable) {
        window.Sortable.create(this.picked, {
          handle: '.be-posts-grip', animation: 150, ghostClass: 'is-ghost',
          onEnd: () => { this.st.selected = [...this.picked.querySelectorAll('[data-id]')].map((li) => Number(li.dataset.id)); this.paintCount(); },
        });
      }
      this.scroller.addEventListener('scroll', () => {
        if (this.scroller.scrollTop + this.scroller.clientHeight > this.scroller.scrollHeight - 300) this.more();
      }, { passive: true });
      this.el.addEventListener('shown.bs.modal', () => { this.search.focus(); this.fillView(); });
    },

    /** opts: kind ('post'|'announcement'), lang, selected (kimlik dizisi), onPick(kimlikler[]) */
    open(opts) {
      if (this.openedAt && Date.now() - this.openedAt < 500) return;
      this.openedAt = Date.now();
      if (!this.el) this.build();
      const kind = opts.kind === 'announcement' ? 'announcement' : 'post';
      this.st = { kind, lang: opts.lang || '', onPick: opts.onPick || null, q: '', category: '', page: 0, last: 1, loading: false, items: [], selected: (opts.selected || []).map(Number).filter(Boolean), token: 0, total: 0 };
      this.el.querySelector('[data-title]').textContent = kind === 'announcement' ? 'Duyuru seç' : 'Haber seç';
      this.search.value = '';
      this.catSel.innerHTML = '<option value="">Tüm kategoriler</option>';
      this.catSel.hidden = kind === 'announcement';
      this.paintPicked();
      this.reload();
      getModal(this.el)?.show();
    },

    async reload() {
      const st = this.st;
      st.token++;
      st.page = 0; st.last = 1; st.items = [];
      this.list.innerHTML = '';
      this.all.checked = false;
      await this.more();
    },

    async more() {
      const st = this.st;
      if (!st || st.loading || st.page >= st.last) return;
      st.loading = true;
      const token = st.token;
      this.status.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Yükleniyor…';
      try {
        const res = await fetchList({ kind: st.kind, lang: st.lang, q: st.q, category: st.category, page: st.page + 1 });
        if (token !== st.token) return;
        st.page = res.page; st.last = res.last_page; st.total = res.total;
        remember(res.data);
        st.items.push(...res.data);
        if (res.categories && this.catSel.options.length <= 1) {
          res.categories.forEach((c) => { const o = document.createElement('option'); o.value = c.id; o.textContent = c.title; this.catSel.appendChild(o); });
        }
        this.catSel.hidden = this.catSel.options.length <= 1; // haberlerde kategori yoktur: süzgeç gizli
        this.list.insertAdjacentHTML('beforeend', res.data.map((p) => this.row(p)).join(''));
        this.status.textContent = st.items.length ? '' : 'Eşleşen yazı bulunamadı.';
        this.el.querySelector('[data-total]').textContent = res.total + ' yazı';
        this.paintRows();
      } catch (e) {
        this.status.innerHTML = '<span class="text-danger">Liste alınamadı. Sayfayı yenileyip tekrar deneyin.</span>';
      } finally {
        st.loading = false;
      }
      this.fillView();
    },

    // Pencere yüksekliği listeden büyükse kaydırma olayı gelmez; ekranı dolduruncaya kadar yükle.
    fillView() {
      if (this.st && !this.st.loading && this.st.page < this.st.last && this.scroller.scrollHeight <= this.scroller.clientHeight + 40) this.more();
    },

    row(p) {
      return `<div class="be-pp-row" data-id="${p.id}" role="checkbox" tabindex="0">
          <span class="be-pp-check"><i class="ti ti-check"></i></span>
          <span class="be-posts-thumb">${thumb(p)}</span>
          <span class="be-posts-text"><b>${esc(p.title)}</b><small>${meta(p)}</small></span>
        </div>`;
    },

    toggle(id) {
      const at = this.st.selected.indexOf(id);
      if (at > -1) this.st.selected.splice(at, 1); else this.st.selected.push(id);
      this.paintRows(); this.paintPicked();
    },

    paintRows() {
      const sel = new Set(this.st.selected);
      this.list.querySelectorAll('[data-id]').forEach((r) => { const on = sel.has(Number(r.dataset.id)); r.classList.toggle('is-selected', on); r.setAttribute('aria-checked', on ? 'true' : 'false'); });
      this.all.checked = this.st.items.length > 0 && this.st.items.every((p) => sel.has(p.id));
      this.paintCount();
    },

    async paintPicked() {
      const ids = this.st.selected.slice();
      const mine = this.st.token;
      this.picked.innerHTML = ids.map((id) => {
        const p = cache.get(id);
        return p
          ? `<li class="be-posts-item" data-id="${id}"><span class="be-posts-grip" title="Sürükleyerek sırala"><i class="ti ti-grip-vertical"></i></span><span class="be-posts-text"><b>${esc(p.title)}</b><small>${meta(p)}</small></span><button type="button" class="be-posts-del" data-del title="Çıkar"><i class="ti ti-x"></i></button></li>`
          : `<li class="be-posts-item" data-id="${id}"><span class="be-posts-grip"><i class="ti ti-grip-vertical"></i></span><span class="be-posts-text"><b>#${id}</b></span><button type="button" class="be-posts-del" data-del><i class="ti ti-x"></i></button></li>`;
      }).join('');
      this.paintCount();
      if (ids.some((id) => !cache.has(id))) {
        await BEPosts.lookup(ids);
        if (this.st.token === mine && JSON.stringify(ids) === JSON.stringify(this.st.selected)) this.paintPicked();
      }
    },

    paintCount() {
      const n = this.st.selected.length;
      this.el.querySelector('[data-n]').textContent = n;
      this.el.querySelector('[data-count]').textContent = n ? n + ' yazı seçili' : 'Henüz yazı seçilmedi';
    },

    confirm() {
      const cb = this.st.onPick;
      const ids = this.st.selected.slice();
      getModal(this.el)?.hide();
      if (cb) cb(ids);
    },
  };

  window.BEPosts = BEPosts;
})();
