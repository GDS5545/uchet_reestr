<?php
/**
 * AQNIET Passkeys (WebAuthn) integration.
 *
 * Works on the site's own HTTPS domain (RP ID is taken from home_url; filter: zau_passkeys_rp_id).
 * This stage adds the isolated persistence layer and one-time ceremony
 * challenges. No login or registration endpoints are exposed yet.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class ZAU_Passkeys {
    const VERSION = '0.2.0';
    const SCHEMA_VERSION = '2';
    const CHALLENGE_TTL = 300;
    const FRESH_LOGIN_TTL = 600;
    const BROWSER_COOKIE = '__Host-zau_passkeys_browser';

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
        add_action('wp_ajax_zau_passkeys_register_options', array($this, 'ajax_register_options'));
        add_action('wp_ajax_zau_passkeys_register_verify', array($this, 'ajax_register_verify'));
        add_action('wp_ajax_zau_passkeys_list', array($this, 'ajax_list_credentials'));
        add_action('wp_ajax_zau_passkeys_delete', array($this, 'ajax_delete_credential'));
        add_action('wp_ajax_zau_passkeys_reauth', array($this, 'ajax_reauthenticate'));
        add_action('wp_ajax_zau_passkeys_reauth_code', array($this, 'ajax_send_reauth_code'));
    }

    /**
     * Relying-party ID: the site host (without port). Filterable for staging/other domains.
     */
    private function rp_id() {
        $host = strtolower(rtrim((string) wp_parse_url(home_url('/'), PHP_URL_HOST), '.'));
        return (string) apply_filters('zau_passkeys_rp_id', $host);
    }

    /**
     * Expected WebAuthn origin. Browsers allow WebAuthn only in secure contexts, so it is always https.
     */
    private function origin() {
        $port = (int) wp_parse_url(home_url('/'), PHP_URL_PORT);
        return 'https://' . $this->rp_id() . ($port && $port !== 443 ? ':' . $port : '');
    }

    /**
     * Passkeys need a real domain name (not an IP address or a bare host name).
     */
    private function is_target_site() {
        if (!function_exists('home_url') || !function_exists('wp_parse_url')) {
            return false;
        }
        $host = $this->rp_id();
        if ($host === '' || strpos($host, '.') === false || filter_var($host, FILTER_VALIDATE_IP)) {
            return false;
        }
        return true;
    }

    /**
     * Whether the user already has at least one registered Passkey.
     */
    public function user_has_passkey($user_id) {
        if (!$this->enabled) {
            return false;
        }
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->credentials_table} WHERE user_id = %d",
            (int) $user_id
        )) > 0;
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
            credential_id varchar(2048) NOT NULL,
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
        // __Host- cookies must be Secure, host-only, and scoped to Path=/.
        // The exact target-site check above guarantees this module is HTTPS-only.
        $options = array(
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Lax',
        );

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

    /**
     * Load the pinned WebAuthn implementation only when Composer dependencies exist.
     *
     * @return bool
     */
    private function webauthn_available() {
        $autoload = dirname(__DIR__) . '/vendor/autoload.php';
        if (!is_readable($autoload)) {
            return false;
        }
        require_once $autoload;
        return class_exists('\ReportUri\Passkeys\WebAuthn')
            && class_exists('\ReportUri\Passkeys\Binary\ByteBuffer');
    }

    /**
     * Strict base64url decoder used for browser-provided WebAuthn binary fields.
     *
     * @param string $value
     * @return string|false
     */
    private function decode_base64url($value) {
        $value = (string) $value;
        if ($value === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            return false;
        }
        $padding = (4 - (strlen($value) % 4)) % 4;
        return base64_decode(strtr($value, '-_', '+/') . str_repeat('=', $padding), true);
    }

    /**
     * Encode raw WebAuthn binary as unpadded base64url.
     *
     * @param string $value
     * @return string
     */
    private function encode_base64url($value) {
        return rtrim(strtr(base64_encode((string) $value), '+/', '-_'), '=');
    }

    /**
     * Start a registration ceremony for the currently authenticated member.
     */
    public function ajax_register_options() {
        check_ajax_referer('zau_cert_nonce', 'nonce');

        if (!$this->enabled || !is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Для регистрации Passkey войдите в личный кабинет.'), 403);
        }
        if (!$this->has_recent_reauth(get_current_user_id(), true)) {
            wp_send_json_error(array('message' => 'Перед добавлением Passkey подтвердите пароль или PIN.'), 403);
        }
        if (!$this->webauthn_available()) {
            wp_send_json_error(array('message' => 'Компонент Passkey ещё не установлен на сервере.'), 503);
        }

        $user = wp_get_current_user();
        if (!$user || !$user->ID || user_can($user, 'manage_options') || user_can($user, 'zau_manage_certificates')) {
            wp_send_json_error(array('message' => 'Для этой учётной записи регистрация Passkey недоступна.'), 403);
        }

        $user_handle = (string) get_user_meta($user->ID, 'zau_passkey_user_handle', true);
        if (!preg_match('/^[a-f0-9]{64}$/', $user_handle)) {
            try {
                $user_handle = bin2hex(random_bytes(32));
            } catch (Exception $exception) {
                wp_send_json_error(array('message' => 'Не удалось создать идентификатор Passkey.'), 500);
            }
            update_user_meta($user->ID, 'zau_passkey_user_handle', $user_handle);
        }

        global $wpdb;
        $existing = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT credential_id FROM {$this->credentials_table} WHERE user_id = %d",
                $user->ID
            )
        );
        $exclude_ids = array();
        foreach ((array) $existing as $stored_id) {
            $binary_id = $this->decode_base64url($stored_id);
            if ($binary_id !== false) {
                $exclude_ids[] = $binary_id;
            }
        }

        $challenge = $this->create_challenge('create', $user->ID);
        if (is_wp_error($challenge)) {
            wp_send_json_error(array('message' => $challenge->get_error_message()), 400);
        }

        try {
            $webauthn = new \ReportUri\Passkeys\WebAuthn('AQNIET', $this->rp_id(), true);
            $options = $webauthn->getCreateArgs(
                hex2bin($user_handle),
                (string) $user->user_login,
                (string) ($user->display_name ?: $user->user_login),
                60,
                'required',
                'required',
                null,
                $exclude_ids
            );

            // Use the challenge stored in our browser- and WP-session-bound DB record.
            $options->publicKey->challenge = \ReportUri\Passkeys\Binary\ByteBuffer::fromBase64Url($challenge['challenge']);
            wp_send_json_success(array(
                'ceremony_id' => $challenge['ceremony_id'],
                'publicKey' => $options->publicKey,
            ));
        } catch (\Throwable $exception) {
            wp_send_json_error(array('message' => 'Не удалось подготовить регистрацию Passkey.'), 500);
        }
    }

    /**
     * Verify the authenticator's registration response and persist its public key.
     */
    public function ajax_register_verify() {
        check_ajax_referer('zau_cert_nonce', 'nonce');

        if (!$this->enabled || !is_user_logged_in() || !$this->webauthn_available()) {
            wp_send_json_error(array('message' => 'Регистрация Passkey сейчас недоступна.'), 403);
        }

        $user = wp_get_current_user();
        if (!$user || !$user->ID || user_can($user, 'manage_options') || user_can($user, 'zau_manage_certificates')) {
            wp_send_json_error(array('message' => 'Для этой учётной записи регистрация Passkey недоступна.'), 403);
        }

        if (!$this->has_recent_reauth(get_current_user_id(), true)) {
            wp_send_json_error(array('message' => 'Срок подтверждения личности истёк. Начните регистрацию заново.'), 403);
        }

        $ceremony_id = sanitize_text_field(wp_unslash($_POST['ceremony_id'] ?? ''));
        $credential_json = (string) wp_unslash($_POST['credential'] ?? '');
        if (strlen($credential_json) > 100000) {
            wp_send_json_error(array('message' => 'Ответ устройства слишком большой.'), 413);
        }
        $credential = json_decode($credential_json);
        if (!is_object($credential) || !isset($credential->rawId, $credential->response->clientDataJSON, $credential->response->attestationObject)) {
            wp_send_json_error(array('message' => 'Ответ Passkey имеет неверный формат.'), 400);
        }

        $client_data_json = $this->decode_base64url($credential->response->clientDataJSON);
        $attestation_object = $this->decode_base64url($credential->response->attestationObject);
        $raw_id = $this->decode_base64url($credential->rawId);
        if ($client_data_json === false || $attestation_object === false || $raw_id === false || strlen($raw_id) < 16 || strlen($raw_id) > 1023) {
            wp_send_json_error(array('message' => 'Не удалось прочитать криптографические данные Passkey.'), 400);
        }

        // Enforce the one exact origin; the library also validates HTTPS and RP ID hash.
        $client_data = json_decode($client_data_json);
        if (!is_object($client_data)
            || ($client_data->type ?? '') !== 'webauthn.create'
            || ($client_data->origin ?? '') !== $this->origin()
            || !empty($client_data->crossOrigin)) {
            wp_send_json_error(array('message' => 'Источник запроса Passkey не совпадает с доверенным сайтом.'), 403);
        }

        $challenge = $this->consume_challenge($ceremony_id, 'create', $user->ID);
        if (is_wp_error($challenge)) {
            wp_send_json_error(array('message' => $challenge->get_error_message()), 400);
        }

        try {
            $webauthn = new \ReportUri\Passkeys\WebAuthn('AQNIET', $this->rp_id(), true);
            $verified = $webauthn->processCreate(
                $client_data_json,
                $attestation_object,
                \ReportUri\Passkeys\Binary\ByteBuffer::fromBase64Url($challenge->challenge),
                true,
                true
            );

            $credential_id = (string) $verified->credentialId;
            if (!hash_equals($raw_id, $credential_id)) {
                wp_send_json_error(array('message' => 'Идентификатор Passkey не совпадает с проверенным ответом устройства.'), 400);
            }

            $credential_id_encoded = $this->encode_base64url($credential_id);
            $credential_hash = hash('sha256', $credential_id);
            $user_handle = (string) get_user_meta($user->ID, 'zau_passkey_user_handle', true);
            if (!preg_match('/^[a-f0-9]{64}$/', $user_handle)) {
                wp_send_json_error(array('message' => 'Не найден идентификатор пользователя для Passkey.'), 400);
            }

            $transports = array();
            if (isset($credential->response->transports) && is_array($credential->response->transports)) {
                $allowed_transports = array('usb', 'nfc', 'ble', 'hybrid', 'internal');
                foreach ($credential->response->transports as $transport) {
                    $transport = sanitize_key((string) $transport);
                    if (in_array($transport, $allowed_transports, true)) {
                        $transports[] = $transport;
                    }
                }
            }

            $label = sanitize_text_field(wp_unslash($_POST['label'] ?? ''));
            $label = $label !== '' ? substr($label, 0, 100) : 'Passkey';
            global $wpdb;
            $inserted = $wpdb->insert(
                $this->credentials_table,
                array(
                    'user_id' => $user->ID,
                    'user_handle' => $user_handle,
                    'credential_id' => $credential_id_encoded,
                    'credential_id_hash' => $credential_hash,
                    'public_key' => $verified->credentialPublicKey,
                    'sign_count' => max(0, (int) ($verified->signatureCounter ?? 0)),
                    'transports' => $transports ? implode(',', array_unique($transports)) : '',
                    'label' => $label,
                    'aaguid' => null,
                    'backup_eligible' => !empty($verified->isBackupEligible) ? 1 : 0,
                    'backup_state' => !empty($verified->isBackedUp) ? 1 : 0,
                    'created_at' => gmdate('Y-m-d H:i:s'),
                ),
                array('%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%s')
            );

            if ($inserted !== 1) {
                wp_send_json_error(array('message' => 'Не удалось сохранить Passkey. Возможно, он уже зарегистрирован.'), 409);
            }

            $reauth_key = $this->reauth_transient_key($user->ID);
            if ($reauth_key !== '') delete_transient($reauth_key);
            wp_send_json_success(array('message' => 'Passkey успешно добавлен.'));
        } catch (\Throwable $exception) {
            wp_send_json_error(array('message' => 'Проверка Passkey не пройдена. Начните регистрацию заново.'), 400);
        }
    }



    /**
     * Short-lived proof of password re-authentication for sensitive credential changes.
     */
    private function reauth_transient_key($user_id) {
        $session = function_exists('wp_get_session_token') ? (string) wp_get_session_token() : '';
        if ($session === '') return '';
        return 'zau_pk_reauth_' . substr(hash_hmac('sha256', $user_id . '|' . $session, wp_salt('auth')), 0, 32);
    }

    /**
     * Seconds since the current WordPress session was created (0 when unknown).
     */
    private function session_age() {
        if (!function_exists('wp_get_session_token') || !class_exists('WP_Session_Tokens') || !is_user_logged_in()) {
            return PHP_INT_MAX;
        }
        $session = \WP_Session_Tokens::get_instance(get_current_user_id())->get(wp_get_session_token());
        $login = is_array($session) ? (int) ($session['login'] ?? 0) : 0;
        return $login > 0 ? max(0, time() - $login) : PHP_INT_MAX;
    }

    /**
     * Password/PIN confirmation is still fresh. When $allow_fresh_login is true, a session that
     * has just been opened (one-time code, PIN, password or Passkey) counts as confirmation too,
     * so members who never had a password can still add their first Passkey.
     */
    private function has_recent_reauth($user_id, $allow_fresh_login = false) {
        if ($allow_fresh_login && $this->session_age() <= self::FRESH_LOGIN_TTL) {
            return true;
        }
        $key = $this->reauth_transient_key($user_id);
        return $key !== '' && get_transient($key) === 'ok';
    }

    private function mail_code_hash($code) {
        return hash_hmac('sha256', (string) $code, wp_salt('auth'));
    }

    /**
     * Email a one-time confirmation code (for members who have no password/PIN at hand).
     */
    public function ajax_send_reauth_code() {
        check_ajax_referer('zau_cert_nonce', 'nonce');
        if (!$this->enabled || !is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Требуется вход в личный кабинет.'), 403);
        }
        $user = wp_get_current_user();
        if (!is_email($user->user_email)) {
            wp_send_json_error(array('message' => 'В аккаунте не указан email для отправки кода.'), 400);
        }
        $rate = 'zau_pk_mailcode_rate_' . (int) $user->ID;
        if (get_transient($rate)) {
            wp_send_json_error(array('message' => 'Код уже отправлен. Подождите минуту и повторите.'), 429);
        }
        $code = (string) wp_rand(100000, 999999);
        set_transient('zau_pk_mailcode_' . (int) $user->ID, $this->mail_code_hash($code), 10 * MINUTE_IN_SECONDS);
        set_transient($rate, 1, 60);
        $sent = wp_mail(
            $user->user_email,
            'Код подтверждения для входа по PIN устройства',
            'Код подтверждения: ' . $code . "\n\nКод действует 10 минут. Если вы его не запрашивали, проигнорируйте это письмо."
        );
        if (!$sent) {
            delete_transient('zau_pk_mailcode_' . (int) $user->ID);
            delete_transient($rate);
            wp_send_json_error(array('message' => 'Не удалось отправить письмо. Попробуйте позже.'), 500);
        }
        $email = (string) $user->user_email;
        $at = strpos($email, '@');
        $masked = substr($email, 0, min(2, $at)) . '***' . substr($email, $at);
        wp_send_json_success(array('message' => 'Код отправлен на ' . $masked . '.'));
    }

    /**
     * Confirm identity with the member PIN, an emailed code, or the WordPress password.
     */
    public function ajax_reauthenticate() {
        check_ajax_referer('zau_cert_nonce', 'nonce');
        if (!$this->enabled || !is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Требуется вход в личный кабинет.'), 403);
        }
        $user = wp_get_current_user();
        $secret = trim((string) wp_unslash($_POST['password'] ?? ''));
        $fail_key = 'zau_pk_reauth_fail_' . (int) $user->ID;
        $fails = (int) get_transient($fail_key);
        if ($fails >= 5) {
            wp_send_json_error(array('message' => 'Слишком много неверных попыток. Подождите 15 минут.'), 429);
        }
        $ok = false;
        $digits = ($secret !== '' && ctype_digit($secret));
        if ($digits) {
            $pin_hash = (string) get_user_meta($user->ID, 'zau_login_pin_hash', true);
            if ($pin_hash !== '' && wp_check_password($secret, $pin_hash)) {
                $ok = true;
            }
        }
        if (!$ok && $digits && strlen($secret) === 6) {
            $stored = get_transient('zau_pk_mailcode_' . (int) $user->ID);
            if (is_string($stored) && $stored !== '' && hash_equals($stored, $this->mail_code_hash($secret))) {
                delete_transient('zau_pk_mailcode_' . (int) $user->ID);
                $ok = true;
            }
        }
        if (!$ok && $secret !== '' && wp_check_password($secret, $user->user_pass, $user->ID)) {
            $ok = true;
        }
        if (!$ok) {
            set_transient($fail_key, $fails + 1, 15 * MINUTE_IN_SECONDS);
            wp_send_json_error(array('message' => 'PIN, пароль или код не подошли. Можно запросить код на email.'), 403);
        }
        delete_transient($fail_key);
        $key = $this->reauth_transient_key($user->ID);
        if ($key === '') {
            wp_send_json_error(array('message' => 'Не удалось подтвердить текущую сессию.'), 403);
        }
        set_transient($key, 'ok', 300);
        wp_send_json_success(array('message' => 'Личность подтверждена на 5 минут.'));
    }

    /**
     * Return only the current user's registered Passkeys.
     */
    public function ajax_list_credentials() {
        check_ajax_referer('zau_cert_nonce', 'nonce');
        if (!$this->enabled || !is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Требуется вход в личный кабинет.'), 403);
        }
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, label, transports, created_at, last_used_at FROM {$this->credentials_table} WHERE user_id = %d ORDER BY id DESC",
            get_current_user_id()
        ), ARRAY_A);
        $uid = get_current_user_id();
        wp_send_json_success(array('needs_reauth_add' => !$this->has_recent_reauth($uid, true), 'credentials' => array_map(function($row) {
            return array(
                'id' => (int) $row['id'],
                'label' => (string) $row['label'],
                'transports' => (string) $row['transports'],
                'created_at' => (string) $row['created_at'],
                'last_used_at' => (string) ($row['last_used_at'] ?: ''),
            );
        }, (array) $rows)));
    }

    /**
     * Delete a credential belonging to the current user only.
     */
    public function ajax_delete_credential() {
        check_ajax_referer('zau_cert_nonce', 'nonce');
        if (!$this->enabled || !is_user_logged_in()) {
            wp_send_json_error(array('message' => 'Требуется вход в личный кабинет.'), 403);
        }
        if (!$this->has_recent_reauth(get_current_user_id())) {
            wp_send_json_error(array('message' => 'Перед удалением Passkey подтвердите пароль или PIN.'), 403);
        }
        $id = absint($_POST['credential_id'] ?? 0);
        if (!$id) {
            wp_send_json_error(array('message' => 'Не выбран Passkey.'), 400);
        }
        global $wpdb;
        $deleted = $wpdb->delete(
            $this->credentials_table,
            array('id' => $id, 'user_id' => get_current_user_id()),
            array('%d', '%d')
        );
        if ($deleted !== 1) {
            wp_send_json_error(array('message' => 'Passkey не найден или уже удалён.'), 404);
        }
        wp_send_json_success(array('message' => 'Passkey удалён.'));
    }


    /**
     * Create discoverable-credential login options for a guest browser.
     *
     * @return array|WP_Error
     */
    public function get_login_options() {
        if (!$this->enabled || !$this->webauthn_available()) {
            return new WP_Error('zau_passkeys_unavailable', 'Вход по Passkey пока недоступен.');
        }

        $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
        $browser_token = $this->browser_token();
        if (is_wp_error($browser_token)) {
            return $browser_token;
        }
        $rate_keys = array(
            array('key' => 'zau_pk_get_ip_' . hash('sha256', $ip), 'limit' => 60),
            array('key' => 'zau_pk_get_browser_' . hash('sha256', $ip . '|' . $browser_token), 'limit' => 20),
        );
        foreach ($rate_keys as $rate_item) {
            $rate = get_transient($rate_item['key']);
            $count = is_array($rate) ? (int) ($rate['count'] ?? 0) : 0;
            if ($count >= $rate_item['limit']) {
                return new WP_Error('zau_passkeys_rate_limited', 'Слишком много запросов. Подождите несколько минут.', array('status' => 429));
            }
        }
        foreach ($rate_keys as $rate_item) {
            $rate = get_transient($rate_item['key']);
            $count = is_array($rate) ? (int) ($rate['count'] ?? 0) : 0;
            set_transient($rate_item['key'], array('count' => $count + 1), 10 * MINUTE_IN_SECONDS);
        }

        $challenge = $this->create_challenge('get', 0);
        if (is_wp_error($challenge)) {
            return $challenge;
        }

        try {
            $webauthn = new \ReportUri\Passkeys\WebAuthn('AQNIET', $this->rp_id(), true);
            // Empty allowCredentials enables a discoverable (usernameless) credential flow.
            $options = $webauthn->getGetArgs(array(), 60, true, true, true, true, true, 'required');
            $options->publicKey->challenge = \ReportUri\Passkeys\Binary\ByteBuffer::fromBase64Url($challenge['challenge']);

            return array(
                'ceremony_id' => $challenge['ceremony_id'],
                'publicKey' => $options->publicKey,
            );
        } catch (\Throwable $exception) {
            return new WP_Error('zau_passkeys_options_failed', 'Не удалось подготовить вход по Passkey.');
        }
    }

    /**
     * Verify a discoverable credential assertion and return its WordPress user.
     *
     * @param string $ceremony_id
     * @param string $credential_json
     * @return WP_User|WP_Error
     */
    public function verify_login_response($ceremony_id, $credential_json) {
        if (!$this->enabled || !$this->webauthn_available()) {
            return new WP_Error('zau_passkeys_unavailable', 'Вход по Passkey пока недоступен.');
        }
        if (strlen((string) $credential_json) > 100000) {
            return new WP_Error('zau_passkeys_payload_too_large', 'Ответ устройства слишком большой.');
        }

        $credential = json_decode((string) $credential_json);
        if (!is_object($credential)
            || ($credential->type ?? '') !== 'public-key'
            || !isset($credential->id, $credential->rawId, $credential->response->clientDataJSON, $credential->response->authenticatorData, $credential->response->signature, $credential->response->userHandle)) {
            return new WP_Error('zau_passkeys_invalid_response', 'Ответ Passkey имеет неверный формат.');
        }

        $raw_id = $this->decode_base64url($credential->rawId);
        if ($raw_id !== false && !hash_equals($this->encode_base64url($raw_id), (string) $credential->id)) {
            return new WP_Error('zau_passkeys_credential_id_mismatch', 'Идентификатор Passkey в ответе не совпадает.');
        }
        $client_data_json = $this->decode_base64url($credential->response->clientDataJSON);
        $authenticator_data = $this->decode_base64url($credential->response->authenticatorData);
        $signature = $this->decode_base64url($credential->response->signature);
        $user_handle = $this->decode_base64url($credential->response->userHandle);
        if ($raw_id === false || $client_data_json === false || $authenticator_data === false || $signature === false || $user_handle === false
            || strlen($raw_id) < 16 || strlen($raw_id) > 1023 || strlen($user_handle) !== 32) {
            return new WP_Error('zau_passkeys_invalid_binary', 'Не удалось прочитать криптографические данные Passkey.');
        }

        $client_data = json_decode($client_data_json);
        if (!is_object($client_data)
            || ($client_data->type ?? '') !== 'webauthn.get'
            || ($client_data->origin ?? '') !== $this->origin()
            || !empty($client_data->crossOrigin)) {
            return new WP_Error('zau_passkeys_invalid_origin', 'Источник запроса Passkey не совпадает с доверенным сайтом.');
        }

        $challenge = $this->consume_challenge($ceremony_id, 'get', 0);
        if (is_wp_error($challenge)) {
            return $challenge;
        }

        global $wpdb;
        $credential_hash = hash('sha256', $raw_id);
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->credentials_table} WHERE credential_id_hash = %s LIMIT 1",
            $credential_hash
        ));
        if (!$row || !hash_equals((string) $row->credential_id, $this->encode_base64url($raw_id))) {
            return new WP_Error('zau_passkeys_unknown_credential', 'Этот Passkey не зарегистрирован в AQNIET.');
        }

        $stored_handle = ctype_xdigit((string) $row->user_handle) ? hex2bin((string) $row->user_handle) : false;
        if ($stored_handle === false || !hash_equals($stored_handle, $user_handle)) {
            return new WP_Error('zau_passkeys_user_handle_mismatch', 'Идентификатор пользователя не совпадает с Passkey.');
        }

        $user = get_user_by('id', (int) $row->user_id);
        if (!$user || (int) $user->ID !== (int) $row->user_id) {
            return new WP_Error('zau_passkeys_user_missing', 'Учётная запись для этого Passkey не найдена.');
        }

        try {
            $webauthn = new \ReportUri\Passkeys\WebAuthn('AQNIET', $this->rp_id(), true);
            $verified = $webauthn->processGet(
                $client_data_json,
                $authenticator_data,
                $signature,
                (string) $row->public_key,
                \ReportUri\Passkeys\Binary\ByteBuffer::fromBase64Url($challenge->challenge),
                (int) $row->sign_count,
                true,
                true
            );
            if ($verified !== true) {
                return new WP_Error('zau_passkeys_signature_invalid', 'Подпись Passkey не прошла проверку.');
            }

            $counter = $webauthn->getSignatureCounter();
            $new_counter = $counter === null ? (int) $row->sign_count : (int) $counter;
            // Compare-and-set prevents concurrent successful assertions from rolling
            // the stored authenticator counter backwards.
            $updated = $wpdb->query($wpdb->prepare(
                "UPDATE {$this->credentials_table}
                 SET sign_count = %d, last_used_at = %s
                 WHERE id = %d AND user_id = %d AND sign_count = %d",
                $new_counter,
                gmdate('Y-m-d H:i:s'),
                (int) $row->id,
                (int) $row->user_id,
                (int) $row->sign_count
            ));
            if ($updated !== 1) {
                // A zero-counter authenticator may legitimately produce no changed
                // rows when two requests land in the same database second.
                $current_counter = $wpdb->get_var($wpdb->prepare(
                    "SELECT sign_count FROM {$this->credentials_table} WHERE id = %d AND user_id = %d",
                    (int) $row->id,
                    (int) $row->user_id
                ));
                if ($current_counter === null
                    || (int) $current_counter !== $new_counter
                    || $new_counter !== 0
                    || (int) $row->sign_count !== 0) {
                    return new WP_Error('zau_passkeys_counter_race', 'Ключ доступа уже использовался в другом запросе. Повторите вход.');
                }
            }

            return $user;
        } catch (\Throwable $exception) {
            return new WP_Error('zau_passkeys_assertion_failed', 'Проверка Passkey не пройдена. Попробуйте ещё раз.');
        }
    }

}

ZAU_Passkeys::instance();
