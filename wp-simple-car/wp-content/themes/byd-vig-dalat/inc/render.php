<?php
/** Định tuyến và xuất trang. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function byd_dl_saved() {
	$o = get_option( 'byd_dl_settings', array() );
	return is_array( $o ) ? $o : array();
}

function byd_dl_config() {
	static $c = null;
	if ( null === $c ) {
		$c = require get_template_directory() . '/config.php';

		// Giá trị nhập ở wp-admin > Cài đặt BYD được ưu tiên hơn config.php.
		$c['mac_dinh'] = array( 'dia_chi' => $c['dia_chi'], 'email_nhan_form' => $c['email_nhan_form'], 'email_nhan_cv' => $c['email_nhan_cv'] ) + $c['lien_he'];
		$luu           = byd_dl_saved();
		foreach ( $luu['chung'] ?? array() as $k => $v ) {
			if ( isset( $c['lien_he'][ $k ] ) ) {
				$c['lien_he'][ $k ] = $v;
			} elseif ( isset( $c['mac_dinh'][ $k ] ) ) {
				$c[ $k ] = $v;
			}
		}
	}
	return $c;
}

/** Bảng thay thế các thẻ {{...}} trong pages/*.html. */
function byd_dl_tokens() {
	$c    = byd_dl_config();
	$l    = $c['lien_he'];
	$home = untrailingslashit( home_url() );
	$a    = get_template_directory_uri() . '/assets';
	$so   = function ( $v ) {
		$d = preg_replace( '/\D/', '', $v );
		return 0 === strpos( $d, '84' ) && strlen( $d ) > 10 ? '0' . substr( $d, 2 ) : $d;
	};
	$js   = function ( $v ) {
		return str_replace( '/', '\\/', $v );
	};
	$map  = array(
		'{{A}}'            => $a,
		'{{A_J}}'          => $js( $a ),
		'{{H}}'            => $home,
		'{{H_J}}'          => $js( $home ),
		'{{H_U}}'          => rawurlencode( $home ),
		'{{DOMAIN}}'       => (string) wp_parse_url( $home, PHP_URL_HOST ),
		'{{DIA_CHI}}'      => $c['dia_chi'],
		'{{KD}}'           => $l['kinh_doanh'],
		'{{KD_CHAM}}'      => str_replace( ' ', '.', $l['kinh_doanh'] ),
		'{{KD_SO}}'        => $so( $l['kinh_doanh'] ),
		'{{DV}}'           => $l['dich_vu'],
		'{{DV_CHAM}}'      => str_replace( ' ', '.', $l['dich_vu'] ),
		'{{DV_SO}}'        => $so( $l['dich_vu'] ),
		'{{EMAIL}}'        => $l['email'],
		'{{EMAIL_HR}}'     => $l['email_hr'],
		'{{EMAIL_GOOGLE}}' => $l['email_google'],
		'{{FB}}'           => $l['facebook'],
		'{{FB_J}}'         => $js( $l['facebook'] ),
		'{{YT}}'           => $l['youtube'],
		'{{YT_J}}'         => $js( $l['youtube'] ),
		'{{TT}}'           => $l['tiktok'],
		'{{TT_J}}'         => $js( $l['tiktok'] ),
	);
	return $map;
}

/** Đường dẫn đang xem, tính từ trang chủ, không có dấu / hai đầu. */
function byd_dl_path() {
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH ); // phpcs:ignore
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( '' !== $base && 0 === strpos( $path, $base ) ) {
		$path = substr( $path, strlen( $base ) );
	}
	return trim( rawurldecode( $path ), '/' );
}

/** Bỏ tên miền của chính website khỏi liên kết và ảnh trong nội dung. */
function byd_dl_bo_ten_mien( $html ) {
	$goc = array_unique( array( untrailingslashit( home_url() ), untrailingslashit( site_url() ), untrailingslashit( (string) get_option( 'home' ) ) ) );
	foreach ( $goc as $g ) {
		$html = preg_replace( '#(["\'(,\s])' . preg_quote( $g, '#' ) . '(?=/)#', '$1', $html );
		$html = str_replace( '"' . $g . '"', '"/"', $html );
	}
	return $html;
}

/** Gửi HTML hoàn chỉnh của một trang. */
function byd_dl_send( $html, $status ) {
	status_header( $status );
	if ( 404 === $status ) {
		nocache_headers();
	}
	header( 'Content-Type: text/html; charset=UTF-8' );
	echo strtr( $html, byd_dl_tokens() ); // phpcs:ignore -- HTML của theme và nội dung do người quản trị soạn.
	exit;
}

function byd_dl_output( $slug, $status ) {
	$html = file_get_contents( get_template_directory() . '/pages/' . $slug . '.html' ); // phpcs:ignore
	$html = byd_xe_apply( byd_dl_apply_prices( $html, $slug ), $slug );
	byd_dl_send( byd_tin_fill_grids( byd_xe_cards( $html ) ), $status );
}

// Trang do theme phục vụ không nằm trong CSDL, nên chặn WordPress tự đoán và chuyển hướng URL.
add_filter( 'redirect_canonical', '__return_false' );

add_action(
	'template_redirect',
	function () {
		if ( is_feed() || is_robots() || is_favicon() ) {
			return;
		}
		if ( is_preview() ) {
			$bai = byd_tin_current();
			if ( $bai ) {
				nocache_headers();
				byd_tin_output( $bai );
			}
			return;
		}
		$path = byd_dl_path();
		if ( '' === $path || 'index.php' === $path ) {
			byd_dl_output( 'home', 200 );
		}
		if ( 'home' === $path || preg_match( '#^tin-tuc/page/\d+$#', $path ) ) {
			wp_safe_redirect( home_url( 'home' === $path ? '/' : '/tin-tuc/' ), 301 );
			exit;
		}
		$redirects = json_decode( (string) file_get_contents( get_template_directory() . '/data/redirects.json' ), true ); // phpcs:ignore
		if ( isset( $redirects[ $path ] ) ) {
			wp_safe_redirect( home_url( '/' . $redirects[ $path ] . '/' ), 301 );
			exit;
		}
		if ( '404' !== $path && preg_match( '/^[a-z0-9-]+$/', $path ) && is_file( get_template_directory() . '/pages/' . $path . '.html' ) ) {
			$uri = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore
			if ( '/' !== substr( $uri, -1 ) ) {
				$q = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_QUERY ); // phpcs:ignore
				wp_safe_redirect( home_url( '/' . $path . '/' ) . ( '' !== $q ? '?' . $q : '' ), 301 );
				exit;
			}
			byd_dl_output( $path, 200 );
		}
		$bai = byd_tin_current();
		if ( $bai ) {
			if ( byd_dl_path() !== $bai->post_name || '/' !== substr( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ), -1 ) ) { // phpcs:ignore
				$q = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_QUERY ); // phpcs:ignore
				wp_safe_redirect( byd_tin_url( $bai ) . ( '' !== $q ? '?' . $q : '' ), 301 );
				exit;
			}
			byd_tin_output( $bai );
		}
		wp_old_slug_redirect(); // Bài đã đổi đường dẫn.
		byd_dl_output( '404', 404 );
	},
	0
);
