<?php
/** wp-admin > Sản phẩm: danh sách xe và màn hình sửa từng xe. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const BYD_XE_QUYEN   = 'edit_pages';
const BYD_DL_GIA_MIN = 100000000;
const BYD_DL_GIA_MAX = 10000000000;

add_action(
	'admin_menu',
	function () {
		$man = add_menu_page( 'Sản phẩm', 'Sản phẩm', BYD_XE_QUYEN, 'byd-san-pham', 'byd_xe_admin_page', 'dashicons-car', 3 );
		add_action(
			'admin_print_scripts-' . $man,
			function () {
				wp_enqueue_media();
				wp_enqueue_editor();
				$v = filemtime( get_template_directory() . '/assets/san-pham.js' );
				wp_enqueue_script( 'byd-san-pham', get_template_directory_uri() . '/assets/san-pham.js', array( 'jquery', 'media-editor', 'editor', 'jquery-ui-sortable' ), $v, true );
				wp_localize_script( 'byd-san-pham', 'BYD_XE', array( 'css' => get_template_directory_uri() . '/assets/soan-thao.css?v=1' ) );
				wp_enqueue_style( 'byd-san-pham', get_template_directory_uri() . '/assets/san-pham.css', array(), filemtime( get_template_directory() . '/assets/san-pham.css' ) );
			}
		);
	}
);

/** Trong ô soạn thảo, đường dẫn phải là thật để thấy ảnh; khi lưu đổi lại thành thẻ. */
function byd_xe_to_editor( $html ) {
	return str_replace( array( '{{A}}', '{{H}}/' ), array( byd_dl_asset_path(), '/' ), $html );
}
function byd_xe_from_editor( $html ) {
	$html = byd_dl_bo_ten_mien( $html );
	return str_replace( byd_dl_asset_path() . '/wp-content/', '{{A}}/wp-content/', $html );
}

/* ---------- Lưu ---------- */

/** Mã ảnh hợp lệ: số của ảnh trong Thư viện, hoặc ảnh có sẵn trong theme. Sai thì trả về ''. */
function byd_xe_clean_media( $v, $kieu = 'image' ) {
	$v = is_scalar( $v ) ? trim( (string) $v ) : '';
	if ( ctype_digit( $v ) ) {
		$mime = (string) get_post_mime_type( (int) $v );
		return ( 'image' === $kieu ? 0 === strpos( $mime, 'image/' ) : 'application/pdf' === $mime ) ? (int) $v : '';
	}
	return preg_match( '#^wp-content/uploads/[^<>"\'\\\\]+$#u', $v ) && false === strpos( $v, '..' ) && is_file( get_template_directory() . '/assets/' . $v ) ? $v : '';
}

/** Làm sạch một vùng. Trả về null nếu không hợp lệ. */
function byd_xe_clean( $kieu, $v ) {
	$chu = function ( $x ) {
		return is_scalar( $x ) ? mb_substr( sanitize_text_field( (string) $x ), 0, 500 ) : '';
	};
	if ( 'html' === $kieu && is_string( $v ) ) {
		$v = byd_xe_from_editor( $v );
		return current_user_can( 'unfiltered_html' ) ? $v : wp_kses_post( $v );
	}
	if ( 'chu' === $kieu ) {
		return '' === $chu( $v ) ? null : $chu( $v );
	}
	if ( 'anh' === $kieu || 'nen' === $kieu ) {
		$a = byd_xe_clean_media( $v );
		return '' === $a ? null : $a;
	}
	if ( ! is_array( $v ) ) {
		return null;
	}
	if ( 'tep' === $kieu ) {
		$t = byd_xe_clean_media( $v['tep'] ?? '', 'pdf' );
		return '' === $t || '' === $chu( $v['nhan'] ?? '' ) ? null : array( 'tep' => $t, 'nhan' => $chu( $v['nhan'] ) );
	}
	if ( 'so' === $kieu ) {
		$giu = function ( $x ) { // Giữ khoảng trắng đầu, ví dụ " km".
			return is_scalar( $x ) ? mb_substr( preg_replace( '/\s+/u', ' ', strip_tags( (string) $x ) ), 0, 40 ) : ''; // phpcs:ignore -- wp_strip_all_tags() cắt mất khoảng trắng đầu.
		};
		$so = $chu( $v['so'] ?? '' );
		return preg_match( '/^\d+(?:[.,]\d+)*$/', $so ) ? array( 'truoc' => $giu( $v['truoc'] ?? '' ), 'so' => $so, 'sau' => $giu( $v['sau'] ?? '' ), 'ten' => $chu( $v['ten'] ?? '' ) ) : null;
	}
	if ( 'bo-anh' === $kieu ) {
		$v = array_values( array_filter( array_map( 'byd_xe_clean_media', $v ), function ( $x ) {
			return '' !== $x;
		} ) );
		return $v ? $v : null;
	}
	return null;
}

