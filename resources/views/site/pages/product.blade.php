{{-- Ürün sayfası: bütün bölümler (üst alan dahil) blok editöründen gelir; mobildeki alt iletişim çubuğu sabittir. --}}
@extends('site.layout')

@section('content')
{!! app(\App\Services\BlockService::class)->renderBlocks($blocks, 'frontend', $ctx) !!}
@endsection

@section('after_main')
<div class="mbar" role="region" aria-label="{{ __('Hızlı iletişim') }}">
  <a class="btn btn--sm" href="{{ \App\Support\Site::contactHref($blocks) }}">{{ __('Bilgi Alın') }}</a>
  @if ($wa = $product->whatsapp())<a class="btn btn--sm btn--wa" href="{{ $wa }}" target="_blank" rel="noopener"><svg class="icon" aria-hidden="true"><use href="#i-wa"/></svg>WhatsApp</a>@endif
</div>
@endsection
