<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Быстрый вход в приложение по PIN — как в банковских приложениях.
 *
 * Участник один раз входит (код, пароль или PIN), дальше приложение держит сессию долго,
 * а при каждом открытии и после нескольких минут в фоне показывает экран PIN.
 * Логин и пароль больше не нужны, пока не истечёт привязка устройства.
 *
 * Как определяется «приложение»: Android-приложение (TWA) открывает сайт с ?zau_app=1,
 * установленный PWA определяется по display-mode: standalone. Обе метки сохраняются в cookie zau_app.
 * В обычном браузере блокировка работает, только если это включено в настройках.
 *
 * Разблокировка хранится в cookie zau_unlock: id пользователя, срок и подпись HMAC,
 * привязанная к текущей сессии WordPress. После выхода из аккаунта она недействительна.
 */
final class ZAU_App_Lock {
    const OPT = 'zau_app_lock_settings';
    const APP_COOKIE = 'zau_app';
    const UNLOCK_COOKIE = 'zau_unlock';

    public static function init() {
        add_action('init', [__CLASS__, 'mark_app_context'], 2);
        add_action('template_redirect', [__CLASS__, 'maybe_show_lock'], 0);
        add_action('wp_head', [__CLASS__, 'head_script'], 2);
        add_filter('auth_cookie_expiration', [__CLASS__, 'auth_cookie_expiration'], 20, 3);
        add_action('wp_ajax_zau_app_unlock', [__CLASS__, 'ajax_unlock']);
        add_action('wp_ajax_zau_app_lock_ping', [__CLASS__, 'ajax_ping']);
        add_action('wp_ajax_zau_app_lock_now', [__CLASS__, 'ajax_lock_now']);
        add_action('wp_logout', [__CLASS__, 'clear_unlock_cookie']);
        add_action('set_logged_in_cookie', [__CLASS__, 'unlock_after_login'], 10, 6);
        add_action('zau_pwa_settings_after', [__CLASS__, 'settings_section']);
        add_action('admin_post_zau_app_lock_save', [__CLASS__, 'save_settings']);
    }

    public static function settings() {
        return wp_parse_args((array)get_option(self::OPT, []), [
            'enabled' => 1,
            'scope' => 'app',      // app — только в приложении; all — и в браузере
            'timeout' => 5,        // минут в фоне до блокировки; 0 — при каждом возврате
            'long_session' => 1,   // в приложении держать вход столько же, сколько привязку устройства
        ]);
    }

    private static function union_settings() {
        return wp_parse_args((array)get_option('zau_union_settings', []), [
            'pin_max_attempts' => 5, 'pin_lock_minutes' => 15, 'pin_device_days' => 365, 'login_page_id' => 0, 'cabinet_page_id' => 0,
        ]);
    }

