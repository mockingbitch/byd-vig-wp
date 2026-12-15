<?php
/**
 * BYD data — chuẩn hoá dữ liệu xe về MỘT schema thống nhất + icon set (Lucide).
 *
 * Nguồn: data/byd-sync.json (đọc qua simple_car_byd_data() ở inc/byd-extra.php).
 * Nguyên tắc: KHÔNG bịa số. Trường thiếu trong nguồn → null (template hiển thị "—").
 * Chỉ RECATEGORIZE các field lộn xộn (vd range "DM-i · Plug-in · V2L" không phải km).
 *
 * @package Simple_Car
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Nhãn phân khúc theo group. */
function simple_car_segment_label( $group ) {
	$map = array(
		'ev'  => 'Xe điện',
		'hy'  => 'Super Hybrid',
		'mpv' => 'MPV gia đình',
	);
	return isset( $map[ $group ] ) ? $map[ $group ] : '';
}

/**
 * Danh sách segment cho thanh lọc, kèm số lượng xe.
 *
 * @return array[] [ id, label, count ]
 */
function simple_car_segments() {
	$cars = simple_car_cars();
	$groups = array(
		array( 'id' => 'all', 'label' => 'Tất cả' ),
		array( 'id' => 'ev', 'label' => 'Xe điện' ),
		array( 'id' => 'hy', 'label' => 'Super Hybrid' ),
		array( 'id' => 'mpv', 'label' => 'MPV' ),
	);
	foreach ( $groups as &$g ) {
		if ( 'all' === $g['id'] ) {
			$g['count'] = count( $cars );
		} else {
			$g['count'] = count( array_filter( $cars, function ( $c ) use ( $g ) {
				return $c['group'] === $g['id'];
			} ) );
		}
	}
	unset( $g );
	return array_values( array_filter( $groups, function ( $g ) {
		return 'all' === $g['id'] || $g['count'] > 0;
	} ) );
}

/**
 * Chuẩn hoá toàn bộ xe về schema thống nhất (cache trong request).
 *
 * Schema mỗi xe:
 *   id, name, segment, group, powertrain,
 *   price_from(int, triệu), price_to(int|null), price_label, price_prefix,
 *   list_price(string|null, giá niêm yết để gạch ngang),
 *   range_km(string|null), seats(int|null), down_15(int|null),
 *   versions(string[]), offers(array[] [label,value]), highlight(string|null),
 *   badge(string|null), img, test_drive(bool)
 *
 * @return array[]
 */
function simple_car_cars() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$d    = function_exists( 'simple_car_byd_data' ) ? simple_car_byd_data() : array();
	$raw  = isset( $d['cars'] ) && is_array( $d['cars'] ) ? $d['cars'] : array();
	$out  = array();

	foreach ( $raw as $c ) {
		$group   = isset( $c['group'] ) ? $c['group'] : '';
		$range   = isset( $c['range'] ) ? trim( $c['range'] ) : '';
		$old     = isset( $c['old_label'] ) ? trim( $c['old_label'] ) : '';
		$extras  = isset( $c['extras'] ) && is_array( $c['extras'] ) ? $c['extras'] : array();

		// Số chỗ: tìm "N chỗ" trong range / old_label / highlight (không bịa).
		$seats = null;
		foreach ( array( $range, $old, isset( $c['highlight'] ) ? $c['highlight'] : '' ) as $src ) {
			if ( $src && preg_match( '/(\d+)\s*chỗ/u', $src, $m ) ) {
				$seats = (int) $m[1];
				break;
			}
		}

		// Tầm vận hành: chỉ nhận chuỗi có "km"; bỏ tiền tố "N chỗ · "; loại field không phải range.
		$range_km = null;
		$range_clean = preg_replace( '/^\s*\d+\s*chỗ\s*·\s*/u', '', $range );
		if ( $range_clean && preg_match( '/km/u', $range_clean ) ) {
			$range_km = $range_clean;
		}

		// Giá niêm yết (gạch ngang): chỉ khi old_label là "Niêm yết X".
		$list_price = null;
		if ( $old && preg_match( '/niêm yết\s*(.+)/iu', $old, $m ) ) {
			$list_price = trim( $m[1] );
		}

		// Ưu đãi: highlight + extras.
		$offers = array();
		if ( ! empty( $c['highlight'] ) ) {
			$offers[] = array( 'Ưu đãi', $c['highlight'] );
		}
		foreach ( $extras as $x ) {
			if ( is_array( $x ) && isset( $x[0], $x[1] ) ) {
				$offers[] = array( $x[0], $x[1] );
			}
		}

		$price_min = isset( $c['price_min'] ) ? (int) $c['price_min'] : null;
		$price_max = isset( $c['price_max'] ) ? (int) $c['price_max'] : null;

		$out[] = array(
			'id'          => isset( $c['id'] ) ? $c['id'] : '',
			'name'        => isset( $c['name'] ) ? $c['name'] : '',
			'segment'     => simple_car_segment_label( $group ),
			'group'       => $group,
			'powertrain'  => isset( $c['type'] ) ? $c['type'] : '',
			'price_from'  => $price_min,
			'price_to'    => ( null !== $price_max && $price_max !== $price_min ) ? $price_max : null,
			'price_label' => simple_car_money_label( isset( $c['price_label'] ) ? $c['price_label'] : '' ),
			'price_prefix'=> isset( $c['price_prefix'] ) ? $c['price_prefix'] : '',
			'list_price'  => $list_price,
			'range_km'    => $range_km,
			// Dòng thông số 2 của thẻ: tầm vận hành, nếu nguồn không có km thì dùng mô tả công nghệ của nguồn.
			'spec_line'   => $range_km ? $range_km : ( $range_clean ? $range_clean : null ),
			'seats'       => $seats,
			'down_15'     => isset( $c['down_payment'] ) ? (int) $c['down_payment'] : null,
			'versions'    => isset( $c['versions'] ) && is_array( $c['versions'] ) ? $c['versions'] : array(),
			'offers'      => $offers,
			'highlight'   => ! empty( $c['highlight'] ) ? $c['highlight'] : null,
			'badge'       => ! empty( $c['badge'] ) ? $c['badge'] : null,
			'img'         => isset( $c['img'] ) ? $c['img'] : '',
			'test_drive'  => ! empty( $c['test_drive'] ),
		);
	}
	return $out;
}

