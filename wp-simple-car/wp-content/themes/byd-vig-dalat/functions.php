<?php
/** Theme BYD VIG Đà Lạt. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/inc/prices.php';
require_once __DIR__ . '/inc/cars.php';
require_once __DIR__ . '/inc/render.php';
require_once __DIR__ . '/inc/forms.php';
require_once __DIR__ . '/inc/leads.php';
require_once __DIR__ . '/inc/news.php';
require_once __DIR__ . '/inc/import.php';
if ( is_admin() ) {
	require_once __DIR__ . '/inc/settings.php';
	require_once __DIR__ . '/inc/news-admin.php';
	require_once __DIR__ . '/inc/cars-admin.php';
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
	}
);
