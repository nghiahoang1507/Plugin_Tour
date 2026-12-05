<?php
/**
 * Day-by-day itinerary (accordion using <details>).
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$days = array_values( array_filter( (array) $tour['itinerary'] ) );
if ( ! $days ) {
	return;
}
?>
<div class="tbk-itinerary">
	<?php if ( count( $days ) > 1 ) : ?>
		<button type="button" class="tbk-link tbk-itinerary__toggle" data-tbk-expand-all
			data-expand="<?php esc_attr_e( 'Expand all', 'tour-booking' ); ?>"
			data-collapse="<?php esc_attr_e( 'Collapse all', 'tour-booking' ); ?>"><?php esc_html_e( 'Expand all', 'tour-booking' ); ?></button>
	<?php endif; ?>
	<ol class="tbk-itinerary__list">
		<?php foreach ( $days as $i => $day ) : ?>
			<li class="tbk-itinerary__day">
				<details <?php echo 0 === $i ? 'open' : ''; ?>>
					<summary>
						<span class="tbk-itinerary__num"><?php echo esc_html( $i + 1 ); ?></span>
						<span class="tbk-itinerary__title"><?php echo esc_html( isset( $day['title'] ) ? $day['title'] : '' ); ?></span>
					</summary>
					<div class="tbk-itinerary__content tbk-prose"><?php echo wp_kses_post( wpautop( isset( $day['content'] ) ? $day['content'] : '' ) ); ?></div>
				</details>
			</li>
		<?php endforeach; ?>
	</ol>
</div>
