<?php
/**
 * Single hotel layout: header + 65% content / 35% booking card.
 *
 * @var array  $hotel      Hotel data.
 * @var string $content    Post content HTML.
 * @var bool   $show_title Show H1.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$show_title = isset( $show_title ) ? $show_title : true;
$sections   = apply_filters(
	'tbk_hotel_sections',
	array(
		'rooms'      => __( 'Rooms', 'tour-booking' ),
		'highlights' => __( 'Highlights', 'tour-booking' ),
		'overview'   => __( 'Overview', 'tour-booking' ),
		'amenities'  => __( 'Hotel amenities', 'tour-booking' ),
		'checkin'    => __( 'Check-in information', 'tour-booking' ),
		'policy'     => __( 'Cancellation policy', 'tour-booking' ),
		'map'        => __( 'Map', 'tour-booking' ),
		'faq'        => __( 'FAQ', 'tour-booking' ),
	),
	$hotel
);
?>
<article class="tbk tbk-tour tbk-hotel" id="tbk-hotel-<?php echo esc_attr( $hotel['id'] ); ?>">
	<header class="tbk-tour__header tbk-container">
		<?php if ( $hotel['destination'] ) : ?>
			<p class="tbk-eyebrow"><?php echo esc_html( $hotel['destination'] ); ?></p>
		<?php endif; ?>
		<?php if ( $show_title ) : ?>
			<h1 class="tbk-tour__title"><?php echo esc_html( $hotel['title'] ); ?>
				<?php if ( $hotel['stars'] ) : ?>
					<span class="tbk-stars" aria-label="<?php /* translators: %d: stars */ echo esc_attr( sprintf( _n( '%d star', '%d stars', $hotel['stars'], 'tour-booking' ), $hotel['stars'] ) ); ?>"><?php echo esc_html( str_repeat( '★', $hotel['stars'] ) ); ?></span>
				<?php endif; ?>
			</h1>
		<?php endif; ?>
		<ul class="tbk-facts">
			<?php if ( $hotel['address'] ) : ?>
				<li class="tbk-facts__item"><span class="tbk-facts__label"><?php esc_html_e( 'Address', 'tour-booking' ); ?></span><span class="tbk-facts__value"><?php echo esc_html( $hotel['address'] ); ?></span></li>
			<?php endif; ?>
			<li class="tbk-facts__item"><span class="tbk-facts__label"><?php esc_html_e( 'Check-in from', 'tour-booking' ); ?></span><span class="tbk-facts__value"><?php echo esc_html( $hotel['checkin_time'] ); ?></span></li>
			<li class="tbk-facts__item"><span class="tbk-facts__label"><?php esc_html_e( 'Check-out until', 'tour-booking' ); ?></span><span class="tbk-facts__value"><?php echo esc_html( $hotel['checkout_time'] ); ?></span></li>
		</ul>
		<?php echo tbk_get_template_html( 'parts/gallery.php', array( 'tour' => $hotel ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</header>

	<div class="tbk-tour__body tbk-container">
		<div class="tbk-tour__main">
			<?php
			foreach ( $sections as $key => $label ) {
				switch ( $key ) {
					case 'overview':
						$html = trim( (string) $content ) ? '<div class="tbk-prose">' . $content . '</div>' : '';
						break;
					case 'rooms':
						$html = tbk_get_template_html( 'parts/hotel-rooms.php', array( 'hotel' => $hotel ) );
						break;
					case 'amenities':
						$html = $hotel['amenities'] ? '<ul class="tbk-checklist tbk-checklist--highlights">' . implode( '', array_map( static function ( $a ) { return '<li>' . esc_html( $a ) . '</li>'; }, $hotel['amenities'] ) ) . '</ul>' : '';
						break;
					case 'checkin':
						$html = $hotel['meeting_info'] ? '<div class="tbk-prose">' . wp_kses_post( wpautop( $hotel['meeting_info'] ) ) . '</div>' : '';
						break;
					case 'map':
						$html = $hotel['map'] ? '<div class="tbk-embed tbk-embed--map"><iframe src="' . esc_url( $hotel['map'] ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr__( 'Map', 'tour-booking' ) . '"></iframe></div>' : '';
						break;
					default:
						$html = tbk_get_template_html( 'parts/' . $key . '.php', array( 'tour' => $hotel ) );
				}
				$html = apply_filters( 'tbk_hotel_section_html', $html, $key, $hotel );
				if ( '' === trim( wp_strip_all_tags( $html, true ) ) && false === strpos( $html, '<img' ) && false === strpos( $html, '<iframe' ) ) {
					continue;
				}
				printf(
					'<section class="tbk-section tbk-section--%1$s" id="tbk-%1$s"><h2 class="tbk-section__title">%2$s</h2>%3$s</section>',
					esc_attr( $key ),
					esc_html( $label ),
					$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				);
			}
			?>
		</div>
		<aside class="tbk-tour__aside">
			<?php echo tbk_get_template_html( 'parts/hotel-booking-widget.php', array( 'hotel' => $hotel, 'atts' => array( 'sticky' => 'yes', 'mobile_bar' => 'yes' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</aside>
	</div>
</article>