    private static function cookie_opts($expires) {
        return [
            'expires' => (int)$expires,
            'path' => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
            'domain' => defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '',
            'secure' => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    public static function is_app() {
        return !empty($_COOKIE[self::APP_COOKIE]) || !empty($_GET['zau_app']);
    }

    /** Метка «открыто из приложения» из адреса запуска Android-приложения. */
    public static function mark_app_context() {
        if (empty($_GET['zau_app']) || !empty($_COOKIE[self::APP_COOKIE]) || headers_sent()) { return; }
        $o = self::cookie_opts(time() + 10 * YEAR_IN_SECONDS);
        $o['httponly'] = false;
        setcookie(self::APP_COOKIE, '1', $o);
        $_COOKIE[self::APP_COOKIE] = '1';
    }

    /** Пользователь, для которого вообще работает блокировка (участник с созданным PIN). */
    private static function lock_user() {
        if (!is_user_logged_in()) { return null; }
        $s = self::settings();
        if (empty($s['enabled'])) { return null; }
        if ($s['scope'] !== 'all' && !self::is_app()) { return null; }
        $user = wp_get_current_user();
        if (!$user || !$user->ID) { return null; }
        if (user_can($user, 'manage_options') || user_can($user, ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { return null; }
        $u = self::union_settings();
        if (isset($u['auth_pin_enabled']) && empty($u['auth_pin_enabled'])) { return null; }
        if (!get_user_meta($user->ID, 'zau_login_pin_hash', true)) { return null; }
        return $user;
    }

    private static function ttl() {
        $t = (int)self::settings()['timeout'];
        return $t > 0 ? $t * MINUTE_IN_SECONDS : 90;
    }

    private static function sign($uid, $exp, $token = null) {
        if ($token === null) { $token = function_exists('wp_get_session_token') ? wp_get_session_token() : ''; }
        return hash_hmac('sha256', $uid . '|' . $exp . '|' . $token, wp_salt('auth'));
    }

    private static function is_unlocked($user) {
        $raw = (string)($_COOKIE[self::UNLOCK_COOKIE] ?? '');
        if (!preg_match('/^(\d+)\.(\d+)\.([a-f0-9]{64})$/', $raw, $m)) { return false; }
        if ((int)$m[1] !== (int)$user->ID || (int)$m[2] < time()) { return false; }
        return hash_equals(self::sign((int)$m[1], (int)$m[2]), $m[3]);
    }

    private static function set_unlock($user, $token = null) {
        if (headers_sent()) { return; }
        $exp = time() + self::ttl();
        $val = (int)$user->ID . '.' . $exp . '.' . self::sign((int)$user->ID, $exp, $token);
        // Срок cookie чуть больше срока внутри подписи: проверяется подпись, а не браузер.
        setcookie(self::UNLOCK_COOKIE, $val, self::cookie_opts($exp + HOUR_IN_SECONDS));
        $_COOKIE[self::UNLOCK_COOKIE] = $val;
    }

    /** Только что вошёл (код, пароль, PIN) — экран PIN сразу не показываем. Подпись берёт токен новой сессии. */
    public static function unlock_after_login($cookie, $expire, $expiration, $user_id, $scheme = 'logged_in', $token = '') {
        $user = get_user_by('id', (int)$user_id);
        if ($user && $token !== '') { self::set_unlock($user, (string)$token); }
    }

    public static function clear_unlock_cookie() {
        if (!headers_sent()) { setcookie(self::UNLOCK_COOKIE, '', self::cookie_opts(time() - DAY_IN_SECONDS)); }
        unset($_COOKIE[self::UNLOCK_COOKIE]);
    }

    /** В приложении после входа с «запомнить» сессия живёт столько же, сколько привязка устройства. */
    public static function auth_cookie_expiration($length, $user_id, $remember) {
        $s = self::settings();
        if (!$remember || empty($s['enabled']) || empty($s['long_session']) || !self::is_app()) { return $length; }
        if (!get_user_meta((int)$user_id, 'zau_login_pin_hash', true)) { return $length; }
        $days = max(30, min(3650, (int)self::union_settings()['pin_device_days']));
        return max((int)$length, $days * DAY_IN_SECONDS);
    }

    private static function skip_request() {
        if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) { return true; }
        if (is_feed() || is_robots() || is_trackback()) { return true; }
        if (!empty($_GET['zau_pwa']) || isset($_GET['elementor-preview'])) { return true; }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { return true; }
        // Проверка документа по QR должна открываться без PIN.
        if (!empty($_GET['zau_verify']) || get_query_var('zau_verify')) { return true; }
        return false;
    }

    public static function maybe_show_lock() {
        if (self::skip_request()) { return; }
        $user = self::lock_user();
        if (!$user) { return; }
        if (self::is_unlocked($user)) { self::set_unlock($user); return; }
        self::render_lock($user);
        exit;
    }

    /** В <head>: метка установленного PWA и авто-блокировка после возврата из фона. */
    public static function head_script() {
        if (is_admin()) { return; }
        $user = self::lock_user();
        $isLocked = $user ? 1 : 0;
        $ttlMs = $user ? ((int)self::settings()['timeout'] > 0 ? (int)self::settings()['timeout'] * 60000 : 10000) : 0;
        $ajax = wp_json_encode(admin_url('admin-ajax.php'));
        $scope = self::settings()['scope'] === 'all' ? 1 : 0;
        $needCheck = (is_user_logged_in() && !self::is_app() && !empty(self::settings()['enabled'])) ? 1 : 0;
        ?>
<script>(function(){try{var app=matchMedia('(display-mode: standalone)').matches||navigator.standalone===true||/^android-app:\/\//.test(document.referrer||'');
if(app&&document.cookie.indexOf('<?php echo self::APP_COOKIE; ?>=')<0){document.cookie='<?php echo self::APP_COOKIE; ?>=1;path=/;max-age=315360000;samesite=lax'+(location.protocol==='https:'?';secure':'');if(<?php echo $needCheck; ?>&&!<?php echo $scope; ?>){location.reload();return;}}
if(!<?php echo $isLocked; ?>)return;var ajax=<?php echo $ajax; ?>,ttl=<?php echo (int)$ttlMs; ?>,hid=0;
function post(a){var f=new FormData();f.append('action',a);return fetch(ajax,{method:'POST',body:f,credentials:'same-origin'});}
setInterval(function(){if(document.visibilityState==='visible')post('zau_app_lock_ping').catch(function(){});},60000);
document.addEventListener('visibilitychange',function(){if(document.visibilityState==='hidden'){hid=Date.now();return;}
if(hid&&Date.now()-hid>=ttl){post('zau_app_lock_now').then(function(){location.reload();},function(){location.reload();});}hid=0;});
window.addEventListener('pageshow',function(e){if(e.persisted)location.reload();});}catch(e){}})();</script>
        <?php
    }

    public static function ajax_ping() {
        $user = self::lock_user();
        if ($user && self::is_unlocked($user)) { self::set_unlock($user); wp_send_json_success(['locked' => 0]); }
        wp_send_json_success(['locked' => $user ? 1 : 0]);
    }

    public static function ajax_lock_now() {
        self::clear_unlock_cookie();
        wp_send_json_success();
    }

    public static function ajax_unlock() {
        check_ajax_referer('zau_app_unlock', 'nonce');
        $user = self::lock_user();
        if (!$user) { wp_send_json_success(['reload' => 1]); }
        $u = self::union_settings();
        $key = 'zau_app_unlock_' . (int)$user->ID;
        $state = get_transient($key);
        if (is_array($state) && !empty($state['locked'])) {
            wp_send_json_error(['message' => 'Слишком много попыток. Подождите ' . max(1, (int)$u['pin_lock_minutes']) . ' мин. или войдите заново.', 'blocked' => 1], 429);
        }
        $pin = preg_replace('/\D/', '', (string)wp_unslash($_POST['pin'] ?? ''));
        $hash = (string)get_user_meta($user->ID, 'zau_login_pin_hash', true);
        if ($pin === '' || !$hash || !wp_check_password($pin, $hash, $user->ID)) {
            $attempts = (is_array($state) ? (int)($state['attempts'] ?? 0) : 0) + 1;
            $max = max(3, (int)$u['pin_max_attempts']);
            set_transient($key, ['attempts' => $attempts, 'locked' => $attempts >= $max], max(1, (int)$u['pin_lock_minutes']) * MINUTE_IN_SECONDS);
            $left = $max - $attempts;
            $msg = $left > 0 ? 'Неверный PIN. Осталось попыток: ' . $left . '.' : 'Слишком много попыток. Подождите ' . max(1, (int)$u['pin_lock_minutes']) . ' мин. или войдите заново.';
            wp_send_json_error(['message' => $msg, 'blocked' => $left > 0 ? 0 : 1], 400);
        }
        delete_transient($key);
        self::set_unlock($user);
        wp_send_json_success(['reload' => 1]);
    }

    private static function render_lock($user) {
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex');
        $pwa = class_exists('ZAU_PWA') ? ZAU_PWA::settings() : ['theme_color' => '#1565C0', 'name' => get_bloginfo('name')];
        $color = sanitize_hex_color($pwa['theme_color'] ?? '') ?: '#1565C0';
        $icon = class_exists('ZAU_PWA') ? ZAU_PWA::icon_url(192) : '';
        $name = trim($user->first_name) !== '' ? $user->first_name : $user->display_name;
        $u = self::union_settings();
        $login = !empty($u['login_page_id']) ? get_permalink((int)$u['login_page_id']) : home_url('/');
        $logout = wp_logout_url($login ?: home_url('/'));
        $cfg = wp_json_encode(['ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('zau_app_unlock')]);
        ?><!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="<?php echo esc_attr($color); ?>"><meta name="robots" content="noindex">
<title>Вход по PIN</title>
<style>
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}html,body{margin:0;height:100%}
body{font:16px/1.4 -apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:<?php echo esc_attr($color); ?>;color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:space-between;min-height:100vh;padding:max(24px,env(safe-area-inset-top)) 20px max(20px,env(safe-area-inset-bottom));user-select:none}
.top{text-align:center;margin-top:4vh}.logo{width:76px;height:76px;border-radius:20px;background:#fff;display:block;margin:0 auto 16px;object-fit:contain}
h1{margin:0 0 6px;font-size:22px;font-weight:700}p{margin:0;opacity:.85}
.dots{display:flex;gap:14px;justify-content:center;margin:26px 0 10px;min-height:16px}.dots i{width:14px;height:14px;border-radius:50%;border:2px solid #fff;display:block;transition:background .15s}.dots i.on{background:#fff}
.dots.shake{animation:sh .35s}@keyframes sh{20%,60%{transform:translateX(-8px)}40%,80%{transform:translateX(8px)}}
.msg{min-height:22px;text-align:center;font-size:14px;color:#ffe08a}
.pad{display:grid;grid-template-columns:repeat(3,76px);gap:14px 26px;justify-content:center;margin:8px 0}
.pad button{width:76px;height:76px;border-radius:50%;border:0;background:rgba(255,255,255,.16);color:#fff;font-family:inherit;font-size:28px;font-weight:500;line-height:1;cursor:pointer}
.pad button:active{background:rgba(255,255,255,.34)}.pad .t{background:transparent;font-size:16px;font-weight:700}.pad button:disabled{opacity:.4}
.links{display:flex;gap:24px;justify-content:center;font-size:14px}.links a{color:#fff;opacity:.85;text-decoration:none}
</style></head><body>
<div class="top">
<?php if ($icon): ?><img class="logo" src="<?php echo esc_url($icon); ?>" alt=""><?php endif; ?>
<h1>Здравствуйте<?php echo $name !== '' ? ', ' . esc_html($name) : ''; ?>!</h1>
<p>Введите PIN-код</p>
<div class="dots" id="dots"></div>
<div class="msg" id="msg" role="alert"></div>
</div>
<div class="pad" id="pad">
<?php foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $d): ?><button type="button" data-d="<?php echo $d; ?>"><?php echo $d; ?></button><?php endforeach; ?>
<button type="button" class="t" data-act="del" aria-label="Стереть">⌫</button><button type="button" data-d="0">0</button><button type="button" class="t" data-act="ok">Войти</button>
</div>
<div class="links"><a href="<?php echo esc_url($logout); ?>">Не помню PIN</a><a href="<?php echo esc_url($logout); ?>">Другой аккаунт</a></div>
<script>(function(){var C=<?php echo $cfg; ?>,max=<?php echo max(4, (int)($u['pin_max_length'] ?? 8)); ?>,min=<?php echo max(4, (int)($u['pin_min_length'] ?? 4)); ?>,pin='',busy=false,
dots=document.getElementById('dots'),msg=document.getElementById('msg'),pad=document.getElementById('pad');
function draw(){var n=Math.max(min,pin.length),h='';for(var i=0;i<n;i++)h+='<i class="'+(i<pin.length?'on':'')+'"></i>';dots.innerHTML=h;}
function fail(t){msg.textContent=t;dots.classList.remove('shake');void dots.offsetWidth;dots.classList.add('shake');pin='';draw();if(navigator.vibrate)navigator.vibrate(120);}
function send(){if(busy)return;if(pin.length<min){fail('Введите PIN полностью: не меньше '+min+' цифр.');return;}busy=true;msg.textContent='';var f=new FormData();f.append('action','zau_app_unlock');f.append('nonce',C.nonce);f.append('pin',pin);
fetch(C.ajax,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){if(j&&j.success){location.reload();return;}busy=false;fail(j&&j.data&&j.data.message?j.data.message:'Не удалось проверить PIN.');if(j&&j.data&&j.data.blocked)pad.querySelectorAll('button').forEach(function(b){b.disabled=true;});})
.catch(function(){busy=false;fail('Нет соединения. Проверьте интернет.');});}
function key(d){if(busy)return;msg.textContent='';if(d==='del'){pin=pin.slice(0,-1);}else if(d==='ok'){send();return;}else if(pin.length<max){pin+=d;}draw();if(pin.length===max)send();}
pad.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;key(b.dataset.act||b.dataset.d);});
document.addEventListener('keydown',function(e){if(/^\d$/.test(e.key))key(e.key);else if(e.key==='Backspace')key('del');else if(e.key==='Enter')key('ok');});
draw();})();</script>
</body></html><?php
    }

    /* ---------- настройки на странице «Приложение» ---------- */

    public static function settings_section() {
        $s = self::settings();
        ?>
        <h2 id="zau-app-lock">Вход в приложение по PIN</h2>
        <?php if (!empty($_GET['lock_saved'])): ?><div class="notice notice-success is-dismissible"><p>Настройки входа по PIN сохранены.</p></div><?php endif; ?>
        <p>Как в банковских приложениях: участник один раз входит, а дальше при каждом открытии приложения вводит только свой PIN. Работает для участников, у которых создан PIN (его задают при регистрации или восстанавливают по email).</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="zau_app_lock_save"><?php wp_nonce_field('zau_app_lock_save'); ?>
            <table class="form-table" role="presentation">
                <tr><th>Экран PIN</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked(!empty($s['enabled'])); ?>> Показывать экран PIN при открытии приложения</label></td></tr>
                <tr><th>Где работает</th><td>
                    <label><input type="radio" name="scope" value="app" <?php checked($s['scope'], 'app'); ?>> Только в приложении (Android-приложение и установленный сайт)</label><br>
                    <label><input type="radio" name="scope" value="all" <?php checked($s['scope'], 'all'); ?>> Везде, в том числе в обычном браузере</label>
                </td></tr>
                <tr><th><label for="zal-t">Блокировать после</label></th><td><select id="zal-t" name="timeout">
                    <?php foreach ([0 => 'сразу при каждом возврате в приложение', 1 => '1 минуты в фоне', 5 => '5 минут в фоне', 15 => '15 минут в фоне', 30 => '30 минут в фоне', 60 => '1 часа в фоне'] as $v => $l): ?>
                        <option value="<?php echo (int)$v; ?>" <?php selected((int)$s['timeout'], $v); ?>><?php echo esc_html($l); ?></option>
                    <?php endforeach; ?></select>
                    <p class="description">При каждом новом запуске приложения после этого времени PIN спрашивается всегда.</p></td></tr>
                <tr><th>Долгий вход</th><td><label><input type="checkbox" name="long_session" value="1" <?php checked(!empty($s['long_session'])); ?>> В приложении не выходить из аккаунта, пока действует привязка устройства</label>
                    <p class="description">Срок задаётся в «Оформление и данные → Вход, PIN и API → Срок привязки устройства». Без этой галочки WordPress выходит из аккаунта через 14 дней и снова попросит код или пароль.</p></td></tr>
            </table>
            <?php submit_button('Сохранить настройки PIN', 'secondary'); ?>
        </form>
        <?php
    }

    public static function save_settings() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        check_admin_referer('zau_app_lock_save');
        $t = (int)($_POST['timeout'] ?? 5);
        update_option(self::OPT, [
            'enabled' => empty($_POST['enabled']) ? 0 : 1,
            'scope' => (($_POST['scope'] ?? '') === 'all') ? 'all' : 'app',
            'timeout' => in_array($t, [0, 1, 5, 15, 30, 60], true) ? $t : 5,
            'long_session' => empty($_POST['long_session']) ? 0 : 1,
        ], false);
        wp_safe_redirect(admin_url('admin.php?page=zau-pwa&lock_saved=1#zau-app-lock'));
        exit;
    }
}
ZAU_App_Lock::init();
