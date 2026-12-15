<?php
/**
 * Footer tối giản — địa chỉ, dịch vụ, mạng xã hội. Form đăng ký nằm ở mục #lai-thu (front-page.php).
 *
 * @package Simple_Car
 */

$f_data   = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
$f_cars   = function_exists( 'simple_car_cars' ) ? simple_car_cars() : array();
$f_dealer = isset( $f_data['dealer'] ) ? $f_data['dealer'] : array();
$f_cons   = isset( $f_data['consultant'] ) ? $f_data['consultant'] : array();
$f_td     = isset( $f_data['test_drive'] ) ? $f_data['test_drive'] : array();
$f_modes  = isset( $f_td['modes'] ) && is_array( $f_td['modes'] ) ? $f_td['modes'] : array();
$f_modes  = array_merge( $f_modes, array( 'Tư vấn trả góp', 'Nhận báo giá' ) );

$f_hotline = isset( $f_cons['phone'] ) ? $f_cons['phone'] : ( isset( $f_dealer['hotline'] ) ? $f_dealer['hotline'] : '' );
$f_hotdisp = isset( $f_cons['phone_display'] ) ? $f_cons['phone_display'] : ( isset( $f_dealer['hotline_display'] ) ? $f_dealer['hotline_display'] : '' );
$f_service = isset( $f_dealer['service_phone'] ) ? $f_dealer['service_phone'] : '';
$f_site    = isset( $f_dealer['website'] ) ? $f_dealer['website'] : '';
$f_social  = isset( $f_dealer['social'] ) && is_array( $f_dealer['social'] ) ? $f_dealer['social'] : array();

$lead_state = isset( $_GET['lead'] ) ? sanitize_key( wp_unslash( $_GET['lead'] ) ) : '';
?>

