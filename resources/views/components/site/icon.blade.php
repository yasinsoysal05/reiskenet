@props(['name', 'class' => 'w-4 h-4', 'style' => null, 'fill' => false])
{!! \App\Support\SiteIcons::svg($name, $class, $style, (bool) $fill) !!}
