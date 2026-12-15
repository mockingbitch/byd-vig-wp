<?php
/**
 * Trang chi tiết từng dòng xe (giao diện VIG), theo cấu trúc trang mẫu của hệ thống BYD VIG.
 *
 * - Đường dẫn giống trang mẫu: /byd-dolphin/, /byd-atto-2/, /seal-5/, /byd-sealion-5/, /byd-sealion-6/, /byd-m6/, /byd-m9/.
 * - Nội dung nằm ở data/vig-pages/<id>.html (đã chuyển sang class cd-* và dp-*), kèm <id>.json.
 *   Thông tin đại lý trong nội dung là token {{...}}, điền từ data/byd-sync.json khi hiển thị.
 * - Không tạo bài viết/trang trong WordPress và không cần lưu lại permalink: đường dẫn được nhận ở do_parse_request.
 *
 * @package Simple_Car
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bảng id xe → slug trang chi tiết (chỉ những xe đã có nội dung).
 *
 * @return array<string,string>
 */
function simple_car_vig_slugs() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$all = array(
		'dolphin'  => 'byd-dolphin',
		'atto2'    => 'byd-atto-2',
		'seal5'    => 'seal-5',
		'sealion5' => 'byd-sealion-5',
		'sealion6' => 'byd-sealion-6',
		'm6'       => 'byd-m6',
		'm9'       => 'byd-m9',
	);
	$map = array();
	$dir = get_template_directory() . '/data/vig-pages/';
	foreach ( $all as $id => $slug ) {
		if ( is_readable( $dir . $id . '.html' ) ) {
			$map[ $id ] = $slug;
		}
	}
	return $map;
}

/**
 * Đường dẫn trang chi tiết của một xe ('' nếu xe chưa có trang).
 *
 * @param string $id Id xe.
 * @return string
 */
function simple_car_vig_url( $id ) {
	$map = simple_car_vig_slugs();
	return isset( $map[ $id ] ) ? home_url( '/' . $map[ $id ] . '/' ) : '';
}

/**
 * Id xe của trang chi tiết đang xem ('' nếu không phải trang chi tiết).
 *
 * @param string|null $set Đặt giá trị (chỉ dùng nội bộ khi nhận đường dẫn).
 * @return string
 */
function simple_car_vig_page( $set = null ) {
	static $cur = '';
	if ( null !== $set ) {
		$cur = $set;
	}
	return $cur;
}

/**
 * Trang dùng bộ giao diện landing (trang chủ hoặc trang chi tiết xe).
 *
 * @return bool
 */
function simple_car_is_landing() {
	return is_front_page() || '' !== simple_car_vig_page();
}

/**
 * Tiền tố cho các link neo (#lai-thu…) ở header/footer: ở trang chi tiết phải trỏ về trang chủ.
 *
 * @return string
 */
function simple_car_anchor_base() {
	return '' !== simple_car_vig_page() ? home_url( '/' ) : '';
}

/* Nhận đường dẫn /<slug>/ trước khi WordPress tra cứu (không cần rewrite rule). */
add_filter(
	'do_parse_request',
	function ( $do, $wp ) {
		if ( is_admin() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return $do;
		}
		$path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $base && 0 === strpos( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		$path = trim( $path, '/' );
		$id   = array_search( $path, simple_car_vig_slugs(), true );
		if ( false === $id && function_exists( 'simple_car_vig_static' ) ) {
			foreach ( simple_car_vig_static() as $sid => $info ) { // trang tĩnh: lái thử, trả góp, giới thiệu…
				if ( $info['slug'] === $path ) {
					$id = $sid;
				}
			}
		}
		if ( '' === $path || false === $id ) {
			return $do;
		}
		simple_car_vig_page( $id );
		$wp->query_vars = array( 'posts_per_page' => 1, 'no_found_rows' => true, 'ignore_sticky_posts' => true );
		return false; // đã tự xử lý, WordPress không tra cứu tiếp (tránh 404)
	},
	10,
	2
);

add_filter(
	'template_include',
	function ( $template ) {
		if ( '' === simple_car_vig_page() ) {
			return $template;
		}
		status_header( 200 );
		return get_template_directory() . '/vig-car.php';
	},
	99
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( '' !== simple_car_vig_page() ) {
			$classes   = array_diff( $classes, array( 'home', 'blog' ) );
			$classes[] = 'vig-detail';
		}
		return $classes;
	}
);

/**
 * Dữ liệu trang chi tiết của một xe: meta + nội dung đã điền thông tin đại lý Đà Lạt.
 *
 * @param string $id Id xe.
 * @return array{meta:array,html:string,car:array}|null
 */
