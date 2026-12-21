/* Fotoğraf galerisi (lightbox) + video galerisi (YouTube modal) */
(function(){
'use strict';
var d=document,$=function(s,c){return (c||d).querySelector(s)},$$=function(s,c){return Array.prototype.slice.call((c||d).querySelectorAll(s))};
var isFile=location.protocol==='file:';

/* fotoğraf lightbox */
var gl=$('#gl'),gal=$('#gal');
if(gl&&gal){
  var imgs=$$('img',gal),i0=0,gImg=$('#glImg'),gCount=$('#glCount');
  var show=function(i){i0=(i+imgs.length)%imgs.length;var im=imgs[i0];gImg.src=im.currentSrc||im.src;gImg.alt=im.alt;gImg.width=im.naturalWidth||1200;gImg.height=im.naturalHeight||900;gCount.textContent=(i0+1)+' / '+imgs.length};
  $$('button',gal).forEach(function(b,i){b.addEventListener('click',function(){show(i);if(gl.showModal)gl.showModal();else gl.setAttribute('open','')})});
  $$('[data-gl]',gl).forEach(function(b){b.addEventListener('click',function(){if(b.dataset.gl==='close')gl.close();else show(i0+(+b.dataset.gl))})});
  gl.addEventListener('click',function(e){if(e.target===gl)gl.close()});
  gl.addEventListener('keydown',function(e){if(e.key==='ArrowRight')show(i0+1);else if(e.key==='ArrowLeft')show(i0-1)});
}

/* video modal */
var vm=$('#vm'),box=$('#vmBox');
if(vm&&box){
  $$('.vi__btn').forEach(function(b){b.addEventListener('click',function(){
    var id=b.dataset.yt;
    if(isFile){window.open('https://www.youtube.com/watch?v='+id,'_blank','noopener');return}
    var f=d.createElement('iframe');
    f.src='https://www.youtube-nocookie.com/embed/'+id+'?autoplay=1&rel=0&playsinline=1';
    f.title=b.getAttribute('aria-label').replace(/^[^:]*: /,'');
    f.allow='accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';f.allowFullscreen=true;f.referrerPolicy='strict-origin-when-cross-origin';
    box.textContent='';box.classList.toggle('is-short',b.dataset.short==='1');box.appendChild(f);
    if(vm.showModal)vm.showModal();else vm.setAttribute('open','')
  })});
  var stop=function(){box.textContent=''};
  vm.addEventListener('close',stop);
  $('[data-vm="close"]',vm).addEventListener('click',function(){vm.close()});
  vm.addEventListener('click',function(e){if(e.target===vm)vm.close()});
}
})();
