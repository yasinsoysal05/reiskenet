(function(){
'use strict';
var d=document,w=window,$=function(s,r){return (r||d).querySelector(s)},$$=function(s,r){return Array.prototype.slice.call((r||d).querySelectorAll(s))};
var reduce=w.matchMedia('(prefers-reduced-motion: reduce)').matches;
var fine=w.matchMedia('(pointer:fine)').matches;
var wide=function(){return w.innerWidth>820};

/* Başlıkları kelime kelime böl (metin DOM'da aynen kalır) */
$$('.split').forEach(function(el){
  var i=0;
  (function walk(n){
    Array.prototype.slice.call(n.childNodes).forEach(function(c){
      if(c.nodeType===3){
        var f=d.createDocumentFragment();
        c.textContent.split(/(\s+)/).forEach(function(p){
          if(!p)return;
          if(/^\s+$/.test(p)){f.appendChild(d.createTextNode(' '));return}
          var o=d.createElement('span');o.className='w';var s=d.createElement('span');s.textContent=p;s.style.setProperty('--i',i++);o.appendChild(s);f.appendChild(o)
        });
        n.replaceChild(f,c)
      }else if(c.nodeType===1)walk(c)
    })
  })(el)
});

/* Görünürlük animasyonları */
var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);if(e.target.id==='tlWrap')$('#tl').style.setProperty('--tlp','100%');if(e.target.querySelector&&e.target.querySelector('[data-count]'))count(e.target)}})},{threshold:.15,rootMargin:'0px 0px -6% 0px'});
$$('.reveal,.split,.clip').forEach(function(el){io.observe(el)});
w.addEventListener('load',function(){setTimeout(function(){$$('.hero .reveal,.hero .split').forEach(function(e){e.classList.add('in')});count($('.stats'))},150)});
setTimeout(function(){$$('.hero .reveal,.hero .split').forEach(function(e){e.classList.add('in')})},800);

/* Sayaçlar */
var counted=false;
function count(root){
  if(counted||!root||!root.querySelector('[data-count]'))return;counted=true;
  $$('[data-count]',root).forEach(function(el){
    var to=+el.dataset.count;if(reduce){el.textContent=to;return}
    var t0=performance.now(),D=1600;
    (function f(t){var p=Math.min((t-t0)/D,1),e=1-Math.pow(1-p,4);el.textContent=Math.round(to*e);if(p<1)requestAnimationFrame(f)})(t0)
  })
}


/* Kaydırmaya bağlı efektler: kayan şerit, metin dolgusu, paralaks */
var mq=$('#mq'),mqW=0;
if(mq){var set=mq.innerHTML;mq.innerHTML=set+set+set;mqW=mq.scrollWidth/3}
$$('.shead>p,.shead>div>p:not(.eyebrow),.fuar .reveal>p').forEach(function(p){
  var f=d.createDocumentFragment();
  p.textContent.split(/(\s+)/).forEach(function(t){if(!t)return;if(/^\s+$/.test(t)){f.appendChild(d.createTextNode(' '));return}var s=d.createElement('span');s.className='fw';s.textContent=t;f.appendChild(s)});
  p.textContent='';p.appendChild(f);p.dataset.fw='1'
});
var fwEls=$$('[data-fw]'),parEls=$$('.eco__img img,.faq__side img');
parEls.forEach(function(i){i.style.scale='1.18'});
function fx(){
  var y=w.scrollY,vh=w.innerHeight;
  if(mq&&!reduce&&!w.gsap)mq.style.transform='translate3d('+(-((y*.55)%mqW))+'px,0,0)';
  if(reduce)return;
  fwEls.forEach(function(p){
    var r=p.getBoundingClientRect();if(r.bottom<0||r.top>vh)return;
    var prog=Math.min(Math.max((vh*.92-r.top)/(vh*.5),0),1),ws=p.children,n=ws.length;
    for(var k=0;k<n;k++)ws[k].style.opacity=(.22+.78*Math.min(Math.max(prog*n*1.15-k,0),1)).toFixed(2)
  });
  parEls.forEach(function(i){
    var r=i.parentNode.getBoundingClientRect();if(r.bottom<0||r.top>vh)return;
    var c=(r.top+r.height/2-vh/2)/vh;i.style.translate='0 '+(c*-9).toFixed(2)+'%'
  })
}

