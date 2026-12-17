<?php
/**
 * Tin tức: bài viết nằm trong wp-admin > Bài viết, hiển thị bằng khung parts/bai-viet.html.
 * Các lưới tin trên trang tĩnh được đánh dấu {{TIN:<kiểu>}}.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'post-thumbnails' );
		add_image_size( 'us_600_2000', 600, 2000 );
	}
);

/** Đường dẫn của bài, theo tên miền đang xem. */
function byd_tin_url( $post ) {
	return untrailingslashit( home_url() ) . '/' . $post->post_name . '/';
}

/** Thẻ <img> ảnh đại diện. Bài mới nhập mà ảnh chưa vào Thư viện thì lấy ảnh có sẵn trong theme. */
function byd_tin_img( $post, $size, $eager = false ) {
	$id   = get_post_thumbnail_id( $post );
	$attr = array(
		'class'    => "attachment-$size size-$size wp-post-image",
		'decoding' => 'async',
		'loading'  => $eager ? false : 'lazy',
	);
	if ( $eager ) {
		$attr['fetchpriority'] = 'high';
	}
	if ( $id ) {
		return wp_get_attachment_image( $id, $size, false, $attr );
	}
	$goc = (string) get_post_meta( $post->ID, '_byd_anh_goc', true );
	if ( '' === $goc || ! is_file( get_template_directory() . '/assets/' . $goc ) ) {
		return '';
	}
	return '<img src="' . esc_url( get_template_directory_uri() . '/assets/' . $goc ) . '" class="' . esc_attr( $attr['class'] ) . '" alt="" decoding="async"' . ( $eager ? ' fetchpriority="high"' : ' loading="lazy"' ) . '>';
}

function byd_tin_cut( $text, $max ) {
	return mb_strlen( $text ) > $max ? rtrim( mb_substr( $text, 0, $max ) ) . '…' : $text;
}

/** Nội dung bài đã xử lý shortcode, video nhúng và đoạn văn. */
function byd_tin_body( $post ) {
	$html = $post->post_content;
	if ( ! preg_match( '#<(?:p|div|br|ul|ol|table|h[1-6])\b#i', $html ) ) {
		$html = wpautop( $html );
	}
	return do_shortcode( $GLOBALS['wp_embed']->autoembed( $html ) );
}

function byd_tin_excerpt( $post, $words ) {
	$text = preg_replace( '#<(script|style|nav)\b.*?</\1>#is', ' ', byd_tin_body( $post ) );
	$text = html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $text ) ), ENT_QUOTES, 'UTF-8' );
	return wp_trim_words( $text, $words, '…' );
}

