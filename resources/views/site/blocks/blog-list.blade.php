@php
    $all = \App\Models\Post::query()->published($ctx['lang'] ?? null)->get();
    $featured = $d['featured'] ? $all->first() : null;
    $rest = $featured ? $all->slice(1)->values() : $all;
@endphp
<section class="section light is-white"><div class="container">
@if ($featured)@include('site.partials.blog-feat', ['post' => $featured])@endif
<ul class="bgrid" data-per="{{ max(1, (int) $d['per_page']) }}" id="bgrid" style="margin-top:clamp(24px,3vw,40px)">
@foreach ($rest as $i => $post)@include('site.partials.blog-card', ['post' => $post, 'i' => $i, 'lazy' => $i >= 6])@endforeach
</ul><nav aria-label="{{ __('Sayfalama') }}" class="pager" id="pager"></nav></div></section>
@pushOnce('scripts')
<script src="/site/js/blog.js?v={{ @filemtime(public_path('site/js/blog.js')) }}"></script>
@endPushOnce
