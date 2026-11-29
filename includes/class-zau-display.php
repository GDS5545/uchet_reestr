<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Общие настройки показа акций, новостей и кабинета (2.43):
 * - закрепление акций и материалов вверху списков (для записей сайта — штатная «Прилепить вверху»);
 * - ограничение длины названия и текста в символах;
 * - варианты списка отдельно для компьютера, планшета и телефона: сетка, 2 в ряд, крупные карточки,
 *   компактный список, листание вбок (карусель);
 * - набор настроек Elementor, одинаковый для «ZAU — акции», «ZAU — новости» и вкладки акций в кабинете.
 */
final class ZAU_Display {
    const PIN_META = '_zau_pinned';
    const LAYOUTS = ['grid' => 'Сетка', 'grid2' => 'Сетка 2 в ряд', 'large' => 'Крупные карточки (по одной)', 'list' => 'Компактный список', 'carousel' => 'Листание вбок (карусель)'];

    public static function init() {
        add_action('add_meta_boxes', [__CLASS__, 'meta_boxes']);
        add_action('save_post_zau_union_benefit', [__CLASS__, 'save_pin'], 20, 2);
        add_action('save_post_zau_union_info', [__CLASS__, 'save_pin'], 20, 2);
        add_action('wp_enqueue_scripts', [__CLASS__, 'register_assets'], 5);
        foreach (['zau_union_benefit', 'zau_union_info'] as $type) {
            add_filter('manage_' . $type . '_posts_columns', [__CLASS__, 'admin_column']);
            add_action('manage_' . $type . '_posts_custom_column', [__CLASS__, 'admin_column_value'], 10, 2);
        }
    }

    /* ---------- закрепление ---------- */

    public static function meta_boxes() {
        foreach (['zau_union_benefit' => 'акцию', 'zau_union_info' => 'материал'] as $type => $what) {
            add_meta_box('zau-pin', 'Закрепление', function ($post) use ($what) {
                wp_nonce_field('zau_pin_save', 'zau_pin_nonce');
                echo '<label><input type="checkbox" name="zau_pinned" value="1" ' . checked((bool)get_post_meta($post->ID, self::PIN_META, true), true, false) . '> <strong>Закрепить вверху</strong></label>';
                echo '<p class="description">Закреплённую ' . esc_html($what) . ' показываем первой в кабинете и в анонсах. Можно отметить значком «Закреплено» (настраивается в Elementor).</p>';
            }, $type, 'side', 'high');
        }
    }