/* Üst bar: ilerleme, yapışma, gizlenme */
var hdr=$('#header'),prog=$('#progress'),lastY=0,ticking=false;
function onScroll(){
  var y=w.scrollY,h=d.documentElement.scrollHeight-w.innerHeight;
  prog.style.transform='scaleX('+(h>0?y/h:0)+')';
    d.documentElement.classList.toggle('hh-off',y>lastY+4&&y>500);
  hdr.classList.toggle('is-hidden',y>lastY+4&&y>500&&!$('#mnav').classList.contains('is-open'));
  if(y<lastY-4)hdr.classList.remove('is-hidden');
  lastY=y;seriesUpdate();fx();ticking=false
}
w.addEventListener('scroll',function(){if(!ticking){ticking=true;requestAnimationFrame(onScroll)}},{passive:true});


/* Dil seçici */
(function(){
  var ls=$('#langsel');if(!ls)return;var bt=$('.langsel__btn',ls);
  function set(o){ls.classList.toggle('is-open',o);bt.setAttribute('aria-expanded',o)}
  bt.addEventListener('click',function(e){e.stopPropagation();set(!ls.classList.contains('is-open'))});
  d.addEventListener('click',function(e){if(!ls.contains(e.target))set(false)});
  d.addEventListener('keydown',function(e){if(e.key==='Escape'&&ls.classList.contains('is-open')){set(false);bt.focus()}});
  ls.addEventListener('focusout',function(e){if(!ls.contains(e.relatedTarget))set(false)});
  if(fine){ls.addEventListener('mouseenter',function(){set(true)});ls.addEventListener('mouseleave',function(){set(false)})}
})();

/* Mobil menü */
var bg=$('#burger'),mn=$('#mnav');
function menu(o){mn.classList.toggle('is-open',o);bg.setAttribute('aria-expanded',o);d.body.style.overflow=o?'hidden':''}
bg.addEventListener('click',function(){menu(!mn.classList.contains('is-open'))});
$$('a',mn).forEach(function(a){a.addEventListener('click',function(){menu(false)})});
var vl=$('.mnav__veil',mn);if(vl)vl.addEventListener('click',function(){menu(false)});
d.addEventListener('keydown',function(e){if(e.key==='Escape')menu(false)});

/* Menü: ürün kategorisi sekmeleri */
(function(){
  var tabs=$$('.mtab',mn),panes=$$('.mpane',mn),subs=$$('.mnav__sub a',mn);
  if(!tabs.length)return;
  function show(c){
    tabs.forEach(function(t){var on=t.dataset.cat===c;t.classList.toggle('is-on',on);t.setAttribute('aria-selected',on)});
    panes.forEach(function(p){var on=p.dataset.cat===c;p.classList.toggle('is-on',on);p.hidden=!on});
    subs.forEach(function(a){a.classList.toggle('is-on',a.dataset.cat===c)});
  }
  tabs.forEach(function(t){t.addEventListener('click',function(){show(t.dataset.cat)});t.addEventListener('mouseenter',function(){if(matchMedia('(hover:hover)').matches)show(t.dataset.cat)})});
  subs.forEach(function(a){['mouseenter','focus'].forEach(function(ev){a.addEventListener(ev,function(){show(a.dataset.cat)})})});
  show(tabs[0].dataset.cat);
})();

/* Spotlight kartlar */
if(fine)d.addEventListener('pointermove',function(e){var c=e.target.closest&&e.target.closest('.spot');if(c){var r=c.getBoundingClientRect();c.style.setProperty('--mx',(e.clientX-r.left)+'px');c.style.setProperty('--my',(e.clientY-r.top)+'px')}},{passive:true});

/* Hero: imleçle parallax + video */
function heroVideo(){
  var v=$('#heroVideo'),c=navigator.connection||{};
  if(!v||reduce||c.saveData||w.innerWidth<700||/2g/.test(c.effectiveType||''))return;
  v.style.cssText='position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transition:opacity 1.2s;filter:brightness(.9) saturate(1)';
  v.preload='auto';v.src=v.dataset.src;v.load();
  var p=v.play();if(p&&p.then)p.then(function(){v.style.opacity=1}).catch(function(){});
  v.addEventListener('playing',function(){v.style.opacity=1},{once:true})
}
if(d.readyState==='complete')heroVideo();else w.addEventListener('load',heroVideo);