/** Một thẻ bài trong lưới. $kieu là mã bố cục của trang mẫu. */
function byd_tin_card( $post, $kieu, $i ) {
	$url  = esc_url( byd_tin_url( $post ) );
	$ten  = get_the_title( $post );
	$size = array( '662' => 'large', '1417' => 'medium', '84' => 'us_600_2000', 'trang-chu' => 'us_600_2000', '593' => 'thumbnail' )[ $kieu ];
	$img  = byd_tin_img( $post, $size, '662' === $kieu && 0 === $i );
	$time = '<time class="w-post-elm post_date usg_post_date_1 has_text_color entry-date published" datetime="' . esc_attr( get_post_time( 'c', false, $post ) ) . '">' . esc_html( get_post_time( 'd/m/Y', false, $post ) ) . '</time>';
	$h2   = '<h2 class="w-post-elm post_title usg_post_title_1 entry-title color_link_inherit"><a href="' . $url . '">' . esc_html( byd_tin_cut( html_entity_decode( $ten, ENT_QUOTES, 'UTF-8' ), 80 ) ) . '</a></h2>';
	$anh  = function ( $class, $ty_le ) use ( $img, $url, $ten ) {
		return $img ? '<div class="w-post-elm post_image usg_post_image_1 ' . $class . '"><a href="' . $url . '" aria-label="' . esc_attr( $ten ) . '">' . $img . '</a><div style="padding-bottom:' . $ty_le . '%"></div></div>' : '';
	};

	if ( '662' === $kieu ) {
		$body = '<div class="w-hwrapper usg_hwrapper_1 has_text_color align_none valign_stretch wrap">' . $anh( 'has_width has_ratio', '66.6667' )
			. '<div class="w-vwrapper usg_vwrapper_1 align_left valign_top" style="--vwrapper-gap:1.2rem">' . $time . $h2
			. '<div class="w-post-elm post_content usg_post_content_1">' . esc_html( byd_tin_excerpt( $post, 45 ) ) . '</div>'
			. '<div class="w-text usg_text_1 has_text_color icon_atleft"><a href="' . $url . '" class="w-text-h"><i class="far fa-plus-circle"></i><span class="w-text-value">Tìm hiểu thêm</span></a></div></div></div>';
	} elseif ( '1417' === $kieu || '593' === $kieu ) {
		$body = '<div class="w-hwrapper usg_hwrapper_1 align_none valign_top">' . $anh( 'has_width has_ratio', '100' )
			. '<div class="w-vwrapper usg_vwrapper_1 align_none valign_top">' . $h2 . $time . '</div></div>';
	} else {
		$body = '<div class="w-vwrapper usg_vwrapper_2 align_none valign_top" style="--vwrapper-gap:0rem">' . $anh( 'has_ratio', '66.6667' ) . '</div>'
			. '<div class="w-vwrapper usg_vwrapper_1 align_none valign_top" style="--vwrapper-gap:0.5rem">' . $time . $h2
			. '<div class="w-text usg_text_1 has_text_color icon_atleft"><span class="w-text-h"><i class="fas fa-arrow-right"></i><span class="w-text-value"> </span></span></div></div>';
	}

	$luoi = in_array( $kieu, array( '1417', '84', '593' ), true );
	return '<article class="w-grid-item ' . ( $luoi ? 'us_animate_fade size_1x1 ' : '' ) . 'post-' . $post->ID . ' post type-post status-publish format-standard ' . ( $img ? 'has-post-thumbnail ' : '' ) . 'hentry" data-id="' . $post->ID . '"'
		. ( '84' === $kieu ? ' style="animation-delay:' . ( ( $i % 6 ) / 10 ) . 's"' : '' ) . '><div class="w-grid-item-h">' . $body . '</div></article>';
}

/** Kiểu lưới => số bài và chuyên mục, theo trang mẫu. Chuyên mục con cũng được tính. */
function byd_tin_grid( $kieu, $bo_qua = 0 ) {
	$kieu_luoi = array(
		'662'       => array( 3, 'su-kien' ),
		'1417'      => array( 3, 'tin-tuc' ),
		'84'        => array( 10, 'tin-tuc' ),
		'trang-chu' => array( 10, 'tin-tuc' ),
		'593'       => array( 5, 'tin-tuc' ),
	);
	if ( ! isset( $kieu_luoi[ $kieu ] ) ) {
		return '';
	}
	list( $so, $muc ) = $kieu_luoi[ $kieu ];
	$posts            = get_posts(
		array(
			'numberposts'   => $so,
			'category_name' => $muc,
			'post_status'   => 'publish',
			'has_password'  => false,
			'exclude'       => $bo_qua ? array( $bo_qua ) : array(),
		)
	);
	$out = '';
	foreach ( $posts as $i => $p ) {
		$out .= byd_tin_card( $p, $kieu, $i );
	}
	return $out;
}

/** Thay các dấu {{TIN:...}} bằng danh sách bài mới nhất. */
function byd_tin_fill_grids( $html, $bo_qua = 0 ) {
	return preg_replace_callback(
		'/\{\{TIN:([\w-]+)\}\}/',
		function ( $m ) use ( $bo_qua ) {
			return byd_tin_grid( $m[1], $bo_qua );
		},
		$html
	);
}

/* ---------- Mục lục ---------- */

