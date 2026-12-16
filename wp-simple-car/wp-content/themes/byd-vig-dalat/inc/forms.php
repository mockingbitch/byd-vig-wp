<?php
/** Nhận form (lái thử, báo giá, trả góp, liên hệ, tuyển dụng) và lưu vào wp-admin > Khách gửi form. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BYD_DL_CV_MAX = 10 * MB_IN_BYTES;

add_action(
	'init',
	function () {
		register_post_type(
			'byd_lead',
			array(
				'labels'          => array(
					'name'          => 'Khách gửi form',
					'singular_name' => 'Khách gửi form',
					'edit_item'     => 'Chi tiết',
					'not_found'     => 'Chưa có ai gửi form.',
				),
				'public'          => false,
				'show_ui'         => true,
				'menu_icon'       => 'dashicons-email-alt',
				'menu_position'   => 3,
				'supports'        => array( 'title' ),
				'capability_type' => 'page',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}
);

add_action( 'wp_ajax_us_ajax_cform', 'byd_dl_handle_form' );
add_action( 'wp_ajax_nopriv_us_ajax_cform', 'byd_dl_handle_form' );

function byd_dl_handle_form() {
	// phpcs:disable WordPress.Security.NonceVerification -- form công khai trên trang tĩnh.
	$forms = json_decode( (string) file_get_contents( get_template_directory() . '/data/forms.json' ), true );
	$key   = absint( $_POST['post_id'] ?? 0 ) . '-' . absint( $_POST['form_index'] ?? 0 );
	if ( ! isset( $forms[ $key ] ) ) {
		wp_send_json_error( 'Biểu mẫu không hợp lệ. Vui lòng tải lại trang.' );
	}

	$ip_key = 'byd_dl_f_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 20 ) {
		wp_send_json_error( 'Bạn đã gửi quá nhiều lần. Vui lòng thử lại sau ít phút hoặc gọi hotline.' );
	}

	$rows   = array();
	$errors = array();
	$file   = null;
	foreach ( $forms[ $key ] as $name => $field ) {
		if ( $field['file'] ) {
			if ( ! empty( $_FILES[ $name ]['name'] ) ) {
				$file = $_FILES[ $name ]; // phpcs:ignore
				$err  = byd_dl_check_cv( $file );
				if ( $err ) {
					$errors[ $name ] = array( 'error_message' => $err );
				}
			}
			continue;
		}
		$raw   = $_POST[ $name ] ?? ''; // phpcs:ignore
		$raw   = is_array( $raw ) ? implode( ', ', array_filter( $raw, 'is_scalar' ) ) : $raw;
		$value = mb_substr( sanitize_textarea_field( wp_unslash( $raw ) ), 0, 2000 );
		if ( $field['required'] && '' === $value ) {
			$errors[ $name ] = array( 'error_message' => 'Vui lòng điền mục này' );
		}
		if ( false === strpos( $name, '_agreement_' ) ) {
			$rows[ $field['label'] ] = $value;
		}
	}
	if ( $errors ) {
		wp_send_json_error( $errors );
	}
	set_transient( $ip_key, $count + 1, 10 * MINUTE_IN_SECONDS );

	$rows['Gửi từ trang'] = esc_url_raw( wp_get_raw_referer() ?: '' );
	$names                = array_values( $rows );
	$id                   = wp_insert_post(
		wp_slash(
			array(
				'post_type'   => 'byd_lead',
				'post_status' => 'private',
				'post_title'  => trim( ( $names[0] ?? '' ) . ' - ' . ( $names[1] ?? '' ), ' -' ),
			)
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		wp_send_json_error( 'Chưa gửi được. Vui lòng thử lại hoặc gọi hotline.' );
	}
	update_post_meta( $id, '_byd_rows', wp_slash( $rows ) );
	if ( $file ) {
		$saved = byd_dl_store_cv( $file );
		if ( ! $saved ) {
			wp_delete_post( $id, true );
			wp_send_json_error( 'Chưa tải được CV lên. Vui lòng thử lại.' );
		}
		update_post_meta( $id, '_byd_cv', $saved );
		update_post_meta( $id, '_byd_cv_name', sanitize_file_name( $file['name'] ) );
	}

	$to = byd_dl_config()['email_nhan_form'];
	if ( is_email( $to ) ) {
		$body = '';
		foreach ( $rows as $k => $v ) {
			$body .= $k . ': ' . $v . "\n";
		}
		wp_mail( $to, 'Khách gửi form từ website BYD VIG Đà Lạt', $body );
	}
	wp_send_json_success( 'Cảm ơn bạn! Thông tin đã được gửi. Chúng tôi sẽ liên hệ lại sớm nhất.' );
	// phpcs:enable
}

function byd_dl_check_cv( $file ) {
	if ( UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return 'Không tải được tệp, vui lòng chọn lại.';
	}
	if ( $file['size'] > BYD_DL_CV_MAX ) {
		return 'Tệp không được lớn hơn 10 MB.';
	}
	if ( 'pdf' !== strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) ) || '%PDF-' !== file_get_contents( $file['tmp_name'], false, null, 0, 5 ) ) { // phpcs:ignore
		return 'Chỉ nhận tệp PDF.';
	}
	return '';
}

/** CV là dữ liệu cá nhân: lưu ở thư mục chặn truy cập trực tiếp, tên ngẫu nhiên. */
function byd_dl_cv_dir() {
	$dir = wp_upload_dir()['basedir'] . '/byd-cv';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/.htaccess', "Require all denied\n" ); // phpcs:ignore
		file_put_contents( $dir . '/index.php', "<?php\n" ); // phpcs:ignore
	}
	return $dir;
}

