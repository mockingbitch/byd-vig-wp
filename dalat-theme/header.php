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

<a class="skip-link" href="#main">Bỏ qua, tới nội dung chính</a>

<header class="site-nav">
	<div class="nav-inner">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<picture>
				<source type="image/webp" srcset="<?php echo simple_car_img( 'byd/vig.webp' ); ?>">
				<img src="<?php echo simple_car_img( 'byd/vig.png' ); ?>" alt="BYD VIG Đà Lạt" width="1920" height="203">
			</picture>
		</a>

		<button class="nav-toggle" aria-label="Mở menu" aria-expanded="false" aria-controls="primary-menu"><?php echo function_exists( 'sc_icon' ) ? sc_icon( 'menu' ) : '&#9776;'; ?></button>

		<nav class="nav-menu" id="primary-menu" aria-label="Điều hướng chính">
			<a href="#gia-ban">Bảng giá</a>
			<a href="#uu-dai">Ưu đãi</a>
			<a href="#bs-loan">Trả góp</a>
			<a href="#lai-thu">Lái thử</a>
			<a href="#ban-do">Showroom</a>
		</nav>
	</div>
</header>
