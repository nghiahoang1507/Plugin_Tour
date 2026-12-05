<?php
/**
 * Filter bar (collapses behind a "Filter" button on phones).
 *
 * @var array $filters Current filters.
 * @var int   $found   Results count.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$types  = get_terms(
	array(
		'taxonomy'   => 'tbk_tour_type',
		'hide_empty' => true,
	)
);
$points = get_terms(
	array(
		'taxonomy'   => 'tbk_departure_point',
		'hide_empty' => true,
	)
);
$durations = array(
	''    => __( 'Any length', 'tour-booking' ),
	'1'   => __( '1 day', 'tour-booking' ),
	'2-3' => __( '2–3 days', 'tour-booking' ),
	'4-6' => __( '4–6 days', 'tour-booking' ),
	'7p'  => __( '7+ days', 'tour-booking' ),
);
$sorts  = array(
	''           => __( 'Recommended', 'tour-booking' ),
	'departure'  => __( 'Next departure', 'tour-booking' ),
	'price_asc'  => __( 'Price: low to high', 'tour-booking' ),
	'price_desc' => __( 'Price: high to low', 'tour-booking' ),
	'duration'   => __( 'Shortest first', 'tour-booking' ),
);
$uid    = 'tbk-f' . wp_rand( 100, 999 );
?>
<div class="tbk-filters">
	<div class="tbk-filters__bar">
		<p class="tbk-filters__count">
			<?php
			/* translators: %d: number of tours */
			echo esc_html( sprintf( _n( '%d tour', '%d tours', $found, 'tour-booking' ), $found ) );
			if ( $filters['date'] ) {
				/* translators: %s: date */
				echo ' · ' . esc_html( sprintf( __( 'departing around %s', 'tour-booking' ), tbk_format_date( $filters['date'] ) ) );
			}
			?>
		</p>
		<button type="button" class="tbk-btn tbk-btn--ghost tbk-btn--sm tbk-filters__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid ); ?>" data-tbk-filter-toggle><?php esc_html_e( 'Filter tours', 'tour-booking' ); ?></button>
	</div>
	<form class="tbk-filters__form" id="<?php echo esc_attr( $uid ); ?>" method="get">
		<?php foreach ( array( 'tbk_dest' => 'destination', 'tbk_date' => 'date', 'tbk_guests' => 'guests', 'tbk_q' => 's' ) as $param => $key ) : ?>
			<?php if ( ! empty( $filters[ $key ] ) && ! ( 'guests' === $key && 1 === (int) $filters[ $key ] ) ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $param ); ?>" value="<?php echo esc_attr( $filters[ $key ] ); ?>">
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( ! is_wp_error( $types ) && $types ) : ?>
			<label class="tbk-filters__field"><span><?php esc_html_e( 'Tour type', 'tour-booking' ); ?></span>
				<select name="tbk_type" data-tbk-autosubmit>
					<option value=""><?php esc_html_e( 'All types', 'tour-booking' ); ?></option>
					<?php foreach ( $types as $t ) : ?>
						<option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $filters['type'], $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endif; ?>
		<?php if ( ! is_wp_error( $points ) && $points ) : ?>
			<label class="tbk-filters__field"><span><?php esc_html_e( 'Departs from', 'tour-booking' ); ?></span>
				<select name="tbk_from" data-tbk-autosubmit>
					<option value=""><?php esc_html_e( 'Anywhere', 'tour-booking' ); ?></option>
					<?php foreach ( $points as $t ) : ?>
						<option value="<?php echo esc_attr( $t->slug ); ?>" <?php selected( $filters['from_point'], $t->slug ); ?>><?php echo esc_html( $t->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endif; ?>
		<label class="tbk-filters__field"><span><?php esc_html_e( 'Duration', 'tour-booking' ); ?></span>
			<select name="tbk_duration" data-tbk-autosubmit>
				<?php foreach ( $durations as $v => $l ) : ?>
					<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $filters['duration'], $v ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="tbk-filters__field"><span><?php esc_html_e( 'Sort by', 'tour-booking' ); ?></span>
			<select name="tbk_sort" data-tbk-autosubmit>
				<?php foreach ( $sorts as $v => $l ) : ?>
					<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $filters['sort'], $v ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<noscript><button type="submit" class="tbk-btn tbk-btn--primary tbk-btn--sm"><?php esc_html_e( 'Apply', 'tour-booking' ); ?></button></noscript>
	</form>
</div>
