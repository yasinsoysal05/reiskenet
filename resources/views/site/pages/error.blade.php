{{-- 403 / 419 / 429 sayfaları (errors/*): 404 sayfasıyla aynı tasarım. Değişkenler: $code, $title, $text --}}
@php
    use App\Support\Locales;
    $blocks = [['id' => 'hata', 'type' => 'page-header', 'data' => [
        'eyebrow' => __('Hata :code', ['code' => $code]), 'title' => $title, 'text' => $text, 'ghost' => $code, 'size' => 'small', 'crumb' => $code,
        'buttons' => [request()->is('admin', 'admin/*')
            ? ['label' => 'Panele dön', 'action' => 'link', 'url' => '/admin', 'message' => '', 'style' => 'primary', 'icon' => 'arrow']
            : ['label' => __('Ana sayfaya dön'), 'action' => 'link', 'url' => Locales::home(), 'message' => '', 'style' => 'primary', 'icon' => 'arrow']],
    ]]];
@endphp
@include('site.pages.page', [
    'blocks' => $blocks,
    'ctx' => ['lang' => Locales::current()],
    'meta' => ['title' => $title.' | '.\App\Support\Site::name(), 'canonical' => '', 'noindex' => true],
    'alternates' => [],
])
