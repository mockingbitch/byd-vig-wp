<?php
/**
 * Partial: thẻ xe (một schema cho cả 7 xe).
 * Dùng: get_template_part( 'partials/car-card', null, array( 'car' => $car ) );
 *
 * @package Simple_Car
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$car = isset( $args['car'] ) ? $args['car'] : null;
if ( ! $car ) {
	return;
}

$img_base = get_template_directory_uri() . '/assets/images/byd/';
$img_webp = preg_replace( '/\.png$/i', '.webp', $car['img'] );      // bản WebP đầy đủ
$img_sm   = preg_replace( '/\.png$/i', '-400.webp', $car['img'] );  // bản WebP 400w cho mobile
$name     = 'BYD ' . ucwords( strtolower( $car['name'] ) );
$seg      = $car['segment'];

// ĐÚNG 2 dòng thông số cho mọi thẻ (thẳng hàng tên/giá giữa các thẻ; không bịa số):
//   dòng 1 = phân khúc · số chỗ, dòng 2 = tầm vận hành (hoặc mô tả công nghệ của nguồn).
$line1 = array();
if ( $seg ) {
	$line1[] = array( 'zap', $seg );
}
if ( ! empty( $car['seats'] ) ) {
	$line1[] = array( 'users', $car['seats'] . ' chỗ' );
}
$line2 = ! empty( $car['spec_line'] ) ? $car['spec_line'] : '';
?>
<article class="car-card" data-id="<?php echo esc_attr( $car['id'] ); ?>" data-group="<?php echo esc_attr( $car['group'] ); ?>">
	<?php if ( $car['badge'] ) : ?>
		<span class="cc-badge"><?php echo esc_html( $car['badge'] ); ?></span>
	<?php endif; ?>

	<label class="cc-compare">
		<input type="checkbox" class="cc-compare-in" data-cmp="<?php echo esc_attr( $car['id'] ); ?>">
		<span>So sánh<span class="sr-only"> <?php echo esc_html( $name ); ?></span></span>
	</label>

	<div class="cc-media">
		<picture>
			<source type="image/webp"
				srcset="<?php echo esc_url( $img_base . $img_sm ); ?> 400w, <?php echo esc_url( $img_base . $img_webp ); ?> 640w"
				sizes="(max-width: 640px) 42vw, (max-width: 1024px) 44vw, 340px">
			<img src="<?php echo esc_url( $img_base . $car['img'] ); ?>" alt=""
				width="640" height="400" loading="lazy" decoding="async">
		</picture>
	</div>

	<div class="cc-body">
		<h3 class="cc-name">
			<?php // Nút phủ cả thẻ (::after) → bấm đâu trên thẻ cũng mở chi tiết, vẫn tab/Enter được. ?>
			<button type="button" class="cc-open cc-detail" data-car="<?php echo esc_attr( $car['id'] ); ?>" aria-haspopup="dialog">
				<?php echo esc_html( $name ); ?>
			</button>
		</h3>

		<p class="cc-meta">
			<?php foreach ( $line1 as $i => $m ) : ?>
				<?php if ( $i > 0 ) : ?><span class="cc-dot" aria-hidden="true">·</span><?php endif; ?>
				<span class="cc-meta-i"><?php echo sc_icon( $m[0] ); ?><?php echo esc_html( $m[1] ); ?></span>
			<?php endforeach; ?>
		</p>
		<p class="cc-meta cc-meta--2">
			<?php if ( $line2 ) : ?>
				<span class="cc-meta-i"><?php echo sc_icon( 'route' ); ?><?php echo esc_html( $line2 ); ?></span>
			<?php endif; ?>
		</p>

		<p class="cc-price">
			<span class="cc-price-from">từ</span>
			<span class="cc-price-num"><?php echo esc_html( $car['price_label'] ); ?></span>
			<?php if ( $car['list_price'] ) : ?>
				<s class="cc-price-old"><span class="sr-only">Giá niêm yết </span><?php echo esc_html( $car['list_price'] ); ?></s>
			<?php endif; ?>
		</p>

		<p class="cc-down">Trả trước 15% <b><?php echo esc_html( simple_car_down_display( $car ) ); ?></b></p>
	</div>

	<div class="cc-actions">
		<button type="button" class="btn btn-ghost cc-quote" data-car="<?php echo esc_attr( $car['id'] ); ?>">
			Nhận báo giá
		</button>
		<span class="cc-more" aria-hidden="true">Xem chi tiết <?php echo sc_icon( 'chevron-right' ); ?></span>
	</div>
</article>
