<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Публичные анонсы акций и новостей для страницы входа.
 *
 * Гость видит только заголовок, бейдж скидки и короткий анонс. Полный текст акции,
 * промокод и ссылка партнёра выводятся только после входа и остаются в кабинете.
 * Акции берутся из типа записей «Акции и скидки» плагина, новости из «Материалов для кабинета»
 * и/или из обычных записей сайта.
 */
final class ZAU_Public_Teasers {
    public static function init() {
        add_shortcode('zau_public_benefits', [__CLASS__, 'benefits_shortcode']);
        add_shortcode('zau_public_news', [__CLASS__, 'news_shortcode']);
    }

    private static function yes($value, $default = true) {
        if ($value === null || $value === '') { return $default; }
        return in_array(strtolower((string)$value), ['yes', 'true', '1', 'on'], true);
    }

    private static function cabinet_url() {
        $settings = (array)get_option(ZAU_Union_Module::OPT_SETTINGS, []);
        $pageId = absint($settings['cabinet_page_id'] ?? 0);
        return $pageId ? get_permalink($pageId) : home_url('/lk-profsoyuz/');
    }

    private static function short($html, $words) {
        $text = trim(wp_strip_all_tags(strip_shortcodes((string)$html)));
        return wp_trim_words($text, max(5, (int)$words), '…');
    }

    private static function title($post, $a) {
        $t = get_the_title($post);
        return (int)$a['title_chars'] > 0 ? ZAU_Display::cut($t, (int)$a['title_chars']) : $t;
    }

    private static function excerpt($text, $a) {
        return (int)$a['text_chars'] > 0 ? ZAU_Display::cut($text, (int)$a['text_chars']) : self::short($text, $a['excerpt_words']);
    }

    private static function list_open($a) {
        $lay = ZAU_Display::layout_classes($a['layout'], $a['layout_tablet'], $a['layout_mobile']);
        return '<div class="zau-teaser-list' . ($lay ? ' ' . esc_attr($lay) : '') . '">';
    }

    private static function list_close($a) {
        $car = in_array('carousel', [$a['layout'], $a['layout_tablet'], $a['layout_mobile']], true);
        return '</div>' . ($car ? ZAU_Display::carousel_nav() : '');
    }

    private static function card_open($post, $a, $extra) {
        $pinned = ZAU_Display::is_pinned($post);
        return '<article class="zau-teaser-card ' . $extra . ($pinned ? ' is-pinned' : '') . '">';
    }

    private static function pin($post, $a) {
        return (self::yes($a['pin_badge']) && ZAU_Display::is_pinned($post)) ? ZAU_Display::pin_badge() : '';
    }

    private static function lock_note($guestUrl) {
        return '<a class="zau-teaser-link zau-teaser-lock" href="' . esc_url($guestUrl) . '"><span aria-hidden="true">🔒</span> Войдите, чтобы прочитать полностью</a>';
    }

    private static function empty_state($title, $text) {
        return '<div class="zau-empty-state"><strong>' . esc_html($title) . '</strong><span>' . esc_html($text) . '</span></div>';
    }

