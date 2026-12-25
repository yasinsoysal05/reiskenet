{{-- Footer (Ayarlar › Footer). $footer: App\Support\FooterLayout::render() --}}
@php
    $isNav = fn ($widget) => in_array($widget['type'], ['menu', 'products'], true);
@endphp
<footer class="footer"@if ($footer['colors']) style="{{ $footer['colors'] }}"@endif>
  @if ($footer['columns'])
  <div class="container footer__main"@if ($footer['style']) style="{{ $footer['style'] }}" data-cols="{{ count($footer['columns']) }}"@endif>
    @foreach ($footer['columns'] as $column)
    @php($wrap = count($column['widgets']) !== 1 || ! $isNav($column['widgets'][0]) || $column['align'] !== 'left')
    @if ($wrap)<div{!! $column['widgets'] === [] ? ' class="footer__col--empty"' : ($column['align'] !== 'left' ? ' class="footer__col--'.$column['align'].'"' : '') !!}>@endif
      @foreach ($column['widgets'] as $widget)
      @if ($widget['type'] === 'logo')
      @if ($widget['url'])<a href="{{ $widget['url'] }}">@endif<img src="{{ $widget['src'] }}" alt="{{ $widget['alt'] }}" @if ($widget['size'])width="{{ $widget['size'][0] }}" height="{{ $widget['size'][1] }}" @endif loading="lazy"@if ($widget['style']) style="{{ $widget['style'] }}"@endif>@if ($widget['url'])</a>@endif

      @elseif ($isNav($widget))
      <nav @if ($widget['title'])aria-label="{{ $widget['title'] }}"@endif>@if ($widget['title'])<h2>{{ $widget['title'] }}</h2>@endif<ul>
        @foreach ($widget['links'] as $link)<li><a {!! \App\Support\Blocks\Ui::href($link['url']) !!}>{{ $link['label'] }}</a></li>@endforeach
      </ul></nav>
      @else
      @if ($widget['title'])<h2>{{ $widget['title'] }}</h2>@endif
      @if ($widget['type'] === 'text')
      @foreach ($widget['paragraphs'] as $text)<p>{!! \App\Support\Blocks\Ui::text($text) !!}</p>@endforeach
      @elseif ($widget['type'] === 'contact')
      <ul>@foreach ($widget['links'] as $link)<li>@if ($link['url'])<a {!! \App\Support\Blocks\Ui::href($link['url']) !!}>{{ $link['label'] }}</a>@else<p>{!! $link['html'] !!}</p>@endif</li>@endforeach</ul>
      @else
      @include('site.partials.social', ['variant' => 'f'])
      @endif
      @endif
      @endforeach
    @if ($wrap)</div>@endif
    @endforeach
  </div>
  @endif
  @if ($footer['mark'])<div class="container"><div class="footer__mark" aria-hidden="true">{{ $footer['mark'] }}</div></div>@endif
  @if ($footer['bar']['show'])
  <div class="container footer__bar"><span>{{ $footer['bar']['text'] }}@foreach ($footer['bar']['links'] as $i => $link)@if ($i || $footer['bar']['text']) · @endif<a {!! \App\Support\Blocks\Ui::href($link['url']) !!}>{{ $link['label'] }}</a>@endforeach</span>
    @if ($footer['bar']['social'])@include('site.partials.social', ['variant' => 'f'])@endif</div>
  @endif
</footer>
