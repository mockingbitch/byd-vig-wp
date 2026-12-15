<?php
/**
 * BYD App — nạp hệ thống render native (tokens + byd-app css/js), tắt byd-sync cũ.
 *
 * @package Simple_Car
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* lang="vi" cho toàn site (sửa <html lang>). */
add_filter(
	'locale',
	function ( $locale ) {
		return is_admin() ? $locale : 'vi';
	}
);

/* <title> trang chủ: mô tả đúng nội dung (trước đây là tên site mặc định "Showroom Simple Car").
   Đây là thứ đầu tiên trình đọc màn hình đọc khi mở trang. */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( ! is_front_page() || ! function_exists( 'simple_car_byd_data' ) ) {
			return $title;
		}
		$d     = simple_car_byd_data();
		$name  = isset( $d['dealer']['name'] ) ? $d['dealer']['name'] : 'BYD VIG Đà Lạt';
		$month = isset( $d['meta']['price_month'] ) ? ' tháng ' . $d['meta']['price_month'] : '';
		return 'Bảng giá xe BYD tại Đà Lạt' . $month . ' | ' . $name;
	}
);

/* Nạp tokens + byd-app (chỉ trang chủ landing). */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! simple_car_is_landing() ) {
			return;
		}
		$uri = get_template_directory_uri();
		$dir = get_template_directory();

		// Font tự host (woff2): Playfair (H1/H2) + Be Vietnam Pro (mọi chữ).
		// @font-face + unicode-range theo subset (latin/latin-ext/vietnamese), display swap.
		// Giữ handle 'byd-fonts' để byd-app.css vẫn resolve dependency.
		$v_font = file_exists( "$dir/assets/css/fonts-local.css" ) ? filemtime( "$dir/assets/css/fonts-local.css" ) : '1';
		wp_enqueue_style( 'byd-fonts', "$uri/assets/css/fonts-local.css", array(), $v_font );

		$v_tok = file_exists( "$dir/assets/css/tokens.css" ) ? filemtime( "$dir/assets/css/tokens.css" ) : '1';
		$v_css = file_exists( "$dir/assets/css/byd-app.css" ) ? filemtime( "$dir/assets/css/byd-app.css" ) : '1';
		$v_js  = file_exists( "$dir/assets/js/byd-app.js" ) ? filemtime( "$dir/assets/js/byd-app.js" ) : '1';

		wp_enqueue_style( 'byd-tokens', "$uri/assets/css/tokens.css", array(), $v_tok );
		wp_enqueue_style( 'byd-app', "$uri/assets/css/byd-app.css", array( 'byd-tokens', 'byd-fonts' ), $v_css );
		wp_enqueue_script( 'byd-app', "$uri/assets/js/byd-app.js", array(), $v_js, true );

		$data = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
		$app  = array(
			'cars'       => function_exists( 'simple_car_cars' ) ? simple_car_cars() : array(),
			'loan'       => isset( $data['loan'] ) ? $data['loan'] : array(),
			'consultant' => isset( $data['consultant'] ) ? $data['consultant'] : array(),
			'imgBase'    => "$uri/assets/images/byd/",
			'ogBase'     => "$uri/assets/images/og/",
			// Trang chi tiết xe chỉ có ở giao diện VIG nên không có nút đổi giao diện ở đó.
			'skinSwitch' => defined( 'SIMPLE_CAR_SKIN_SWITCH' ) && SIMPLE_CAR_SKIN_SWITCH && '' === simple_car_vig_page(),
			'pages'      => array_map( 'simple_car_vig_url', array_combine( array_keys( simple_car_vig_slugs() ), array_keys( simple_car_vig_slugs() ) ) ),
		);
		wp_add_inline_script( 'byd-app', 'window.BYD_APP = ' . wp_json_encode( $app, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
	},
	20
);

/* Tắt render cũ của byd-sync + các skin cũ (KHÔNG sửa byd-sync.js — chỉ gỡ enqueue). */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! simple_car_is_landing() ) {
			return;
		}
		// FontAwesome không còn dùng (đã thay bằng Lucide inline SVG) → gỡ ở trang chủ.
		// style.css + main.js của mẫu cũ cũng gỡ: chúng đè lên byd-app (nút IN HOA, hero cao
		// quá màn hình, link đỏ) và main.js gắn trùng sự kiện nav-toggle.
		foreach ( array( 'simple-car-style', 'byd-sync', 'dalat', 'ui-polish', 'theme-switch', 'byd-extra', 'dalat-fonts', 'simple-car-fa' ) as $h ) {
			wp_dequeue_style( $h );
			wp_deregister_style( $h );
		}
		foreach ( array( 'simple-car-main', 'byd-sync', 'byd-extra', 'theme-switch' ) as $h ) {
			wp_dequeue_script( $h );
			wp_deregister_script( $h );
		}
	},
	99
);