    private static function benefit_is_active($post) {
        $today = wp_date('Y-m-d');
        $from = trim((string)get_post_meta($post->ID, '_zau_benefit_from', true));
        $to = trim((string)get_post_meta($post->ID, '_zau_benefit_to', true));
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && $today < $from) { return false; }
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) && $today > $to) { return false; }
        return true;
    }

    public static function benefits_shortcode($atts = []) {
        $a = shortcode_atts([
            'limit' => 4, 'ids' => '', 'order_by' => 'menu_order', 'order' => 'ASC',
            'only_public' => 'yes', 'show_image' => 'yes', 'show_badge' => 'yes', 'show_partner' => 'yes',
            'show_excerpt' => 'yes', 'excerpt_words' => 22, 'show_expiry' => 'yes', 'show_lock' => 'yes',
            'guest_url' => '#zau-login', 'title' => 'Акции и скидки', 'subtitle' => '', 'show_heading' => 'yes',
            'detail_url' => '', 'button_text' => 'Подробнее в кабинете',
            'layout' => '', 'layout_tablet' => '', 'layout_mobile' => '', 'title_chars' => 0, 'text_chars' => 0, 'pinned_first' => 'yes', 'pin_badge' => 'yes',
        ], (array)$atts, 'zau_public_benefits');
        ZAU_Display::enqueue();

        $orderBy = in_array($a['order_by'], ['menu_order', 'date', 'title'], true) ? $a['order_by'] : 'menu_order';
        $order = strtoupper($a['order']) === 'DESC' ? 'DESC' : 'ASC';
        $args = ['post_type' => 'zau_union_benefit', 'post_status' => 'publish', 'numberposts' => 100,
            'orderby' => $orderBy === 'menu_order' ? ['menu_order' => $order, 'date' => 'DESC'] : [$orderBy => $order]];
        $ids = array_values(array_filter(array_map('absint', array_filter(explode(',', (string)$a['ids'])))));
        if ($ids) { $args['post__in'] = $ids; $args['orderby'] = 'post__in'; }
        $posts = get_posts($args);
        if (self::yes($a['pinned_first'])) { $posts = ZAU_Display::pinned_first($posts); }

        $limit = max(1, min(24, (int)$a['limit']));
        $items = [];
        foreach ($posts as $post) {
            if (!self::benefit_is_active($post)) { continue; }
            // Акции, ограниченные по статусу, организации или филиалу, гостям не анонсируются.
            if (self::yes($a['only_public']) && !$ids && !get_post_meta($post->ID, '_zau_benefit_show_all', true)) { continue; }
            $items[] = $post;
            if (count($items) >= $limit) { break; }
        }

        $loggedIn = is_user_logged_in();
        $detail = $a['detail_url'] !== '' ? esc_url_raw($a['detail_url']) : self::cabinet_url() . '#zau-benefits';
        $out = '<section class="zau-teasers zau-teasers-benefits">';
        if (self::yes($a['show_heading'])) {
            $out .= '<div class="zau-teasers-head"><h3>' . esc_html($a['title'] !== '' ? $a['title'] : 'Акции и скидки') . '</h3>';
            if ($a['subtitle'] !== '') { $out .= '<p>' . esc_html($a['subtitle']) . '</p>'; }
            $out .= '</div>';
        }
        if (!$items) {
            $out .= self::empty_state('Акций пока нет', 'Новые предложения партнёров и профсоюза появятся здесь.');
            return $out . '</section>';
        }
        $out .= self::list_open($a);
        foreach ($items as $post) {
            $discount = get_post_meta($post->ID, '_zau_benefit_discount', true);
            $partner = get_post_meta($post->ID, '_zau_benefit_partner', true);
            $to = get_post_meta($post->ID, '_zau_benefit_to', true);
            $excerpt = $post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content;
            $out .= self::card_open($post, $a, 'zau-teaser-benefit');
            if (self::yes($a['show_image']) && has_post_thumbnail($post)) {
                $out .= '<div class="zau-teaser-image">' . get_the_post_thumbnail($post, 'medium_large') . '</div>';
            }
            $out .= '<div class="zau-teaser-body">';
            $out .= self::pin($post, $a);
            if (self::yes($a['show_badge']) && $discount) { $out .= '<span class="zau-teaser-badge">' . esc_html($discount) . '</span>'; }
            $out .= '<h4 class="zau-teaser-title">' . esc_html(self::title($post, $a)) . '</h4>';
            if (self::yes($a['show_partner']) && $partner) { $out .= '<p class="zau-teaser-meta">' . esc_html($partner) . '</p>'; }
            if (self::yes($a['show_excerpt'])) { $out .= '<p class="zau-teaser-text">' . esc_html(self::excerpt($excerpt, $a)) . '</p>'; }
            if (self::yes($a['show_expiry']) && $to) { $out .= '<small class="zau-teaser-date">Действует до ' . esc_html(mysql2date('d.m.Y', $to)) . '</small>'; }
            if ($loggedIn) {
                $out .= '<a class="zau-teaser-link" href="' . esc_url($detail) . '">' . esc_html($a['button_text']) . ' →</a>';
            } elseif (self::yes($a['show_lock'])) {
                $out .= self::lock_note($a['guest_url']);
            }
            $out .= '</div></article>';
        }
        return $out . self::list_close($a) . '</section>';
    }

    public static function news_shortcode($atts = []) {
        $a = shortcode_atts([
            'source' => 'posts', 'limit' => 4, 'categories' => '', 'plugin_ids' => '', 'post_ids' => '',
            'order' => 'DESC', 'show_image' => 'no', 'show_excerpt' => 'yes', 'excerpt_words' => 18, 'show_date' => 'yes',
            'gate' => 'yes', 'show_lock' => 'yes', 'guest_url' => '#zau-login',
            'title' => 'Новости профсоюза', 'subtitle' => '', 'show_heading' => 'yes',
            'layout' => '', 'layout_tablet' => '', 'layout_mobile' => '', 'title_chars' => 0, 'text_chars' => 0, 'pinned_first' => 'yes', 'pin_badge' => 'yes',
        ], (array)$atts, 'zau_public_news');
        ZAU_Display::enqueue();

        $source = in_array($a['source'], ['posts', 'plugin', 'both'], true) ? $a['source'] : 'posts';
        $limit = max(1, min(24, (int)$a['limit']));
        $order = strtoupper($a['order']) === 'ASC' ? 'ASC' : 'DESC';
        $items = [];

        if (in_array($source, ['posts', 'both'], true)) {
            $args = ['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => $limit, 'orderby' => 'date', 'order' => $order, 'has_password' => false];
            $cats = array_values(array_filter(array_map('absint', array_filter(explode(',', (string)$a['categories'])))));
            if ($cats) { $args['category'] = implode(',', $cats); }
            $pids = array_values(array_filter(array_map('absint', array_filter(explode(',', (string)$a['post_ids'])))));
            if ($pids) { $args['post__in'] = $pids; $args['orderby'] = 'post__in'; }
            $found = get_posts($args);
            if (self::yes($a['pinned_first']) && empty($pids)) {
                $sticky = ZAU_Display::pinned_ids('post');
                if ($sticky) { $found = array_merge(get_posts(array_merge($args, ['post__in' => $sticky, 'numberposts' => $limit])), $found); }
            }
            foreach ($found as $post) { $items[$post->ID] = ['post' => $post, 'kind' => 'post']; }
        }
        if (in_array($source, ['plugin', 'both'], true)) {
            $args = ['post_type' => 'zau_union_info', 'post_status' => 'publish', 'numberposts' => $limit, 'orderby' => 'date', 'order' => $order];
            $iids = array_values(array_filter(array_map('absint', array_filter(explode(',', (string)$a['plugin_ids'])))));
            if ($iids) { $args['post__in'] = $iids; $args['orderby'] = 'post__in'; }
            $found = get_posts($args);
            if (self::yes($a['pinned_first']) && empty($iids)) {
                $pinnedInfo = ZAU_Display::pinned_ids('zau_union_info');
                if ($pinnedInfo) { $found = array_merge(get_posts(array_merge($args, ['post__in' => $pinnedInfo, 'numberposts' => $limit])), $found); }
            }
            foreach ($found as $post) { if (!isset($items[$post->ID])) { $items[$post->ID] = ['post' => $post, 'kind' => 'info']; } }
        }
        if ($source === 'both') {
            usort($items, function ($x, $y) use ($order) {
                $cmp = strcmp($x['post']->post_date, $y['post']->post_date);
                return $order === 'ASC' ? $cmp : -$cmp;
            });
        }
        $items = array_values($items);
        if (self::yes($a['pinned_first'])) { $items = ZAU_Display::pinned_first($items, function ($i) { return $i['post']; }); }
        $items = array_slice($items, 0, $limit);

        $loggedIn = is_user_logged_in();
        $gate = self::yes($a['gate']);
        $out = '<section class="zau-teasers zau-teasers-news">';
        if (self::yes($a['show_heading'])) {
            $out .= '<div class="zau-teasers-head"><h3>' . esc_html($a['title'] !== '' ? $a['title'] : 'Новости') . '</h3>';
            if ($a['subtitle'] !== '') { $out .= '<p>' . esc_html($a['subtitle']) . '</p>'; }
            $out .= '</div>';
        }
        if (!$items) {
            return $out . self::empty_state('Новостей пока нет', 'Свежие материалы появятся здесь.') . '</section>';
        }
        $out .= self::list_open($a);
        foreach ($items as $item) {
            $post = $item['post'];
            $open = $item['kind'] === 'info' ? self::cabinet_url() . '#zau-info' : get_permalink($post);
            $canOpen = !$gate || $loggedIn;
            $out .= self::card_open($post, $a, 'zau-teaser-news-item');
            if (self::yes($a['show_image'], false) && has_post_thumbnail($post)) {
                $out .= '<div class="zau-teaser-image">' . get_the_post_thumbnail($post, 'medium_large') . '</div>';
            }
            $out .= '<div class="zau-teaser-body">';
            $out .= self::pin($post, $a);
            if (self::yes($a['show_date'])) { $out .= '<small class="zau-teaser-date">' . esc_html(get_the_date('d.m.Y', $post)) . '</small>'; }
            $out .= '<h4 class="zau-teaser-title">' . esc_html(self::title($post, $a)) . '</h4>';
            if (self::yes($a['show_excerpt'])) {
                $text = $post->post_excerpt !== '' ? $post->post_excerpt : $post->post_content;
                $out .= '<p class="zau-teaser-text">' . esc_html(self::excerpt($text, $a)) . '</p>';
            }
            if ($canOpen) {
                $out .= '<a class="zau-teaser-link" href="' . esc_url($open) . '">Читать полностью →</a>';
            } elseif (self::yes($a['show_lock'])) {
                $out .= self::lock_note($a['guest_url']);
            }
            $out .= '</div></article>';
        }
        return $out . self::list_close($a) . '</section>';
    }
}
ZAU_Public_Teasers::init();
