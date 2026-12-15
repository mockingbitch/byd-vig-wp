<?php
/**
 * Các trang tĩnh của giao diện VIG (theo trang mẫu của hệ thống BYD VIG):
 * đăng ký lái thử, hỗ trợ trả góp, dịch vụ bảo hành, dịch vụ bảo dưỡng, chính sách bảo hành, giới thiệu, tin tức, liên hệ.
 *
 * - Đường dẫn giống trang mẫu (xem simple_car_vig_static()).
 * - Nội dung nhập từ trang mẫu nằm ở data/vig-pages/<id>.html; tin tức và liên hệ dựng từ dữ liệu Đà Lạt
 *   (partials/vig-tin-tuc.php, partials/vig-lien-he.php).
 * - Form gửi về cùng bộ xử lý với form trang chủ (admin-post: simple_car_lead).
 *
 * @package Simple_Car
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bảng id trang → slug, tiêu đề, mô tả.
 *
 * @return array<string,array{slug:string,title:string,desc:string}>
 */
function simple_car_vig_static() {
	return array(
		'lai-thu'             => array(
			'slug'  => 'dang-ky-lai-thu',
			'title' => 'Đăng ký lái thử',
			'desc'  => 'Đăng ký lái thử xe BYD tại BYD VIG Đà Lạt: chọn dòng xe, ngày và buổi lái thử, tư vấn viên sẽ gọi lại xác nhận.',
		),
		'tra-gop'             => array(
			'slug'  => 'ho-tro-tra-gop',
			'title' => 'Hỗ trợ trả góp',
			'desc'  => 'Mua xe BYD trả góp tại BYD VIG Đà Lạt: gửi nhu cầu vay để được tư vấn hồ sơ và phương án trả góp.',
		),
		'bao-hanh'            => array(
			'slug'  => 'dich-vu-bao-hanh',
			'title' => 'Dịch vụ bảo hành',
			'desc'  => 'Dịch vụ bảo hành xe BYD: phiếu bảo hành, giới hạn và loại trừ bảo hành.',
		),
		'bao-duong'           => array(
			'slug'  => 'dich-vu-bao-duong',
			'title' => 'Dịch vụ bảo dưỡng',
			'desc'  => 'Dịch vụ bảo dưỡng xe BYD theo khuyến nghị của hãng.',
		),
		'chinh-sach-bao-hanh' => array(
			'slug'  => 'chinh-sach-bao-hanh',
			'title' => 'Chính sách bảo hành',
			'desc'  => 'Chính sách bảo hành xe BYD: thời hạn, phạm vi và điều kiện bảo hành.',
		),
		'gioi-thieu'          => array(
			'slug'  => 'gioi-thieu',
			'title' => 'Giới thiệu',
			'desc'  => 'Giới thiệu BYD VIG Đà Lạt và thương hiệu BYD: mục tiêu, tầm nhìn, sứ mệnh, công nghệ pin Blade, DM-i, e-Platform 3.0.',
		),
		'tin-tuc'             => array(
			'slug'  => 'tin-tuc',
			'title' => 'Tin tức & ưu đãi',
			'desc'  => 'Tin tức và chương trình ưu đãi đang áp dụng tại BYD VIG Đà Lạt.',
		),
		'tuyen-dung'          => array(
			'slug'  => 'tuyen-dung',
			'title' => 'Tuyển dụng',
			'desc'  => 'Tuyển dụng tại BYD VIG Đà Lạt: gửi thông tin ứng tuyển trực tuyến.',
		),
		'lien-he'             => array(
			'slug'  => 'lien-he',
			'title' => 'Liên hệ',
			'desc'  => 'Liên hệ BYD VIG Đà Lạt: hotline kinh doanh, hotline dịch vụ, địa chỉ showroom và form để lại thông tin.',
		),
	);
}

/**
 * Đường dẫn một trang tĩnh.
 *
 * @param string $id Id trang.
 * @return string
 */
