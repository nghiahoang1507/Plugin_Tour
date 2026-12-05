<?php
/**
 * Bricks Builder integration: dynamic data tags + elements.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bricks.
 */
class TBK_Bricks {

	/**
	 * Is Bricks the active theme?
	 *
	 * @return bool
	 */
	public static function is_active() {
		return defined( 'BRICKS_VERSION' ) || 'bricks' === get_template();
	}

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! self::is_active() ) {
			return;
		}
		add_filter( 'bricks/dynamic_tags_list', array( __CLASS__, 'tags_list' ) );
		add_filter( 'bricks/dynamic_data/render_tag', array( __CLASS__, 'render_tag' ), 20, 3 );
		add_filter( 'bricks/dynamic_data/render_content', array( __CLASS__, 'render_content' ), 20, 3 );
		add_filter( 'bricks/frontend/render_data', array( __CLASS__, 'render_content' ), 20, 2 );
		add_filter( 'bricks/builder/i18n', array( __CLASS__, 'i18n' ) );
		add_action( 'init', array( __CLASS__, 'register_elements' ), 11 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_in_builder' ), 20 );
	}

	/**
	 * Tag definitions: name => label.
	 *
	 * @return array
	 */
	public static function tags() {
		return apply_filters(
			'tbk_bricks_tags',
			array(
				'tbk_price_from'       => __( 'Price from (formatted)', 'tour-booking' ),
				'tbk_price_from_value' => __( 'Price from (number)', 'tour-booking' ),
				'tbk_compare_price'    => __( 'Compare-at price', 'tour-booking' ),
				'tbk_duration'         => __( 'Duration', 'tour-booking' ),
				'tbk_duration_days'    => __( 'Duration (days, number)', 'tour-booking' ),
				'tbk_destination'      => __( 'Destination', 'tour-booking' ),
				'tbk_departure_point'  => __( 'Departure point', 'tour-booking' ),
				'tbk_tour_type'        => __( 'Tour type', 'tour-booking' ),
				'tbk_tour_code'        => __( 'Tour code', 'tour-booking' ),
				'tbk_next_departure'   => __( 'Next departure date', 'tour-booking' ),
				'tbk_seats_next'       => __( 'Seats left on next departure', 'tour-booking' ),
				'tbk_tagline'          => __( 'Tagline (ACF)', 'tour-booking' ),
				'tbk_badge'            => __( 'Badge (ACF)', 'tour-booking' ),
				'tbk_gallery'          => __( 'Gallery (images)', 'tour-booking' ),
				'tbk_facts'            => __( 'Key facts (HTML)', 'tour-booking' ),
				'tbk_highlights'       => __( 'Highlights (HTML)', 'tour-booking' ),
				'tbk_itinerary'        => __( 'Itinerary (HTML)', 'tour-booking' ),
				'tbk_includes'         => __( 'Included / not included (HTML)', 'tour-booking' ),
				'tbk_pickups'          => __( 'Pickup points (HTML)', 'tour-booking' ),
				'tbk_policy'           => __( 'Cancellation policy (HTML)', 'tour-booking' ),
				'tbk_faq'              => __( 'FAQ (HTML)', 'tour-booking' ),
				'tbk_departures'       => __( 'Departures table (HTML)', 'tour-booking' ),
				'tbk_booking_form'     => __( 'Booking form (HTML)', 'tour-booking' ),
				'tbk_hotel_stars'        => __( 'Hotel: stars (★★★)', 'tour-booking' ),
				'tbk_hotel_stars_value'  => __( 'Hotel: stars (number)', 'tour-booking' ),
				'tbk_hotel_address'      => __( 'Hotel: address', 'tour-booking' ),
				'tbk_hotel_checkin'      => __( 'Hotel: check-in time', 'tour-booking' ),
				'tbk_hotel_checkout'     => __( 'Hotel: check-out time', 'tour-booking' ),
				'tbk_hotel_rooms'        => __( 'Hotel: room list (HTML)', 'tour-booking' ),
				'tbk_hotel_booking_form' => __( 'Hotel: booking form (HTML)', 'tour-booking' ),
			)
		);
	}

	/**
	 * Add tags to the Bricks picker.
	 *
	 * @param array $tags Tags.
	 * @return array
	 */
	public static function tags_list( $tags ) {
		foreach ( self::tags() as $name => $label ) {
			$tags[] = array(
				'name'  => '{' . $name . '}',
				'label' => $label,
				'group' => 'Tour Booking',
			);
		}
		return $tags;
	}

	/**
	 * Value for a tag.
	 *
	 * @param string $name    Tag without braces.
	 * @param int    $post_id Post.
	 * @param string $context text|image|link.
	 * @return mixed
	 */
	public static function value( $name, $post_id, $context = 'text' ) {
		$type = $post_id ? get_post_type( $post_id ) : '';
		if ( ! in_array( $type, array( TBK_Post_Types::POST_TYPE, TBK_Hotels::POST_TYPE ), true ) ) {
			return '';
		}
		TBK_Frontend::enqueue();
		if ( TBK_Hotels::POST_TYPE === $type ) {
			switch ( $name ) {
				case 'tbk_hotel_stars':
					$n = (int) tbk_get_tour_meta( $post_id, 'stars', 0 );
					return $n ? str_repeat( '★', $n ) : '';
				case 'tbk_hotel_stars_value':
					return (string) (int) tbk_get_tour_meta( $post_id, 'stars', 0 );
				case 'tbk_hotel_address':
					return esc_html( tbk_get_tour_meta( $post_id, 'address' ) );
				case 'tbk_hotel_checkin':
					return esc_html( tbk_get_tour_meta( $post_id, 'checkin_time', '14:00' ) );
				case 'tbk_hotel_checkout':
					return esc_html( tbk_get_tour_meta( $post_id, 'checkout_time', '12:00' ) );
				case 'tbk_hotel_rooms':
					return do_shortcode( '[tbk_hotel_rooms id="' . (int) $post_id . '"]' );
				case 'tbk_hotel_booking_form':
					return do_shortcode( '[tbk_hotel_booking_form id="' . (int) $post_id . '"]' );
				case 'tbk_price_from':
					$p = get_post_meta( $post_id, '_tbk_price_from', true );
					return '' === $p ? '' : tbk_price( $p );
				case 'tbk_price_from_value':
					return (string) get_post_meta( $post_id, '_tbk_price_from', true );
				case 'tbk_destination':
					return esc_html( tbk_term_list( $post_id, 'tbk_destination' ) );
				case 'tbk_gallery':
					$h = TBK_Hotels::get_hotel( $post_id );
					return 'image' === $context ? $h['gallery'] : do_shortcode( '[tbk_tour_gallery id="' . (int) $post_id . '"]' );
			}
			return '';
		}
		$sc = array(
			'tbk_facts'        => 'tbk_tour_facts',
			'tbk_highlights'   => 'tbk_tour_highlights',
			'tbk_itinerary'    => 'tbk_tour_itinerary',
			'tbk_includes'     => 'tbk_tour_includes',
			'tbk_pickups'      => 'tbk_tour_pickups',
			'tbk_policy'       => 'tbk_tour_policy',
			'tbk_faq'          => 'tbk_tour_faq',
			'tbk_departures'   => 'tbk_departures',
			'tbk_booking_form' => 'tbk_booking_form',
		);
		if ( isset( $sc[ $name ] ) ) {
			return do_shortcode( '[' . $sc[ $name ] . ' id="' . (int) $post_id . '"]' );
		}
		switch ( $name ) {
			case 'tbk_price_from':
				$p = get_post_meta( $post_id, '_tbk_price_from', true );
				return '' === $p ? '' : tbk_price( $p );
			case 'tbk_price_from_value':
				return (string) get_post_meta( $post_id, '_tbk_price_from', true );
			case 'tbk_compare_price':
				$p = (float) tbk_get_tour_meta( $post_id, 'compare_price' );
				return $p > 0 ? tbk_price( $p ) : '';
			case 'tbk_duration':
				return esc_html( tbk_duration_label( $post_id ) );
			case 'tbk_duration_days':
				return (string) (int) tbk_get_tour_meta( $post_id, 'duration_days', 0 );
			case 'tbk_destination':
				return esc_html( tbk_term_list( $post_id, 'tbk_destination' ) );
			case 'tbk_departure_point':
				return esc_html( tbk_term_list( $post_id, 'tbk_departure_point' ) );
			case 'tbk_tour_type':
				return esc_html( tbk_term_list( $post_id, 'tbk_tour_type' ) );
			case 'tbk_tour_code':
				return esc_html( tbk_get_tour_meta( $post_id, 'tour_code' ) );
			case 'tbk_next_departure':
				$d = get_post_meta( $post_id, '_tbk_next_departure', true );
				return $d ? esc_html( tbk_format_date( $d ) ) : '';
			case 'tbk_seats_next':
				return (string) (int) get_post_meta( $post_id, '_tbk_next_seats_left', true );
			case 'tbk_tagline':
			case 'tbk_badge':
				$data = TBK_Tour_Meta::get_tour( $post_id );
				$key  = substr( $name, 4 );
				return isset( $data[ $key ] ) ? esc_html( $data[ $key ] ) : '';
			case 'tbk_gallery':
				$data = TBK_Tour_Meta::get_tour( $post_id );
				if ( 'image' === $context ) {
					return $data['gallery'];
				}
				return do_shortcode( '[tbk_tour_gallery id="' . (int) $post_id . '"]' );
		}
		return '';
	}

	/**
	 * Resolve post ID passed by Bricks.
	 *
	 * @param mixed $post Post.
	 * @return int
	 */
	protected static function post_id( $post ) {
		if ( is_object( $post ) && isset( $post->ID ) ) {
			return (int) $post->ID;
		}
		if ( is_numeric( $post ) ) {
			return (int) $post;
		}
		return (int) get_the_ID();
	}

	/**
	 * Render a single tag.
	 *
	 * @param mixed  $tag     Tag.
	 * @param mixed  $post    Post.
	 * @param string $context Context.
	 * @return mixed
	 */
	public static function render_tag( $tag, $post, $context = 'text' ) {
		if ( ! is_string( $tag ) ) {
			return $tag;
		}
		$name = trim( $tag, '{} ' );
		if ( ! array_key_exists( $name, self::tags() ) ) {
			return $tag;
		}
		return self::value( $name, self::post_id( $post ), $context );
	}

	/**
	 * Replace tags inside content strings.
	 *
	 * @param string $content Content.
	 * @param mixed  $post    Post.
	 * @param string $context Context.
	 * @return string
	 */
	public static function render_content( $content, $post = null, $context = 'text' ) {
		if ( ! is_string( $content ) || false === strpos( $content, '{tbk_' ) ) {
			return $content;
		}
		$id   = self::post_id( $post );
		$tags = self::tags();
		return preg_replace_callback(
			'/\{(tbk_[a-z_]+)\}/',
			static function ( $m ) use ( $id, $tags ) {
				if ( ! array_key_exists( $m[1], $tags ) ) {
					return $m[0];
				}
				$v = self::value( $m[1], $id, 'text' );
				return is_array( $v ) ? implode( ',', $v ) : (string) $v;
			},
			$content
		);
	}

	/**
	 * Element category label.
	 *
	 * @param array $i18n Strings.
	 * @return array
	 */
	public static function i18n( $i18n ) {
		$i18n['tour booking'] = esc_html__( 'Tour Booking', 'tour-booking' );
		return $i18n;
	}

	/**
	 * Register Bricks elements.
	 */
	public static function register_elements() {
		if ( ! class_exists( '\Bricks\Elements' ) ) {
			return;
		}
		$dir = TBK_PATH . 'includes/integrations/bricks-elements/';
		\Bricks\Elements::register_element( $dir . 'element-booking-form.php', 'tbk-booking-form', 'TBK_Bricks_Element_Booking_Form' );
		\Bricks\Elements::register_element( $dir . 'element-tour-section.php', 'tbk-tour-section', 'TBK_Bricks_Element_Tour_Section' );
		\Bricks\Elements::register_element( $dir . 'element-tour-listing.php', 'tbk-tour-listing', 'TBK_Bricks_Element_Tour_Listing' );
	}

	/**
	 * Load assets inside the Bricks builder canvas.
	 */
	public static function enqueue_in_builder() {
		if ( function_exists( 'bricks_is_builder' ) && ( bricks_is_builder() || ( function_exists( 'bricks_is_builder_iframe' ) && bricks_is_builder_iframe() ) ) ) {
			TBK_Frontend::enqueue();
		}
	}
}
