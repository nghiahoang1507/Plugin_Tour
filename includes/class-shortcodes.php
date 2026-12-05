<?php
/**
 * Shortcodes (also used by Bricks elements and templates).
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes.
 */
class TBK_Shortcodes {

	/**
	 * Hooks.
	 */
	public static function init() {
		$map = array(
			'tbk_booking_form'    => 'booking_form',
			'tbk_departures'      => 'departures',
			'tbk_private_request' => 'private_request',
			'tbk_tours'           => 'tours',
			'tbk_search'          => 'search',
			'tbk_manage_booking'  => 'manage_booking',
			'tbk_tour_gallery'    => 'gallery',
			'tbk_tour_itinerary'  => 'itinerary',
			'tbk_tour_highlights' => 'highlights',
			'tbk_tour_includes'   => 'includes',
			'tbk_tour_pickups'    => 'pickups',
			'tbk_tour_policy'     => 'policy',
			'tbk_tour_faq'        => 'faq',
			'tbk_tour_facts'      => 'facts',
			'tbk_price_from'      => 'price_from',
			'tbk_tour_layout'     => 'layout',
			'tbk_hotels'             => 'hotels',
			'tbk_hotel_search'       => 'hotel_search',
			'tbk_hotel_booking_form' => 'hotel_booking_form',
			'tbk_hotel_rooms'        => 'hotel_rooms',
			'tbk_hotel_layout'       => 'hotel_layout',
		);
		foreach ( $map as $tag => $method ) {
			add_shortcode( $tag, array( __CLASS__, $method ) );
		}
	}