function simple_car_vig_static_url( $id ) {
	$all = simple_car_vig_static();
	return isset( $all[ $id ] ) ? home_url( '/' . $all[ $id ]['slug'] . '/' ) : home_url( '/' );
}

/**
 * Trang đang xem có phải trang tĩnh $id không.
 *
 * @param string $id Id trang.
 * @return bool
 */
function simple_car_vig_is( $id ) {
	return function_exists( 'simple_car_vig_page' ) && simple_car_vig_page() === $id;
}

/**
 * Thuộc tính đánh dấu mục menu của trang đang xem.
 *
 * @param string $id Id trang.
 * @return string
 */
function simple_car_vig_current( $id ) {
	return simple_car_vig_is( $id ) ? ' class="is-on" aria-current="page"' : '';
}

/**
 * Thông tin liên hệ của đại lý dùng chung cho các trang tĩnh.
 *
 * @return array
 */
function simple_car_vig_contact() {
	$data   = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
	$dealer = isset( $data['dealer'] ) ? $data['dealer'] : array();
	$cons   = isset( $data['consultant'] ) ? $data['consultant'] : array();
	$hot    = isset( $cons['phone'] ) ? $cons['phone'] : ( isset( $dealer['hotline'] ) ? $dealer['hotline'] : '' );
	return array(
		'name'      => isset( $dealer['name'] ) ? $dealer['name'] : 'BYD VIG Đà Lạt',
		'address'   => isset( $dealer['address'] ) ? $dealer['address'] : '',
		'hot'       => preg_replace( '/\s+/', '', $hot ),
		'hot_disp'  => isset( $cons['phone_display'] ) ? $cons['phone_display'] : ( isset( $dealer['hotline_display'] ) ? $dealer['hotline_display'] : $hot ),
		'svc_disp'  => isset( $dealer['service_phone'] ) ? $dealer['service_phone'] : '',
		'site'      => isset( $dealer['website'] ) ? $dealer['website'] : '',
		'zalo'      => isset( $cons['zalo'] ) ? $cons['zalo'] : '',
		'down_min'  => isset( $data['loan']['down_pct_min'] ) ? (int) $data['loan']['down_pct_min'] : 15,
	);
}

/**
 * Form để lại thông tin, theo các ô của trang mẫu.
 *
 * @param string $kind 'lai-thu' | 'tra-gop' | 'lien-he' | 'tuyen-dung' | 'popup' (lái thử, hộp tự mở ở trang xe) | 'popup-gia' (nhận bảng giá, hộp tự mở ở trang chủ).
 * @param string $pf   Tiền tố id của các ô (popup dùng tiền tố khác để không trùng id với form trong trang).
 * @param string $back Trang quay về sau khi gửi (mặc định: trang của form).
 * @return string HTML.
 */
