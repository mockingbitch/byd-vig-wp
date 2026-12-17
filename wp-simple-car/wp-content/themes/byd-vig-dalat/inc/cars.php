<?php
/**
 * Nội dung trang xe sửa được từ wp-admin > Sản phẩm.
 *
 * Trong pages/<xe>.html, mỗi vùng sửa được nằm giữa <!--f:mã|kiểu|nhóm|nhãn--> và <!--/f-->.
 * Phần nằm giữa là nội dung gốc; nội dung đã sửa lưu trong option byd_xe_<xe> theo mã.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BYD_XE_RE = '/<!--f:([\w-]+)\|([\w-]+)\|([^|]*)\|(.*?)-->(.*?)<!--\/f-->/s';

function byd_xe_saved( $slug ) {
	$o = get_option( 'byd_xe_' . $slug, array() );
	return is_array( $o ) ? $o : array();
}

/** HTML trang xe với giá hiện hành, còn nguyên các dấu vùng sửa. */
function byd_xe_page( $slug ) {
	return byd_dl_apply_prices( file_get_contents( get_template_directory() . '/pages/' . $slug . '.html' ), $slug ); // phpcs:ignore
}

/* ---------- Đọc nội dung gốc ---------- */

function byd_xe_attr( $tag, $ten ) {
	return preg_match( '/\s' . $ten . '="([^"]*)"/', $tag, $m ) ? html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) : '';
}

/** Giá trị dạng dữ liệu của một vùng gốc. Ảnh, tệp trong theme được ghi là đường dẫn sau {{A}}/. */
function byd_xe_parse( $kieu, $html ) {
	if ( 'chu' === $kieu ) {
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}
	if ( 'anh' === $kieu ) {
		return str_replace( '{{A}}/', '', byd_xe_attr( $html, 'src' ) );
	}
	if ( 'nen' === $kieu ) {
		return preg_match( '#url\(\{\{A\}\}/([^)]+)\)#', $html, $m ) ? $m[1] : '';
	}
	if ( 'tep' === $kieu ) {
		return array(
			'tep'  => str_replace( '{{A}}/', '', byd_xe_attr( $html, 'href' ) ),
			'nhan' => preg_match( '#<span class="w-btn-label">(.*?)</span>#s', $html, $m ) ? html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES, 'UTF-8' ) : '',
		);
	}
	if ( 'so' === $kieu ) {
		preg_match_all( '/data-final="([^"]*)"/', $html, $m );
		$p = array_map( 'html_entity_decode', $m[1] );
		return array(
			'truoc' => $p[0] ?? '',
			'so'    => $p[1] ?? '',
			'sau'   => $p[2] ?? '',
			'ten'   => preg_match( '#<p class="w-counter-title"[^>]*>(.*?)</p>#s', $html, $t ) ? html_entity_decode( wp_strip_all_tags( $t[1] ), ENT_QUOTES, 'UTF-8' ) : '',
		);
	}
	if ( 'bo-anh' === $kieu ) {
		preg_match_all( '#<a class="rsImg"[^>]*href="\{\{A\}\}/([^"]+)"#', $html, $m );
		return $m[1];
	}
	return $html;
}

/** Danh sách vùng sửa được của một xe, theo thứ tự trên trang. */
function byd_xe_fields( $slug ) {
	preg_match_all( BYD_XE_RE, byd_xe_page( $slug ), $m, PREG_SET_ORDER );
	$out = array();
	foreach ( $m as $f ) {
		$out[ $f[1] ] = array(
			'kieu' => $f[2],
			'nhom' => $f[3],
			'nhan' => $f[4],
			'html' => $f[5],
			'goc'  => byd_xe_parse( $f[2], $f[5] ),
		);
	}
	return $out;
}

