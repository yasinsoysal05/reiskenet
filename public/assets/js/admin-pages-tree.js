/* Yönetim paneli › Sayfalar ağacı: arama / süzme, aç-kapat, durum anahtarı, sürükle-sırala, toplu işlem, silme.
   Düz JS (jQuery gerektirmez). Sunucu uçları data-* özniteliklerinden okunur. */
(function () {
  'use strict';

  var app = document.getElementById('pgApp');
  if (!app) return;

  var tree = document.getElementById('pgTree');
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var KEY = 'pg-open:' + app.dataset.lang;

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function lower(s) { return (s || '').toLocaleLowerCase('tr'); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function own(li, sel) { return $(':scope > .pg-row ' + sel, li); }

  /* ───────── Bildirim ───────── */
  function toast(text, kind) {
    var box = document.getElementById('pgToasts');
    var el = document.createElement('div');
    el.className = 'pg-toast ' + (kind === 'err' ? 'is-err' : kind === 'ok' ? 'is-ok' : kind === 'warn' ? 'is-warn' : '');
    el.setAttribute('role', kind === 'err' ? 'alert' : 'status');
    el.innerHTML = '<i class="ti ' + (kind === 'err' ? 'ti-alert-triangle' : kind === 'warn' ? 'ti-eye-off' : 'ti-check') + '"></i><span>' + esc(text) + '</span>';
    box.appendChild(el);
    setTimeout(function () { el.classList.add('is-out'); setTimeout(function () { el.remove(); }, 300); }, kind === 'err' ? 5200 : kind === 'warn' ? 6500 : 2800);
  }

  // Taslağa alınan sayfa bir menüde bağlıysa sitede o menü bağlantısı gizlenir: kullanıcı nedenini bilsin.
  function menuNotice(res) {
    var names = (res && res.menu_hidden) || [];
    if (!names.length) return;
    toast('Menüde gizlendi: ' + names.map(function (n) { return '“' + n + '”'; }).join(', ') + '. Sayfa yeniden yayınlanınca menüde görünür.', 'warn');
  }

  /* ───────── Sunucu çağrısı ───────── */
  function api(method, url, body) {
    return fetch(url, {
      method: method,
      credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: body === undefined ? undefined : JSON.stringify(body)
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) {
        if (!r.ok) throw new Error(data.message || (r.status === 403 ? 'Bu işlem için yetkiniz yok.' : r.status === 419 ? 'Oturum süresi doldu; sayfayı yenileyin.' : 'İşlem tamamlanamadı (' + r.status + ').'));
        return data;
      });
    });
  }

  /* ───────── Durum ───────── */
  var open = new Set();
  try { open = new Set(JSON.parse(localStorage.getItem(KEY) || '[]')); } catch (e) { /* özel pencere */ }
  function saveOpen() { try { localStorage.setItem(KEY, JSON.stringify(Array.from(open))); } catch (e) { /* yok say */ } }

  var query = '';
  var filter = 'all';
  var sortables = [];

  function nodes() { return $$('.pg-node', tree); }
  function isFiltering() { return query !== '' || filter !== 'all'; }

  /* ───────── Aç / kapat ───────── */
  function setOpen(li, on, persist) {
    li.classList.toggle('is-open', on);
    var caret = own(li, '.pg-caret');
    if (caret) caret.setAttribute('aria-expanded', on ? 'true' : 'false');
    if (persist) { on ? open.add(li.dataset.id) : open.delete(li.dataset.id); saveOpen(); }
  }

  tree.addEventListener('click', function (e) {
    var caret = e.target.closest('.pg-caret');
    if (caret && !caret.classList.contains('pg-caret--none')) {
      var li = caret.closest('.pg-node');
      setOpen(li, !li.classList.contains('is-open'), !isFiltering());
    }
  });

  function bulkOpen(on) {
    nodes().forEach(function (li) {
      if (!li.classList.contains('has-kids') || li.classList.contains('is-hidden')) return;
      setOpen(li, on, false);
      if (!isFiltering()) { on ? open.add(li.dataset.id) : open.delete(li.dataset.id); }
    });
    if (!isFiltering()) saveOpen();
  }
  document.getElementById('pgExpand').addEventListener('click', function () { bulkOpen(true); });
  document.getElementById('pgCollapse').addEventListener('click', function () { bulkOpen(false); });

  /* ───────── Arama ve süzgeç ───────── */
  function matches(li, q) {
    var st = li.dataset.status;
    if (filter === 'active' && st !== 'active') return false;
    if (filter === 'draft' && st === 'active') return false;
    if (filter === 'empty' && !(li.dataset.empty === '1' && st === 'active')) return false;
    if (q === '') return true;
    return lower(li.dataset.title).indexOf(q) !== -1 || lower(li.dataset.path).indexOf(q) !== -1;
  }

  function mark(text, q) {
    if (!q) return esc(text);
    var i = lower(text).indexOf(q);
    if (i === -1) return esc(text);
    return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
  }

  function apply() {
    var q = lower(query.trim());
    var filtering = q !== '' || filter !== 'all';
    var shown = 0;

    function walk(ul) {
      var any = false;
      Array.prototype.forEach.call(ul.children, function (li) {
        if (!li.classList.contains('pg-node')) return;
        var sub = $(':scope > .pg-children', li);
        var kidAny = sub ? walk(sub) : false;
        var self = matches(li, q);
        var visible = self || kidAny;
        li.classList.toggle('is-hidden', !visible);
        if (self) shown++;
        if (li.classList.contains('has-kids')) setOpen(li, filtering ? kidAny : open.has(li.dataset.id), false);
        var t = own(li, '.pg-title'), p = own(li, '.pg-path');
        if (t) t.innerHTML = mark(li.dataset.title, self ? q : '');
        if (p) p.innerHTML = mark(li.dataset.path, self ? q : '');
        any = any || visible;
      });
      return any;
    }
    walk(tree);

    sortables.forEach(function (s) { s.option('disabled', filtering); });
    document.getElementById('pgEmpty').hidden = shown > 0 || nodes().length === 0;
    var total = nodes().length;
    document.getElementById('pgSummary').textContent = filtering ? shown + ' / ' + total + ' sayfa gösteriliyor' : total + ' sayfa';
    syncPickAll();
  }

  var searchEl = document.getElementById('pgSearch');
  var timer;
  searchEl.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { query = searchEl.value; apply(); }, 90); });
  searchEl.addEventListener('keydown', function (e) { if (e.key === 'Escape') { searchEl.value = ''; query = ''; apply(); searchEl.blur(); } });
  document.addEventListener('keydown', function (e) {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    var t = e.target;
    if (t && (/^(input|textarea|select)$/i.test(t.tagName) || t.isContentEditable)) return;
    e.preventDefault();
    searchEl.focus();
    searchEl.select();
  });

  $$('.pg-filter').forEach(function (b) {
    b.addEventListener('click', function () {
      filter = b.dataset.filter;
      $$('.pg-filter').forEach(function (x) { var on = x === b; x.classList.toggle('is-active', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
      apply();
    });
  });
  document.getElementById('pgReset').addEventListener('click', function () {
    searchEl.value = ''; query = ''; filter = 'all';
    $$('.pg-filter').forEach(function (x) { x.classList.toggle('is-active', x.dataset.filter === 'all'); });
    apply();
  });

  function recount() {
    var all = nodes();
    var active = all.filter(function (l) { return l.dataset.status === 'active'; });
    var empty = active.filter(function (l) { return l.dataset.empty === '1'; });
    document.getElementById('cntAll').textContent = all.length;
    document.getElementById('cntActive').textContent = active.length;
    document.getElementById('cntDraft').textContent = all.length - active.length;
    document.getElementById('cntEmpty').textContent = empty.length;
    var warn = $('.pg-filter--warn');
    warn.hidden = empty.length === 0 && filter !== 'empty';
  }

  /* ───────── Yayın durumu ───────── */
  function paintStatus(li, status) {
    var live = status === 'active';
    li.dataset.status = status;
    li.classList.toggle('is-draft', !live);
    var label = own(li, '.pg-switch__label');
    if (label) label.textContent = live ? 'Yayında' : 'Taslak';
    var box = own(li, '.pg-toggle');
    if (box) box.checked = live;
  }

  tree.addEventListener('change', function (e) {
    var box = e.target;
    if (box.classList.contains('pg-toggle')) {
      var li = box.closest('.pg-node');
      var want = box.checked ? 'active' : 'draft';
      var before = want === 'active' ? 'draft' : 'active';
      paintStatus(li, want);
      recount();
      api('PATCH', app.dataset.urlStatus.replace('__ID__', li.dataset.id), { status: want })
        .then(function (res) { toast('“' + li.dataset.title + '” ' + (want === 'active' ? 'yayına alındı' : 'taslağa alındı'), 'ok'); menuNotice(res); apply(); })
        .catch(function (err) { paintStatus(li, before); recount(); toast(err.message, 'err'); });
    } else if (box.classList.contains('pg-check')) {
      refreshBulk();
    }
  });

  /* ───────── Seçim ve toplu işlem ───────── */
  var pickAll = document.getElementById('pgPickAll');
  var bulkBar = document.getElementById('pgBulk');

  function selectedNodes() { return nodes().filter(function (li) { var c = own(li, '.pg-check'); return c && c.checked; }); }
  function visibleRows() { return nodes().filter(function (li) { var r = $(':scope > .pg-row', li); return r && r.offsetParent !== null && own(li, '.pg-check'); }); }

  function syncPickAll() {
    var rows = visibleRows();
    var picked = rows.filter(function (li) { return own(li, '.pg-check').checked; }).length;
    pickAll.checked = rows.length > 0 && picked === rows.length;
    pickAll.indeterminate = picked > 0 && picked < rows.length;
  }
  function refreshBulk() {
    var n = selectedNodes().length;
    bulkBar.hidden = n === 0;
    document.getElementById('pgBulkN').textContent = n;
    syncPickAll();
  }
  pickAll.addEventListener('change', function () {
    visibleRows().forEach(function (li) { own(li, '.pg-check').checked = pickAll.checked; });
    refreshBulk();
  });
  document.getElementById('pgBulkClear').addEventListener('click', function () {
    nodes().forEach(function (li) { var c = own(li, '.pg-check'); if (c) c.checked = false; });
    refreshBulk();
  });

  bulkBar.addEventListener('click', function (e) {
    var b = e.target.closest('[data-bulk]');
    if (!b) return;
    var action = b.dataset.bulk;
    var picked = selectedNodes();
    if (!picked.length) return;
    if (action === 'delete') { askDelete(picked); return; }
    runBulk(action, picked);
  });

  function runBulk(action, picked) {
    api('POST', app.dataset.urlBulk, { action: action, ids: picked.map(function (li) { return +li.dataset.id; }) })
      .then(function (res) {
        if (action === 'delete') {
          picked.forEach(function (li) { if (li.isConnected) li.remove(); });
          nodes().forEach(function (li) { fixCaret(li); });
        } else {
          picked.forEach(function (li) { if (!(li.dataset.type === 'home' && action === 'draft')) paintStatus(li, action === 'publish' ? 'active' : 'draft'); });
        }
        var msg = res.done + ' sayfa ' + (action === 'delete' ? 'silindi (Çöp Kutusu\'ndan geri alınabilir)' : action === 'publish' ? 'yayına alındı' : 'taslağa alındı');
        if (res.skipped) msg += ' · ' + res.skipped + ' sayfa atlandı (yetki yok ya da ana sayfa)';
        toast(msg, 'ok');
        menuNotice(res);
        $$('.pg-check:checked', tree).forEach(function (c) { c.checked = false; });
        refreshBulk(); recount(); apply();
      })
      .catch(function (err) { toast(err.message, 'err'); });
  }

  /* ───────── Silme ───────── */
  var modalEl = document.getElementById('pgDeleteModal');
  var pendingDelete = [];
  function modal() { return window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(modalEl) : null; }

  function askDelete(list) {
    pendingDelete = list;
    var kids = list.reduce(function (n, li) { return n + (+li.dataset.kids || 0); }, 0);
    document.getElementById('pgDeleteTitle').textContent = list.length === 1 ? '“' + list[0].dataset.title + '” silinsin mi?' : list.length + ' sayfa silinsin mi?';
    document.getElementById('pgDeleteText').textContent =
      (kids > 0 ? 'Bu sayfaların ' + kids + ' alt sayfası da birlikte silinecek. ' : '') +
      'Silinen sayfalar Çöp Kutusu\'na taşınır ve oradan geri alınabilir.';
    var m = modal();
    if (m) m.show(); else if (window.confirm('Silinsin mi?')) confirmDelete();
  }

  function fixCaret(li) {
    if (!li.classList.contains('has-kids')) return;
    var sub = $(':scope > .pg-children', li);
    if (sub && sub.querySelector('.pg-node')) return;
    li.classList.remove('has-kids', 'is-open');
    var caret = own(li, '.pg-caret');
    if (caret) { caret.className = 'pg-caret pg-caret--none'; caret.innerHTML = ''; caret.removeAttribute('aria-expanded'); }
    var count = own(li, '.pg-chip--count');
    if (count) count.remove();
  }

  function confirmDelete() {
    var list = pendingDelete.slice();
    var m = modal();
    var btn = document.getElementById('pgDeleteOk');
    btn.disabled = true;

    if (list.length > 1) {
      runBulk('delete', list);
      btn.disabled = false;
      if (m) m.hide();
      return;
    }
    var li = list[0];
    api('DELETE', app.dataset.urlDelete.replace('__ID__', li.dataset.id), { with_children: 1 })
      .then(function () {
        var parent = li.parentNode.closest('.pg-node');
        li.remove();
        if (parent) { fixCaret(parent); }
        toast('“' + li.dataset.title + '” silindi', 'ok');
        recount(); refreshBulk(); apply();
      })
      .catch(function (err) { toast(err.message, 'err'); })
      .then(function () { btn.disabled = false; if (m) m.hide(); });
  }
  document.getElementById('pgDeleteOk').addEventListener('click', confirmDelete);

  tree.addEventListener('click', function (e) {
    var del = e.target.closest('.pg-delete');
    if (del) { askDelete([del.closest('.pg-node')]); }
  });

  /* ───────── Çoğalt / dil sürümü (POST + yönlendirme) ───────── */
  var postForm = document.getElementById('pgPostForm');
  tree.addEventListener('click', function (e) {
    var b = e.target.closest('[data-post]');
    if (!b) return;
    if (b.dataset.confirm && !window.confirm(b.dataset.confirm)) return;
    postForm.action = b.dataset.post;
    postForm.submit();
  });

  /* ───────── Sürükle-bırak sıralama ───────── */
  function saveOrder(ul) {
    var ids = Array.prototype.filter.call(ul.children, function (li) { return li.matches('.pg-node:not(.pg-pinned)'); })
      .map(function (li) { return +li.dataset.id; });
    api('POST', app.dataset.urlReorder, { parent: +ul.dataset.parent || null, ids: ids })
      .then(function () { toast('Sıra kaydedildi', 'ok'); })
      .catch(function (err) { toast(err.message + ' Sayfa yenileniyor…', 'err'); setTimeout(function () { location.reload(); }, 1400); });
  }

  if (window.Sortable) {
    $$('.pg-tree, .pg-children', app).forEach(function (ul) {
      sortables.push(window.Sortable.create(ul, {
        handle: '.pg-drag',
        draggable: '.pg-node:not(.pg-pinned)',
        animation: 160,
        ghostClass: 'pg-ghost',
        chosenClass: 'pg-chosen',
        forceFallback: false,
        onMove: function (evt) { return !evt.related.classList.contains('pg-pinned'); },
        onEnd: function (evt) { if (evt.oldIndex !== evt.newIndex) saveOrder(evt.to); }
      }));
    });
  }

  /* ───────── Başlangıç ───────── */
  // ?durum=taslak|yayinda|bos ile gelinirse (panel kısayolları): süzgeci baştan uygula.
  var wanted = { taslak: 'draft', yayinda: 'active', bos: 'empty' }[new URLSearchParams(location.search).get('durum')];
  if (wanted) {
    filter = wanted;
    $$('.pg-filter').forEach(function (x) { x.classList.toggle('is-active', x.dataset.filter === wanted); });
  }

  // #p123 ile gelinirse (kayıttan dönüş): dalı aç, satırı kısaca vurgula.
  var m = /^#p(\d+)$/.exec(location.hash);
  if (m) {
    var target = document.getElementById('p' + m[1]);
    if (target) {
      var up = target.parentNode.closest('.pg-node');
      while (up) { open.add(up.dataset.id); up = up.parentNode.closest('.pg-node'); }
      saveOpen();
    }
  }
  apply();
  if (m && document.getElementById('p' + m[1])) {
    var row = $(':scope > .pg-row', document.getElementById('p' + m[1]));
    row.scrollIntoView({ block: 'center' });
    row.style.transition = 'background 1.6s';
    row.style.background = 'rgba(115,103,240,.22)';
    setTimeout(function () { row.style.background = ''; }, 1600);
  }
})();
