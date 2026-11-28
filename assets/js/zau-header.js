(function(){
  function init(root){
    var hdr=root.querySelector('[data-zau-hdr]')||root;
    var btn=hdr.querySelector('[data-zau-hdr-burger]');
    if(!btn||btn.dataset.zauBound)return;
    btn.dataset.zauBound='1';
    function set(open){hdr.classList.toggle('is-open',open);btn.setAttribute('aria-expanded',open?'true':'false');}
    btn.addEventListener('click',function(){set(!hdr.classList.contains('is-open'));});
    hdr.addEventListener('click',function(e){if(e.target.closest&&e.target.closest('.zau-hdr-panel a'))set(false);});
    document.addEventListener('keydown',function(e){if(e.key==='Escape')set(false);});
    window.addEventListener('resize',function(){if(window.innerWidth>900)set(false);});
  }
  function boot(){document.querySelectorAll('[data-zau-hdr]').forEach(function(h){init(h.parentNode);});}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
  if(window.elementorFrontend&&window.elementorFrontend.hooks){window.elementorFrontend.hooks.addAction('frontend/element_ready/zau-union-header.default',function($el){init($el[0]);});}
  else window.addEventListener('elementor/frontend/init',function(){window.elementorFrontend.hooks.addAction('frontend/element_ready/zau-union-header.default',function($el){init($el[0]);});});
})();