/** Tên, slogan, ảnh trên menu; tiêu đề và mô tả Google, lấy từ trang gốc. */
function byd_xe_general( $slug ) {
	$html = byd_xe_page( $slug );
	$out  = array(
		'seo_tieu_de' => preg_match( '#<title>(.*?)</title>#s', $html, $m ) ? html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) : '',
		'seo_mo_ta'   => preg_match( '#<meta name="description" content="([^"]*)"#', $html, $m ) ? html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) : '',
	);
	foreach ( array( $html, file_get_contents( get_template_directory() . '/pages/home.html' ) ) as $h ) { // phpcs:ignore
		preg_match_all( '#<article\b.*?</article>#s', $h, $m );
		foreach ( $m[0] as $a ) {
			if ( false !== strpos( $a, '{{H}}/' . $slug . '/"' ) && preg_match( '#usg_post_title_1[^>]*><a [^>]*>(.*?)</a>#s', $a, $t ) ) {
				$out['ten']     = html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' );
				$out['slogan']  = preg_match( '#slogan[^>]*><span class="w-post-elm-value">([^<]*)#', $a, $t ) ? html_entity_decode( $t[1], ENT_QUOTES, 'UTF-8' ) : '';
				$out['the_anh'] = preg_match( '#<img[^>]*>#', $a, $t ) ? byd_xe_parse( 'anh', $t[0] ) : '';
				return $out;
			}
		}
	}
	return $out; // Xe không có trên menu.
}

/* ---------- Ảnh: số = ảnh trong Thư viện, chuỗi = ảnh có sẵn trong theme ---------- */

/** array( url, rộng, cao ) hoặc null. */
function byd_xe_src( $v, $size = 'full' ) {
	if ( is_int( $v ) || ctype_digit( (string) $v ) ) {
		$s = wp_get_attachment_image_src( (int) $v, $size );
		return $s ? array( $s[0], $s[1], $s[2] ) : null;
	}
	if ( 'thumbnail' === $size ) {
		$nho = preg_replace( '/(?:-\d+x\d+)?(\.\w+)$/', '-150x150$1', $v );
		$v   = is_file( get_template_directory() . '/assets/' . $nho ) ? $nho : $v;
	}
	$f = get_template_directory() . '/assets/' . $v;
	if ( '' === (string) $v || ! is_file( $f ) ) {
		return null;
	}
	$i = wp_getimagesize( $f );
	return array( get_template_directory_uri() . '/assets/' . $v, $i[0] ?? 0, $i[1] ?? 0 );
}

/* ---------- Xuất vùng đã sửa ---------- */

