<?php
/**
 * Trang Tuyển dụng (giao diện VIG), bố cục theo trang mẫu: khối nền tối (vị trí đang tuyển + form ứng tuyển),
 * bên dưới là hai cột yêu cầu / phúc lợi và thông tin chung / liên hệ.
 *
 * Vị trí đang tuyển, yêu cầu, phúc lợi, giờ làm việc lấy từ data/vig-pages/tuyen-dung.json.
 * Không dùng lại tin tuyển dụng của đại lý khác: mục nào chưa có dữ liệu thì không hiện.
 *
 * @package Simple_Car
 */

$td   = simple_car_vig_jobs();
$td_c = simple_car_vig_contact();
?>
<section class="cd-sec cd-cover cd-light" style="background-image:linear-gradient(rgba(0,0,0,.65),rgba(0,0,0,.65)),url(<?php echo esc_url( get_template_directory_uri() . '/assets/images/dalat/features-langbiang.webp' ); ?>)">
	<div class="cd-in">
		<div class="cd-row cd-cols-2 cd-divided">
			<div class="cd-col">
				<h1 class="cd-h cd-h-up">Tuyển dụng <?php echo esc_html( $td_c['name'] ); ?></h1>
				<?php if ( $td['positions'] ) : ?>
					<ol class="td-list">
						<?php foreach ( $td['positions'] as $td_p ) : ?>
							<li><?php echo esc_html( $td_p ); ?></li>
						<?php endforeach; ?>
					</ol>
				<?php else : ?>
					<p>Hiện chưa đăng vị trí tuyển dụng cụ thể. Bạn vẫn có thể gửi thông tin ứng tuyển, <?php echo esc_html( $td_c['name'] ); ?> sẽ liên hệ khi có vị trí phù hợp.</p>
				<?php endif; ?>
			</div>
			<div class="cd-col">
				<p class="cd-logo"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/byd/vig.png' ); ?>" alt="<?php echo esc_attr( $td_c['name'] ); ?>" width="1920" height="203"></p>
				<?php echo simple_car_vig_form( 'tuyen-dung' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
	</div>
</section>

<section class="cd-sec">
	<div class="cd-in">
		<div class="cd-row cd-cols-2 cd-divided td-cols">
			<div class="cd-col">
				<?php if ( $td['requirements'] ) : ?>
					<h2>Yêu cầu vị trí:</h2>
					<ul><?php foreach ( $td['requirements'] as $td_i ) : ?><li><?php echo esc_html( $td_i ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
				<?php if ( $td['benefits'] ) : ?>
					<h2>Phúc lợi:</h2>
					<ul><?php foreach ( $td['benefits'] as $td_i ) : ?><li><?php echo esc_html( $td_i ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
				<?php if ( ! $td['requirements'] && ! $td['benefits'] ) : ?>
					<h2>Cách ứng tuyển:</h2>
					<ul>
						<li>Điền form ứng tuyển ở trên (họ tên, số điện thoại, vị trí quan tâm).</li>
						<li>Nếu có CV trực tuyến, dán đường dẫn vào ô "Đường dẫn CV".</li>
						<li>Bộ phận phụ trách sẽ gọi lại để trao đổi và hẹn lịch phỏng vấn.</li>
					</ul>
				<?php endif; ?>
			</div>
			<div class="cd-col">
				<h2>Thông tin chung:</h2>
				<ul>
					<li>Làm việc tại: <?php echo esc_html( $td_c['address'] ); ?>.</li>
					<?php if ( $td['hours'] ) : ?>
						<li>Thời gian làm việc: <?php echo esc_html( $td['hours'] ); ?>.</li>
					<?php endif; ?>
				</ul>
				<h2>Liên hệ phỏng vấn:</h2>
				<ul>
					<?php if ( $td_c['hot'] ) : ?>
						<li>Zalo hoặc gọi: <a href="tel:<?php echo esc_attr( $td_c['hot'] ); ?>"><?php echo esc_html( $td_c['hot_disp'] ); ?></a></li>
					<?php endif; ?>
					<li>Hoặc để lại thông tin ở <a href="<?php echo esc_url( simple_car_vig_static_url( 'lien-he' ) ); ?>">trang Liên hệ</a>.</li>
				</ul>
			</div>
		</div>
	</div>
</section>