/** Gắn id cho các đề mục và trả về array( nội dung, danh sách đề mục ). */
function byd_tin_headings( $html ) {
	$ds   = array();
	$dung = array();
	$html = preg_replace_callback(
		'#<h([1-6])\b([^>]*)>(.*?)</h\1>#is',
		function ( $m ) use ( &$ds, &$dung ) {
			$ten = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $m[3] ), ENT_QUOTES, 'UTF-8' ) ) );
			if ( '' === $ten ) {
				return $m[0];
			}
			if ( preg_match( '/\bid="([^"]+)"/', $m[2], $z ) ) {
				$id = $z[1];
			} else {
				$goc = sanitize_title( $ten );
				$goc = '' === $goc ? 'muc' : $goc;
				$id  = $goc;
				for ( $i = 2; isset( $dung[ $id ] ); $i++ ) {
					$id = $goc . '-' . $i;
				}
				$m[2] .= ' id="' . esc_attr( $id ) . '"';
			}
			$dung[ $id ] = true;
			$ds[]        = array( (int) $m[1], $id, $ten );
			return '<h' . $m[1] . $m[2] . '>' . $m[3] . '</h' . $m[1] . '>';
		},
		$html
	);
	return array( $html, $ds );
}

function byd_tin_toc_list( $ds, $depth = 1 ) {
	$out = '<ul class="wptoc-list wptoc-depth-' . $depth . '">';
	$n   = count( $ds );
	$min = min( array_column( $ds, 0 ) );
	for ( $i = 0; $i < $n; $i++ ) {
		$con = array();
		for ( $j = $i + 1; $j < $n && $ds[ $j ][0] > max( $min, $ds[ $i ][0] ); $j++ ) {
			$con[] = $ds[ $j ];
		}
		$dau  = 1 === $depth && 0 === $i ? ' active' : '';
		$out .= '<li class="wptoc-item wptoc-heading-level-' . $ds[ $i ][0] . $dau . ( $con ? ' wptoc-has-children ' . ( $dau ? 'wptoc-open' : 'wptoc-closed' ) : '' ) . '"><div class="wptoc-item-row' . $dau . '"><a href="#' . esc_attr( $ds[ $i ][1] ) . '" class="wptoc-link"><span class="wptoc-text">' . esc_html( $ds[ $i ][2] ) . '</span></a>';
		if ( $con ) {
			$out .= '<button type="button" class="wptoc-toggle-sub" aria-label="Đóng/mở mục con"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg></button>';
		}
		$out .= '</div>' . ( $con ? byd_tin_toc_list( $con, $depth + 1 ) : '' ) . '</li>';
		$i   += count( $con );
	}
	return $out . '</ul>';
}

function byd_tin_toc( $list, $noi ) {
	if ( $noi ) {
		return '<div class="wptoc-sticky-wrapper wptoc-pos-bottom-left" role="navigation" aria-label="Điều hướng mục lục nổi"><div id="wptoc-sticky-popup" class="wptoc-sticky-popup hide wptoc-counter-none wptoc-pos-bottom-left"><div class="wptoc-title-container"><p class="wptoc-title"><span class="wptoc-title-text">Mục lục</span></p><button type="button" class="wptoc-sticky-close-btn" onclick="wpTOC_hideBar(event)" aria-label="Đóng mục lục"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button></div><nav class="wptoc-sidebar">' . $list . '</nav></div><a class="wptoc-open-icon wptoc-fab-button wptoc-pos-bottom-left wptoc-fab-pill" href="#" role="button" onclick="wpTOC_showBar(event)" aria-label="Mở mục lục"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg><span class="wptoc-fab-text">Contents</span></a></div>';
	}
	return '<div id="wptoc-container" class="wptoc-container wptoc-layout-default wptoc-counter-none wptoc-mode-open_first" role="navigation" aria-label="Mục lục"><div class="wptoc-title-container"><p class="wptoc-title"><span class="wptoc-title-text">Mục lục</span></p><button type="button" class="wptoc-title-toggle wptoc-toggle" aria-label="Ẩn/hiện mục lục" aria-expanded="true"><span class="wptoc-icon-toggle-span wptoc-icon-style-chevron"><svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg></span></button></div><nav>' . $list . '</nav></div>';
}

/* ---------- Trang bài viết ---------- */

