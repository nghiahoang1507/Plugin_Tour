<?php
/**
 * Search bar: Destination · Date · Guests · Search.
 *
 * @var string $action  Form action URL.
 * @var array  $filters Current filters.
 * @var string $style   hero|inline.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$dests = get_terms(
	array(
		'taxonomy'   => 'tbk_destination',
		'hide_empty' => true,
	)
);
$uid   = 'tbk-s' . wp_rand( 100, 999 );
?>
<form class="tbk tbk-search tbk-search--<?php echo esc_attr( $style ); ?>" action="<?php echo esc_url( $action ); ?>" method="get" role="search">
	<div class="tbk-search__field">
		<label for="<?php echo esc_attr( $uid ); ?>-dest"><?php esc_html_e( 'Destination', 'tour-booking' ); ?></label>
		<select id="<?php echo esc_attr( $uid ); ?>-dest" name="tbk_dest">
			<option value=""><?php esc_html_e( 'All destinations', 'tour-booking' ); ?></option>
			<?php if ( ! is_wp_error( $dests ) ) : ?>
				<?php foreach ( $dests as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $filters['destination'], $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option>
				<?php endforeach; ?>
			<?php endif; ?>
		</select>
	</div>
	<div class="tbk-search__field">
		<label for="<?php echo esc_attr( $uid ); ?>-date"><?php esc_html_e( 'Departure date', 'tour-booking' ); ?></label>
		<input type="date" id="<?php echo esc_attr( $uid ); ?>-date" name="tbk_date" min="<?php echo esc_attr( tbk_today() ); ?>" value="<?php echo esc_attr( $filters['date'] ); ?>">
	</div>
	<div class="tbk-search__field tbk-search__field--guests">
		<label for="<?php echo esc_attr( $uid ); ?>-guests"><?php esc_html_e( 'Guests', 'tour-booking' ); ?></label>
		<input type="number" id="<?php echo esc_attr( $uid ); ?>-guests" name="tbk_guests" min="1" max="50" value="<?php echo esc_attr( max( 1, (int) $filters['guests'] ) ); ?>">
	</div>
	<button type="submit" class="tbk-btn tbk-btn--primary tbk-search__submit"><?php esc_html_e( 'Find tours', 'tour-booking' ); ?></button>
</form>
