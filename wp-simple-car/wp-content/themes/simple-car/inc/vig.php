<?php
/**
 * Giao diện "VIG": dữ liệu trình bày theo bố cục trang hệ thống BYD VIG.
 * Chỉ là lớp hiển thị; giá và thông số vẫn lấy từ data/byd-sync.json.
 *
 * @package Simple_Car
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Câu mô tả ngắn của từng dòng xe (thẻ sản phẩm, danh sách ở hero) và câu ở hero.
 * Xe chưa có câu riêng thì dùng phân khúc + thông số từ nguồn dữ liệu.
 *
 * @param array  $car  Xe đã chuẩn hoá (simple_car_cars()).
 * @param string $kind 'desc' | 'hero'.
 * @return string
 */
function simple_car_vig_line( $car, $kind = 'desc' ) {
	$lines = array(
		'm9'       => array( 'MPV Hybrid cao cấp', 'MPV Hybrid cao cấp, dinh thự di động' ),
		'atto2'    => array( 'Mẫu xe điện đô thị thể thao và thời trang', 'Mẫu xe trẻ trung - năng động' ),
		'sealion6' => array( 'Mẫu Super Hybrid tối ưu chi phí', 'Mẫu DM-i Super Hybrid năng động và tiết kiệm. Thiết kế nội ngoại thất mang âm hưởng đại dương' ),
		'm6'       => array( 'Mẫu MPV dành cho gia đình', 'Mẫu MPV 7 chỗ dành cho gia đình' ),
		'dolphin'  => array( 'Mẫu hatchback linh hoạt và tiện dụng', 'Mẫu hatchback linh hoạt và tiện dụng. Lấy cảm hứng thiết kế từ đại dương' ),
		'seal5'    => array( 'Uy lực thế hệ mới', 'Sedan Super Hybrid DM-i. Uy lực thế hệ mới' ),
		'sealion5' => array( 'Mẫu C-SUV năng động và cảm xúc', 'Mẫu C-SUV Super Hybrid năng động và cảm xúc' ),
	);
	$id = isset( $car['id'] ) ? $car['id'] : '';
	if ( isset( $lines[ $id ] ) ) {
		return $lines[ $id ][ 'hero' === $kind ? 1 : 0 ];
	}
	return implode( ' · ', array_filter( array( isset( $car['segment'] ) ? $car['segment'] : '', isset( $car['spec_line'] ) ? $car['spec_line'] : '' ) ) );
}

/**
 * Giá viết đủ số như trang mẫu: "669.000.000 VNĐ", hoặc mỗi phiên bản một dòng "PREMIUM : 936.000.000 VNĐ".
 *
 * @param array $car Xe đã chuẩn hoá.
 * @return string[]
 */
function simple_car_vig_prices( $car ) {
	$fmt = function ( $trieu ) {
		return number_format( (int) $trieu * 1000000, 0, ',', '.' ) . ' VNĐ';
	};
	$rows = array();
	foreach ( ( isset( $car['versions'] ) && is_array( $car['versions'] ) ? $car['versions'] : array() ) as $v ) {
		if ( preg_match( '/^(.+?)\s+(\d{3,4})$/u', trim( (string) $v ), $m ) ) {
			$rows[] = mb_strtoupper( $m[1] ) . ' : ' . $fmt( $m[2] );
		} else {
			$rows = array();
			break;
		}
	}
	if ( $rows ) {
		return $rows;
	}
	if ( empty( $car['price_from'] ) ) {
		return array();
	}
	if ( ! empty( $car['price_to'] ) ) {
		return array( $fmt( $car['price_from'] ), $fmt( $car['price_to'] ) );
	}
	return array( $fmt( $car['price_from'] ) );
}

/**
 * Thẻ xe kiểu trang mẫu: tên, mô tả, ảnh, giá. Bấm sang trang chi tiết của xe
 * (xe chưa có trang chi tiết thì mở hộp chi tiết như các giao diện khác).
 *
 * @param array  $car Xe đã chuẩn hoá.
 * @param string $cls Class thêm.
 */
function simple_car_vig_car_card( $car, $cls = '' ) {
	if ( empty( $car['img'] ) ) {
		return;
	}
	$name = 'BYD ' . $car['name'];
	$file = function_exists( 'simple_car_vig_card_img' ) ? simple_car_vig_card_img( $car ) : array();
	$img  = $file ? $file[0] : get_template_directory_uri() . '/assets/images/byd/' . preg_replace( '/\.png$/i', '.webp', $car['img'] );
	$w    = $file ? $file[1] : 614;
	$h    = $file ? $file[2] : 320;
	$url  = function_exists( 'simple_car_vig_url' ) ? simple_car_vig_url( $car['id'] ) : '';
	ob_start();
	?>
		<span class="vc-name"><?php echo esc_html( $name ); ?></span>
		<span class="vc-desc"><?php echo esc_html( simple_car_vig_line( $car ) ); ?></span>
		<span class="vc-img"><img src="<?php echo esc_url( $img ); ?>" alt="" width="<?php echo (int) $w; ?>" height="<?php echo (int) $h; ?>" loading="lazy" decoding="async"></span>
		<span class="vc-price"><?php foreach ( simple_car_vig_prices( $car ) as $row ) : ?><span><?php echo esc_html( $row ); ?></span><?php endforeach; ?></span>
	<?php
	$inner = ob_get_clean();
	if ( $url ) {
		printf( '<a class="vig-car %s" href="%s" data-car="%s">%s</a>', esc_attr( $cls ), esc_url( $url ), esc_attr( $car['id'] ), $inner ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		printf( '<button type="button" class="vig-car cc-detail %s" data-car="%s" aria-haspopup="dialog">%s</button>', esc_attr( $cls ), esc_attr( $car['id'] ), $inner ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Ảnh xe dùng cho thẻ sản phẩm (bộ ảnh của trang mẫu, assets/images/vig/cars/<id>.webp).
 *
 * @param array $car Xe đã chuẩn hoá.
 * @return array{0:string,1:int,2:int}|array{} URL, rộng, cao; mảng rỗng nếu xe chưa có ảnh riêng.
 */
function simple_car_vig_card_img( $car ) {
	static $cache = array();
	$id = isset( $car['id'] ) ? sanitize_file_name( $car['id'] ) : '';
	if ( '' === $id ) {
		return array();
	}
	if ( ! isset( $cache[ $id ] ) ) {
		$file         = get_template_directory() . '/assets/images/vig/cars/' . $id . '.webp';
		$size         = is_readable( $file ) ? getimagesize( $file ) : false;
		$cache[ $id ] = $size ? array( get_template_directory_uri() . '/assets/images/vig/cars/' . $id . '.webp', (int) $size[0], (int) $size[1] ) : array();
	}
	return $cache[ $id ];
}
