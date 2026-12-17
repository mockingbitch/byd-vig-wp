<?php
/** Soạn bài viết trong wp-admin. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Trình soạn thảo cổ điển giữ nguyên HTML của các bài đã nhập.
add_filter(
	'use_block_editor_for_post_type',
	function ( $dung, $type ) {
		return 'post' === $type ? false : $dung;
	},
	10,
	2
);

add_action(
	'init',
	function () {
		remove_post_type_support( 'post', 'comments' );
		remove_post_type_support( 'post', 'trackbacks' );
		remove_post_type_support( 'post', 'custom-fields' );
		remove_post_type_support( 'post', 'post-formats' );
	}
);

/** Cấu hình để trình soạn thảo không tự bỏ thẻ hay thuộc tính có sẵn. */
function byd_dl_tinymce( $init ) {
	$init['wpautop']                 = false;
	$init['verify_html']             = false;
	$init['valid_elements']          = '*[*]';
	$init['extended_valid_elements'] = '*[*]';
	$init['valid_children']          = '+body[style|script],+div[style|script],+a[div|p|h2|h3|h4|ul|img|span]';
	$init['entity_encoding']         = 'raw';
	$init['content_css']             = ( empty( $init['content_css'] ) ? '' : $init['content_css'] . ',' ) . get_template_directory_uri() . '/assets/soan-thao.css?v=1';
	return $init;
}
add_filter(
	'tiny_mce_before_init',
	function ( $init, $id ) {
		$man = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return 'content' === $id && $man && 'post' === $man->post_type ? byd_dl_tinymce( $init ) : $init;
	},
	10,
	2
);
add_filter(
	'wp_editor_settings',
	function ( $s, $id ) {
		$man = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( 'content' === $id && $man && 'post' === $man->post_type ) {
			$s['wpautop'] = false;
		}
		return $s;
	},
	10,
	2
);

// Liên kết và ảnh trỏ về chính website được lưu không kèm tên miền, để đổi tên miền không hỏng.
add_filter(
	'wp_insert_post_data',
	function ( $data ) {
		if ( 'post' === $data['post_type'] || 'revision' === $data['post_type'] ) {
			$data['post_content'] = wp_slash( byd_dl_bo_ten_mien( wp_unslash( $data['post_content'] ) ) );
		}
		return $data;
	}
);

add_action(
	'add_meta_boxes_post',
	function () {
		remove_meta_box( 'postexcerpt', 'post', 'normal' );
		add_meta_box(
			'byd_tin_seo',
			'Hiển thị và tìm kiếm Google',
			function ( $post ) {
				wp_nonce_field( 'byd_tin_luu', 'byd_tin_nonce' );
				$ml = get_post_meta( $post->ID, '_byd_muc_luc', true );
				?>
				<p><label for="byd-mo-ta"><strong>Mô tả ngắn</strong></label><br>
				<textarea id="byd-mo-ta" name="excerpt" rows="3" style="width:100%" aria-describedby="byd-mo-ta-gt"><?php echo esc_textarea( $post->post_excerpt ); ?></textarea>
				<span class="description" id="byd-mo-ta-gt">Hiện dưới tiêu đề trên Google và khi chia sẻ Facebook, Zalo. Nên dưới 160 ký tự. Để trống thì lấy đoạn đầu của bài.</span></p>
				<p><label for="byd-seo"><strong>Tiêu đề trên Google</strong></label><br>
				<input id="byd-seo" type="text" name="byd_seo" style="width:100%" value="<?php echo esc_attr( get_post_meta( $post->ID, '_byd_seo', true ) ); ?>" aria-describedby="byd-seo-gt">
				<span class="description" id="byd-seo-gt">Để trống thì dùng tiêu đề bài viết.</span></p>
				<p><label><input type="checkbox" name="byd_muc_luc" value="1" <?php checked( '0' !== $ml ); ?>> Tự tạo mục lục từ các đề mục (Heading) trong bài</label></p>
				<?php
			},
			'post',
			'normal',
			'high'
		);
		add_meta_box(
			'byd_tin_ma',
			'Mã tự điền',
			function () {
				echo '<p>Gõ các mã này vào bài, website tự thay bằng thông tin trong Cài đặt BYD:</p><ul>';
				foreach ( array( 'KD' => 'Hotline kinh doanh', 'DV' => 'Hotline dịch vụ', 'DIA_CHI' => 'Địa chỉ showroom', 'EMAIL' => 'Email' ) as $ma => $ten ) {
					echo '<li><code>{{' . esc_html( $ma ) . '}}</code> ' . esc_html( $ten ) . '</li>';
				}
				echo '</ul><p class="description">Khung liên hệ màu đen cuối bài được thêm tự động.</p>';
			},
			'post',
			'side'
		);
	}
);

add_action(
	'save_post_post',
	function ( $id ) {
		if ( ! isset( $_POST['byd_tin_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['byd_tin_nonce'] ), 'byd_tin_luu' ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		update_post_meta( $id, '_byd_seo', sanitize_text_field( wp_unslash( $_POST['byd_seo'] ?? '' ) ) );
		update_post_meta( $id, '_byd_muc_luc', empty( $_POST['byd_muc_luc'] ) ? '0' : '1' );
	}
);

// Bỏ ảnh đại diện trong màn soạn thì ảnh tạm lấy từ theme cũng phải hết.
add_action(
	'deleted_post_meta',
	function ( $ids, $post_id, $key ) {
		if ( '_thumbnail_id' === $key ) {
			delete_post_meta( $post_id, '_byd_anh_goc' );
		}
	},
	10,
	3
);

add_filter(
	'manage_post_posts_columns',
	function ( $cols ) {
		unset( $cols['comments'] );
		return array_slice( $cols, 0, 1, true ) + array( 'byd_anh' => 'Ảnh' ) + array_slice( $cols, 1, null, true );
	}
);
add_action(
	'manage_post_posts_custom_column',
	function ( $col, $id ) {
		if ( 'byd_anh' === $col ) {
			echo byd_tin_img( get_post( $id ), 'thumbnail' ) ?: '–'; // phpcs:ignore -- thẻ img do WordPress tạo.
		}
	},
	10,
	2
);
add_action(
	'admin_head-edit.php',
	function () {
		echo '<style>.column-byd_anh{width:70px}.column-byd_anh img{width:60px;height:60px;object-fit:cover;border-radius:3px}</style>';
	}
);
