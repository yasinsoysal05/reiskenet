{{-- Ürün kategorisi ekle / düzenle --}}
@extends('layouts/layoutMaster')

@section('content')
    @php
        use App\Support\Locales;
        $editing = $category->exists;
        $lang = $category->language_code ?: Locales::admin();
        $field = fn ($name) => old($name, $category->{$name});
    @endphp
    <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <h5 class="mb-0">{{ $editing ? 'Kategoriyi Düzenle' : 'Yeni Kategori' }} <small class="text-muted">({{ Locales::adminName($lang) }})</small></h5>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($editing)
                    <x-admin.language-versions :item="$category" type="product_category" />
                    <a href="{{ $category->url() }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="ti ti-external-link me-1"></i>Sitede gör</a>
                @endif
                <a href="{{ route('product-categories.index') }}" class="btn btn-sm btn-label-secondary"><i class="ti ti-arrow-left me-1"></i>Listeye dön</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ $editing ? route('product-categories.update', $category) : route('product-categories.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="card mb-3"><div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="title">Kategori adı</label>
                        <input id="title" name="title" class="form-control" value="{{ $field('title') }}" required maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="menu_title">Menü adı <small class="text-muted">(boşsa kategori adı)</small></label>
                        <input id="menu_title" name="menu_title" class="form-control" value="{{ $field('menu_title') }}" maxlength="160">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="slug">Adres (slug)</label>
                        <div class="input-group">
                            <span class="input-group-text text-muted">{{ $editing ? \Illuminate\Support\Str::beforeLast($category->url(), '/').'/' : '/…/' }}</span>
                            <input id="slug" name="slug" class="form-control" value="{{ $field('slug') }}" maxlength="190" placeholder="boş bırakılırsa addan üretilir">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="order">Sıra</label>
                        <input id="order" type="number" min="0" name="order" class="form-control" value="{{ $field('order') ?? 0 }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="status">Durum</label>
                        <select id="status" name="status" class="form-select">
                            <option value="active" @selected($field('status') === 'active')>Yayında</option>
                            <option value="draft" @selected($field('status') === 'draft')>Taslak</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="summary">Kısa açıklama <small class="text-muted">(kategori kartlarında ve SEO açıklaması boşsa)</small></label>
                        <textarea id="summary" name="summary" class="form-control" rows="2" maxlength="1000">{{ $field('summary') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Kapak görseli</label>
                        @include('admin.products._image-input', ['name' => 'cover_image', 'value' => $field('cover_image')])
                    </div>
                </div>
            </div></div>

            <div class="card mb-3"><div class="card-header"><h6 class="mb-0">Sayfa içeriği</h6><small class="text-muted">"Ürün kartları" bölümü bu kategorinin ürünlerini otomatik listeler.</small></div><div class="card-body">
                @include('components.block-builder', ['blocks' => \App\Helpers\BlockHelper::safeDecodeBlocks($category->blocks ?? '[]'), 'fieldName' => 'blocks_json', 'module' => 'product_categories'])
            </div></div>

            <div class="card mb-3"><div class="card-header"><h6 class="mb-0">SEO</h6></div><div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="meta_title">SEO başlığı</label>
                        <input id="meta_title" name="meta_title" class="form-control" value="{{ $field('meta_title') }}" maxlength="255">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="meta_description">SEO açıklaması</label>
                        <textarea id="meta_description" name="meta_description" class="form-control" rows="3" maxlength="1000">{{ $field('meta_description') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="schema">Yapılandırılmış veri (JSON-LD)</label>
                        <textarea id="schema" name="schema" class="form-control font-monospace" rows="6" style="font-size:12px">{{ $field('schema') }}</textarea>
                    </div>
                </div>
            </div></div>

            <div class="d-flex justify-content-end"><button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy me-1"></i>Kaydet</button></div>
        </form>
    </div>
    @include('admin.products._repeater-script')
@endsection
