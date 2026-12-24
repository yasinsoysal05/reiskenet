@php
    use App\Models\Product;
    use App\Models\ProductCategory;
    use App\Support\Locales;

    $lang = $ctx['lang'] ?? Locales::current();
    $category = $d['category'] ? ProductCategory::query()->where('language_code', $lang)->where('slug', $d['category'])->first() : null;
    $picked = array_values(array_filter(array_map('intval', (array) $d['products'])));
    $query = Product::query()->active()->where('language_code', $lang)
        ->when(isset($ctx['product']), fn ($q) => $q->where('id', '!=', $ctx['product']->id))
        ->with('category')->orderBy('order')->orderBy('id');
    // Elle seçilenler; seçim yoksa bloğun kategorisi, ürün sayfasında o da yoksa ürünün kendi kategorisi.
    $products = match (true) {
        $picked !== [] => $query->whereIn('id', $picked)->get()->sortBy(fn ($p) => array_search($p->id, $picked, true))->values(),
        isset($ctx['product']) && ! $category => $ctx['product']->relatedProducts((int) ($d['columns'] ?: 3)),
        default => $query->when($category, fn ($q) => $q->where('product_category_id', $category->id))->get(),
    };
    \App\Models\Media::preloadImageUrls($products->pluck('cover_image_id')->filter());
    $row = $d['link_label'] !== '' && $d['link_url'] !== '';
    $cols = in_array((string) $d['columns'], ['2', '4'], true) ? ' products--'.$d['columns'] : '';
@endphp
@if ($products->isNotEmpty())
<section class="section light{{ $d['background'] === 'white' ? ' is-white' : '' }}" @if ($d['anchor']) id="{{ $d['anchor'] }}" @endif @if ($d['heading_id']) aria-labelledby="{{ $d['heading_id'] }}" @endif><div class="container">
  @if ($row)
  <div class="sec-head sec-head--row reveal"><div>@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif @if ($d['title'])<h2 @if ($d['heading_id']) id="{{ $d['heading_id'] }}" @endif>{{ $d['title'] }}</h2>@endif @if ($d['text'])<p>{{ $d['text'] }}</p>@endif</div><a class="link" href="{{ $d['link_url'] }}">{{ $d['link_label'] }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a></div>
  @elseif ($d['eyebrow'] || $d['title'] || $d['text'])
  <div class="sec-head reveal">@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif @if ($d['title'])<h2 @if ($d['heading_id']) id="{{ $d['heading_id'] }}" @endif>{{ $d['title'] }}</h2>@endif @if ($d['text'])<p>{{ $d['text'] }}</p>@endif</div>
  @endif
  <div class="products{{ $cols }}" @if (! $row) id="products" @endif>
    @foreach ($products as $i => $product)@include('site.partials.product-card', ['product' => $product, 'i' => $i, 'style' => $d['style'] ?? 'tile'])@endforeach
    @if (($d['cta_title'] ?? '') !== '')
    <a class="product product--cta reveal" style="--d:.16s" href="{{ $d['cta_url'] ?: '#' }}">
      @if ($d['cta_eyebrow'] ?? '')<span class="row__count">{{ $d['cta_eyebrow'] }}</span>@endif
      <h3>{{ $d['cta_title'] }}</h3>
      @if ($d['cta_text'] ?? '')<p>{{ $d['cta_text'] }}</p>@endif
      @if ($d['cta_link_label'] ?? '')<span class="link">{{ $d['cta_link_label'] }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"></use></svg></span>@endif
    </a>
    @endif
  </div>
</div></section>
@endif
