@props(['invert' => false])
{{-- KVKK: formu gönderen kişi aydınlatma metnine yönlendirilir (adres: Ayarlar > Genel). --}}
@php
  $consentLink = '<a href="'.e(url(\App\Support\Site::privacyUrl())).'" target="_blank" class="text-[11px] font-semibold leading-snug underline '.($invert ? 'hover:text-white' : 'hover:text-[#00195B]').'">'.e(__('KVKK Aydınlatma Metni')).'</a>';
@endphp
<p class="mt-4 text-[11px] leading-snug text-center {{ $invert ? 'text-white/60' : 'text-[#6B7280]' }}">
  {!! __('Formu göndererek kişisel verilerinizin talebinizi yanıtlamak amacıyla işlenmesine ilişkin :link\'ni okuduğunuzu kabul edersiniz.', ['link' => $consentLink]) !!}
</p>
