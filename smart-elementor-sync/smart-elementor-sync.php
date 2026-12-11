<?php
/**
 * Plugin Name: Smart Elementor Sync
 * Description: Переносит и обновляет страницы Elementor (структура, контент, картинки, иерархия, меню) с одного WordPress-сайта на другой. Устанавливается на оба сайта: на источнике (smarttec.kz) — режим «Источник», на приёмнике (smartcombv.com) — режим «Приёмник».
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Text Domain: smart-elementor-sync
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SES_Plugin {

	const OPT = 'ses_settings';
	const NS  = 'ses/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'save_settings' ) );
		add_action( 'wp_ajax_ses_list', array( __CLASS__, 'ajax_list' ) );
		add_action( 'wp_ajax_ses_sync_one', array( __CLASS__, 'ajax_sync_one' ) );
		add_action( 'wp_ajax_ses_sync_menus', array( __CLASS__, 'ajax_sync_menus' ) );
	}

	/* ---------------------------------------------------------------- settings */

	public static function opts() {
		return wp_parse_args(
			get_option( self::OPT, array() ),
			array( 'mode' => 'target', 'key' => '', 'source_url' => '' )
		);
	}

	public static function save_settings() {
		if ( empty( $_POST['ses_save'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'ses_save' );
		$o         = self::opts();
		$o['mode'] = ( isset( $_POST['mode'] ) && 'source' === $_POST['mode'] ) ? 'source' : 'target';
		if ( isset( $_POST['source_url'] ) ) {
			$o['source_url'] = esc_url_raw( untrailingslashit( trim( wp_unslash( $_POST['source_url'] ) ) ) );
		}
		if ( 'source' === $o['mode'] ) {
			if ( empty( $o['key'] ) || ! empty( $_POST['regen'] ) ) {
				$o['key'] = wp_generate_password( 40, false );
			}
		} elseif ( isset( $_POST['key'] ) ) {
			$o['key'] = sanitize_text_field( wp_unslash( $_POST['key'] ) );
		}
		update_option( self::OPT, $o, false );
		wp_safe_redirect( admin_url( 'tools.php?page=ses&saved=1' ) );
		exit;
	}

	/* ------------------------------------------------------- source: REST API */

	public static function register_routes() {
		$args = array(
			'permission_callback' => array( __CLASS__, 'rest_auth' ),
			'methods'             => 'GET',
		);
		register_rest_route( self::NS, '/pages', $args + array( 'callback' => array( __CLASS__, 'rest_pages' ) ) );
		register_rest_route( self::NS, '/page/(?P<id>\d+)', $args + array( 'callback' => array( __CLASS__, 'rest_page' ) ) );
		register_rest_route( self::NS, '/menus', $args + array( 'callback' => array( __CLASS__, 'rest_menus' ) ) );
	}

	public static function rest_auth( WP_REST_Request $r ) {
		$o = self::opts();
		if ( 'source' !== $o['mode'] || '' === $o['key'] ) {
			return new WP_Error( 'ses_disabled', 'Режим «Источник» не включён на этом сайте.', array( 'status' => 403 ) );
		}
		$given = (string) $r->get_header( 'X-SES-Key' );
		return hash_equals( $o['key'], $given ) ? true : new WP_Error( 'ses_forbidden', 'Неверный ключ.', array( 'status' => 403 ) );
	}

	public static function rest_pages( WP_REST_Request $r ) {
		$all   = (bool) $r->get_param( 'all' );
		$posts = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		) );
		$out = array();
		foreach ( $posts as $p ) {
			$is_el = 'builder' === get_post_meta( $p->ID, '_elementor_edit_mode', true );
			if ( ! $all && ! $is_el ) {
				continue;
			}
			$out[] = array(
				'id'        => $p->ID,
				'title'     => get_the_title( $p ),
				'path'      => get_page_uri( $p ),
				'status'    => $p->post_status,
				'modified'  => $p->post_modified_gmt,
				'elementor' => $is_el,
			);
		}
		// родители раньше детей
		usort( $out, function ( $a, $b ) {
			return substr_count( $a['path'], '/' ) <=> substr_count( $b['path'], '/' );
		} );
		return array( 'home' => home_url(), 'pages' => $out );
	}

	public static function rest_page( WP_REST_Request $r ) {
		$p = get_post( (int) $r['id'] );
		if ( ! $p || 'page' !== $p->post_type ) {
			return new WP_Error( 'ses_nf', 'Страница не найдена.', array( 'status' => 404 ) );
		}
		$seo = array();
		foreach ( array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw', 'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword' ) as $k ) {
			$v = get_post_meta( $p->ID, $k, true );
			if ( '' !== $v ) {
				$seo[ $k ] = $v;
			}
		}
		$thumb = get_the_post_thumbnail_url( $p, 'full' );
		return array(
			'home'          => home_url(),
			'id'            => $p->ID,
			'title'         => $p->post_title,
			'slug'          => $p->post_name,
			'path'          => get_page_uri( $p ),
			'parent_path'   => $p->post_parent ? get_page_uri( $p->post_parent ) : '',
			'status'        => $p->post_status,
			'menu_order'    => (int) $p->menu_order,
			'excerpt'       => $p->post_excerpt,
			'content'       => $p->post_content,
			'template'      => get_post_meta( $p->ID, '_wp_page_template', true ),
			'thumbnail'     => $thumb ? $thumb : '',
			'elementor'     => 'builder' === get_post_meta( $p->ID, '_elementor_edit_mode', true ),
			'el_data'       => get_post_meta( $p->ID, '_elementor_data', true ),
			'el_settings'   => get_post_meta( $p->ID, '_elementor_page_settings', true ),
			'el_template'   => get_post_meta( $p->ID, '_elementor_template_type', true ),
			'el_version'    => get_post_meta( $p->ID, '_elementor_version', true ),
			'seo'           => $seo,
		);
	}

	public static function rest_menus() {
		$out = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			$items = array();
			foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $it ) {
				$path = '';
				if ( 'post_type' === $it->type && 'page' === $it->object ) {
					$path = get_page_uri( (int) $it->object_id );
				}
				$items[] = array(
					'id'      => (int) $it->ID,
					'parent'  => (int) $it->menu_item_parent,
					'order'   => (int) $it->menu_order,
					'title'   => $it->title,
					'url'     => $it->url,
					'type'    => $it->type,
					'object'  => $it->object,
					'path'    => $path,
					'target'  => $it->target,
					'classes' => array_values( array_filter( (array) $it->classes ) ),
				);
			}
			$out[] = array( 'name' => $menu->name, 'slug' => $menu->slug, 'items' => $items );
		}
		return array( 'home' => home_url(), 'menus' => $out );
	}

	/* ------------------------------------------------------------ target: pull */

	private static function remote( $route, $query = array() ) {
		$o = self::opts();
		if ( '' === $o['source_url'] || '' === $o['key'] ) {
			return new WP_Error( 'ses_cfg', 'Укажите URL источника и ключ.' );
		}
		$url = add_query_arg( $query, $o['source_url'] . '/wp-json/' . self::NS . $route );
		$res = wp_remote_get( $url, array( 'timeout' => 60, 'headers' => array( 'X-SES-Key' => $o['key'] ) ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== $code || ! is_array( $body ) ) {
			$msg = is_array( $body ) && isset( $body['message'] ) ? $body['message'] : 'HTTP ' . $code;
			return new WP_Error( 'ses_remote', 'Источник ответил ошибкой: ' . $msg );
		}
		return $body;
	}

	private static function guard() {
		check_ajax_referer( 'ses_ajax', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Недостаточно прав.', 403 );
		}
	}

	public static function ajax_list() {
		self::guard();
		$all = ! empty( $_POST['all'] );
		$res = self::remote( '/pages', $all ? array( 'all' => 1 ) : array() );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}
		foreach ( $res['pages'] as &$p ) {
			$t         = get_page_by_path( $p['path'], OBJECT, 'page' );
			$p['here'] = $t ? $t->ID : 0;
		}
		wp_send_json_success( $res );
	}

	public static function ajax_sync_one() {
		self::guard();
		@set_time_limit( 300 );
		$opts = array(
			'update'  => ! empty( $_POST['update'] ),
			'media'   => ! empty( $_POST['media'] ),
			'dry'     => ! empty( $_POST['dry'] ),
			'draft'   => ! empty( $_POST['draft'] ),
		);
		$res = self::sync_page( (int) $_POST['id'], $opts );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}
		wp_send_json_success( $res );
	}

	public static function ajax_sync_menus() {
		self::guard();
		$res = self::remote( '/menus' );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message() );
		}
		$dry = ! empty( $_POST['dry'] );
		$log = array();
		foreach ( $res['menus'] as $m ) {
			$log[] = self::sync_menu( $m, $res['home'], $dry );
		}
		wp_send_json_success( array( 'log' => $log ) );
	}

	/* --------------------------------------------------------------- page sync */

	private static function sync_page( $src_id, $o ) {
		$d = self::remote( '/page/' . $src_id );
		if ( is_wp_error( $d ) ) {
			return $d;
		}
		$ctx = array( 'host' => wp_parse_url( $d['home'], PHP_URL_HOST ), 'media' => $o['media'] && ! $o['dry'], 'imgs' => 0, 'fail' => array() );

		$existing = get_page_by_path( $d['path'], OBJECT, 'page' );
		if ( $existing && ! $o['update'] ) {
			return array( 'title' => $d['title'], 'action' => 'пропущена (уже есть, обновление выключено)' );
		}
		$action = $existing ? 'обновлена' : 'создана';
		if ( $o['dry'] ) {
			return array( 'title' => $d['title'], 'action' => 'dry-run: была бы ' . $action );
		}

		$parent_id = 0;
		if ( $d['parent_path'] ) {
			$par = get_page_by_path( $d['parent_path'], OBJECT, 'page' );
			if ( ! $par ) {
				return new WP_Error( 'ses_parent', 'Нет родительской страницы «' . $d['parent_path'] . '» — синхронизируйте её первой.' );
			}
			$parent_id = $par->ID;
		}

		$content = self::rewrite_string( (string) $d['content'], $ctx );
		$status  = $o['draft'] ? 'draft' : $d['status'];
		$post    = array(
			'post_type'    => 'page',
			'post_title'   => $d['title'],
			'post_name'    => $d['slug'],
			'post_status'  => $status,
			'post_parent'  => $parent_id,
			'menu_order'   => $d['menu_order'],
			'post_excerpt' => $d['excerpt'],
			'post_content' => $content,
			'page_template' => 'default', // реальный шаблон ставим ниже мета-полем (на приёмнике его может не быть в списке)
		);

		if ( $existing ) {
			// резервная копия прежней версии страницы (хранится до 5 последних)
			wp_save_post_revision( $existing->ID );
			$bk                = get_post_meta( $existing->ID, '_ses_backups', true );
			$bk                = is_array( $bk ) ? $bk : array();
			$bk[ sprintf( '%.4f', microtime( true ) ) ] = array(
				'elementor_data' => get_post_meta( $existing->ID, '_elementor_data', true ),
				'settings'       => get_post_meta( $existing->ID, '_elementor_page_settings', true ),
				'content'        => $existing->post_content,
			);
			krsort( $bk );
			update_post_meta( $existing->ID, '_ses_backups', wp_slash( array_slice( $bk, 0, 5, true ) ) );
			$post['ID'] = $existing->ID;
			$id         = wp_update_post( wp_slash( $post ), true );
		} else {
			$id = wp_insert_post( wp_slash( $post ), true );
		}
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		if ( $d['template'] ) {
			update_post_meta( $id, '_wp_page_template', $d['template'] );
		}
		foreach ( (array) $d['seo'] as $k => $v ) {
			update_post_meta( $id, $k, wp_slash( self::rewrite_string( (string) $v, $ctx ) ) );
		}

		if ( $d['elementor'] ) {
			$data = json_decode( (string) $d['el_data'], true );
			if ( is_array( $data ) ) {
				$data = self::rewrite( $data, $ctx );
				update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
			}
			$settings = is_array( $d['el_settings'] ) ? self::rewrite( $d['el_settings'], $ctx ) : array();
			update_post_meta( $id, '_elementor_page_settings', wp_slash( $settings ) );
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', $d['el_template'] ? $d['el_template'] : 'wp-page' );
			update_post_meta( $id, '_elementor_version', $d['el_version'] ? $d['el_version'] : ( defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' ) );
			delete_post_meta( $id, '_elementor_css' ); // CSS страницы пересоберётся
		}

		if ( ! empty( $d['thumbnail'] ) && $o['media'] ) {
			$att = self::import_media( $d['thumbnail'], $ctx );
			if ( $att ) {
				set_post_thumbnail( $id, $att['id'] );
			}
		}

		if ( class_exists( '\Elementor\Plugin' ) ) {
			try {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			} catch ( \Throwable $e ) { // phpcs:ignore
			}
		}

		return array(
			'title'  => $d['title'],
			'action' => $action . ( $ctx['imgs'] ? ', картинок: ' . $ctx['imgs'] : '' ) . ( $ctx['fail'] ? ', НЕ загружено: ' . implode( ', ', array_unique( $ctx['fail'] ) ) : '' ),
			'link'   => get_permalink( $id ),
			'edit'   => get_edit_post_link( $id, 'raw' ),
		);
	}

	/* --------------------------------------------- rewrite URLs / media in data */

	private static function rewrite( $v, &$ctx ) {
		if ( is_array( $v ) ) {
			// Elementor media-объект: {url, id}
			if ( isset( $v['url'], $v['id'] ) && is_string( $v['url'] ) && self::is_src_upload( $v['url'], $ctx ) ) {
				if ( $ctx['media'] && ( $att = self::import_media( $v['url'], $ctx ) ) ) {
					$v['url'] = $att['url'];
					$v['id']  = $att['id'];
				}
			}
			foreach ( $v as $k => $x ) {
				if ( is_array( $x ) || is_string( $x ) ) {
					$v[ $k ] = self::rewrite( $x, $ctx );
				}
			}
			return $v;
		}
		return is_string( $v ) ? self::rewrite_string( $v, $ctx ) : $v;
	}

	private static function src_upload_regex( $host ) {
		$h = preg_quote( preg_replace( '/^www\./', '', $host ), '#' );
		return '#https?:(?:\\\\?/){2}(?:www\.)?' . $h . '(?::\d+)?(?:\\\\?/)wp-content(?:\\\\?/)uploads(?:\\\\?/)[^\s"\'<>)\],]+?\.(?:jpe?g|png|gif|webp|svg|avif|ico|mp4|webm|pdf)#i';
	}

	private static function is_src_upload( $s, $ctx ) {
		return (bool) preg_match( self::src_upload_regex( $ctx['host'] ), $s );
	}

	private static function rewrite_string( $s, &$ctx ) {
		if ( '' === $s || false === stripos( $s, $ctx['host'] ) ) {
			return $s;
		}
		if ( $ctx['media'] ) {
			$s = preg_replace_callback( self::src_upload_regex( $ctx['host'] ), function ( $m ) use ( &$ctx ) {
				$escaped = false !== strpos( $m[0], '\\/' );
				$att     = self::import_media( str_replace( '\\/', '/', $m[0] ), $ctx );
				if ( ! $att ) {
					return $m[0];
				}
				return $escaped ? str_replace( '/', '\\/', $att['url'] ) : $att['url'];
			}, $s );
		}
		// внутренние ссылки на сайт-источник → на сайт-приёмник
		$home = home_url();
		$h    = preg_quote( preg_replace( '/^www\./', '', $ctx['host'] ), '#' );
		$s    = preg_replace_callback( '#https?:(\\\\?/){2}(?:www\.)?' . $h . '(?::\d+)?(?=(\\\\?/|["\'\s<]|$))#i', function ( $m ) use ( $home ) {
			return false !== strpos( $m[0], '\\/' ) ? str_replace( '/', '\\/', $home ) : $home;
		}, $s );
		return $s;
	}

	/** Скачивает файл с источника (один раз), возвращает ['id'=>, 'url'=>] */
	private static function import_media( $url, &$ctx ) {
		static $cache = array();
		if ( isset( $cache[ $url ] ) ) {
			return $cache[ $url ];
		}
		// ссылка уже на медиатеку этого сайта — ничего не скачиваем
		$base = wp_get_upload_dir();
		if ( 0 === strpos( $url, $base['baseurl'] . '/' ) ) {
			return $cache[ $url ] = false;
		}
		// оригинал вместо миниатюры -300x200
		$orig = preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', $url );
		foreach ( array_unique( array( $orig, $url ) ) as $try ) {
			$att = self::fetch_attachment( $try );
			if ( $att ) {
				$ctx['imgs']++;
				return $cache[ $url ] = $att;
			}
		}
		$ctx['fail'][] = basename( $url );
		return $cache[ $url ] = false;
	}

	private static function fetch_attachment( $url ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$head = wp_remote_head( $url, array( 'timeout' => 30, 'redirection' => 3 ) );
		if ( is_wp_error( $head ) || 200 !== wp_remote_retrieve_response_code( $head ) ) {
			return false;
		}
		$sig = wp_remote_retrieve_header( $head, 'content-length' ) . '|' . wp_remote_retrieve_header( $head, 'last-modified' );

		$found = get_posts( array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'meta_key'       => '_ses_source_url',
			'meta_value'     => $url,
			'fields'         => 'ids',
		) );
		if ( $found ) {
			$aid = $found[0];
			if ( get_post_meta( $aid, '_ses_source_sig', true ) === $sig && get_attached_file( $aid ) && file_exists( get_attached_file( $aid ) ) ) {
				return array( 'id' => $aid, 'url' => wp_get_attachment_url( $aid ) );
			}
			// файл на источнике изменился → заменим файл у существующего вложения
			$tmp = download_url( $url, 60 );
			if ( is_wp_error( $tmp ) ) {
				return false;
			}
			$old = get_attached_file( $aid );
			if ( $old && file_exists( $old ) ) {
				@copy( $tmp, $old ); // phpcs:ignore
				@unlink( $tmp ); // phpcs:ignore
				wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $old ) );
				update_post_meta( $aid, '_ses_source_sig', $sig );
				return array( 'id' => $aid, 'url' => wp_get_attachment_url( $aid ) );
			}
			@unlink( $tmp ); // phpcs:ignore
		}

		$tmp = download_url( $url, 120 );
		if ( is_wp_error( $tmp ) ) {
			return false;
		}
		$file = array( 'name' => sanitize_file_name( wp_basename( wp_parse_url( $url, PHP_URL_PATH ) ) ), 'tmp_name' => $tmp );
		$aid  = media_handle_sideload( $file, 0 );
		if ( is_wp_error( $aid ) ) {
			@unlink( $tmp ); // phpcs:ignore
			return false;
		}
		update_post_meta( $aid, '_ses_source_url', $url );
		update_post_meta( $aid, '_ses_source_sig', $sig );
		return array( 'id' => $aid, 'url' => wp_get_attachment_url( $aid ) );
	}

	/* -------------------------------------------------------------------- menus */

	private static function sync_menu( $m, $src_home, $dry ) {
		if ( $dry ) {
			return 'dry-run: меню «' . $m['name'] . '» (' . count( $m['items'] ) . ' пунктов) было бы пересобрано';
		}
		$menu = wp_get_nav_menu_object( $m['slug'] );
		if ( $menu ) {
			foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $old ) {
				wp_delete_post( $old->ID, true );
			}
			$menu_id = $menu->term_id;
		} else {
			$menu_id = wp_create_nav_menu( $m['name'] );
			if ( is_wp_error( $menu_id ) ) {
				return 'Ошибка меню «' . $m['name'] . '»: ' . $menu_id->get_error_message();
			}
		}
		$host = wp_parse_url( $src_home, PHP_URL_HOST );
		$ctx  = array( 'host' => $host, 'media' => false, 'imgs' => 0, 'fail' => array() );
		$map  = array();
		$skip = 0;
		usort( $m['items'], function ( $a, $b ) {
			return $a['order'] <=> $b['order'];
		} );
		foreach ( $m['items'] as $it ) {
			$args = array(
				'menu-item-title'     => $it['title'],
				'menu-item-position'  => $it['order'],
				'menu-item-status'    => 'publish',
				'menu-item-target'    => $it['target'],
				'menu-item-classes'   => implode( ' ', $it['classes'] ),
				'menu-item-parent-id' => isset( $map[ $it['parent'] ] ) ? $map[ $it['parent'] ] : 0,
			);
			if ( 'post_type' === $it['type'] && 'page' === $it['object'] && $it['path'] ) {
				$page = get_page_by_path( $it['path'], OBJECT, 'page' );
				if ( ! $page ) {
					$skip++;
					continue;
				}
				$args += array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $page->ID );
			} else {
				$args += array( 'menu-item-type' => 'custom', 'menu-item-url' => self::rewrite_string( $it['url'], $ctx ) );
			}
			$new = wp_update_nav_menu_item( $menu_id, 0, $args );
			if ( ! is_wp_error( $new ) ) {
				$map[ $it['id'] ] = $new;
			}
		}
		return 'Меню «' . $m['name'] . '»: пунктов ' . count( $map ) . ( $skip ? ", пропущено (страница ещё не перенесена): $skip" : '' );
	}

	/* ---------------------------------------------------------------- admin UI */

	public static function admin_menu() {
		add_management_page( 'Elementor Sync', 'Elementor Sync', 'manage_options', 'ses', array( __CLASS__, 'page' ) );
	}

	public static function page() {
		$o = self::opts();
		?>
		<div class="wrap">
			<h1>Smart Elementor Sync</h1>
			<?php if ( ! empty( $_GET['saved'] ) ) : ?><div class="notice notice-success"><p>Сохранено.</p></div><?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'ses_save' ); ?>
				<input type="hidden" name="ses_save" value="1">
				<table class="form-table">
					<tr><th>Режим этого сайта</th><td>
						<label><input type="radio" name="mode" value="source" <?php checked( $o['mode'], 'source' ); ?>> Источник (отсюда забирают страницы) — ставьте на smarttec.kz</label><br>
						<label><input type="radio" name="mode" value="target" <?php checked( $o['mode'], 'target' ); ?>> Приёмник (сюда переносим) — ставьте на smartcombv.com</label>
					</td></tr>
					<?php if ( 'source' === $o['mode'] ) : ?>
					<tr><th>Ключ доступа</th><td>
						<code style="user-select:all;font-size:14px"><?php echo esc_html( $o['key'] ? $o['key'] : '— сохраните настройки, чтобы создать —' ); ?></code>
						<p class="description">Скопируйте этот ключ в настройки приёмника. <label><input type="checkbox" name="regen" value="1"> создать новый ключ</label></p>
					</td></tr>
					<?php else : ?>
					<tr><th><label for="su">URL сайта-источника</label></th><td><input id="su" class="regular-text" name="source_url" value="<?php echo esc_attr( $o['source_url'] ); ?>" placeholder="https://smarttec.kz"></td></tr>
					<tr><th><label for="ky">Ключ доступа</label></th><td><input id="ky" class="regular-text" name="key" value="<?php echo esc_attr( $o['key'] ); ?>" autocomplete="off"></td></tr>
					<?php endif; ?>
				</table>
				<?php submit_button( 'Сохранить' ); ?>
			</form>

			<?php if ( 'target' === $o['mode'] ) { self::target_ui(); } ?>
		</div>
		<?php
	}

	private static function target_ui() {
		?>
		<hr>
		<h2>Перенос страниц</h2>
		<p>
			<label><input type="checkbox" id="ses-all"> показывать и страницы без Elementor</label>
			<button class="button" id="ses-load">1. Загрузить список страниц с источника</button>
		</p>
		<div id="ses-box" style="display:none">
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><td class="check-column"><input type="checkbox" id="ses-chk-all" checked></td><th>Страница</th><th>Путь</th><th>На этом сайте</th></tr></thead>
				<tbody id="ses-rows"></tbody>
			</table>
			<p>
				<label><input type="checkbox" id="ses-update" checked> обновлять уже существующие (по пути/slug) — прежняя версия сохраняется в мета-поле и ревизии</label><br>
				<label><input type="checkbox" id="ses-media" checked> скачивать картинки и файлы в медиатеку и заменять ссылки/ID</label><br>
				<label><input type="checkbox" id="ses-draft"> сохранять как черновики (для проверки перед публикацией)</label><br>
				<label><input type="checkbox" id="ses-menus"> пересобрать меню как на источнике (<b>старые пункты одноимённых меню удаляются</b>; расположение меню в теме не меняется)</label><br>
				<label><input type="checkbox" id="ses-dry" checked> пробный прогон (ничего не записывать)</label>
			</p>
			<p><button class="button button-primary" id="ses-run">2. Запустить</button></p>
		</div>
		<pre id="ses-log" style="background:#fff;border:1px solid #ccd0d4;padding:10px;max-width:900px;min-height:60px;white-space:pre-wrap"></pre>

		<script>
		(function(){
			var ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>, nonce = <?php echo wp_json_encode( wp_create_nonce( 'ses_ajax' ) ); ?>;
			var $ = function(id){ return document.getElementById(id); }, pages = [];
			function log(t){ $('ses-log').textContent += t + "\n"; }
			function post(action, data){
				var fd = new FormData(); fd.append('action', action); fd.append('nonce', nonce);
				Object.keys(data||{}).forEach(function(k){ fd.append(k, data[k]); });
				return fetch(ajax, {method:'POST', credentials:'same-origin', body: fd}).then(function(r){ return r.json(); });
			}
			function esc(s){ var d=document.createElement('div'); d.textContent=s; return d.innerHTML; }
			$('ses-load').onclick = function(){
				$('ses-log').textContent = ''; log('Загрузка списка…');
				post('ses_list', {all: $('ses-all').checked ? 1 : ''}).then(function(r){
					if(!r.success){ log('Ошибка: ' + r.data); return; }
					pages = r.data.pages; $('ses-log').textContent = 'Найдено страниц: ' + pages.length + '\n';
					$('ses-rows').innerHTML = pages.map(function(p,i){
						return '<tr><th class="check-column"><input type="checkbox" class="ses-c" data-i="'+i+'" checked></th><td>'+esc(p.title)+(p.elementor?'':' <em>(без Elementor)</em>')+'</td><td>/'+esc(p.path)+'</td><td>'+(p.here?'есть':'нет')+'</td></tr>';
					}).join('');
					$('ses-box').style.display = '';
				});
			};
			$('ses-chk-all').onchange = function(){ document.querySelectorAll('.ses-c').forEach(function(c){ c.checked = $('ses-chk-all').checked; }); };
			$('ses-run').onclick = async function(){
				var sel = Array.prototype.map.call(document.querySelectorAll('.ses-c:checked'), function(c){ return pages[+c.dataset.i]; });
				var dry = $('ses-dry').checked;
				if(!dry && !confirm('Записать изменения на этом сайте? Существующие страницы будут перезаписаны.')) return;
				$('ses-run').disabled = true; $('ses-log').textContent = dry ? '[пробный прогон]\n' : '';
				for (var i=0;i<sel.length;i++){
					log('('+(i+1)+'/'+sel.length+') ' + sel[i].title + ' …');
					try {
						var r = await post('ses_sync_one', {id: sel[i].id, update: $('ses-update').checked?1:'', media: $('ses-media').checked?1:'', draft: $('ses-draft').checked?1:'', dry: dry?1:''});
						log('    ' + (r.success ? r.data.action + (r.data.link ? '  ' + r.data.link : '') : 'ОШИБКА: ' + r.data));
					} catch(e){ log('    ОШИБКА сети/таймаут: ' + e.message); }
				}
				if ($('ses-menus').checked){
					var m = await post('ses_sync_menus', {dry: dry?1:''});
					log(m.success ? m.data.log.join('\n') : 'Меню — ОШИБКА: ' + m.data);
				}
				log('Готово.'); $('ses-run').disabled = false;
			};
		})();
		</script>
		<?php
	}
}

SES_Plugin::init();
