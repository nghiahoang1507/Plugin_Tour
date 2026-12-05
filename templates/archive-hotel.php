<?php
/**
 * Hotel archive. Override: yourtheme/tour-booking/archive-hotel.php
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

tbk_get_header();

global $wp_query;
$filters = TBK_Frontend::request_filters();
$hero_id = (int) apply_filters( 'tbk_hotel_archive_hero_image', (int) tbk_get_option( 'hotel_archive_image_id' ) );
?>
<main id="primary" class="tbk-main tbk tbk-archive tbk-archive--hotels">
	<section class="tbk-hero<?php echo $hero_id ? ' has-image' : ''; ?>">
		<?php if ( $hero_id ) : ?>
			<?php echo wp_get_attachment_image( $hero_id, 'full', false, array( 'class' => 'tbk-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?>
		<?php endif; ?>
		<div class="tbk-hero__inner tbk-container">
			<h1 class="tbk-hero__title"><?php post_type_archive_title(); ?></h1>
			<p class="tbk-hero__lead"><?php echo esc_html( apply_filters( 'tbk_hotel_archive_lead', __( 'Choose your dates – we will show hotels with rooms available.', 'tour-booking' ) ) ); ?></p>
			<?php
			echo tbk_get_template_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				'parts/hotel-search-form.php',
				array(
					'action'  => get_post_type_archive_link( TBK_Hotels::POST_TYPE ),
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
			'parts/hotel-grid.php',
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
