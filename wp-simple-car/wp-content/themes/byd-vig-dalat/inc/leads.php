<?php
/** wp-admin > Yêu cầu khách: đăng ký lái thử, hồ sơ ứng tuyển, liên hệ, trả góp. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function byd_lead_types() {
	return array(
		'lai-thu'    => 'Đăng ký lái thử',
		'tuyen-dung' => 'Hồ sơ ứng tuyển',
		'lien-he'    => 'Liên hệ, báo giá',
		'tra-gop'    => 'Hỏi trả góp',
	);
}

function byd_lead_statuses() {
	return array(
		'moi'        => array( 'Mới', '#b32d2e' ),
		'da-lien-he' => array( 'Đã liên hệ', '#8a5a00' ),
		'hoan-tat'   => array( 'Hoàn tất', '#00701a' ),
		'huy'        => array( 'Hủy, không phù hợp', '#50575e' ),
	);
}

/** Form trên website => loại yêu cầu. */
function byd_lead_type_of_form( $form ) {
	$map = array(
		'1247-1' => 'lai-thu',
		'842-1'  => 'lai-thu',
		'1386-1' => 'tuyen-dung',
		'843-1'  => 'tra-gop',
	);
	return $map[ $form ] ?? 'lien-he';
}

/** Lấy giá trị đầu tiên có trong các nhãn cho trước. */
function byd_lead_value( $id, $nhan ) {
	$rows = (array) get_post_meta( $id, '_byd_rows', true );
	foreach ( (array) $nhan as $n ) {
		if ( ! empty( $rows[ $n ] ) ) {
			return (string) $rows[ $n ];
		}
	}
	return '';
}
function byd_lead_phone( $id ) {
	return byd_lead_value( $id, array( 'Số điện thoại/ Zalo', 'Liên hệ' ) );
}
function byd_lead_detail( $id ) {
	if ( 'tuyen-dung' === get_post_meta( $id, '_byd_loai', true ) ) {
		return byd_lead_value( $id, 'Chọn vị trí' );
	}
	return byd_lead_value( $id, array( 'Dòng xe đăng ký lái thử', 'Dòng xe đang quan tâm' ) );
}
function byd_lead_schedule( $id ) {
	return trim( byd_lead_value( $id, 'Ngày lái thử' ) . ' ' . byd_lead_value( $id, array( 'Thời gian', 'Thời gian lái thử' ) ) );
}
function byd_lead_status( $id ) {
	$s = (string) get_post_meta( $id, '_byd_tinh_trang', true );
	return isset( byd_lead_statuses()[ $s ] ) ? $s : 'moi';
}
function byd_lead_cv_link( $id ) {
	if ( ! get_post_meta( $id, '_byd_cv', true ) ) {
		return '';
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=byd_dl_cv&lead=' . $id ), 'byd_dl_cv_' . $id );
	return '<a href="' . esc_url( $url ) . '">Tải CV</a>';
}
function byd_lead_phone_links( $phone ) {
	$so = preg_replace( '/\D/', '', $phone );
	if ( strlen( $so ) < 9 ) {
		return esc_html( $phone );
	}
	return '<a href="tel:' . esc_attr( $so ) . '">' . esc_html( $phone ) . '</a> · <a href="https://zalo.me/' . esc_attr( $so ) . '" target="_blank" rel="noopener">Zalo</a>';
}

/** Số yêu cầu mới theo loại. */
function byd_lead_new_counts() {
	global $wpdb;
	static $c = null;
	if ( null === $c ) {
		$c    = array_fill_keys( array_keys( byd_lead_types() ), 0 );
		$rows = $wpdb->get_results( "SELECT l.meta_value loai, COUNT(*) n FROM $wpdb->posts p JOIN $wpdb->postmeta l ON l.post_id = p.ID AND l.meta_key = '_byd_loai' JOIN $wpdb->postmeta t ON t.post_id = p.ID AND t.meta_key = '_byd_tinh_trang' AND t.meta_value = 'moi' WHERE p.post_type = 'byd_lead' AND p.post_status = 'private' GROUP BY l.meta_value" ); // phpcs:ignore
		foreach ( $rows as $r ) {
			$c[ $r->loai ] = (int) $r->n;
		}
	}
	return $c;
}

if ( ! is_admin() ) {
	return;
}

/* ---------- Menu ---------- */

add_action(
	'admin_menu',
	function () {
		global $menu, $submenu;
		$dem  = byd_lead_new_counts();
		$tong = array_sum( $dem );
		$so   = function ( $n ) {
			return $n ? ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>' : '';
		};
		foreach ( (array) $menu as $i => $m ) {
			if ( 'edit.php?post_type=byd_lead' === $m[2] ) {
				$menu[ $i ][0] .= $so( $tong ); // phpcs:ignore
			}
		}
		foreach ( byd_lead_types() as $k => $ten ) {
			add_submenu_page( 'edit.php?post_type=byd_lead', $ten, $ten . $so( $dem[ $k ] ), 'edit_pages', 'edit.php?post_type=byd_lead&loai=' . $k );
		}
	},
	20
);
add_filter(
	'submenu_file',
	function ( $file ) {
		$loai = sanitize_key( $_GET['loai'] ?? '' ); // phpcs:ignore
		return 'byd_lead' === ( $GLOBALS['typenow'] ?? '' ) && isset( byd_lead_types()[ $loai ] ) ? 'edit.php?post_type=byd_lead&loai=' . $loai : $file;
	}
);

/* ---------- Danh sách ---------- */

add_filter(
	'manage_byd_lead_posts_columns',
	function () {
		return array(
			'cb'         => '<input type="checkbox">',
			'title'      => 'Khách',
			'dien_thoai' => 'Điện thoại',
			'loai'       => 'Loại',
			'chi_tiet'   => 'Xe / vị trí',
			'lich'       => 'Lịch hẹn / CV',
			'tinh_trang' => 'Tình trạng',
			'gui'        => 'Gửi lúc',
		);
	}
);
add_filter(
	'manage_edit-byd_lead_sortable_columns',
	function () {
		return array( 'gui' => array( 'date', true ) );
	}
);
add_action(
	'manage_byd_lead_posts_custom_column',
	function ( $col, $id ) {
		$loai = (string) get_post_meta( $id, '_byd_loai', true );
		if ( 'dien_thoai' === $col ) {
			echo byd_lead_phone_links( byd_lead_phone( $id ) ); // phpcs:ignore -- đã escape trong hàm.
		} elseif ( 'loai' === $col ) {
			echo esc_html( byd_lead_types()[ $loai ] ?? '–' );
		} elseif ( 'chi_tiet' === $col ) {
			echo esc_html( byd_lead_detail( $id ) ?: '–' );
		} elseif ( 'lich' === $col ) {
			echo 'tuyen-dung' === $loai ? ( byd_lead_cv_link( $id ) ?: 'Không gửi CV' ) : esc_html( byd_lead_schedule( $id ) ?: '–' ); // phpcs:ignore
		} elseif ( 'tinh_trang' === $col ) {
			list( $ten, $mau ) = byd_lead_statuses()[ byd_lead_status( $id ) ];
			echo '<strong style="color:' . esc_attr( $mau ) . '">' . esc_html( $ten ) . '</strong>';
			$ghi = (string) get_post_meta( $id, '_byd_ghi_chu', true );
			echo $ghi ? '<br><span class="description">' . esc_html( wp_trim_words( $ghi, 12 ) ) . '</span>' : '';
		} elseif ( 'gui' === $col ) {
			echo esc_html( get_post_time( 'd/m/Y H:i', false, $id ) );
		}
	},
	10,
	2
);
add_filter(
	'display_post_states',
	function ( $s, $post ) {
		return 'byd_lead' === $post->post_type ? array() : $s;
	},
	10,
	2
);
add_filter(
	'private_title_format',
	function ( $f, $post ) {
		return 'byd_lead' === $post->post_type ? '%s' : $f;
	},
	10,
	2
);
add_filter(
	'views_edit-byd_lead',
	function ( $v ) {
		unset( $v['private'], $v['mine'] );
		return $v;
	}
);
add_action(
	'restrict_manage_posts',
	function ( $type ) {
		if ( 'byd_lead' !== $type ) {
			return;
		}
		$loai = sanitize_key( $_GET['loai'] ?? '' ); // phpcs:ignore
		$tt   = sanitize_key( $_GET['tinh_trang'] ?? '' ); // phpcs:ignore
		echo '<label class="screen-reader-text" for="byd-loai">Loại</label><select id="byd-loai" name="loai"><option value="">Mọi loại</option>';
		foreach ( byd_lead_types() as $k => $ten ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $loai, $k, false ) . '>' . esc_html( $ten ) . '</option>';
		}
		echo '</select><label class="screen-reader-text" for="byd-tt">Tình trạng</label><select id="byd-tt" name="tinh_trang"><option value="">Mọi tình trạng</option>';
		foreach ( byd_lead_statuses() as $k => $x ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $tt, $k, false ) . '>' . esc_html( $x[0] ) . '</option>';
		}
		echo '</select>';
	}
);
add_action(
	'manage_posts_extra_tablenav',
	function ( $vi_tri ) {
		if ( 'top' !== $vi_tri || 'byd_lead' !== ( $GLOBALS['typenow'] ?? '' ) ) {
			return;
		}
		$arg = array_filter( array( 'action' => 'byd_lead_xuat', 'loai' => sanitize_key( $_GET['loai'] ?? '' ), 'tinh_trang' => sanitize_key( $_GET['tinh_trang'] ?? '' ) ) ); // phpcs:ignore
		echo '<div class="alignleft actions"><a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( $arg, admin_url( 'admin-post.php' ) ), 'byd_lead_xuat' ) ) . '">Xuất Excel (CSV)</a></div>';
	}
);