/** Dựng lại HTML của một vùng từ giá trị đã lưu. Không dựng được thì giữ nội dung gốc. */
function byd_xe_render( $kieu, $v, $goc ) {
	if ( 'html' === $kieu ) {
		return (string) $v;
	}
	if ( 'chu' === $kieu ) {
		return esc_html( $v );
	}
	if ( 'anh' === $kieu ) {
		$s = byd_xe_src( $v );
		if ( ! $s ) {
			return $goc;
		}
		$srcset = ctype_digit( (string) $v ) ? (string) wp_get_attachment_image_srcset( (int) $v, 'full' ) : '';
		$alt    = ctype_digit( (string) $v ) ? (string) get_post_meta( (int) $v, '_wp_attachment_image_alt', true ) : byd_xe_attr( $goc, 'alt' );
		return '<img decoding="async" loading="lazy" width="' . (int) $s[1] . '" height="' . (int) $s[2] . '" src="' . esc_url( $s[0] ) . '" class="' . esc_attr( byd_xe_attr( $goc, 'class' ) ) . '" alt="' . esc_attr( $alt ) . '"' . ( $srcset ? ' srcset="' . esc_attr( $srcset ) . '" sizes="auto, (max-width: ' . (int) $s[1] . 'px) 100vw, ' . (int) $s[1] . 'px"' : '' ) . ' />';
	}
	if ( 'nen' === $kieu ) {
		$s = byd_xe_src( $v );
		return $s ? '<div class="l-section-img" role="img" data-img-width="' . (int) $s[1] . '" data-img-height="' . (int) $s[2] . '" style="background-image: url(' . esc_url( $s[0] ) . ');"></div>' : $goc;
	}
	if ( 'tep' === $kieu && is_array( $v ) ) {
		$url  = ctype_digit( (string) ( $v['tep'] ?? '' ) ) ? wp_get_attachment_url( (int) $v['tep'] ) : '{{A}}/' . ( $v['tep'] ?? '' );
		$goc  = $url ? preg_replace_callback( '/\shref="[^"]*"/', function () use ( $url ) {
			return ' href="' . esc_attr( $url ) . '"';
		}, $goc, 1 ) : $goc;
		return preg_replace_callback( '#(<span class="w-btn-label">).*?(</span>)#s', function ( $m ) use ( $v ) {
			return $m[1] . esc_html( $v['nhan'] ?? '' ) . $m[2];
		}, $goc, 1 );
	}
	if ( 'so' === $kieu && is_array( $v ) ) {
		$p = array( $v['truoc'] ?? '', $v['so'] ?? '', $v['sau'] ?? '' );
		$i = 0;
		$o = preg_replace_callback( '#(<span class="w-counter-value-part[^"]*" data-final=")[^"]*(">)[^<]*#', function ( $m ) use ( $p, &$i ) {
			$x = esc_attr( $p[ $i++ ] ?? '' );
			return $m[1] . $x . $m[2] . $x;
		}, $goc );
		return preg_replace_callback( '#(<p class="w-counter-title"[^>]*>).*?(</p>)#s', function ( $m ) use ( $v ) {
			return $m[1] . esc_html( $v['ten'] ?? '' ) . $m[2];
		}, $o );
	}
	if ( 'bo-anh' === $kieu && is_array( $v ) ) {
		$o   = '';
		$dau = null;
		foreach ( $v as $a ) {
			$l = byd_xe_src( $a );
			$n = byd_xe_src( $a, 'thumbnail' );
			if ( ! $l || ! $n ) {
				continue;
			}
			$dau = $dau ?? $l;
			$o  .= '<div class="rsContent"><a class="rsImg" data-rsw="' . (int) $l[1] . '" data-rsh="' . (int) $l[2] . '" data-rsBigImg="' . esc_url( $l[0] ) . '" href="' . esc_url( $l[0] ) . '"><span data-alt=""></span></a><img loading="lazy" decoding="async" width="150" height="150" src="' . esc_url( $n[0] ) . '" class="rsTmb" alt="" /></div>';
		}
		return $dau ? '<div class="royalSlider">' . $o . '</div><img decoding="async" src="' . esc_url( $dau[0] ) . '" width="' . (int) $dau[1] . '" height="' . (int) $dau[2] . '" alt loading="lazy">' : $goc;
	}
	return $goc;
}

/** Thay thẻ xe trên menu và trang chủ. */
function byd_xe_cards( $html ) {
	$sua = array();
	foreach ( array_keys( byd_dl_cars() ) as $slug ) {
		$o = array_intersect_key( byd_xe_saved( $slug ), array( 'ten' => 1, 'slogan' => 1, 'the_anh' => 1, 'an' => 1 ) );
		if ( $o ) {
			$sua[ $slug ] = $o;
		}
	}
	if ( ! $sua ) {
		return $html;
	}
	$out = preg_replace_callback(
		'#<article\b.*?</article>#s',
		function ( $m ) use ( $sua ) {
			$a = $m[0];
			if ( ! preg_match( '#usg_post_title_1[^>]*><a href="\{\{H\}\}/([\w-]+)/"#', $a, $t ) || ! isset( $sua[ $t[1] ] ) ) {
				return $a;
			}
			$o = $sua[ $t[1] ];
			if ( ! empty( $o['an'] ) ) {
				return '';
			}
			if ( isset( $o['ten'] ) ) {
				$a = preg_replace_callback( '#(usg_post_title_1[^>]*><a [^>]*>).*?(</a>)#s', function ( $x ) use ( $o ) {
					return $x[1] . esc_html( $o['ten'] ) . $x[2];
				}, $a );
			}
			if ( isset( $o['slogan'] ) ) {
				$a = preg_replace_callback( '#(slogan[^>]*><span class="w-post-elm-value">)[^<]*#', function ( $x ) use ( $o ) {
					return $x[1] . esc_html( $o['slogan'] );
				}, $a );
			}
			if ( isset( $o['the_anh'] ) ) {
				$a = preg_replace_callback( '#<img[^>]*>#', function ( $x ) use ( $o ) {
					return byd_xe_render( 'anh', $o['the_anh'], $x[0] );
				}, $a, 1 );
			}
			return $a;
		},
		$html
	);
	return null === $out ? $html : $out;
}

