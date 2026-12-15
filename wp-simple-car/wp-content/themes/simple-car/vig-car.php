<?php
/**
 * Trang chi tiết một dòng xe (giao diện VIG). Nội dung: data/vig-pages/<id>.html — xem inc/vig-pages.php.
 *
 * @package Simple_Car
 */

$vp = simple_car_vig_page_data( simple_car_vig_page() );

get_header();
?>
<?php // Bộ kiểu khối .dp theo trang mẫu: B (có màu) cho Dolphin, M6, M9, Sealion 5; còn lại bộ A (đen trắng). ?>
<main id="main" class="cd cd-page-<?php echo esc_attr( simple_car_vig_page() ); ?> <?php echo in_array( simple_car_vig_page(), array( 'dolphin', 'm6', 'm9', 'sealion5' ), true ) ? 'dpv-b' : 'dpv-a'; ?>" tabindex="-1">
<?php
$vp_lead = isset( $_GET['lead'] ) ? sanitize_key( wp_unslash( $_GET['lead'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( $vp_lead && isset( simple_car_vig_slugs()[ simple_car_vig_page() ] ) ) {
	printf( '<p class="cd-toast %s" id="form" role="status">%s</p>', 'ok' === $vp_lead ? 'is-ok' : 'is-err', 'ok' === $vp_lead ? 'Cảm ơn bạn! Thông tin đăng ký lái thử đã được gửi, chúng tôi sẽ liên hệ sớm.' : 'Số điện thoại chưa hợp lệ (10 số, bắt đầu 03/05/07/08/09). Vui lòng đăng ký lại.' );
}
// Nội dung tĩnh của theme (không phải dữ liệu người dùng nhập); token đại lý đã được escape khi điền.
$vp_part = get_template_directory() . '/partials/vig-' . sanitize_file_name( simple_car_vig_page() ) . '.php';
if ( is_readable( $vp_part ) ) {
	include $vp_part; // trang dựng từ dữ liệu Đà Lạt (tin tức, liên hệ)
} else {
	echo $vp ? $vp['html'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
?>
</main>
<?php
get_footer();
