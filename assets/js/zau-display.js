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


    /* Реестр: перетаскивание ширины колонок (запоминается в браузере отдельно для телефона и компьютера). */
    function setupRegistry(box) {
        var table = box.querySelector('.zau-org-registry-table'), cols = box.querySelectorAll('col');
        if (!table || !cols.length) { return; }
        var key = function () { return 'zau_reg_cols_' + (matchMedia('(max-width:760px)').matches ? 'm' : 'd'); };
        var load = function () {
            var saved = null; try { saved = JSON.parse(localStorage.getItem(key()) || 'null'); } catch (e) {}
            cols.forEach(function (c, i) { c.style.width = saved && saved[i] ? saved[i] + 'px' : ''; });
            if (reset) { reset.hidden = !saved; }
        };
        var save = function () {
            var w = []; table.querySelectorAll('thead th').forEach(function (th) { w.push(Math.round(th.getBoundingClientRect().width)); });
            try { localStorage.setItem(key(), JSON.stringify(w)); } catch (e) {}
            if (reset) { reset.hidden = false; }
        };
        var reset = null, bar = box.querySelector('.zau-org-registry-toolbar');
        if (bar) {
            reset = document.createElement('button'); reset.type = 'button'; reset.className = 'zau-reg-reset-cols'; reset.textContent = 'Сбросить ширину колонок'; reset.hidden = true;
            reset.addEventListener('click', function () { try { localStorage.removeItem(key()); } catch (e) {} load(); });
            bar.appendChild(reset);
        }
        table.querySelectorAll('thead th').forEach(function (th, i) {
            if (i === 0) { return; }
            var g = document.createElement('span'); g.className = 'zau-col-grip'; g.title = 'Потяните, чтобы изменить ширину колонки';
            th.appendChild(g);
            g.addEventListener('pointerdown', function (e) {
                e.preventDefault(); e.stopPropagation();
                // Фиксируем текущую ширину всех колонок в пикселях, затем меняем одну.
                table.querySelectorAll('thead th').forEach(function (h, j) { cols[j].style.width = Math.round(h.getBoundingClientRect().width) + 'px'; });
                var startX = e.clientX, startW = th.getBoundingClientRect().width;
                box.classList.add('zau-reg-resizing'); g.setPointerCapture && g.setPointerCapture(e.pointerId);
                function move(ev) { cols[i].style.width = Math.max(56, Math.round(startW + ev.clientX - startX)) + 'px'; }
                function up() { box.classList.remove('zau-reg-resizing'); g.removeEventListener('pointermove', move); g.removeEventListener('pointerup', up); g.removeEventListener('pointercancel', up); save(); }
                g.addEventListener('pointermove', move); g.addEventListener('pointerup', up); g.addEventListener('pointercancel', up);
            });
        });
        load();
        var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(load, 200); });
    }
    function initRegistry(scope) {
        (scope || document).querySelectorAll('.zau-reg-resizable').forEach(function (box) {
            if (box.dataset.zauRegReady) { return; } box.dataset.zauRegReady = '1'; setupRegistry(box);
        });
    }

    function init(scope) {
        initRegistry(scope);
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
