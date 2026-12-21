/* İç sayfalar: ürün galerisi + lightbox, lite-YouTube, alt gezinme (scroll-spy) */
(function(){
'use strict';
var d=document,w=window,$=function(s,c){return (c||d).querySelector(s)},$$=function(s,c){return Array.prototype.slice.call((c||d).querySelectorAll(s))};
var isFile=location.protocol==='file:';

/* Lite YouTube */
$$('.lite-yt').forEach(function(b){
  b.addEventListener('click',function(){
    if(isFile){w.open('https://www.youtube.com/watch?v='+b.dataset.yt,'_blank','noopener');return}
    var f=d.createElement('iframe');
    f.src='https://www.youtube-nocookie.com/embed/'+b.dataset.yt+'?autoplay=1&rel=0&playsinline=1';
    f.title=b.getAttribute('aria-label').replace(/^[^:]*: /,'');
    f.allow='accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';f.allowFullscreen=true;
    f.referrerPolicy='strict-origin-when-cross-origin';
    var x=d.createElement('div');x.className=b.className;x.appendChild(f);b.replaceWith(x);f.focus()
  })
});

/* Galeri + lightbox (2. sırada video slaytı) */
var gallery=$('#gallery');
if(gallery){
  var thumbs=$$('.gallery__thumb'),gMain=$('#galleryMain'),gCount=$('#galleryCount'),gi=0,gN=thumbs.length;
  var gVid=$('#galleryVideo'),gVbtn=gVid&&$('.gallery__vbtn',gVid),gFrame=null;
  var lb=$('#lightbox'),lbImg=$('#lbImg'),lbCap=$('#lbCap'),lbCount=$('#lbCount');
  var isVid=function(i){return thumbs[(i%gN+gN)%gN].hasAttribute('data-video')};
  var nImg=thumbs.filter(function(t){return !t.hasAttribute('data-video')}).length;
  var lbSync=function(){lbImg.src=gMain.src;lbImg.alt=gMain.alt;lbImg.width=gMain.width;lbImg.height=gMain.height;lbCap.textContent=gMain.alt;
    var n=0;thumbs.forEach(function(t,k){if(k<=gi&&!t.hasAttribute('data-video'))n++});lbCount.textContent=n+' / '+nImg};
  var vStop=function(){if(gFrame){gFrame.parentNode.removeChild(gFrame);gFrame=null}if(gVid)gVid.classList.remove('playing');gallery.classList.remove('is-playing')};
  var gShow=function(i){
    gi=(i+gN)%gN;var t=thumbs[gi],im=$('img',t),v=t.hasAttribute('data-video');
    thumbs.forEach(function(x,k){if(k===gi)x.setAttribute('aria-current','true');else x.removeAttribute('aria-current')});
    vStop();
    if(gVid){gVid.hidden=!v;gallery.classList.toggle('is-video',v)}
    if(!v){gMain.src=im.getAttribute('src');gMain.alt=im.alt;gMain.width=+t.dataset.w;gMain.height=+t.dataset.h}
    gCount.textContent=(gi+1)+' / '+gN;
    var row=t.parentNode;if(row.scrollWidth>row.clientWidth)row.scrollLeft=t.offsetLeft-row.clientWidth/2+t.clientWidth/2;
    if(lb.open&&!v)lbSync()
  };
  var lbStep=function(dir){var k=gi;for(var c=0;c<gN;c++){k+=dir;if(!isVid(k))break}gShow(k)};
  if(gVbtn)gVbtn.addEventListener('click',function(){
    var id=gVbtn.dataset.yt;
    if(isFile){w.open('https://www.youtube.com/watch?v='+id,'_blank','noopener');return}
    gFrame=d.createElement('iframe');gFrame.src='https://www.youtube-nocookie.com/embed/'+id+'?autoplay=1&rel=0&playsinline=1';
    gFrame.title=gVbtn.getAttribute('aria-label').replace(/^[^:]*: /,'');
    gFrame.allow='accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';gFrame.allowFullscreen=true;
    gFrame.referrerPolicy='strict-origin-when-cross-origin';gVid.appendChild(gFrame);gVid.classList.add('playing');gallery.classList.add('is-playing');gFrame.focus()
  });
  thumbs.forEach(function(t,i){t.setAttribute('aria-label',(t.hasAttribute('data-video')?((window.I18N&&I18N.video)||'Video: '):((window.I18N&&I18N.image)||'Görsel ')+(i+1)+': ')+$('img',t).alt);t.addEventListener('click',function(){gShow(i)})});
  $('.gallery__nav--prev').addEventListener('click',function(){gShow(gi-1)});
  $('.gallery__nav--next').addEventListener('click',function(){gShow(gi+1)});
  $('.gallery__zoom').addEventListener('click',function(){if(isVid(gi))return;lbSync();if(lb.showModal)lb.showModal();else lb.setAttribute('open','')});
  $$('[data-lb]',lb).forEach(function(b){b.addEventListener('click',function(){if(b.dataset.lb==='close')lb.close();else lbStep(+b.dataset.lb)})});
  lb.addEventListener('click',function(e){if(e.target===lb)lb.close()});
  lb.addEventListener('keydown',function(e){if(e.key==='ArrowRight')lbStep(1);else if(e.key==='ArrowLeft')lbStep(-1)});
  gallery.addEventListener('keydown',function(e){if(e.key==='ArrowRight'){e.preventDefault();gShow(gi+1)}else if(e.key==='ArrowLeft'){e.preventDefault();gShow(gi-1)}});
  var swipe=function(el,fn){var x0=null,y0=null;
    el.addEventListener('touchstart',function(e){x0=e.touches[0].clientX;y0=e.touches[0].clientY},{passive:true});
    el.addEventListener('touchend',function(e){if(x0===null)return;var dx=e.changedTouches[0].clientX-x0,dy=e.changedTouches[0].clientY-y0;x0=null;if(Math.abs(dx)>40&&Math.abs(dx)>Math.abs(dy)*1.4)fn(dx<0?1:-1)},{passive:true})};
  swipe($('.gallery__main'),function(dir){if(!gallery.classList.contains('is-playing'))gShow(gi+dir)});swipe($('.lightbox__stage'),lbStep)
}

/* Alt gezinme: scroll-spy */
var subnav=$('#subnav');
if(subnav){
  var links=$$('a[href^="#"]',subnav),secs=links.map(function(a){return d.getElementById(a.getAttribute('href').slice(1))});
  var spy=function(){
    var y=w.scrollY+200,act=-1;
    secs.forEach(function(s,i){if(s&&s.getBoundingClientRect().top+w.scrollY<=y)act=i});
    links.forEach(function(a,i){if(i===act){if(!a.hasAttribute('aria-current')){a.setAttribute('aria-current','true');var ul=a.closest('ul');ul.scrollLeft=a.offsetLeft-ul.clientWidth/2+a.clientWidth/2}}else a.removeAttribute('aria-current')})
  };
  w.addEventListener('scroll',spy,{passive:true});spy()
}
})();

/* v3 · sinematik iç sayfalar: hero paralaksı, yazı içindekiler vurgusu */
(function(){
var d=document,w=window,reduce=w.matchMedia&&w.matchMedia('(prefers-reduced-motion:reduce)').matches;
var bg=d.querySelector('.ph__bg');
if(bg&&!reduce){
  var tick=false;
  var upd=function(){tick=false;var y=w.pageYOffset||d.documentElement.scrollTop;if(y<w.innerHeight*1.2)bg.style.transform='translate3d(0,'+(y*.22).toFixed(1)+'px,0)'};
  w.addEventListener('scroll',function(){if(!tick){tick=true;requestAnimationFrame(upd)}},{passive:true});
}
var toc=[].slice.call(d.querySelectorAll('.toc a'));
if(toc.length&&'IntersectionObserver' in w){
  var map={};toc.forEach(function(a){map[a.getAttribute('href').slice(1)]=a});
  var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){toc.forEach(function(a){a.classList.remove('is-on')});var a=map[e.target.id];if(a)a.classList.add('is-on')}})},{rootMargin:'-20% 0px -70% 0px'});
  Object.keys(map).forEach(function(id){var el=d.getElementById(id);if(el)io.observe(el)});
}
})();
