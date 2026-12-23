/* Formlardaki açılır liste (.dd) için düzeltmeler. Listeyi site.js kurar; tasarım dosyası değiştirilmediği için
   eksikleri burada tamamlanır. site.js'ten sonra yüklenir. */
(function(){
'use strict';
var GAP=8,EDGE=12,MAX=340,MIN=140;

document.querySelectorAll('.dd').forEach(function(wrap){
  var btn=wrap.querySelector('.dd__btn'),list=wrap.querySelector('.dd__list'),wasOpen=false,top=0;
  if(!btn||!list)return;

  /* Fare tekerleği: yumuşak kaydırma (Lenis) listeyi değil sayfayı kaydırıyordu */
  list.setAttribute('data-lenis-prevent','');

  /* Yön ve yükseklik: liste sabit üst barın altında ya da ekranın dışında kalmasın */
  function place(){
    var r=btn.getBoundingClientRect(),h=document.getElementById('header'),
        bar=h&&!h.classList.contains('is-hidden')?h.getBoundingClientRect().bottom:0,
        below=window.innerHeight-r.bottom-GAP-EDGE,above=r.top-Math.max(bar,0)-GAP-EDGE,
        need=Math.min(MAX,list.scrollHeight+2),up=below<need&&above>below;
    wrap.classList.toggle('up',up);
    list.style.maxHeight=Math.max(MIN,Math.min(MAX,up?above:below))+'px';
  }
  new MutationObserver(function(){
    var open=wrap.classList.contains('is-open');
    if(open&&!wasOpen){
      place();
      var sel=list.querySelector('.is-hi');
      if(sel&&sel.offsetTop+sel.offsetHeight>list.scrollTop+list.clientHeight)list.scrollTop=sel.offsetTop+sel.offsetHeight-list.clientHeight+8;
    }
    wasOpen=open;
  }).observe(wrap,{attributes:true,attributeFilter:['class']});

  /* Kenarda yarım görünen seçeneğin üstüne gelince liste kayıyor, tıklama / dokunma boşa gidiyordu:
     fareyle vurgulamada kaydırma konumu korunur (klavyede site.js'in kaydırması aynen çalışır) */
  list.addEventListener('mousemove',function(){top=list.scrollTop},true);
  list.addEventListener('mousemove',function(){if(list.scrollTop!==top)list.scrollTop=top});
});

/* Geri tuşuyla dönüldüğünde tarayıcı eski seçimi geri yükler ama kutuda "Seçiniz" yazıyordu. Yapay "reset" olayı
   formu sıfırlamaz, yalnızca site.js'in görünümü seçimle eşitleyen dinleyicilerini çalıştırır. */
window.addEventListener('pageshow',function(){
  document.querySelectorAll('.qf__form').forEach(function(f){f.dispatchEvent(new Event('reset'))});
});
})();
