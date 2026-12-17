<?php
/** wp-admin > Cài đặt BYD: thông tin liên hệ. Giá xe nằm ở mục Sản phẩm. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function byd_dl_contact_fields() {
	return array(
		'kinh_doanh'      => array( 'Hotline kinh doanh', 'phone', 'Dùng cho nút Gọi điện, SMS và Zalo trên mọi trang.' ),
		'dich_vu'         => array( 'Hotline dịch vụ', 'phone', '' ),
		'dia_chi'         => array( 'Địa chỉ showroom', 'text', '' ),
		'email'           => array( 'Email', 'email', 'Hiện ở chân trang và trang Liên hệ.' ),
		'email_hr'        => array( 'Email tuyển dụng', 'email', '' ),
		'facebook'        => array( 'Facebook', 'url', '' ),
		'youtube'         => array( 'YouTube', 'url', '' ),
		'tiktok'          => array( 'TikTok', 'url', '' ),
		'email_nhan_form' => array( 'Email nhận thông báo', 'email', 'Gửi thư tới đây khi có khách điền form. Để trống nếu chỉ xem trong mục Yêu cầu khách. Hosting phải gửi được mail.' ),
		'email_nhan_cv'   => array( 'Email nhận hồ sơ ứng tuyển', 'email', 'Để trống thì dùng email nhận thông báo ở trên.' ),
	);
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Cài đặt BYD', 'Cài đặt BYD', 'manage_options', 'byd-cai-dat', 'byd_dl_settings_page', 'dashicons-admin-settings', 2 );
	}
);

/** Kiểm tra một ô liên hệ. Trả về array( giá trị sạch, lỗi ). */
function byd_dl_clean_contact( $type, $raw ) {
	// Giá trị được chèn vào HTML, thuộc tính và JSON nên bỏ các ký tự có thể phá cú pháp.
	if ( 'url' === $type ) {
		// sanitize_text_field() xóa các đoạn %C4%90... nên mã hóa chữ có dấu thay vì làm sạch bằng hàm đó.
		$raw = preg_replace_callback(
			'/[^\x00-\x7F]+/',
			function ( $m ) {
				return rawurlencode( $m[0] );
			},
			wp_strip_all_tags( $raw )
		);
	} else {
		$raw = sanitize_text_field( $raw );
	}
	$v = trim( preg_replace( '/[<>"\'\\\\{}`]/u', '', $raw ) );
	if ( '' === $v ) {
		return array( '', '' );
	}
	if ( 'phone' === $type ) {
		$so = preg_replace( '/\D/', '', $v );
		$ok = preg_match( '/^\+?[\d .]+$/', $v ) && preg_match( '/^(?:0|84)\d{8,10}$/', $so );
		return $ok ? array( $v, '' ) : array( '', 'số điện thoại không hợp lệ' );
	}
	if ( 'email' === $type ) {
		return is_email( $v ) ? array( $v, '' ) : array( '', 'email không hợp lệ' );
	}
	if ( 'url' === $type ) {
		$u = esc_url_raw( $v, array( 'https', 'http' ) );
		return $u && wp_parse_url( $u, PHP_URL_HOST ) && preg_match( '#^https?://#i', $v ) ? array( $u, '' ) : array( '', 'đường dẫn phải bắt đầu bằng https://' );
	}
	return array( mb_substr( $v, 0, 200 ), '' );
}

add_action(
	'admin_post_byd_dl_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Bạn không có quyền sửa mục này.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'byd_dl_save' );
		$cu  = byd_dl_saved();
		$moi = array(
			'chung' => array(),
			'gia'   => $cu['gia'] ?? array(),
		);
		$loi = array();

		$mac_dinh = byd_dl_config()['mac_dinh'];
		$post     = isset( $_POST['chung'] ) && is_array( $_POST['chung'] ) ? wp_unslash( $_POST['chung'] ) : array(); // phpcs:ignore -- làm sạch từng ô bên dưới.
		foreach ( byd_dl_contact_fields() as $k => $f ) {
			list( $v, $e ) = byd_dl_clean_contact( $f[1], is_string( $post[ $k ] ?? '' ) ? ( $post[ $k ] ?? '' ) : '' );
			if ( $e ) {
				$loi[] = $f[0] . ': ' . $e . ', giữ giá trị cũ.';
				$v     = $cu['chung'][ $k ] ?? '';
			}
			if ( '' !== $v && $v !== $mac_dinh[ $k ] ) {
				$moi['chung'][ $k ] = $v;
			}
		}

		update_option( 'byd_dl_settings', $moi );
		set_transient( 'byd_dl_loi_' . get_current_user_id(), $loi, 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=byd-cai-dat&da-luu=1' ) );
		exit;
	}
);

function byd_dl_settings_page() {
	$c   = byd_dl_config();
	$loi = get_transient( 'byd_dl_loi_' . get_current_user_id() );
	delete_transient( 'byd_dl_loi_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1>Cài đặt BYD</h1>
		<?php if ( isset( $_GET['da-luu'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success is-dismissible"><p>Đã lưu. <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">Xem trang web</a></p></div>
		<?php endif; ?>
		<?php if ( $loi ) : ?>
			<div class="notice notice-error"><p><strong>Có ô chưa lưu được:</strong></p><ul style="list-style:disc;margin-left:20px">
				<?php foreach ( (array) $loi as $l ) : ?>
					<li><?php echo esc_html( $l ); ?></li>
				<?php endforeach; ?>
			</ul></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="byd_dl_save">
			<?php wp_nonce_field( 'byd_dl_save' ); ?>

			<h2>Liên hệ</h2>
			<p>Xóa trống một ô rồi lưu thì ô đó trở về giá trị ban đầu.</p>
			<table class="form-table" role="presentation">
				<?php
				foreach ( byd_dl_contact_fields() as $k => $f ) :
					$v = $c['lien_he'][ $k ] ?? $c[ $k ];
					?>
					<tr>
						<th scope="row"><label for="byd-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $f[0] ); ?></label></th>
						<td>
							<input class="regular-text" id="byd-<?php echo esc_attr( $k ); ?>" name="chung[<?php echo esc_attr( $k ); ?>]" type="<?php echo esc_attr( 'phone' === $f[1] ? 'tel' : $f[1] ); ?>" value="<?php echo esc_attr( $v ); ?>" placeholder="<?php echo esc_attr( $c['mac_dinh'][ $k ] ); ?>"<?php echo $f[2] ? ' aria-describedby="byd-' . esc_attr( $k ) . '-mo-ta"' : ''; ?>>
							<?php if ( $f[2] ) : ?>
								<p class="description" id="byd-<?php echo esc_attr( $k ); ?>-mo-ta"><?php echo esc_html( $f[2] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>

			<?php submit_button( 'Lưu thay đổi' ); ?>
		</form>
	</div>
	<?php
}