/** Đưa nội dung đã sửa vào trang xe. $html đã có giá hiện hành. */
function byd_xe_apply( $html, $slug ) {
	if ( ! isset( byd_dl_cars()[ $slug ] ) ) {
		return $html;
	}
	$luu  = byd_xe_saved( $slug );
	$hoi  = array(); // Câu hỏi thường gặp: tên gốc => array( tên mới, trả lời mới ).
	$truoc = null;
	$html = preg_replace_callback(
		BYD_XE_RE,
		function ( $m ) use ( $luu, &$hoi, &$truoc ) {
			$moi = isset( $luu[ $m[1] ] ) ? byd_xe_render( $m[2], $luu[ $m[1] ], $m[5] ) : $m[5];
			if ( 'Tiêu đề mục' === $m[4] ) {
				$truoc = array( byd_xe_parse( 'chu', $m[5] ), byd_xe_parse( 'chu', $moi ) );
			} elseif ( $truoc && 'html' === $m[2] ) {
				$hoi[ $truoc[0] ] = array( $truoc[1], byd_xe_parse( 'chu', $moi ) );
				$truoc            = null;
			}
			return $moi;
		},
		$html
	);
	if ( ! $luu ) {
		return $html;
	}

	// Dữ liệu FAQ cho Google phải khớp với phần hỏi đáp trên trang.
	$html = preg_replace_callback(
		'#(<script type="application/ld\+json">)(\{"@context": "https://schema\.org", "@type": "FAQPage".*?)(</script>)#s',
		function ( $m ) use ( $hoi ) {
			$d = json_decode( $m[2], true );
			if ( ! is_array( $d ) ) {
				return $m[0];
			}
			foreach ( $d['mainEntity'] as &$q ) {
				$x = $hoi[ trim( $q['name'] ) ] ?? null;
				if ( $x ) {
					$q['name']                   = $x[0];
					$q['acceptedAnswer']['text'] = $x[1];
				}
			}
			unset( $q );
			return $m[1] . wp_json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . $m[3];
		},
		$html
	);

	$goc = byd_xe_general( $slug );
	foreach ( array( 'seo_tieu_de', 'seo_mo_ta' ) as $k ) {
		if ( isset( $luu[ $k ] ) && '' !== $goc[ $k ] ) {
			$vi_tri = strpos( $html, '<body' );
			$dau    = substr( $html, 0, $vi_tri );
			$json   = function ( $x ) {
				return substr( wp_json_encode( $x, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ), 1, -1 );
			};
			if ( 'seo_tieu_de' === $k ) {
				$dau = preg_replace_callback( '#<title>.*?</title>#s', function () use ( $luu, $k ) {
					return '<title>' . esc_html( $luu[ $k ] ) . '</title>';
				}, $dau );
			}
			$ten = 'seo_tieu_de' === $k ? 'og:title|twitter:title' : 'description|og:description|twitter:description';
			$dau = preg_replace_callback( '#(<meta (?:name|property)="(?:' . $ten . ')" content=")[^"]*#', function ( $m ) use ( $luu, $k ) {
				return $m[1] . esc_attr( $luu[ $k ] );
			}, $dau );
			$dau  = str_replace( '"' . $json( $goc[ $k ] ) . '"', '"' . $json( $luu[ $k ] ) . '"', $dau );
			$html = $dau . substr( $html, $vi_tri );
		}
	}
	return $html;
}
