<?php
/**
 * Trang Liên hệ (giao diện VIG): nền ảnh phủ tối, thông tin đại lý bên trái, form bên phải — theo trang mẫu.
 *
 * @package Simple_Car
 */

$lh = simple_car_vig_contact();
?>
<section class="cd-sec cd-cover cd-light" style="background-image:linear-gradient(rgba(0,0,0,.65),rgba(0,0,0,.65)),url(<?php echo esc_url( get_template_directory_uri() . '/assets/images/dalat/footer-ga-dalat.webp' ); ?>)">
	<div class="cd-in">
		<div class="cd-row cd-cols-2 cd-divided">
			<div class="cd-col">
				<h1 class="cd-h cd-h-up"><?php echo esc_html( $lh['name'] ); ?></h1>
				<ul class="cd-contact">
					<?php if ( $lh['hot'] ) : ?>
						<li><?php echo sc_icon( 'phone' ); ?><span><b>Hotline kinh doanh</b> : <a href="tel:<?php echo esc_attr( $lh['hot'] ); ?>"><?php echo esc_html( $lh['hot_disp'] ); ?></a></span></li>
					<?php endif; ?>
					<?php if ( $lh['svc_disp'] ) : ?>
						<li><?php echo sc_icon( 'phone' ); ?><span><b>Hotline dịch vụ</b> : <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $lh['svc_disp'] ) ); ?>"><?php echo esc_html( $lh['svc_disp'] ); ?></a></span></li>
					<?php endif; ?>
					<?php if ( $lh['zalo'] ) : ?>
						<li><?php echo sc_icon( 'message' ); ?><span><b>Zalo</b> : <a href="<?php echo esc_url( $lh['zalo'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $lh['hot_disp'] ); ?></a></span></li>
					<?php endif; ?>
					<?php if ( $lh['site'] ) : ?>
						<li><?php echo sc_icon( 'external' ); ?><span><b>Website</b> : <a href="<?php echo esc_url( $lh['site'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $lh['site'] ) ); ?></a></span></li>
					<?php endif; ?>
					<li><?php echo sc_icon( 'map-pin' ); ?><span><b>Địa chỉ showroom:</b> <?php echo esc_html( $lh['address'] ); ?></span></li>
				</ul>
				<p><a class="cd-btn" href="<?php echo esc_url( home_url( '/#ban-do' ) ); ?>">Chỉ đường tới showroom</a></p>
			</div>
			<div class="cd-col">
				<?php echo simple_car_vig_form( 'lien-he' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
	</div>
</section>
