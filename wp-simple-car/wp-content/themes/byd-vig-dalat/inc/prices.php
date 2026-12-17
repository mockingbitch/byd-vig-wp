<?php
/**
 * Giá xe.
 *
 * Các trang trong pages/ ghi sẵn giá gốc. Khi giá được đổi ở wp-admin > Sản phẩm, mọi con số
 * suy ra từ giá (lăn bánh, trả góp, "756 triệu"...) được tính lại từ cùng một công thức: tính một
 * lần với giá gốc để biết cần tìm chuỗi nào, một lần với giá mới để biết thay bằng gì.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Biển số + đăng kiểm + đường bộ 12 tháng. Biển số theo Thông tư 155/2025/TT-BTC: Lâm Đồng khu vực II, TP.HCM khu vực I.
const BYD_DL_PHI_LAM_DONG = 140000 + 340000 + 1560000;
const BYD_DL_PHI_HCM      = 14000000 + 340000 + 1560000;
const BYD_DL_LAI_THANG = 0.08 / 12; // Bảng trả góp trên trang: 8%/năm, 7 năm, dư nợ giảm dần.

/**
 * Trang => thông tin xe. 'gia' là giá gốc đang ghi trong pages/.
 * 'truoc_ba' và 'tnds' chỉ có ở những xe mà trang chi tiết có bảng lăn bánh.
 * 'niem_yet': giá niêm yết dùng để tính trước bạ khi xe đang bán theo giá ưu đãi.
 */
function byd_dl_cars() {
	return array(
		'byd-dolphin'   => array( 'ten' => 'BYD Dolphin', 'truoc_ba' => 0, 'tnds' => 437000, 'ban' => array( 'a' => array( '', 499000000 ) ) ),
		'byd-atto-2'    => array( 'ten' => 'BYD Atto 2', 'truoc_ba' => 0, 'tnds' => 480700, 'ban' => array( 'a' => array( '', 669000000 ) ) ),
		'byd-m6'        => array( 'ten' => 'BYD M6', 'truoc_ba' => 0, 'tnds' => 794000, 'ban' => array( 'a' => array( '', 756000000 ) ) ),
		'seal-5'        => array( 'ten' => 'BYD Seal 5', 'truoc_ba' => 0.1, 'tnds' => 480700, 'ban' => array( 'a' => array( '', 696000000 ) ) ),
		'byd-sealion-5' => array(
			'ten'      => 'BYD Sealion 5',
			'truoc_ba' => 0.1,
			'tnds'     => 437000,
			'ban'      => array( 'a' => array( 'Essential', 659000000, 739000000 ), 'b' => array( 'Premium', 709000000, 789000000 ) ),
		),
		'byd-sealion-6' => array( 'ten' => 'BYD Sealion 6', 'truoc_ba' => 0.1, 'tnds' => 480700, 'ban' => array( 'a' => array( 'Dynamic', 839000000 ), 'b' => array( 'Premium', 936000000 ) ) ),
		'byd-m9'        => array( 'ten' => 'BYD M9', 'truoc_ba' => 0.1, 'tnds' => 794000, 'ban' => array( 'a' => array( 'Advanced', 1999000000 ), 'b' => array( 'Premium', 2388000000 ) ) ),
		'byd-seal'      => array( 'ten' => 'BYD Seal', 'ban' => array( 'a' => array( 'Advanced', 1119000000 ), 'b' => array( 'Performance', 1359000000 ) ) ),
		'byd-han'       => array( 'ten' => 'BYD Han', 'ban' => array( 'a' => array( '', 1489000000 ) ) ),
		'byd-sealion-8' => array( 'ten' => 'BYD Sealion 8', 'ban' => array( 'a' => array( '', 1569000000 ) ) ),
	);
}

/** Giá hiện hành của một xe: array( 'a' => array( giá, niêm yết ) ). */
function byd_dl_car_prices( $slug, $goc = false ) {
	$luu = $goc ? array() : ( byd_dl_saved()['gia'][ $slug ] ?? array() );
	$out = array();
	foreach ( byd_dl_cars()[ $slug ]['ban'] as $k => $b ) {
		$gia       = (int) ( $luu[ $k ] ?? $b[1] );
		$out[ $k ] = array( $gia, isset( $b[2] ) ? (int) ( $luu[ $k . '_ny' ] ?? $b[2] ) : $gia );
	}
	return $out;
}

/** 756000000 => "756.000.000" */
function byd_dl_so( $n ) {
	return number_format( $n, 0, ',', '.' );
}

