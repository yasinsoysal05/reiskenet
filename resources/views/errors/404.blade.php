@php($html = \App\Http\Controllers\App\SiteController::notFoundHtml())
@if ($html)
{!! $html !!}
@else
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>404</title></head>
<body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;text-align:center"><div><h1>404</h1><p>{{ __('Aradığınız sayfa bulunamadı.') }}</p><p><a href="{{ url('/') }}">{{ __('Ana sayfa') }}</a></p></div></body></html>
@endif
