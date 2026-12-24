{{-- Ürün ekle / düzenle --}}
@extends('layouts/layoutMaster')

@section('content')
    @php
        use App\Support\Locales;
        $editing = $product->exists;
        $lang = $product->language_code ?: Locales::admin();
        $field = fn ($name) => old($name, $product->{$name});
    @endphp
    <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <h5 class="mb-0">{{ $editing ? 'Ürünü Düzenle' : 'Yeni Ürün' }} <small class="text-muted">({{ Locales::adminName($lang) }})</small></h5>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($editing)
                    <x-admin.language-versions :item="$product" type="product" />
                    <a href="{{ $product->url() }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="ti ti-external-link me-1"></i>Sitede gör</a>
                @endif
                <a href="{{ route('products.index') }}" class="btn btn-sm btn-label-secondary"><i class="ti ti-arrow-left me-1"></i>Listeye dön</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ $editing ? route('products.update', $product) : route('products.store') }}" id="product-form">
            @csrf
            @if ($editing) @method('PUT') @endif

            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item"><button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-general"><i class="ti ti-info-circle me-1"></i>Genel</button></li>
                <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-blocks"><i class="ti ti-layout-grid me-1"></i>Sayfa içeriği</button></li>
                <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-seo"><i class="ti ti-search me-1"></i>SEO</button></li>
            </ul>
            <div class="tab-content card card-body border-top-0 rounded-top-0">
                {{-- Genel --}}
                <div class="tab-pane fade show active" id="tab-general" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="title">Ürün adı (sayfa başlığı)</label>
                            <input id="title" name="title" class="form-control" value="{{ $field('title') }}" required maxlength="255">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="short_title">Kısa ad <small class="text-muted">(menü, kart, konum yolu)</small></label>
                            <input id="short_title" name="short_title" class="form-control" value="{{ $field('short_title') }}" maxlength="120" placeholder="R-Pro 25">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="slug">Adres (slug)</label>
                            <div class="input-group">
                                <span class="input-group-text text-muted">{{ $editing ? \Illuminate\Support\Str::beforeLast($product->url(), '/').'/' : '/…/' }}</span>
                                <input id="slug" name="slug" class="form-control" value="{{ $field('slug') }}" maxlength="190" placeholder="boş bırakılırsa addan üretilir">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="product_category_id">Kategori</label>
                            <select id="product_category_id" name="product_category_id" class="form-select">
                                <option value="">— Kategorisiz —</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) $field('product_category_id') === (string) $category->id)>{{ $category->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="order">Sıra</label>
                            <input id="order" type="number" min="0" name="order" class="form-control" value="{{ $field('order') ?? 0 }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="status">Durum</label>
                            <select id="status" name="status" class="form-select">
                                <option value="active" @selected($field('status') === 'active')>Yayında</option>
                                <option value="draft" @selected($field('status') === 'draft')>Taslak</option>
                            </select>
                        </div>
                        <div class="col-12"><hr class="my-1"><h6 class="mb-0 mt-3">Ürün kartı ve menü <small class="text-muted fw-normal">(ürünün listelerde ve üst menüde görünüşü)</small></h6></div>
                        <div class="col-lg-6">
                            <label class="form-label">Kart / menü görseli <small class="text-muted">(boşsa ürünün ilk görseli)</small></label>
                            <x-admin.media.library-image name="cover_image_id" :value="$product->cover_image_id" alt-name="cover_alt" :alt="$product->cover_alt" />
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label" for="card_text">Kart metni <small class="text-muted">(boşsa üst alandaki özet)</small></label>
                            <input id="card_text" name="card_text" class="form-control mb-3" value="{{ $field('card_text') }}" maxlength="500">
                            <label class="form-label" for="menu_note">Menü notu <small class="text-muted">(menüde ürünün altında, kartlarda etiket olarak)</small></label>
                            <input id="menu_note" name="menu_note" class="form-control" value="{{ $field('menu_note') }}" maxlength="120" placeholder="190 kg · 9 m/dk">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input type="hidden" name="show_in_menu" value="0">
                                <input class="form-check-input" type="checkbox" id="show_in_menu" name="show_in_menu" value="1" @checked(old('show_in_menu', $product->show_in_menu ?? true))>
                                <label class="form-check-label" for="show_in_menu">Mega menüde (üst menüdeki görselli ürün paneli) göster</label>
                                <div class="form-text mt-0">Kategorinin mega menü ürünleri elle seçildiyse bu ayar yerine o seçim geçerlidir: <a href="{{ route('menus.index', ['konum' => 'mega']) }}">Menüler › Mega menü</a></div>
                            </div>
                            <div class="form-check form-switch mt-2">
                                <input type="hidden" name="card_photo" value="0">
                                <input class="form-check-input" type="checkbox" id="card_photo" name="card_photo" value="1" @checked(old('card_photo', $product->card_photo))>
                                <label class="form-check-label" for="card_photo">Kart görseli bir fotoğraf (arka planı kesilmemiş): kartı tam doldurur</label>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Sayfa içeriği --}}
                <div class="tab-pane fade" id="tab-blocks" role="tabpanel">
                    <p class="text-muted small">Ürün sayfasındaki her şey burada: üst alan (görseller, video, özet, değerler, rozetler), genel bakış, teknik tablo, SSS, benzer ürünler, iletişim formu…</p>
                    @include('components.block-builder', ['blocks' => \App\Helpers\BlockHelper::safeDecodeBlocks($product->blocks ?? '[]'), 'fieldName' => 'blocks_json', 'module' => 'products'])
                </div>

                {{-- SEO --}}
                <div class="tab-pane fade" id="tab-seo" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="meta_title">SEO başlığı <small class="text-muted">(boşsa "Ürün adı | Site adı")</small></label>
                            <input id="meta_title" name="meta_title" class="form-control" value="{{ $field('meta_title') }}" maxlength="255">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="meta_description">SEO açıklaması <small class="text-muted">(boşsa üst alandaki özetten)</small></label>
                            <textarea id="meta_description" name="meta_description" class="form-control" rows="3" maxlength="1000">{{ $field('meta_description') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="schema">Yapılandırılmış veri (JSON-LD)</label>
                            <textarea id="schema" name="schema" class="form-control font-monospace" rows="8" style="font-size:12px">{{ $field('schema') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Kaydet</button>
            </div>
        </form>
    </div>
@endsection
