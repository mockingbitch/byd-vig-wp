<?php
/**
 * Nhập 81 bài có sẵn (data/bai-viet.json) vào wp-admin > Bài viết, đúng một lần cho mỗi website.
 * Bài đã nhập mà bị xóa hoặc sửa thì không bị nhập lại.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** HTML trong theme dùng {{A}} cho thư mục assets; trong CSDL dùng đường dẫn bắt đầu bằng / để xem được khi soạn. */
function byd_dl_asset_path() {
	return wp_parse_url( get_template_directory_uri() . '/assets', PHP_URL_PATH );
}

function byd_dl_import_posts() {
	// add_option chỉ thành công với một tiến trình, nên hai lượt truy cập cùng lúc không nhập trùng.
	if ( false !== get_option( 'byd_dl_nhap_tin' ) || ! add_option( 'byd_dl_nhap_tin', 'dang-chay' ) ) {
		return;
	}
	$bai = json_decode( (string) file_get_contents( get_template_directory() . '/data/bai-viet.json' ), true ); // phpcs:ignore
	if ( ! is_array( $bai ) ) {
		delete_option( 'byd_dl_nhap_tin' );
		return;
	}
	set_time_limit( 180 );
	require_once ABSPATH . 'wp-admin/includes/taxonomy.php';
	if ( '' === (string) get_option( 'timezone_string' ) && 0.0 === (float) get_option( 'gmt_offset' ) ) {
		update_option( 'timezone_string', 'Asia/Ho_Chi_Minh' );
	}

	$muc = array();
	foreach ( array(
		'tin-tuc'            => 'Tin tức',
		'su-kien'            => 'Sự kiện',
		'byd-va-1001-cau-hoi' => 'BYD Và 1001 Câu Hỏi',
		'khong-phan-loai'    => 'Chưa phân loại',
	) as $slug => $ten ) {
		$co            = get_term_by( 'slug', $slug, 'category' );
		$muc[ $slug ] = $co ? $co->term_id : (int) wp_insert_category( array( 'cat_name' => $ten, 'category_nicename' => $slug ) );
	}
	update_option( 'default_category', $muc['tin-tuc'] ); // Bài mới mặc định hiện ở trang Tin tức.

	$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	$mau   = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $mau && $mau->post_date === $mau->post_modified ) {
		wp_trash_post( $mau->ID ); // Bài mẫu của WordPress.
	}

	// Nội dung đến từ chính theme, không phải từ khách, nên giữ nguyên thẻ script/style.
	kses_remove_filters();
	wp_defer_term_counting( true );
	$path = byd_dl_asset_path();
	foreach ( $bai as $b ) {
		if ( get_page_by_path( $b['slug'], OBJECT, 'post' ) ) {
			continue;
		}
		$ngay = wp_date( 'Y-m-d H:i:s', strtotime( $b['ngay'] ) );
		$id   = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => 'post',
					'post_status'    => empty( $b['an'] ) ? 'publish' : 'draft', // Bài tạm ẩn.
					'post_author'    => (int) ( $admin[0] ?? 0 ),
					'post_name'      => $b['slug'],
					'post_title'     => $b['tieu_de'],
					'post_excerpt'   => $b['mo_ta'],
					'post_content'   => str_replace( '{{A}}', $path, $b['noi_dung'] ),
					'post_date'      => $ngay,
					'post_date_gmt'  => gmdate( 'Y-m-d H:i:s', strtotime( $b['ngay'] ) ),
					'post_category'  => array_map( function ( $s ) use ( $muc ) {
						return $muc[ $s ];
					}, $b['danh_muc'] ),
					'tags_input'     => $b['the'],
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
					'meta_input'     => array(
						'_byd_muc_luc'  => $b['muc_luc'] ? '1' : '0',
						'_byd_seo'      => $b['seo'],
						'_byd_anh_goc'  => $b['anh'],
						'_byd_anh_alt'  => $b['anh_alt'],
					),
				)
			)
		);
	}
	wp_defer_term_counting( false );
	kses_init();
	update_option( 'byd_dl_nhap_tin', 'xong' );
}
add_action( 'init', 'byd_dl_import_posts', 20 );