function simple_car_vig_form( $kind, $pf = 'cf', $back = '' ) {
	$cars  = function_exists( 'simple_car_cars' ) ? simple_car_cars() : array();
	$state = isset( $_GET['lead'] ) ? sanitize_key( wp_unslash( $_GET['lead'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$c     = simple_car_vig_contact();
	$back  = '' !== $back ? $back : simple_car_vig_static_url( $kind );
	$popup = 0 === strpos( $kind, 'popup' ); // 'popup' = lái thử (trang xe), 'popup-gia' = nhận bảng giá (trang chủ)
	$quote = 'popup-gia' === $kind;
	if ( $popup ) {
		$kind = $quote ? 'lien-he' : 'lai-thu';
	}
	$sel   = function ( $id, $name, $label, $opts, $first = '' ) {
		$h = '<div class="cf-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
		if ( '' !== $first ) {
			$h .= '<option value="">' . esc_html( $first ) . '</option>';
		}
		foreach ( $opts as $o ) {
			$h .= '<option value="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</option>';
		}
		return $h . '</select></div>';
	};
	$car_opts = array();
	foreach ( $cars as $car ) {
		$car_opts[] = 'BYD ' . ucwords( strtolower( $car['name'] ) );
	}

	ob_start();
	?>
	<div class="cd-form"<?php echo $popup ? '' : ' id="form"'; ?>>
		<?php if ( 'tuyen-dung' === $kind ) : ?>
			<p class="cf-info">Thông tin đăng ký ứng tuyển Online. Vui lòng điền đầy đủ thông tin bên dưới:</p>
		<?php elseif ( 'lai-thu' === $kind && ! $popup ) : ?>
			<p class="cf-info">Đăng ký lái thử nhận ngay những phần quà tặng đặc biệt từ <?php echo esc_html( $c['name'] ); ?>.</p>
		<?php elseif ( 'tra-gop' === $kind ) : ?>
			<p class="cf-info">Vui lòng để lại lời nhắn bên dưới, <?php echo esc_html( $c['name'] ); ?> đang sẵn sàng để được hỗ trợ quý khách:</p>
		<?php endif; ?>
		<div class="form-status" aria-live="polite"<?php echo $popup ? ' hidden' : ''; ?>>
			<?php if ( 'ok' === $state ) : ?>
				<p class="cf-note is-ok">Cảm ơn bạn! Thông tin đã được gửi, <?php echo esc_html( $c['name'] ); ?> sẽ liên hệ sớm.</p>
			<?php elseif ( 'err' === $state ) : ?>
				<p class="cf-note is-err">Số điện thoại chưa hợp lệ (10 số, bắt đầu 03/05/07/08/09). Vui lòng nhập lại.</p>
			<?php endif; ?>
		</div>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="simple_car_lead">
			<input type="hidden" name="_wp_http_referer" value="<?php echo esc_url( $back ); ?>">
			<?php wp_nonce_field( 'simple_car_lead', 'simple_car_lead_nonce', false ); ?>
			<?php if ( 'lai-thu' === $kind ) : ?>
				<input type="hidden" name="sc_mode" value="Đăng ký lái thử">
			<?php elseif ( 'tra-gop' === $kind ) : ?>
				<input type="hidden" name="sc_mode" value="Tư vấn trả góp">
			<?php elseif ( 'tuyen-dung' === $kind ) : ?>
				<input type="hidden" name="sc_mode" value="Ứng tuyển">
			<?php endif; ?>
			<div class="cf-grid">
				<div class="cf-field">
					<label for="cf_name">Khách hàng <span aria-hidden="true">*</span></label>
					<input type="text" id="cf_name" name="sc_name" required autocomplete="name" placeholder="Họ &amp; Tên">
				</div>
				<div class="cf-field">
					<label for="cf_phone">Liên hệ <span aria-hidden="true">*</span></label>
					<input type="tel" id="cf_phone" name="sc_phone" required inputmode="tel" autocomplete="tel" maxlength="10" pattern="0[35789][0-9]{8}" placeholder="Số điện thoại/ Zalo" aria-describedby="cf_phone_hint">
					<span class="cf-hint" id="cf_phone_hint">Gồm 10 số, bắt đầu 03/05/07/08/09.</span>
				</div>
				<?php if ( 'tuyen-dung' === $kind ) : ?>
					<div class="cf-field">
						<label for="cf_email">Email</label>
						<input type="email" id="cf_email" name="sc_email" autocomplete="email" placeholder="Email">
					</div>
					<div class="cf-field">
						<label for="cf_addr">Địa chỉ</label>
						<input type="text" id="cf_addr" name="sc_addr" autocomplete="street-address" placeholder="Địa chỉ">
					</div>
					<?php echo $sel( 'cf_position', 'sc_position', 'Vị trí ứng tuyển', simple_car_vig_job_roles(), 'Chọn vị trí' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="cf-field">
						<label for="cf_cv">Đường dẫn CV (nếu có)</label>
						<input type="url" id="cf_cv" name="sc_cv" placeholder="https://…">
					</div>
				<?php elseif ( 'lien-he' === $kind ) : ?>
					<?php
					echo $sel( 'cf_city', 'sc_city', 'Tỉnh/ Thành phố', array( 'Lâm Đồng', 'Tỉnh thành khác' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo $sel( 'cf_contact', 'sc_contact', 'Tùy chọn liên hệ', array( 'Tư vấn trực tiếp', 'Nhắn tin Zalo' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo $sel( 'cf_mode', 'sc_mode', 'Nhu cầu của Bạn', array( 'Tư vấn mua xe (cá nhân)', 'Tư vấn mua xe (doanh nghiệp)', 'Hỗ trợ trả góp', 'Đăng ký lái thử' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo $sel( 'cf_car', 'sc_car', 'Dòng xe đang quan tâm', $car_opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				<?php else : ?>
					<div class="cf-field">
						<label for="cf_city">Tỉnh/ Thành phố</label>
						<input type="text" id="cf_city" name="sc_city" autocomplete="address-level1" placeholder="Tỉnh/ thành phố">
					</div>
					<?php echo $sel( 'cf_car', 'sc_car', 'Dòng xe đang quan tâm', $car_opts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php if ( 'lai-thu' === $kind ) : ?>
						<div class="cf-field">
							<label for="cf_date">Ngày lái thử</label>
							<input type="date" id="cf_date" name="sc_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
						</div>
						<?php echo $sel( 'cf_time', 'sc_time', 'Thời gian lái thử', array( 'Buổi sáng', 'Buổi trưa', 'Buổi chiều' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<?php
						echo $sel( 'cf_loan', 'sc_loan', 'Mức vay mong muốn', array( 'Vay 80% giá trị xe', 'Vay 70% giá trị xe', 'Vay 60% giá trị xe', 'Vay 50% giá trị xe', 'Vay 40% giá trị xe', 'Vay 30% giá trị xe', 'Vay 20% giá trị xe' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						echo $sel( 'cf_income', 'sc_income', 'Nguồn thu nhập', array( 'Công nhân viên chức, có bảng lương & bảo hiểm...', 'Lao động tự do, kinh doanh tự do, khác...' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					<?php endif; ?>
				<?php endif; ?>
				<div class="cf-field is-wide"<?php echo $popup ? ' hidden' : ''; ?>>
					<label for="cf_msg">Lời nhắn kèm</label>
					<textarea id="cf_msg" name="sc_message" rows="4" placeholder="Nội dung lời nhắn (nếu có)"></textarea>
				</div>
				<?php if ( 'lien-he' === $kind && ! $popup ) : ?>
					<div class="cf-field is-wide cf-agree">
						<input type="checkbox" id="cf_agree" name="sc_agree" value="1" required>
						<label for="cf_agree">Tôi đồng ý để <?php echo esc_html( $c['name'] ); ?> liên hệ tư vấn theo thông tin đã cung cấp.</label>
					</div>
				<?php endif; ?>
			</div>
			<button type="submit" class="cf-submit"><?php echo $quote ? 'Nhận bảng giá' : ( $popup ? 'Đăng ký ngay' : 'Đăng ký' ); ?></button>
		</form>
	</div>
	<?php
	$html = (string) ob_get_clean();
	$html = str_replace( ' id="simple_car_lead_nonce"', '', $html ); // một trang có thể có nhiều form: không lặp id
	if ( 'cf' !== $pf ) { // đổi tiền tố id/for/aria-describedby
		$html = preg_replace( '/(id|for|aria-describedby)="cf_/', '$1="' . preg_replace( '/[^a-z]/', '', $pf ) . '_', $html );
	}
	return $html;
}

/**
 * Nhóm vị trí trong ô "Vị trí ứng tuyển". Đổi qua filter simple_car_vig_job_roles.
 *
 * @return string[]
 */
function simple_car_vig_job_roles() {
	return (array) apply_filters( 'simple_car_vig_job_roles', array( 'Nhân viên kinh doanh', 'Kỹ thuật viên / Cố vấn dịch vụ', 'Lễ tân / Chăm sóc khách hàng', 'Hành chính – Kế toán', 'Vị trí khác' ) );
}

/**
 * Nội dung tuyển dụng (data/vig-pages/tuyen-dung.json): vị trí đang tuyển, yêu cầu, phúc lợi, giờ làm việc.
 * Mảng nào để trống thì khối tương ứng không hiện.
 *
 * @return array
 */
function simple_car_vig_jobs() {
	$file = get_template_directory() . '/data/vig-pages/tuyen-dung.json';
	$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$data = is_array( $data ) ? $data : array();
	foreach ( array( 'positions', 'requirements', 'benefits' ) as $k ) {
		$data[ $k ] = isset( $data[ $k ] ) && is_array( $data[ $k ] ) ? array_values( array_filter( array_map( 'strval', $data[ $k ] ) ) ) : array();
	}
	$data['hours'] = isset( $data['hours'] ) ? (string) $data['hours'] : '';
	return $data;
}

/**
 * Trang có hộp "Đăng ký lái thử" tự mở (như trang mẫu: trang chủ và trang chi tiết xe).
 *
 * @return bool
 */
function simple_car_vig_has_popup() {
	if ( ! function_exists( 'simple_car_vig_page' ) ) {
		return false;
	}
	$id = simple_car_vig_page();
	return '' === $id ? is_front_page() : isset( simple_car_vig_slugs()[ $id ] );
}

/**
 * Menu bên của nhóm trang bảo hành / bảo dưỡng.
 *
 * @return string HTML.
 */
function simple_car_vig_svcnav() {
	$all = simple_car_vig_static();
	$h   = '<nav class="cd-sidenav" aria-label="Chính sách và dịch vụ"><ul>';
	foreach ( array( 'chinh-sach-bao-hanh', 'bao-hanh', 'bao-duong' ) as $id ) {
		$h .= '<li><a href="' . esc_url( simple_car_vig_static_url( $id ) ) . '"' . simple_car_vig_current( $id ) . '>' . esc_html( $all[ $id ]['title'] ) . '</a></li>';
	}
	return $h . '</ul></nav>';
}

/**
 * Token riêng của trang tĩnh ({{FORM}}, {{LOGO}}, {{SVCNAV}}, {{VIDEO}}, {{ABOUT}}).
 *
 * @param string $id Id trang.
 * @return array<string,string>
 */
function simple_car_vig_static_tokens( $id ) {
	$uri = get_template_directory_uri();
	$c   = simple_car_vig_contact();
	return array(
		'{{FORM}}'   => in_array( $id, array( 'lai-thu', 'tra-gop' ), true ) ? simple_car_vig_form( $id ) : '',
		'{{LOGO}}'   => '<p class="cd-logo"><img src="' . esc_url( "$uri/assets/images/byd/vig.png" ) . '" alt="' . esc_attr( $c['name'] ) . '" width="1920" height="203"></p>',
		'{{SVCNAV}}' => simple_car_vig_svcnav(),
		'{{VIDEO}}'  => '<div class="cd-video"><video muted loop playsinline controls preload="metadata" poster="' . esc_url( "$uri/assets/images/vig/video-poster.webp" ) . '" aria-label="Video giới thiệu BYD"><source src="' . esc_url( "$uri/assets/video/tech-green-future.mp4" ) . '" type="video/mp4"></video></div>',
		'{{ABOUT}}'  => '<p><strong>' . esc_html( $c['name'] ) . '</strong> là showroom BYD tại phố núi Đà Lạt, địa chỉ: ' . esc_html( $c['address'] ) . '.</p><p>Tại đây khách hàng có thể xem xe trực tiếp, lái thử tại showroom hoặc ngay tại nhà, nhận báo giá lăn bánh theo từng tháng và được tư vấn trả góp với mức trả trước từ ' . (int) $c['down_min'] . '%.</p>',
	);
}