function simple_car_vig_page_data( $id ) {
	$dir = get_template_directory() . '/data/vig-pages/';
	$static = function_exists( 'simple_car_vig_static' ) ? simple_car_vig_static() : array();
	if ( ! isset( simple_car_vig_slugs()[ $id ] ) && ! isset( $static[ $id ] ) ) {
		return null;
	}
	$html = is_readable( $dir . $id . '.html' ) ? (string) file_get_contents( $dir . $id . '.html' ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$meta = is_readable( $dir . $id . '.json' ) ? json_decode( (string) file_get_contents( $dir . $id . '.json' ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$meta = is_array( $meta ) ? $meta : array();

	$data   = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
	$dealer = isset( $data['dealer'] ) ? $data['dealer'] : array();
	$cons   = isset( $data['consultant'] ) ? $data['consultant'] : array();
	$car    = array();
	foreach ( ( function_exists( 'simple_car_cars' ) ? simple_car_cars() : array() ) as $c ) {
		if ( $c['id'] === $id ) {
			$car = $c;
			break;
		}
	}

	$hot     = isset( $cons['phone'] ) ? $cons['phone'] : ( isset( $dealer['hotline'] ) ? $dealer['hotline'] : '' );
	$hot_d   = isset( $cons['phone_display'] ) ? $cons['phone_display'] : ( isset( $dealer['hotline_display'] ) ? $dealer['hotline_display'] : $hot );
	$svc_d   = isset( $dealer['service_phone'] ) ? $dealer['service_phone'] : $hot_d;
	$zalo    = isset( $cons['zalo'] ) ? $cons['zalo'] : 'https://zalo.me/' . $hot;
	$prices  = '';
	foreach ( ( $car && function_exists( 'simple_car_vig_prices' ) ? simple_car_vig_prices( $car ) : array() ) as $row ) {
		$prices .= '<span class="cd-ver">' . esc_html( $row ) . '</span>';
	}
	$tokens = array(
		'{{IMG}}'          => esc_url( get_template_directory_uri() . '/assets/images/vig/pages/' ),
		'{{HOME}}'         => esc_url( home_url( '/' ) ),
		'{{ZALO}}'         => esc_url( $zalo ),
		'{{HOTLINE}}'      => esc_attr( preg_replace( '/\s+/', '', $hot ) ),
		'{{HOTLINE_DISP}}' => esc_html( $hot_d ),
		'{{SERVICE}}'      => esc_attr( preg_replace( '/\s+/', '', $svc_d ) ),
		'{{SERVICE_DISP}}' => esc_html( $svc_d ),
		'{{ADDRESS}}'      => esc_html( isset( $dealer['address'] ) ? $dealer['address'] : '' ),
		'{{DEALER}}'       => esc_html( isset( $dealer['name'] ) ? $dealer['name'] : 'BYD VIG Đà Lạt' ),
		'{{PRICES}}'       => $prices ? '<div class="cd-prices">' . $prices . '</div>' : '',
	);
	if ( isset( $static[ $id ] ) ) {
		$tokens = array_merge( $tokens, simple_car_vig_static_tokens( $id ) );
	}
	return array(
		'meta' => $meta,
		'html' => strtr( $html, $tokens ),
		'car'  => $car,
	);
}

/* <title> và mô tả trang chi tiết. */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$id = simple_car_vig_page();
		if ( '' === $id ) {
			return $title;
		}
		$p    = simple_car_vig_page_data( $id );
		$data = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
		$name = isset( $data['dealer']['name'] ) ? $data['dealer']['name'] : 'BYD VIG Đà Lạt';
		$static = function_exists( 'simple_car_vig_static' ) ? simple_car_vig_static() : array();
		if ( isset( $static[ $id ] ) ) {
			return $static[ $id ]['title'] . ' | ' . $name;
		}
		$h1   = $p && ! empty( $p['meta']['h1'] ) ? $p['meta']['h1'] : 'BYD';
		return $h1 . ': giá, thông số, trả góp | ' . $name;
	},
	20
);

add_action(
	'wp_head',
	function () {
		$id = simple_car_vig_page();
		if ( '' === $id ) {
			return;
		}
		$static = function_exists( 'simple_car_vig_static' ) ? simple_car_vig_static() : array();
		if ( isset( $static[ $id ] ) ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $static[ $id ]['desc'] ) );
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( simple_car_vig_static_url( $id ) ) );
			return;
		}
		$p = simple_car_vig_page_data( $id );
		if ( ! $p || ! $p['car'] ) {
			return;
		}
		$desc = 'BYD ' . $p['car']['name'] . ' – ' . ( function_exists( 'simple_car_vig_line' ) ? simple_car_vig_line( $p['car'], 'hero' ) : '' ) . '. Giá, thông số, trả góp và lái thử tại BYD VIG Đà Lạt.';
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( simple_car_vig_url( $id ) ) );
	},
	2
);

/* CSS/JS riêng của trang chi tiết (nạp sau byd-app). */
add_action(
	'wp_enqueue_scripts',
	function () {
		$id  = simple_car_vig_page();
		$uri = get_template_directory_uri();
		$dir = get_template_directory();
		if ( '' === $id ) {
			if ( is_front_page() ) { // trang chủ: chỉ cần kiểu form cho hộp "Đăng ký lái thử"
				wp_enqueue_style( 'vig-page', "$uri/assets/css/vig-page.css", array( 'byd-app' ), filemtime( "$dir/assets/css/vig-page.css" ) );
			}
			return;
		}
		wp_enqueue_style( 'vig-page', "$uri/assets/css/vig-page.css", array( 'byd-app' ), filemtime( "$dir/assets/css/vig-page.css" ) );
		wp_enqueue_script( 'vig-page', "$uri/assets/js/vig-page.js", array(), filemtime( "$dir/assets/js/vig-page.js" ), true );
		$p = simple_car_vig_page_data( $id );
		if ( $p && ! empty( $p['meta']['calc'] ) ) {
			// Máy tính trả góp / chi phí của trang (đoạn mã đi kèm nội dung, chỉ đọc ô nhập và ghi kết quả).
			$js = "(function(){var $=function(i){return document.getElementById(i)};var f=function(n){return Math.round(n).toLocaleString('vi-VN')+'đ'};\n" . $p['meta']['calc'] . "\n})();";
			wp_add_inline_script( 'vig-page', $js );
		}
	},
	30
);
