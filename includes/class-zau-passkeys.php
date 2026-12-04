<?php
/**
 * AQNIET Passkeys (WebAuthn) integration.
 *
 * This module is intentionally enabled only on new.zdravunion.kz during
 * the first rollout. It does not register authentication handlers or
 * modify existing login methods until the dedicated implementation stages.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class ZAU_Passkeys {
    const VERSION = '0.1.0';
    const RP_ID = 'new.zdravunion.kz';
    const ORIGIN = 'https://new.zdravunion.kz';

    /** @var ZAU_Passkeys|null */
    private static $instance = null;

    /** @var bool */
    private $enabled = false;

    /**
     * Return the singleton.
     *
     * @return ZAU_Passkeys
     */
    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct() {
        $this->enabled = $this->is_target_site();

        if (!$this->enabled) {
            return;
        }

        // Passkeys hooks will be registered in subsequent implementation stages.
    }

    /**
     * Restrict the first rollout to the exact HTTPS site's host.
     *
     * @return bool
     */
    private function is_target_site() {
        if (!function_exists('home_url')) {
            return false;
        }

        $site_url = home_url('/');
        $scheme = strtolower((string) wp_parse_url($site_url, PHP_URL_SCHEME));
        $host = strtolower(rtrim((string) wp_parse_url($site_url, PHP_URL_HOST), '.'));

        return $scheme === 'https' && $host === self::RP_ID;
    }

    /**
     * Whether this module is active for the current WordPress site.
     *
     * @return bool
     */
    public function is_enabled() {
        return $this->enabled;
    }
}

ZAU_Passkeys::instance();
