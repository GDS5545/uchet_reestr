<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Push-уведомления на телефоны и компьютеры участников (стандарт Web Push).
 *
 * Работает в Android-приложении (TWA), в установленном сайте (PWA) и в обычном Chrome/Edge/Firefox.
 * Firebase и сторонние библиотеки не нужны: ключи VAPID создаются на сайте, шифрование
 * сообщений (RFC 8291, aes128gcm) и подпись (RFC 8292, ES256) выполняются через OpenSSL.
 *
 * Получатели: все подписчики, по регионам, организациям, филиалам, статусу или адресно.
 * Отправка идёт очередью: страница админки отправляет пачками и показывает прогресс,
 * а если её закрыть, остаток дошлёт WP-Cron.
 */
final class ZAU_Push {
    const OPT = 'zau_push_settings';
    const OPT_KEYS = 'zau_push_vapid';
    const OPT_DB = 'zau_push_db_version';
    const DB_VERSION = '1';
    const NONCE = 'zau_push';
    const CRON = 'zau_push_cron';
    const BATCH = 25;

    private static $scope_cache = [];

    public static function init() {
        add_action('plugins_loaded', [__CLASS__, 'maybe_install'], 30);
        add_action('init', [__CLASS__, 'track_click'], 5);
        add_action('wp_enqueue_scripts', [__CLASS__, 'front_assets']);
        add_action('admin_menu', [__CLASS__, 'admin_menu'], 98);
        add_shortcode('zau_push_button', [__CLASS__, 'button_shortcode']);

        add_action('wp_ajax_zau_push_subscribe', [__CLASS__, 'ajax_subscribe']);
        add_action('wp_ajax_zau_push_unsubscribe', [__CLASS__, 'ajax_unsubscribe']);
        add_action('wp_ajax_zau_push_count', [__CLASS__, 'ajax_count']);
        add_action('wp_ajax_zau_push_user_search', [__CLASS__, 'ajax_user_search']);
        add_action('wp_ajax_zau_push_create', [__CLASS__, 'ajax_create']);
        add_action('wp_ajax_zau_push_process', [__CLASS__, 'ajax_process']);
        add_action('wp_ajax_zau_push_test', [__CLASS__, 'ajax_test']);
        add_action('admin_post_zau_push_save', [__CLASS__, 'save_settings']);
        add_action(self::CRON, [__CLASS__, 'cron']);
    }

    /* ---------- настройки и таблицы ---------- */

    public static function settings() {
        return wp_parse_args((array)get_option(self::OPT, []), [
            'enabled' => 1,
            'prompt' => 1,
            'prompt_app_only' => 0,
            'prompt_title' => 'Включить уведомления?',
            'prompt_text' => 'Новости профсоюза, акции и важные сообщения будут приходить на телефон.',
            'subject' => '',
        ]);
    }

    private static function t($name) { global $wpdb; return $wpdb->prefix . 'zau_push_' . $name; }

