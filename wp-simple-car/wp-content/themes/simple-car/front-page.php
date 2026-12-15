<?php
/**
 * Front page — BYD VIG Đà Lạt (render native từ data/byd-sync.json).
 *
 * @package Simple_Car
 */

get_header();

$data   = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
$cars   = function_exists( 'simple_car_cars' ) ? simple_car_cars() : array();
$segs   = function_exists( 'simple_car_segments' ) ? simple_car_segments() : array();
$dealer = isset( $data['dealer'] ) ? $data['dealer'] : array();
$cons   = isset( $data['consultant'] ) ? $data['consultant'] : array();
$loan   = isset( $data['loan'] ) ? $data['loan'] : array();
$meta   = isset( $data['meta'] ) ? $data['meta'] : array();
$deals  = isset( $data['deals'] ) && is_array( $data['deals'] ) ? $data['deals'] : array();
$td     = isset( $data['test_drive'] ) ? $data['test_drive'] : array();

$month        = isset( $meta['price_month'] ) ? $meta['price_month'] : '';
$hotline      = isset( $cons['phone'] ) ? $cons['phone'] : ( isset( $dealer['hotline'] ) ? $dealer['hotline'] : '' );
$hotline_disp = isset( $cons['phone_display'] ) ? $cons['phone_display'] : ( isset( $dealer['hotline_display'] ) ? $dealer['hotline_display'] : '' );
$zalo         = isset( $cons['zalo'] ) ? $cons['zalo'] : '';

$down_min = isset( $loan['down_pct_min'] ) ? (int) $loan['down_pct_min'] : 15;
$terms    = isset( $loan['terms_years'] ) && is_array( $loan['terms_years'] ) ? $loan['terms_years'] : array( 3, 5, 7 );
$max_term = $terms ? max( $terms ) : 7;
$rate     = isset( $loan['rate_pct_year'] ) ? (float) $loan['rate_pct_year'] : 8.5;

$img_dir      = get_template_directory_uri() . '/assets/images/byd/';
$hero_car     = $img_dir . 'car-sealion6.png';
$hero_car_wp  = $img_dir . 'car-sealion6.webp';
$dl_dir       = get_template_directory_uri() . '/assets/images/dalat/';
$month_only   = explode( '/', (string) $month )[0];

// Sự kiện lái thử: hết ngày thì ẩn thẻ sự kiện VÀ hình thức "Tại sự kiện …".
$ev         = isset( $td['event'] ) ? $td['event'] : array();
$show_event = ! empty( $ev['date'] ) && $ev['date'] >= current_time( 'Y-m-d' );
$td_modes   = array();
foreach ( ( isset( $td['modes'] ) && is_array( $td['modes'] ) ? $td['modes'] : array() ) as $m ) {
	if ( ! $show_event && false !== mb_stripos( $m, 'sự kiện' ) ) {
		continue;
	}
	$td_modes[] = $m;
}
// Nhãn hiển thị: "Tại showroom" → "Lái thử tại showroom" (giá trị gửi đi giữ nguyên).
$mode_opts = array();
foreach ( $td_modes as $m ) {
	$mode_opts[ $m ] = 0 === mb_stripos( $m, 'lái thử' ) ? $m : 'Lái thử ' . mb_strtolower( mb_substr( $m, 0, 1 ) ) . mb_substr( $m, 1 );
}
$mode_opts['Tư vấn trả góp'] = 'Tư vấn trả góp';
$mode_opts['Nhận báo giá']   = 'Nhận báo giá';
$mode_home = 'Lái thử tại nhà';
foreach ( $td_modes as $m ) {
	if ( false !== mb_stripos( $m, 'nhà' ) ) {
		$mode_home = $m;
	}
}
$mode_default = $td_modes ? $td_modes[ count( $td_modes ) > 1 && $show_event ? 1 : 0 ] : 'Nhận báo giá';