<footer class="site-footer" id="lien-he">
	<div class="footer-main">
	<div class="container footer-grid">

		<div class="footer-col">
			<picture>
				<source type="image/webp" srcset="<?php echo simple_car_img( 'byd/vig.webp' ); ?>">
				<img class="footer-logo" src="<?php echo simple_car_img( 'byd/vig.png' ); ?>" alt="<?php echo esc_attr( isset( $f_dealer['name'] ) ? $f_dealer['name'] : get_bloginfo( 'name' ) ); ?>" width="1920" height="203">
			</picture>
			<?php // Giao diện VIG: danh sách liên hệ kiểu trang hệ thống (chấm tròn, nhãn đậm). ?>
			<ul class="footer-vig vig-only">
				<?php if ( $f_hotline ) : ?>
					<li><b>Hotline kinh doanh</b> : <a href="tel:<?php echo esc_attr( $f_hotline ); ?>"><?php echo esc_html( $f_hotdisp ); ?></a></li>
				<?php endif; ?>
				<?php if ( $f_service ) : ?>
					<li><b>Hotline dịch vụ</b> : <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $f_service ) ); ?>"><?php echo esc_html( $f_service ); ?></a></li>
				<?php endif; ?>
				<?php if ( $f_site ) : ?>
					<li><b>Website</b> : <a href="<?php echo esc_url( $f_site ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $f_site ) ); ?></a></li>
				<?php endif; ?>
				<li><b>Địa chỉ showroom:</b> <?php echo esc_html( isset( $f_dealer['address'] ) ? $f_dealer['address'] : '' ); ?></li>
			</ul>
			<h2 class="footer-h vig-hide">Showroom <?php echo esc_html( isset( $f_dealer['name'] ) ? $f_dealer['name'] : '' ); ?></h2>
			<ul class="footer-contact vig-hide">
				<li><?php echo sc_icon( 'map-pin' ); ?> <span><?php echo esc_html( isset( $f_dealer['address'] ) ? $f_dealer['address'] : '' ); ?></span></li>
				<?php if ( $f_service ) : ?>
					<li><?php echo sc_icon( 'phone' ); ?> <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $f_service ) ); ?>">Dịch vụ: <?php echo esc_html( $f_service ); ?></a></li>
				<?php endif; ?>
				<?php if ( $f_site ) : ?>
					<li><?php echo sc_icon( 'external' ); ?> <a href="<?php echo esc_url( $f_site ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $f_site ) ); ?></a></li>
				<?php endif; ?>
			</ul>
			<?php if ( $f_social ) : ?>
				<div class="footer-social vig-hide">
					<?php foreach ( $f_social as $s ) :
						$ic = ( isset( $s['name'] ) && 'Facebook' === $s['name'] ) ? 'facebook' : ( ( isset( $s['name'] ) && 'TikTok' === $s['name'] ) ? 'tiktok' : 'external' );
						?>
						<a class="social-btn" href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener"><?php echo sc_icon( $ic ); ?> <?php echo esc_html( $s['name'] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

	</div>
	</div>

	<div class="container footer-links vig-only">
		<nav aria-label="Liên kết nhanh">
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'chinh-sach-bao-hanh' ) ); ?>">Chính sách bảo hành</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'bao-hanh' ) ); ?>">Dịch vụ bảo hành</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'bao-duong' ) ); ?>">Dịch vụ bảo dưỡng</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'lai-thu' ) ); ?>">Đăng ký lái thử</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'tra-gop' ) ); ?>">Hỗ trợ trả góp</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'lien-he' ) ); ?>">Liên hệ</a>
		</nav>
		<?php if ( $f_social ) : ?>
			<div class="footer-follow"><span>Theo dõi BYD</span>
				<?php foreach ( $f_social as $s ) :
					$ic = ( isset( $s['name'] ) && 'Facebook' === $s['name'] ) ? 'facebook' : ( ( isset( $s['name'] ) && 'TikTok' === $s['name'] ) ? 'tiktok' : 'external' );
					// Biểu tượng đặc (như trang mẫu) cho Facebook / TikTok; mạng khác dùng biểu tượng nét.
					$f_fill = array(
						'facebook' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1.5 20v-8h2.3l.4-2.8h-2.7V9.4c0-.8.3-1.3 1.4-1.3h1.4V5.6c-.3 0-1.1-.1-2.1-.1-2.1 0-3.5 1.3-3.5 3.6v2.1H8.4V14h2.3v8z',
						'tiktok'   => 'M16.6 2h-3.3v13.6a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.4a6.2 6.2 0 1 0 5.3 6.2V8.7a7.6 7.6 0 0 0 4.4 1.4V6.8a4.4 4.4 0 0 1-4.4-4.8z',
					);
					?>
					<a href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $s['name'] ); ?>"><?php
					if ( isset( $f_fill[ $ic ] ) ) {
						echo '<svg class="ic ic-fill" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="' . esc_attr( $f_fill[ $ic ] ) . '"/></svg>';
					} else {
						echo sc_icon( $ic ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<div class="footer-bottom">
		<span class="vig-hide">© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( isset( $f_dealer['name'] ) ? $f_dealer['name'] : get_bloginfo( 'name' ) ); ?></span>
		<span class="vig-only">Copyright© <b><?php echo esc_html( isset( $f_dealer['name'] ) ? $f_dealer['name'] : get_bloginfo( 'name' ) ); ?></b>. All Rights Reserved</span>
	</div>
</footer>

<?php if ( function_exists( 'simple_car_vig_has_popup' ) && simple_car_vig_has_popup() ) : ?>
	<?php
	// Hộp tự mở sau 15 giây (chỉ giao diện VIG, như trang mẫu): trang chủ = nhận bảng giá, trang xe = đăng ký lái thử. JS: initPopup() trong byd-app.js.
	$pop_id   = simple_car_vig_page();
	$pop_back = '' !== $pop_id ? simple_car_vig_url( $pop_id ) : home_url( '/' );
	$pop_name = isset( $f_dealer['name'] ) ? $f_dealer['name'] : 'BYD VIG Đà Lạt';
	?>
	<dialog class="vig-pop cd" id="vig-pop" aria-labelledby="vig-pop-h" data-delay="15" tabindex="-1">
		<button type="button" class="vig-pop-x" aria-label="Đóng"><?php echo sc_icon( 'x' ); ?></button>
		<div class="vig-pop-box">
			<?php if ( '' === $pop_id ) : ?>
				<h2 id="vig-pop-h">Giá lăn bánh &amp; khuyến mãi</h2>
				<p class="vig-pop-lead">Nhận bảng giá lăn bánh chi tiết sau khi đã áp dụng khuyến mãi trong tháng tại <?php echo esc_html( $pop_name ); ?>.</p>
			<?php else : ?>
				<h2 id="vig-pop-h">Đăng ký lái thử</h2>
				<p class="vig-pop-lead">Lái thử và cảm nhận các dòng xe BYD miễn phí tại <?php echo esc_html( $pop_name ); ?>. Liên hệ đặt lịch lái thử ngay!</p>
			<?php endif; ?>
			<?php echo simple_car_vig_form( '' === $pop_id ? 'popup-gia' : 'popup', 'pf', $pop_back ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</dialog>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