/** 604800000, 1 => "604,8" */
function byd_dl_trieu( $n, $le ) {
	return number_format( $n / 1e6, $le, ',', '.' );
}

/** 756000000 => "756 triệu"; 1999000000 => "1,999 tỷ" */
function byd_dl_gon( $n, $don_vi = true ) {
	$ty = $n >= 1e9;
	$s  = number_format( $n / ( $ty ? 1e9 : 1e6 ), $ty ? 3 : 1, ',', '.' );
	$s  = $ty ? $s : preg_replace( '/,0$/', '', $s );
	return $s . ( $don_vi ? ( $ty ? ' tỷ' : ' triệu' ) : '' );
}

/** Lăn bánh = giá + trước bạ (tính trên giá niêm yết) + phí cố định. Mặc định đăng ký tại Lâm Đồng. */
function byd_dl_on_road( $slug, $gia, $niem_yet, $phi = BYD_DL_PHI_LAM_DONG ) {
	$xe = byd_dl_cars()[ $slug ];
	return isset( $xe['tnds'] ) ? (int) round( $gia + $niem_yet * $xe['truoc_ba'] ) + $phi + $xe['tnds'] : 0;
}

/** Mọi chuỗi trên trang xe suy ra từ giá, theo thứ tự cố định để ghép cặp cũ/mới. */
function byd_dl_price_strings( $slug, $gia ) {
	$xe = byd_dl_cars()[ $slug ];
	$s  = array();

	// Những cụm gộp nhiều giá, phải đứng trước các giá đơn.
	if ( 'byd-sealion-5' === $slug ) {
		list( $a, $an ) = $gia['a'];
		list( $b, $bn ) = $gia['b'];
		$t = function ( $n ) {
			return byd_dl_gon( $n, false );
		};
		$s[] = $t( $an ) . '–' . $t( $bn ) . ' triệu (ưu đãi ' . $t( $a ) . '–' . $t( $b ) . ')';
		$s[] = $t( $a ) . '/' . $t( $b ) . ' triệu';
		$s[] = $t( $an ) . ' và ' . $t( $bn ) . ' triệu';
		$s[] = 'được giảm ' . byd_dl_gon( $an - $a );
		$s[] = byd_dl_trieu( byd_dl_on_road( $slug, $an, $an ), 1 ) . ' triệu';
		$s[] = byd_dl_trieu( byd_dl_on_road( $slug, $bn, $bn ), 1 ) . ' triệu';
	}
	if ( 'byd-dolphin' === $slug ) {
		$s[] = byd_dl_gon( max( 0, 659000000 - $gia['a'][0] ) ); // So với giá ra mắt 2024.
	}
	if ( 'byd-m9' === $slug ) {
		$a   = $gia['a'][0];
		$b   = $gia['b'][0];
		$s[] = number_format( $a / 1e9, 3, ',', '.' ) . ' – ' . number_format( $b / 1e9, 3, ',', '.' ) . ' tỷ';
		$s[] = 'khoảng ' . byd_dl_gon( abs( $b - $a ) ) . ' tiền xe, cộng thêm gần ' . ceil( abs( $b - $a ) * $xe['truoc_ba'] / 1e6 ) . ' triệu';
	}

	foreach ( $gia as $ban ) {
		list( $g, $ny ) = $ban;
		$s[]            = byd_dl_so( $g );
		$s[]            = (string) $g;
		$s[]            = byd_dl_gon( $g );
		$s[]            = str_replace( array( 'triệu', 'tỷ' ), array( 'Triệu', 'Tỷ' ), byd_dl_gon( $g ) );
		if ( isset( $xe['ban']['a'][2] ) ) {
			$s[] = byd_dl_gon( $ny );
		}
		if ( ! isset( $xe['tnds'] ) ) {
			continue;
		}
		$ld  = byd_dl_on_road( $slug, $g, $ny );
		$hcm = byd_dl_on_road( $slug, $g, $ny, BYD_DL_PHI_HCM );
		if ( $xe['truoc_ba'] ) {
			$s[] = byd_dl_so( round( $ny * $xe['truoc_ba'] ) );
			$s[] = '~' . byd_dl_trieu( $ld - $g, 1 ) . ' triệu';
		}
		foreach ( array( $ld, $hcm ) as $v ) {
			$s[] = byd_dl_so( $v );
			// Trang gốc chỗ làm tròn lên, chỗ bỏ phần lẻ.
			$s[] = $v >= 1e9 ? byd_dl_gon( round( $v, -6 ) ) : floor( $v / 1e6 ) . ' triệu';
			$s[] = byd_dl_gon( round( $v, -6 ) );
		}
		foreach ( array( 0.8, 0.7, 0.5 ) as $ty_le ) {
			$vay   = $g * $ty_le;
			$truoc = $ld - $vay;
			$goc   = $vay / 84;
			$dau   = $goc + $vay * BYD_DL_LAI_THANG;
			$s[]   = byd_dl_trieu( $vay, 1 ) . ' triệu';
			$s[]   = '~' . byd_dl_trieu( $truoc, 1 ) . ' triệu';
			$s[]   = '~' . byd_dl_trieu( $dau, 2 ) . ' triệu';
			$s[]   = '~' . byd_dl_trieu( $goc * ( 1 + BYD_DL_LAI_THANG ), 2 ) . ' triệu';
			$s[]   = 'khoảng ' . byd_dl_trieu( $dau, 2 ) . ' triệu';
			$s[]   = 'khoảng ' . byd_dl_trieu( $dau, 1 ) . ' triệu';
			if ( 0.8 === $ty_le ) {
				$s[] = '~' . byd_dl_trieu( $truoc, 0 ) . ' triệu';
				$s[] = 'trả trước khoảng ' . byd_dl_trieu( $truoc, 0 ) . ' triệu';
			}
		}
	}
	return $s;
}

