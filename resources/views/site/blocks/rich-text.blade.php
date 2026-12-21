{{-- Metin bölümü. Blog yazısında ($ctx['post']) yazı şablonu gövdeyi kendisi sarar; burada yalnızca içerik çizilir. --}}
@if (! empty($ctx['bare']))
@if ($d['title'])<h2>{{ $d['title'] }}</h2>@endif
{!! $d['content'] !!}
@else
<section class="section light is-white"><div class="container"><article class="prose">
@if ($d['title'])<h2>{{ $d['title'] }}</h2>@endif
{!! $d['content'] !!}
</article></div></section>
@endif
