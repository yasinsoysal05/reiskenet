<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700;800&display=swap&subset=latin-ext" rel="stylesheet">
@foreach (['site', 'footer'] as $css)<link rel="stylesheet" href="/site/css/{{ $css }}.css?v={{ @filemtime(public_path('site/css/'.$css.'.css')) }}">
@endforeach
<style>html,body{min-height:0;height:auto;overflow:hidden}a{pointer-events:none}</style>
</head>
<body>
@include('site.partials.footer')
</body>
</html>
