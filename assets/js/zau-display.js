/* ZAU Профсоюз 2.43 — закрепление шапки и меню кабинета, стрелки карусели. */
(function () {
    'use strict';
    var mq = { d: '(min-width:1025px)', t: '(min-width:768px) and (max-width:1024px)', m: '(max-width:767px)' };
    function device() { return matchMedia(mq.m).matches ? 'm' : (matchMedia(mq.t).matches ? 't' : 'd'); }
    // Пустое значение планшета/телефона — как на большем экране.
    function pick(o, dev) {
        if (!o) { return ''; }
        if (dev === 'd') { return o.d || ''; }
        if (dev === 't') { return o.t || o.d || ''; }
        return o.m || o.t || o.d || '';
    }

    function setupSticky(root) {
        var cfg;
        try { cfg = JSON.parse(root.getAttribute('data-zau-stick') || '{}'); } catch (e) { return; }
        var hero = root.querySelector('.zau-cabinet-hero'), nav = root.querySelector('.zau-cabinet-nav');
        function apply() {
            var dev = device();
            var heroMode = pick(cfg.hero, dev), navMode = pick(cfg.nav, dev);
            // На телефоне при нижнем закреплённом меню верхнее закрепление меню не нужно.
            var bottomNav = dev === 'm' && root.classList.contains('has-mobile-bottom-nav');
            if (hero) { hero.classList.toggle('zau-is-sticky', heroMode === 'top' || heroMode === 'compact'); }
            root.classList.toggle('zau-stick-compact', heroMode === 'compact');
            if (nav) { nav.classList.toggle('zau-is-sticky', navMode === 'top' && !bottomNav); }
            var h = hero && hero.classList.contains('zau-is-sticky') && nav && nav.classList.contains('zau-is-sticky') ? hero.getBoundingClientRect().height : 0;
            root.style.setProperty('--zau-hero-sticky-h', h + 'px');
            stuck();
        }
        function stuck() {
            [hero, nav].forEach(function (el) {
                if (!el || !el.classList.contains('zau-is-sticky')) { if (el) { el.classList.remove('is-stuck'); } return; }
                var top = parseFloat(getComputedStyle(el).top) || 0;
                el.classList.toggle('is-stuck', el.getBoundingClientRect().top <= top + 1 && window.scrollY > 0);
            });
        }
        apply();
        var t;
        window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(apply, 120); });
        window.addEventListener('scroll', stuck, { passive: true });
        if (hero && 'ResizeObserver' in window) { new ResizeObserver(function () { clearTimeout(t); t = setTimeout(apply, 60); }).observe(hero); }
    }

    function init(scope) {
        (scope || document).querySelectorAll('[data-zau-stick]').forEach(function (root) {
            if (root.dataset.zauStickReady) { return; }
            root.dataset.zauStickReady = '1';
            setupSticky(root);
        });
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-zau-car]');
        if (!b) { return; }
        var list = b.closest('.zau-car-nav') && b.closest('.zau-car-nav').previousElementSibling;
        if (!list) { return; }
        var card = list.firstElementChild, step = card ? card.getBoundingClientRect().width + (parseFloat(getComputedStyle(list).columnGap) || 12) : list.clientWidth * 0.9;
        list.scrollBy({ left: (parseInt(b.getAttribute('data-zau-car'), 10) || 1) * step, behavior: 'smooth' });
    });

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { init(); }); } else { init(); }
    // Elementor редактор перерисовывает виджеты — подхватываем их.
    window.addEventListener('elementor/frontend/init', function () {
        if (window.elementorFrontend && elementorFrontend.hooks) {
            elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($el) { init($el && $el[0]); });
        }
    });
})();
