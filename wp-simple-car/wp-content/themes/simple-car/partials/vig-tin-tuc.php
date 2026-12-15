<?php
/**
 * Trang Tin tức (giao diện VIG), bố cục theo trang mẫu: khối nền tối có tin nổi bật + danh sách bên phải, bên dưới là lưới thẻ.
 *
 * Đà Lạt chưa có bài viết riêng nên các mục ở đây là chương trình ưu đãi đang áp dụng (data/byd-sync.json → deals).
 * Không dùng lại bài viết của đại lý khác. Khi có bài viết, thay mảng $tt_items bằng danh sách bài.
 *
 * @package Simple_Car
 */

$tt_data  = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
$tt_cars  = function_exists( 'simple_car_cars' ) ? simple_car_cars() : array();
$tt_c     = simple_car_vig_contact();
$tt_month = isset( $tt_data['meta']['price_month'] ) ? (string) $tt_data['meta']['price_month'] : '';
$tt_uri   = get_template_directory_uri();
$tt_items = array();
foreach ( ( isset( $tt_data['deals'] ) && is_array( $tt_data['deals'] ) ? $tt_data['deals'] : array() ) as $tt_d ) {
	$unit  = mb_strtolower( isset( $tt_d['unit'] ) ? $tt_d['unit'] : '' );
	$money = 'triệu' === $unit;
	$car   = null;
	foreach ( $tt_cars as $tt_car ) {
		if ( false !== mb_stripos( $tt_d['car'], $tt_car['name'] ) ) {
			$car = $tt_car;
		}
	}
	if ( ! $car ) { // ưu đãi chung cho nhóm xe: lấy ảnh một xe thuần điện
		foreach ( $tt_cars as $tt_car ) {
			if ( 'ev' === $tt_car['group'] && 'dolphin' !== $tt_car['id'] ) {
				$car = $tt_car;
				break;
			}
		}
	}
	$img        = $car && function_exists( 'simple_car_vig_card_img' ) ? simple_car_vig_card_img( $car ) : array();
	$url        = $car && '' !== simple_car_vig_url( $car['id'] ) && false !== mb_stripos( $tt_d['car'], $car['name'] ) ? simple_car_vig_url( $car['id'] ) : home_url( '/#khuyen-mai' );
	$tt_items[] = array(
		'meta'  => $tt_d['car'],
		'title' => $money ? $tt_d['title'] . ' ' . $tt_d['value'] . ' triệu' : $tt_d['title'] . ' · ' . $unit . ' ' . $tt_d['value'],
		'text'  => $tt_d['text'],
		'img'   => $img,
		'url'   => $url,
	);
}
$tt_first = $tt_items ? $tt_items[0] : null;
$tt_img   = function ( $it, $cls ) {
	if ( empty( $it['img'] ) ) {
		return;
	}
	printf( '<span class="%s"><img src="%s" alt="" width="%d" height="%d" loading="lazy" decoding="async"></span>', esc_attr( $cls ), esc_url( $it['img'][0] ), (int) $it['img'][1], (int) $it['img'][2] );
};
?>
<section class="cd-sec cd-cover cd-light" style="background-image:linear-gradient(rgba(0,0,0,.65),rgba(0,0,0,.65)),url(<?php echo esc_url( $tt_uri . '/assets/images/classic/hero-night.webp' ); ?>)">
	<div class="cd-in">
		<div class="cd-row cd-cols-2-1 cd-divided">
			<div class="cd-col">
				<h1 class="cd-h cd-h-up">Tin tức &amp; ưu đãi <?php echo esc_html( $tt_c['name'] ); ?></h1>
				<?php if ( $tt_first ) : ?>
					<article class="tt-lead">
						<?php $tt_img( $tt_first, 'tt-lead-img' ); ?>
						<div class="tt-lead-body">
							<span class="tt-date"><?php echo esc_html( $tt_month ? 'Tháng ' . $tt_month : $tt_first['meta'] ); ?></span>
							<h2><a href="<?php echo esc_url( $tt_first['url'] ); ?>"><?php echo esc_html( $tt_first['title'] ); ?></a></h2>
							<p><?php echo esc_html( $tt_first['meta'] . '. ' . $tt_first['text'] ); ?></p>
							<a class="tt-more" href="<?php echo esc_url( $tt_first['url'] ); ?>" aria-label="<?php echo esc_attr( 'Tìm hiểu thêm: ' . $tt_first['title'] ); ?>"><?php echo sc_icon( 'arrow-right' ); ?> Tìm hiểu thêm</a>
						</div>
					</article>
				<?php else : ?>
					<p>Chưa có tin mới. Vui lòng gọi <?php echo esc_html( $tt_c['hot_disp'] ); ?> để biết chương trình đang áp dụng.</p>
				<?php endif; ?>
			</div>
			<div class="cd-col">
				<ul class="tt-side">
					<?php foreach ( array_slice( $tt_items, 1, 3 ) as $tt_it ) : ?>
						<li>
							<?php $tt_img( $tt_it, 'tt-side-img' ); ?>
							<span class="tt-side-txt">
								<a href="<?php echo esc_url( $tt_it['url'] ); ?>"><?php echo esc_html( $tt_it['title'] ); ?></a>
								<small><?php echo esc_html( $tt_it['meta'] ); ?></small>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</div>
</section>

<section class="cd-sec">
	<div class="cd-in">
		<h2 class="tt-h">Ưu đãi đang áp dụng<?php echo $tt_month ? ' tháng ' . esc_html( $tt_month ) : ''; ?></h2>
		<div class="tt-grid">
			<?php foreach ( $tt_items as $tt_it ) : ?>
				<article class="tt-card">
					<?php $tt_img( $tt_it, 'tt-card-img' ); ?>
					<span class="tt-card-meta"><?php echo esc_html( $tt_it['meta'] ); ?></span>
					<h3><a href="<?php echo esc_url( $tt_it['url'] ); ?>"><?php echo esc_html( $tt_it['title'] ); ?></a></h3>
					<p><?php echo esc_html( $tt_it['text'] ); ?></p>
					<span class="tt-arrow" aria-hidden="true"><?php echo sc_icon( 'arrow-right' ); ?></span>
				</article>
			<?php endforeach; ?>
		</div>
		<?php if ( ! empty( $tt_data['meta']['deal_note'] ) ) : ?>
			<p class="tt-note">* <?php echo esc_html( $tt_data['meta']['deal_note'] ); ?></p>
		<?php endif; ?>
		<p class="tt-cta"><a class="cd-btn" href="<?php echo esc_url( simple_car_vig_static_url( 'lien-he' ) ); ?>">Nhận báo giá &amp; ưu đãi</a></p>
	</div>
</section>