/** Bảng thay thế các con số của một xe, từ giá gốc sang giá hiện hành hoặc giữa hai mức giá cho trước. */
function byd_dl_price_map( $slug, $cu = null, $moi = null ) {
	$cu  = $cu ?? byd_dl_car_prices( $slug, true );
	$moi = $moi ?? byd_dl_car_prices( $slug );
	if ( $cu === $moi ) {
		return array();
	}
	$map = array();
	$a   = byd_dl_price_strings( $slug, $cu );
	$b   = byd_dl_price_strings( $slug, $moi );
	foreach ( $a as $i => $chuoi ) {
		if ( ! isset( $map[ $chuoi ] ) ) {
			$map[ $chuoi ] = $b[ $i ];
		}
	}
	return $map;
}

function byd_dl_replace_numbers( $html, $map ) {
	if ( ! $map ) {
		return $html;
	}
	uksort(
		$map,
		function ( $x, $y ) {
			return strlen( $y ) - strlen( $x );
		}
	);
	$re  = '#(?<![\d.,–/])(?:' . implode( '|', array_map( function ( $k ) {
		return preg_quote( $k, '#' );
	}, array_keys( $map ) ) ) . ')(?![\d]|[.,]\d)#u';
	$out = preg_replace_callback(
		$re,
		function ( $m ) use ( $map ) {
			return $map[ $m[0] ];
		},
		$html
	);
	return null === $out ? $html : $out;
}

function byd_dl_apply_prices( $html, $slug ) {
	if ( empty( byd_dl_saved()['gia'] ) ) {
		return $html;
	}
	// Thẻ giá ở menu và trang chủ xuất hiện trên mọi trang; giá gốc của các xe không trùng nhau.
	$the = array();
	foreach ( array_keys( byd_dl_cars() ) as $s ) {
		$moi = byd_dl_car_prices( $s );
		foreach ( byd_dl_car_prices( $s, true ) as $k => $cu ) {
			if ( $cu[0] !== $moi[ $k ][0] ) {
				$the[ byd_dl_so( $cu[0] ) ] = byd_dl_so( $moi[ $k ][0] );
				$the[ (string) $cu[0] ]     = byd_dl_so( $moi[ $k ][0] );
			}
		}
	}
	$xe    = isset( byd_dl_cars()[ $slug ] ) ? byd_dl_price_map( $slug ) : array();
	$parts = preg_split( '#(<span class="w-post-elm-value">[^<]*</span>)#', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $p ) {
		$parts[ $i ] = byd_dl_replace_numbers( $p, $i % 2 ? $the : $xe );
	}
	$html = implode( '', $parts );

	if ( 'byd-sealion-5' === $slug && $xe ) {
		// Máy tính trả góp của trang này cộng cứng 80 triệu để ra giá niêm yết.
		$ny = array();
		foreach ( byd_dl_car_prices( $slug ) as $g ) {
			$ny[ $g[0] ] = $g[1];
		}
		$html = str_replace( '(g+80000000)*0.1', '(' . wp_json_encode( (object) $ny ) . '[g]||g)*0.1', $html );
	}
	return $html;
}