/* R-Pro serisi: üst üste binen kartlar */
var mdls=$$('#seriesTxt .mdl');
function seriesUpdate(){
  if(!mdls.length)return;
  if(!wide()){mdls.forEach(function(m){m.style.transform='';m.style.filter=''});return}
  var vh=w.innerHeight;
  mdls.forEach(function(m,k){
    var nx=mdls[k+1];
    if(!nx){return}
    var top=parseFloat(getComputedStyle(m).top)||0,nt=nx.getBoundingClientRect().top;
    var p=Math.min(Math.max((vh-nt)/(vh-top),0),1);
    m.style.transform='scale('+(1-.05*p).toFixed(4)+')';
    m.style.filter='brightness('+(1-.4*p).toFixed(3)+')'
  })
}
w.addEventListener('resize',seriesUpdate);

/* Uygulama panelleri */
var pns=$$('#panels .pn');
function act(p){pns.forEach(function(x){x.classList.toggle('is-active',x===p)})}
pns.forEach(function(p){p.addEventListener('pointerenter',function(){if(fine)act(p)});p.addEventListener('focus',function(){act(p)});p.addEventListener('click',function(){act(p)})});

/* Yorum şeridi: kesintisiz döngü için kopya (ekran okuyuculardan gizli) */
var rr=$('#revRow');
if(rr){
  var figs0=$$('figure',rr);
  if(reduce){
    rr.style.cssText='width:auto;overflow-x:auto;padding-inline:var(--gut);cursor:auto';
    var ctl=$('.rev__btns');if(ctl)ctl.style.display='none'
  }else{
    figs0.forEach(function(f){var c=f.cloneNode(true);c.setAttribute('aria-hidden','true');$$('a,button',c).forEach(function(a){a.tabIndex=-1});rr.appendChild(c)});
    var pos=0,loopW=0,hover=false,drag=false,sx=0,sp=0,vel=0,speed=46,lastT=0,boost=0;
    function measure(){var all=$$('figure',rr);loopW=all[figs0.length].offsetLeft-all[0].offsetLeft}
    measure();w.addEventListener('resize',measure);w.addEventListener('load',measure);
    function wrap(){if(loopW){pos=((pos%loopW)+loopW)%loopW}}
    function tick(t){
      var dt=lastT?Math.min((t-lastT)/1000,.05):0;lastT=t;
      if(!drag){
        if(boost){var step=boost*Math.min(dt*6,1);pos+=step;boost-=step;if(Math.abs(boost)<.5)boost=0}
        else if(!hover)pos+=speed*dt
      }
      wrap();rr.style.transform='translate3d('+(-pos)+'px,0,0)';requestAnimationFrame(tick)
    }
    requestAnimationFrame(tick);
    rr.parentNode.addEventListener('mouseenter',function(){hover=true});
    rr.parentNode.addEventListener('mouseleave',function(){hover=false});
    rr.addEventListener('pointerdown',function(e){drag=true;sx=e.clientX;sp=pos;rr.classList.add('is-drag');try{rr.setPointerCapture(e.pointerId)}catch(_){}});
    rr.addEventListener('pointermove',function(e){if(!drag)return;pos=sp-(e.clientX-sx)});
    function end(){if(!drag)return;drag=false;rr.classList.remove('is-drag')}
    rr.addEventListener('pointerup',end);rr.addEventListener('pointercancel',end);
    function jump(dir){var fw=figs0[0].getBoundingClientRect().width+14;boost+=dir*fw}
    var pv=$('#revPrev'),nx=$('#revNext');
    if(pv)pv.addEventListener('click',function(){jump(-1)});
    if(nx)nx.addEventListener('click',function(){jump(1)})
  }
}

