<?php
if (!defined('ABSPATH')) { exit; }

final class ZAU_Union_Elementor {
    public static function init() {
        add_action('elementor/elements/categories_registered', [__CLASS__, 'register_category']);
        add_action('elementor/widgets/register', [__CLASS__, 'register_widgets']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'register_header_assets'], 5);
    }

    public static function register_header_assets() {
        $base = dirname(__DIR__);
        $css = $base . '/assets/css/zau-header.css';
        $js = $base . '/assets/js/zau-header.js';
        wp_register_style('zau-header', plugins_url('assets/css/zau-header.css', $base . '/zau-certificate-generator.php'), [], is_file($css) ? (string)filemtime($css) : '1');
        wp_register_script('zau-header', plugins_url('assets/js/zau-header.js', $base . '/zau-certificate-generator.php'), [], is_file($js) ? (string)filemtime($js) : '1', true);
    }

    public static function register_category($elements_manager) {
        $elements_manager->add_category('zau-union', [
            'title' => 'ZAU Профсоюз',
            'icon' => 'eicon-users-circle-o',
        ]);
    }

    public static function register_widgets($widgets_manager) {
        if (!class_exists('Elementor\\Widget_Base')) { return; }
        require_once __DIR__ . '/elementor-widgets.php';
        $widgets_manager->register(new ZAU_Union_Elementor_Auth_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Form_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Portal_Widget());
        $widgets_manager->register(new ZAU_Union_Cabinet_Section_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Org_Members_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Org_Registry_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Verify_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_My_Documents_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Public_Benefits_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Public_News_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Header_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Install_App_Widget());
        $widgets_manager->register(new ZAU_Union_Elementor_Download_Apk_Widget());
    }
}
