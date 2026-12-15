<?php
/**
 * BYD Extra — các màn/chức năng bổ sung (không đụng byd-sync):
 *   - Chi tiết xe (Garage) + So sánh 3 xe  → assets/js/byd-extra.js
 *   - Hộp tư vấn viên + Bản đồ showroom     → section tĩnh trong front-page.php
 *   - SEO + Open Graph + JSON-LD (AutoDealer) → wp_head bên dưới
 * Dữ liệu đọc thẳng từ data/byd-sync.json (giữ một nguồn sự thật).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Toạ độ showroom (92 Tự Phước, Trại Mát, Đà Lạt) — dùng cho bản đồ + JSON-LD.
if ( ! defined( 'SIMPLE_CAR_GEO_LAT' ) ) {
	define( 'SIMPLE_CAR_GEO_LAT', 11.9460777 );
}
if ( ! defined( 'SIMPLE_CAR_GEO_LNG' ) ) {
	define( 'SIMPLE_CAR_GEO_LNG', 108.5020330 );
}

/**
 * Đọc (và cache trong request) data/byd-sync.json.
 *
 * @return array
 */
function simple_car_byd_data() {
	static $data = null;
	if ( null !== $data ) {
		return $data;
	}
	$data = array();
	$file = get_template_directory() . '/data/byd-sync.json';
	if ( is_readable( $file ) ) {
		$decoded = json_decode( (string) file_get_contents( $file ), true );
		if ( is_array( $decoded ) ) {
			$data = $decoded;
		}
	}
	return $data;
}

/** Đổi 0792947621 → +84792947621 cho schema/tel. */
function simple_car_tel_e164( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	if ( '' === $digits ) {
		return '';
	}
	if ( '0' === $digits[0] ) {
		$digits = '84' . substr( $digits, 1 );
	}
	return '+' . $digits;
}

/* ---------- Nạp CSS/JS bổ sung (sau byd-sync để đọc được dữ liệu/DOM) ---------- */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_front_page() ) {
			return;
		}
		$uri = get_template_directory_uri();
		$dir = get_template_directory();

		$vc = file_exists( "$dir/assets/css/byd-extra.css" ) ? filemtime( "$dir/assets/css/byd-extra.css" ) : '1';
		$vj = file_exists( "$dir/assets/js/byd-extra.js" ) ? filemtime( "$dir/assets/js/byd-extra.js" ) : '1';

		wp_enqueue_style( 'byd-extra', "$uri/assets/css/byd-extra.css", array( 'byd-sync' ), $vc );
		wp_enqueue_script( 'byd-extra', "$uri/assets/js/byd-extra.js", array(), $vj, true );
	},
	30
);

