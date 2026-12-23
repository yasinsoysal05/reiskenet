@php
    use App\Support\Site;
    use App\Support\SiteNavigation;

    $c = Site::contact();
    $service = $d['variant'] === 'service';
    $full = $d['variant'] === 'full';
    $wa = Site::whatsapp($d['whatsapp_text'] !== '' ? $d['whatsapp_text'] : null);
    $hid = $service ? 'h-servis' : 'h-iletisim';
    $icons = ['telegram' => 'i-tg', 'phone' => 'i-phone', 'mail' => 'i-mail', 'arrow' => 'i-arrow'];
    $categories = SiteNavigation::products($ctx['lang'] ?? null);
    $kvkk = Site::privacyUrl();
@endphp
<section aria-labelledby="{{ $hid }}" class="section qf" id="{{ $d['anchor'] ?: 'iletisim' }}"><div class="container qf__grid">
<div class="qf__txt reveal">
@if ($d['eyebrow'])<p class="eyebrow">{{ $d['eyebrow'] }}</p>@endif
<h2 class="split" id="{{ $hid }}">{{ $d['title'] }}</h2>
@if ($d['text'])<p>{{ $d['text'] }}</p>@endif
<ul class="qf__list">
@if ($c['phone'])<li><a href="{{ $c['phone_href'] }}"><span><svg aria-hidden="true" class="icon"><use href="#i-phone"></use></svg></span>{{ $c['phone'] }}</a></li>@endif
@if ($c['email'])<li><a href="mailto:{{ $c['email'] }}"><span><svg aria-hidden="true" class="icon"><use href="#i-mail"></use></svg></span>{{ $c['email'] }}</a></li>@endif
@if ($wa)<li><a href="{{ $wa }}" rel="noopener" target="_blank"><span><svg aria-hidden="true" class="icon"><use href="#i-wa"></use></svg></span>{{ __("WhatsApp'tan yazın") }}</a></li>@endif
@foreach ((array) $d['extra_links'] as $link)@if (! empty($link['url']))<li><a href="{{ $link['url'] }}" rel="noopener" target="_blank"><span><svg aria-hidden="true" class="icon"><use href="#{{ $icons[$link['icon'] ?? 'arrow'] ?? 'i-arrow' }}"></use></svg></span>{{ $link['label'] ?? '' }}</a></li>@endif @endforeach
@if ($d['variant'] === 'contact' && $c['address'])<li><span class="qf__addr"><span><svg aria-hidden="true" class="icon"><use href="#i-pin"></use></svg></span>{{ $c['address'] }}</span></li>@endif
</ul>
@if ($d['link_label'] && $d['link_url'])<a class="link link--on" href="{{ $d['link_url'] }}">{{ $d['link_label'] }}<svg aria-hidden="true" class="icon"><use href="#i-arrow"></use></svg></a>@endif
</div>
<form action="{{ route('site.form', $service ? 'service' : 'contact') }}" aria-label="{{ $service ? __('Servis talep formu') : __('Bilgi formu') }}" class="qf__form reveal" data-endpoint="{{ route('site.form', $service ? 'service' : 'contact') }}" data-error="{{ __('Gönderilemedi, lütfen tekrar deneyin.') }}" @if ($service) enctype="multipart/form-data" @endif id="contactForm" method="post" novalidate style="--d:.1s">
<input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">
<input type="hidden" name="sayfa" value="{{ request()->getPathInfo() }}">
@if ($service)
<div class="qf__row"><div class="field"><label for="f-ad">{{ __('İsim Soyisim') }}</label><input aria-describedby="e-ad" autocomplete="name" id="f-ad" name="ad" placeholder="{{ __('Adınız Soyadınız') }}" required type="text"><span class="field__err" id="e-ad" role="alert"></span></div><div class="field"><label for="f-sehir">{{ __('Şehir') }}</label><input autocomplete="address-level2" id="f-sehir" name="sehir" placeholder="{{ __('Bulunduğunuz şehir') }}" type="text"></div></div>
<div class="qf__row"><div class="field"><label for="f-tel">{{ __('Telefon') }}</label><input aria-describedby="e-tel" autocomplete="tel" id="f-tel" name="telefon" placeholder="{{ __('05xx xxx xx xx') }}" required type="tel"><span class="field__err" id="e-tel" role="alert"></span></div><div class="field"><label for="f-mail">{{ __('E-posta') }}</label><input aria-describedby="e-mail" autocomplete="email" id="f-mail" name="eposta" placeholder="{{ __('ornek@firma.com') }}" required type="email"><span class="field__err" id="e-mail" role="alert"></span></div></div>
<div class="qf__row"><div class="field"><label for="f-firma">{{ __('Firma adı') }}</label><input autocomplete="organization" id="f-firma" name="firma" placeholder="{{ __('Firma adınız') }}" type="text"></div><div class="field"><label for="f-seri">{{ __('Makine seri no') }}</label><input id="f-seri" name="seri" placeholder="{{ __('Makine üzerindeki seri numarası') }}" type="text"></div></div>
<div class="qf__row"><div class="field"><label for="f-urun">{{ __('Ürün') }}</label><select id="f-urun" name="urun"><option value="">{{ __('Seçiniz') }}</option>@include('site.partials.product-options')@if ($d['other_option'])<option>{{ $d['other_option'] }}</option>@endif</select></div><div class="field"></div></div>
@elseif ($full)
<div class="qf__row"><div class="field"><label for="f-ad">{{ __('İsim Soyisim') }}</label><input aria-describedby="e-ad" autocomplete="name" id="f-ad" name="ad" placeholder="{{ __('Adınız Soyadınız') }}" required type="text"><span class="field__err" id="e-ad" role="alert"></span></div><div class="field"><label for="f-sehir">{{ __('Şehir') }}</label><input autocomplete="address-level2" id="f-sehir" name="sehir" placeholder="{{ __('Bulunduğunuz şehir') }}" type="text"></div></div>
<div class="qf__row"><div class="field"><label for="f-mail">{{ __('E-posta') }}</label><input aria-describedby="e-mail" autocomplete="email" id="f-mail" name="eposta" placeholder="{{ __('ornek@firma.com') }}" required type="email"><span class="field__err" id="e-mail" role="alert"></span></div><div class="field"><label for="f-tel">{{ __('Telefon') }}</label><input aria-describedby="e-tel" autocomplete="tel" id="f-tel" name="telefon" placeholder="{{ __('05xx xxx xx xx') }}" required type="tel"><span class="field__err" id="e-tel" role="alert"></span></div></div>
<div class="qf__row"><div class="field"><label for="f-firma">{{ __('Firma bilgisi') }}</label><input autocomplete="organization" id="f-firma" name="firma" placeholder="{{ __('Firma adınız') }}" type="text"></div><div class="field"><label for="f-urun">{{ __('İlgilendiğiniz ürün') }}</label><select id="f-urun" multiple name="urun[]"><option value="">{{ __('Seçiniz') }}</option>@include('site.partials.product-options')@if ($d['other_option'])<option>{{ $d['other_option'] }}</option>@endif</select></div></div>
@else
<div class="qf__row"><div class="field"><label for="f-ad">{{ __('Ad Soyad') }}</label><input aria-describedby="e-ad" autocomplete="name" id="f-ad" name="ad" placeholder="{{ __('Adınız Soyadınız') }}" required type="text"><span class="field__err" id="e-ad" role="alert"></span></div><div class="field"><label for="f-tel">{{ __('Telefon') }}</label><input aria-describedby="e-tel" autocomplete="tel" id="f-tel" inputmode="tel" name="telefon" placeholder="{{ __('05xx xxx xx xx') }}" required type="tel"><span class="field__err" id="e-tel" role="alert"></span></div></div>
<div class="qf__row"><div class="field"><label for="f-mail">{{ __('E-posta') }}</label><input aria-describedby="e-mail" autocomplete="email" id="f-mail" name="eposta" placeholder="{{ __('ornek@firma.com') }}" required type="email"><span class="field__err" id="e-mail" role="alert"></span></div><div class="field"><label for="f-urun">{{ __('İlgilendiğiniz ürün') }}</label><select id="f-urun" multiple name="urun[]"><option value="">{{ __('Seçiniz') }}</option>@include('site.partials.product-options')@if ($d['other_option'])<option>{{ $d['other_option'] }}</option>@endif</select></div></div>
@endif
<div class="field"><label for="f-mesaj">{{ $full ? __('Mesaj') : __('Mesajınız') }}</label><textarea aria-describedby="e-mesaj" id="f-mesaj" name="mesaj" placeholder="{{ $d['message_placeholder'] }}" required></textarea><span class="field__err" id="e-mesaj" role="alert"></span></div>
@if ($service)
<div class="qf__row">@foreach (['ek1' => __('Ek 1 (.pdf, .jpg, .png · en fazla 3 MB)'), 'ek2' => __('Ek 2 (.pdf, .jpg, .png · en fazla 3 MB)')] as $name => $label)<div class="field field--file"><label for="f-{{ $name }}">{{ $label }}</label><div class="file"><input accept=".pdf,.jpg,.jpeg,.png" class="file__in" id="f-{{ $name }}" name="{{ $name }}" type="file"><span aria-hidden="true" class="file__ui"><span class="file__btn">{{ __('Dosya seç') }}</span><span class="file__name">{{ __('Dosya seçilmedi') }}</span></span></div></div>@endforeach</div>
@endif
<div class="field"><label class="check" for="f-kvkk"><input aria-describedby="e-kvkk" id="f-kvkk" name="kvkk" required type="checkbox" value="1"><span>{!! __(':link\'ni okudum; verilerimin talebimi yanıtlamak amacıyla işlenmesini kabul ediyorum.', ['link' => '<a href="'.e($kvkk).'">'.e(__('KVKK Aydınlatma Metni')).'</a>']) !!}</span></label><span class="field__err" id="e-kvkk" role="alert"></span></div>
<div class="qf__actions"><button class="btn" type="submit">{{ __('Gönder') }}<svg aria-hidden="true" class="icon arrow"><use href="#i-arrow"></use></svg></button>@if ($d['note'])<span class="qf__note">{{ $d['note'] }}</span>@endif</div>
<p class="qf__status" hidden id="formStatus" role="status">{{ $d['success'] ?: __('Teşekkürler, talebiniz alındı. En kısa sürede sizi arayacağız.') }}</p>
</form>
</div></section>

@pushOnce('scripts')
<script src="/site/js/form-select.js?v={{ @filemtime(public_path('site/js/form-select.js')) }}"></script>
@endPushOnce
