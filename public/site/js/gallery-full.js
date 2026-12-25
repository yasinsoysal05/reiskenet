/* Galeri penceresi büyük görseli açar (tasarım dosyası değildir; galeri.js'ten önce yüklenir).
   Listede ekrana göre küçültülmüş sürüm iner; galeri.js pencereye inen sürümü koyduğu için özgün görselle değiştirilir. */
(function () {
  var img = document.getElementById('glImg');
  if (!img) return;
  new MutationObserver(function () {
    var m = /\/storage\/v\/\d+\/(.+)\.webp$/.exec(img.src);
    if (m) img.src = (m[1].indexOf('site/') === 0 ? '/' : '/storage/') + m[1];
  }).observe(img, { attributes: true, attributeFilter: ['src'] });
  img.addEventListener('load', function () {
    if (img.naturalWidth) { img.width = img.naturalWidth; img.height = img.naturalHeight; }
  });
})();
