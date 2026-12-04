<?php
/**
 * AQNIET Passkeys (WebAuthn) integration.
 *
 * Initial rollout is restricted to https://new.zdravunion.kz.
 * This stage adds the isolated persistence layer and one-time ceremony
 * challenges. No login or registration endpoints are exposed yet.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class ZAU_Passkeys {
    const VERSION = '0.2.0';
    const SCHEMA_VERSION = '1';
    const RP_ID = 'new.zdravunion.kz';
    const ORIGIN = 'https://new.zdravunion.kz';
    const CHALLENGE_TTL = 300;
    const BROWSER_COOKIE = 'zau_passkeys_browser';

    /** @var ZAU_Passkeys|null */
    private static $instance = null;

    /** @var bool */
    private $enabled = false;

    /** @var string */
    private $credentials_table = '';

    /** @var string */
    private $challenges_table = '';

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct() {
        global $wpdb;

        $this->enabled = $this->is_target_site();

        if (!$this->enabled) {
            return;
        }

        $this->credentials_table = $wpdb->prefix . 'zau_passkeys';
        $this->challenges_table = $wpdb->prefix . 'zau_passkey_challenges';

        // Schema is installed only on the explicitly approved first-rollout host.
        add_action('plugins_loaded', array($this, 'maybe_install_schema'), 30);
    }

    /**
     * Restrict the first rollout to the exact HTTPS site host.
     */
    private function is_target_site() {
        if (!function_exists('home_url') || !function_exists('wp_parse_url')) {
            return false;
        }

        $site_url = home_url('/');
        $scheme = strtolower((string) wp_parse_url($site_url, PHP_URL_SCHEME));
        $host = strtolower(rtrim((string) wp_parse_url($site_url, PHP_URL_HOST), '.'));

        return $scheme === 'https' && $host === self::RP_ID;
    }

    /**
     * Whether this module is active for the current WordPress site.
     */
    public function is_enabled() {
        return $this->enabled;
    }

    /**
     * Create/update the two Passkeys tables.
     *
     * @return void
     */
    public function maybe_install_schema() {
        if (!$this->enabled) {
            return;
        }

        if (get_option('zau_passkeys_schema_version') === self::SCHEMA_VERSION) {
            return;
        }

        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $credentials_sql = "CREATE TABLE {$this->credentials_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            user_handle char(64) NOT NULL,
            credential_id varchar(1024) NOT NULL,
            credential_id_hash char(64) NOT NULL,
            public_key longtext NOT NULL,
            sign_count bigint(20) unsigned NOT NULL DEFAULT 0,
            transports varchar(255) NULL,
            label varchar(100) NOT NULL DEFAULT '',
            aaguid char(36) NULL,
            backup_eligible tinyint(1) NOT NULL DEFAULT 0,
            backup_state tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            last_used_at datetime NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY credential_id_hash (credential_id_hash),
            KEY user_id (user_id),
            KEY user_handle (user_handle)
        ) {$charset_collate};";

        $challenges_sql = "CREATE TABLE {$this->challenges_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            ceremony_id char(32) NOT NULL,
            challenge varchar(128) NOT NULL,
            challenge_hash char(64) NOT NULL,
            ceremony varchar(20) NOT NULL,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            browser_hash char(64) NOT NULL,
            session_hash char(64) NOT NULL,
            expires_at datetime NOT NULL,
            consumed_at datetime NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY ceremony_id (ceremony_id),
            UNIQUE KEY challenge_hash (challenge_hash),
            KEY expires_at (expires_at),
            KEY user_id (user_id)
        ) {$charset_collate};";

        dbDelta($credentials_sql);
        dbDelta($challenges_sql);

        if ($wpdb->last_error === '') {
            update_option('zau_passkeys_schema_version', self::SCHEMA_VERSION, false);
        }
    }

    /**
     * Get or create a browser-binding token in an HttpOnly cookie.
     *
     * @return string|WP_Error
     */
    private function browser_token() {
        $token = isset($_COOKIE[self::BROWSER_COOKIE])
            ? (string) wp_unslash($_COOKIE[self::BROWSER_COOKIE])
            : '';

        if (preg_match('/^[a-f0-9]{64}$/', $token)) {
            return $token;
        }

        if (headers_sent()) {
            return new WP_Error(
                'zau_passkeys_headers_sent',
                'Не удалось начать защищённую процедуру Passkey. Обновите страницу и повторите попытку.'
            );
        }

        try {
            $token = bin2hex(random_bytes(32));
        } catch (Exception $exception) {
            return new WP_Error(
                'zau_passkeys_random_failed',
                'Не удалось создать защищённый токен браузера.'
            );
        }

        $expires = time() + YEAR_IN_SECONDS;
        $options = array(
            'expires'  => $expires,
            'path'     => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        );

        if (defined('COOKIE_DOMAIN') && COOKIE_DOMAIN) {
            $options['domain'] = COOKIE_DOMAIN;
        }

        setcookie(self::BROWSER_COOKIE, $token, $options);
        $_COOKIE[self::BROWSER_COOKIE] = $token;

        return $token;
    }

    /**
     * Create a short-lived, browser- and session-bound ceremony challenge.
     *
     * @param string $ceremony "create" or "get".
     * @param int    $user_id  Required for registration; zero for usernameless login.
     * @param int    $ttl      Challenge lifetime in seconds.
     *
     * @return array|WP_Error
     */
    public function create_challenge($ceremony, $user_id = 0, $ttl = self::CHALLENGE_TTL) {
        if (!$this->enabled) {
            return new WP_Error('zau_passkeys_disabled', 'Passkeys недоступны на этом сайте.');
        }

        $ceremony = sanitize_key((string) $ceremony);
        if (!in_array($ceremony, array('create', 'get'), true)) {
            return new WP_Error('zau_passkeys_invalid_ceremony', 'Неизвестный тип Passkey-процедуры.');
        }

        $user_id = absint($user_id);
        if ($ceremony === 'create' && (!$user_id || !get_user_by('id', $user_id))) {
            return new WP_Error('zau_passkeys_user_required', 'Для регистрации Passkey требуется авторизованный пользователь.');
        }

        $browser_token = $this->browser_token();
        if (is_wp_error($browser_token)) {
            return $browser_token;
        }

        $session_token = function_exists('wp_get_session_token') ? (string) wp_get_session_token() : '';
        if ($ceremony === 'create' && $session_token === '') {
            return new WP_Error('zau_passkeys_session_required', 'Сессия пользователя не подтверждена. Войдите в кабинет заново.');
        }

        $session_material = $session_token !== '' ? $session_token : $browser_token;

        try {
            $challenge = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $ceremony_id = bin2hex(random_bytes(16));
        } catch (Exception $exception) {
            return new WP_Error('zau_passkeys_random_failed', 'Не удалось создать одноразовый challenge.');
        }

        $now = time();
        $ttl = max(60, min(600, absint($ttl)));

        global $wpdb;

        $inserted = $wpdb->insert(
            $this->challenges_table,
            array(
                'ceremony_id'   => $ceremony_id,
                'challenge'     => $challenge,
                'challenge_hash'=> hash('sha256', $challenge),
                'ceremony'      => $ceremony,
                'user_id'       => $user_id,
                'browser_hash'  => hash_hmac('sha256', $browser_token, wp_salt('auth')),
                'session_hash'  => hash_hmac('sha256', $session_material, wp_salt('auth')),
                'expires_at'    => gmdate('Y-m-d H:i:s', $now + $ttl),
                'created_at'    => gmdate('Y-m-d H:i:s', $now),
            ),
            array('%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s')
        );

        if ($inserted !== 1) {
            return new WP_Error('zau_passkeys_challenge_store_failed', 'Не удалось сохранить одноразовый challenge.');
        }

        return array(
            'ceremony_id' => $ceremony_id,
            'challenge'   => $challenge,
            'expires_in'  => $ttl,
        );
    }

    /**
     * Atomically consume a challenge exactly once and verify its browser/session binding.
     *
     * @param string $ceremony_id
     * @param string $ceremony
     * @param int    $user_id
     *
     * @return object|WP_Error
     */
    public function consume_challenge($ceremony_id, $ceremony, $user_id = 0) {
        if (!$this->enabled) {
            return new WP_Error('zau_passkeys_disabled', 'Passkeys недоступны на этом сайте.');
        }

        $ceremony_id = strtolower((string) $ceremony_id);
        $ceremony = sanitize_key((string) $ceremony);
        $user_id = absint($user_id);

        if (!preg_match('/^[a-f0-9]{32}$/', $ceremony_id) || !in_array($ceremony, array('create', 'get'), true)) {
            return new WP_Error('zau_passkeys_invalid_challenge', 'Защитная процедура недействительна. Начните заново.');
        }

        $browser_token = $this->browser_token();
        if (is_wp_error($browser_token)) {
            return $browser_token;
        }

        $session_token = function_exists('wp_get_session_token') ? (string) wp_get_session_token() : '';
        $session_material = $session_token !== '' ? $session_token : $browser_token;

        $browser_hash = hash_hmac('sha256', $browser_token, wp_salt('auth'));
        $session_hash = hash_hmac('sha256', $session_material, wp_salt('auth'));

        global $wpdb;

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$this->challenges_table}
                 WHERE ceremony_id = %s AND ceremony = %s AND consumed_at IS NULL
                   AND expires_at > UTC_TIMESTAMP()",
                $ceremony_id,
                $ceremony
            )
        );

        if (!$row) {
            return new WP_Error('zau_passkeys_challenge_expired', 'Защитная процедура истекла или уже использована. Начните заново.');
        }

        if (!hash_equals((string) $row->browser_hash, $browser_hash)
            || !hash_equals((string) $row->session_hash, $session_hash)
            || (int) $row->user_id !== $user_id) {
            return new WP_Error('zau_passkeys_challenge_binding_failed', 'Защитная процедура не соответствует текущему браузеру или пользователю.');
        }

        // Compare-and-set prevents two parallel requests from consuming the same challenge.
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$this->challenges_table}
                 SET consumed_at = UTC_TIMESTAMP()
                 WHERE id = %d AND consumed_at IS NULL AND expires_at > UTC_TIMESTAMP()",
                (int) $row->id
            )
        );

        if ($updated !== 1) {
            return new WP_Error('zau_passkeys_challenge_replayed', 'Защитная процедура уже использована. Начните заново.');
        }

        return $row;
    }
}

ZAU_Passkeys::instance();
