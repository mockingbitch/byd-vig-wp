<?php
/**
 * Skin "Đà Lạt" + nút chuyển giao diện (giữ song song theme cũ "Cổ điển").
 *
 * - CSS skin (dalat.css) luôn được nạp nhưng chỉ ăn khi <body> có class theme-dalat.
 * - Lựa chọn giao diện lưu ở localStorage['byd-skin'] = 'vig' | 'dalat' | 'classic'.
 * - 'vig' = giao diện theo mẫu hệ thống BYD VIG (client yêu cầu): <body> mang CẢ theme-dalat lẫn theme-vig,
 *   vì nó là lớp phủ lên bộ token sáng của Đà Lạt.
 * - Script inline ở đầu <body> áp class sớm → không chớp giao diện.
 *
 * Đổi giao diện mặc định cho khách mới: sửa hằng số dưới ('dalat' hoặc 'classic').
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SIMPLE_CAR_DEFAULT_SKIN' ) ) {
	define( 'SIMPLE_CAR_DEFAULT_SKIN', 'vig' ); // 'vig' = mẫu BYD VIG (mặc định), 'dalat' = Đà Lạt, 'classic' = theme cũ
}

/* Nút đổi giao diện (VIG / Đà Lạt / Cổ điển): đang TẠM TẮT, site chỉ chạy giao diện VIG
   (bỏ qua lựa chọn đã lưu trong trình duyệt). Muốn bật lại: đổi false thành true ở dòng dưới,
   hoặc define( 'SIMPLE_CAR_SKIN_SWITCH', true ); trong wp-config.php. */
if ( ! defined( 'SIMPLE_CAR_SKIN_SWITCH' ) ) {
	define( 'SIMPLE_CAR_SKIN_SWITCH', false );
}

/* Không có nút đổi → skin cố định theo SIMPLE_CAR_DEFAULT_SKIN, in thẳng vào <body class>. */
add_filter(
	'body_class',
	function ( $classes ) {
		if ( ! SIMPLE_CAR_SKIN_SWITCH && 'classic' !== SIMPLE_CAR_DEFAULT_SKIN ) {
			$classes[] = 'theme-dalat';
			if ( 'vig' === SIMPLE_CAR_DEFAULT_SKIN ) {
				$classes[] = 'theme-vig';
			}
		}
		return $classes;
	}
);

/**
 * Áp class skin sớm nhất có thể (ngay sau thẻ <body> mở) để tránh chớp giao diện.
 * Nút chuyển giao diện + CSS/JS do inc/byd-app.php đảm nhiệm (build native).
 */
add_action(
	'wp_body_open',
	function () {
		if ( function_exists( 'simple_car_vig_page' ) && '' !== simple_car_vig_page() ) {
			// Trang chi tiết xe thuộc giao diện VIG: luôn áp VIG, không theo lựa chọn đã lưu.
			echo "<script>document.body.classList.add('theme-dalat','theme-vig');</script>\n";
			return;
		}
		if ( ! SIMPLE_CAR_SKIN_SWITCH ) {
			return;
		}
		$default = SIMPLE_CAR_DEFAULT_SKIN;
		?>
<script>(function(){var d=<?php echo wp_json_encode( $default ); ?>,t=d;try{var s=localStorage.getItem('byd-skin');if(s==='vig'||s==='dalat'||s==='classic')t=s;}catch(e){}var c=document.body.classList;if(t!=='classic')c.add('theme-dalat');if(t==='vig')c.add('theme-vig');})();</script>
		<?php
	},
	1
);

/**
 * Preload tài nguyên quan trọng cho LCP/FOIT ở trang chủ:
 * - preload woff2 tự host cho chữ above-fold (H1 Playfair + body Be Vietnam Pro);
 *   mỗi file đã gộp latin+latin-ext+vietnamese nên 1 request là đủ — giảm FOIT, không
 *   phụ thuộc bên thứ ba;
 * - preload ảnh hero (WebP) + ảnh xe hero (LCP foreground).
 */
add_action(
	'wp_head',
	function () {
		if ( ! is_front_page() || ( function_exists( 'simple_car_vig_page' ) && '' !== simple_car_vig_page() ) ) {
			return;
		}
		$uri = get_template_directory_uri();

		// Font quan trọng nhất cho khung hình đầu: H1/H2 (Playfair, 1 file variable 600–800)
		// + chữ thân (Be Vietnam Pro 400). Font preload BẮT BUỘC có crossorigin (tải ở chế độ CORS).
		$fonts = 'vig' === SIMPLE_CAR_DEFAULT_SKIN
			? array( 'montserrat-vi.woff2', 'montserrat-latin.woff2' )
			: array( 'playfair.woff2', 'bvp-400.woff2' );
		foreach ( $fonts as $f ) {
			printf(
				'<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin>' . "\n",
				esc_url( "$uri/assets/fonts/$f" )
			);
		}

		// Ảnh nền hero theo skin mặc định (bản WebP, nền có image-set fallback JPG).
		$hero_bg = 'vig' === SIMPLE_CAR_DEFAULT_SKIN
			? "$uri/assets/images/vig/kv-sealion6.webp"
			: ( 'dalat' === SIMPLE_CAR_DEFAULT_SKIN
				? "$uri/assets/images/dalat/hero-bien-may.webp"
				: "$uri/assets/images/classic/hero-night.webp" );
		printf(
			'<link rel="preload" as="image" href="%s" type="image/webp">' . "\n",
			esc_url( $hero_bg )
		);
		if ( 'vig' === SIMPLE_CAR_DEFAULT_SKIN ) {
			return; // giao diện VIG không dùng ảnh xe tách nền ở hero
		}
		// Ảnh xe hero (foreground LCP, fetchpriority high).
		printf(
			'<link rel="preload" as="image" href="%s" type="image/webp" fetchpriority="high">' . "\n",
			esc_url( "$uri/assets/images/byd/car-sealion6.webp" )
		);
	},
	1
);
