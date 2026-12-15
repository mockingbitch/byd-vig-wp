<?php
/**
 * BYD Sync cho theme Simple Car
 * Dán đoạn này vào cuối wp-content/themes/simple-car/functions.php
 * (hoặc lưu thành inc/byd-sync.php rồi require_once trong functions.php).
 *
 * Cấu trúc file trong theme:
 *   simple-car/data/byd-sync.json
 *   simple-car/assets/css/byd-sync.css
 *   simple-car/assets/js/byd-sync.js
 *   simple-car/assets/images/byd/   (tuỳ chọn: ảnh xe tải về từ byd-xe.pages.dev/img/)
 */

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	// version = thời điểm sửa file → trình duyệt tự lấy bản mới sau mỗi lần đồng bộ
	$v_css  = file_exists( "$dir/assets/css/byd-sync.css" ) ? filemtime( "$dir/assets/css/byd-sync.css" ) : '1';
	$v_js   = file_exists( "$dir/assets/js/byd-sync.js" ) ? filemtime( "$dir/assets/js/byd-sync.js" ) : '1';
	$v_json = file_exists( "$dir/data/byd-sync.json" ) ? filemtime( "$dir/data/byd-sync.json" ) : '1';

	wp_enqueue_style( 'byd-sync', "$uri/assets/css/byd-sync.css", array( 'simple-car-style' ), $v_css );
	wp_enqueue_script( 'byd-sync', "$uri/assets/js/byd-sync.js", array(), $v_js, true );

	// Nếu đã tải ảnh xe về theme thì dùng ảnh nội bộ, ngược lại dùng ảnh gốc trong JSON
	$img_base = is_dir( "$dir/assets/images/byd" ) ? "$uri/assets/images/byd/" : null;

	wp_add_inline_script(
		'byd-sync',
		'window.BYD_SYNC = ' . wp_json_encode(
			array(
				'jsonUrl' => add_query_arg( 'v', $v_json, "$uri/data/byd-sync.json" ),
				'imgBase' => $img_base,
			)
		) . ';',
		'before'
	);
}, 20 );

/**
 * Lưu thêm 2 trường mới của form (sc_car, sc_mode) nếu handler cũ đọc $_POST.
 * byd-sync.js đã tự ghép "Xe: ... | Hình thức: ..." vào đầu sc_message,
 * nên handler cũ vẫn chạy bình thường mà không cần sửa. Hàm dưới chỉ là tiện ích
 * nếu bạn muốn lưu riêng thành meta.
 */
function simple_car_byd_lead_extra() {
	return array(
		'car'  => isset( $_POST['sc_car'] ) ? sanitize_text_field( wp_unslash( $_POST['sc_car'] ) ) : '',
		'mode' => isset( $_POST['sc_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['sc_mode'] ) ) : '',
	);
}