	/**
	 * Resolve tour ID from atts or current post.
	 *
	 * @param array $atts Atts.
	 * @return int
	 */
	public static function tour_id( $atts ) {
		$id = ! empty( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID();
		return ( $id && TBK_Post_Types::POST_TYPE === get_post_type( $id ) ) ? (int) $id : 0;
	}

	/**
	 * Render a tour part.
	 *
	 * @param string $part Part template.
	 * @param array  $atts Atts.
	 * @param array  $extra Extra vars.
	 * @return string
	 */
	protected static function part( $part, $atts, $extra = array() ) {
		$id = self::tour_id( (array) $atts );
		if ( ! $id ) {
			// Sections shared with hotels.
			$hid = self::hotel_id( (array) $atts );
			if ( $hid && in_array( $part, array( 'gallery', 'highlights', 'policy', 'faq' ), true ) ) {
				TBK_Frontend::enqueue();
				return tbk_get_template_html( 'parts/' . $part . '.php', array( 'tour' => TBK_Hotels::get_hotel( $hid ) ) );
			}
			return '';
		}
		TBK_Frontend::enqueue();
		return tbk_get_template_html( 'parts/' . $part . '.php', array_merge( array( 'tour' => TBK_Tour_Meta::get_tour( $id ) ), $extra ) );
	}

	/**
	 * Booking widget.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function booking_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'     => 0,
				'sticky' => 'yes',
				'mobile_bar' => 'yes',
			),
			$atts,
			'tbk_booking_form'
		);
		return self::part( 'booking-widget', $atts, array( 'atts' => $atts ) );
	}

	/**
	 * Departures table.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function departures( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'limit' => 12,
			),
			$atts,
			'tbk_departures'
		);
		return self::part( 'departures-table', $atts, array( 'limit' => absint( $atts['limit'] ) ) );
	}

	/**
	 * Private tour request form.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function private_request( $atts ) {
		return self::part( 'private-request', shortcode_atts( array( 'id' => 0 ), $atts, 'tbk_private_request' ) );
	}

	/**
	 * Tour grid with filters.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function tours( $atts ) {
		$atts = shortcode_atts(
			array(
				'per_page'    => 9,
				'destination' => '',
				'type'        => '',
				'columns'     => 3,
				'filters'     => 'yes',
				'sort'        => '',
				'ids'         => '',
				'pagination'  => 'yes',
			),
			$atts,
			'tbk_tours'
		);
		TBK_Frontend::enqueue();
		$f = TBK_Frontend::request_filters();
		if ( $atts['destination'] && ! $f['destination'] ) {
			$f['destination'] = sanitize_title( $atts['destination'] );
		}
		if ( $atts['type'] && ! $f['type'] ) {
			$f['type'] = sanitize_title( $atts['type'] );
		}
		if ( $atts['sort'] && ! $f['sort'] ) {
			$f['sort'] = sanitize_key( $atts['sort'] );
		}
		$paged = max( 1, absint( get_query_var( 'paged' ) ), absint( get_query_var( 'page' ) ) );
		$base  = array(
			'post_type'      => TBK_Post_Types::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => absint( $atts['per_page'] ),
			'paged'          => $paged,
		);
		if ( $atts['ids'] ) {
			$base['post__in'] = array_map( 'absint', explode( ',', $atts['ids'] ) );
			$base['orderby']  = 'post__in';
		}
		$query = new WP_Query( TBK_Frontend::query_args( $f, $base ) );
		$html  = tbk_get_template_html(
			'parts/tour-grid.php',
			array(
				'query'   => $query,
				'filters' => $f,
				'atts'    => $atts,
			)
		);
		wp_reset_postdata();
		return $html;
	}

	/**
	 * Search bar.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function search( $atts ) {
		$atts = shortcode_atts(
			array(
				'action' => '',
				'style'  => 'hero',
			),
			$atts,
			'tbk_search'
		);
		TBK_Frontend::enqueue();
		return tbk_get_template_html(
			'parts/search-form.php',
			array(
				'action'  => $atts['action'] ? esc_url_raw( $atts['action'] ) : get_post_type_archive_link( TBK_Post_Types::POST_TYPE ),
				'filters' => TBK_Frontend::request_filters(),
				'style'   => sanitize_key( $atts['style'] ),
			)
		);
	}

	/**
	 * Manage booking page.
	 *
	 * @return string
	 */
	public static function manage_booking() {
		TBK_Frontend::enqueue();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$code = isset( $_GET['tbk_booking'] ) ? sanitize_text_field( wp_unslash( $_GET['tbk_booking'] ) ) : '';
		$key  = isset( $_GET['tbk_key'] ) ? sanitize_text_field( wp_unslash( $_GET['tbk_key'] ) ) : '';
		// phpcs:enable
		$booking = $code ? TBK_Bookings::get_by_code( $code ) : null;
		$valid   = $booking && TBK_Bookings::verify_key( $booking, $key );
		return tbk_get_template_html(
			'manage-booking.php',
			array(
				'booking' => $valid ? $booking : null,
				'tried'   => (bool) $code,
			)
		);
	}

	/**
	 * Gallery.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function gallery( $atts ) {
		return self::part( 'gallery', (array) $atts );
	}

	/**
	 * Itinerary.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function itinerary( $atts ) {
		return self::part( 'itinerary', (array) $atts );
	}

	/**
	 * Highlights.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function highlights( $atts ) {
		return self::part( 'highlights', (array) $atts );
	}

	/**
	 * Includes / excludes / surcharges.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function includes( $atts ) {
		return self::part( 'includes', (array) $atts );
	}

	/**
	 * Pickup points.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function pickups( $atts ) {
		return self::part( 'pickups', (array) $atts );
	}

	/**
	 * Cancellation policy.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function policy( $atts ) {
		return self::part( 'policy', (array) $atts );
	}

	/**
	 * FAQ.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function faq( $atts ) {
		return self::part( 'faq', (array) $atts );
	}

	/**
	 * Key facts (duration, departure point...).
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function facts( $atts ) {
		return self::part( 'facts', (array) $atts );
	}

	/**
	 * Full single-tour layout (useful in a Bricks/Elementor/Gutenberg template).
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function layout( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'title' => 'yes',
			),
			$atts,
			'tbk_tour_layout'
		);
		$id   = self::tour_id( $atts );
		if ( ! $id ) {
			return '';
		}
		TBK_Frontend::enqueue();
		return tbk_get_template_html(
			'parts/tour-layout.php',
			array(
				'tour'    => TBK_Tour_Meta::get_tour( $id ),
				'content'    => apply_filters( 'the_content', get_post_field( 'post_content', $id ) ),
				'show_title' => 'no' !== $atts['title'],
			)
		);
	}

	/**
	 * Price from.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function price_from( $atts ) {
		$id = self::tour_id( (array) $atts );
		if ( ! $id ) {
			return '';
		}
		$p = get_post_meta( $id, '_tbk_price_from', true );
		return '' === $p ? '' : '<span class="tbk-price-from">' . tbk_price( $p ) . '</span>';
	}

	/**
	 * Resolve hotel ID.
	 *
	 * @param array $atts Atts.
	 * @return int
	 */
	public static function hotel_id( $atts ) {
		$id = ! empty( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID();
		return ( TBK_Hotels::enabled() && $id && TBK_Hotels::POST_TYPE === get_post_type( $id ) ) ? (int) $id : 0;
	}

	/**
	 * Hotel grid.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function hotels( $atts ) {
		if ( ! TBK_Hotels::enabled() ) {
			return '';
		}
		$atts = shortcode_atts(
			array(
				'per_page'    => 9,
				'columns'     => 3,
				'destination' => '',
				'filters'     => 'yes',
				'pagination'  => 'yes',
				'ids'         => '',
			),
			$atts,
			'tbk_hotels'
		);
		TBK_Frontend::enqueue();
		$f = TBK_Frontend::request_filters();
		if ( $atts['destination'] && ! $f['destination'] ) {
			$f['destination'] = sanitize_title( $atts['destination'] );
		}
		$base = array(
			'post_type'      => TBK_Hotels::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => absint( $atts['per_page'] ),
			'paged'          => max( 1, absint( get_query_var( 'paged' ) ), absint( get_query_var( 'page' ) ) ),
		);
		if ( $atts['ids'] ) {
			$base['post__in'] = array_map( 'absint', explode( ',', $atts['ids'] ) );
			$base['orderby']  = 'post__in';
		}
		$query = new WP_Query( TBK_Frontend::hotel_query_args( $f, $base ) );
		$html  = tbk_get_template_html(
			'parts/hotel-grid.php',
			array(
				'query'   => $query,
				'filters' => $f,
				'atts'    => $atts,
			)
		);
		wp_reset_postdata();
		return $html;
	}

	/**
	 * Hotel search bar.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function hotel_search( $atts ) {
		if ( ! TBK_Hotels::enabled() ) {
			return '';
		}
		$atts = shortcode_atts(
			array(
				'action' => '',
				'style'  => 'hero',
			),
			$atts,
			'tbk_hotel_search'
		);
		TBK_Frontend::enqueue();
		return tbk_get_template_html(
			'parts/hotel-search-form.php',
			array(
				'action'  => $atts['action'] ? esc_url_raw( $atts['action'] ) : get_post_type_archive_link( TBK_Hotels::POST_TYPE ),
				'filters' => TBK_Frontend::request_filters(),
				'style'   => sanitize_key( $atts['style'] ),
			)
		);
	}

	/**
	 * Hotel booking card.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function hotel_booking_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'         => 0,
				'sticky'     => 'yes',
				'mobile_bar' => 'yes',
			),
			$atts,
			'tbk_hotel_booking_form'
		);
		$id   = self::hotel_id( $atts );
		if ( ! $id ) {
			return '';
		}
		TBK_Frontend::enqueue();
		return tbk_get_template_html(
			'parts/hotel-booking-widget.php',
			array(
				'hotel' => TBK_Hotels::get_hotel( $id ),
				'atts'  => $atts,
			)
		);
	}

	/**
	 * Room cards.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function hotel_rooms( $atts ) {
		$id = self::hotel_id( (array) $atts );
		if ( ! $id ) {
			return '';
		}
		TBK_Frontend::enqueue();
		return tbk_get_template_html( 'parts/hotel-rooms.php', array( 'hotel' => TBK_Hotels::get_hotel( $id ) ) );
	}

	/**
	 * Full hotel layout.
	 *
	 * @param array $atts Atts.
	 * @return string
	 */
	public static function hotel_layout( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'title' => 'yes',
			),
			$atts,
			'tbk_hotel_layout'
		);
		$id   = self::hotel_id( $atts );
		if ( ! $id ) {
			return '';
		}
		TBK_Frontend::enqueue();
		return tbk_get_template_html(
			'parts/hotel-layout.php',
			array(
				'hotel'      => TBK_Hotels::get_hotel( $id ),
				'content'    => apply_filters( 'the_content', get_post_field( 'post_content', $id ) ),
				'show_title' => 'no' !== $atts['title'],
			)
		);
	}
}
