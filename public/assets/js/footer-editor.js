/*
 * Ayarlar › Footer düzenleyicisi. Düzen tek bir nesnedir (App\Support\FooterLayout biçimi); her değişiklik nesneye yazılır,
 * önizleme sunucuda gerçek şablonla çizilir, Kaydet nesneyi JSON olarak gönderir.
 */
(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const iconButton = (act, icon, label, cls) => `<button type="button" class="btn btn-sm btn-icon btn-text-${cls || 'secondary'}" data-act="${act}" title="${label}" aria-label="${label}"><i class="ti ${icon}"></i></button>`;

  function init(root, cfg) {
    const layout = cfg.layout;
    const $ = (sel) => root.querySelector(sel);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let selected = null; // seçili içerik ya da sütun nesnesi
    let dirty = !!cfg.dirty;
    const mediaUrls = {};

    const records = [...cfg.categories, ...cfg.products];
    const recordOf = (link) => records.find((r) => r.type === link.type && r.item_id === link.item_id);
    const linkName = (link) => link.label || (link.type ? recordOf(link)?.name : '') || '';
    const columnOf = (widget) => layout.columns.find((c) => c.widgets.includes(widget));

    // ---------------------------------------------------------------- önizleme

    const frame = $('[data-preview] iframe');
    let device = 1280, timer = null, turn = 0;

    function fit() {
      const box = $('[data-preview]');
      const doc = frame.contentDocument;
      if (!doc || !doc.body) return;
      const scale = Math.min(1, box.clientWidth / device);
      frame.style.width = device + 'px';
      const height = Math.ceil(doc.querySelector('.footer')?.getBoundingClientRect().height || 200);
      frame.style.height = height + 'px';
      frame.style.transform = `scale(${scale})`;
      frame.style.marginLeft = Math.max(0, (box.clientWidth - device * scale) / 2) + 'px';
      box.style.height = Math.ceil(height * scale) + 'px';
    }

    function preview() {
      const mine = ++turn;
      fetch(cfg.preview, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ layout }),
      }).then((r) => { if (!r.ok) throw new Error(r.status); return r.text(); })
        .then((html) => { if (mine === turn) frame.srcdoc = html; })
        .catch(() => { /* önizleme gelmezse düzenleme sürer; kayıt sunucuda ayrıca denetlenir */ });
    }

    frame.addEventListener('load', () => { fit(); frame.contentDocument?.fonts?.ready.then(fit); });
    window.addEventListener('resize', fit);
    root.querySelectorAll('[data-device]').forEach((b) => b.addEventListener('click', () => {
      device = +b.dataset.device;
      root.querySelectorAll('[data-device]').forEach((x) => x.classList.toggle('active', x === b));
      frame.style.width = device + 'px';
      requestAnimationFrame(fit);
    }));

    function changed() {
      dirty = true;
      clearTimeout(timer);
      timer = setTimeout(preview, 350);
    }

    // ---------------------------------------------------------------- sütunlar

    function summary(w) {
      if (w.type === 'menu') return `${w.links.length} bağlantı`;
      if (w.type === 'products') return cfg.productLists[w.list];
      if (w.type === 'contact') return w.items.map((i) => cfg.contactItems[i]).join(', ') || 'Seçim yok';
      if (w.type === 'text') return w.text || 'Boş';
      if (w.type === 'logo') return (w.image ? 'Seçilen görsel' : 'Site logosu') + ` · ${w.width} px`;
      return cfg.widgets[w.type][2];
    }

    function drawColumns() {
      const total = layout.columns.reduce((sum, c) => sum + c.width, 0);
      $('[data-count]').innerHTML = Array.from({ length: cfg.maxColumns }, (_, i) =>
        `<button type="button" class="btn btn-outline-primary ${layout.columns.length === i + 1 ? 'active' : ''}" data-columns="${i + 1}" aria-pressed="${layout.columns.length === i + 1}">${i + 1}</button>`).join('');
      const box = $('[data-cols]');
      box.innerHTML = '';
      layout.columns.forEach((column, i) => {
        const el = document.createElement('div');
        el.className = 'fe-col' + (selected === column ? ' is-on' : '');
        el.style.flexGrow = column.width;
        el._item = column;
        el.innerHTML = `<div class="fe-col__head"><i class="ti ti-grip-vertical fe-grip" data-col-grip title="Sütunu taşı"></i><b>Sütun ${i + 1} <small class="text-muted">%${Math.round(column.width / total * 100)}</small></b>
            ${iconButton('column', 'ti-adjustments-horizontal', 'Sütun genişliği ve hizalama')}${layout.columns.length > 1 ? iconButton('remove-column', 'ti-trash', 'Sütunu sil', 'danger') : ''}</div>
          <ul class="fe-list"></ul>
          <div class="fe-add dropdown"><button type="button" class="btn btn-sm btn-label-primary w-100" data-bs-toggle="dropdown" data-bs-boundary="viewport" data-bs-popper-config='{"strategy":"fixed"}'><i class="ti ti-plus me-1"></i>İçerik ekle</button>
            <ul class="dropdown-menu">${Object.entries(cfg.widgets).map(([type, [name, icon, help]]) => `<li><button type="button" class="dropdown-item" data-add="${type}"><i class="ti ${icon} me-1"></i>${esc(name)}<small class="d-block text-muted">${esc(help)}</small></button></li>`).join('')}</ul></div>`;
        const list = el.querySelector('.fe-list');
        column.widgets.forEach((w) => {
          const li = document.createElement('li');
          li.className = 'fe-w' + (selected === w ? ' is-on' : '');
          li._item = w;
          li.innerHTML = `<i class="ti ti-grip-vertical fe-grip" data-w-grip title="Sürükleyin"></i><button type="button" class="fe-w__open" data-act="open"><b>${esc(w.title || cfg.widgets[w.type][0])}</b><span>${esc(summary(w))}</span></button>${iconButton('remove', 'ti-trash', 'Sil', 'danger')}`;
          list.appendChild(li);
        });
        Sortable.create(list, { group: 'fe-widgets', handle: '[data-w-grip]', animation: 150, ghostClass: 'is-ghost', onEnd: readOrder });
        box.appendChild(el);
      });
    }

    // Sürükleme bitince sıra ekrandan okunur.
    function readOrder() {
      layout.columns = [...$('[data-cols]').children].map((el) => {
        el._item.widgets = [...el.querySelectorAll('.fe-w')].map((li) => li._item);
        return el._item;
      });
      setTimeout(() => { drawColumns(); changed(); });
    }
    Sortable.create($('[data-cols]'), { handle: '[data-col-grip]', animation: 150, ghostClass: 'is-ghost', onEnd: readOrder });

    // Silinen sütunun içerikleri kaybolmaz, yanındaki sütuna geçer.
    function removeColumn(index) {
      const [gone] = layout.columns.splice(index, 1);
      layout.columns[Math.max(0, index - 1)].widgets.push(...gone.widgets);
      if (selected === gone) selected = null;
    }

    function newWidget(type) {
      const base = { type, title: '' };
      return {
        logo: () => ({ type, image: 0, width: 150, url: '' }),
        text: () => ({ ...base, text: '' }),
        menu: () => ({ ...base, links: [] }),
        products: () => ({ ...base, list: 'categories', category_id: cfg.categories[0]?.item_id || 0 }),
        contact: () => ({ ...base, items: Object.keys(cfg.contactItems) }),
        social: () => base,
      }[type]();
    }

    // ---------------------------------------------------------------- bağlantı listesi (menü içeriği ve alt satır)

    function linkList(host, owner) {
      const groups = {};
      cfg.links.forEach((l, i) => { (groups[l.group] ??= []).push(`<option value="l${i}">${esc(l.label)}</option>`); });
      records.forEach((r, i) => { (groups[r.type === 'product' ? 'Ürün' : 'Ürün kategorisi'] ??= []).push(`<option value="r${i}">${esc(r.name)}${r.draft ? ' (taslak)' : ''}</option>`); });
      host.innerHTML = `<label class="form-label">Bağlantılar</label><ul class="fe-links"></ul>
        <div class="d-flex flex-wrap gap-2"><select class="form-select form-select-sm w-auto mw-100" aria-label="Sayfa ya da ürün ekle"><option value="">Sayfa ya da ürün ekle…</option>${Object.entries(groups).map(([g, o]) => `<optgroup label="${esc(g)}">${o.join('')}</optgroup>`).join('')}</select>
        <button type="button" class="btn btn-sm btn-label-primary"><i class="ti ti-plus me-1"></i>Özel bağlantı</button></div>`;
      const ul = host.querySelector('ul');
      const touch = () => { drawColumns(); changed(); };

      const draw = () => {
        ul.innerHTML = '';
        owner.links.forEach((link) => {
          const li = document.createElement('li');
          li.className = 'fe-link';
          li._item = link;
          const record = link.type ? recordOf(link) : null;
          li.innerHTML = `<i class="ti ti-grip-vertical fe-grip" title="Sürükleyin"></i>
            <input type="text" class="form-control form-control-sm" data-k="label" maxlength="160" aria-label="Bağlantı yazısı" value="${esc(link.label)}" placeholder="${esc(record ? record.name : 'Yazı')}">
            ${link.type
              ? `<span class="fe-link__ref" title="${esc(record?.url || '')}">${record ? `${link.type === 'product' ? 'Ürün' : 'Kategori'}: ${esc(record.url)}${record.draft ? ' (taslak, sitede gizli)' : ''}` : 'Kayıt silinmiş, sitede görünmez'}</span>`
              : `<input type="text" class="form-control form-control-sm" data-k="url" maxlength="500" aria-label="Adres" value="${esc(link.url)}" placeholder="/sayfa ya da https://…">`}
            ${iconButton('drop-link', 'ti-trash', 'Bağlantıyı sil', 'danger')}`;
          li.addEventListener('input', (e) => { link[e.target.dataset.k] = e.target.value; changed(); });
          li.querySelector('[data-act]').addEventListener('click', () => { owner.links.splice(owner.links.indexOf(link), 1); draw(); touch(); });
          ul.appendChild(li);
        });
      };
      Sortable.create(ul, { handle: '.fe-grip', animation: 150, ghostClass: 'is-ghost', onEnd: () => { owner.links = [...ul.children].map((li) => li._item); changed(); } });
      host.querySelector('select').addEventListener('change', (e) => {
        const i = +e.target.value.slice(1);
        if (e.target.value[0] === 'l') owner.links.push({ label: cfg.links[i].label, url: cfg.links[i].url });
        else if (e.target.value) owner.links.push({ type: records[i].type, item_id: records[i].item_id, label: '' });
        e.target.value = '';
        draw(); touch();
      });
      host.querySelector('button.btn-label-primary').addEventListener('click', () => {
        owner.links.push({ label: '', url: '' });
        draw(); touch();
        ul.lastChild.querySelector('input').focus();
      });
      draw();
    }

    // ---------------------------------------------------------------- seçili içeriğin alanları

    function drawPanel() {
      const box = $('[data-panel]');
      box.hidden = !selected;
      if (!selected) { box.innerHTML = ''; return; }
      const s = selected;
      const head = (title) => `<div class="d-flex align-items-center justify-content-between mb-3"><h6 class="mb-0">${esc(title)}</h6>${iconButton('close-panel', 'ti-x', 'Kapat')}</div>`;

      if (!s.type) {
        box.innerHTML = head(`Sütun ${layout.columns.indexOf(s) + 1}`) + `<div class="row g-3"><div class="col-md-6"><label class="form-label" for="fe-width">Genişlik</label><input id="fe-width" type="range" class="form-range" min="0.5" max="3" step="0.1" value="${s.width}"><div class="form-text">Diğer sütunlara göre oranı.</div></div>
          <div class="col-md-6"><label class="form-label" for="fe-align">Hizalama</label><select id="fe-align" class="form-select">${[['left', 'Sola'], ['center', 'Ortaya'], ['right', 'Sağa']].map(([v, t]) => `<option value="${v}" ${s.align === v ? 'selected' : ''}>${t}</option>`).join('')}</select></div></div>`;
        box.querySelector('#fe-width').addEventListener('input', (e) => { s.width = +e.target.value; drawColumns(); changed(); });
        box.querySelector('#fe-align').addEventListener('change', (e) => { s.align = e.target.value; changed(); });
        return;
      }

      const title = s.type === 'logo' ? '' : `<div class="mb-3"><label class="form-label" for="fe-title">Başlık</label><input id="fe-title" type="text" class="form-control" maxlength="80" data-k="title" value="${esc(s.title)}"></div>`;
      const body = {
        logo: () => `<div class="row g-3"><div class="col-md-5"><div class="fe-logo"><img alt="" src="${esc(s.image ? mediaUrls[s.image] || '' : cfg.logo)}"></div>
            <div class="d-flex flex-wrap gap-2 mt-2"><button type="button" class="btn btn-sm btn-outline-primary" data-pick><i class="ti ti-photo me-1"></i>Görsel seç</button><button type="button" class="btn btn-sm btn-label-secondary" data-site-logo ${s.image ? '' : 'hidden'}>Site logosunu kullan</button></div></div>
          <div class="col-md-7"><label class="form-label" for="fe-logo-w">Genişlik: <output>${s.width}</output> px</label><input id="fe-logo-w" type="range" class="form-range" min="40" max="480" step="5" value="${s.width}">
            <label class="form-label mt-3" for="fe-logo-u">Tıklanınca açılacak adres</label><input id="fe-logo-u" type="text" class="form-control" data-k="url" value="${esc(s.url)}" placeholder="Boşsa tıklanmaz"></div></div>`,
        text: () => `<label class="form-label" for="fe-text">Yazı</label><textarea id="fe-text" class="form-control" rows="4" maxlength="2000" data-k="text">${esc(s.text)}</textarea><div class="form-text">Yeni paragraf için boş satır bırakın.</div>`,
        menu: () => '<div data-links></div>',
        products: () => `<div class="row g-3"><div class="col-md-6"><label class="form-label" for="fe-list">Listelenecekler</label><select id="fe-list" class="form-select">${Object.entries(cfg.productLists).map(([v, t]) => `<option value="${v}" ${s.list === v ? 'selected' : ''}>${esc(t)}</option>`).join('')}</select></div>
          <div class="col-md-6" data-cat ${s.list === 'category' ? '' : 'hidden'}><label class="form-label" for="fe-cat">Kategori</label><select id="fe-cat" class="form-select"><option value="0">Seçin…</option>${cfg.categories.map((c) => `<option value="${c.item_id}" ${s.category_id === c.item_id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}</select></div></div>
          <div class="form-text">Yeni ürünler kendiliğinden eklenir. Elle seçmek için "Menü" içeriğini kullanın.</div>`,
        contact: () => Object.entries(cfg.contactItems).map(([k, t]) => `<div class="form-check"><input class="form-check-input" type="checkbox" id="fe-c-${k}" value="${k}" ${s.items.includes(k) ? 'checked' : ''}><label class="form-check-label" for="fe-c-${k}">${esc(t)}</label></div>`).join('') + '<div class="form-text">Bilgiler Ayarlar › Genel\'den gelir.</div>',
        social: () => '<div class="form-text">Hesap adresleri Ayarlar › Sosyal Medya\'dan gelir.</div>',
      }[s.type]();
      box.innerHTML = head(cfg.widgets[s.type][0]) + title + body;

      box.querySelectorAll('[data-k]').forEach((input) => input.addEventListener('input', () => { s[input.dataset.k] = input.value; drawColumns(); changed(); }));
      if (s.type === 'menu') linkList(box.querySelector('[data-links]'), s);
      if (s.type === 'products') {
        box.querySelector('#fe-list').addEventListener('change', (e) => { s.list = e.target.value; box.querySelector('[data-cat]').hidden = s.list !== 'category'; drawColumns(); changed(); });
        box.querySelector('#fe-cat').addEventListener('change', (e) => { s.category_id = +e.target.value; changed(); });
      }
      if (s.type === 'contact') box.addEventListener('change', onContact);
      if (s.type === 'logo') {
        box.querySelector('#fe-logo-w').addEventListener('input', (e) => { s.width = +e.target.value; box.querySelector('output').textContent = s.width; drawColumns(); changed(); });
        box.querySelector('[data-pick]').addEventListener('click', () => window.BEMedia.openPicker({
          kind: 'image', current: s.image ? String(s.image) : '',
          onPick: ([m]) => { if (m) { s.image = +m.id; mediaUrls[m.id] = m.url; drawPanel(); drawColumns(); changed(); } },
        }));
        box.querySelector('[data-site-logo]').addEventListener('click', () => { s.image = 0; drawPanel(); drawColumns(); changed(); });
        if (s.image && !mediaUrls[s.image]) window.BEMedia.lookup(String(s.image)).then((m) => { if (m) { mediaUrls[s.image] = m.url; if (selected === s) box.querySelector('.fe-logo img').src = m.url; } });
      }
    }

    function onContact(e) {
      if (selected?.type !== 'contact' || e.target.type !== 'checkbox') return;
      selected.items = [...$('[data-panel]').querySelectorAll('input:checked')].map((i) => i.value);
      drawColumns(); changed();
    }

    function select(item) {
      selected = item;
      drawColumns();
      drawPanel();
      if (item) $('[data-panel]').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    root.addEventListener('click', (e) => {
      const count = e.target.closest('[data-columns]');
      if (count) {
        const n = +count.dataset.columns;
        while (layout.columns.length < n) layout.columns.push({ width: 1, align: 'left', widgets: [] });
        while (layout.columns.length > n) removeColumn(layout.columns.length - 1);
        drawColumns(); drawPanel(); changed();
        return;
      }
      const add = e.target.closest('[data-add]');
      if (add) {
        const w = newWidget(add.dataset.add);
        add.closest('.fe-col')._item.widgets.push(w);
        select(w); changed();
        return;
      }
      const act = e.target.closest('[data-act]')?.dataset.act;
      if (act === 'open') select(e.target.closest('.fe-w')._item);
      if (act === 'column') select(e.target.closest('.fe-col')._item);
      if (act === 'close-panel') select(null);
      if (act === 'remove') {
        const w = e.target.closest('.fe-w')._item;
        const column = columnOf(w);
        column.widgets.splice(column.widgets.indexOf(w), 1);
        select(selected === w ? null : selected); changed();
      }
      if (act === 'remove-column') {
        removeColumn(layout.columns.indexOf(e.target.closest('.fe-col')._item));
        drawColumns(); drawPanel(); changed();
      }
    });

    // ---------------------------------------------------------------- boşluk, alt satır, büyük yazı, renkler

    const gap = $('[data-gap]');
    const showGap = () => { $('[data-gap-out]').textContent = layout.gap + ' px'; };
    gap.value = layout.gap;
    showGap();
    gap.addEventListener('input', () => { layout.gap = +gap.value; showGap(); changed(); });

    const toggle = (id, label, on) => `<div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" id="${id}" ${on ? 'checked' : ''}><label class="form-check-label" for="${id}">${label}</label></div>`;

    $('[data-bar]').innerHTML = `<h5 class="mb-3">Alt satır</h5>${toggle('fe-bar', 'Göster', layout.bar.show)}
      <div class="mb-3"><label class="form-label" for="fe-copy">Telif yazısı</label><input id="fe-copy" type="text" class="form-control" maxlength="300" value="${esc(layout.bar.text)}"><div class="form-text">{yıl} içinde bulunulan yılı, {site} site adını yazar.</div></div>
      <div class="mb-3" data-bar-links></div>${toggle('fe-bar-social', 'Sosyal medya ikonlarını göster', layout.bar.social)}`;
    $('#fe-bar').addEventListener('change', (e) => { layout.bar.show = e.target.checked; changed(); });
    $('#fe-copy').addEventListener('input', (e) => { layout.bar.text = e.target.value; changed(); });
    $('#fe-bar-social').addEventListener('change', (e) => { layout.bar.social = e.target.checked; changed(); });
    linkList($('[data-bar-links]'), layout.bar);

    $('[data-mark]').innerHTML = `<h5 class="mb-3">Büyük arka plan yazısı</h5>${toggle('fe-mark', 'Göster', layout.mark.show)}<label class="form-label" for="fe-mark-text">Yazı</label><input id="fe-mark-text" type="text" class="form-control" maxlength="40" value="${esc(layout.mark.text)}">`;
    $('#fe-mark').addEventListener('change', (e) => { layout.mark.show = e.target.checked; changed(); });
    $('#fe-mark-text').addEventListener('input', (e) => { layout.mark.text = e.target.value; changed(); });

    function drawColors() {
      $('[data-colors]').innerHTML = '<h5 class="mb-3">Renkler</h5>' + Object.entries(cfg.colors).map(([k, [label, value]]) =>
        `<div class="fe-color"><label for="fe-color-${k}">${esc(label)}</label><button type="button" class="btn btn-sm btn-text-secondary" data-clear="${k}" ${layout.colors[k] ? '' : 'hidden'}>Varsayılan</button><input type="color" class="form-control" id="fe-color-${k}" data-color="${k}" value="${esc(layout.colors[k] || value)}"></div>`).join('');
    }
    drawColors();
    $('[data-colors]').addEventListener('input', (e) => { const k = e.target.dataset.color; layout.colors[k] = e.target.value; root.querySelector(`[data-clear="${k}"]`).hidden = false; changed(); });
    $('[data-colors]').addEventListener('click', (e) => { const k = e.target.dataset.clear; if (k) { layout.colors[k] = ''; drawColors(); changed(); } });

    // ---------------------------------------------------------------- kayıt

    $('[data-form]').addEventListener('submit', () => { $('[data-json]').value = JSON.stringify(layout); dirty = false; });
    $('[data-reset]')?.addEventListener('submit', (e) => { if (!window.confirm(e.target.dataset.confirm)) e.preventDefault(); else dirty = false; });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    drawColumns();
    preview();
  }

  window.FooterEditor = { init };
})();
