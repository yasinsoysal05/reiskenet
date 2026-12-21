/*
 * Reis CMS — blok editörü araçları (block-editor.js'e eklenir; ondan sonra yüklenir).
 *
 * - Geri al / yinele : bölüm ekleme, silme, taşıma, çoğaltma, gizleme ve alan değişikliklerinde (Ctrl/⌘+Z, Ctrl/⌘+Shift+Z).
 *                      Metin kutularında tarayıcının kendi geri alması çalışır.
 * - Taslak kurtarma  : değişiklikler tarayıcıda saklanır; kaydetmeden çıkılırsa sayfa açılınca geri yükleme önerilir.
 * - Bölüm panosu     : bir bölümü kopyalayıp başka bir sayfaya / dile yapıştırma.
 * - Bölüm menüsü     : çoğalt, kopyala, yapıştır, başa / sona taşı.
 * - Zorunlu alanlar  : şemada `required` olan alanlar işaretlenir; boşsa bölüm başlığında "N eksik" görünür.
 */
(function () {
  'use strict';
  const BE = window.BlockEditor;
  if (!BE || BE.toolsLoaded) return;
  BE.toolsLoaded = true;
  const { esc, node, uid, clone, plain, debounce, visible, Toast } = BE.util;
  const P = BE.prototype;

  const ls = {
    get(k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); return true; } catch (e) { return false; } },
    del(k) { try { localStorage.removeItem(k); } catch (e) { /* özel pencere */ } },
  };
  const hashOf = (str) => { let h = 5381; for (let i = 0; i < str.length; i++) h = ((h << 5) + h + str.charCodeAt(i)) | 0; return String(h >>> 0); };
  const CLIP = 'be:clipboard';
  const isTextTarget = (t) => !!(t && (t.closest && t.closest('input, textarea, select, [contenteditable="true"], .cke_editable, .cke_dialog')) || (t && t.isContentEditable));

  // ── Açılır menü ──────────────────────────────────────────────────
  const PopMenu = {
    el: null,
    open(anchor, items) {
      this.close();
      const el = node('<div class="be-ui be-menu" role="menu"></div>');
      items.forEach((it) => {
        if (it === '-') { el.appendChild(node('<div class="be-menu-sep"></div>')); return; }
        const b = node(`<button type="button" class="be-menu-item${it.danger ? ' is-danger' : ''}" role="menuitem"><i class="ti ${it.icon}"></i><span>${esc(it.label)}</span>${it.hint ? `<kbd>${esc(it.hint)}</kbd>` : ''}</button>`);
        b.addEventListener('click', () => { this.close(); it.run(); });
        el.appendChild(b);
      });
      document.body.appendChild(el);
      this.el = el;
      const r = anchor.getBoundingClientRect();
      const w = el.offsetWidth;
      const h = el.offsetHeight;
      el.style.left = Math.max(8, Math.min(window.innerWidth - w - 8, r.right - w)) + 'px';
      el.style.top = (r.bottom + h + 12 > window.innerHeight && r.top > h + 12 ? r.top - h - 4 : r.bottom + 4) + 'px';
      el.querySelector('button')?.focus({ preventScroll: true });
      this.away = (e) => { if (!el.contains(e.target)) this.close(); };
      this.key = (e) => {
        if (e.key === 'Escape') { this.close(); anchor.focus({ preventScroll: true }); }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          const all = [...el.querySelectorAll('button')];
          const at = all.indexOf(document.activeElement);
          all[(at + (e.key === 'ArrowDown' ? 1 : -1) + all.length) % all.length].focus();
        }
      };
      this.scroll = () => this.close();
      setTimeout(() => {
        document.addEventListener('mousedown', this.away, true);
        document.addEventListener('keydown', this.key, true);
        window.addEventListener('scroll', this.scroll, true);
      }, 0);
    },
    close() {
      if (!this.el) return;
      this.el.remove();
      this.el = null;
      document.removeEventListener('mousedown', this.away, true);
      document.removeEventListener('keydown', this.key, true);
      window.removeEventListener('scroll', this.scroll, true);
    },
  };

  // ── Kurulum ──────────────────────────────────────────────────────
  P.initTools = function () {
    this.baseJson = this.snapshot();
    this.hist = { stack: [this.baseJson], at: 0 };
    this.commitSoon = debounce(() => this.commit(), 700);
    this.draftSoon = debounce(() => this.saveDraft(), 1500);
    this.issuesSoon = debounce(() => this.refreshIssues(), 250);
    this.showIssues = false;

    this.root.querySelector('[data-be-undo]')?.addEventListener('click', () => this.undo());
    this.root.querySelector('[data-be-redo]')?.addEventListener('click', () => this.redo());
    this.root.querySelectorAll('[data-be-paste]').forEach((b) => b.addEventListener('click', () => this.pasteBlock(this.state.length)));
    this.root.querySelector('[data-be-issues]')?.addEventListener('click', () => this.jumpToIssue());

    document.addEventListener('keydown', (e) => {
      if (!(e.ctrlKey || e.metaKey) || e.altKey || !this.root.isConnected) return;
      const k = e.key.toLowerCase();
      if (k !== 'z' && k !== 'y') return;
      if (isTextTarget(e.target) || !visible(this.root)) return;
      e.preventDefault();
      if (k === 'y' || e.shiftKey) this.redo(); else this.undo();
    });
    // ⌘/Ctrl+S: sihirbazın kaydet düğmesi (yazı alanındayken de çalışır; tarayıcının kaydet penceresi açılmaz).
    document.addEventListener('keydown', (e) => {
      if (!(e.ctrlKey || e.metaKey) || e.altKey || e.shiftKey || e.key.toLowerCase() !== 's' || !this.root.isConnected) return;
      // Durum değişmez: yayındaki sayfa "Güncelle" ile yayında kalır; taslak ya da yeni sayfa taslak olarak kaydedilir (yanlışlıkla yayına alınmaz).
      const status = (document.getElementById('status') || {}).value || '';
      const live = status === 'active';
      const save = live ? document.getElementById('update-active')
        : (document.getElementById('update-draft') || document.getElementById('save-draft') || (status ? document.getElementById('update-active') : null));
      if (!save) return;
      e.preventDefault();
      save.click();
    });
    window.addEventListener('storage', (e) => { if (e.key === CLIP) this.paintPaste(); });

    this.paintHistory();
    this.paintPaste();
    this.refreshIssues();
    this.checkDraft();
  };

  P.onChange = function () {
    if (this.restoring) return;
    this.commitSoon();
    this.draftSoon();
    this.issuesSoon();
  };

  P.onSubmit = function () {
    this.commitSoon.cancel();
    this.draftSoon.cancel();
    // Yeni kayıt formunda (kimlik yok) taslak, kaydedilince bir sonraki "yeni" ekranında yanlışlıkla önerilmesin.
    if (!this.cfg.itemId) ls.del(this.draftKey());
  };

  P.snapshot = function () { return JSON.stringify(this.serialize()); };

  // ── Geri al / yinele ─────────────────────────────────────────────
  P.commit = function () {
    const json = this.snapshot();
    const h = this.hist;
    if (json === h.stack[h.at]) return;
    h.stack.splice(h.at + 1);
    h.stack.push(json);
    if (h.stack.length > 80) h.stack.shift();
    h.at = h.stack.length - 1;
    this.paintHistory();
  };

  P.undo = function () {
    this.commitSoon.flush();
    if (this.hist.at <= 0) return;
    this.hist.at--;
    this.applyHistory('Geri alındı');
  };

  P.redo = function () {
    this.commitSoon.flush();
    if (this.hist.at >= this.hist.stack.length - 1) return;
    this.hist.at++;
    this.applyHistory('Yinelendi');
  };

  P.applyHistory = function (message) {
    this.restoring = true;
    this.restoreFrom(this.hist.stack[this.hist.at]);
    this.restoring = false;
    this.paintHistory();
    this.draftSoon();
    this.refreshIssues();
    Toast.show(message);
  };

  P.paintHistory = function () {
    const undo = this.root.querySelector('[data-be-undo]');
    const redo = this.root.querySelector('[data-be-redo]');
    if (undo) undo.disabled = this.hist.at <= 0;
    if (redo) redo.disabled = this.hist.at >= this.hist.stack.length - 1;
  };

  /** Kayıtlı bir anlık görüntüden tüm bölüm kartlarını yeniden kurar (açık kartlar ve kaydırma korunur). */
  P.restoreFrom = function (json) {
    let list;
    try { list = JSON.parse(json); } catch (e) { return false; }
    const open = new Set(this.cards.filter((c) => c.open).map((c) => c.block.id));
    const y = window.scrollY;
    this.cards.forEach((c) => this.destroyRich(c.el));
    this.list.innerHTML = '';
    this.cards = [];
    this.state = this.normalizeState(list);
    this.state.forEach((block) => {
      const card = this.makeCard(block, open.has(block.id));
      this.cards.push(card);
      this.list.appendChild(card.el);
    });
    this.cards.filter((c) => c.open).forEach((c) => this.activate(c.body));
    this.paint();
    this.saveOpenState();
    this.sync();
    this.dirty = true;
    this.preview && this.preview.changed();
    window.scrollTo(0, y);

    return true;
  };

  // ── Taslak kurtarma ──────────────────────────────────────────────
  P.draftKey = function () { return 'be:draft:' + location.pathname + location.search + ':' + this.module; };

  P.saveDraft = function () {
    if (this.submitting) return;
    const json = this.snapshot();
    if (json === this.baseJson) { ls.del(this.draftKey()); return; }
    ls.set(this.draftKey(), { base: hashOf(this.baseJson), json, t: Date.now() });
  };

  P.checkDraft = function () {
    const key = this.draftKey();
    const d = ls.get(key);
    if (!d) return;
    // Sunucudaki içerik taslaktan sonra değiştiyse (ya da taslak zaten kayıtlı hâlle aynıysa) eski taslak atılır.
    if (d.base !== hashOf(this.baseJson) || d.json === this.baseJson) { ls.del(key); return; }
    const when = new Date(d.t).toLocaleString('tr-TR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' });
    const banner = node(`<div class="be-draft" role="alert">
        <i class="ti ti-history"></i>
        <div><strong>Kaydedilmemiş değişiklikler bulundu</strong><span>${esc(when)} tarihinde bu sayfadan kaydetmeden çıkılmış.</span></div>
        <button type="button" class="btn btn-sm btn-primary" data-restore>Geri yükle</button>
        <button type="button" class="btn btn-sm btn-label-secondary" data-discard>Sil</button>
      </div>`);
    this.root.insertBefore(banner, this.root.firstChild);
    banner.querySelector('[data-restore]').addEventListener('click', () => {
      this.restoreFrom(d.json);
      this.commit();
      this.refreshIssues();
      banner.remove();
      Toast.show('Taslak geri yüklendi. Kaydetmeyi unutmayın.');
    });
    banner.querySelector('[data-discard]').addEventListener('click', () => { ls.del(key); banner.remove(); });
  };

  // ── Bölüm menüsü ve panosu ───────────────────────────────────────
  P.openCardMenu = function (card, anchor) {
    const def = this.types[card.block.type];
    const i = this.cards.indexOf(card);
    const clip = this.clipboard();
    const items = [];
    if (!def.unique) items.push({ icon: 'ti-copy', label: 'Çoğalt', run: () => this.cardAction(card, 'dup') });
    items.push({ icon: 'ti-clipboard-copy', label: 'Kopyala (başka sayfaya yapıştırmak için)', run: () => this.copyBlock(card) });
    if (clip) items.push({ icon: 'ti-clipboard-check', label: `Altına yapıştır: ${clip.name}`, run: () => this.pasteBlock(i + 1) });
    if (this.cards.length > 1) {
      items.push('-');
      if (i > 0) items.push({ icon: 'ti-arrow-bar-up', label: 'En üste taşı', run: () => this.moveCard(i, 0) });
      if (i < this.cards.length - 1) items.push({ icon: 'ti-arrow-bar-down', label: 'En alta taşı', run: () => this.moveCard(i, this.cards.length - 1) });
    }
    PopMenu.open(anchor, items);
  };

  P.clipboard = function () {
    const c = ls.get(CLIP);
    if (!c || !c.type || !this.types[c.type] || this.required.includes(c.type)) return null;
    if (this.types[c.type].unique && this.state.some((b) => b.type === c.type)) return null;

    return c;
  };

  P.copyBlock = function (card) {
    this.flushRich();
    const name = this.types[card.block.type].name;
    if (!ls.set(CLIP, { type: card.block.type, name, data: clone(card.block.data), t: Date.now() })) {
      Toast.show('Tarayıcı kopyalamaya izin vermedi.', null, 'error');
      return;
    }
    this.paintPaste();
    Toast.show(`"${name}" kopyalandı. Bu ya da başka bir sayfada "Yapıştır" ile ekleyebilirsiniz.`);
  };

  P.pasteBlock = function (at) {
    const c = ls.get(CLIP);
    if (!c || !this.types[c.type]) { Toast.show('Panodaki bölüm bu içerik türünde kullanılamıyor.', null, 'error'); return; }
    if (this.types[c.type].unique && this.state.some((b) => b.type === c.type)) { Toast.show(`"${c.name}" bu içerikte yalnızca bir kez kullanılabilir.`, null, 'error'); return; }
    this.insertBlock({ id: uid(), type: c.type, data: clone(c.data), hidden: false }, Math.max(0, Math.min(at, this.state.length)));
  };

  P.paintPaste = function () {
    const c = this.clipboard();
    this.root.querySelectorAll('[data-be-paste]').forEach((b) => {
      b.hidden = !c;
      if (c) { b.title = `Panodaki bölümü ekle: ${c.name}`; b.querySelector('span').textContent = `Yapıştır: ${c.name}`; }
    });
  };

  // ── Zorunlu alanlar ──────────────────────────────────────────────
  const isEmpty = (v) => {
    if (v === null || v === undefined) return true;
    if (typeof v === 'string') return plain(v) === '' && !/<(img|iframe|table|video)\b/i.test(v);
    if (Array.isArray(v)) return v.length === 0 || v.every((x) => typeof x === 'string' && plain(x) === '');
    return false;
  };

  P.missingOf = function (block) {
    let missing = 0;
    const walk = (fields, data) => Object.entries(fields || {}).forEach(([key, f]) => {
      if (f.hidden) return;
      if (f.show_if && !Object.entries(f.show_if).every(([k, v]) => BE.util.matches(data[k] ?? (fields[k] ? fields[k].default : undefined), v))) return;
      if (f.required && isEmpty(data[key])) missing++;
      if (f.type === 'repeater' && Array.isArray(data[key])) data[key].forEach((item) => item && typeof item === 'object' && walk(f.fields, item));
    });
    walk(this.types[block.type].fields, block.data || {});

    return missing;
  };

  P.decorateCard = function (card) {
    const n = card.block.hidden ? 0 : this.missingOf(card.block);
    let badge = card.el.querySelector('.be-badge-missing');
    if (n && !badge) {
      badge = node('<span class="be-badge be-badge-warn be-badge-missing"></span>');
      card.el.querySelector('.be-block-name').appendChild(badge);
    }
    if (badge) {
      badge.hidden = !n;
      badge.innerHTML = `<i class="ti ti-alert-triangle"></i> ${n} eksik`;
    }
    card.missing = n;
  };

  P.refreshIssues = function () {
    let total = 0;
    this.cards.forEach((c) => { c.paintHead(); total += c.missing || 0; });
    this.root.querySelectorAll('.be-field.is-required').forEach((w) => {
      const r = w._ref;
      w.classList.toggle('is-invalid', !!(r && this.showIssues && isEmpty(r.obj[r.key])));
    });
    const el = this.root.querySelector('[data-be-issues]');
    if (el) {
      el.hidden = !total;
      el.querySelector('span').textContent = `${total} eksik alan`;
    }
    this.issueCount = total;
  };

  P.jumpToIssue = function () {
    this.showIssues = true;
    const card = this.cards.find((c) => c.missing);
    if (!card) { this.refreshIssues(); return; }
    if (!card.open) card.toggle(true);
    this.refreshIssues();
    card.el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    setTimeout(() => card.el.querySelector('.be-field.is-invalid input, .be-field.is-invalid textarea')?.focus({ preventScroll: true }), 350);
  };
})();
