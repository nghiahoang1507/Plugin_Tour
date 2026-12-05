<?php
/**
 * Tour archive (classic themes). Override: yourtheme/tour-booking/archive-tour.php
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

tbk_get_header();

global $wp_query;
$filters = TBK_Frontend::request_filters();
$term    = is_tax() ? get_queried_object() : null;
$title   = $term ? $term->name : post_type_archive_title( '', false );
$hero_id = $term ? (int) get_term_meta( $term->term_id, 'tbk_image_id', true ) : 0;
if ( ! $hero_id ) {
	$hero_id = (int) tbk_get_option( 'archive_image_id' );
}
$hero_id = (int) apply_filters( 'tbk_archive_hero_image', $hero_id, $term );
?>
<main id="primary" class="tbk-main tbk tbk-archive">
	<section class="tbk-hero<?php echo $hero_id ? ' has-image' : ''; ?>">
		<?php if ( $hero_id ) : ?>
			<?php echo wp_get_attachment_image( $hero_id, 'full', false, array( 'class' => 'tbk-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?>
		<?php endif; ?>
		<div class="tbk-hero__inner tbk-container">
			<h1 class="tbk-hero__title"><?php echo esc_html( $title ); ?></h1>
			<?php if ( $term && $term->description ) : ?>
				<p class="tbk-hero__lead"><?php echo esc_html( wp_strip_all_tags( $term->description ) ); ?></p>
			<?php else : ?>
				<p class="tbk-hero__lead"><?php echo esc_html( apply_filters( 'tbk_archive_lead', __( 'Pick a destination and date – we will show tours with seats available.', 'tour-booking' ) ) ); ?></p>
			<?php endif; ?>
			<?php
			echo tbk_get_template_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				'parts/search-form.php',
				array(
					'action'  => $term ? get_term_link( $term ) : get_post_type_archive_link( TBK_Post_Types::POST_TYPE ),
					'filters' => $filters,
					'style'   => 'hero',
				)
			);
			?>
		</div>
	</section>

	<div class="tbk-container">
		<?php
		echo tbk_get_template_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'parts/tour-grid.php',
			array(
				'query'   => $wp_query,
				'filters' => $filters,
				'atts'    => array(
					'columns'    => 3,
					'filters'    => 'yes',
					'pagination' => 'yes',
				),
			)
		);
		?>
	</div>
</main>
<?php
tbk_get_footer();
