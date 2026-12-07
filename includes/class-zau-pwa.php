<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Установка сайта как приложения (PWA): манифест, сервис-воркер, иконки из логотипа сайта,
 * кнопка «Установить приложение» и страница «нет соединения».
 *
 * Сервис-воркер обрабатывает только переходы по страницам (сеть в приоритете) и ничего не кэширует:
 * личный кабинет, формы и запросы входа никогда не сохраняются на устройстве. Без интернета
 * показывается простая страница «Нет соединения».
 */
final class ZAU_PWA {
    const OPT = 'zau_pwa_settings';

    public static function init() {
        add_action('init', [__CLASS__, 'maybe_serve'], 1);
        add_action('wp_head', [__CLASS__, 'head_tags'], 3);
        add_action('wp_footer', [__CLASS__, 'footer_script'], 30);
        add_action('admin_menu', [__CLASS__, 'admin_menu'], 99);
        add_action('admin_post_zau_pwa_save', [__CLASS__, 'save_settings']);
        add_action('admin_post_zau_pwa_upload_apk', [__CLASS__, 'upload_apk']);
        add_action('admin_post_zau_pwa_remove_apk', [__CLASS__, 'remove_apk']);
        add_shortcode('zau_install_app', [__CLASS__, 'install_shortcode']);
        add_shortcode('zau_download_apk', [__CLASS__, 'apk_shortcode']);
    }

    public static function settings() {
        $cabinetId = absint(((array)get_option('zau_union_settings', []))['cabinet_page_id'] ?? 0);
        return wp_parse_args((array)get_option(self::OPT, []), [
            'enabled' => 1,
            'name' => 'Реестр AQNIET',
            'short_name' => 'Реестр AQNIET',
            'description' => 'Личный кабинет и реестр членов профсоюза',
            'theme_color' => '#1565C0',
            'background_color' => '#FFFFFF',
            'icon_bg' => '#FFFFFF',
            'icon_id' => 0,
            'start_url' => '',
            'cabinet_page_id' => $cabinetId,
            'apk_file' => '',
            'apk_version' => '',
            'apk_size' => 0,
            'apk_downloads' => 0,
            'twa_package' => 'kz.zdravunion.reestr',
            'twa_sha256' => 'C8:49:6B:FD:F1:D0:65:F4:EC:01:CB:96:C2:88:8C:4A:4D:3E:23:F3:F1:19:F1:04:2E:8F:97:FD:14:0B:BF:0A',
        ]);
    }

    private static function enabled() { return !empty(self::settings()['enabled']); }

    private static function url($what) { return add_query_arg('zau_pwa', $what, home_url('/')); }

    private static function start_url($s) {
        if (!empty($s['start_url'])) { return esc_url_raw($s['start_url']); }
        if (!empty($s['cabinet_page_id'])) { $u = get_permalink((int)$s['cabinet_page_id']); if ($u) { return $u; } }
        return home_url('/');
    }

    /* ---------- иконки ---------- */

    private static function source_id($s) {
        $id = absint($s['icon_id'] ?? 0);
        if (!$id) { $id = (int)get_theme_mod('custom_logo'); }
        if (!$id) { $id = (int)get_option('site_icon'); }
        return $id;
    }

