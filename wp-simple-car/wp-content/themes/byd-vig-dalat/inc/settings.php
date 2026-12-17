<?php
/** wp-admin > Cài đặt BYD: liên hệ và giá xe. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BYD_DL_GIA_MIN = 100000000;
const BYD_DL_GIA_MAX = 10000000000;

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
		'email_nhan_form' => array( 'Email nhận thông báo', 'email', 'Gửi thư tới đây khi có khách điền form. Để trống nếu chỉ xem trong mục Khách gửi form. Hosting phải gửi được mail.' ),
	);
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Cài đặt BYD', 'Cài đặt BYD', 'manage_options', 'byd-cai-dat', 'byd_dl_settings_page', 'dashicons-car', 2 );
	}
);

/** Kiểm tra một ô liên hệ. Trả về array( giá trị sạch, lỗi ). */
function byd_dl_clean_contact( $type, $raw ) {
	// Giá trị được chèn vào HTML, thuộc tính và JSON nên bỏ các ký tự có thể phá cú pháp.
	$v = trim( preg_replace( '/[<>"\'\\\\{}`]/u', '', sanitize_text_field( $raw ) ) );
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
			'gia'   => array(),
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

		$post = isset( $_POST['gia'] ) && is_array( $_POST['gia'] ) ? wp_unslash( $_POST['gia'] ) : array(); // phpcs:ignore
		foreach ( byd_dl_cars() as $slug => $xe ) {
			foreach ( $xe['ban'] as $k => $ban ) {
				$o = array( $k => array( $ban[1], '' ) );
				if ( isset( $ban[2] ) ) {
					$o[ $k . '_ny' ] = array( $ban[2], ' (niêm yết)' );
				}
				foreach ( $o as $khoa => $x ) {
					$raw = $post[ $slug ][ $khoa ] ?? '';
					$raw = is_string( $raw ) ? trim( $raw ) : '';
					if ( '' === $raw ) {
						continue; // Để trống = về giá gốc.
					}
					$n = preg_match( '/^[\d. ]+$/', $raw ) ? (int) preg_replace( '/\D/', '', $raw ) : 0;
					if ( $n < BYD_DL_GIA_MIN || $n > BYD_DL_GIA_MAX ) {
						$loi[] = trim( $xe['ten'] . ' ' . $ban[0] ) . $x[1] . ': giá phải là số đồng từ 100.000.000 đến 10.000.000.000, giữ giá trị cũ.';
						$n     = (int) ( $cu['gia'][ $slug ][ $khoa ] ?? $x[0] );
					}
					if ( $n !== $x[0] ) {
						$moi['gia'][ $slug ][ $khoa ] = $n;
					}
				}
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
	$luu = byd_dl_saved();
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

			<h2>Giá xe</h2>
			<p>Nhập số tiền bằng đồng, ví dụ 756.000.000. Giá ở menu, trang chủ, trang chi tiết, bảng lăn bánh và bảng trả góp sẽ tự tính lại. Xóa trống một ô rồi lưu thì về giá ban đầu.</p>
			<table class="widefat striped" style="max-width:980px">
				<thead><tr><th scope="col">Xe</th><th scope="col">Giá bán (đ)</th><th scope="col">Giá niêm yết (đ)</th><th scope="col">Giá ban đầu</th><th scope="col">Lăn bánh TP.HCM</th></tr></thead>
				<tbody>
				<?php
				foreach ( byd_dl_cars() as $slug => $xe ) :
					$gia = byd_dl_car_prices( $slug );
					foreach ( $xe['ban'] as $k => $ban ) :
						$ten = trim( $xe['ten'] . ' ' . $ban[0] );
						$lb  = byd_dl_on_road( $slug, $gia[ $k ][0], $gia[ $k ][1] );
						?>
						<tr>
							<td><a href="<?php echo esc_url( home_url( '/' . $slug . '/' ) ); ?>" target="_blank" rel="noopener"><strong><?php echo esc_html( $ten ); ?></strong></a></td>
							<td><input class="byd-gia" type="text" inputmode="numeric" aria-label="<?php echo esc_attr( 'Giá bán ' . $ten ); ?>" name="gia[<?php echo esc_attr( $slug ); ?>][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( byd_dl_so( $gia[ $k ][0] ) ); ?>"></td>
							<td>
							<?php if ( isset( $ban[2] ) ) : ?>
								<input class="byd-gia" type="text" inputmode="numeric" aria-label="<?php echo esc_attr( 'Giá niêm yết ' . $ten ); ?>" name="gia[<?php echo esc_attr( $slug ); ?>][<?php echo esc_attr( $k ); ?>_ny]" value="<?php echo esc_attr( byd_dl_so( $gia[ $k ][1] ) ); ?>">
							<?php else : ?>
								–
							<?php endif; ?>
							</td>
							<td><?php echo esc_html( byd_dl_so( $ban[1] ) ); ?></td>
							<td><?php echo esc_html( $lb ? byd_dl_so( $lb ) : '–' ); ?></td>
						</tr>
						<?php
					endforeach;
				endforeach;
				?>
				</tbody>
			</table>
			<p class="description">Giá niêm yết chỉ có ở xe đang bán theo giá ưu đãi, dùng để tính lệ phí trước bạ. Bài viết tin tức giữ nguyên giá tại thời điểm đăng.</p>
			<?php submit_button( 'Lưu thay đổi' ); ?>
		</form>
	</div>
	<script>
	document.querySelectorAll('.byd-gia').forEach(function (o) {
		o.addEventListener('blur', function () {
			if (/^[\d. ]+$/.test(o.value)) { o.value = o.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+$)/g, '.'); }
		});
	});
	</script>
	<?php
}