    public static function save_pin($postId, $post) {
        if (!isset($_POST['zau_pin_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['zau_pin_nonce'])), 'zau_pin_save')) { return; }
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $postId)) { return; }
        if (empty($_POST['zau_pinned'])) { delete_post_meta($postId, self::PIN_META); } else { update_post_meta($postId, self::PIN_META, 1); }
    }

    public static function admin_column($cols) {
        $out = [];
        foreach ($cols as $k => $v) { $out[$k] = $v; if ($k === 'title') { $out['zau_pin'] = '📌'; } }
        return $out;
    }

    public static function admin_column_value($col, $postId) {
        if ($col === 'zau_pin' && get_post_meta($postId, self::PIN_META, true)) { echo '<span title="Закреплено">📌</span>'; }
    }

    public static function is_pinned($post) {
        $post = get_post($post);
        if (!$post) { return false; }
        if ($post->post_type === 'post') { return is_sticky($post->ID); }
        return (bool)get_post_meta($post->ID, self::PIN_META, true);
    }

    /** Закреплённые — первыми, порядок внутри групп сохраняется. */
    public static function pinned_first(array $posts, $getPost = null) {
        $pinned = []; $rest = [];
        foreach ($posts as $item) {
            $p = $getPost ? call_user_func($getPost, $item) : $item;
            if (self::is_pinned($p)) { $pinned[] = $item; } else { $rest[] = $item; }
        }
        return array_merge($pinned, $rest);
    }

    /** ID закреплённых записей типа (для запросов с ограничением количества). */
    public static function pinned_ids($type) {
        if ($type === 'post') { return array_values(array_map('absint', (array)get_option('sticky_posts', []))); }
        return array_map('absint', (array)get_posts(['post_type' => $type, 'post_status' => 'publish', 'numberposts' => 50, 'fields' => 'ids', 'meta_key' => self::PIN_META, 'meta_value' => '1']));
    }

    public static function pin_badge() {
        return '<span class="zau-pin-badge"><span aria-hidden="true">📌</span> Закреплено</span>';
    }

    /* ---------- текст ---------- */

    /** Обрезает текст до N символов по границе слова и добавляет «…». 0 — без ограничения. */
    public static function cut($text, $chars) {
        $text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(strip_shortcodes((string)$text))));
        $chars = (int)$chars;
        $len = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
        if ($chars <= 0 || $len <= $chars) { return $text; }
        $sub = function_exists('mb_substr') ? mb_substr($text, 0, $chars, 'UTF-8') : substr($text, 0, $chars);
        $space = function_exists('mb_strrpos') ? mb_strrpos($sub, ' ', 0, 'UTF-8') : strrpos($sub, ' ');
        if ($space !== false && $space > $chars * 0.6) { $sub = function_exists('mb_substr') ? mb_substr($sub, 0, $space, 'UTF-8') : substr($sub, 0, $space); }
        return rtrim($sub, " ,.;:-—") . '…';
    }

    public static function text_length($text) {
        $t = trim(wp_strip_all_tags((string)$text));
        return function_exists('mb_strlen') ? mb_strlen($t, 'UTF-8') : strlen($t);
    }

    /* ---------- варианты списка ---------- */

    private static function layout_value($v) { return isset(self::LAYOUTS[$v]) ? $v : ''; }

    /** Классы вида списка: zau-lay-d-* (компьютер), -t-* (планшет), -m-* (телефон). Пусто — как на большем экране. */
    public static function layout_classes($desktop, $tablet = '', $mobile = '') {
        $d = self::layout_value($desktop);
        if ($d === '') { return ''; }
        $t = self::layout_value($tablet) ?: $d;
        $m = self::layout_value($mobile) ?: $t;
        return 'zau-lay zau-lay-d-' . $d . ' zau-lay-t-' . $t . ' zau-lay-m-' . $m;
    }

    public static function register_assets() {
        $base = dirname(__DIR__);
        $main = $base . '/zau-certificate-generator.php';
        $ver = function ($f) use ($base) { $p = $base . '/' . $f; return is_file($p) ? (string)filemtime($p) : ZAU_Certificate_PDF_Generator::VERSION; };
        wp_register_style('zau-display', plugins_url('assets/css/zau-display.css', $main), [], $ver('assets/css/zau-display.css'));
        wp_register_script('zau-display', plugins_url('assets/js/zau-display.js', $main), [], $ver('assets/js/zau-display.js'), true);
    }

    public static function enqueue() {
        if (!wp_style_is('zau-display', 'registered')) { self::register_assets(); }
        wp_enqueue_style('zau-display');
        wp_enqueue_script('zau-display');
    }

    /* ---------- настройки Elementor (общие для всех списков карточек) ---------- */

    /**
     * $p — префикс имён настроек; $sel — CSS-селекторы этого виджета:
     *   list, card, image, img, title, text, badge (бейдж «Закреплено»).
     */
    public static function elementor_content_controls($w, $p, array $condition = []) {
        $C = \Elementor\Controls_Manager::class;
        $layouts = ['' => 'Как на большем экране'] + self::LAYOUTS;
        $w->add_control($p . 'view_heading', ['label' => 'Вид списка и длина текста', 'type' => $C::HEADING, 'separator' => 'before', 'condition' => $condition]);
        $w->add_control($p . 'layout', ['label' => 'Вид на компьютере', 'type' => $C::SELECT, 'default' => 'grid', 'options' => self::LAYOUTS, 'condition' => $condition]);
        $w->add_control($p . 'layout_tablet', ['label' => 'Вид на планшете', 'type' => $C::SELECT, 'default' => '', 'options' => $layouts, 'condition' => $condition]);
        $w->add_control($p . 'layout_mobile', ['label' => 'Вид на телефоне', 'type' => $C::SELECT, 'default' => '', 'options' => $layouts, 'condition' => $condition,
            'description' => 'Сетка — колонки как в настройке «Колонок». Компактный список — маленькая картинка слева. Карусель — листается пальцем вбок.']);
        $w->add_control($p . 'title_chars', ['label' => 'Символов в названии', 'type' => $C::NUMBER, 'min' => 0, 'max' => 300, 'default' => 0, 'description' => '0 — без ограничения. Длинное название обрежется с «…».', 'condition' => $condition]);
        $w->add_control($p . 'text_chars', ['label' => 'Символов в тексте', 'type' => $C::NUMBER, 'min' => 0, 'max' => 2000, 'default' => 0, 'description' => '0 — как раньше. В кабинете полный текст открывается кнопкой «Читать полностью».', 'condition' => $condition]);
        $w->add_control($p . 'pinned_first', ['label' => 'Закреплённые — первыми', 'type' => $C::SWITCHER, 'return_value' => 'yes', 'default' => 'yes', 'condition' => $condition]);
        $w->add_control($p . 'pin_badge', ['label' => 'Значок «Закреплено»', 'type' => $C::SWITCHER, 'return_value' => 'yes', 'default' => 'yes', 'condition' => $condition]);
    }

    public static function elementor_style_controls($w, $p, array $sel, array $condition = []) {
        $C = \Elementor\Controls_Manager::class;
        $sec = ['label' => 'Вид на телефоне: карусель и список', 'tab' => $C::TAB_STYLE];
        if ($condition) { $sec['condition'] = $condition; }
        $w->start_controls_section($p . 'style_view', $sec);
        $w->add_responsive_control($p . 'carousel_width', ['label' => 'Карусель: ширина карточки', 'type' => $C::SLIDER, 'size_units' => ['%', 'px'], 'range' => ['%' => ['min' => 40, 'max' => 100], 'px' => ['min' => 160, 'max' => 600]], 'selectors' => [$sel['list'] => '--zau-car-w:{{SIZE}}{{UNIT}};']]);
        $w->add_control($p . 'carousel_noarrows', ['label' => 'Карусель: скрыть стрелки на компьютере', 'type' => $C::SWITCHER, 'return_value' => 'yes', 'default' => '', 'prefix_class' => 'zau-car-noarrows-']);
        $w->add_responsive_control($p . 'list_image', ['label' => 'Компактный список: размер картинки', 'type' => $C::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 48, 'max' => 200]], 'selectors' => [$sel['list'] => '--zau-list-img:{{SIZE}}{{UNIT}};']]);
        $w->add_responsive_control($p . 'title_lines', ['label' => 'Строк названия (0 — все)', 'type' => $C::NUMBER, 'min' => 0, 'max' => 6, 'selectors' => [$sel['title'] => 'display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:{{VALUE}};overflow:hidden;']]);
        $w->add_responsive_control($p . 'text_lines', ['label' => 'Строк текста (0 — все)', 'type' => $C::NUMBER, 'min' => 0, 'max' => 12, 'selectors' => [$sel['text'] => 'display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:{{VALUE}};overflow:hidden;']]);
        $w->add_control($p . 'pin_heading', ['label' => 'Значок «Закреплено»', 'type' => $C::HEADING, 'separator' => 'before']);
        $w->add_control($p . 'pin_bg', ['label' => 'Фон', 'type' => $C::COLOR, 'selectors' => [$sel['wrap'] . ' .zau-pin-badge' => 'background:{{VALUE}};']]);
        $w->add_control($p . 'pin_color', ['label' => 'Цвет текста', 'type' => $C::COLOR, 'selectors' => [$sel['wrap'] . ' .zau-pin-badge' => 'color:{{VALUE}};']]);
        $w->add_control($p . 'pinned_card_border', ['label' => 'Рамка закреплённой карточки', 'type' => $C::COLOR, 'selectors' => [$sel['wrap'] . ' .is-pinned' => 'border-color:{{VALUE}};box-shadow:0 0 0 1px {{VALUE}};']]);
        $w->end_controls_section();

        $sec['label'] = 'Картинка: эффекты';
        $w->start_controls_section($p . 'style_img_fx', $sec);
        $w->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => $p . 'img_border', 'selector' => $sel['image']]);
        $w->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => $p . 'img_shadow', 'selector' => $sel['image']]);
        $w->add_group_control(\Elementor\Group_Control_Css_Filter::get_type(), ['name' => $p . 'img_filter', 'label' => 'Фильтры (яркость, ч/б, размытие)', 'selector' => $sel['img']]);
        $w->add_control($p . 'img_hover', ['label' => 'При наведении', 'type' => $C::SELECT, 'default' => '', 'options' => ['' => 'Ничего', 'zoom' => 'Плавное увеличение', 'bright' => 'Ярче', 'color' => 'Цветная из ч/б'], 'prefix_class' => 'zau-img-hover-']);
        $w->add_responsive_control($p . 'img_margin', ['label' => 'Отступ вокруг картинки', 'type' => $C::DIMENSIONS, 'size_units' => ['px'], 'selectors' => [$sel['image'] => 'margin:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $w->end_controls_section();
    }

    /** Атрибуты шорткода из настроек Elementor (общие для всех списков). */
    public static function shortcode_atts_from($s, $p) {
        $v = function ($k, $d = '') use ($s, $p) { return $s[$p . $k] ?? $d; };
        return ' layout="' . esc_attr(self::layout_value($v('layout', 'grid')) ?: 'grid') . '" layout_tablet="' . esc_attr(self::layout_value($v('layout_tablet'))) . '" layout_mobile="' . esc_attr(self::layout_value($v('layout_mobile'))) . '"'
            . ' title_chars="' . absint($v('title_chars', 0)) . '" text_chars="' . absint($v('text_chars', 0)) . '"'
            . ' pinned_first="' . ($v('pinned_first', 'yes') === 'yes' ? 'yes' : 'no') . '" pin_badge="' . ($v('pin_badge', 'yes') === 'yes' ? 'yes' : 'no') . '"';
    }

    /** То же для передачи внутрь шорткода кабинета: массив. */
    public static function atts_array_from($s, $p) {
        $v = function ($k, $d = '') use ($s, $p) { return $s[$p . $k] ?? $d; };
        return ['layout' => self::layout_value($v('layout', 'grid')) ?: 'grid', 'layout_tablet' => self::layout_value($v('layout_tablet')), 'layout_mobile' => self::layout_value($v('layout_mobile')),
            'title_chars' => absint($v('title_chars', 0)), 'text_chars' => absint($v('text_chars', 0)),
            'pinned_first' => $v('pinned_first', 'yes') === 'yes' ? 'yes' : 'no', 'pin_badge' => $v('pin_badge', 'yes') === 'yes' ? 'yes' : 'no'];
    }

    /** Кнопки карусели (видны только когда список в режиме карусели на компьютере). */
    public static function carousel_nav() {
        return '<div class="zau-car-nav" aria-hidden="true"><button type="button" class="zau-car-btn" data-zau-car="-1" tabindex="-1">‹</button><button type="button" class="zau-car-btn" data-zau-car="1" tabindex="-1">›</button></div>';
    }
}
ZAU_Display::init();