function byd_dl_store_cv( $file ) {
	$name = wp_generate_password( 32, false ) . '.pdf';
	return move_uploaded_file( $file['tmp_name'], byd_dl_cv_dir() . '/' . $name ) ? $name : '';
}

add_action(
	'admin_post_byd_dl_cv',
	function () {
		$id = absint( $_GET['lead'] ?? 0 );
		check_admin_referer( 'byd_dl_cv_' . $id );
		$name = basename( (string) get_post_meta( $id, '_byd_cv', true ) );
		$path = byd_dl_cv_dir() . '/' . $name;
		if ( ! current_user_can( 'edit_post', $id ) || '' === $name || ! is_file( $path ) ) {
			wp_die( 'Không tìm thấy tệp.', '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: attachment; filename="cv-' . $id . '.pdf"' );
		readfile( $path ); // phpcs:ignore
		exit;
	}
);

add_action(
	'before_delete_post',
	function ( $id ) {
		$name = basename( (string) get_post_meta( $id, '_byd_cv', true ) );
		if ( 'byd_lead' === get_post_type( $id ) && '' !== $name ) {
			wp_delete_file( byd_dl_cv_dir() . '/' . $name );
		}
	}
);

add_action(
	'add_meta_boxes_byd_lead',
	function () {
		add_meta_box(
			'byd_lead_rows',
			'Nội dung khách gửi',
			function ( $post ) {
				echo '<table class="widefat striped">';
				foreach ( (array) get_post_meta( $post->ID, '_byd_rows', true ) as $k => $v ) {
					echo '<tr><th style="width:220px">' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
				}
				if ( get_post_meta( $post->ID, '_byd_cv', true ) ) {
					$url = wp_nonce_url( admin_url( 'admin-post.php?action=byd_dl_cv&lead=' . $post->ID ), 'byd_dl_cv_' . $post->ID );
					echo '<tr><th>CV</th><td><a href="' . esc_url( $url ) . '">Tải ' . esc_html( get_post_meta( $post->ID, '_byd_cv_name', true ) ) . '</a></td></tr>';
				}
				echo '</table>';
			},
			'byd_lead',
			'normal',
			'high'
		);
	}
);
