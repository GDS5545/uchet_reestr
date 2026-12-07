/* ZAU Профсоюз — подписка устройства на push-уведомления (Web Push). */
(function () {
    'use strict';
    var C = window.ZAU_PUSH;
    if (!C) { return; }
    var supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && window.isSecureContext;
    var LS = {
        get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
    };

    function u8(b64) {
        var pad = '='.repeat((4 - b64.length % 4) % 4), s = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/')), a = new Uint8Array(s.length);
        for (var i = 0; i < s.length; i++) { a[i] = s.charCodeAt(i); }
        return a;
    }
    function b64(buf) {
        var s = '', a = new Uint8Array(buf);
        for (var i = 0; i < a.length; i++) { s += String.fromCharCode(a[i]); }
        return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }
    function post(action, data) {
        var f = new FormData();
        f.append('action', action); f.append('nonce', C.nonce);
        Object.keys(data || {}).forEach(function (k) { f.append(k, data[k]); });
        return fetch(C.ajax, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }
    function registration() {
        return navigator.serviceWorker.getRegistration(C.scope).then(function (r) {
            return r || navigator.serviceWorker.register(C.sw, { scope: C.scope });
        }).then(function () { return navigator.serviceWorker.ready; });
    }
    function current() {
        return registration().then(function (r) { return r.pushManager.getSubscription().then(function (s) { return { reg: r, sub: s }; }); });
    }
    function save(sub) {
        var j = sub.toJSON();
        return post('zau_push_subscribe', { endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth }).then(function (res) {
            if (res && res.success) { LS.set('zau_push_sync', C.uid + '|' + Date.now()); }
            return res;
        });
    }
    function subscribe() {
        return current().then(function (x) {
            var s = x.sub;
            // Если ключ сайта сменился, старая подписка недействительна.
            if (s && s.options && s.options.applicationServerKey && b64(s.options.applicationServerKey) !== C.key) {
                return s.unsubscribe().then(function () { return null; }).then(function () { return x.reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: u8(C.key) }); });
            }
            return s || x.reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: u8(C.key) });
        }).then(save);
    }
    function enable() {
        return Notification.requestPermission().then(function (p) {
            if (p !== 'granted') { refresh(); throw new Error('denied'); }
            return subscribe();
        }).then(function (r) { refresh(); return r; });
    }
    function disable() {
        return current().then(function (x) {
            if (!x.sub) { return; }
            var ep = x.sub.endpoint;
            return x.sub.unsubscribe().then(function () { return post('zau_push_unsubscribe', { endpoint: ep }); });
        }).then(function () { LS.set('zau_push_off', C.uid + ''); refresh(); });
    }

    /* Кнопки [zau_push_button] */
    function refresh() {
        var boxes = document.querySelectorAll('[data-zau-push-toggle]');
        if (!boxes.length) { return; }
        if (!supported) { return; }
        var perm = Notification.permission;
        current().then(function (x) {
            boxes.forEach(function (b) {
                b.hidden = false;
                b.querySelector('[data-zau-push-enable]').hidden = perm === 'denied' || (perm === 'granted' && !!x.sub);
                b.querySelector('[data-zau-push-on]').hidden = !(perm === 'granted' && x.sub);
                b.querySelector('[data-zau-push-denied]').hidden = perm !== 'denied';
            });
        }).catch(function () {});
    }
    document.addEventListener('click', function (e) {
        var t = e.target.closest && e.target.closest('[data-zau-push-enable],[data-zau-push-disable],[data-zau-push-banner-yes],[data-zau-push-banner-no]');
        if (!t) { return; }
        if (t.hasAttribute('data-zau-push-enable')) { t.disabled = true; LS.set('zau_push_off', ''); enable().catch(function () {}).then(function () { t.disabled = false; }); }
        if (t.hasAttribute('data-zau-push-disable')) { disable().catch(function () {}); }
        if (t.hasAttribute('data-zau-push-banner-yes')) { closeBanner(); enable().catch(function () {}); }
        if (t.hasAttribute('data-zau-push-banner-no')) { LS.set('zau_push_later', String(Date.now())); closeBanner(); }
    });

    /* Окно «Включить уведомления?» */
    function closeBanner() { var b = document.getElementById('zau-push-banner'); if (b) { b.remove(); } }
    function banner() {
        if (document.getElementById('zau-push-banner') || document.querySelector('[data-zau-app-lock]')) { return; }
        var later = parseInt(LS.get('zau_push_later') || '0', 10);
        if (later && Date.now() - later < 7 * 864e5) { return; }
        var c = C.color || '#1565C0', d = document.createElement('div');
        d.id = 'zau-push-banner';
        d.setAttribute('role', 'dialog');
        d.style.cssText = 'position:fixed;left:12px;right:12px;bottom:calc(80px + env(safe-area-inset-bottom));z-index:999999;max-width:440px;margin:0 auto;background:#fff;color:#101828;border-radius:16px;box-shadow:0 12px 40px rgba(16,24,40,.25);padding:16px 16px 12px;font:15px/1.4 -apple-system,"Segoe UI",Roboto,Arial,sans-serif';
        d.innerHTML = '<div style="display:flex;gap:12px;align-items:flex-start"><div style="flex:0 0 40px;height:40px;border-radius:12px;background:' + c + ';display:grid;place-items:center"><svg width="22" height="22" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M12 22a2.5 2.5 0 0 0 2.45-2h-4.9A2.5 2.5 0 0 0 12 22zm7-6V11a7 7 0 0 0-5.5-6.84V3.5a1.5 1.5 0 0 0-3 0v.66A7 7 0 0 0 5 11v5l-2 2v1h18v-1l-2-2z"/></svg></div>'
            + '<div style="flex:1"><b style="display:block;font-size:16px;margin-bottom:2px"></b><span></span></div></div>'
            + '<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:12px"><button type="button" data-zau-push-banner-no style="min-height:40px;padding:0 16px;border:0;border-radius:10px;background:#f2f4f7;color:#344054;font:inherit;font-weight:600;cursor:pointer">Позже</button>'
            + '<button type="button" data-zau-push-banner-yes style="min-height:40px;padding:0 18px;border:0;border-radius:10px;background:' + c + ';color:#fff;font:inherit;font-weight:700;cursor:pointer">Включить</button></div>';
        d.querySelector('b').textContent = C.title || 'Включить уведомления?';
        d.querySelector('span').textContent = C.text || '';
        document.body.appendChild(d);
    }

    function start() {
        if (!supported) { return; }
        refresh();
        var perm = Notification.permission;
        if (perm === 'granted') {
            // Подписка обновляется раз в сутки и при входе под другим аккаунтом.
            var sync = (LS.get('zau_push_sync') || '').split('|');
            var off = LS.get('zau_push_off') === C.uid + '';
            if (!off && (sync[0] !== C.uid + '' || Date.now() - parseInt(sync[1] || '0', 10) > 864e5)) { subscribe().catch(function () {}); }
        } else if (perm === 'default' && String(C.prompt) === '1') {
            setTimeout(banner, 2500);
        }
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