    public static function maybe_install() {
        if (get_option(self::OPT_DB) === self::DB_VERSION) { return; }
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $c = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE " . self::t('subs') . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            endpoint text NOT NULL,
            endpoint_hash char(64) NOT NULL,
            p256dh varchar(255) NOT NULL,
            auth varchar(64) NOT NULL,
            ua varchar(190) NULL,
            fails int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            last_ok datetime NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY endpoint_hash (endpoint_hash),
            KEY user_id (user_id)
        ) $c;");
        dbDelta("CREATE TABLE " . self::t('messages') . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(190) NOT NULL,
            body text NULL,
            url text NULL,
            audience longtext NULL,
            audience_label text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            finished_at datetime NULL,
            users int(11) NOT NULL DEFAULT 0,
            total int(11) NOT NULL DEFAULT 0,
            sent int(11) NOT NULL DEFAULT 0,
            failed int(11) NOT NULL DEFAULT 0,
            clicks int(11) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'sending',
            PRIMARY KEY  (id),
            KEY status (status)
        ) $c;");
        dbDelta("CREATE TABLE " . self::t('queue') . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            message_id bigint(20) unsigned NOT NULL,
            sub_id bigint(20) unsigned NOT NULL,
            status tinyint(1) NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            KEY message_status (message_id,status)
        ) $c;");
        update_option(self::OPT_DB, self::DB_VERSION, false);
    }

    /* ---------- криптография Web Push ---------- */

    private static function b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

    private static function b64u_dec($s) {
        $s = strtr((string)$s, '-_', '+/');
        $r = base64_decode($s . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
        return $r === false ? '' : $r;
    }

    private static function new_ec_key() {
        return openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    }

    private static function raw_public($key) {
        $d = openssl_pkey_get_details($key);
        if (empty($d['ec']['x']) || empty($d['ec']['y'])) { return ''; }
        return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    private static function public_pem($raw) {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw;
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    /** Ключи VAPID сайта: создаются один раз. Публичный ключ нужен браузеру для подписки. */
    public static function keys() {
        $k = get_option(self::OPT_KEYS);
        if (is_array($k) && !empty($k['public']) && !empty($k['private'])) { return $k; }
        if (!function_exists('openssl_pkey_new')) { return null; }
        $key = self::new_ec_key();
        if (!$key || !openssl_pkey_export($key, $pem)) { return null; }
        $pub = self::raw_public($key);
        if (strlen($pub) !== 65) { return null; }
        $k = ['public' => self::b64u($pub), 'private' => $pem, 'created' => current_time('mysql')];
        update_option(self::OPT_KEYS, $k, false);
        return $k;
    }

    private static function der_to_raw($der) {
        $pos = 2;
        if (ord($der[1]) & 0x80) { $pos += ord($der[1]) & 0x7f; }
        $pos++; $rl = ord($der[$pos++]); $r = substr($der, $pos, $rl); $pos += $rl;
        $pos++; $sl = ord($der[$pos++]); $s = substr($der, $pos, $sl);
        $r = str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
        return $r . $s;
    }

    private static function subject() {
        $s = trim((string)self::settings()['subject']);
        if ($s === '') { $s = (string)get_option('admin_email'); }
        if (strpos($s, 'mailto:') !== 0 && strpos($s, 'https://') !== 0) { $s = 'mailto:' . $s; }
        return $s;
    }

    private static $jwt_cache = [];

    private static function vapid_header($endpoint) {
        $k = self::keys();
        if (!$k) { return ''; }
        $p = wp_parse_url($endpoint);
        $aud = $p['scheme'] . '://' . $p['host'] . (!empty($p['port']) && (int)$p['port'] !== 443 ? ':' . (int)$p['port'] : '');
        if (isset(self::$jwt_cache[$aud]) && self::$jwt_cache[$aud][1] > time() + 600) {
            return 'vapid t=' . self::$jwt_cache[$aud][0] . ', k=' . $k['public'];
        }
        $exp = time() + 12 * HOUR_IN_SECONDS;
        $data = self::b64u(wp_json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.' . self::b64u(wp_json_encode(['aud' => $aud, 'exp' => $exp, 'sub' => self::subject()], JSON_UNESCAPED_SLASHES));
        if (!openssl_sign($data, $der, $k['private'], OPENSSL_ALGO_SHA256)) { return ''; }
        $jwt = $data . '.' . self::b64u(self::der_to_raw($der));
        self::$jwt_cache[$aud] = [$jwt, $exp];
        return 'vapid t=' . $jwt . ', k=' . $k['public'];
    }

    /** Шифрование содержимого для одного устройства (RFC 8291). */
    public static function encrypt($payload, $p256dh, $authSecret) {
        $uaPub = self::b64u_dec($p256dh);
        $auth = self::b64u_dec($authSecret);
        if (strlen($uaPub) !== 65 || strlen($auth) < 16) { return null; }
        $eph = self::new_ec_key();
        if (!$eph) { return null; }
        $asPub = self::raw_public($eph);
        $peer = openssl_pkey_get_public(self::public_pem($uaPub));
        if (!$peer) { return null; }
        $shared = openssl_pkey_derive($peer, $eph, 32);
        if (!$shared) { return null; }
        $prkKey = hash_hmac('sha256', $shared, $auth, true);
        $ikm = hash_hmac('sha256', "WebPush: info\0" . $uaPub . $asPub . "\x01", $prkKey, true);
        $salt = random_bytes(16);
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\0\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\0\x01", $prk, true), 0, 12);
        $tag = '';
        $ct = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ct === false) { return null; }
        return $salt . pack('N', 4096) . chr(65) . $asPub . $ct . $tag;
    }

    /** Разрешённые push-сервисы браузеров: защищает сервер от подстановки чужих адресов. */
    private static function endpoint_ok($url) {
        $p = wp_parse_url((string)$url);
        if (empty($p['scheme']) || $p['scheme'] !== 'https' || empty($p['host'])) { return false; }
        $h = strtolower($p['host']);
        $allowed = ['fcm.googleapis.com', 'android.googleapis.com', 'updates.push.services.mozilla.com', 'push.services.mozilla.com', 'web.push.apple.com'];
        if (in_array($h, $allowed, true)) { return true; }
        foreach (['.push.apple.com', '.notify.windows.com', '.push.services.mozilla.com'] as $suffix) {
            if (substr($h, -strlen($suffix)) === $suffix) { return true; }
        }
        return (bool)apply_filters('zau_push_endpoint_allowed', false, $h);
    }

    /** Отправка на одно устройство. Возвращает 'ok', 'gone' (подписка больше не существует) или 'fail'. */
    private static function send_to($sub, $payload) {
        if (!self::endpoint_ok($sub->endpoint)) { return 'gone'; }
        $body = self::encrypt($payload, $sub->p256dh, $sub->auth);
        $auth = self::vapid_header($sub->endpoint);
        if ($body === null || $auth === '') { return 'fail'; }
        $r = wp_remote_post($sub->endpoint, [
            'timeout' => 10,
            'redirection' => 0,
            'headers' => [
                'Authorization' => $auth,
                'Content-Encoding' => 'aes128gcm',
                'Content-Type' => 'application/octet-stream',
                'TTL' => '86400',
                'Urgency' => 'normal',
            ],
            'body' => $body,
        ]);
        if (is_wp_error($r)) { return 'fail'; }
        $code = (int)wp_remote_retrieve_response_code($r);
        if ($code >= 200 && $code < 300) { return 'ok'; }
        if (in_array($code, [404, 410], true)) { return 'gone'; }
        return 'fail';
    }

    private static function mark_result($sub, $res) {
        global $wpdb;
        if ($res === 'ok') {
            $wpdb->update(self::t('subs'), ['fails' => 0, 'last_ok' => current_time('mysql')], ['id' => (int)$sub->id]);
        } elseif ($res === 'gone') {
            $wpdb->delete(self::t('subs'), ['id' => (int)$sub->id]);
        } else {
            $wpdb->query($wpdb->prepare("UPDATE " . self::t('subs') . " SET fails=fails+1 WHERE id=%d", (int)$sub->id));
            $wpdb->query("DELETE FROM " . self::t('subs') . " WHERE fails>=15");
        }
    }

    private static function payload($msg) {
        $url = $msg->url ? $msg->url : home_url('/');
        $url = add_query_arg('zau_pc', (int)$msg->id, $url);
        $icon = class_exists('ZAU_PWA') ? ZAU_PWA::icon_url(192) : '';
        $data = ['title' => (string)$msg->title, 'body' => (string)$msg->body, 'url' => $url, 'icon' => $icon, 'badge' => plugins_url('assets/images/push-badge.png', dirname(__DIR__) . '/zau-certificate-generator.php'), 'tag' => 'zau-' . (int)$msg->id];
        return wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /* ---------- подписка с устройства ---------- */

    private static function enqueue_client($prompt) {
        $k = self::keys();
        if (!$k) { return false; }
        $main = dirname(__DIR__) . '/zau-certificate-generator.php';
        $file = dirname(__DIR__) . '/assets/js/zau-push.js';
        wp_enqueue_script('zau-push', plugins_url('assets/js/zau-push.js', $main), [], is_file($file) ? (string)filemtime($file) : ZAU_Certificate_PDF_Generator::VERSION, true);
        $s = self::settings();
        wp_localize_script('zau-push', 'ZAU_PUSH', [
            'ajax' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce(self::NONCE),
            'key' => $k['public'],
            'uid' => get_current_user_id(),
            'sw' => add_query_arg('zau_pwa', 'sw', home_url('/')),
            'scope' => wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/',
            'prompt' => $prompt ? 1 : 0,
            'title' => $s['prompt_title'],
            'text' => $s['prompt_text'],
            'color' => class_exists('ZAU_PWA') ? ZAU_PWA::settings()['theme_color'] : '#1565C0',
        ]);
        return true;
    }

    /** Открыто ли из приложения (Android TWA открывает сайт с ?zau_app=1). Метка запоминается в cookie. */
    public static function is_app() {
        if (!empty($_GET['zau_app']) && empty($_COOKIE['zau_app']) && !headers_sent()) {
            setcookie('zau_app', '1', ['expires' => time() + 10 * YEAR_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'samesite' => 'Lax']);
            $_COOKIE['zau_app'] = '1';
        }
        return !empty($_COOKIE['zau_app']) || !empty($_GET['zau_app']);
    }

    public static function front_assets() {
        $s = self::settings();
        if (!is_user_logged_in() || empty($s['enabled']) || is_admin()) { return; }
        if (class_exists('ZAU_PWA') && empty(ZAU_PWA::settings()['enabled'])) { return; }
        $isStaff = current_user_can('manage_options') || current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE);
        $isApp = self::is_app();
        self::enqueue_client(!empty($s['prompt']) && !$isStaff && (empty($s['prompt_app_only']) || $isApp));
    }

    public static function button_shortcode($atts = []) {
        $a = shortcode_atts(['label' => 'Включить уведомления', 'on_label' => 'Уведомления включены', 'off_label' => 'Отключить'], (array)$atts, 'zau_push_button');
        if (!is_user_logged_in() || empty(self::settings()['enabled'])) { return ''; }
        return '<div class="zau-push-toggle" data-zau-push-toggle hidden>'
            . '<button type="button" class="zau-union-button" data-zau-push-enable>' . esc_html($a['label']) . '</button>'
            . '<span class="zau-push-on" data-zau-push-on hidden>✓ ' . esc_html($a['on_label']) . ' <button type="button" class="zau-union-button zau-secondary-button" data-zau-push-disable>' . esc_html($a['off_label']) . '</button></span>'
            . '<small class="zau-push-denied" data-zau-push-denied hidden>Уведомления запрещены в настройках телефона или браузера. Разрешите их для этого приложения и обновите страницу.</small>'
            . '</div>';
    }

    public static function ajax_subscribe() {
        check_ajax_referer(self::NONCE, 'nonce');
        $uid = get_current_user_id();
        if (!$uid) { wp_send_json_error(['message' => 'Нужно войти.'], 403); }
        $endpoint = esc_url_raw(wp_unslash($_POST['endpoint'] ?? ''), ['https']);
        $p256dh = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)wp_unslash($_POST['p256dh'] ?? ''));
        $auth = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)wp_unslash($_POST['auth'] ?? ''));
        if (!self::endpoint_ok($endpoint) || strlen(self::b64u_dec($p256dh)) !== 65 || strlen(self::b64u_dec($auth)) < 16) {
            wp_send_json_error(['message' => 'Неверные данные подписки.'], 400);
        }
        global $wpdb;
        $hash = hash('sha256', $endpoint);
        $now = current_time('mysql');
        $ua = substr(sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 190);
        $id = (int)$wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::t('subs') . " WHERE endpoint_hash=%s", $hash));
        $row = ['user_id' => $uid, 'endpoint' => $endpoint, 'endpoint_hash' => $hash, 'p256dh' => $p256dh, 'auth' => $auth, 'ua' => $ua, 'fails' => 0, 'updated_at' => $now];
        if ($id) { $wpdb->update(self::t('subs'), $row, ['id' => $id]); }
        else { $row['created_at'] = $now; $wpdb->insert(self::t('subs'), $row); }
        wp_send_json_success(['ok' => 1]);
    }

    public static function ajax_unsubscribe() {
        check_ajax_referer(self::NONCE, 'nonce');
        global $wpdb;
        $endpoint = esc_url_raw(wp_unslash($_POST['endpoint'] ?? ''), ['https']);
        if ($endpoint) { $wpdb->delete(self::t('subs'), ['endpoint_hash' => hash('sha256', $endpoint), 'user_id' => get_current_user_id()]); }
        wp_send_json_success();
    }

    public static function track_click() {
        if (empty($_GET['zau_pc']) || is_admin()) { return; }
        $id = absint($_GET['zau_pc']);
        if (!$id) { return; }
        $key = 'zau_pc_' . $id . '_' . (get_current_user_id() ?: md5((string)($_SERVER['REMOTE_ADDR'] ?? '')));
        if (get_transient($key)) { return; }
        set_transient($key, 1, DAY_IN_SECONDS);
        global $wpdb;
        $wpdb->query($wpdb->prepare("UPDATE " . self::t('messages') . " SET clicks=clicks+1 WHERE id=%d", $id));
    }

    /* ---------- выбор получателей ---------- */

    /** Регион для сравнения: без регистра, лишних пробелов и приставки «г.»/«город» («г. Астана» = «Астана»). */
    private static function norm($v) {
        $v = trim(preg_replace('/\s+/u', ' ', (string)$v));
        $v = function_exists('mb_strtolower') ? mb_strtolower($v, 'UTF-8') : strtolower($v);
        $v = str_replace('ё', 'е', $v);
        return trim(preg_replace('/^(г\.|г |город )\s*/u', '', $v));
    }

    private static function regions() {
        global $wpdb;
        $rows = array_merge(
            (array)$wpdb->get_col("SELECT DISTINCT region FROM {$wpdb->prefix}zau_union_organizations WHERE region IS NOT NULL AND region<>''"),
            (array)$wpdb->get_col("SELECT DISTINCT region FROM {$wpdb->prefix}zau_union_branches WHERE region IS NOT NULL AND region<>''")
        );
        $out = [];
        foreach ($rows as $r) {
            $r = trim(preg_replace('/\s+/u', ' ', (string)$r));
            if ($r === '') { continue; }
            $k = self::norm($r);
            if (!isset($out[$k]) || strlen($r) < strlen($out[$k])) { $out[$k] = $r; }
        }
        asort($out, SORT_STRING | SORT_FLAG_CASE);
        return $out;
    }

    private static function read_audience($raw) {
        $a = is_array($raw) ? $raw : (array)json_decode((string)$raw, true);
        $ints = function ($v) { return array_values(array_unique(array_filter(array_map('absint', (array)$v)))); };
        $mode = in_array($a['mode'] ?? '', ['all', 'filter', 'users'], true) ? $a['mode'] : 'all';
        return [
            'mode' => $mode,
            'regions' => array_values(array_unique(array_filter(array_map(function ($r) { return self::norm(sanitize_text_field($r)); }, (array)($a['regions'] ?? []))))),
            'orgs' => $ints($a['orgs'] ?? []),
            'branches' => $ints($a['branches'] ?? []),
            'users' => $ints($a['users'] ?? []),
            'status' => sanitize_text_field((string)($a['status'] ?? '')),
        ];
    }

    private static function user_scope($uid) {
        if (isset(self::$scope_cache[$uid])) { return self::$scope_cache[$uid]; }
        static $orgRegion = null, $branchRegion = null;
        global $wpdb;
        if ($orgRegion === null) {
            $orgRegion = []; $branchRegion = [];
            foreach ((array)$wpdb->get_results("SELECT id,region FROM {$wpdb->prefix}zau_union_organizations") as $r) { $orgRegion[(int)$r->id] = self::norm($r->region); }
            foreach ((array)$wpdb->get_results("SELECT id,region FROM {$wpdb->prefix}zau_union_branches") as $r) { $branchRegion[(int)$r->id] = self::norm($r->region); }
        }
        $sc = ZAU_Union_Module::instance()->member_scope($uid);
        $sc['regions'] = array_values(array_filter([$orgRegion[$sc['org']] ?? '', $branchRegion[$sc['branch']] ?? '']));
        return self::$scope_cache[$uid] = $sc;
    }

    /** Возвращает [id пользователей, id подписок] для выбранной аудитории. */
    private static function resolve($aud) {
        global $wpdb;
        $byUser = [];
        foreach ((array)$wpdb->get_results("SELECT id,user_id FROM " . self::t('subs') . " WHERE user_id>0") as $r) { $byUser[(int)$r->user_id][] = (int)$r->id; }
        $users = [];
        foreach ($byUser as $uid => $subs) {
            if ($aud['mode'] === 'users') {
                if (!in_array($uid, $aud['users'], true)) { continue; }
            } else {
                if ($aud['status'] !== '' && (string)get_user_meta($uid, 'zau_member_status', true) !== $aud['status']) { continue; }
                if ($aud['mode'] === 'filter') {
                    $sc = self::user_scope($uid);
                    $hit = ($sc['org'] && in_array((int)$sc['org'], $aud['orgs'], true))
                        || ($sc['branch'] && in_array((int)$sc['branch'], $aud['branches'], true))
                        || array_intersect($sc['regions'], $aud['regions']);
                    if (!$hit) { continue; }
                }
            }
            $users[$uid] = $subs;
        }
        $subIds = [];
        foreach ($users as $s) { $subIds = array_merge($subIds, $s); }
        return [array_keys($users), $subIds];
    }

    private static function audience_label($aud) {
        global $wpdb;
        if ($aud['mode'] === 'all') { return 'Все подписчики' . ($aud['status'] !== '' ? ' · статус «' . $aud['status'] . '»' : ''); }
        if ($aud['mode'] === 'users') { return 'Адресно: ' . count($aud['users']) . ' чел.'; }
        $parts = [];
        if ($aud['regions']) {
            $map = self::regions();
            $parts[] = 'Регионы: ' . implode(', ', array_map(function ($r) use ($map) { return $map[$r] ?? $r; }, $aud['regions']));
        }
        if ($aud['orgs']) {
            $ph = implode(',', array_fill(0, count($aud['orgs']), '%d'));
            $names = (array)$wpdb->get_col($wpdb->prepare("SELECT name FROM {$wpdb->prefix}zau_union_organizations WHERE id IN ($ph)", $aud['orgs']));
            $parts[] = 'Организации: ' . (count($names) > 3 ? implode(', ', array_slice($names, 0, 3)) . ' и ещё ' . (count($names) - 3) : implode(', ', $names));
        }
        if ($aud['branches']) {
            $ph = implode(',', array_fill(0, count($aud['branches']), '%d'));
            $parts[] = 'Филиалы: ' . implode(', ', (array)$wpdb->get_col($wpdb->prepare("SELECT name FROM {$wpdb->prefix}zau_union_branches WHERE id IN ($ph)", $aud['branches'])));
        }
        if ($aud['status'] !== '') { $parts[] = 'статус «' . $aud['status'] . '»'; }
        return implode(' · ', $parts);
    }

    /* ---------- админка ---------- */

    private static function require_admin_ajax() {
        check_ajax_referer(self::NONCE, 'nonce');
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_send_json_error(['message' => 'Недостаточно прав.'], 403); }
    }

    public static function ajax_count() {
        self::require_admin_ajax();
        $aud = self::read_audience(wp_unslash($_POST['audience'] ?? ''));
        if ($aud['mode'] === 'filter' && !$aud['regions'] && !$aud['orgs'] && !$aud['branches']) { wp_send_json_success(['users' => 0, 'devices' => 0]); }
        list($users, $subs) = self::resolve($aud);
        wp_send_json_success(['users' => count($users), 'devices' => count($subs)]);
    }

    public static function ajax_user_search() {
        self::require_admin_ajax();
        $term = trim(sanitize_text_field(wp_unslash($_POST['term'] ?? '')));
        if ((function_exists('mb_strlen') ? mb_strlen($term) : strlen($term)) < 2) { wp_send_json_success(['items' => []]); }
        global $wpdb;
        $like = '%' . $wpdb->esc_like($term) . '%';
        $digits = preg_replace('/\D/', '', $term);
        $ids = (array)$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->users} WHERE display_name LIKE %s OR user_email LIKE %s OR user_login LIKE %s LIMIT 30", $like, $like, $like));
        $metaKeys = "'first_name','last_name','zau_phone','zau_iin','zau_profile_iin'";
        $ids = array_merge($ids, (array)$wpdb->get_col($wpdb->prepare("SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key IN ($metaKeys) AND meta_value LIKE %s LIMIT 30", strlen($digits) >= 4 ? '%' . $wpdb->esc_like($digits) . '%' : $like)));
        $ids = array_slice(array_values(array_unique(array_map('absint', $ids))), 0, 30);
        $subUsers = $ids ? array_map('absint', (array)$wpdb->get_col("SELECT DISTINCT user_id FROM " . self::t('subs') . " WHERE user_id IN (" . implode(',', $ids) . ")")) : [];
        $items = [];
        foreach ($ids as $id) {
            $u = get_userdata($id);
            if (!$u) { continue; }
            $items[] = ['id' => $id, 'name' => $u->display_name, 'info' => trim($u->user_email . ' ' . get_user_meta($id, 'zau_phone', true) . ' · ' . get_user_meta($id, 'zau_organization_name', true), ' ·'), 'subscribed' => in_array($id, $subUsers, true) ? 1 : 0];
        }
        wp_send_json_success(['items' => $items]);
    }

    private static function read_message_fields() {
        $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $body = sanitize_textarea_field(wp_unslash($_POST['body'] ?? ''));
        $url = esc_url_raw(wp_unslash($_POST['url'] ?? ''));
        if ($title === '') { wp_send_json_error(['message' => 'Введите заголовок.'], 400); }
        $cut = function ($s, $n) { return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n); };
        if ($url !== '' && wp_parse_url($url, PHP_URL_HOST) !== wp_parse_url(home_url('/'), PHP_URL_HOST)) {
            wp_send_json_error(['message' => 'Ссылка должна вести на этот сайт: приложение открывает только его страницы.'], 400);
        }
        if ($url === '') {
            $cab = absint(((array)get_option('zau_union_settings', []))['cabinet_page_id'] ?? 0);
            $url = $cab ? (string)get_permalink($cab) : home_url('/');
        }
        return [$cut($title, 120), $cut($body, 400), $url];
    }

    public static function ajax_create() {
        self::require_admin_ajax();
        list($title, $body, $url) = self::read_message_fields();
        $aud = self::read_audience(wp_unslash($_POST['audience'] ?? ''));
        if ($aud['mode'] === 'filter' && !$aud['regions'] && !$aud['orgs'] && !$aud['branches']) { wp_send_json_error(['message' => 'Выберите хотя бы один регион, организацию или филиал.'], 400); }
        if ($aud['mode'] === 'users' && !$aud['users']) { wp_send_json_error(['message' => 'Добавьте получателей.'], 400); }
        list($users, $subs) = self::resolve($aud);
        if (!$subs) { wp_send_json_error(['message' => 'У выбранных участников нет устройств с включёнными уведомлениями.'], 400); }
        global $wpdb;
        $wpdb->insert(self::t('messages'), [
            'title' => $title, 'body' => $body, 'url' => $url,
            'audience' => wp_json_encode($aud, JSON_UNESCAPED_UNICODE), 'audience_label' => self::audience_label($aud),
            'created_by' => get_current_user_id(), 'created_at' => current_time('mysql'),
            'users' => count($users), 'total' => count($subs), 'status' => 'sending',
        ]);
        $mid = (int)$wpdb->insert_id;
        if (!$mid) { wp_send_json_error(['message' => 'Не удалось сохранить уведомление.'], 500); }
        foreach (array_chunk($subs, 500) as $chunk) {
            $wpdb->query("INSERT INTO " . self::t('queue') . " (message_id,sub_id,status) VALUES " . implode(',', array_map(function ($s) use ($mid) { return '(' . $mid . ',' . (int)$s . ',0)'; }, $chunk)));
        }
        if (!wp_next_scheduled(self::CRON)) { wp_schedule_single_event(time() + 90, self::CRON); }
        wp_send_json_success(['id' => $mid, 'total' => count($subs), 'users' => count($users)]);
    }

    /** Отправляет очередную пачку уведомления. Возвращает состояние. */
    private static function process($mid, $limit) {
        global $wpdb;
        $msg = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . self::t('messages') . " WHERE id=%d", $mid));
        if (!$msg) { return null; }
        if ($msg->status === 'sending') {
            $rows = (array)$wpdb->get_results($wpdb->prepare(
                "SELECT q.id AS qid, s.* FROM " . self::t('queue') . " q LEFT JOIN " . self::t('subs') . " s ON s.id=q.sub_id WHERE q.message_id=%d AND q.status=0 ORDER BY q.id LIMIT %d", $mid, $limit));
            $payload = self::payload($msg);
            $ok = 0; $bad = 0;
            foreach ($rows as $r) {
                // Пачку забирает один обработчик: строка помечается до отправки.
                if (!$wpdb->query($wpdb->prepare("UPDATE " . self::t('queue') . " SET status=3 WHERE id=%d AND status=0", (int)$r->qid))) { continue; }
                if (empty($r->id)) { $res = 'gone'; } else { $res = self::send_to($r, $payload); self::mark_result($r, $res); }
                $wpdb->update(self::t('queue'), ['status' => $res === 'ok' ? 1 : 2], ['id' => (int)$r->qid]);
                if ($res === 'ok') { $ok++; } else { $bad++; }
            }
            if ($ok || $bad) { $wpdb->query($wpdb->prepare("UPDATE " . self::t('messages') . " SET sent=sent+%d, failed=failed+%d WHERE id=%d", $ok, $bad, $mid)); }
            $left = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM " . self::t('queue') . " WHERE message_id=%d AND status IN (0,3)", $mid));
            $pending = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM " . self::t('queue') . " WHERE message_id=%d AND status=0", $mid));
            if (!$left) {
                $wpdb->update(self::t('messages'), ['status' => 'done', 'finished_at' => current_time('mysql')], ['id' => $mid]);
                $wpdb->delete(self::t('queue'), ['message_id' => $mid]);
            } elseif (!$pending && !$rows) {
                // Зависшие строки «в работе» (обработчик прервался) возвращаем в очередь.
                $wpdb->query($wpdb->prepare("UPDATE " . self::t('queue') . " SET status=0 WHERE message_id=%d AND status=3", $mid));
            }
            $msg = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . self::t('messages') . " WHERE id=%d", $mid));
        }
        return ['total' => (int)$msg->total, 'sent' => (int)$msg->sent, 'failed' => (int)$msg->failed, 'done' => $msg->status === 'done' ? 1 : 0];
    }

    public static function ajax_process() {
        self::require_admin_ajax();
        $st = self::process(absint($_POST['id'] ?? 0), self::BATCH);
        if (!$st) { wp_send_json_error(['message' => 'Уведомление не найдено.'], 404); }
        wp_send_json_success($st);
    }

    public static function cron() {
        global $wpdb;
        $start = time();
        $ids = array_map('absint', (array)$wpdb->get_col("SELECT id FROM " . self::t('messages') . " WHERE status='sending' ORDER BY id"));
        foreach ($ids as $id) {
            while (time() - $start < 25) {
                $st = self::process($id, self::BATCH);
                if (!$st || $st['done']) { break; }
            }
        }
        $wpdb->query("UPDATE " . self::t('queue') . " SET status=0 WHERE status=3");
        if ((int)$wpdb->get_var("SELECT COUNT(*) FROM " . self::t('messages') . " WHERE status='sending'") && !wp_next_scheduled(self::CRON)) {
            wp_schedule_single_event(time() + 60, self::CRON);
        }
    }

    public static function ajax_test() {
        self::require_admin_ajax();
        list($title, $body, $url) = self::read_message_fields();
        global $wpdb;
        $subs = (array)$wpdb->get_results($wpdb->prepare("SELECT * FROM " . self::t('subs') . " WHERE user_id=%d", get_current_user_id()));
        if (!$subs) { wp_send_json_error(['message' => 'На ваших устройствах уведомления не включены. Нажмите вверху этой страницы «Включить уведомления на этом устройстве» и разрешите их.'], 400); }
        $msg = (object)['id' => 0, 'title' => '[Тест] ' . $title, 'body' => $body, 'url' => $url];
        $payload = self::payload($msg);
        $ok = 0;
        foreach ($subs as $s) { $res = self::send_to($s, $payload); self::mark_result($s, $res); if ($res === 'ok') { $ok++; } }
        if (!$ok) { wp_send_json_error(['message' => 'Не удалось доставить ни на одно из ваших устройств (' . count($subs) . '). Проверьте, что сервер может отправлять запросы в интернет.'], 502); }
        wp_send_json_success(['message' => 'Отправлено на ваши устройства: ' . $ok . ' из ' . count($subs) . '.']);
    }

    public static function admin_menu() {
        add_submenu_page('zau-certificates', 'Push-уведомления', 'Push-уведомления', ZAU_Certificate_PDF_Generator::CAP_MANAGE, 'zau-push', [__CLASS__, 'page']);
    }

    public static function save_settings() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        check_admin_referer('zau_push_save');
        $old = self::settings();
        update_option(self::OPT, [
            'enabled' => empty($_POST['enabled']) ? 0 : 1,
            'prompt' => empty($_POST['prompt']) ? 0 : 1,
            'prompt_app_only' => empty($_POST['prompt_app_only']) ? 0 : 1,
            'prompt_title' => sanitize_text_field(wp_unslash($_POST['prompt_title'] ?? '')) ?: $old['prompt_title'],
            'prompt_text' => sanitize_text_field(wp_unslash($_POST['prompt_text'] ?? '')),
            'subject' => sanitize_text_field(wp_unslash($_POST['subject'] ?? '')),
        ], false);
        wp_safe_redirect(admin_url('admin.php?page=zau-push&saved=1#zau-push-settings'));
        exit;
    }

    public static function page() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        global $wpdb;
        self::maybe_install();
        $s = self::settings();
        $keys = self::keys();
        $devices = (int)$wpdb->get_var("SELECT COUNT(*) FROM " . self::t('subs') . " WHERE user_id>0");
        $people = (int)$wpdb->get_var("SELECT COUNT(DISTINCT user_id) FROM " . self::t('subs') . " WHERE user_id>0");
        $regions = self::regions();
        $orgs = (array)$wpdb->get_results("SELECT id,name,region FROM {$wpdb->prefix}zau_union_organizations ORDER BY name ASC LIMIT 5000");
        $branches = (array)$wpdb->get_results("SELECT id,name,region FROM {$wpdb->prefix}zau_union_branches WHERE active=1 ORDER BY sort_order ASC, name ASC");
        $statuses = (array)$wpdb->get_col("SELECT meta_value FROM {$wpdb->usermeta} WHERE meta_key='zau_member_status' AND meta_value<>'' GROUP BY meta_value ORDER BY COUNT(*) DESC LIMIT 30");
        $history = (array)$wpdb->get_results("SELECT * FROM " . self::t('messages') . " ORDER BY id DESC LIMIT 50");
        $pwaOff = class_exists('ZAU_PWA') && empty(ZAU_PWA::settings()['enabled']);
        $cab = absint(((array)get_option('zau_union_settings', []))['cabinet_page_id'] ?? 0);
        if ($keys && !$pwaOff) { self::enqueue_client(false); }
        ?>
        <div class="wrap zau-push-admin">
            <h1>Push-уведомления</h1>
            <?php if (!empty($_GET['saved'])): ?><div class="notice notice-success is-dismissible"><p>Сохранено.</p></div><?php endif; ?>
            <?php if (!$keys): ?><div class="notice notice-error"><p>На сервере не работает OpenSSL с ключами EC (prime256v1). Без него уведомления отправлять нельзя, обратитесь к хостингу.</p></div><?php endif; ?>
            <?php if ($pwaOff): ?><div class="notice notice-warning"><p>Установка сайта как приложения выключена (Профсоюз → Приложение). Без неё уведомления на устройства не подписываются.</p></div><?php endif; ?>
            <?php if (!is_ssl()): ?><div class="notice notice-warning"><p>Сайт открыт не по HTTPS. Уведомления работают только по HTTPS.</p></div><?php endif; ?>
            <p>Уведомления включены у <strong><?php echo (int)$people; ?></strong> участников на <strong><?php echo (int)$devices; ?></strong> устройствах. Участник включает их сам: в приложении появляется предложение «Включить уведомления», или кнопка <code>[zau_push_button]</code> в кабинете.</p>
            <?php if ($keys && !$pwaOff): ?><div class="zau-push-self"><strong>Это устройство:</strong> <?php echo self::button_shortcode(['label' => 'Включить уведомления на этом устройстве']); ?></div><?php endif; ?>

            <div class="zau-push-grid">
            <div class="card zau-push-card">
                <h2>Новое уведомление</h2>
                <p><label>Заголовок<br><input type="text" id="zp-title" class="large-text" maxlength="120" placeholder="Например: Собрание профсоюза 5 декабря"></label></p>
                <p><label>Текст<br><textarea id="zp-body" class="large-text" rows="3" maxlength="400" placeholder="Коротко: что случилось и что сделать"></textarea></label></p>
                <p><label>Что открыть по нажатию<br><input type="url" id="zp-url" class="large-text" placeholder="<?php echo esc_attr($cab ? get_permalink($cab) : home_url('/')); ?>"></label><br><small>Пусто — личный кабинет. Можно вставить ссылку на новость, акцию или любую страницу этого сайта.</small></p>

                <h3>Кому</h3>
                <p class="zau-push-modes">
                    <label><input type="radio" name="zp-mode" value="all" checked> Всем</label>
                    <label><input type="radio" name="zp-mode" value="filter"> По регионам, организациям, филиалам</label>
                    <label><input type="radio" name="zp-mode" value="users"> Адресно</label>
                </p>
                <div data-zp-show="all filter"><label>Только со статусом <select id="zp-status"><option value="">— любой —</option><?php foreach ($statuses as $st): ?><option value="<?php echo esc_attr($st); ?>"><?php echo esc_html($st); ?></option><?php endforeach; ?></select></label></div>
                <div data-zp-show="filter" hidden>
                    <p class="description">Получат участники, которые подходят хотя бы под один выбранный пункт. Регион берётся из организации или филиала участника.</p>
                    <div class="zau-push-pick">
                        <div><strong>Регионы</strong><input type="search" class="zp-filter" placeholder="Поиск"><div class="zp-list" id="zp-regions"><?php foreach ($regions as $k => $r): ?><label><input type="checkbox" value="<?php echo esc_attr($k); ?>"> <?php echo esc_html($r); ?></label><?php endforeach; ?><?php if (!$regions): ?><em>Регионы не заполнены у организаций и филиалов.</em><?php endif; ?></div></div>
                        <div><strong>Организации</strong><input type="search" class="zp-filter" placeholder="Поиск по названию или региону"><div class="zp-list" id="zp-orgs"><?php foreach ($orgs as $o): ?><label data-s="<?php echo esc_attr(self::norm($o->name . ' ' . $o->region)); ?>"><input type="checkbox" value="<?php echo (int)$o->id; ?>"> <?php echo esc_html($o->name); ?><?php if ($o->region): ?> <small>· <?php echo esc_html($o->region); ?></small><?php endif; ?></label><?php endforeach; ?></div></div>
                        <div><strong>Филиалы</strong><input type="search" class="zp-filter" placeholder="Поиск"><div class="zp-list" id="zp-branches"><?php foreach ($branches as $b): ?><label data-s="<?php echo esc_attr(self::norm($b->name . ' ' . $b->region)); ?>"><input type="checkbox" value="<?php echo (int)$b->id; ?>"> <?php echo esc_html($b->name); ?><?php if ($b->region): ?> <small>· <?php echo esc_html($b->region); ?></small><?php endif; ?></label><?php endforeach; ?></div></div>
                    </div>
                </div>
                <div data-zp-show="users" hidden>
                    <p><input type="search" id="zp-user-q" class="regular-text" placeholder="ФИО, email, телефон или ИИН"> <small>Зелёная точка — у участника включены уведомления.</small></p>
                    <div id="zp-user-results" class="zp-results"></div>
                    <div id="zp-user-chosen" class="zp-chips"></div>
                </div>
                <p class="zau-push-count" id="zp-count">Получателей: —</p>
                <p>
                    <button type="button" class="button button-primary button-large" id="zp-send">Отправить</button>
                    <button type="button" class="button" id="zp-test">Тест себе</button>
                </p>
                <div id="zp-progress" hidden><progress max="100" value="0" style="width:100%"></progress><p id="zp-progress-text"></p></div>
                <div id="zp-msg"></div>
            </div>
            <div class="card zau-push-card zau-push-preview">
                <h2>Как увидит участник</h2>
                <div class="zp-phone"><div class="zp-note"><?php $ic = class_exists('ZAU_PWA') ? ZAU_PWA::icon_url(192) : ''; if ($ic): ?><img src="<?php echo esc_url($ic); ?>" alt=""><?php endif; ?><div><b id="zp-pv-title">Заголовок</b><span id="zp-pv-body">Текст уведомления</span></div></div></div>
                <p class="description">На телефоне видно примерно 2 строки текста, остальное открывается при разворачивании уведомления.</p>
            </div>
            </div>

            <h2>История</h2>
            <table class="widefat striped"><thead><tr><th>Дата</th><th>Уведомление</th><th>Кому</th><th>Доставлено</th><th>Открыли</th><th>Автор</th></tr></thead><tbody>
            <?php if (!$history): ?><tr><td colspan="6">Пока ничего не отправляли.</td></tr><?php endif; ?>
            <?php foreach ($history as $h): $a = get_userdata((int)$h->created_by); ?>
                <tr><td><?php echo esc_html(mysql2date('d.m.Y H:i', $h->created_at)); ?></td>
                <td><strong><?php echo esc_html($h->title); ?></strong><br><small><?php echo esc_html($h->body); ?></small></td>
                <td><?php echo esc_html($h->audience_label); ?><br><small><?php echo (int)$h->users; ?> чел., <?php echo (int)$h->total; ?> устр.</small></td>
                <td><?php echo (int)$h->sent; ?> из <?php echo (int)$h->total; ?><?php if ((int)$h->failed): ?><br><small>не доставлено: <?php echo (int)$h->failed; ?></small><?php endif; ?><?php if ($h->status === 'sending'): ?><br><button type="button" class="button button-small" data-zp-resume="<?php echo (int)$h->id; ?>">Дослать</button><?php endif; ?></td>
                <td><?php echo (int)$h->clicks; ?></td>
                <td><?php echo esc_html($a ? $a->display_name : '—'); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>

            <h2 id="zau-push-settings">Настройки</h2>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="zau_push_save"><?php wp_nonce_field('zau_push_save'); ?>
                <table class="form-table" role="presentation">
                    <tr><th>Уведомления</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked(!empty($s['enabled'])); ?>> Включить push-уведомления</label></td></tr>
                    <tr><th>Предложение включить</th><td><label><input type="checkbox" name="prompt" value="1" <?php checked(!empty($s['prompt'])); ?>> Показывать участникам окно «Включить уведомления?»</label><br>
                        <label><input type="checkbox" name="prompt_app_only" value="1" <?php checked(!empty($s['prompt_app_only'])); ?>> Только в приложении, не в обычном браузере</label>
                        <p class="description">Если участник нажмёт «Позже», окно появится снова через 7 дней.</p></td></tr>
                    <tr><th><label for="zps-t">Заголовок окна</label></th><td><input id="zps-t" class="regular-text" name="prompt_title" value="<?php echo esc_attr($s['prompt_title']); ?>"></td></tr>
                    <tr><th><label for="zps-x">Текст окна</label></th><td><input id="zps-x" class="large-text" name="prompt_text" value="<?php echo esc_attr($s['prompt_text']); ?>"></td></tr>
                    <tr><th><label for="zps-s">Контакт отправителя</label></th><td><input id="zps-s" class="regular-text" name="subject" value="<?php echo esc_attr($s['subject']); ?>" placeholder="<?php echo esc_attr(get_option('admin_email')); ?>"><p class="description">Email, который видят службы Google, Apple и Mozilla, если с рассылкой что-то не так. Пусто — email администратора сайта.</p></td></tr>
                </table>
                <?php submit_button('Сохранить настройки', 'secondary'); ?>
            </form>
        </div>
        <style>
            .zau-push-grid{display:grid;grid-template-columns:minmax(0,2fr) minmax(260px,1fr);gap:20px;align-items:start}
            .zau-push-card{max-width:none;padding:8px 20px 16px}
            .zau-push-modes label{margin-right:18px}
            .zau-push-pick{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
            .zau-push-pick input[type=search]{width:100%;margin:4px 0}
            .zp-list{height:220px;overflow:auto;border:1px solid #dcdcde;border-radius:4px;padding:6px;background:#fff}
            .zp-list label{display:block;padding:3px 2px}.zp-list small{color:#646970}
            .zp-results{max-height:220px;overflow:auto}.zp-results button{display:block;width:100%;text-align:left;margin:2px 0;padding:6px 8px;border:1px solid #dcdcde;background:#fff;border-radius:4px;cursor:pointer}
            .zp-results small{color:#646970}.zp-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#c3c4c7;margin-right:6px}.zp-dot.on{background:#00a32a}
            .zp-chips span{display:inline-block;background:#f0f6fc;border:1px solid #c5d9ed;border-radius:14px;padding:3px 10px;margin:3px}.zp-chips b{cursor:pointer;margin-left:6px}
            .zau-push-count{font-size:14px;font-weight:600}
            .zau-push-self{margin:0 0 16px}.zau-push-self .zau-push-toggle{display:inline-flex;gap:8px;align-items:center}.zau-push-self button{cursor:pointer}
            .zp-phone{background:#1d2327;border-radius:22px;padding:24px 12px}.zp-note{display:flex;gap:10px;background:#fff;border-radius:14px;padding:12px}.zp-note img{width:36px;height:36px;border-radius:8px}
            .zp-note b{display:block}.zp-note span{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;color:#50575e;font-size:13px}
            @media(max-width:1100px){.zau-push-grid,.zau-push-pick{grid-template-columns:1fr}}
        </style>
        <script>
        (function(){
            var C={ajax:<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>,nonce:<?php echo wp_json_encode(wp_create_nonce(self::NONCE)); ?>},chosen={},$=function(id){return document.getElementById(id);};
            function post(action,data){var f=new FormData();f.append('action',action);f.append('nonce',C.nonce);Object.keys(data||{}).forEach(function(k){f.append(k,data[k]);});return fetch(C.ajax,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json();});}
            function mode(){return document.querySelector('input[name=zp-mode]:checked').value;}
            function vals(id){return Array.prototype.map.call(document.querySelectorAll('#'+id+' input:checked'),function(i){return i.value;});}
            function audience(){return JSON.stringify({mode:mode(),status:$('zp-status').value,regions:vals('zp-regions'),orgs:vals('zp-orgs'),branches:vals('zp-branches'),users:Object.keys(chosen)});}
            function fields(){return {title:$('zp-title').value,body:$('zp-body').value,url:$('zp-url').value};}
            function note(t,err){$('zp-msg').innerHTML='<div class="notice '+(err?'notice-error':'notice-success')+' inline"><p></p></div>';$('zp-msg').querySelector('p').textContent=t;}
            var ct;function count(){clearTimeout(ct);ct=setTimeout(function(){$('zp-count').textContent='Получателей: считаю…';post('zau_push_count',{audience:audience()}).then(function(j){$('zp-count').textContent=j.success?('Получателей: '+j.data.users+' чел. на '+j.data.devices+' устройствах'):'Получателей: —';});},300);}
            function showMode(){var m=mode();document.querySelectorAll('[data-zp-show]').forEach(function(el){el.hidden=el.getAttribute('data-zp-show').split(' ').indexOf(m)<0;});count();}
            document.querySelectorAll('input[name=zp-mode]').forEach(function(r){r.addEventListener('change',showMode);});
            document.querySelector('.zau-push-admin').addEventListener('change',function(e){if(e.target.matches('.zp-list input,#zp-status'))count();});
            document.querySelectorAll('.zp-filter').forEach(function(inp){inp.addEventListener('input',function(){var q=inp.value.toLowerCase().trim();inp.nextElementSibling.querySelectorAll('label').forEach(function(l){var s=(l.getAttribute('data-s')||l.textContent).toLowerCase();l.hidden=q!==''&&s.indexOf(q)<0;});});});
            function pv(){$('zp-pv-title').textContent=$('zp-title').value||'Заголовок';$('zp-pv-body').textContent=$('zp-body').value||'Текст уведомления';}
            $('zp-title').addEventListener('input',pv);$('zp-body').addEventListener('input',pv);
            function chips(){var box=$('zp-user-chosen');box.innerHTML='';Object.keys(chosen).forEach(function(id){var s=document.createElement('span');s.textContent=chosen[id];var x=document.createElement('b');x.textContent='×';x.onclick=function(){delete chosen[id];chips();count();};s.appendChild(x);box.appendChild(s);});}
            var st;$('zp-user-q').addEventListener('input',function(){clearTimeout(st);var q=this.value;st=setTimeout(function(){post('zau_push_user_search',{term:q}).then(function(j){var box=$('zp-user-results');box.innerHTML='';((j.data&&j.data.items)||[]).forEach(function(it){var b=document.createElement('button');b.type='button';b.innerHTML='<span class="zp-dot'+(it.subscribed?' on':'')+'"></span><strong></strong> <small></small>';b.querySelector('strong').textContent=it.name;b.querySelector('small').textContent=it.info;b.onclick=function(){chosen[it.id]=it.name;chips();count();};box.appendChild(b);});});},300);});
            function run(id,total){$('zp-progress').hidden=false;var bar=$('zp-progress').querySelector('progress');
                (function step(){post('zau_push_process',{id:id}).then(function(j){if(!j.success){note((j.data&&j.data.message)||'Ошибка отправки. Остаток дошлётся автоматически в течение нескольких минут.',true);return;}
                    var d=j.data,done=d.sent+d.failed;bar.value=d.total?Math.round(done*100/d.total):100;$('zp-progress-text').textContent='Отправлено '+done+' из '+d.total+(d.failed?' (не доставлено: '+d.failed+')':'');
                    if(d.done){note('Готово. Доставлено на '+d.sent+' устройств из '+d.total+'.');setTimeout(function(){location.reload();},2500);}else step();},function(){note('Связь прервалась. Остаток дошлётся автоматически в течение нескольких минут.',true);});})();}
            $('zp-send').addEventListener('click',function(){var f=fields();if(!f.title.trim()){note('Введите заголовок.',true);return;}
                if(!confirm('Отправить уведомление? '+$('zp-count').textContent))return;var b=this;b.disabled=true;var d=f;d.audience=audience();
                post('zau_push_create',d).then(function(j){b.disabled=false;if(!j.success){note(j.data.message,true);return;}run(j.data.id,j.data.total);},function(){b.disabled=false;note('Нет связи с сервером.',true);});});
            $('zp-test').addEventListener('click',function(){var f=fields();if(!f.title.trim()){note('Введите заголовок.',true);return;}post('zau_push_test',f).then(function(j){note(j.data.message,!j.success);});});
            document.querySelectorAll('[data-zp-resume]').forEach(function(b){b.addEventListener('click',function(){b.disabled=true;run(b.getAttribute('data-zp-resume'));});});
            showMode();
        })();
        </script>
        <?php
    }
}
ZAU_Push::init();
