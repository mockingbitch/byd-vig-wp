<?php
/** Theme BYD VIG Đà Lạt. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/inc/render.php';
require_once __DIR__ . '/inc/forms.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
	}
);