/* ---------- SEO + Open Graph + JSON-LD (chỉ trang chủ) ---------- */
add_action(
	'wp_head',
	function () {
		if ( ! is_front_page() ) {
			return;
		}
		$d        = simple_car_byd_data();
		$dealer   = isset( $d['dealer'] ) ? $d['dealer'] : array();
		$cons     = isset( $d['consultant'] ) ? $d['consultant'] : array();
		$cars     = isset( $d['cars'] ) && is_array( $d['cars'] ) ? $d['cars'] : array();
		$month    = isset( $d['meta']['price_month'] ) ? $d['meta']['price_month'] : '';
		$home     = home_url( '/' );
		$og_img   = get_template_directory_uri() . '/assets/images/og-byd.jpg';
		$name     = isset( $dealer['name'] ) ? $dealer['name'] : get_bloginfo( 'name' );
		$phone    = isset( $dealer['hotline_display'] ) ? $dealer['hotline_display'] : ( isset( $cons['phone_display'] ) ? $cons['phone_display'] : '' );

		$names = array();
		foreach ( $cars as $c ) {
			if ( isset( $c['name'] ) ) {
				$names[] = ucwords( strtolower( $c['name'] ) );
			}
		}
		$desc = sprintf(
			'%s — Bảng giá & ưu đãi tháng %s: %s. Trả trước từ 15%%, trả góp đến 84 tháng, lái thử tận nhà. Hotline %s.',
			$name,
			$month,
			implode( ', ', array_slice( $names, 0, 7 ) ),
			$phone
		);
		$desc = trim( preg_replace( '/\s+/', ' ', $desc ) );

		// Giá trị mặc định (trang chủ) — có thể bị ghi đè bởi ?xe= / ?so-sanh=.
		$og_title = $name . ' · Bảng giá xe BYD';
		$og_url   = $home;
		$car_ld   = null; // JSON-LD Car khi xem chi tiết 1 xe.

		// Index xe theo id để tra nhanh.
		$by_id = array();
		foreach ( $cars as $c ) {
			if ( isset( $c['id'] ) ) {
				$by_id[ $c['id'] ] = $c;
			}
		}
		$car_name = function ( $c ) {
			return 'BYD ' . ucwords( strtolower( isset( $c['name'] ) ? $c['name'] : '' ) );
		};

		// ---- Deep-link OG động: ?xe=<id> (chi tiết) / ?so-sanh=<id>,<id> (so sánh) ----
		$req_xe  = isset( $_GET['xe'] ) ? sanitize_title( wp_unslash( $_GET['xe'] ) ) : '';
		$req_cmp = isset( $_GET['so-sanh'] ) ? sanitize_text_field( wp_unslash( $_GET['so-sanh'] ) ) : '';

		if ( $req_xe && isset( $by_id[ $req_xe ] ) ) {
			$c     = $by_id[ $req_xe ];
			$cname = $car_name( $c );
			$price = isset( $c['price_label'] ) ? $c['price_label'] : 'liên hệ';
			$file  = '/assets/images/og/og-xe-' . $req_xe . '.jpg';
			if ( file_exists( get_template_directory() . $file ) ) {
				$og_img = get_template_directory_uri() . $file;
			}
			$og_title = $cname . ' — ' . $price . ' · ' . $name;
			$bits     = array();
			if ( ! empty( $c['type'] ) ) {
				$bits[] = $c['type'];
			}
			if ( ! empty( $c['range'] ) ) {
				$bits[] = $c['range'];
			}
			if ( ! empty( $c['highlight'] ) ) {
				$bits[] = 'Ưu đãi ' . $c['highlight'];
			}
			$desc = sprintf(
				'%s%s — giá %s tại %s. Trả trước từ 15%%, trả góp đến 84 tháng, lái thử tận nhà. Hotline %s.',
				$cname,
				$bits ? ' (' . implode( ' · ', $bits ) . ')' : '',
				$price,
				$name,
				$phone
			);
			$desc   = trim( preg_replace( '/\s+/', ' ', $desc ) );
			$og_url = add_query_arg( 'xe', $req_xe, $home );

			if ( isset( $c['price_min'] ) ) {
				$car_ld = array(
					'@context' => 'https://schema.org',
					'@type'    => 'Car',
					'name'     => $cname,
					'brand'    => array(
						'@type' => 'Brand',
						'name'  => 'BYD',
					),
					'image'    => $og_img,
					'url'      => $og_url,
					'offers'   => array(
						'@type'         => 'Offer',
						'price'         => (int) $c['price_min'] * 1000000,
						'priceCurrency' => 'VND',
						'availability'  => 'https://schema.org/InStock',
						'seller'        => array(
							'@type' => 'AutoDealer',
							'name'  => $name,
						),
					),
				);
			}
		} elseif ( $req_cmp ) {
			$ids = array();
			foreach ( explode( ',', $req_cmp ) as $raw ) {
				$id = sanitize_title( $raw );
				if ( isset( $by_id[ $id ] ) && ! in_array( $id, $ids, true ) ) {
					$ids[] = $id;
				}
			}
			$ids = array_slice( $ids, 0, 3 );
			if ( count( $ids ) >= 2 ) {
				$cn = array();
				foreach ( $ids as $id ) {
					$cn[] = $car_name( $by_id[ $id ] );
				}
				$og_title = 'So sánh ' . implode( ' vs ', $cn ) . ' · ' . $name;
				$desc     = sprintf(
					'So sánh %s: giá, phạm vi, trả trước, phiên bản & ưu đãi. %s — lái thử tận nhà, hotline %s.',
					implode( ', ', $cn ),
					$name,
					$phone
				);
				$desc   = trim( preg_replace( '/\s+/', ' ', $desc ) );
				$og_url = add_query_arg( 'so-sanh', implode( ',', $ids ), $home );
			}
		}

		echo "\n<!-- BYD Extra: SEO / Open Graph / JSON-LD -->\n";
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		printf( '<meta property="og:type" content="website">' . "\n" );
		printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( $name ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $og_title ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $og_url ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $og_img ) );
		printf( '<meta property="og:image:width" content="1200">' . "\n" );
		printf( '<meta property="og:image:height" content="630">' . "\n" );
		printf( '<meta property="og:locale" content="vi_VN">' . "\n" );
		printf( '<meta name="twitter:card" content="summary_large_image">' . "\n" );
		printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $og_title ) );
		printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $og_img ) );

		// JSON-LD: AutoDealer + offers.
		$offers = array();
		foreach ( $cars as $c ) {
			if ( ! isset( $c['name'], $c['price_min'] ) ) {
				continue;
			}
			$offers[] = array(
				'@type'         => 'Offer',
				'itemOffered'   => array(
					'@type' => 'Car',
					'name'  => 'BYD ' . ucwords( strtolower( $c['name'] ) ),
				),
				'price'         => (int) $c['price_min'] * 1000000,
				'priceCurrency' => 'VND',
			);
		}
		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'AutoDealer',
			'name'        => $name,
			'image'       => $og_img,
			'url'         => $home,
			'telephone'   => simple_car_tel_e164( isset( $dealer['hotline'] ) ? $dealer['hotline'] : '' ),
			'priceRange'  => '526.000.000₫ – 2.388.000.000₫',
			'brand'       => array( '@type' => 'Brand', 'name' => 'BYD' ),
			'areaServed'  => 'Đà Lạt, Lâm Đồng',
			'address'     => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => '92 Tự Phước, Trại Mát, Phường Xuân Trường',
				'addressLocality' => 'Đà Lạt',
				'addressRegion'   => 'Lâm Đồng',
				'addressCountry'  => 'VN',
			),
			'geo'         => array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => SIMPLE_CAR_GEO_LAT,
				'longitude' => SIMPLE_CAR_GEO_LNG,
			),
			'makesOffer'  => $offers,
			'sameAs'      => array(),
		);
		if ( isset( $dealer['social'] ) && is_array( $dealer['social'] ) ) {
			foreach ( $dealer['social'] as $s ) {
				if ( isset( $s['url'] ) ) {
					$schema['sameAs'][] = $s['url'];
				}
			}
		}
		if ( isset( $dealer['website'] ) ) {
			$schema['sameAs'][] = $dealer['website'];
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";

		// JSON-LD Car riêng khi xem chi tiết 1 xe (?xe=).
		if ( $car_ld ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $car_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
		}
	},
	5
);
