<?php
/**
 * Thông tin liên hệ dùng trên toàn site. Sửa ở đây là mọi trang đổi theo.
 *
 * 'bo_lien_he' => 'goc'   : hotline, email, mạng xã hội giống trang BYD VIG Bình Dương.
 * 'bo_lien_he' => 'dalat' : dùng số riêng của Đà Lạt bên dưới.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'bo_lien_he' => 'goc',
	'dia_chi'    => '92 Quốc lộ 20, Phường Xuân Trường, Đà Lạt, Lâm Đồng',

	// Email nhận thông báo khi có khách gửi form. Để trống = không gửi, chỉ lưu trong wp-admin.
	'email_nhan_form' => '',

	'lien_he' => array(
		'goc'   => array(
			'kinh_doanh'   => '0767 008 666',
			'dich_vu'      => '0767 009 666',
			'email'        => 'info@bydvigbinhduong.vn',
			'email_hr'     => 'hr@bydvigbinhduong.vn',
			'email_google' => 'bydvigbinhduong@gmail.com',
			'facebook'     => 'https://www.facebook.com/Bydvigbinhduong/',
			'youtube'      => 'https://www.youtube.com/@BYDVigBinhDuong',
			'tiktok'       => 'https://tiktok.com/@bydvigbinhduong',
		),
		// Mục nào không ghi ở đây thì lấy theo bộ 'goc'.
		'dalat' => array(
			'kinh_doanh' => '0792 947 621',
			'dich_vu'    => '0767 008 668',
			'facebook'   => 'https://www.facebook.com/bydvigdalat',
			'tiktok'     => 'https://www.tiktok.com/@byd.lt',
		),
	),
);
