<?php
/**
 * Fallback template. The landing page lives in front-page.php.
 *
 * @package Simple_Car
 */

get_header();
?>
<main class="section" id="main">
	<div class="container">
		<?php
		if ( have_posts() ) {
			while ( have_posts() ) {
				the_post();
				echo '<h1 class="sec-title">' . esc_html( get_the_title() ) . '</h1>';
				echo '<div class="lead">';
				the_content();
				echo '</div>';
			}
		} else {
			echo '<h1 class="sec-title">Simple Car</h1>';
			echo '<p class="lead text-center">Trang chủ hiển thị tại <a href="' . esc_url( home_url( '/' ) ) . '">đây</a>.</p>';
		}
		?>
	</div>
</main>
<?php
get_footer();