/* Özel açılır liste: .field içindeki select'leri site tasarımına uygun hale getirir (select gizli kalır, form aynen çalışır) */
$$('.field select').forEach(function(sel){
  var wrap=document.createElement('div');wrap.className='dd';
  sel.parentNode.insertBefore(wrap,sel);wrap.appendChild(sel);sel.classList.add('dd__native');sel.tabIndex=-1;sel.setAttribute('aria-hidden','true');
  var lab=document.querySelector('label[for="'+sel.id+'"]');
  var btn=document.createElement('button');btn.type='button';btn.className='dd__btn';btn.setAttribute('aria-haspopup','listbox');btn.setAttribute('aria-expanded','false');
  if(lab){lab.id=lab.id||sel.id+'-l';btn.setAttribute('aria-labelledby',lab.id);lab.addEventListener('click',function(e){e.preventDefault();btn.focus()})}
  var txt=document.createElement('span');txt.className='dd__txt';btn.appendChild(txt);
  var list=document.createElement('ul');list.className='dd__list';list.setAttribute('role','listbox');list.tabIndex=-1;
  var items=[];
  var multi=sel.multiple;if(multi)wrap.classList.add('dd--multi');
  function add(o,inGrp){if(multi&&o.value==='')return;var li=document.createElement('li');li.className='dd__opt'+(inGrp?' in-grp':'')+(o.value===''?' is-ph':'');li.setAttribute('role','option');li.textContent=o.text;list.appendChild(li);items.push({li:li,o:o})}
  Array.prototype.forEach.call(sel.children,function(c){
    if(c.tagName==='OPTGROUP'){var g=document.createElement('li');g.className='dd__grp';g.setAttribute('role','presentation');g.textContent=c.label;list.appendChild(g);Array.prototype.forEach.call(c.children,function(o){add(o,true)})}
    else add(c,false)
  });
  wrap.appendChild(btn);wrap.appendChild(list);
  var cur=-1;
  function sync(){
    if(multi){var ch=Array.prototype.filter.call(sel.options,function(x){return x.selected&&x.value!==''});var ph=sel.querySelector('option[value=""]');
      txt.textContent=ch.length?ch.map(function(x){return x.text}).join(', '):(ph?ph.text:'');btn.classList.toggle('is-ph',!ch.length);
      var bd=btn.querySelector('.dd__n');if(ch.length>1){if(!bd){bd=document.createElement('b');bd.className='dd__n';btn.insertBefore(bd,btn.firstChild.nextSibling)}bd.textContent=ch.length}else if(bd)bd.remove();
      items.forEach(function(it){var on=it.o.selected;it.li.classList.toggle('is-sel',on);it.li.setAttribute('aria-selected',on)});return}
    var o=sel.options[sel.selectedIndex];txt.textContent=o?o.text:'';btn.classList.toggle('is-ph',!o||o.value==='');
    items.forEach(function(it){var on=it.o===o;it.li.classList.toggle('is-sel',on);it.li.setAttribute('aria-selected',on)})}
  function hi(i){if(items[cur])items[cur].li.classList.toggle('is-hi',false);cur=Math.max(0,Math.min(items.length-1,i));var li=items[cur].li;li.classList.add('is-hi');
    if(li.offsetTop<list.scrollTop)list.scrollTop=Math.max(li.offsetTop-40,0);else if(li.offsetTop+li.offsetHeight>list.scrollTop+list.clientHeight)list.scrollTop=li.offsetTop+li.offsetHeight-list.clientHeight+8}
  function away(e){if(!wrap.contains(e.target))shut()}
  function open(){
    wrap.classList.add('is-open');btn.setAttribute('aria-expanded','true');
    var r=btn.getBoundingClientRect();wrap.classList.toggle('up',w.innerHeight-r.bottom<330&&r.top>w.innerHeight-r.bottom);
    hi(multi?Math.max(items.findIndex(function(it){return it.o.selected}),0):Math.max(sel.selectedIndex,0));
    document.addEventListener('mousedown',away,true)
  }
  function shut(f){wrap.classList.toggle('is-open',false);btn.setAttribute('aria-expanded','false');document.removeEventListener('mousedown',away,true);if(f)btn.focus()}
  function pick(i){
    if(multi){var o=items[i].o,solo=function(x){return x.parentNode===sel&&x.value!==''},ex=solo(o);
      o.selected=!o.selected;
      if(o.selected)Array.prototype.forEach.call(sel.options,function(x){if(x!==o&&(ex||solo(x)))x.selected=false});
      sel.dispatchEvent(new Event('change',{bubbles:true}));sync();return}
    sel.selectedIndex=Array.prototype.indexOf.call(sel.options,items[i].o);sel.dispatchEvent(new Event('change',{bubbles:true}));sync();shut(true)}
  btn.addEventListener('click',function(){wrap.classList.contains('is-open')?shut():open()});
  items.forEach(function(it,i){it.li.addEventListener('click',function(){pick(i)});it.li.addEventListener('mousemove',function(){if(cur!==i)hi(i)})});
  btn.addEventListener('keydown',function(e){
    var k=e.key,o=wrap.classList.contains('is-open');
    if(k==='ArrowDown'||k==='ArrowUp'){e.preventDefault();if(!o)open();else hi(cur+(k==='ArrowDown'?1:-1))}
    else if(k==='Enter'||k===' '){e.preventDefault();if(!o)open();else pick(cur)}
    else if(k==='Escape'&&o){e.preventDefault();shut(true)}
    else if(k==='Tab'&&o)shut();
    else if(k==='Home'&&o){e.preventDefault();hi(0)}
    else if(k==='End'&&o){e.preventDefault();hi(items.length-1)}
    else if(k.length===1&&!e.ctrlKey&&!e.metaKey){var q=k.toLowerCase();for(var j=1;j<=items.length;j++){var n=(cur+j)%items.length;if(items[n].o.text.toLowerCase().indexOf(q)===0){if(!o)open();hi(n);break}}}
  });
  if(sel.form)sel.form.addEventListener('reset',function(){setTimeout(sync,0)});
  sync()
});