/** Thẻ SEO và dữ liệu cấu trúc của bài. */
function byd_tin_head( $post, $html ) {
	$url   = byd_tin_url( $post );
	$home  = untrailingslashit( home_url() );
	$ten   = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
	$seo   = (string) get_post_meta( $post->ID, '_byd_seo', true );
	$title = '' !== $seo ? $seo : $ten . ' - Byd Vig Đà Lạt';
	$mo_ta = trim( $post->post_excerpt );
	$mo_ta = '' !== $mo_ta ? wp_strip_all_tags( $mo_ta ) : byd_tin_excerpt( $post, 30 );
	$dang  = get_post_time( 'c', false, $post );
	$sua   = get_post_modified_time( 'c', false, $post );
	$anh   = $post->ID && has_post_thumbnail( $post ) ? wp_get_attachment_image_src( get_post_thumbnail_id( $post ), 'full' ) : false;
	$goc   = (string) get_post_meta( $post->ID, '_byd_anh_goc', true );
	if ( ! $anh && '' !== $goc ) {
		$anh = array( get_template_directory_uri() . '/assets/' . $goc, 0, 0 );
	}
	$muc  = get_the_category( $post->ID );
	$phut = (int) floor( count( preg_split( '/\s+/u', wp_strip_all_tags( $html ) ) ) / 200 );

	$meta = function ( $ten, $gia_tri, $kieu = 'property' ) {
		return '<meta ' . $kieu . '="' . $ten . '" content="' . esc_attr( $gia_tri ) . '" />' . "\n";
	};
	$o  = '<title>' . esc_html( $title ) . "</title>\n" . $meta( 'description', $mo_ta, 'name' );
	$o .= $meta( 'robots', 'publish' === $post->post_status ? 'follow, index, max-snippet:-1, max-video-preview:-1, max-image-preview:large' : 'noindex, nofollow', 'name' );
	$o .= '<link rel="canonical" href="' . esc_url( $url ) . "\" />\n";
	$o .= $meta( 'og:locale', 'vi_VN' ) . $meta( 'og:type', 'article' ) . $meta( 'og:title', $title ) . $meta( 'og:description', $mo_ta ) . $meta( 'og:url', $url ) . $meta( 'og:site_name', 'Byd Vig Đà Lạt' );
	foreach ( (array) get_the_tags( $post->ID ) as $t ) {
		$o .= $t ? $meta( 'article:tag', $t->name ) : '';
	}
	$o .= $muc ? $meta( 'article:section', $muc[0]->name ) : '';
	if ( $anh ) {
		$o .= $meta( 'og:image', $anh[0] );
		$o .= $anh[1] ? $meta( 'og:image:width', $anh[1] ) . $meta( 'og:image:height', $anh[2] ) : '';
	}
	$o .= $meta( 'article:published_time', $dang ) . $meta( 'article:modified_time', $sua );
	$o .= $meta( 'twitter:card', 'summary_large_image', 'name' ) . $meta( 'twitter:title', $title, 'name' ) . $meta( 'twitter:description', $mo_ta, 'name' );
	$o .= $anh ? $meta( 'twitter:image', $anh[0], 'name' ) : '';
	$o .= $meta( 'twitter:label1', 'Thời gian để đọc', 'name' ) . $meta( 'twitter:data1', $phut ? $phut . ' phút' : 'Chưa đến một phút', 'name' );

	$logo  = get_template_directory_uri() . '/assets/wp-content/uploads/2024/07/BYD-VIG-DA-LAT-SITE.png';
	$l     = byd_dl_config()['lien_he'];
	$graph = array(
		array(
			'@type'        => array( 'AutoDealer', 'Organization' ),
			'@id'          => $home . '/#organization',
			'name'         => 'Byd Vig Đà Lạt',
			'url'          => $home,
			'email'        => $l['email'],
			'telephone'    => preg_replace( '/\D/', '', $l['dich_vu'] ),
			'logo'         => array( '@type' => 'ImageObject', '@id' => $home . '/#logo', 'url' => $logo ),
			'openingHours' => array( 'Mo,Tu,We,Th,Fr,Sa,Su 09:00-17:00' ),
		),
		array( '@type' => 'WebSite', '@id' => $home . '/#website', 'url' => $home, 'name' => 'Byd Vig Đà Lạt', 'publisher' => array( '@id' => $home . '/#organization' ), 'inLanguage' => 'vi' ),
		array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $url . '#breadcrumb',
			'itemListElement' => array(
				array( '@type' => 'ListItem', 'position' => 1, 'item' => array( '@id' => $home, 'name' => 'Trang chủ' ) ),
				array( '@type' => 'ListItem', 'position' => 2, 'item' => array( '@id' => $url, 'name' => $ten ) ),
			),
		),
		array(
			'@type'            => 'BlogPosting',
			'@id'              => $url . '#richSnippet',
			'headline'         => $title,
			'description'      => $mo_ta,
			'datePublished'    => $dang,
			'dateModified'     => $sua,
			'author'           => array( '@id' => $home . '/#organization' ),
			'publisher'        => array( '@id' => $home . '/#organization' ),
			'inLanguage'       => 'vi',
			'mainEntityOfPage' => $url,
		) + ( $anh ? array( 'image' => $anh[0] ) : array() ),
	);
	return $o . '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>';
}