/** Một đơn vị tiền trên toàn trang: "526 tr" → "526 triệu" (tỷ giữ nguyên). */
function simple_car_money_label( $label ) {
	return preg_replace( '/(?<=\d)\s*tr\b(?!i)/u', ' triệu', (string) $label );
}

/** Hiển thị "từ X tr" / "X–Y tr" từ price_label (đã có sẵn chuỗi đẹp). */
function simple_car_price_display( $car ) {
	$prefix = isset( $car['price_prefix'] ) && $car['price_prefix'] ? $car['price_prefix'] . ' ' : '';
	return $prefix . ( isset( $car['price_label'] ) ? $car['price_label'] : '' );
}

/** Trả trước 15% dạng "≈ X tr". */
function simple_car_down_display( $car ) {
	if ( empty( $car['down_15'] ) ) {
		return '—';
	}
	return '≈ ' . number_format( $car['down_15'], 0, ',', '.' ) . ' triệu';
}

/* ==========================================================================
   ICON SET — Lucide (một bộ duy nhất, SVG inline, stroke 1.5, currentColor)
   ========================================================================== */
/**
 * Trả về <svg> inline cho icon Lucide theo tên.
 *
 * @param string $name  Tên icon.
 * @param string $extra Class thêm.
 * @return string HTML đã escape an toàn (SVG tĩnh, nội bộ).
 */
function sc_icon( $name, $extra = '' ) {
	$paths = array(
		'phone'        => '<path d="M13.8 16.6a1 1 0 0 0 1.2-.3l.4-.5a2 2 0 0 1 1.6-.8h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.5.4a1 1 0 0 0-.3 1.2 14 14 0 0 0 6.4 6.4"/>',
		'message'      => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
		'facebook'     => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
		'tiktok'       => '<path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/>',
		'music'        => '<circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/><path d="M9 18V5l12-2v13"/>',
		'map-pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
		'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
		'chevron-right'=> '<path d="m9 18 6-6-6-6"/>',
		'arrow-right'  => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'calculator'   => '<rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="8" x2="8" y1="14" y2="14"/><line x1="12" x2="12" y1="14" y2="14"/><line x1="16" x2="16" y1="14" y2="14"/><line x1="8" x2="8" y1="18" y2="18"/><line x1="12" x2="12" y1="18" y2="18"/><line x1="16" x2="16" y1="18" y2="18"/>',
		'car'          => '<path d="M19 17h2l.6-4.4a2 2 0 0 0-.4-1.5L18 7a2 2 0 0 0-1.6-.8H7.6A2 2 0 0 0 6 7l-3.2 4.1a2 2 0 0 0-.4 1.5L3 17h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
		'chevron-up'   => '<path d="m18 15-6-6-6 6"/>',
		'check'        => '<path d="M20 6 9 17l-5-5"/>',
		'zap'          => '<path d="M4 14a1 1 0 0 1-.8-1.6l9.4-10.8a.5.5 0 0 1 .9.4L11 10h8a1 1 0 0 1 .8 1.6l-9.4 10.8a.5.5 0 0 1-.9-.4L13 14z"/>',
		'route'        => '<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>',
		'banknote'     => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
		'users'        => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
		'star'         => '<path d="M11.5 2.6a.5.5 0 0 1 .9 0l2.6 5.3 5.9.9a.5.5 0 0 1 .3.8l-4.3 4.2 1 5.8a.5.5 0 0 1-.7.6L12 17.8l-5.3 2.8a.5.5 0 0 1-.7-.6l1-5.8L2.7 10a.5.5 0 0 1 .3-.8l5.9-.9z"/>',
		'share'        => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" x2="15.4" y1="10.5" y2="6.5"/><line x1="8.6" x2="15.4" y1="13.5" y2="17.5"/>',
		'x'            => '<path d="M18 6 6 18M6 6l12 12"/>',
		'gauge'        => '<path d="m12 14 4-4"/><path d="M3.3 7A10 10 0 1 0 21 12H12V3a10 10 0 0 0-8.7 4"/>',
		'battery'      => '<rect width="16" height="10" x="2" y="7" rx="2"/><line x1="22" x2="22" y1="11" y2="13"/><line x1="6" x2="6" y1="11" y2="13"/><line x1="10" x2="10" y1="11" y2="13"/>',
		'menu'         => '<line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/>',
		'clock'        => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
		'tag'          => '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.8 8.8a2 2 0 0 0 2.8 0l6.8-6.8a2 2 0 0 0 0-2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
		'external'     => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
	);
	$inner = isset( $paths[ $name ] ) ? $paths[ $name ] : '';
	$cls   = trim( 'ic ' . $extra );
	return '<svg class="' . esc_attr( $cls ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}
