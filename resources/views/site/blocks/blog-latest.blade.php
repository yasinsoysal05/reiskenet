@php
    $ids = array_values(array_filter(array_map('intval', (array) ($d['posts'] ?? []))));
    $posts = $ids
        ? \App\Models\Post::query()->whereIn('id', $ids)->where('status', 'active')->get()->sortBy(fn ($p) => array_search($p->id, $ids, true))->values()
        : \App\Models\Post::query()->published($ctx['lang'] ?? null)->limit(max(1, (int) $d['count']))->get();
@endphp
@if ($posts->isNotEmpty())
<section aria-labelledby="h-blog" class="section light">
<div class="container">
<div class="shead reveal"><div>@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif<h2 class="split" id="h-blog">{{ $d['title'] }}</h2></div>@if ($d['link_label'] && $d['link_url'])<a class="btn btn--ghost btn--sm" href="{{ $d['link_url'] }}">{{ $d['link_label'] }}<svg aria-hidden="true" class="icon arrow"><use href="#i-arrow"></use></svg></a>@endif</div>
<div class="blog" style="margin-top:0">
@foreach ($posts as $i => $post)
<article class="post spot reveal" @if ($i) style="--d:.{{ $i }}s" @endif><div class="post__im"><img alt="" decoding="async" loading="lazy" src="{{ $post->coverUrl() }}"{!! \App\Support\ImageVariants::attributes($post->coverUrl(), '(min-width: 1000px) 400px, (min-width: 700px) 50vw, 100vw') !!}></div><div class="post__b"><small>{{ \App\Support\Site::name() }} · {{ __('Blog') }}</small><h3><a href="{{ $post->url() }}">{{ $post->title }}</a></h3></div></article>
@endforeach
</div>
</div>
</section>
@endif