function byd_tin_output( $post ) {
	$html = post_password_required( $post ) ? get_the_password_form( $post ) : byd_tin_body( $post );
	$ds   = array();
	if ( '0' !== get_post_meta( $post->ID, '_byd_muc_luc', true ) ) {
		list( $html, $ds ) = byd_tin_headings( $html );
	}
	$noi    = '';
	$schema = '';
	if ( $ds ) {
		$list   = byd_tin_toc_list( $ds );
		$noi    = byd_tin_toc( $list, true );
		$vi_tri = strpos( $html, 'id="' . esc_attr( $ds[0][1] ) . '"' );
		$vi_tri = strrpos( substr( $html, 0, $vi_tri ), '<h' );
		$html   = substr_replace( $html, byd_tin_toc( $list, false ), $vi_tri, 0 );
		foreach ( $ds as $d ) {
			$schema .= ( $schema ? ',' : '' ) . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'SiteNavigationElement', 'name' => $d[2], 'url' => byd_tin_url( $post ) . '#' . $d[1] ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
		}
		$schema = '<script type="application/ld+json">[' . $schema . ']</script>';
	}
	$anh  = byd_tin_img( $post, 'large', true );
	$vars = array(
		'{{BV_HEAD}}'           => byd_tin_head( $post, $html ),
		'{{BV_ID}}'             => $post->ID,
		'{{BV_SLUG}}'           => $post->post_name,
		'{{BV_ANH}}'            => $anh ? '<div class="w-post-elm post_image has_ratio">' . $anh . '<div style="padding-bottom:66.6667%"></div></div>' : '',
		'{{BV_NGAY_ISO}}'       => get_post_time( 'c', false, $post ),
		'{{BV_NGAY}}'           => get_post_time( 'd/m/Y', false, $post ),
		'{{BV_TIEU_DE}}'        => esc_html( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) ),
		'{{BV_NOI_DUNG}}'       => $html,
		'{{BV_MUC_LUC_NOI}}'    => $noi,
		'{{BV_MUC_LUC_SCHEMA}}' => $schema,
	);
	$khung = file_get_contents( get_template_directory() . '/parts/bai-viet.html' ); // phpcs:ignore
	$khung = byd_tin_fill_grids( $khung, $post->ID );
	byd_dl_send( strtr( byd_xe_cards( byd_dl_apply_prices( $khung, '' ) ), $vars ), 200 );
}

/** Bài đang được yêu cầu, hoặc null. */
function byd_tin_current() {
	$post = is_singular( 'post' ) ? get_queried_object() : null;
	if ( ! $post instanceof WP_Post ) {
		return null;
	}
	if ( is_preview() ) {
		$post = $GLOBALS['wp_query']->post; // Bản xem trước chứa nội dung tự lưu.
		return current_user_can( 'edit_post', $post->ID ) ? $post : null;
	}
	return 'publish' === $post->post_status || current_user_can( 'read_post', $post->ID ) ? $post : null;
}

// Trang tĩnh được ưu tiên theo đường dẫn, nên bài viết không được trùng đường dẫn với trang tĩnh.
add_filter(
	'wp_unique_post_slug_is_bad_flat_slug',
	function ( $bad, $slug ) {
		return $bad || is_file( get_template_directory() . '/pages/' . sanitize_file_name( $slug ) . '.html' );
	},
	10,
	2
);
