<?php
/**
 * Simple Car theme functions.
 *
 * @package Simple_Car
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SIMPLE_CAR_VERSION', '1.0.1' );

/**
 * Theme setup.
 */
function simple_car_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo' );

	register_nav_menus(
		array(
			'primary' => __( 'Menu chính', 'simple-car' ),
		)
	);
}
add_action( 'after_setup_theme', 'simple_car_setup' );

/**
 * Enqueue styles & scripts.
 */
function simple_car_assets() {
	$dir = get_template_directory_uri();

	wp_enqueue_style( 'simple-car-fa', $dir . '/assets/css/font-awesome.css', array(), '4.3.0' );
	// NOTE: không để simple-car-style phụ thuộc cứng vào simple-car-fa. Trang chủ gỡ (deregister)
	// FontAwesome (đã thay bằng Lucide SVG); nếu style phụ thuộc fa thì khi fa bị gỡ, WordPress
	// sẽ bỏ luôn simple-car-style và byd-app (dây chuyền) → trang mất CSS.
	wp_enqueue_style( 'simple-car-style', get_stylesheet_uri(), array(), SIMPLE_CAR_VERSION );
	wp_enqueue_script( 'simple-car-main', $dir . '/assets/js/main.js', array(), SIMPLE_CAR_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'simple_car_assets' );

/**
 * Helper: image URL inside the theme's assets/images folder.
 *
 * @param string $file File name.
 * @return string
 */
function simple_car_img( $file ) {
	return esc_url( get_template_directory_uri() . '/assets/images/' . ltrim( $file, '/' ) );
}

/**
 * Handle the contact ("Đăng ký chạy thử") form submission.
 * Posts to admin-post.php, stores leads in an option and redirects back with a status flag.
 */
function simple_car_handle_lead() {
	check_admin_referer( 'simple_car_lead', 'simple_car_lead_nonce' );

	$name    = isset( $_POST['sc_name'] ) ? sanitize_text_field( wp_unslash( $_POST['sc_name'] ) ) : '';
	$phone   = isset( $_POST['sc_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['sc_phone'] ) ) : '';
	$message = isset( $_POST['sc_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sc_message'] ) ) : '';
	$car     = isset( $_POST['sc_car'] ) ? sanitize_text_field( wp_unslash( $_POST['sc_car'] ) ) : '';
	$deal    = isset( $_POST['sc_deal'] ) ? sanitize_text_field( wp_unslash( $_POST['sc_deal'] ) ) : '';
	$mode    = isset( $_POST['sc_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['sc_mode'] ) ) : '';
	// Các ô thêm của form ở trang lái thử / trả góp / liên hệ: ghi kèm vào lời nhắn.
	$extra = array();
	foreach ( array( 'sc_city' => 'Tỉnh/thành', 'sc_date' => 'Ngày lái thử', 'sc_time' => 'Buổi', 'sc_loan' => 'Mức vay', 'sc_income' => 'Thu nhập', 'sc_contact' => 'Liên hệ qua', 'sc_email' => 'Email', 'sc_addr' => 'Địa chỉ', 'sc_position' => 'Vị trí ứng tuyển', 'sc_cv' => 'CV' ) as $key => $label ) {
		$val = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		if ( '' !== $val ) {
			$extra[] = $label . ': ' . $val;
		}
	}
	if ( $extra ) {
		$message = trim( implode( ' · ', $extra ) . ( '' !== $message ? "\n" . $message : '' ) );
	}
	$back    = isset( $_POST['_wp_http_referer'] ) ? esc_url_raw( wp_unslash( $_POST['_wp_http_referer'] ) ) : home_url( '/' );

	// Validate: phone required, 10-digit Vietnamese mobile.
	if ( '' === $phone || ! preg_match( '/^0[3|5|7|8|9][0-9]{8}$/', $phone ) ) {
		wp_safe_redirect( add_query_arg( 'lead', 'err', $back ) . '#form' );
		exit;
	}

	$leads   = get_option( 'simple_car_leads', array() );
	$leads[] = array(
		'name'    => $name,
		'phone'   => $phone,
		'car'     => $car,
		'mode'    => $mode,
		'deal'    => $deal,
		'message' => $message,
		'time'    => current_time( 'mysql' ),
	);
	update_option( 'simple_car_leads', $leads );

	wp_safe_redirect( add_query_arg( 'lead', 'ok', $back ) . '#form' );
	exit;
}
add_action( 'admin_post_nopriv_simple_car_lead', 'simple_car_handle_lead' );
add_action( 'admin_post_simple_car_lead', 'simple_car_handle_lead' );

/**
 * BYD Sync: render trang BYD từ data/byd-sync.json (phía client).
 */
require_once get_template_directory() . '/inc/byd-sync.php';

/**
 * Skin "Đà Lạt" + nút chuyển giao diện (song song với theme cũ).
 */
require_once get_template_directory() . '/inc/dalat.php';

/**
 * Màn/chức năng bổ sung: SEO/OG/JSON-LD (wp_head). CSS/JS cũ bị byd-app tắt.
 */
require_once get_template_directory() . '/inc/byd-extra.php';

/**
 * Chuẩn hoá dữ liệu xe (một schema) + icon set Lucide.
 */
require_once get_template_directory() . '/inc/byd-data.php';

/**
 * Giao diện VIG: mô tả xe, giá viết đủ số, thẻ xe theo bố cục trang hệ thống BYD VIG.
 */
require_once get_template_directory() . '/inc/vig.php';
require_once get_template_directory() . '/inc/vig-pages.php';
require_once get_template_directory() . '/inc/vig-static.php';

/**
 * Render native (tokens + byd-app) thay byd-sync; tắt enqueue byd-sync cũ; lang=vi.
 */
require_once get_template_directory() . '/inc/byd-app.php';
