<?php
/**
 * Single tour (classic themes). Override: yourtheme/tour-booking/single-tour.php
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

tbk_get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="primary" class="tbk-main">
		<?php
		echo tbk_get_template_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'parts/tour-layout.php',
			array(
				'tour'       => TBK_Tour_Meta::get_tour( get_the_ID() ),
				'content'    => apply_filters( 'the_content', get_the_content() ),
				'show_title' => true,
			)
		);
		?>
	</main>
	<?php
endwhile;

tbk_get_footer();
