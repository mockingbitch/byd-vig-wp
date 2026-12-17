<?php
/**
 * Thông tin liên hệ mặc định của BYD VIG Đà Lạt.
 * Giá trị nhập ở wp-admin > Cài đặt BYD được ưu tiên hơn file này.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dia_chi' => '92 Quốc lộ 20, Phường Xuân Trường, Đà Lạt, Lâm Đồng',

	// Email nhận thông báo khi có khách gửi form. Để trống = không gửi, chỉ lưu trong wp-admin.
	'email_nhan_form' => '',
	'email_nhan_cv'   => '', // Riêng cho hồ sơ ứng tuyển. Để trống = dùng email ở trên.

	'lien_he' => array(
		'kinh_doanh'   => '0767 008 668', // Cũng là số Zalo, SMS và nút gọi nhanh.
		'dich_vu'      => '0767 008 668',
		'email'        => 'bydvigdalat2026@gmail.com',
		'email_hr'     => 'bydvigdalat2026@gmail.com',
		'email_google' => 'bydvigdalat2026@gmail.com',
		'facebook'     => 'https://www.facebook.com/bydvigdalat?locale=vi_VN',
		'youtube'      => 'https://www.youtube.com/@BYDVIG%C4%90%C3%80L%E1%BA%A0T',
		'tiktok'       => 'https://www.tiktok.com/@byd.lt',
	),
);