    private static function hex_rgb($hex, $default = [255, 255, 255]) {
        $hex = ltrim((string)$hex, '#');
        if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) { return $default; }
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /** Квадратная иконка нужного размера из логотипа на фоне; создаётся один раз и хранится в uploads/zau-pwa. */
    public static function icon_url($size, $maskable = false) {
        $s = self::settings();
        $id = self::source_id($s);
        $file = $id ? get_attached_file($id) : '';
        $mime = $id ? get_post_mime_type($id) : '';
        $dir = wp_upload_dir();
        if (!empty($dir['error'])) { return $id ? (string)wp_get_attachment_url($id) : ''; }
        $hash = substr(md5($id . '|' . ($s['icon_bg'] ?? '') . '|' . ($file && is_file($file) ? filemtime($file) : 0)), 0, 8);
        $name = 'icon-' . (int)$size . ($maskable ? '-m' : '') . '-' . $hash . '.png';
        $path = trailingslashit($dir['basedir']) . 'zau-pwa/' . $name;
        $url = trailingslashit($dir['baseurl']) . 'zau-pwa/' . $name;
        if (is_file($path)) { return $url; }
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) { return $id ? (string)wp_get_attachment_url($id) : ''; }
        wp_mkdir_p(dirname($path));
        $canvas = imagecreatetruecolor($size, $size);
        $rgb = self::hex_rgb($s['icon_bg']);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, $rgb[0], $rgb[1], $rgb[2]));
        if ($file && is_file($file) && strpos((string)$mime, 'svg') === false) {
            $data = @file_get_contents($file);
            $src = $data ? @imagecreatefromstring($data) : false;
            if ($src) {
                $sw = imagesx($src); $sh = imagesy($src);
                $box = $size * ($maskable ? 0.6 : 0.8);
                $scale = min($box / max(1, $sw), $box / max(1, $sh));
                $dw = max(1, (int)round($sw * $scale)); $dh = max(1, (int)round($sh * $scale));
                imagealphablending($canvas, true);
                imagecopyresampled($canvas, $src, (int)(($size - $dw) / 2), (int)(($size - $dh) / 2), 0, 0, $dw, $dh, $sw, $sh);
                imagedestroy($src);
            }
        } else {
            $brand = self::hex_rgb($s['theme_color'], [21, 101, 192]);
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, $brand[0], $brand[1], $brand[2]));
        }
        imagepng($canvas, $path, 6);
        imagedestroy($canvas);
        return is_file($path) ? $url : '';
    }

    private static function clear_icons() {
        $dir = wp_upload_dir();
        if (!empty($dir['error'])) { return; }
        foreach ((array)glob(trailingslashit($dir['basedir']) . 'zau-pwa/icon-*.png') as $f) { @unlink($f); }
    }

    /* ---------- отдача манифеста, сервис-воркера и страницы без сети ---------- */

    /** Подтверждение связи сайта с Android-приложением: /.well-known/assetlinks.json (убирает адресную строку в приложении). */
    /** Принимает несколько отпечатков SHA-256 (через пробел, запятую или с новой строки), возвращает корректные в формате AA:BB:... */
    private static function parse_fingerprints($raw) {
        $out = [];
        foreach (preg_split('/[\s,;]+/', strtoupper($raw)) as $item) {
            $item = trim($item);
            if (preg_match('/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/', $item)) { $out[$item] = $item; }
        }
        return array_values($out);
    }

    private static function maybe_serve_assetlinks() {
        $path = (string)wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string)wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if ($path !== $home . '/.well-known/assetlinks.json') { return; }
        $s = self::settings();
        $pkg = sanitize_text_field((string)$s['twa_package']);
        $fps = self::parse_fingerprints((string)$s['twa_sha256']);
        if ($pkg === '' || !$fps) { return; }
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        $target = ['namespace' => 'android_app', 'package_name' => $pkg, 'sha256_cert_fingerprints' => $fps];
        // get_login_creds нужен, чтобы Passkeys (вход по PIN/отпечатку) работали внутри Android-приложения.
        echo wp_json_encode([[ 'relation' => ['delegate_permission/common.handle_all_urls', 'delegate_permission/common.get_login_creds'], 'target' => $target ]], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    public static function maybe_serve() {
        self::maybe_serve_assetlinks();
        if (empty($_GET['zau_pwa']) || is_admin()) { return; }
        $what = sanitize_key(wp_unslash($_GET['zau_pwa']));
        if ($what === 'apk') { self::serve_apk(); }
        if (!in_array($what, ['manifest', 'sw', 'offline'], true) || !self::enabled()) { return; }
        $s = self::settings();
        if ($what === 'manifest') {
            $icons = [];
            foreach ([[192, false], [512, false], [512, true]] as $spec) {
                $u = self::icon_url($spec[0], $spec[1]);
                if ($u) { $icons[] = ['src' => $u, 'sizes' => $spec[0] . 'x' . $spec[0], 'type' => 'image/png', 'purpose' => $spec[1] ? 'maskable' : 'any']; }
            }
            $home = home_url('/');
            $manifest = [
                'id' => $home, 'name' => $s['name'], 'short_name' => $s['short_name'], 'description' => $s['description'],
                'start_url' => self::start_url($s), 'scope' => $home, 'display' => 'standalone',
                'theme_color' => $s['theme_color'], 'background_color' => $s['background_color'],
                'lang' => 'ru', 'icons' => $icons,
            ];
            nocache_headers();
            header('Content-Type: application/manifest+json; charset=utf-8');
            header('Cache-Control: public, max-age=3600');
            echo wp_json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        if ($what === 'sw') {
            nocache_headers();
            header('Content-Type: application/javascript; charset=utf-8');
            header('Cache-Control: no-cache, max-age=0');
            $allowed = wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/';
            header('Service-Worker-Allowed: ' . $allowed);
            $ver = md5(ZAU_Certificate_PDF_Generator::VERSION . wp_json_encode($s));
            $offline = wp_json_encode(self::url('offline'));
            echo "/* ZAU PWA {$ver} */\n";
            echo "const CACHE='zau-pwa-'+" . wp_json_encode(substr($ver, 0, 8)) . ";const OFFLINE={$offline};\n";
            echo "self.addEventListener('install',e=>{e.waitUntil(caches.open(CACHE).then(c=>c.add(new Request(OFFLINE,{cache:'reload'}))).then(()=>self.skipWaiting()));});\n";
            echo "self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(n=>n.indexOf('zau-pwa-')===0&&n!==CACHE).map(n=>caches.delete(n)))).then(()=>self.clients.claim()));});\n";
            $icon = wp_json_encode(self::icon_url(192));
            $badge = wp_json_encode(plugins_url('assets/images/push-badge.png', dirname(__DIR__) . '/zau-certificate-generator.php'));
            echo "const ICON={$icon},BADGE={$badge};\n";
            echo "self.addEventListener('push',e=>{let d={};try{d=e.data?e.data.json():{};}catch(x){d={body:e.data?e.data.text():''};}e.waitUntil(self.registration.showNotification(d.title||'Уведомление',{body:d.body||'',icon:d.icon||ICON,badge:d.badge||BADGE,tag:d.tag||undefined,data:{url:d.url||self.registration.scope},lang:'ru'}));});\n";
            echo "self.addEventListener('notificationclick',e=>{e.notification.close();const u=(e.notification.data&&e.notification.data.url)||self.registration.scope;e.waitUntil(clients.matchAll({type:'window',includeUncontrolled:true}).then(l=>{for(const c of l){if(c.url.indexOf(self.registration.scope)===0&&'navigate' in c){return c.navigate(u).then(w=>(w||c).focus()).catch(()=>clients.openWindow(u));}}return clients.openWindow(u);}));});\n";
            echo "self.addEventListener('fetch',e=>{const r=e.request;if(r.method!=='GET'||r.mode!=='navigate')return;e.respondWith(fetch(r).catch(()=>caches.open(CACHE).then(c=>c.match(OFFLINE)).then(x=>x||new Response('Нет соединения',{status:503,headers:{'Content-Type':'text/plain; charset=utf-8'}}))));});\n";
            exit;
        }
        // offline
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        $c = esc_attr($s['theme_color']);
        echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="' . $c . '"><title>Нет соединения</title>';
        echo '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;font:16px/1.5 -apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:#f6f8fb;color:#344054;text-align:center}main{max-width:360px}h1{margin:0 0 8px;font-size:24px;color:#101828}p{margin:0 0 20px}button{min-height:48px;padding:0 24px;border:0;border-radius:12px;background:' . $c . ';color:#fff;font:inherit;font-weight:700;cursor:pointer}</style></head><body><main><h1>Нет соединения</h1><p>Проверьте интернет и повторите попытку. Личные данные на устройстве не сохраняются.</p><button type="button" onclick="location.reload()">Повторить</button></main></body></html>';
        exit;
    }

    /* ---------- теги в <head> и регистрация ---------- */

    private static function front_ok() {
        if (!self::enabled() || is_admin() || wp_doing_ajax()) { return false; }
        if (isset($_GET['elementor-preview']) || (class_exists('\\Elementor\\Plugin') && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode())) { return false; }
        return true;
    }

    public static function head_tags() {
        if (!self::front_ok()) { return; }
        $s = self::settings();
        echo '<link rel="manifest" href="' . esc_url(self::url('manifest')) . '">' . "\n";
        echo '<meta name="theme-color" content="' . esc_attr($s['theme_color']) . '">' . "\n";
        echo '<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">';
        echo '<meta name="apple-mobile-web-app-title" content="' . esc_attr($s['short_name']) . '">' . "\n";
        $touch = self::icon_url(180);
        if ($touch) { echo '<link rel="apple-touch-icon" href="' . esc_url($touch) . '">' . "\n"; }
    }

    public static function footer_script() {
        if (!self::front_ok()) { return; }
        $sw = wp_json_encode(self::url('sw'));
        $scope = wp_json_encode(wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/');
        ?>
<script>(function(){if(!('serviceWorker' in navigator))return;var dp=null,st=matchMedia('(display-mode: standalone)').matches||navigator.standalone===true,ios=/iphone|ipad|ipod/i.test(navigator.userAgent)&&!window.MSStream;
function show(on){document.querySelectorAll('[data-zau-pwa-wrap]').forEach(function(w){w.hidden=!on;});}
window.addEventListener('load',function(){navigator.serviceWorker.register(<?php echo $sw; ?>,{scope:<?php echo $scope; ?>}).catch(function(){});});
window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();dp=e;if(!st)show(true);});
window.addEventListener('appinstalled',function(){dp=null;show(false);});
document.addEventListener('DOMContentLoaded',function(){if(!st&&(ios||dp))show(true);});
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('[data-zau-pwa-install]');if(!b)return;if(dp){dp.prompt();dp.userChoice.then(function(){dp=null;show(false);},function(){});}else if(ios){var h=document.querySelector('[data-zau-pwa-hint]');if(h)h.hidden=!h.hidden;}});})();</script>
        <?php
    }

    /* ---------- кнопка установки ---------- */

    public static function install_shortcode($atts = []) {
        $a = shortcode_atts([
            'label' => 'Установить приложение',
            'hint' => 'На iPhone: нажмите «Поделиться» в Safari и выберите «На экран Домой».',
        ], (array)$atts, 'zau_install_app');
        if (!self::enabled()) { return ''; }
        return '<div class="zau-pwa-install" data-zau-pwa-wrap hidden><button type="button" class="zau-union-button zau-pwa-btn" data-zau-pwa-install>' . esc_html($a['label']) . '</button><p class="zau-pwa-hint" data-zau-pwa-hint hidden>' . esc_html($a['hint']) . '</p></div>';
    }

    /* ---------- скачивание APK с сайта ---------- */

    private static function apk_dir() {
        $dir = wp_upload_dir();
        return empty($dir['error']) ? trailingslashit($dir['basedir']) . 'zau-pwa/app/' : '';
    }

    private static function apk_path() {
        $s = self::settings();
        $d = self::apk_dir();
        return ($d && $s['apk_file'] !== '' && is_file($d . $s['apk_file'])) ? $d . $s['apk_file'] : '';
    }

    private static function serve_apk() {
        $path = self::apk_path();
        if (!$path) { status_header(404); exit; }
        $s = self::settings();
        $s['apk_downloads'] = (int)$s['apk_downloads'] + 1;
        update_option(self::OPT, $s, false);
        nocache_headers();
        header('Content-Type: application/vnd.android.package-archive');
        header('Content-Disposition: attachment; filename="reestr-aqniet.apk"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public static function upload_apk() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        check_admin_referer('zau_pwa_upload_apk');
        $err = '';
        $f = $_FILES['apk'] ?? null;
        if (!$f || !isset($f['tmp_name']) || (int)($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $err = 'Файл не загрузился. Проверьте ограничение размера загрузки на хостинге.';
        } elseif (strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)) !== 'apk') {
            $err = 'Нужен файл с расширением .apk.';
        } elseif ((int)$f['size'] > 200 * 1024 * 1024) {
            $err = 'Файл слишком большой.';
        } else {
            $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 4);
            $ok = $head === "PK\x03\x04";
            if ($ok && class_exists('ZipArchive')) {
                $zip = new ZipArchive();
                $ok = $zip->open($f['tmp_name']) === true && $zip->locateName('AndroidManifest.xml') !== false;
                if ($zip->numFiles) { $zip->close(); }
            }
            if (!$ok) { $err = 'Это не похоже на APK-файл Android.'; }
        }
        if ($err === '') {
            $dir = self::apk_dir();
            if (!$dir || !wp_mkdir_p($dir)) { $err = 'Не удалось создать папку для файла.'; }
            else {
                @file_put_contents($dir . 'index.php', "<?php // silence\n");
                $old = self::settings();
                if ($old['apk_file'] !== '' && is_file($dir . $old['apk_file'])) { @unlink($dir . $old['apk_file']); }
                $name = 'reestr-aqniet-' . substr(md5((string)wp_rand() . microtime()), 0, 10) . '.apk';
                if (!move_uploaded_file($f['tmp_name'], $dir . $name)) { $err = 'Не удалось сохранить файл.'; }
                else {
                    $old['apk_file'] = $name;
                    $old['apk_size'] = (int)filesize($dir . $name);
                    $old['apk_version'] = sanitize_text_field(wp_unslash($_POST['apk_version'] ?? $old['apk_version']));
                    update_option(self::OPT, $old, false);
                }
            }
        }
        wp_safe_redirect(add_query_arg($err === '' ? ['apk' => 'ok'] : ['apk_error' => rawurlencode($err)], admin_url('admin.php?page=zau-pwa')));
        exit;
    }

    public static function remove_apk() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        check_admin_referer('zau_pwa_remove_apk');
        $path = self::apk_path();
        if ($path) { @unlink($path); }
        $s = self::settings();
        $s['apk_file'] = ''; $s['apk_size'] = 0;
        update_option(self::OPT, $s, false);
        wp_safe_redirect(admin_url('admin.php?page=zau-pwa&apk=removed'));
        exit;
    }

    public static function apk_shortcode($atts = []) {
        $a = shortcode_atts(['label' => 'Скачать приложение для Android', 'show_info' => 'yes', 'only_android' => 'yes', 'note' => 'После скачивания откройте файл и разрешите установку из этого источника.'], (array)$atts, 'zau_download_apk');
        $s = self::settings();
        if (!self::apk_path()) { return ''; }
        $info = '';
        if ($a['show_info'] === 'yes') {
            $bits = [];
            if ($s['apk_version'] !== '') { $bits[] = 'версия ' . $s['apk_version']; }
            if ((int)$s['apk_size'] > 0) { $bits[] = size_format((int)$s['apk_size'], 1); }
            if ($bits) { $info = '<small class="zau-apk-info">' . esc_html(implode(' · ', $bits)) . '</small>'; }
        }
        $hidden = $a['only_android'] === 'yes' ? ' hidden' : '';
        $html = '<div class="zau-pwa-install zau-apk-download"' . $hidden . '><a class="zau-union-button zau-pwa-btn zau-apk-btn" href="' . esc_url(self::url('apk')) . '" rel="nofollow" download>' . esc_html($a['label']) . '</a>' . $info;
        if ($a['note'] !== '') { $html .= '<p class="zau-pwa-hint">' . esc_html($a['note']) . '</p>'; }
        $html .= '</div>';
        if ($a['only_android'] === 'yes') {
            $html .= '<script>(function(){var w=document.currentScript.previousElementSibling;if(w&&/android/i.test(navigator.userAgent)&&!matchMedia("(display-mode: standalone)").matches)w.hidden=false;})();</script>';
        }
        return $html;
    }

    /* ---------- страница настроек ---------- */

    public static function admin_menu() {
        add_submenu_page('zau-certificates', 'Приложение (PWA)', 'Приложение', ZAU_Certificate_PDF_Generator::CAP_MANAGE, 'zau-pwa', [__CLASS__, 'page']);
    }

    public static function save_settings() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        check_admin_referer('zau_pwa_save');
        $color = function ($v, $d) { $v = sanitize_hex_color(wp_unslash($v ?? '')); return $v ?: $d; };
        $s = [
            'enabled' => empty($_POST['enabled']) ? 0 : 1,
            'name' => sanitize_text_field(wp_unslash($_POST['name'] ?? '')) ?: 'Реестр AQNIET',
            'short_name' => sanitize_text_field(wp_unslash($_POST['short_name'] ?? '')) ?: 'Реестр AQNIET',
            'description' => sanitize_text_field(wp_unslash($_POST['description'] ?? '')),
            'theme_color' => $color($_POST['theme_color'] ?? '', '#1565C0'),
            'background_color' => $color($_POST['background_color'] ?? '', '#FFFFFF'),
            'icon_bg' => $color($_POST['icon_bg'] ?? '', '#FFFFFF'),
            'icon_id' => absint($_POST['icon_id'] ?? 0),
            'start_url' => esc_url_raw(wp_unslash($_POST['start_url'] ?? '')),
            'twa_package' => sanitize_text_field(wp_unslash($_POST['twa_package'] ?? '')),
            'twa_sha256' => implode("\n", self::parse_fingerprints((string)wp_unslash($_POST['twa_sha256'] ?? ''))),
        ];
        $old = self::settings();
        foreach (['apk_file', 'apk_size', 'apk_downloads'] as $keep) { $s[$keep] = $old[$keep]; }
        $s['apk_version'] = sanitize_text_field(wp_unslash($_POST['apk_version'] ?? $old['apk_version']));
        update_option(self::OPT, $s, false);
        self::clear_icons();
        wp_safe_redirect(admin_url('admin.php?page=zau-pwa&saved=1'));
        exit;
    }

    public static function page() {
        if (!current_user_can(ZAU_Certificate_PDF_Generator::CAP_MANAGE)) { wp_die('Недостаточно прав.'); }
        wp_enqueue_media();
        $s = self::settings();
        $iconId = self::source_id($s);
        $preview = self::icon_url(192);
        $gd = function_exists('imagecreatetruecolor');
        ?>
        <div class="wrap">
            <h1>Приложение для телефона</h1>
            <?php if (!empty($_GET['saved'])): ?><div class="notice notice-success is-dismissible"><p>Сохранено.</p></div><?php endif; ?>
            <p>Сайт можно установить на телефон как приложение: иконка на экране, открытие без адресной строки. Установка идёт прямо с сайта, магазин приложений не нужен.</p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="zau_pwa_save">
                <?php wp_nonce_field('zau_pwa_save'); ?>
                <table class="form-table" role="presentation">
                    <tr><th>Приложение</th><td><label><input type="checkbox" name="enabled" value="1" <?php checked(!empty($s['enabled'])); ?>> Включить установку сайта как приложения</label></td></tr>
                    <tr><th><label for="zp-name">Название</label></th><td><input id="zp-name" class="regular-text" name="name" value="<?php echo esc_attr($s['name']); ?>"></td></tr>
                    <tr><th><label for="zp-short">Название под иконкой</label></th><td><input id="zp-short" class="regular-text" name="short_name" value="<?php echo esc_attr($s['short_name']); ?>"><p class="description">Короткое, до 12–14 символов, иначе телефон обрежет.</p></td></tr>
                    <tr><th><label for="zp-desc">Описание</label></th><td><input id="zp-desc" class="large-text" name="description" value="<?php echo esc_attr($s['description']); ?>"></td></tr>
                    <tr><th><label for="zp-theme">Цвет строки состояния</label></th><td><input id="zp-theme" type="color" name="theme_color" value="<?php echo esc_attr($s['theme_color']); ?>"></td></tr>
                    <tr><th><label for="zp-bg">Цвет заставки</label></th><td><input id="zp-bg" type="color" name="background_color" value="<?php echo esc_attr($s['background_color']); ?>"></td></tr>
                    <tr><th>Иконка</th><td>
                        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                            <?php if ($preview): ?><img src="<?php echo esc_url($preview); ?>" alt="" width="96" height="96" style="border-radius:20px;border:1px solid #ccd"><?php else: ?><span>Иконка не найдена</span><?php endif; ?>
                            <div>
                                <input type="hidden" id="zp-icon" name="icon_id" value="<?php echo (int)$s['icon_id']; ?>">
                                <button type="button" class="button" id="zp-pick">Выбрать картинку</button>
                                <button type="button" class="button" id="zp-reset">Взять логотип сайта</button>
                                <p class="description">Если ничего не выбрано, берётся логотип из темы («Внешний вид → Настроить → Идентификация»), затем значок сайта. Лучше квадратный PNG от 512×512 px.</p>
                                <label>Фон под логотипом <input type="color" name="icon_bg" value="<?php echo esc_attr($s['icon_bg']); ?>"></label>
                            </div>
                        </div>
                    </td></tr>
                    <tr><th><label for="zp-start">Страница при запуске</label></th><td><input id="zp-start" class="large-text" type="url" name="start_url" value="<?php echo esc_attr($s['start_url']); ?>" placeholder="<?php echo esc_attr(self::start_url(array_merge($s, ['start_url' => '']))); ?>"><p class="description">Пусто: открывается личный кабинет (страница из настроек плагина) либо главная.</p></td></tr>
                    <tr><th><label for="zp-pkg">Android-приложение: пакет</label></th><td><input id="zp-pkg" class="regular-text" name="twa_package" value="<?php echo esc_attr($s['twa_package']); ?>"><p class="description">Имя пакета APK. Нужно, чтобы приложение открывало сайт без адресной строки.</p></td></tr>
                    <tr><th><label for="zp-sha">Отпечаток ключа SHA-256</label></th><td><textarea id="zp-sha" class="large-text code" rows="3" name="twa_sha256"><?php echo esc_textarea($s['twa_sha256']); ?></textarea><p class="description">Можно несколько, каждый с новой строки: ключ вашего APK и ключ Google Play App Signing. Сайт отдаёт их по адресу <code><?php echo esc_html(home_url('/.well-known/assetlinks.json')); ?></code>. Отпечаток Google берётся в Play Console: «Настройка → Подпись приложения».</p></td></tr>
                </table>
                <?php submit_button('Сохранить'); ?>
            </form>
            <?php do_action('zau_pwa_settings_after'); ?>
            <h2>Приложение для Android (APK)</h2>
            <?php if (!empty($_GET['apk']) && $_GET['apk'] === 'ok'): ?><div class="notice notice-success is-dismissible"><p>Файл загружен. Теперь его можно скачать с сайта.</p></div><?php endif; ?>
            <?php if (!empty($_GET['apk']) && $_GET['apk'] === 'removed'): ?><div class="notice notice-success is-dismissible"><p>Файл удалён.</p></div><?php endif; ?>
            <?php if (!empty($_GET['apk_error'])): ?><div class="notice notice-error"><p><?php echo esc_html(rawurldecode(wp_unslash($_GET['apk_error']))); ?></p></div><?php endif; ?>
            <?php $apk = self::apk_path(); ?>
            <?php if ($apk): ?>
                <p>Загружено: <strong><?php echo esc_html(size_format((int)$s['apk_size'], 1)); ?></strong><?php echo $s['apk_version'] !== '' ? ' · версия ' . esc_html($s['apk_version']) : ''; ?> · скачиваний: <strong><?php echo (int)$s['apk_downloads']; ?></strong><br>
                Прямая ссылка: <a href="<?php echo esc_url(self::url('apk')); ?>" target="_blank" rel="noopener"><?php echo esc_html(self::url('apk')); ?></a></p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-bottom:12px"><input type="hidden" name="action" value="zau_pwa_remove_apk"><?php wp_nonce_field('zau_pwa_remove_apk'); ?><button class="button" type="submit">Удалить файл</button></form>
            <?php else: ?><p>Файл ещё не загружен.</p><?php endif; ?>
            <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="zau_pwa_upload_apk"><?php wp_nonce_field('zau_pwa_upload_apk'); ?>
                <p><label>Файл APK <input type="file" name="apk" accept=".apk" required></label></p>
                <p><label>Версия (для подписи на сайте) <input type="text" name="apk_version" value="<?php echo esc_attr($s['apk_version']); ?>" placeholder="1.2" style="width:100px"></label></p>
                <?php submit_button($apk ? 'Заменить файл' : 'Загрузить файл', 'secondary'); ?>
            </form>
            <p>Кнопка для страниц: виджет Elementor «ZAU — скачать APK» или шорткод <code>[zau_download_apk]</code>. По умолчанию кнопку видят только посетители с Android. Новую версию приложения загружайте тем же способом, он заменит старый файл. Приложение должно быть подписано тем же ключом, иначе обновление поверх старой версии не установится.</p>
            <h2>Проверка</h2>
            <ul style="list-style:disc;margin-left:20px">
                <li>Защищённое соединение (HTTPS): <strong><?php echo is_ssl() ? 'да' : 'нет, установка работает только по HTTPS'; ?></strong></li>
                <li>Иконка: <strong><?php echo $iconId ? 'найдена' : 'не найдена, будет цветной квадрат'; ?></strong><?php if (!$gd): ?> · расширение GD на сервере отключено, иконка берётся как есть<?php endif; ?></li>
                <li>Манифест: <a href="<?php echo esc_url(self::url('manifest')); ?>" target="_blank" rel="noopener"><?php echo esc_html(self::url('manifest')); ?></a></li>
            </ul>
            <p>Как установить: откройте сайт в Chrome на Android, нажмите меню «⋮» и «Установить приложение» (или кнопку «Установить приложение» на странице, если вы добавили её виджетом). На iPhone: Safari, «Поделиться», «На экран Домой».</p>
        </div>
        <script>
        (function(){var pick=document.getElementById('zp-pick'),reset=document.getElementById('zp-reset'),f=document.getElementById('zp-icon');
        if(pick&&window.wp&&wp.media){pick.addEventListener('click',function(){var m=wp.media({title:'Иконка приложения',button:{text:'Выбрать'},multiple:false,library:{type:'image'}});m.on('select',function(){f.value=m.state().get('selection').first().id;});m.open();});}
        if(reset)reset.addEventListener('click',function(){f.value='0';});})();
        </script>
        <?php
    }
}
ZAU_PWA::init();
