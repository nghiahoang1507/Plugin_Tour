<?php
/**
 * Key facts row.
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$facts = array_filter(
	array(
		'duration' => array( __( 'Duration', 'tour-booking' ), $tour['duration'] ),
		'from'     => array( __( 'Departs from', 'tour-booking' ), $tour['departure_point'] ),
		'type'     => array( __( 'Tour type', 'tour-booking' ), $tour['tour_type'] ),
		'code'     => array( __( 'Tour code', 'tour-booking' ), $tour['code'] ),
	),
	static function ( $f ) {
		return '' !== (string) $f[1];
	}
);
if ( ! $facts ) {
	return;
}
?>
<ul class="tbk-facts">
	<?php foreach ( $facts as $key => $f ) : ?>
		<li class="tbk-facts__item tbk-facts__item--<?php echo esc_attr( $key ); ?>">
			<span class="tbk-facts__label"><?php echo esc_html( $f[0] ); ?></span>
			<span class="tbk-facts__value"><?php echo esc_html( $f[1] ); ?></span>
		</li>
	<?php endforeach; ?>
</ul>
