<?php
/**
 * Header template.
 *
 * @package Simple_Car
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="<?php echo esc_url( simple_car_anchor_base() ); ?>#main">Bỏ qua, tới nội dung chính</a>

<header class="site-nav">
	<div class="topbar"><a href="<?php echo esc_url( simple_car_anchor_base() ); ?>#ban-do"><?php echo function_exists( 'sc_icon' ) ? sc_icon( 'map-pin' ) : ''; ?> Showroom &amp; chỉ đường</a></div>
	<div class="nav-inner">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<picture>
				<source type="image/webp" srcset="<?php echo simple_car_img( 'byd/vig.webp' ); ?>">
				<img src="<?php echo simple_car_img( 'byd/vig.png' ); ?>" alt="BYD VIG Đà Lạt" width="1920" height="203">
			</picture>
		</a>

		<button class="nav-toggle" aria-label="Mở menu" aria-expanded="false" aria-controls="primary-menu vig-menu"><?php echo function_exists( 'sc_icon' ) ? sc_icon( 'menu' ) : '&#9776;'; ?></button>

		<nav class="nav-menu" id="primary-menu" aria-label="Điều hướng chính">
			<a href="<?php echo esc_url( simple_car_anchor_base() ); ?>#gia-ban">Bảng giá</a>
			<a href="<?php echo esc_url( simple_car_anchor_base() ); ?>#uu-dai">Ưu đãi</a>
			<a href="<?php echo esc_url( simple_car_anchor_base() ); ?>#bs-loan">Trả góp</a>
			<a href="<?php echo esc_url( simple_car_anchor_base() ); ?>#lai-thu">Lái thử</a>
			<a href="<?php echo esc_url( simple_car_anchor_base() ); ?>#ban-do">Showroom</a>
		</nav>

		<?php
		// Giao diện VIG: menu theo trang hệ thống BYD VIG (Sản phẩm / Dịch vụ mở bảng lớn). Các giao diện khác ẩn khối này.
		$vm_cars = function_exists( 'simple_car_cars' ) ? simple_car_cars() : array();
		$vm_data = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
		$vm_mon  = isset( $vm_data['meta']['price_month'] ) ? explode( '/', (string) $vm_data['meta']['price_month'] )[0] : '';
		$vm_img  = get_template_directory_uri() . '/assets/images/';
		$vm_svc  = array(
			array( simple_car_vig_static_url( 'lai-thu' ), 'Đăng ký lái thử', 'vig/svc-lai-thu.webp' ),
			array( simple_car_vig_static_url( 'tra-gop' ), 'Hỗ trợ trả góp', 'vig/svc-tra-gop.webp' ),
			array( simple_car_vig_static_url( 'bao-hanh' ), 'Dịch vụ bảo hành', 'vig/svc-bao-hanh.webp' ),
			array( simple_car_vig_static_url( 'bao-duong' ), 'Dịch vụ bảo dưỡng', 'vig/svc-bao-duong.webp' ),
			array( simple_car_vig_static_url( 'chinh-sach-bao-hanh' ), 'Chính sách bảo hành', 'vig/svc-chinh-sach.webp' ),
		);
		?>
		<nav class="vig-menu vig-only" id="vig-menu" aria-label="Điều hướng chính">
			<a href="<?php echo esc_url( simple_car_anchor_base() ); ?>#gioi-thieu">Trang chủ</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'gioi-thieu' ) ); ?>"<?php echo simple_car_vig_current( 'gioi-thieu' ); // phpcs:ignore ?>>Giới thiệu</a>
			<div class="vm-has">
				<button type="button" class="vm-top" aria-expanded="false" aria-controls="mega-cars" data-spy="#san-pham">Sản phẩm <?php echo function_exists( 'sc_icon' ) ? sc_icon( 'chevron-down' ) : ''; ?></button>
				<div class="vm-mega vm-cars" id="mega-cars">
					<?php
					if ( function_exists( 'simple_car_vig_car_card' ) ) {
						foreach ( $vm_cars as $vm_c ) {
							simple_car_vig_car_card( $vm_c );
						}
					}
					?>
				</div>
			</div>
			<?php // Điện thoại (theo trang mẫu): không có nhóm "Dịch vụ", thay bằng hai mục cấp 1 "Lái thử" và "Trả góp" (.vm-m). ?>
			<div class="vm-has vm-d">
				<button type="button" class="vm-top" aria-expanded="false" aria-controls="mega-svc">Dịch vụ <?php echo function_exists( 'sc_icon' ) ? sc_icon( 'chevron-down' ) : ''; ?></button>
				<div class="vm-mega vm-svc" id="mega-svc">
					<?php foreach ( $vm_svc as $vm_s ) : ?>
						<a class="vm-tile" href="<?php echo esc_url( $vm_s[0] ); ?>">
							<img src="<?php echo esc_url( $vm_img . $vm_s[2] ); ?>" alt="" width="640" height="360" loading="lazy" decoding="async">
							<b><?php echo esc_html( $vm_s[1] ); ?></b><span>Chi tiết</span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
			<a class="vm-m" href="<?php echo esc_url( simple_car_vig_static_url( 'lai-thu' ) ); ?>"<?php echo simple_car_vig_current( 'lai-thu' ); // phpcs:ignore ?>>Lái thử</a>
			<a class="vm-m" href="<?php echo esc_url( simple_car_vig_static_url( 'tra-gop' ) ); ?>"<?php echo simple_car_vig_current( 'tra-gop' ); // phpcs:ignore ?>>Trả góp</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'tin-tuc' ) ); ?>"<?php echo simple_car_vig_current( 'tin-tuc' ); // phpcs:ignore ?>>Tin tức</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'tuyen-dung' ) ); ?>"<?php echo simple_car_vig_current( 'tuyen-dung' ); // phpcs:ignore ?>>Tuyển dụng</a>
			<a href="<?php echo esc_url( simple_car_vig_static_url( 'lien-he' ) ); ?>"<?php echo simple_car_vig_current( 'lien-he' ); // phpcs:ignore ?>>Liên hệ</a>
		</nav>
	</div>
</header>