/** Đọc ô giá. Trả về array( giá mới của xe theo khóa, lỗi ). */
function byd_xe_read_prices( $slug, $post ) {
	$xe  = byd_dl_cars()[ $slug ];
	$cu  = byd_dl_saved()['gia'][ $slug ] ?? array();
	$moi = array();
	$loi = array();
	foreach ( $xe['ban'] as $k => $ban ) {
		$o = array( $k => array( $ban[1], 'Giá bán' ) );
		if ( isset( $ban[2] ) ) {
			$o[ $k . '_ny' ] = array( $ban[2], 'Giá niêm yết' );
		}
		foreach ( $o as $khoa => $x ) {
			$raw = is_string( $post[ $khoa ] ?? '' ) ? trim( $post[ $khoa ] ?? '' ) : '';
			if ( '' === $raw ) {
				continue; // Để trống = về giá ban đầu.
			}
			$n = preg_match( '/^[\d. ]+$/', $raw ) ? (int) preg_replace( '/\D/', '', $raw ) : 0;
			if ( $n < BYD_DL_GIA_MIN || $n > BYD_DL_GIA_MAX ) {
				$loi[] = trim( $x[1] . ' ' . $ban[0] ) . ': phải là số đồng từ 100.000.000 đến 10.000.000.000, giữ giá cũ.';
				$n     = (int) ( $cu[ $khoa ] ?? $x[0] );
			}
			if ( $n !== $x[0] ) {
				$moi[ $khoa ] = $n;
			}
		}
	}
	return array( $moi, $loi );
}

