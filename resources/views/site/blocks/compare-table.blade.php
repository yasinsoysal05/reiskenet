@php use App\Support\Blocks\Ui; @endphp
@php
    $columns = array_values((array) ($d['table']['columns'] ?? []));
    $rows = array_values((array) ($d['table']['rows'] ?? []));
    $list = $d['style'] === 'list';
    $hid = Ui::headingId($d, $block);
    // Hücre: düz yazı, kalın, onay (yes), yok (no) ya da büyük rakam + birim ("190 kg").
    $cell = function (array $c): string {
        $text = trim((string) ($c['text'] ?? ''));

        return match ($c['style'] ?? '') {
            'bold' => '<b>'.e($text).'</b>',
            'yes' => '<span class="yes">'.e($text).'</span>',
            'number' => preg_replace('/^(\S+)\s+(.+)$/u', '<span class="cmp__n">$1</span><small>$2</small>', e($text), 1, $n) ?: '',
            default => e($text),
        };
    };
@endphp
<section {!! Ui::section($d, $block) !!}>
<div class="container">
@include('site.partials.section-head')
@if ($columns)
@if ($list)
<div class="tscroll reveal"><table class="cmp"><thead><tr>@foreach ($columns as $c)<th>{{ $c['text'] ?? '' }}</th>@endforeach</tr></thead><tbody>
@foreach ($rows as $row)<tr>@foreach (array_slice(array_pad(array_values((array) ($row['cells'] ?? [])), count($columns), []), 0, count($columns)) as $i => $c)<td @if (($c['style'] ?? '') === 'no') class="no" @endif>@if ($c['url'] ?? '')<a {!! Ui::href($c['url']) !!}>{!! $cell($c) !!}{!! $i === 0 ? Ui::icon('arrow') : '' !!}</a>@else{!! $cell($c) !!}@endif</td>@endforeach</tr>
@endforeach
</tbody></table></div>
@else
<div @if ($d['title']) aria-labelledby="{{ $hid }}" @endif class="table-wrap reveal" role="region" tabindex="0">
<table @if ($d['style'] === 'small') class="compare compare--s" style="min-width:0" @else class="compare" @endif>
@if ($d['caption'])<caption>{{ $d['caption'] }}</caption>@endif
<thead><tr>@foreach ($columns as $c)<th scope="col">@if ($c['url'] ?? '')<a {!! Ui::href($c['url']) !!}>{{ $c['text'] ?? '' }}</a>@else{{ $c['text'] ?? '' }}@endif</th>@endforeach</tr></thead>
<tbody>
@foreach ($rows as $row)<tr>@foreach (array_slice(array_pad(array_values((array) ($row['cells'] ?? [])), count($columns), []), 0, count($columns)) as $i => $c)@if ($i === 0)<th scope="row">{{ $c['text'] ?? '' }}</th>@else<td @if (($c['style'] ?? '') === 'no') class="no" @endif>@if ($c['url'] ?? '')<a {!! Ui::href($c['url']) !!}>{!! $cell($c) !!}</a>@else{!! $cell($c) !!}@endif</td>@endif @endforeach</tr>
@endforeach
</tbody>
</table>
</div>
@endif
@endif
@if ($d['hint'] || ($d['link_label'] && $d['link_url']))<p class="table-hint">{{ $d['hint'] }}@if ($d['link_label'] && $d['link_url'])<a class="link" {!! Ui::href($d['link_url']) !!}>{{ $d['link_label'] }}{!! Ui::icon('arrow') !!}</a>@endif</p>@endif
</div>
</section>
