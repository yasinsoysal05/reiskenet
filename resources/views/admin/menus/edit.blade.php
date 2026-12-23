@extends('layouts/layoutMaster')

@section('title', 'Menüler')

@section('vendor-script')
<script src="{{ asset('assets/vendor/libs/sortablejs/sortable.js') }}"></script>
@endsection

@section('page-style')
<style>
  .mb-tabs { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1.25rem; }
  .mb-tab { padding: .5rem 1rem; border-radius: 999px; border: 1px solid #d9dee3; background: #fff; color: #566a7f; font-size: .8125rem; font-weight: 600; text-decoration: none; }
  .mb-tab:hover { border-color: #696cff; color: #696cff; }
  .mb-tab.is-active { background: #696cff; border-color: #696cff; color: #fff; }
  .mb-pick { max-height: 420px; overflow-y: auto; margin: 0 -.25rem; }
  .mb-pick button { display: flex; align-items: center; gap: .5rem; width: 100%; padding: .45rem .5rem; border: 0; background: transparent; text-align: left; border-radius: .375rem; font-size: .8125rem; color: #566a7f; }
  .mb-pick button:hover { background: #f4f5ff; color: #696cff; }
  .mb-pick button i { opacity: .55; }
  .mb-tree, .mb-kids { list-style: none; margin: 0; padding: 0; min-height: 10px; }
  .mb-kids { margin: .5rem 0 0 1.75rem; padding-left: .75rem; border-left: 2px solid #e6e9f2; }
  .mb-item { background: #fff; border: 1px solid #e3e6ed; border-radius: .5rem; margin-bottom: .5rem; }
  .mb-row { display: flex; align-items: center; gap: .5rem; padding: .5rem .6rem; }
  .mb-grip { cursor: grab; color: #a1acb8; padding: 0 .15rem; }
  .mb-row input { border: 1px solid transparent; background: transparent; padding: .25rem .4rem; border-radius: .3rem; font-size: .875rem; min-width: 0; }
  .mb-row input:hover, .mb-row input:focus { border-color: #d9dee3; background: #fff; outline: none; }
  .mb-title { flex: 1 1 36%; font-weight: 600; color: #32475c; }
  .mb-url { flex: 1 1 36%; color: #8592a3; font-size: .8125rem !important; }
  .mb-item.is-ghost { opacity: .45; }
  .mb-empty { padding: 2rem 1rem; text-align: center; color: #8592a3; border: 2px dashed #e3e6ed; border-radius: .5rem; }
  .mb-sub-add { margin: .25rem 0 .6rem 1.75rem; }
  .mb-pick .mb-draft { margin-left: auto; flex: none; font-size: .65rem; font-weight: 600; padding: .1rem .4rem; border-radius: 999px; background: #fff2d6; color: #b06a00; }
  .mb-row { flex-wrap: wrap; }
  /* Durum satırı başlık / adres kutularını daraltmasın: öğenin altında, girintili ayrı satır. */
  .mb-state { display: none; align-items: center; gap: .35rem; order: 9; flex: 1 0 100%; padding: 0 0 .05rem 1.9rem; margin-top: -.2rem; }
  .mb-state.is-on { display: flex; }
  .mb-chip { display: inline-flex; align-items: center; gap: .25rem; font-size: .7rem; font-weight: 600; padding: .15rem .5rem; border-radius: 999px; white-space: nowrap; cursor: help; }
  .mb-chip--draft { background: #fff2d6; color: #b06a00; }
  .mb-chip--redirect { background: #e7f1ff; color: #2a6bd1; }
  .mb-chip--none { background: #f1f2f4; color: #8592a3; }
  .mb-act { border: 0; background: transparent; padding: .1rem .35rem; border-radius: .3rem; font-size: .72rem; font-weight: 600; color: #696cff; white-space: nowrap; text-decoration: none; }
  .mb-act:hover { background: #f4f5ff; color: #5f61e6; }
  .mb-act[disabled] { opacity: .5; pointer-events: none; }
  .mb-item.is-site-hidden > .mb-row .mb-title { color: #a1acb8; text-decoration: line-through; text-decoration-color: rgba(176, 106, 0, .45); }
  .mb-hidden-note { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; padding: .65rem .85rem; margin-bottom: 1rem; border-radius: .5rem; background: #fff8e8; border: 1px solid #ffe2a8; color: #7a4a00; font-size: .8125rem; }
  .mb-hidden-note strong { font-weight: 700; }
  .mb-hidden-note .btn { margin-left: auto; }
  /* Ürün / kategori öğeleri: ad ve adres kayıttan gelir; başlık kutusu boşken kaydın adı görünür. */
  .mb-img { width: 34px; height: 34px; flex: none; object-fit: contain; border-radius: .3rem; background: #f4f5f7; }
  .mb-pick .mb-img { width: 26px; height: 26px; }
  .mb-item[data-ref] > .mb-row .mb-title::placeholder { color: #32475c; opacity: 1; }
  .mb-item.is-site-hidden[data-ref] > .mb-row .mb-title::placeholder { color: #a1acb8; }
  .mb-ref { flex: 1 1 36%; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #8592a3; font-size: .8125rem; }
  .mb-ref b { font-weight: 600; color: #696cff; margin-right: .35rem; }
  .mb-item[data-ref] > .mb-kids { margin-right: .6rem; }
  .mb-mode { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .6rem; margin: .1rem 0 .6rem 1.75rem; font-size: .75rem; color: #8592a3; }
  .mb-chip--auto { background: #e8f8ee; color: #1f8a4c; }
  .mb-chip--manual { background: #ecebff; color: #5f61e6; }
  .mb-pick .mb-cat { font-weight: 600; color: #32475c; }
  .mb-pick .mb-prod { padding-left: 1.25rem; }
  .mb-pick .mb-in { margin-left: auto; flex: none; color: #1f8a4c; opacity: 1; display: none; }
  .mb-pick button.is-in .mb-in { display: inline; }
  .mb-pick .mb-draft + .mb-in { margin-left: .25rem; }
  .mb-item.is-flash { box-shadow: 0 0 0 3px rgba(105, 108, 255, .35); }
</style>
@endsection

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
    <div>
      <h4 class="mb-1 fw-bold" style="font-size:1.1rem">
        <i class="ti ti-layout-navbar-expand me-2" style="color:#696cff"></i>Menüler
        @if (count(\App\Support\Locales::all()) > 1)
          <span class="badge bg-label-{{ \App\Support\Locales::isBase($language) ? 'primary' : 'warning' }} ms-1 align-middle">{{ \App\Support\Locales::adminName($language) }}</span>
        @endif
      </h4>
      <p class="text-muted mb-0" style="font-size:.81rem">@if ($location === 'mega')Soldan kategori ve ürün seçin, sürükleyerek sıralayın. Ad, görsel, menü notu ve adres ürün kaydından gelir; ürün değişince menü de değişir.@else Soldan sayfa ya da ürün ekleyin, sürükleyerek sıralayın; başlık ve adresleri doğrudan düzenleyebilirsiniz.@endif</p>
    </div>
    <button id="mb-save" type="button" class="btn btn-sm btn-primary px-4"><i class="ti ti-device-floppy me-1"></i>Kaydet</button>
  </div>

  @if (session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
  @if (session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

  <div class="mb-tabs" role="tablist">
    @foreach ($locations as $key => $label)
      <a class="mb-tab {{ $key === $location ? 'is-active' : '' }}" href="{{ route('menus.index', ['konum' => $key]) }}">{{ $label }}</a>
    @endforeach
  </div>

  @if ($prefilledFrom)
    <div class="alert alert-warning mb-4" role="alert">
      {{ \App\Support\Locales::adminName($language) }} menü henüz kaydedilmedi. Başlangıç olarak {{ \App\Support\Locales::adminName($prefilledFrom) }} menü yüklendi:
      karşılığı olan sayfaların bağlantı ve başlıkları kendiliğinden çevrildi, diğer etiketleri çevirip <strong>Kaydet</strong>'e basın.
    </div>
  @endif

  @if ($prefilledFrom && $location === 'mega')
    <div class="alert alert-info py-2 mb-4" role="status">Kaydedene kadar sitedeki {{ \App\Support\Locales::adminName($language) }} mega menüde yayındaki bütün ürünler otomatik listelenir. Dil sürümü olmayan ürünler buraya alınmadı.</div>
  @elseif ($automatic)
    <div class="alert alert-info py-2 mb-4" role="status">Mega menü şu an otomatik: yayındaki bütün kategoriler ve ürünler görünür. Değişiklik yapıp kaydederseniz buradaki seçim geçerli olur.</div>
  @endif

  <form id="mb-form" method="POST" action="{{ route('menus.store') }}">
    @csrf
    <input type="hidden" name="konum" value="{{ $location }}">
    <input type="hidden" name="menu_json" id="mb-json">
  </form>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <input type="search" id="mb-search" class="form-control form-control-sm mb-3" placeholder="{{ $location === 'mega' ? 'Ürün ara…' : 'Sayfa ya da ürün ara…' }}">
          @if ($location !== 'mega')
          <h6 class="mb-2 text-uppercase text-muted" style="font-size:.7rem;letter-spacing:.08em">Sayfalar</h6>
          <div class="mb-pick" id="mb-pages">
            @foreach ($pages as $p)
              <button type="button" data-title="{{ $p['title'] }}" data-url="{{ $p['url'] }}" data-s="{{ mb_strtolower($p['title']) }}" style="padding-left:{{ .5 + $p['depth'] * 1 }}rem">
                <i class="ti ti-file-text"></i><span>{{ $p['title'] }}</span>
                @if ($p['draft'])<span class="mb-draft" title="Taslak sayfa: menüye eklenebilir, sitede yayınlanınca görünür">Taslak</span>@endif
              </button>
            @endforeach
          </div>
          @endif
          @if ($products->isNotEmpty() || $productCategories->isNotEmpty())
            <h6 class="{{ $location === 'mega' ? '' : 'mt-3' }} mb-2 text-uppercase text-muted" style="font-size:.7rem;letter-spacing:.08em">Ürünler</h6>
            <div class="mb-pick" id="mb-products" @if ($location === 'mega') style="max-height:640px" @endif></div>
          @endif
          @if ($categories->isNotEmpty())
            <h6 class="mt-3 mb-2 text-uppercase text-muted" style="font-size:.7rem;letter-spacing:.08em">Blog kategorileri</h6>
            <div class="mb-pick" id="mb-cats">
              @foreach ($categories as $c)
                <button type="button" data-title="{{ $c['title'] }}" data-url="{{ $c['url'] }}" data-s="{{ mb_strtolower($c['title']) }}"><i class="ti ti-tag"></i><span>{{ $c['title'] }}</span></button>
              @endforeach
            </div>
          @endif
          @if ($location !== 'mega')
          <h6 class="mt-3 mb-2 text-uppercase text-muted" style="font-size:.7rem;letter-spacing:.08em">Özel bağlantı</h6>
          <div class="row g-2">
            <div class="col-12"><input type="text" id="mb-c-title" class="form-control form-control-sm" placeholder="Başlık"></div>
            <div class="col-12"><input type="text" id="mb-c-url" class="form-control form-control-sm" placeholder="/adres, #bölüm ya da https://…"></div>
            <div class="col-12"><button type="button" id="mb-c-add" class="btn btn-sm btn-label-primary w-100"><i class="ti ti-plus me-1"></i>Menüye ekle</button></div>
          </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h6 class="mb-0">{{ $locations[$location] }} <small class="text-muted fw-normal">· {{ $location === 'mega' ? 'kategoriler ve altlarındaki ürünler' : ($depth > 1 ? 'iki seviye (açılır alt öğeler)' : 'tek seviye') }}</small></h6>
          <span class="badge bg-label-primary" id="mb-count"></span>
        </div>
        <div class="card-body">
          <div class="mb-hidden-note" id="mb-hidden" hidden>
            <span><i class="ti ti-eye-off me-1"></i><strong id="mb-hidden-count"></strong> taslak sayfaya bağlı, bu bağlantılar sitede görünmüyor. Sayfa yayınlanınca menüde kendiliğinden görünür.</span>
            <button type="button" class="btn btn-sm btn-warning" id="mb-publish-all"><i class="ti ti-world-upload me-1"></i>Sayfaları yayınla</button>
          </div>
          <ul class="mb-tree" id="mb-tree"></ul>
          <div class="mb-empty" id="mb-empty" hidden>{{ $location === 'mega' ? 'Kategori seçilmedi. Boş kaydederseniz yayındaki bütün kategoriler ve ürünler otomatik listelenir.' : 'Menü boş. Soldan sayfa ekleyin.' }}</div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('page-script')
<script>
(function () {
  var DATA = @json($editorData);
  var DEPTH = {{ $depth }};
  var MEGA = @json($location === 'mega');
  var PRODUCTS = @json($products);
  var CATEGORIES = @json($productCategories);
  var URLS = {
    status: @json(route('menus.linkStatus')),
    publish: @json(route('pages.status', ['page' => '__ID__'])),
    bulk: @json(route('pages.bulk'))
  };
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var tree = document.getElementById('mb-tree');
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); };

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

  // Ürün / kategori öğesi: başlık boşsa kaydın adı kullanılır, adres her zaman kayıttan gelir.
  function refHtml(ref) {
    var label = ref.type === 'product' ? 'Ürün' : 'Kategori';
    return '<input class="mb-title" type="text" value="' + esc(ref.title) + '" placeholder="' + esc(ref.name) + '" title="Boş bırakılırsa kaydın adı görünür">' +
      '<span class="mb-ref" title="' + esc(ref.url) + '"><b>' + label + '</b>' + esc(MEGA && ref.note ? ref.note : ref.url) + '</span>';
  }

  function itemHtml(d, sub) {
    var ref = d.ref;
    return '<li class="mb-item" data-sub="' + (sub ? 1 : 0) + '"' + (ref ? ' data-ref="' + ref.type + ':' + ref.id + '"' : '') + '>' +
      '<div class="mb-row">' +
        '<span class="mb-grip" title="Sürükleyin"><i class="ti ti-grip-vertical"></i></span>' +
        (ref && ref.image ? '<img class="mb-img" src="' + esc(ref.image) + '" alt="" loading="lazy">' : '') +
        (ref ? refHtml(Object.assign({}, ref, { title: d.title })) :
        '<input class="mb-title" type="text" value="' + esc(d.title) + '" placeholder="Başlık">' +
        '<input class="mb-url" type="text" value="' + esc(d.url) + '" placeholder="Adres">') +
        '<span class="mb-state" data-state></span>' +
        '<button type="button" class="btn btn-sm btn-icon btn-text-danger" data-del title="Kaldır"><i class="ti ti-trash"></i></button>' +
      '</div>' +
      (!sub && MEGA ? '<ul class="mb-kids"></ul><div class="mb-mode" data-mode></div>' : '') +
      (!sub && DEPTH > 1 && !MEGA ? '<ul class="mb-kids"></ul><div class="mb-sub-add"><button type="button" class="btn btn-xs btn-text-secondary" data-add-kid style="font-size:.75rem"><i class="ti ti-corner-down-right me-1"></i>Alt öğe ekle</button></div>' : '') +
    '</li>';
  }

  /* ---- Bağlantının sitedeki durumu: taslak sayfa (sitede gizli), eski adres, bağlantısız ---- */

  function kidsOf(li) { var k = li.querySelector(':scope > .mb-kids'); return k ? Array.prototype.slice.call(k.children) : []; }
  function urlOf(li) { return li._ref ? li._ref.url : li.querySelector(':scope > .mb-row .mb-url').value.trim(); }

  // Sitedeki karşılığı (SiteNavigation::menu ile aynı kural): taslak sayfaya giden öğe gizlenir; taslak üst öğe, görünür alt öğesi
  // varsa bağlantısız başlık olarak kalır; bütün alt öğeleri gizli olan "#" başlık da görünmez.
  function visibleKids(li) { return kidsOf(li).filter(function (k) { return !(k._status && k._status.state === 'draft'); }); }

  function paint(li) {
    var st = li._status || { state: 'other' };
    var box = li.querySelector(':scope > .mb-row [data-state]');
    var sub = li.dataset.sub === '1';
    var hasKids = kidsOf(li).length > 0;
    var html = '', hidden = false;

    if (li._ref) {
      var ref = li._ref;
      if (ref.state !== 'active') {
        hidden = true;
        html = '<span class="mb-chip mb-chip--draft" title="Sitede menüde görünmez; ' + (ref.state === 'draft' ? 'yayınlanınca' : 'çöp kutusundan geri alınınca') + ' kendiliğinden görünür."><i class="ti ti-eye-off"></i>' + (ref.state === 'draft' ? 'Taslak' : 'Çöp kutusunda') + ' · sitede gizli</span>' +
          (ref.edit ? '<a class="mb-act" href="' + esc(ref.edit) + '" target="_blank" rel="noopener" title="Kaydı düzenle"><i class="ti ti-external-link"></i></a>' : '');
      }
      paintMode(li);
    } else if (st.state === 'draft') {
      var asHeader = !sub && visibleKids(li).length > 0;
      hidden = !asHeader;
      html = '<span class="mb-chip mb-chip--draft" title="' + esc('“' + st.page.title + '” sayfası taslak. ' + (asHeader ? 'Alt öğeleri görünür; başlık sitede tıklanmaz.' : 'Bu öğe sitede menüde görünmez.') + ' Sayfa yayınlanınca kendiliğinden görünür.') + '"><i class="ti ti-eye-off"></i>' + (asHeader ? 'Taslak · başlık bağlantısız' : 'Taslak · sitede gizli') + '</span>' +
        '<button type="button" class="mb-act" data-publish="' + st.page.id + '">Yayınla</button>' +
        '<a class="mb-act" href="' + esc(st.page.edit) + '" target="_blank" rel="noopener" title="Sayfayı düzenle"><i class="ti ti-external-link"></i></a>';
    } else if (st.state === 'redirect') {
      html = '<span class="mb-chip mb-chip--redirect" title="' + esc('Eski adres: sitede ' + st.target + ' adresine yönlenir.') + '"><i class="ti ti-arrow-forward-up"></i>Eski adres</span>' +
        '<button type="button" class="mb-act" data-use="' + esc(st.target) + '" title="' + esc(st.target) + '">Yeni adresi yaz</button>';
    } else if (st.state === 'none' && !hasKids) {
      html = '<span class="mb-chip mb-chip--none" title="' + esc(!sub && DEPTH > 1 ? 'Adres yok: alt öğe ekleyin ya da adres yazın.' : 'Adres yok: öğe hiçbir yere gitmez.') + '"><i class="ti ti-link-off"></i>Bağlantı yok</span>';
    } else if (st.state === 'none' && hasKids && visibleKids(li).length === 0) {
      hidden = true;
      html = '<span class="mb-chip mb-chip--draft" title="Alt öğelerin hepsi taslak sayfalara gidiyor; başlık da sitede görünmez."><i class="ti ti-eye-off"></i>Sitede gizli (alt öğeler taslak)</span>';
    }
    box.innerHTML = html;
    box.classList.toggle('is-on', html !== '');
    li.classList.toggle('is-site-hidden', hidden);
  }

  /* ---- Mega menü: kategorinin ürünleri otomatik mi, elle mi seçildi ---- */

  function autoProducts(categoryId) {
    return PRODUCTS.filter(function (p) { return p.category === categoryId && p.in_menu && p.state === 'active'; })
      .map(function (p) { return { title: '', ref: p }; });
  }

  function paintMode(li) {
    var box = li.querySelector(':scope > [data-mode]');
    if (!box) return;
    box.innerHTML = li._auto
      ? '<span class="mb-chip mb-chip--auto">Otomatik</span><span>Yeni eklenen ürünler kendiliğinden gelir. Ürün ekler, çıkarır ya da sıralarsanız elle seçime geçer.</span>'
      : '<span class="mb-chip mb-chip--manual">Elle seçildi</span><span>' + (kidsOf(li).length ? 'Yalnızca bu ürünler görünür.' : 'Ürün yok: yalnızca “Kategoriyi aç” kartı görünür.') + '</span><button type="button" class="mb-act" data-auto>Otomatiğe dön</button>';
  }

  function setManual(li) { if (li && li._auto) { li._auto = false; paintMode(li); } }
  function tabOf(el) { return el.closest('.mb-kids') ? el.closest('.mb-kids').closest('.mb-item') : null; }
  function findRef(ref, within) { return (within || tree).querySelector('.mb-item[data-ref="' + ref.type + ':' + ref.id + '"]'); }

  function flash(li) {
    li.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    li.classList.add('is-flash');
    setTimeout(function () { li.classList.remove('is-flash'); }, 1200);
  }

  function pickRef(ref) {
    if (!MEGA) { addItem({ title: '', ref: ref }, tree); return; }
    var found = findRef(ref);
    if (found) { flash(found); return; }
    if (ref.type === 'product_category') { flash(addItem({ title: '', ref: ref, auto: true }, tree)); return; }
    // Ürün kendi kategorisinin altına eklenir; kategori menüde yoksa o da eklenir.
    var category = CATEGORIES.filter(function (c) { return c.id === ref.category; })[0];
    if (!category) { alert('Bu ürünün kategorisi yok. Önce ürün kaydında bir kategori seçin.'); return; }
    var tab = findRef(category) || addItem({ title: '', ref: category, auto: false }, tree);
    setManual(tab);
    flash(addItem({ title: '', ref: ref }, tab.querySelector('.mb-kids')));
  }

  function renderPicker() {
    var box = document.getElementById('mb-products');
    if (!box) return;
    var button = function (ref, cls) {
      return '<button type="button" class="' + cls + '" data-pick="' + ref.type + ':' + ref.id + '" data-s="' + esc(ref.name.toLowerCase()) + '">' +
        (ref.type === 'product' ? (ref.image ? '<img class="mb-img" src="' + esc(ref.image) + '" alt="" loading="lazy">' : '<i class="ti ti-package"></i>') : '<i class="ti ti-folder"></i>') +
        '<span>' + esc(ref.name) + '</span>' + (ref.state === 'draft' ? '<span class="mb-draft" title="Taslak: sitede yayınlanınca görünür">Taslak</span>' : '') +
        '<i class="ti ti-check mb-in" title="Menüde"></i></button>';
    };
    var list = function (id) { return PRODUCTS.filter(function (p) { return p.category === id; }).map(function (p) { return button(p, 'mb-prod'); }).join(''); };
    var known = CATEGORIES.map(function (c) { return c.id; });
    box.innerHTML = CATEGORIES.map(function (c) { return button(c, 'mb-cat') + list(c.id); }).join('') +
      PRODUCTS.filter(function (p) { return known.indexOf(p.category) === -1; }).map(function (p) { return button(p, ''); }).join('');
  }

  function items() { return Array.prototype.slice.call(tree.querySelectorAll('.mb-item')); }
  function drafts() { return items().filter(function (li) { return li._status && li._status.state === 'draft'; }); }

  function paintAll() {
    items().forEach(paint);
    var n = drafts().length;
    document.getElementById('mb-hidden').hidden = n === 0;
    document.getElementById('mb-hidden-count').textContent = n + ' öğe';
  }

  var checkTimer = {};
  var seq = 0;
  function check(lis) {
    lis = lis.filter(function (li) { return li && !li._ref; });
    if (!lis.length) return Promise.resolve();
    var mine = ++seq;
    lis.forEach(function (li) { li._seq = mine; });
    return api('POST', URLS.status, { urls: lis.map(urlOf) }).then(function (res) {
      (res.items || []).forEach(function (st, i) { if (lis[i] && lis[i]._seq === mine) lis[i]._status = st; });
      paintAll();
    }).catch(function () { /* durum gösterilemezse editör yine çalışır */ });
  }
  function checkSoon(li) {
    var key = li._key || (li._key = Math.random().toString(36).slice(2));
    clearTimeout(checkTimer[key]);
    checkTimer[key] = setTimeout(function () { check([li]); }, 350);
  }

  /* ---- Ağaç ---- */

  function makeSortable(list, isKids) {
    Sortable.create(list, {
      group: DEPTH > 1 ? 'menu' : 'menu-flat',
      handle: '.mb-grip',
      animation: 150,
      ghostClass: 'is-ghost',
      fallbackOnBody: true,
      swapThreshold: .65,
      onMove: function (evt) {
        // Alt öğesi olan ana öğe başka bir ana öğenin altına bırakılamaz (en fazla iki seviye).
        var dragged = evt.dragged;
        if (MEGA) {
          // Kategoriler üst seviyede, ürünler bir kategorinin altında kalır; bir kategoride aynı ürün iki kez olmaz.
          if ((dragged.dataset.sub === '1') !== evt.to.classList.contains('mb-kids')) return false;
          return evt.to === evt.from || dragged.dataset.sub !== '1' || !findRef(dragged._ref, evt.to);
        }
        if (evt.to.classList.contains('mb-kids') && dragged.querySelector('.mb-kids > .mb-item')) return false;
        return true;
      },
      onEnd: function (evt) {
        // Ana öğe ile alt öğe arasında taşınan öğenin seviyesi değişir (alt öğe ekleme düğmesi yalnızca ana öğede).
        var li = evt.item;
        if (MEGA && li.dataset.sub === '1' && (evt.from !== evt.to || evt.oldIndex !== evt.newIndex)) {
          setManual(evt.from.closest('.mb-item'));
          setManual(evt.to.closest('.mb-item'));
        }
        var sub = li.parentNode !== tree;
        if ((li.dataset.sub === '1') !== sub) {
          var d = { title: li.querySelector('.mb-title').value, url: urlOf(li), ref: li._ref, status: li._status, children: [] };
          var fresh = build(d, sub);
          li.parentNode.replaceChild(fresh, li);
        }
        refresh();
      }
    });
  }

  function build(d, sub) {
    var wrap = document.createElement('div');
    wrap.innerHTML = itemHtml(d, sub);
    var li = wrap.firstChild;
    li._status = d.status || null;
    li._ref = d.ref || null;
    li._auto = MEGA && !sub && !!d.auto;
    var kids = li.querySelector('.mb-kids');
    if (kids) { makeSortable(kids, true); (li._auto ? autoProducts(d.ref.id) : d.children || []).forEach(function (k) { kids.appendChild(build(k, true)); }); }
    return li;
  }

  function addItem(d, parentList) {
    var li = build(d, parentList !== tree);
    parentList.appendChild(li);
    if (!d.status && !d.ref) check([li]);
    refresh();
    return li;
  }

  function refresh() {
    var n = tree.querySelectorAll('.mb-item').length;
    document.getElementById('mb-count').textContent = MEGA ? tree.children.length + ' kategori · ' + (n - tree.children.length) + ' ürün' : n + ' öğe';
    document.querySelectorAll('#mb-products button').forEach(function (b) {
      b.classList.toggle('is-in', !!tree.querySelector('.mb-item[data-ref="' + b.dataset.pick + '"]'));
    });
    document.getElementById('mb-empty').hidden = n > 0;
    paintAll();
  }

  function collect(list) {
    return Array.prototype.map.call(list.children, function (li) {
      var row = li.querySelector(':scope > .mb-row');
      var kids = li.querySelector(':scope > .mb-kids');
      var title = row.querySelector('.mb-title').value.trim();
      if (li._ref) return { type: li._ref.type, item_id: li._ref.id, title: title, auto: li._auto, children: kids && !li._auto ? collect(kids) : [] };
      return {
        title: title,
        url: row.querySelector('.mb-url').value.trim(),
        children: kids ? collect(kids) : []
      };
    }).filter(function (i) { return i.title !== '' || i.item_id; });
  }

  function publish(ids, buttons) {
    buttons.forEach(function (b) { b.disabled = true; });
    var req = ids.length === 1
      ? api('PATCH', URLS.publish.replace('__ID__', ids[0]), { status: 'active' })
      : api('POST', URLS.bulk, { action: 'publish', ids: ids });
    return req.then(function () {
      var urls = [];
      drafts().forEach(function (li) {
        if (ids.indexOf(li._status.page.id) === -1) return;
        li._status = Object.assign({}, li._status, { state: 'page' });
        urls.push(urlOf(li).replace(/\/+$/, ''));
      });
      paintAll();
      // Soldaki sayfa listesindeki "Taslak" işaretleri de kalksın.
      document.querySelectorAll('#mb-pages button').forEach(function (b) {
        if (urls.indexOf(b.dataset.url.replace(/\/+$/, '')) !== -1) { var t = b.querySelector('.mb-draft'); if (t) t.remove(); }
      });
    }).catch(function (err) {
      buttons.forEach(function (b) { b.disabled = false; });
      alert(err.message);
    });
  }

  renderPicker();
  makeSortable(tree, false);
  DATA.forEach(function (d) { tree.appendChild(build(d, false)); });
  refresh();

  tree.addEventListener('input', function (e) {
    if (e.target.classList.contains('mb-url')) checkSoon(e.target.closest('.mb-item'));
    if (MEGA && tabOf(e.target)) setManual(tabOf(e.target)); // ürüne özel başlık verilen kategori otomatik kalamaz
  });

  document.addEventListener('click', function (e) {
    var del = e.target.closest('[data-del]');
    if (del) { if (MEGA) setManual(tabOf(del)); del.closest('.mb-item').remove(); refresh(); return; }
    var auto = e.target.closest('[data-auto]');
    if (auto) {
      var tab = auto.closest('.mb-item');
      var fresh = build({ title: tab.querySelector('.mb-title').value, ref: tab._ref, auto: true }, false);
      tab.parentNode.replaceChild(fresh, tab);
      refresh();
      return;
    }
    var pub = e.target.closest('[data-publish]');
    if (pub) {
      var title = (pub.closest('.mb-item')._status.page || {}).title || '';
      if (confirm('“' + title + '” sayfası yayına alınsın mı? Sayfa sitede herkese açık olur ve menüde görünür.')) publish([parseInt(pub.dataset.publish, 10)], [pub]);
      return;
    }
    var use = e.target.closest('[data-use]');
    if (use) {
      var li = use.closest('.mb-item');
      li.querySelector(':scope > .mb-row .mb-url').value = use.dataset.use;
      check([li]);
      return;
    }
    var addKid = e.target.closest('[data-add-kid]');
    if (addKid) {
      var parent = addKid.closest('.mb-item');
      var item = addItem({ title: 'Yeni alt öğe', url: '#' }, parent.querySelector('.mb-kids'));
      item.querySelector('.mb-title').select();
      return;
    }
    var pick = e.target.closest('.mb-pick button');
    if (pick && pick.dataset.pick) {
      var found = PRODUCTS.concat(CATEGORIES).filter(function (x) { return x.type + ':' + x.id === pick.dataset.pick; })[0];
      if (found) pickRef(found);
      return;
    }
    if (pick) { addItem({ title: pick.dataset.title, url: pick.dataset.url }, tree); }
  });

  document.getElementById('mb-publish-all').addEventListener('click', function () {
    var ids = [], titles = [];
    drafts().forEach(function (li) {
      var st = li._status;
      if (ids.indexOf(st.page.id) === -1) { ids.push(st.page.id); titles.push('• ' + st.page.title); }
    });
    if (!ids.length) return;
    if (confirm('Şu sayfalar yayına alınsın mı? Sitede herkese açık olur ve menüde görünür.\n\n' + titles.join('\n'))) publish(ids, [this]).then(function () { document.getElementById('mb-publish-all').disabled = false; });
  });

  if (!MEGA) document.getElementById('mb-c-add').addEventListener('click', function () {
    var t = document.getElementById('mb-c-title'), u = document.getElementById('mb-c-url');
    if (!t.value.trim()) { t.focus(); return; }
    addItem({ title: t.value.trim(), url: u.value.trim() || '#' }, tree);
    t.value = ''; u.value = '';
  });

  document.getElementById('mb-search').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase();
    document.querySelectorAll('.mb-pick button').forEach(function (b) { b.hidden = q !== '' && b.dataset.s.indexOf(q) === -1; });
  });

  document.getElementById('mb-save').addEventListener('click', function () {
    document.getElementById('mb-json').value = JSON.stringify(collect(tree));
    document.getElementById('mb-form').submit();
  });
})();
</script>
@endsection
