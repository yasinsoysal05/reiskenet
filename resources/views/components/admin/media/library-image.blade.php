{{--
  Görsel kütüphanesinden tek görsel; formda kütüphane kaydının kimliği gönderilir. Blok editöründeki görsel alanının aynısı
  (seç, yükle, sürükle-bırak, alt metin).

  <x-admin.media.library-image name="cover_image_id" :value="$product->cover_image_id" alt-name="cover_alt" :alt="$product->cover_alt" />
--}}
@props(['name', 'value' => null, 'altName' => null, 'alt' => null, 'ratio' => '4:3'])

@include('components.block-assets')
<div class="be-ui" data-library-image data-ratio="{{ $ratio }}">
  <input type="hidden" name="{{ $name }}" value="{{ old($name, $value) }}" data-value>
  @if ($altName)<input type="hidden" name="{{ $altName }}" value="{{ old($altName, $alt) }}" data-alt-value>@endif
</div>
@once
<script>
document.addEventListener('DOMContentLoaded', () => document.querySelectorAll('[data-library-image]').forEach((el) => {
  const id = el.querySelector('[data-value]');
  const alt = el.querySelector('[data-alt-value]');
  const obj = { image: id.value, alt: alt ? alt.value : '' };
  el.appendChild(window.BEMedia.imageField({
    f: { ratio: el.dataset.ratio, alt: alt ? 'alt' : null }, obj, key: 'image', id: 'img-' + id.name,
    scope: { changed: () => { id.value = obj.image; if (alt) alt.value = obj.alt; } },
  }));
}));
</script>
@endonce