add_action(
	'admin_post_byd_xe_luu',
	function () {
		$slug = sanitize_key( $_POST['xe'] ?? '' ); // phpcs:ignore -- nonce kiểm tra ngay bên dưới.
		if ( ! current_user_can( BYD_XE_QUYEN ) ) {
			wp_die( 'Bạn không có quyền sửa mục này.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'byd_xe_' . $slug );
		if ( ! isset( byd_dl_cars()[ $slug ] ) ) {
			wp_die( 'Không có xe này.', '', array( 'response' => 404 ) );
		}
		$loi = array();
		$luu = byd_xe_saved( $slug );

		// 1. Giá. Con số trong những đoạn đã sửa cũng phải đổi theo.
		$gia_cu             = byd_dl_car_prices( $slug );
		list( $gia, $e )    = byd_xe_read_prices( $slug, (array) wp_unslash( $_POST['gia'] ?? array() ) ); // phpcs:ignore
		$loi                = array_merge( $loi, $e );
		$chung              = byd_dl_saved();
		$chung['gia']       = $chung['gia'] ?? array();
		$chung['gia'][ $slug ] = $gia;
		$chung['gia']       = array_filter( $chung['gia'] );
		update_option( 'byd_dl_settings', $chung );
		$map = byd_dl_price_map( $slug, $gia_cu, byd_dl_car_prices( $slug ) );
		$doi = function ( $x ) use ( $map ) {
			return is_string( $x ) ? byd_dl_replace_numbers( $x, $map ) : $x;
		};

		// 2. Nội dung. Trình duyệt chỉ gửi những ô người dùng đã sửa.
		$vung = byd_xe_fields( $slug );
		$post = (array) wp_unslash( $_POST['f'] ?? array() ); // phpcs:ignore -- làm sạch theo kiểu trong byd_xe_clean().
		foreach ( $vung as $ma => $f ) {
			if ( ! array_key_exists( $ma, $post ) ) {
				continue;
			}
			$v = byd_xe_clean( $f['kieu'], $post[ $ma ] );
			if ( null === $v ) {
				$loi[] = $f['nhom'] . ' › ' . $f['nhan'] . ': nội dung không hợp lệ hoặc để trống, giữ bản cũ.';
			} else {
				$luu[ $ma ] = $v;
			}
		}
		$general = byd_xe_general( $slug );
		foreach ( array( 'ten', 'slogan', 'seo_tieu_de', 'seo_mo_ta', 'the_anh' ) as $k ) {
			if ( ! isset( $_POST['g'][ $k ] ) || ! isset( $general[ $k ] ) ) {
				continue;
			}
			$v = byd_xe_clean( 'the_anh' === $k ? 'anh' : 'chu', wp_unslash( $_POST['g'][ $k ] ) ); // phpcs:ignore
			// So với nội dung gốc đã đổi giá và gọn khoảng trắng, để không ghi nhận nhầm ô chưa ai sửa.
			$goc = 'the_anh' === $k ? $general[ $k ] : byd_xe_clean( 'chu', $general[ $k ] );
			if ( null === $v || ( 'the_anh' === $k ? $v : $doi( $v ) ) === $goc ) {
				unset( $luu[ $k ] ); // Để trống = về nội dung gốc.
			} else {
				$luu[ $k ] = $v;
			}
		}
		if ( isset( $general['ten'] ) ) {
			if ( empty( $_POST['g']['an'] ) ) {
				unset( $luu['an'] );
			} else {
				$luu['an'] = 1;
			}
		}

		// 3. Đổi giá trong nội dung đã sửa, rồi bỏ những mục được yêu cầu trả về gốc.
		if ( $map ) {
			foreach ( $luu as $k => $v ) {
				if ( is_string( $v ) && ( in_array( $k, array( 'slogan', 'seo_tieu_de', 'seo_mo_ta' ), true ) || in_array( $vung[ $k ]['kieu'] ?? '', array( 'html', 'chu' ), true ) ) ) {
					$luu[ $k ] = $doi( $v );
				}
			}
		}
		foreach ( array_map( 'sanitize_key', (array) ( $_POST['ve_goc'] ?? array() ) ) as $k ) { // phpcs:ignore
			unset( $luu[ $k ] );
		}

		$luu['_luc'] = time();
		$luu['_ai']  = wp_get_current_user()->display_name;
		update_option( 'byd_xe_' . $slug, $luu, false );
		set_transient( 'byd_xe_loi_' . get_current_user_id(), $loi, 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=byd-san-pham&xe=' . $slug . '&da-luu=1' ) );
		exit;
	}
);

/* ---------- Giao diện ---------- */

function byd_xe_admin_page() {
	$slug = sanitize_key( $_GET['xe'] ?? '' ); // phpcs:ignore
	echo '<div class="wrap byd-xe">';
	isset( byd_dl_cars()[ $slug ] ) ? byd_xe_edit_screen( $slug ) : byd_xe_list_screen();
	echo '</div>';
}

function byd_xe_thumb( $v, $rong = 120 ) {
	$s = byd_xe_src( $v, 'full' );
	return $s ? '<img src="' . esc_url( $s[0] ) . '" alt="" loading="lazy" style="max-width:' . (int) $rong . 'px;height:auto">' : '';
}

function byd_xe_list_screen() {
	?>
	<h1>Sản phẩm</h1>
	<p>Chọn một xe để sửa giá, thông số, hình ảnh và nội dung trang.</p>
	<table class="widefat striped byd-xe-ds">
		<thead><tr><th scope="col">Ảnh</th><th scope="col">Xe</th><th scope="col">Giá bán</th><th scope="col">Trên menu</th><th scope="col">Sửa lần cuối</th></tr></thead>
		<tbody>
		<?php
		foreach ( byd_dl_cars() as $slug => $xe ) :
			$g   = byd_xe_general( $slug );
			$l   = byd_xe_saved( $slug );
			$sua = admin_url( 'admin.php?page=byd-san-pham&xe=' . $slug );
			$anh = $l['the_anh'] ?? ( $g['the_anh'] ?? '' );
			?>
			<tr>
				<td><?php echo byd_xe_thumb( $anh ); // phpcs:ignore ?></td>
				<td><a class="row-title" href="<?php echo esc_url( $sua ); ?>"><?php echo esc_html( $l['ten'] ?? ( $g['ten'] ?? $xe['ten'] ) ); ?></a>
					<div class="row-actions visible"><a href="<?php echo esc_url( $sua ); ?>">Sửa</a> | <a href="<?php echo esc_url( home_url( "/$slug/" ) ); ?>" target="_blank" rel="noopener">Xem trang</a></div></td>
				<td>
				<?php
				foreach ( byd_dl_car_prices( $slug ) as $k => $gia ) {
					echo '<div>' . esc_html( trim( $xe['ban'][ $k ][0] . ' ' . byd_dl_so( $gia[0] ) . ' đ' ) ) . '</div>';
				}
				?>
				</td>
				<td><?php echo esc_html( ! isset( $g['ten'] ) ? 'Không có' : ( empty( $l['an'] ) ? 'Đang hiện' : 'Đã ẩn' ) ); ?></td>
				<td><?php echo esc_html( isset( $l['_luc'] ) ? wp_date( 'd/m/Y H:i', $l['_luc'] ) . ' – ' . $l['_ai'] : 'Chưa sửa' ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/** Ô chọn ảnh. $name rỗng cho tới khi người dùng chọn ảnh khác. */
function byd_xe_media_input( $name, $v, $kieu = 'image' ) {
	?>
	<div class="byd-anh" data-kieu="<?php echo esc_attr( $kieu ); ?>">
		<div class="byd-anh-xem"><?php echo 'image' === $kieu ? byd_xe_thumb( $v, 260 ) : '<code>' . esc_html( ctype_digit( (string) $v ) ? basename( (string) get_attached_file( (int) $v ) ) : basename( $v ) ) . '</code>'; // phpcs:ignore ?></div>
		<input type="hidden" data-ten="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $v ); ?>">
		<button type="button" class="button byd-chon"><?php echo 'image' === $kieu ? 'Đổi ảnh' : 'Đổi tệp PDF'; ?></button>
	</div>
	<?php
}

function byd_xe_field_input( $ma, $f, $luu ) {
	$da_sua = array_key_exists( $ma, $luu );
	$v      = $da_sua ? $luu[ $ma ] : $f['goc'];
	$ten    = 'f[' . $ma . ']';
	$id     = 'byd-' . $ma;
	?>
	<div class="byd-o" data-kieu="<?php echo esc_attr( $f['kieu'] ); ?>">
		<div class="byd-o-dau">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $f['nhan'] ); ?></label>
			<?php if ( $da_sua ) : ?>
				<span class="byd-da-sua">Đã sửa</span>
				<label class="byd-ve-goc"><input type="checkbox" name="ve_goc[]" value="<?php echo esc_attr( $ma ); ?>"> Trả về nội dung gốc</label>
			<?php endif; ?>
		</div>
		<?php
		if ( 'chu' === $f['kieu'] ) {
			echo '<input type="text" class="large-text" id="' . esc_attr( $id ) . '" data-ten="' . esc_attr( $ten ) . '" value="' . esc_attr( $v ) . '">';
		} elseif ( 'html' === $f['kieu'] ) {
			echo '<div class="byd-xem-truoc">' . wp_kses_post( strtr( byd_xe_to_editor( preg_replace( '#<(style|script)\b.*?</\1>#s', '', $v ) ), byd_dl_tokens() ) ) . '</div>';
			echo '<textarea hidden rows="12" class="large-text" id="' . esc_attr( $id ) . '" data-ten="' . esc_attr( $ten ) . '">' . esc_textarea( byd_xe_to_editor( $v ) ) . '</textarea>';
			echo '<button type="button" class="button byd-soan">Sửa nội dung</button>';
		} elseif ( 'anh' === $f['kieu'] || 'nen' === $f['kieu'] ) {
			byd_xe_media_input( $ten, $v );
		} elseif ( 'tep' === $f['kieu'] ) {
			echo '<div class="byd-cum">';
			byd_xe_media_input( $ten . '[tep]', $v['tep'], 'pdf' );
			echo '<p><label>Chữ trên nút <input type="text" class="regular-text" data-ten="' . esc_attr( $ten ) . '[nhan]" value="' . esc_attr( $v['nhan'] ) . '"></label></p></div>';
		} elseif ( 'so' === $f['kieu'] ) {
			echo '<div class="byd-cum byd-so">';
			foreach ( array( 'truoc' => 'Chữ đứng trước', 'so' => 'Con số', 'sau' => 'Đơn vị', 'ten' => 'Tên chỉ số' ) as $k => $nhan ) {
				echo '<label>' . esc_html( $nhan ) . '<input type="text"' . ( 'so' === $k ? ' id="' . esc_attr( $id ) . '"' : '' ) . ' data-ten="' . esc_attr( $ten . '[' . $k . ']' ) . '" value="' . esc_attr( $v[ $k ] ) . '"></label>';
			}
			echo '</div>';
		} elseif ( 'bo-anh' === $f['kieu'] ) {
			echo '<ul class="byd-bo-anh" data-ten="' . esc_attr( $ten ) . '[]">';
			foreach ( $v as $a ) {
				$s = byd_xe_src( $a, 'thumbnail' );
				if ( $s ) {
					echo '<li data-v="' . esc_attr( $a ) . '"><img src="' . esc_url( $s[0] ) . '" alt=""><button type="button" class="byd-xoa" aria-label="Bỏ ảnh này">×</button></li>';
				}
			}
			echo '</ul><button type="button" class="button byd-them">Thêm ảnh</button> <span class="description">Kéo ảnh để đổi thứ tự.</span>';
		}
		?>
	</div>
	<?php
}

function byd_xe_edit_screen( $slug ) {
	$xe   = byd_dl_cars()[ $slug ];
	$luu  = byd_xe_saved( $slug );
	$g    = byd_xe_general( $slug );
	$vung = byd_xe_fields( $slug );
	$gia  = byd_dl_car_prices( $slug );
	$loi  = get_transient( 'byd_xe_loi_' . get_current_user_id() );
	delete_transient( 'byd_xe_loi_' . get_current_user_id() );
	$nhom = array();
	foreach ( $vung as $ma => $f ) {
		$nhom[ $f['nhom'] ][ $ma ] = $f;
	}
	$o = function ( $k, $nhan, $mo_ta = '', $dai = false ) use ( $luu, $g ) {
		if ( ! isset( $g[ $k ] ) ) {
			return;
		}
		$v = $luu[ $k ] ?? $g[ $k ];
		echo '<tr><th scope="row"><label for="byd-g-' . esc_attr( $k ) . '">' . esc_html( $nhan ) . '</label></th><td>';
		echo $dai ? '<textarea rows="3" class="large-text" id="byd-g-' . esc_attr( $k ) . '" name="g[' . esc_attr( $k ) . ']">' . esc_textarea( $v ) . '</textarea>' : '<input type="text" class="large-text" id="byd-g-' . esc_attr( $k ) . '" name="g[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '">';
		echo $mo_ta ? '<p class="description">' . esc_html( $mo_ta ) . '</p>' : '';
		echo '</td></tr>';
	};
	?>
	<h1>Sửa <?php echo esc_html( $luu['ten'] ?? ( $g['ten'] ?? $xe['ten'] ) ); ?></h1>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=byd-san-pham' ) ); ?>">← Tất cả sản phẩm</a> &nbsp;|&nbsp; <a href="<?php echo esc_url( home_url( "/$slug/" ) ); ?>" target="_blank" rel="noopener">Xem trang xe</a></p>
	<?php if ( isset( $_GET['da-luu'] ) ) : // phpcs:ignore ?>
		<div class="notice notice-success is-dismissible"><p>Đã lưu.</p></div>
	<?php endif; ?>
	<?php if ( $loi ) : ?>
		<div class="notice notice-error"><p><strong>Có mục chưa lưu được:</strong></p><ul class="byd-loi">
			<?php foreach ( (array) $loi as $l ) : ?>
				<li><?php echo esc_html( $l ); ?></li>
			<?php endforeach; ?>
		</ul></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="byd-xe-form">
		<input type="hidden" name="action" value="byd_xe_luu">
		<input type="hidden" name="xe" value="<?php echo esc_attr( $slug ); ?>">
		<?php wp_nonce_field( 'byd_xe_' . $slug ); ?>

		<h2>Giá bán</h2>
		<p>Nhập bằng đồng, ví dụ 756.000.000. Giá lăn bánh, trả góp và giá trên menu, trang chủ tự tính lại. Xóa trống thì về giá ban đầu.</p>
		<table class="form-table" role="presentation">
			<?php foreach ( $xe['ban'] as $k => $ban ) : ?>
				<tr>
					<th scope="row"><label for="byd-gia-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $ban[0] ? 'Bản ' . $ban[0] : 'Giá bán' ); ?></label></th>
					<td><input class="byd-gia" type="text" inputmode="numeric" id="byd-gia-<?php echo esc_attr( $k ); ?>" name="gia[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( byd_dl_so( $gia[ $k ][0] ) ); ?>"> đ
						<?php if ( isset( $ban[2] ) ) : ?>
							&nbsp; <label>Niêm yết <input class="byd-gia" type="text" inputmode="numeric" name="gia[<?php echo esc_attr( $k ); ?>_ny]" value="<?php echo esc_attr( byd_dl_so( $gia[ $k ][1] ) ); ?>"> đ</label>
						<?php endif; ?>
						<p class="description">Giá ban đầu <?php echo esc_html( byd_dl_so( $ban[1] ) ); ?> đ<?php
						$lb = byd_dl_on_road( $slug, $gia[ $k ][0], $gia[ $k ][1] );
						echo $lb ? esc_html( '. Lăn bánh tại Lâm Đồng đang hiện: ' . byd_dl_so( $lb ) . ' đ' ) : '';
						?>.</p></td>
				</tr>
			<?php endforeach; ?>
		</table>

		<?php if ( isset( $g['ten'] ) ) : ?>
			<h2>Trên menu và trang chủ</h2>
			<table class="form-table" role="presentation">
				<?php
				$o( 'ten', 'Tên xe' );
				$o( 'slogan', 'Slogan' );
				?>
				<tr><th scope="row">Ảnh xe</th><td><?php byd_xe_media_input( 'g[the_anh]', $luu['the_anh'] ?? $g['the_anh'] ); ?><p class="description">Nên dùng ảnh PNG nền trong, ngang, rộng từ 600px.</p></td></tr>
				<tr><th scope="row">Hiển thị</th><td><label><input type="checkbox" name="g[an]" value="1" <?php checked( ! empty( $luu['an'] ) ); ?>> Ẩn xe khỏi menu và trang chủ</label><p class="description">Trang xe vẫn mở được bằng đường dẫn trực tiếp.</p></td></tr>
			</table>
		<?php endif; ?>

		<h2>Tìm kiếm Google</h2>
		<table class="form-table" role="presentation">
			<?php
			$o( 'seo_tieu_de', 'Tiêu đề', 'Nên dưới 60 ký tự. Xóa trống thì về tiêu đề gốc.' );
			$o( 'seo_mo_ta', 'Mô tả', 'Nên dưới 160 ký tự.', true );
			?>
		</table>

		<h2>Nội dung trang xe</h2>
		<p>Bấm vào từng phần để mở. Mã dạng <code>{{KD}}</code> là hotline, website tự điền từ Cài đặt BYD. Máy tính trả góp và máy tính chi phí tự tính theo giá nên không có ở đây.</p>
		<?php foreach ( $nhom as $ten => $ds ) : ?>
			<details class="byd-nhom">
				<summary><?php echo esc_html( $ten ); ?> <span><?php
				$n = count( array_intersect_key( $ds, $luu ) );
				echo esc_html( count( $ds ) . ' mục' . ( $n ? ", $n đã sửa" : '' ) );
				?></span></summary>
				<?php
				foreach ( $ds as $ma => $f ) {
					byd_xe_field_input( $ma, $f, $luu );
				}
				?>
			</details>
		<?php endforeach; ?>
		<div class="byd-luu"><?php submit_button( 'Lưu thay đổi', 'primary large', 'submit', false ); ?> <span id="byd-dem" role="status"></span></div>
	</form>
	<?php
}
