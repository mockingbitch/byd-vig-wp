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
	<div class="container footer-grid">

		<div class="footer-col">
			<picture>
				<source type="image/webp" srcset="<?php echo simple_car_img( 'byd/vig.webp' ); ?>">
				<img class="footer-logo" src="<?php echo simple_car_img( 'byd/vig.png' ); ?>" alt="<?php echo esc_attr( isset( $f_dealer['name'] ) ? $f_dealer['name'] : get_bloginfo( 'name' ) ); ?>" width="1920" height="203">
			</picture>
			<h2 class="footer-h">Showroom <?php echo esc_html( isset( $f_dealer['name'] ) ? $f_dealer['name'] : '' ); ?></h2>
			<ul class="footer-contact">
				<li><?php echo sc_icon( 'map-pin' ); ?> <span><?php echo esc_html( isset( $f_dealer['address'] ) ? $f_dealer['address'] : '' ); ?></span></li>
				<?php if ( $f_service ) : ?>
					<li><?php echo sc_icon( 'phone' ); ?> <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $f_service ) ); ?>">Dịch vụ: <?php echo esc_html( $f_service ); ?></a></li>
				<?php endif; ?>
				<?php if ( $f_site ) : ?>
					<li><?php echo sc_icon( 'external' ); ?> <a href="<?php echo esc_url( $f_site ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $f_site ) ); ?></a></li>
				<?php endif; ?>
			</ul>
			<?php if ( $f_social ) : ?>
				<div class="footer-social">
					<?php foreach ( $f_social as $s ) :
						$ic = ( isset( $s['name'] ) && 'Facebook' === $s['name'] ) ? 'facebook' : ( ( isset( $s['name'] ) && 'TikTok' === $s['name'] ) ? 'tiktok' : 'external' );
						?>
						<a class="social-btn" href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener"><?php echo sc_icon( $ic ); ?> <?php echo esc_html( $s['name'] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

	</div>

	<div class="footer-bottom">
		© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( isset( $f_dealer['name'] ) ? $f_dealer['name'] : get_bloginfo( 'name' ) ); ?>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
