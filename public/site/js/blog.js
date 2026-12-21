/* Blog listesi: ?page=N sayfalaması (canlı sitedeki /blog?page=N adresleriyle aynı). Yazılımcı notu: üretimde sunucu tarafında sayfalanmalıdır. */
(function(){
'use strict';
var d=document,g=d.getElementById('bgrid'),pg=d.getElementById('pager');
if(!g||!pg)return;
var per=+g.dataset.per||10,items=[].slice.call(g.children),pages=Math.ceil(items.length/per);
var cur=function(){var n=parseInt(new URLSearchParams(location.search).get('page'),10);return n>=1&&n<=pages?n:1};
var link=function(n,label,extra){return '<a href="'+(n===1?location.pathname:location.pathname+'?page='+n)+'" data-p="'+n+'"'+(extra||'')+' aria-label="'+((window.I18N&&I18N.page)||'Sayfa ')+n+'">'+label+'</a>'};
var render=function(n){
  items.forEach(function(el,i){el.hidden=!(i>=(n-1)*per&&i<n*per)});
  var h='';
  h+=n>1?link(n-1,'←',' rel="prev"'):'<span class="is-off">←</span>';
  for(var p=1;p<=pages;p++)h+=p===n?'<span aria-current="page">'+p+'</span>':link(p,p);
  h+=n<pages?link(n+1,'→',' rel="next"'):'<span class="is-off">→</span>';
  pg.innerHTML=h;
};
pg.addEventListener('click',function(e){var a=e.target.closest('a[data-p]');if(!a)return;e.preventDefault();var n=+a.dataset.p;history.pushState(null,'',a.getAttribute('href'));render(n);window.scrollTo({top:g.getBoundingClientRect().top+window.scrollY-120,behavior:'smooth'})});
window.addEventListener('popstate',function(){render(cur())});
render(cur());
})();