/** Điều kiện lọc theo loại và tình trạng lấy từ địa chỉ trang. */
function byd_lead_meta_query() {
	$q    = array();
	$loai = sanitize_key( $_GET['loai'] ?? '' ); // phpcs:ignore
	$tt   = sanitize_key( $_GET['tinh_trang'] ?? '' ); // phpcs:ignore
	if ( isset( byd_lead_types()[ $loai ] ) ) {
		$q[] = array( 'key' => '_byd_loai', 'value' => $loai );
	}
	if ( isset( byd_lead_statuses()[ $tt ] ) ) {
		$q[] = array( 'key' => '_byd_tinh_trang', 'value' => $tt );
	}
	return $q;
}
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( $q->is_main_query() && 'byd_lead' === $q->get( 'post_type' ) ) {
			$q->set( 'meta_query', byd_lead_meta_query() );
		}
	}
);

add_filter(
	'bulk_actions-edit-byd_lead',
	function ( $a ) {
		unset( $a['edit'] );
		foreach ( byd_lead_statuses() as $k => $x ) {
			$a[ 'byd_tt_' . $k ] = 'Chuyển sang: ' . $x[0];
		}
		return $a;
	}
);
add_filter(
	'handle_bulk_actions-edit-byd_lead',
	function ( $url, $action, $ids ) {
		$k = 0 === strpos( $action, 'byd_tt_' ) ? substr( $action, 7 ) : '';
		if ( isset( byd_lead_statuses()[ $k ] ) ) {
			foreach ( $ids as $id ) {
				if ( current_user_can( 'edit_post', $id ) && 'byd_lead' === get_post_type( $id ) ) {
					update_post_meta( $id, '_byd_tinh_trang', $k );
				}
			}
			$url = add_query_arg( 'byd_da_doi', count( $ids ), $url );
		}
		return $url;
	},
	10,
	3
);
add_action(
	'admin_notices',
	function () {
		if ( 'byd_lead' === ( $GLOBALS['typenow'] ?? '' ) && isset( $_GET['byd_da_doi'] ) ) { // phpcs:ignore
			echo '<div class="notice notice-success is-dismissible"><p>Đã đổi tình trạng ' . absint( $_GET['byd_da_doi'] ) . ' yêu cầu.</p></div>'; // phpcs:ignore
		}
	}
);
add_filter(
	'post_row_actions',
	function ( $a, $post ) {
		if ( 'byd_lead' === $post->post_type ) {
			unset( $a['inline hide-if-no-js'], $a['view'] );
			if ( isset( $a['edit'] ) ) {
				$a['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">Xem chi tiết</a>';
			}
		}
		return $a;
	},
	10,
	2
);

/* ---------- Chi tiết ---------- */

add_action(
	'add_meta_boxes_byd_lead',
	function () {
		remove_meta_box( 'submitdiv', 'byd_lead', 'side' );
		remove_meta_box( 'slugdiv', 'byd_lead', 'normal' );
		add_meta_box(
			'byd_lead_rows',
			'Nội dung khách gửi',
			function ( $post ) {
				$loai = (string) get_post_meta( $post->ID, '_byd_loai', true );
				echo '<table class="widefat striped"><tr><th scope="row" style="width:220px">Loại</th><td>' . esc_html( byd_lead_types()[ $loai ] ?? '–' ) . '</td></tr>';
				echo '<tr><th scope="row">Gửi lúc</th><td>' . esc_html( get_post_time( 'd/m/Y H:i', false, $post ) ) . '</td></tr>';
				$sdt = byd_lead_phone( $post->ID );
				foreach ( (array) get_post_meta( $post->ID, '_byd_rows', true ) as $k => $v ) {
					$x = '' !== $sdt && $v === $sdt ? byd_lead_phone_links( $v ) : nl2br( esc_html( $v ) );
					echo '<tr><th scope="row">' . esc_html( $k ) . '</th><td>' . $x . '</td></tr>'; // phpcs:ignore -- đã escape.
				}
				$cv = byd_lead_cv_link( $post->ID );
				echo $cv ? '<tr><th scope="row">CV</th><td>' . $cv . ' (' . esc_html( get_post_meta( $post->ID, '_byd_cv_name', true ) ) . ')</td></tr>' : ''; // phpcs:ignore
				echo '</table>';
			},
			'byd_lead',
			'normal',
			'high'
		);
		add_meta_box(
			'byd_lead_xu_ly',
			'Xử lý',
			function ( $post ) {
				wp_nonce_field( 'byd_lead_luu', 'byd_lead_nonce' );
				echo '<input type="hidden" name="post_status" value="private"><p><label for="byd-tinh-trang"><strong>Tình trạng</strong></label><br><select id="byd-tinh-trang" name="byd_tinh_trang" style="width:100%">';
				foreach ( byd_lead_statuses() as $k => $x ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( byd_lead_status( $post->ID ), $k, false ) . '>' . esc_html( $x[0] ) . '</option>';
				}
				echo '</select></p><p><label for="byd-ghi-chu"><strong>Ghi chú nội bộ</strong></label><br><textarea id="byd-ghi-chu" name="byd_ghi_chu" rows="5" style="width:100%">' . esc_textarea( get_post_meta( $post->ID, '_byd_ghi_chu', true ) ) . '</textarea></p>';
				submit_button( 'Lưu', 'primary', 'save', false );
				if ( current_user_can( 'delete_post', $post->ID ) ) {
					echo ' &nbsp; <a class="submitdelete" style="color:#b32d2e" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">Bỏ vào thùng rác</a>';
				}
			},
			'byd_lead',
			'side',
			'high'
		);
	}
);
add_action(
	'save_post_byd_lead',
	function ( $id ) {
		if ( ! isset( $_POST['byd_lead_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['byd_lead_nonce'] ), 'byd_lead_luu' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$tt = sanitize_key( $_POST['byd_tinh_trang'] ?? '' );
		if ( isset( byd_lead_statuses()[ $tt ] ) ) {
			update_post_meta( $id, '_byd_tinh_trang', $tt );
		}
		update_post_meta( $id, '_byd_ghi_chu', wp_slash( mb_substr( sanitize_textarea_field( wp_unslash( $_POST['byd_ghi_chu'] ?? '' ) ), 0, 5000 ) ) );
	}
);

/* ---------- Xuất CSV ---------- */

/** Ô CSV: chặn công thức do khách nhập, giữ số 0 đầu của số điện thoại khi mở bằng Excel. */
function byd_lead_csv( $v ) {
	$v = str_replace( array( "\r\n", "\r", "\n" ), ' ', (string) $v );
	if ( preg_match( '/^0\d{8,10}$/', $v ) ) {
		return '="' . $v . '"';
	}
	return preg_match( '/^[=+\-@\t]/', $v ) ? "'" . $v : $v;
}
add_action(
	'admin_post_byd_lead_xuat',
	function () {
		check_admin_referer( 'byd_lead_xuat' );
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( 'Bạn không có quyền xuất dữ liệu.', '', array( 'response' => 403 ) );
		}
		$ids = get_posts( array( 'post_type' => 'byd_lead', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => byd_lead_meta_query() ) ); // phpcs:ignore
		$cot = array();
		foreach ( $ids as $id ) {
			foreach ( array_keys( (array) get_post_meta( $id, '_byd_rows', true ) ) as $k ) {
				$cot[ $k ] = true;
			}
		}
		$cot = array_keys( $cot );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="yeu-cau-khach-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$f = fopen( 'php://output', 'w' ); // phpcs:ignore
		fwrite( $f, "\xEF\xBB\xBF" ); // phpcs:ignore -- để Excel đọc đúng tiếng Việt.
		fputcsv( $f, array_merge( array( 'Gửi lúc', 'Loại', 'Tình trạng' ), $cot, array( 'Có CV', 'Ghi chú' ) ), ',', '"', '' );
		foreach ( $ids as $id ) {
			$r    = (array) get_post_meta( $id, '_byd_rows', true );
			$dong = array( get_post_time( 'd/m/Y H:i', false, $id ), byd_lead_types()[ get_post_meta( $id, '_byd_loai', true ) ] ?? '', byd_lead_statuses()[ byd_lead_status( $id ) ][0] );
			foreach ( $cot as $k ) {
				$dong[] = $r[ $k ] ?? '';
			}
			$dong[] = get_post_meta( $id, '_byd_cv', true ) ? 'Có' : '';
			$dong[] = get_post_meta( $id, '_byd_ghi_chu', true );
			fputcsv( $f, array_map( 'byd_lead_csv', $dong ), ',', '"', '' );
		}
		exit;
	}
);