$lead_state = isset( $_GET['lead'] ) ? sanitize_key( wp_unslash( $_GET['lead'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<main id="main" tabindex="-1">


<!-- ===================== HERO (gọn: chữ trái, xe phải — bảng giá ló lên ngay màn đầu) ===================== -->
<section class="hero" id="gioi-thieu">
	<div class="hero-media" aria-hidden="true"></div>
	<div class="container hero-inner">
		<div class="hero-copy">
			<p class="hero-eyebrow"><?php echo esc_html( isset( $dealer['name'] ) ? $dealer['name'] : 'BYD VIG Đà Lạt' ); ?> · Phố núi Đà Lạt</p>
			<h1 class="hero-title">Bảng giá xe BYD tại Đà Lạt <span>tháng <?php echo esc_html( $month ); ?></span></h1>
			<p class="hero-sub">Trả trước từ <?php echo (int) $down_min; ?>% · Tặng sạc cầm tay + V2L · Lái thử tận nhà</p>
			<div class="hero-cta">
				<a class="btn btn-cta" href="#gia-ban">Xem bảng giá</a>
				<button type="button" class="btn btn-ghost-light" data-quote-mode="<?php echo esc_attr( $mode_home ); ?>"><?php echo sc_icon( 'car' ); ?> Đặt lịch lái thử</button>
			</div>
		</div>
		<?php
		// Sân khấu xe: xe nổi bật (Sealion 6) đứng đầu, các dòng còn lại xếp chồng phía sau và đổi qua lại.
		$hero_cars = $cars;
		usort( $hero_cars, function ( $a, $b ) { return ( 'sealion6' === $b['id'] ) - ( 'sealion6' === $a['id'] ); } );
		$hero_name = function ( $c ) { return 'BYD ' . ucwords( strtolower( $c['name'] ) ); };
		$hero_price = function ( $c ) { return trim( ( ! empty( $c['price_prefix'] ) ? $c['price_prefix'] . ' ' : '' ) . $c['price_label'] ); };
		$hero_first = $hero_cars ? $hero_cars[0] : null;
		$hero_tag   = function ( $c ) { return simple_car_vig_line( $c, 'hero' ); }; // câu mô tả dưới tên xe (chỉ giao diện VIG hiện)
		$vig_dir    = get_template_directory() . '/assets/images/vig/';
		$vig_uri    = get_template_directory_uri() . '/assets/images/vig/';
		?>
		<?php /* Giao diện VIG: mỗi dòng xe một ảnh nền lớn. Xe chưa có ảnh chính hãng thì dùng nền studio + ảnh xe tách nền. */ ?>
		<div class="hero-kv" aria-hidden="true">
			<?php foreach ( $hero_cars as $i => $c ) : if ( empty( $c['img'] ) ) { continue; }
				$kv = 'kv-' . sanitize_file_name( $c['id'] );
				if ( file_exists( $vig_dir . $kv . '.webp' ) ) :
					$src = $vig_uri . $kv . '.webp';
					$set = $vig_uri . $kv . '-900.webp 900w, ' . $src . ' 1920w';
					if ( 0 === $i ) : ?>
						<img class="hero-kv-img is-on" data-id="<?php echo esc_attr( $c['id'] ); ?>" src="<?php echo esc_url( $src ); ?>" srcset="<?php echo esc_attr( $set ); ?>" sizes="100vw" alt="" loading="lazy" decoding="async">
					<?php else : ?>
						<img class="hero-kv-img" data-id="<?php echo esc_attr( $c['id'] ); ?>" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" data-src="<?php echo esc_url( $src ); ?>" data-srcset="<?php echo esc_attr( $set ); ?>" sizes="100vw" alt="" decoding="async">
					<?php endif;
				else : ?>
					<div class="hero-kv-img is-studio<?php echo 0 === $i ? ' is-on' : ''; ?>" data-id="<?php echo esc_attr( $c['id'] ); ?>"><img src="<?php echo esc_url( $img_dir . preg_replace( '/\.png$/i', '.webp', $c['img'] ) ); ?>" alt="" loading="lazy" decoding="async"></div>
				<?php endif;
			endforeach; ?>
		</div>
		<div class="hero-show" id="hero-show" role="group" aria-label="Các dòng xe BYD đang bán">
			<div class="hero-stage">
				<?php foreach ( $hero_cars as $i => $c ) : if ( empty( $c['img'] ) ) { continue; } ?>
					<img class="hero-car<?php echo 0 === $i ? ' is-on' : ''; ?>" data-id="<?php echo esc_attr( $c['id'] ); ?>"
						src="<?php echo esc_url( $img_dir . preg_replace( '/\.png$/i', '.webp', $c['img'] ) ); ?>" alt=""
						width="760" height="440" decoding="async" <?php echo 0 === $i ? 'fetchpriority="high"' : 'fetchpriority="low"'; ?>>
				<?php endforeach; ?>
			</div>
			<?php if ( $hero_first ) : ?>
				<p class="hero-cap">
					<button type="button" class="hero-cap-btn cc-detail" id="hero-cap" data-car="<?php echo esc_attr( $hero_first['id'] ); ?>" aria-haspopup="dialog" data-href="<?php echo esc_url( simple_car_vig_url( $hero_first['id'] ) ); ?>">
						<b class="hero-cap-name"><?php echo esc_html( $hero_name( $hero_first ) ); ?></b>
						<span class="hero-cap-tag"><?php echo esc_html( $hero_tag( $hero_first ) ); ?></span>
						<span class="hero-cap-price"><?php echo esc_html( $hero_price( $hero_first ) ); ?></span>
						<span class="hero-cap-more">Xem chi tiết <?php echo sc_icon( 'chevron-right' ); ?></span>
						<span class="hero-cap-explore">Khám phá ngay <?php echo sc_icon( 'chevron-right' ); ?></span>
					</button>
				</p>
			<?php endif; ?>
			<div class="hero-thumbs" id="hero-thumbs" hidden>
				<div class="hero-thumbs-in">
				<?php foreach ( $hero_cars as $i => $c ) : if ( empty( $c['img'] ) ) { continue; } ?>
					<button type="button" class="hero-thumb<?php echo 0 === $i ? ' is-on' : ''; ?>" data-hero="<?php echo esc_attr( $c['id'] ); ?>"
						aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( 'Xem ' . $hero_name( $c ) ); ?>" data-tag="<?php echo esc_attr( $hero_tag( $c ) ); ?>">
						<img src="<?php echo esc_url( $img_dir . preg_replace( '/\.png$/i', '-400.webp', $c['img'] ) ); ?>" alt="" width="80" height="48" decoding="async">
						<span class="hero-thumb-txt"><b><?php echo esc_html( $hero_name( $c ) ); ?></b><span><?php echo esc_html( simple_car_vig_line( $c ) ); ?></span></span>
					</button>
				<?php endforeach; ?>
				</div>
			</div>
		</div>
	</div>
</section>

<?php
// ===================== GIAO DIỆN VIG: bố cục theo trang hệ thống BYD VIG =====================
// Thứ tự: hero → băng chuyền sản phẩm → giới thiệu showroom → video thương hiệu → băng chuyền ưu đãi.
// Các giao diện khác ẩn những khối này (class vig-only) và dùng các mục phía dưới.
$vig_lat   = defined( 'SIMPLE_CAR_GEO_LAT' ) ? SIMPLE_CAR_GEO_LAT : 11.9460777;
$vig_lng   = defined( 'SIMPLE_CAR_GEO_LNG' ) ? SIMPLE_CAR_GEO_LNG : 108.5020330;
$vig_gmaps = 'https://www.google.com/maps/dir/?api=1&destination=' . $vig_lat . ',' . $vig_lng;
$vig_name  = isset( $dealer['name'] ) ? $dealer['name'] : 'BYD VIG Đà Lạt';
$theme_uri = get_template_directory_uri();
?>
<section class="vig-only vig-products" id="san-pham" aria-labelledby="vig-products-h">
	<div class="vig-wrap"><h2 class="vig-h1" id="vig-products-h">Đại lý <?php echo esc_html( $vig_name ); ?> – Xe điện BYD chính hãng</h2></div>
	<div class="vig-carousel is-center" data-delay="3500" data-label="dòng xe">
		<div class="vc-track">
			<?php
			foreach ( $cars as $car ) {
				simple_car_vig_car_card( $car );
			}
			?>
		</div>
	</div>
</section>

<section class="vig-only vig-split is-tint" id="ve-showroom">
	<div class="vs-media">
		<picture>
			<source type="image/webp" srcset="<?php echo esc_url( $dl_dir . 'footer-ga-dalat.webp' ); ?>">
			<img src="<?php echo esc_url( $dl_dir . 'footer-ga-dalat.jpg' ); ?>" alt="Ga Đà Lạt" width="1600" height="1200" loading="lazy" decoding="async">
		</picture>
	</div>
	<div class="vs-txt">
		<p><b><?php echo esc_html( $vig_name ); ?></b> là showroom BYD tại phố núi, địa chỉ <?php echo esc_html( isset( $dealer['address'] ) ? $dealer['address'] : '' ); ?>. Tại đây bạn có thể xem xe trực tiếp, lái thử tại showroom hoặc ngay tại nhà, nhận báo giá lăn bánh theo từng tháng và được tư vấn trả góp với mức trả trước từ <?php echo (int) $down_min; ?>%.</p>
		<a class="vig-btn" href="<?php echo esc_url( $vig_gmaps ); ?>" target="_blank" rel="noopener">Chỉ đường tới showroom</a>
	</div>
</section>

<section class="vig-only vig-split is-rev" aria-labelledby="vig-green-h">
	<div class="vs-media">
		<video class="vig-video" muted loop playsinline preload="none" tabindex="-1" aria-hidden="true"
			poster="<?php echo esc_url( $theme_uri . '/assets/images/vig/video-poster.webp' ); ?>"
			data-src="<?php echo esc_url( $theme_uri . '/assets/video/tech-green-future.mp4' ); ?>"></video>
		<button type="button" class="vig-video-btn" aria-label="Phát video"><?php echo sc_icon( 'chevron-right' ); ?></button>
	</div>
	<div class="vs-txt">
		<h2 id="vig-green-h">Chung tay làm mát Trái Đất thêm 1°C</h2>
		<p>BYD đang nghiên cứu điện hóa các phương tiện giao thông công cộng để giảm phát thải khí nhà kính toàn cầu với mục tiêu “Chung tay làm mát Trái Đất thêm 1°C”.</p>
		<button type="button" class="vig-btn" data-quote-mode="<?php echo esc_attr( $mode_home ); ?>">Đăng ký lái thử</button>
	</div>
</section>

<section class="vig-only vig-news" id="khuyen-mai" aria-labelledby="vig-news-h">
	<div class="vig-wrap">
		<div class="vn-head">
			<h2 id="vig-news-h">Ưu đãi tháng <?php echo esc_html( $month_only ); ?></h2>
			<button type="button" class="vig-btn" data-quote-mode="Nhận báo giá">Nhận báo giá lăn bánh</button>
		</div>
		<div class="vig-carousel" data-delay="4500" data-label="ưu đãi">
			<div class="vc-track">
				<?php
				foreach ( $deals as $d ) :
					$unit     = mb_strtolower( isset( $d['unit'] ) ? $d['unit'] : '' );
					$is_money = 'triệu' === $unit;
					$deal_car = '';
					$deal_img = '';
					foreach ( $cars as $c ) {
						if ( false !== mb_stripos( $d['car'], $c['name'] ) ) {
							$deal_car = $c['id'];
							$deal_img = $c['img'];
						}
					}
					if ( ! $deal_img ) { // ưu đãi chung cho nhóm xe: lấy ảnh một xe thuần điện
						foreach ( $cars as $c ) {
							if ( 'ev' === $c['group'] && 'dolphin' !== $c['id'] ) {
								$deal_img = $c['img'];
								break;
							}
						}
					}
					$deal_sum   = $d['title'] . ( $is_money ? ' ' . $d['value'] . ' triệu' : '' ) . ' (' . $d['car'] . ')';
					$deal_title = $is_money ? $d['title'] . ' ' . $d['value'] . ' triệu' : $d['title'] . ' · ' . $unit . ' ' . $d['value'];
					?>
					<button type="button" class="vn-card deal-cta" data-car="<?php echo esc_attr( $deal_car ); ?>" data-deal="<?php echo esc_attr( $deal_sum ); ?>" data-quote-mode="Nhận báo giá">
						<span class="vn-img"><?php if ( $deal_img ) : ?><img src="<?php echo esc_url( $img_dir . preg_replace( '/\.png$/i', '.webp', $deal_img ) ); ?>" alt="" width="614" height="320" loading="lazy" decoding="async"><?php endif; ?></span>
						<span class="vn-meta"><?php echo esc_html( $d['car'] ); ?></span>
						<span class="vn-title"><?php echo esc_html( $deal_title ); ?></span>
						<span class="vn-text"><?php echo esc_html( $d['text'] ); ?></span>
						<span class="vn-go">Nhận ưu đãi <?php echo sc_icon( 'arrow-right' ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
		<?php if ( ! empty( $meta['deal_note'] ) ) : ?>
			<p class="sec-note">* <?php echo esc_html( $meta['deal_note'] ); ?></p>
		<?php endif; ?>
	</div>
</section>

<!-- ===================== DẢI 3 SỐ ===================== -->
<div class="trust-strip vig-hide" role="list" aria-label="Cam kết">
	<div class="container trust-inner">
		<div class="trust-i" role="listitem"><?php echo sc_icon( 'banknote' ); ?><span><b>Trả trước <?php echo (int) $down_min; ?>%</b> tối thiểu</span></div>
		<div class="trust-i" role="listitem"><?php echo sc_icon( 'calculator' ); ?><span><b>Trả góp <?php echo (int) ( $max_term * 12 ); ?> tháng</b></span></div>
		<div class="trust-i" role="listitem"><?php echo sc_icon( 'car' ); ?><span><b>Lái thử tận nhà</b></span></div>
	</div>
</div>

<!-- ===================== BẢNG GIÁ ===================== -->
<section class="section section--first vig-hide" id="gia-ban">
	<div class="container">
		<h2 class="sec-title sec-title--sm">Chọn xe theo phân khúc</h2>

		<div class="filter-wrap">
			<div class="filter-pills" role="group" aria-label="Lọc theo phân khúc">
				<?php foreach ( $segs as $i => $g ) : ?>
					<button type="button" class="pill<?php echo 0 === $i ? ' is-active' : ''; ?>"
						aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>" data-filter="<?php echo esc_attr( $g['id'] ); ?>">
						<?php echo esc_html( $g['label'] ); ?> <span class="pill-n"><?php echo (int) $g['count']; ?><span class="sr-only"> xe</span></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="car-grid" id="car-grid">
			<?php foreach ( $cars as $car ) : ?>
				<?php get_template_part( 'partials/car-card', null, array( 'car' => $car ) ); ?>
			<?php endforeach; ?>
		</div>
		<?php if ( ! empty( $meta['price_note'] ) ) : ?>
			<p class="sec-note">* <?php echo esc_html( $meta['price_note'] ); ?> Cập nhật <?php echo esc_html( isset( $meta['synced_at'] ) ? gmdate( 'd/m/Y', strtotime( $meta['synced_at'] ) ) : '' ); ?>.</p>
		<?php endif; ?>
	</div>
</section>

<!-- ===================== ƯU ĐÃI ===================== -->
<section class="section section--alt vig-hide" id="uu-dai">
	<div class="container">
		<h2 class="sec-title">Ưu đãi tháng <?php echo esc_html( $month_only ); ?></h2>
		<p class="sec-lead">Ưu đãi cuối năm tại <?php echo esc_html( isset( $dealer['name'] ) ? $dealer['name'] : '' ); ?>. Chọn một ưu đãi, form đăng ký sẽ ghi sẵn cho bạn.</p>
		<div class="deal-grid">
			<?php
			foreach ( array_slice( $deals, 0, 4 ) as $d ) :
				$feat     = ! empty( $d['featured'] );
				$unit     = mb_strtolower( isset( $d['unit'] ) ? $d['unit'] : '' );
				$is_money = 'triệu' === $unit;
				// Xe của ưu đãi: khớp tên xe trong nhãn (vd "DOLPHIN · …" → dolphin).
				$deal_car = '';
				foreach ( $cars as $c ) {
					if ( false !== mb_stripos( $d['car'], $c['name'] ) ) {
						$deal_car = $c['id'];
					}
				}
				$deal_sum = $d['title'] . ( $is_money ? ' ' . $d['value'] . ' triệu' : '' ) . ' (' . $d['car'] . ')';
				$deal_btn = $is_money ? 'Giữ ưu đãi ' . $d['value'] . ' triệu' : 'Nhận ưu đãi này';
				?>
				<div class="deal-card<?php echo $feat ? ' is-featured' : ''; ?>">
					<p class="deal-car"><?php if ( $feat ) : ?><span class="deal-badge">Nổi bật</span><?php endif; ?><?php echo esc_html( $d['car'] ); ?></p>
					<h3 class="deal-title"><?php echo esc_html( $d['title'] ); ?></h3>
					<p class="deal-amount">
						<?php if ( $is_money ) : ?>
							<b><?php echo esc_html( $d['value'] ); ?></b> <span><?php echo esc_html( $unit ); ?></span>
						<?php else : ?>
							<span><?php echo esc_html( $unit ); ?></span> <b><?php echo esc_html( $d['value'] ); ?></b>
						<?php endif; ?>
					</p>
					<p class="deal-text"><?php echo esc_html( $d['text'] ); ?></p>
					<button type="button" class="btn <?php echo $feat ? 'btn-cta' : 'btn-ghost'; ?> deal-cta"
						data-car="<?php echo esc_attr( $deal_car ); ?>" data-deal="<?php echo esc_attr( $deal_sum ); ?>" data-quote-mode="Nhận báo giá">
						<?php echo esc_html( $deal_btn ); ?>
					</button>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( ! empty( $meta['deal_note'] ) ) : ?>
			<p class="sec-note">* <?php echo esc_html( $meta['deal_note'] ); ?></p>
		<?php endif; ?>
	</div>
</section>

<!-- ===================== DỰ TÍNH TRẢ GÓP ===================== -->
<section class="section" id="bs-loan">
	<div class="container">
		<h2 class="sec-title">Dự tính trả góp</h2>
		<p class="sec-lead">Số liệu minh họa theo phương pháp dư nợ gốc + lãi (annuity). Tư vấn viên báo con số chính xác.</p>

		<div class="loan">
			<div class="loan-form">
				<label class="loan-label" for="loan-car">Xe đang chọn</label>
				<select class="loan-select" id="loan-car">
					<?php foreach ( $cars as $car ) : ?>
						<option value="<?php echo esc_attr( $car['id'] ); ?>" data-price="<?php echo (int) $car['price_from']; ?>"
							data-img="<?php echo esc_attr( $car['img'] ); ?>" data-name="<?php echo esc_attr( ucwords( strtolower( $car['name'] ) ) ); ?>"
							<?php selected( isset( $loan['default_car'] ) ? $loan['default_car'] : '', $car['id'] ); ?>>
							BYD <?php echo esc_html( ucwords( strtolower( $car['name'] ) ) ); ?> · <?php echo esc_html( $car['price_label'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<label class="loan-label" for="loan-down">Trả trước: <b id="loan-down-lbl"></b></label>
				<input type="range" class="loan-range" id="loan-down"
					min="<?php echo (int) $down_min; ?>" max="<?php echo (int) ( isset( $loan['down_pct_max'] ) ? $loan['down_pct_max'] : 60 ); ?>" step="5"
					value="<?php echo (int) ( isset( $loan['down_pct'] ) ? $loan['down_pct'] : 20 ); ?>"
					aria-label="Tỉ lệ trả trước">

				<span class="loan-label" id="loan-term-lbl">Thời gian vay</span>
				<div class="loan-terms" role="radiogroup" aria-labelledby="loan-term-lbl">
					<?php foreach ( $terms as $y ) : ?>
						<button type="button" class="seg-btn" role="radio" aria-checked="false" data-term="<?php echo (int) $y; ?>"><?php echo (int) $y; ?> năm</button>
					<?php endforeach; ?>
				</div>

				<p class="loan-rate">Lãi suất (minh họa): <b><?php echo esc_html( str_replace( '.', ',', (string) $rate ) ); ?> %/năm</b></p>
			</div>

			<div class="loan-out">
				<img class="loan-car-img" id="loan-car-img" src="<?php echo esc_url( $hero_car_wp ); ?>" alt="" width="320" height="180" loading="lazy" decoding="async">
				<p class="loan-k">Trả hàng tháng dự kiến</p>
				<p class="sr-only" id="loan-live" aria-live="polite"></p>
				<p class="loan-big">≈ <span id="loan-monthly">0</span> <small>triệu</small></p>
				<p class="loan-sub" id="loan-sub"></p>
				<div class="loan-bar"><i id="loan-bar-i"></i></div>
				<div class="loan-split">
					<div><span>Trả trước</span><b id="loan-down-amt">—</b></div>
					<div><span>Vay</span><b id="loan-amt">—</b></div>
				</div>
				<button type="button" class="btn btn-cta btn-block" id="loan-quote" data-quote-mode="Tư vấn trả góp">Nhận tư vấn trả góp</button>
			</div>
		</div>
		<?php if ( ! empty( $meta['loan_note'] ) ) : ?>
			<p class="sec-note">* <?php echo esc_html( $meta['loan_note'] ); ?></p>
		<?php endif; ?>
	</div>
</section>

<!-- ===================== LÁI THỬ + FORM (gộp một) ===================== -->
<section class="section section--alt" id="lai-thu">
	<div class="container drive">
		<div class="drive-info">
			<picture>
				<source type="image/webp" srcset="<?php echo esc_url( $dl_dir . 'laithu-duong-deo.webp' ); ?>">
				<img class="drive-photo" src="<?php echo esc_url( $dl_dir . 'laithu-duong-deo.jpg' ); ?>" alt="Đường đèo xuyên rừng thông Đà Lạt" width="1600" height="1067" loading="lazy" decoding="async">
			</picture>
			<div class="drive-text">
				<h2 class="sec-title">Đặt lịch lái thử</h2>
				<p class="drive-lead">Lái thử tại showroom hoặc tận nhà. Tư vấn viên <?php echo esc_html( isset( $cons['name'] ) ? $cons['name'] : '' ); ?> đặt lịch theo khung giờ của bạn.</p>
				<?php if ( $show_event ) : ?>
					<div class="event-card" data-event-end="<?php echo esc_attr( $ev['date'] . 'T' . ( isset( $ev['end'] ) ? $ev['end'] : '23:59' ) . ':00+07:00' ); ?>">
						<div class="event-head">
							<?php echo sc_icon( 'clock' ); ?>
							<div>
								<b>Sự kiện lái thử <?php echo esc_html( isset( $ev['label'] ) ? $ev['label'] : '' ); ?></b>
								<span><?php echo esc_html( ( isset( $ev['weekday'] ) ? $ev['weekday'] . ' · ' : '' ) . ( isset( $ev['time_label'] ) ? $ev['time_label'] : '' ) ); ?> · <?php echo esc_html( isset( $ev['venue'] ) ? $ev['venue'] : '' ); ?></span>
							</div>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<div class="lead-card" id="form">
			<h3 class="lead-title">Đăng ký lái thử / báo giá</h3>

			<div class="form-status" aria-live="polite">
				<?php if ( 'ok' === $lead_state ) : ?>
					<div class="form-note ok">Cảm ơn bạn! Thông tin đã được gửi, chúng tôi sẽ liên hệ sớm.</div>
				<?php elseif ( 'err' === $lead_state ) : ?>
					<div class="form-note err">Số điện thoại chưa hợp lệ (10 số, bắt đầu 03/05/07/08/09). Vui lòng thử lại.</div>
				<?php endif; ?>
			</div>

			<form class="contact-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" novalidate>
				<input type="hidden" name="action" value="simple_car_lead">
				<input type="hidden" name="_wp_http_referer" value="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="sc_deal" id="sc_deal" value="">
				<?php wp_nonce_field( 'simple_car_lead', 'simple_car_lead_nonce' ); ?>

				<fieldset class="field mode-field">
					<legend>Bạn muốn</legend>
					<div class="mode-opts">
						<?php foreach ( $mode_opts as $val => $lbl ) : ?>
							<label class="mode-opt">
								<input type="radio" name="sc_mode" value="<?php echo esc_attr( $val ); ?>" <?php checked( $val, $mode_default ); ?>>
								<span><?php echo esc_html( $lbl ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>

				<p class="deal-pick" id="deal-pick" hidden>
					<?php echo sc_icon( 'tag' ); ?> <span>Ưu đãi đã chọn: <b id="deal-pick-txt"></b></span>
					<button type="button" id="deal-pick-x" aria-label="Bỏ ưu đãi đã chọn"><?php echo sc_icon( 'x' ); ?></button>
				</p>

				<div class="field-row">
					<div class="field">
						<label for="sc_name">Họ tên</label>
						<input type="text" id="sc_name" name="sc_name" autocomplete="name" placeholder="Nguyễn Văn A">
					</div>
					<div class="field">
						<label for="sc_phone">Số điện thoại <span class="req" aria-hidden="true">*</span></label>
						<input type="tel" id="sc_phone" name="sc_phone" aria-required="true" inputmode="tel" autocomplete="tel"
							maxlength="10" placeholder="Ví dụ: 0912345678"
							aria-describedby="sc_phone_hint">
						<span class="field-hint" id="sc_phone_hint" aria-live="polite">Gồm 10 số, bắt đầu 03/05/07/08/09.</span>
					</div>
				</div>
				<div class="field">
					<label for="sc_car">Xe quan tâm</label>
					<select id="sc_car" name="sc_car">
						<option value="">— Chưa chọn —</option>
						<?php foreach ( $cars as $c ) : ?>
							<option value="<?php echo esc_attr( ucwords( strtolower( $c['name'] ) ) ); ?>" data-id="<?php echo esc_attr( $c['id'] ); ?>">BYD <?php echo esc_html( ucwords( strtolower( $c['name'] ) ) ); ?> · <?php echo esc_html( $c['price_label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="field">
					<label for="sc_message">Ghi chú <span class="opt">(không bắt buộc)</span></label>
					<textarea id="sc_message" name="sc_message" rows="2" placeholder="Thời gian muốn lái thử, nhu cầu của bạn…"></textarea>
				</div>
				<button type="submit" class="btn btn-cta btn-block">Gửi đăng ký</button>
			</form>
		</div>
	</div>
</section>

<!-- ===================== TƯ VẤN VIÊN + BẢN ĐỒ ===================== -->
<?php
$bx_lat   = defined( 'SIMPLE_CAR_GEO_LAT' ) ? SIMPLE_CAR_GEO_LAT : 11.9460777;
$bx_lng   = defined( 'SIMPLE_CAR_GEO_LNG' ) ? SIMPLE_CAR_GEO_LNG : 108.5020330;
// Google Maps nhúng (OpenStreetMap bị chặn/đứt kết nối ở một số mạng VN → trước đây hiện lỗi).
$bx_embed = 'https://www.google.com/maps?q=' . $bx_lat . ',' . $bx_lng . '&z=15&hl=vi&output=embed';
$bx_gmaps = 'https://www.google.com/maps/dir/?api=1&destination=' . $bx_lat . ',' . $bx_lng;
$bx_fb    = '';
if ( isset( $dealer['social'] ) && is_array( $dealer['social'] ) ) {
	foreach ( $dealer['social'] as $bx_s ) {
		if ( isset( $bx_s['name'] ) && 'Facebook' === $bx_s['name'] ) {
			$bx_fb = $bx_s['url'];
		}
	}
}
?>
<section class="section" id="ban-do">
	<div class="container">
		<h2 class="sec-title">Tư vấn &amp; đường tới showroom</h2>
		<div class="contact-grid">
			<div class="sale-card">
				<?php
				$cons_photo = isset( $cons['photo'] ) ? $cons['photo'] : 'sale-nhung.jpg';
				$cons_webp  = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $cons_photo );
				?>
				<picture>
					<source type="image/webp" srcset="<?php echo esc_url( $img_dir . $cons_webp ); ?>">
					<img class="sale-photo" src="<?php echo esc_url( $img_dir . $cons_photo ); ?>" alt="<?php echo esc_attr( isset( $cons['name'] ) ? $cons['name'] : 'Tư vấn viên' ); ?>" width="96" height="96" loading="lazy" decoding="async">
				</picture>
				<div>
					<p class="sale-name"><?php echo esc_html( isset( $cons['name'] ) ? $cons['name'] : 'Tư vấn viên' ); ?></p>
					<p class="sale-role">Tư vấn bán hàng · <?php echo esc_html( isset( $dealer['name'] ) ? $dealer['name'] : '' ); ?></p>
					<div class="sale-links">
						<a class="btn btn-ghost btn-sm" href="tel:<?php echo esc_attr( $hotline ); ?>"><?php echo sc_icon( 'phone' ); ?> Gọi <?php echo esc_html( $hotline_disp ); ?></a>
						<?php if ( $zalo ) : ?>
							<a class="btn btn-ghost btn-sm" href="<?php echo esc_url( $zalo ); ?>" target="_blank" rel="noopener"><?php echo sc_icon( 'message' ); ?> Zalo</a>
						<?php endif; ?>
						<?php if ( $bx_fb ) : ?>
							<a class="btn btn-ghost btn-sm" href="<?php echo esc_url( $bx_fb ); ?>" target="_blank" rel="noopener"><?php echo sc_icon( 'facebook' ); ?> Facebook</a>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<div class="map-card" data-embed="<?php echo esc_url( $bx_embed ); ?>">
				<?php // Mặc định là ảnh tĩnh + địa chỉ + nút chỉ đường; bản đồ nhúng chỉ nạp khi khách bấm (lỗi thì giữ nguyên ảnh). ?>
				<div class="map-static">
					<picture>
						<source type="image/webp" srcset="<?php echo esc_url( $dl_dir . 'features-langbiang.webp' ); ?>">
						<img src="<?php echo esc_url( $dl_dir . 'features-langbiang.jpg' ); ?>" alt="Núi Langbiang trong sương, Đà Lạt" width="1600" height="1067" loading="lazy" decoding="async">
					</picture>
					<div class="map-static-body">
						<p class="map-static-k"><?php echo sc_icon( 'map-pin' ); ?> Showroom <?php echo esc_html( isset( $dealer['name'] ) ? $dealer['name'] : '' ); ?></p>
						<p class="map-static-addr"><?php echo esc_html( isset( $dealer['address'] ) ? $dealer['address'] : '' ); ?></p>
						<div class="map-static-cta">
							<a class="btn btn-cta btn-sm" href="<?php echo esc_url( $bx_gmaps ); ?>" target="_blank" rel="noopener"><?php echo sc_icon( 'route' ); ?> Chỉ đường</a>
							<button type="button" class="btn btn-ghost-light btn-sm map-load">Xem bản đồ</button>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

</main>

<?php
get_footer();
