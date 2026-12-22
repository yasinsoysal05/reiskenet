@php use App\Support\Blocks\Ui; @endphp
@php
    $id = \App\Support\VideoEmbed::parse($d['youtube'])['id'] ?? preg_replace('~[^A-Za-z0-9_-]~', '', (string) $d['youtube']);
@endphp
@if ($id)
<section {!! Ui::section($d, $block) !!}>
<div class="container"><div class="vcard reveal">
<button aria-label="{{ __('Videoyu oynat: ') }}{{ $d['video_title'] ?: $d['title'] }}" class="lite-yt" data-yt="{{ $id }}" type="button">{!! Ui::img($d['image'] ?: 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg') !!}<span class="lite-yt__play"><i aria-hidden="true" class="ring"></i>{!! Ui::icon('play') !!}</span>@if ($d['duration'])<span class="lite-yt__time">{{ $d['duration'] }}</span>@endif</button>
<div class="vcard__info">
@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
@if ($d['title'])<h2 id="{{ Ui::headingId($d, $block) }}">{{ $d['title'] }}</h2>@endif
@if ($d['text'])<p>{!! Ui::text($d['text']) !!}</p>@endif
@if ($d['video_title'])<h3>{{ $d['video_title'] }}</h3>@endif
</div>
</div></div>
</section>
@endif