/** Chép ảnh đại diện của một bài từ theme vào Thư viện, dùng lại các cỡ ảnh đã có. */
function byd_dl_import_image( $post_id ) {
	$rel  = (string) get_post_meta( $post_id, '_byd_anh_goc', true );
	$goc  = get_template_directory() . '/assets/' . $rel;
	$up   = wp_upload_dir( get_post_time( 'Y/m', false, $post_id ) );
	if ( '' === $rel || ! is_file( $goc ) || $up['error'] ) {
		delete_post_meta( $post_id, '_byd_anh_goc' );
		return;
	}
	$co = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_byd_tu_theme', 'meta_value' => $rel ) ); // phpcs:ignore
	if ( $co ) {
		set_post_thumbnail( $post_id, $co[0] );
		delete_post_meta( $post_id, '_byd_anh_goc' );
		return;
	}
	$ten  = wp_unique_filename( $up['path'], basename( $rel ) );
	$dich = $up['path'] . '/' . $ten;
	$info = wp_getimagesize( $goc );
	if ( ! $info || ! copy( $goc, $dich ) ) {
		return;
	}
	$stem  = pathinfo( $goc, PATHINFO_FILENAME );
	$ext   = pathinfo( $goc, PATHINFO_EXTENSION );
	$moi   = pathinfo( $ten, PATHINFO_FILENAME );
	$sizes = array();
	foreach ( (array) glob( dirname( $goc ) . '/' . addcslashes( $stem, '[]*?' ) . '-*x*.' . $ext ) as $f ) {
		if ( ! preg_match( '/-(\d+)x(\d+)$/', pathinfo( $f, PATHINFO_FILENAME ), $z ) || substr( pathinfo( $f, PATHINFO_FILENAME ), 0, -strlen( $z[0] ) ) !== $stem ) {
			continue;
		}
		list( , $w, $h ) = array_map( 'intval', $z );
		$co_ten          = 150 === $w && 150 === $h ? 'thumbnail' : ( 300 === max( $w, $h ) ? 'medium' : ( 1024 === max( $w, $h ) ? 'large' : ( 600 === $w ? 'us_600_2000' : '' ) ) );
		if ( $co_ten && copy( $f, $up['path'] . "/$moi-{$w}x$h.$ext" ) ) {
			$sizes[ $co_ten ] = array( 'file' => "$moi-{$w}x$h.$ext", 'width' => $w, 'height' => $h, 'mime-type' => $info['mime'], 'filesize' => filesize( $f ) );
		}
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => $info['mime'],
			'post_title'     => $stem,
			'post_status'    => 'inherit',
			'guid'           => $up['url'] . '/' . $ten,
		),
		$dich,
		$post_id
	);
	wp_update_attachment_metadata( $id, array( 'width' => $info[0], 'height' => $info[1], 'file' => _wp_relative_upload_path( $dich ), 'filesize' => filesize( $dich ), 'sizes' => $sizes, 'image_meta' => array() ) );
	update_post_meta( $id, '_byd_tu_theme', $rel );
	update_post_meta( $id, '_wp_attachment_image_alt', (string) get_post_meta( $post_id, '_byd_anh_alt', true ) );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_image_subsizes( $id ); // Chỉ tạo những cỡ còn thiếu.
	set_post_thumbnail( $post_id, $id );
	delete_post_meta( $post_id, '_byd_anh_goc' );
}

/** Chép ảnh mỗi lần vài giây khi có người mở wp-admin. Trong lúc chờ, bài vẫn hiện ảnh lấy từ theme. */
function byd_dl_import_images( $giay = 6 ) {
	if ( 'xong' !== get_option( 'byd_dl_nhap_tin' ) || 'xong' === get_option( 'byd_dl_nhap_anh' ) || get_transient( 'byd_dl_nhap_khoa' ) ) {
		return;
	}
	set_transient( 'byd_dl_nhap_khoa', 1, 60 );
	$het = microtime( true ) + $giay;
	do {
		$ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_byd_anh_goc', 'meta_compare' => '!=', 'meta_value' => '' ) ); // phpcs:ignore
		if ( ! $ids ) {
			update_option( 'byd_dl_nhap_anh', 'xong' );
			break;
		}
		byd_dl_import_image( $ids[0] );
	} while ( microtime( true ) < $het );
	delete_transient( 'byd_dl_nhap_khoa' );
}
add_action(
	'admin_init',
	function () {
		if ( ! wp_doing_ajax() && current_user_can( 'upload_files' ) ) {
			byd_dl_import_images();
		}
	}
);
