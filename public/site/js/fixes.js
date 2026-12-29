/* Tasarımın davranış düzeltmeleri (tasarım dosyası değildir; site.js'ten sonra yüklenir). */
(function(){
'use strict';
var d=document,w=window;

/* Kategori kartları: kartın tamamı "incele" bağlantısına gider (bağlantının kendisi normal çalışır). */
d.addEventListener('click',function(e){
  var card=e.target.closest&&e.target.closest('.cat');
  if(!card||e.target.closest('a,button'))return;
  if(String(w.getSelection&&w.getSelection()))return;
  var a=card.querySelector('.go');if(!a)return;
  if(e.ctrlKey||e.metaKey)w.open(a.href,'_blank','noopener');else a.click();
});

/* Giriş videosu: site.js 700 pikselden dar ekranda videoyu hiç başlatmaz; telefonda da burada başlar.
   Tarayıcı otomatik oynatmayı engellerse (iPhone düşük güç modu) ilk dokunuşta başlar. */
function heroVideo(){
  var v=d.getElementById('heroVideo'),c=navigator.connection||{};
  if(!v||w.matchMedia('(prefers-reduced-motion: reduce)').matches||c.saveData||/2g/.test(c.effectiveType||''))return;
  var evs=['touchend','click','keydown'];
  function off(){evs.forEach(function(n){d.removeEventListener(n,play)})}
  function play(){var p=v.play();if(p&&p.catch)p.catch(function(){})}
  evs.forEach(function(n){d.addEventListener(n,play,{passive:true})});
  v.addEventListener('playing',function(){v.style.opacity=1;off()},{once:true});
  if(!v.getAttribute('src')){
    v.style.cssText='position:absolute;inset:0;opacity:0;transition:opacity 1.2s';
    v.muted=true;v.preload='auto';v.src=v.dataset.src;
  }
  if(v.paused)play();else if(v.readyState>2){v.style.opacity=1;off()}
}
if(d.readyState==='complete')heroVideo();else w.addEventListener('load',heroVideo);
})();