/* Dosya ekleri: özel görünüm (gerçek input şeffaf olarak üstte durur) */
$$('.file').forEach(function(box){
  var inp=$('.file__in',box),nm=$('.file__name',box),none=nm.textContent;
  function sync(){var f=inp.files&&inp.files[0];nm.textContent=f?f.name:none;box.classList.toggle('has-file',!!f)}
  inp.addEventListener('change',sync);
  if(inp.form)inp.form.addEventListener('reset',function(){setTimeout(sync,0)})
});

/* İletişim formu */
var form=$('#contactForm');
if(form){
  var msgs=(window.I18N&&I18N.msgs)||{ad:'Lütfen adınızı yazın.',telefon:'Lütfen telefon numaranızı yazın.',eposta:'Geçerli bir e-posta adresi yazın.',mesaj:'Lütfen mesajınızı yazın.',kvkk:'Devam etmek için onay vermelisiniz.'};
  form.addEventListener('submit',function(e){
    e.preventDefault();var ok=true,first=null;
    ['ad','telefon','eposta','mesaj','kvkk'].forEach(function(n){
      var i=form.elements[n],bad=i.type==='checkbox'?!i.checked:(i.type==='email'?!/^\S+@\S+\.\S+$/.test(i.value):!i.value.trim());
      var f=i.closest('.field');f.classList.toggle('err',bad);$('.field__err',f).textContent=bad?msgs[n]:'';
      if(bad){ok=false;first=first||i}
    });
    if(!ok){first.focus();return}
    var ep=form.dataset.endpoint,st=$('#formStatus');
    if(!ep){st.hidden=false;form.reset();return}   /* önizleme: sunucu yok */
    var tk=document.querySelector('meta[name="csrf-token"]'),fd=new FormData(form),sb=$('button[type=submit]',form);
    fd.append('lang',document.documentElement.lang||'tr');
    if(sb)sb.disabled=true;
    fetch(ep,{method:'POST',body:fd,headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':tk?tk.content:''},credentials:'same-origin'})
      .then(function(r){if(!r.ok)throw r;return r.json().catch(function(){return {}})})
      .then(function(){st.textContent=st.dataset.ok||st.textContent;st.classList.remove('is-err');st.hidden=false;form.reset();st.scrollIntoView({block:'nearest',behavior:'smooth'})})
      .catch(function(){st.dataset.ok=st.dataset.ok||st.textContent;st.textContent=form.dataset.error||'Gönderilemedi, lütfen tekrar deneyin.';st.classList.add('is-err');st.hidden=false})
      .then(function(){if(sb)sb.disabled=false})
  })
}

/* ===== GSAP katmanı: yumuşak kaydırma, sahne geçişleri, imleç ===== */
(function(){
  if(!w.gsap||reduce)return;
  var gsap=w.gsap;
  if(w.ScrollTrigger)gsap.registerPlugin(w.ScrollTrigger);
  var ST=w.ScrollTrigger;

  /* Lenis: yumuşak kaydırma */
  if(w.Lenis&&ST){
    var lenis=new w.Lenis({lerp:.1,smoothWheel:true});
    w.__lenis=lenis;
    lenis.on('scroll',ST.update);
    gsap.ticker.add(function(t){lenis.raf(t*1000)});
    gsap.ticker.lagSmoothing(0);
    $$('a[href^="#"]').forEach(function(a){
      a.addEventListener('click',function(e){
        var id=a.getAttribute('href');if(id.length<2)return;
        var t=$(id);if(!t)return;e.preventDefault();menu(false);
        lenis.scrollTo(t,{offset:-(76+8),duration:1.3})
      })
    })
  }
  if(!ST)return;

  /* Hero: kaydırdıkça video yakınlaşır, başlık yukarı süzülüp solar */
  if($('#hero')){
  gsap.to('.hero__media',{scale:1.2,yPercent:12,ease:'none',scrollTrigger:{trigger:'#hero',start:'top top',end:'bottom top',scrub:true}});
  gsap.to('.hero__body',{yPercent:-16,opacity:0,ease:'none',scrollTrigger:{trigger:'#hero',start:'top top',end:'75% top',scrub:true}});
  }

  /* Uygulama panelleri: küçükten tam genişliğe büyür */
  if(wide()&&$('#panels')){
    gsap.fromTo('#panels',{scale:.84,y:60},{scale:1,y:0,ease:'none',scrollTrigger:{trigger:'#panels',start:'top 98%',end:'top 38%',scrub:.6}});
  }

  /* Kayan şerit: kaydırma hızına göre eğilir */
  var mqBox=$('.mq');
  if(mqBox&&mq){
    gsap.to(mq,{x:function(){return -mqW},ease:'none',scrollTrigger:{trigger:mqBox,start:'top bottom',end:'bottom top',scrub:.5}});
    var sk=gsap.quickTo(mqBox,'skewX',{duration:.5,ease:'power3.out'});
    ST.create({onUpdate:function(s){sk(Math.max(-5,Math.min(5,s.getVelocity()/-260)))}});
    d.addEventListener('scroll',function(){clearTimeout(mqBox._t);mqBox._t=setTimeout(function(){sk(0)},120)},{passive:true})
  }

  /* Büyük başlıklar: satır satır ışık (arka plan sayfa rengine göre) */
  gsap.utils.toArray('.series__cta h2,.fuar h2').forEach(function(h){
    gsap.from(h,{letterSpacing:'.06em',opacity:.2,ease:'none',scrollTrigger:{trigger:h,start:'top 92%',end:'top 55%',scrub:true}})
  });

  /* Magnetik butonlar */
  if(fine)$$('.btn').forEach(function(b){
    var xs=gsap.quickTo(b,'x',{duration:.5,ease:'power3.out'}),ys=gsap.quickTo(b,'y',{duration:.5,ease:'power3.out'});
    b.addEventListener('pointermove',function(e){var r=b.getBoundingClientRect();xs((e.clientX-r.left-r.width/2)*.28);ys((e.clientY-r.top-r.height/2)*.4)});
    b.addEventListener('pointerleave',function(){xs(0);ys(0)})
  });

  /* Özel imleç */
  if(fine){
    var cur=d.createElement('div');cur.className='cur';cur.setAttribute('aria-hidden','true');d.body.appendChild(cur);
    var cx=gsap.quickTo(cur,'x',{duration:.35,ease:'power3.out'}),cy=gsap.quickTo(cur,'y',{duration:.35,ease:'power3.out'});
    d.addEventListener('pointermove',function(e){
      cur.classList.add('is-on');cx(e.clientX);cy(e.clientY);
      var t=e.target.closest?e.target.closest('.vid,.pn,.cat,a,button,summary,.rail button'):null,txt='';
      cur.classList.toggle('is-big',!!(t&&t.matches('.vid,.pn,.cat')));
      cur.classList.toggle('is-link',!!(t&&!t.matches('.vid,.pn,.cat')));
      var cc=(window.I18N&&I18N.cur)||{vid:'İZLE',pn:'KEŞFET',cat:'İNCELE'};if(t&&t.matches('.vid'))txt=cc.vid;else if(t&&t.matches('.pn'))txt=cc.pn;else if(t&&t.matches('.cat'))txt=cc.cat;
      if(cur.textContent!==txt)cur.textContent=txt
    },{passive:true});
    d.documentElement.addEventListener('pointerleave',function(){cur.classList.remove('is-on')})
  }

  w.addEventListener('load',function(){ST.refresh()});
  if(d.fonts&&d.fonts.ready)d.fonts.ready.then(function(){ST.refresh()})
})();

onScroll();
})();
