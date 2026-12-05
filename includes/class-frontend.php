<?php
/**
 * Front end: assets, templates, archive filtering.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Frontend.
 */
class TBK_Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'template_include', array( __CLASS__, 'template_include' ), 50 );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_archive' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Register / enqueue assets.
	 */
	public static function register_assets() {
		$ver = TBK_VERSION;
		wp_register_style( 'tbk-frontend', TBK_URL . 'assets/css/frontend.css', array(), $ver );
		wp_add_inline_style( 'tbk-frontend', tbk_css_variables() );
		if ( 'yes' === tbk_get_option( 'load_google_font' ) && tbk_get_option( 'font_family' ) ) {
			$family = str_replace( ' ', '+', sanitize_text_field( tbk_get_option( 'font_family' ) ) );
			wp_register_style( 'tbk-font', 'https://fonts.googleapis.com/css2?family=' . $family . ':wght@400;500;600;700&display=swap&subset=vietnamese', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		}
		wp_register_script( 'tbk-booking', TBK_URL . 'assets/js/booking.js', array(), $ver, true );
		wp_localize_script( 'tbk-booking', 'TBK', self::js_config() );

		if ( self::is_tour_context() ) {
			self::enqueue();
		}
	}

	/**
	 * Enqueue front-end assets (called by shortcodes too).
	 */
	public static function enqueue() {
		if ( wp_style_is( 'tbk-font', 'registered' ) ) {
			wp_enqueue_style( 'tbk-font' );
		}
		wp_enqueue_style( 'tbk-frontend' );
		wp_enqueue_script( 'tbk-booking' );
	}

	/**
	 * Data passed to JS.
	 *
	 * @return array
	 */
	public static function js_config() {
		global $wp_locale;
		$weekdays = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$weekdays[] = $wp_locale ? $wp_locale->get_weekday_initial( $wp_locale->get_weekday( $i ) ) : (string) $i;
		}
		$months = array();
		for ( $i = 1; $i <= 12; $i++ ) {
			$months[] = $wp_locale ? $wp_locale->get_month( $i ) : (string) $i;
		}
		return array(
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'startOfWeek' => (int) get_option( 'start_of_week', 1 ),
			'weekdays'  => $weekdays,
			'months'    => $months,
			'today'     => tbk_today(),
			'i18n'      => array(
				'chooseDate'   => __( 'Choose a date', 'tour-booking' ),
				'seatsLeft'    => __( '%d seats left', 'tour-booking' ),
				'oneSeatLeft'  => __( '1 seat left', 'tour-booking' ),
				'full'         => __( 'Full', 'tour-booking' ),
				'closed'       => __( 'Closed', 'tour-booking' ),
				'noDepartures' => __( 'No departures this month.', 'tour-booking' ),
				'loading'      => __( 'Loading…', 'tour-booking' ),
				'error'        => __( 'Something went wrong. Please try again.', 'tour-booking' ),
				'total'        => __( 'Total', 'tour-booking' ),
				'payNow'       => __( 'Pay now', 'tour-booking' ),
				'balance'      => __( 'Balance later', 'tour-booking' ),
				'book'         => __( 'Book now', 'tour-booking' ),
				'booking'      => __( 'Processing…', 'tour-booking' ),
				'prevMonth'    => __( 'Previous month', 'tour-booking' ),
				'nextMonth'    => __( 'Next month', 'tour-booking' ),
				'saved'        => __( 'Saved', 'tour-booking' ),
				'roomsLeft'    => __( '%d rooms left', 'tour-booking' ),
				'oneRoomLeft'  => __( '1 room left', 'tour-booking' ),
				'forNights'    => __( 'for %d nights', 'tour-booking' ),
				'forOneNight'  => __( 'for 1 night', 'tour-booking' ),
				'sleeps'       => __( 'Sleeps %d', 'tour-booking' ),
				'soldOut'      => __( 'Sold out', 'tour-booking' ),
				'noRooms'      => __( 'No rooms available for these dates.', 'tour-booking' ),
				'extraBed'     => __( 'Extra bed', 'tour-booking' ),
				'night'        => __( 'night', 'tour-booking' ),
				'bookRooms'    => __( 'Book rooms', 'tour-booking' ),
			),
		);
	}

	/**
	 * Is the current request a tour page?
	 *
	 * @return bool
	 */
	public static function is_tour_context() {
		return is_singular( TBK_Post_Types::POST_TYPE ) || is_post_type_archive( TBK_Post_Types::POST_TYPE ) || is_tax( array( 'tbk_destination', 'tbk_tour_type', 'tbk_departure_point' ) ) || self::is_hotel_context();
	}

	/**
	 * Is the current request a hotel page?
	 *
	 * @return bool
	 */
	public static function is_hotel_context() {
		return TBK_Hotels::enabled() && ( is_singular( TBK_Hotels::POST_TYPE ) || is_post_type_archive( TBK_Hotels::POST_TYPE ) );
	}

	/**
	 * Should the plugin's PHP templates be used?
	 *
	 * @return bool
	 */
	public static function use_templates() {
		$mode = tbk_get_option( 'use_templates' );
		if ( 'yes' === $mode ) {
			return true;
		}
		if ( 'no' === $mode ) {
			return false;
		}
		// Auto: Bricks renders its own templates.
		return ! TBK_Bricks::is_active();
	}

	/**
	 * Swap in plugin templates for classic themes.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	public static function template_include( $template ) {
		if ( ! self::use_templates() ) {
			return $template;
		}
		if ( is_singular( TBK_Post_Types::POST_TYPE ) ) {
			return tbk_locate_template( 'single-tour.php' );
		}
		if ( TBK_Hotels::enabled() && is_singular( TBK_Hotels::POST_TYPE ) ) {
			return tbk_locate_template( 'single-hotel.php' );
		}
		if ( TBK_Hotels::enabled() && is_post_type_archive( TBK_Hotels::POST_TYPE ) ) {
			return tbk_locate_template( 'archive-hotel.php' );
		}
		if ( is_post_type_archive( TBK_Post_Types::POST_TYPE ) || is_tax( array( 'tbk_destination', 'tbk_tour_type', 'tbk_departure_point' ) ) ) {
			return tbk_locate_template( 'archive-tour.php' );
		}
		return $template;
	}

	/**
	 * Body classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( self::is_tour_context() ) {
			$classes[] = 'tbk-page';
		}
		return $classes;
	}

	/**
	 * Read filter params from the query string.
	 *
	 * @return array
	 */
	public static function request_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$get = wp_unslash( $_GET );
		// phpcs:enable
		return array(
			'destination' => isset( $get['tbk_dest'] ) ? sanitize_title( $get['tbk_dest'] ) : '',
			'type'        => isset( $get['tbk_type'] ) ? sanitize_title( $get['tbk_type'] ) : '',
			'from_point'  => isset( $get['tbk_from'] ) ? sanitize_title( $get['tbk_from'] ) : '',
			'date'        => isset( $get['tbk_date'] ) ? tbk_sanitize_date( $get['tbk_date'] ) : '',
			'guests'      => isset( $get['tbk_guests'] ) ? max( 1, absint( $get['tbk_guests'] ) ) : 1,
			'duration'    => isset( $get['tbk_duration'] ) ? sanitize_key( $get['tbk_duration'] ) : '',
			'sort'        => isset( $get['tbk_sort'] ) ? sanitize_key( $get['tbk_sort'] ) : '',
			's'           => isset( $get['tbk_q'] ) ? sanitize_text_field( $get['tbk_q'] ) : '',
			'check_in'    => isset( $get['tbk_in'] ) ? tbk_sanitize_date( $get['tbk_in'] ) : '',
			'check_out'   => isset( $get['tbk_out'] ) ? tbk_sanitize_date( $get['tbk_out'] ) : '',
			'stars'       => isset( $get['tbk_stars'] ) ? min( 5, absint( $get['tbk_stars'] ) ) : 0,
		);
	}

	/**
	 * Build WP_Query args from filters.
	 *
	 * @param array $f    Filters.
	 * @param array $base Base args.
	 * @return array
	 */
	public static function query_args( $f, $base = array() ) {
		$args      = $base;
		$tax_query = isset( $args['tax_query'] ) ? $args['tax_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		$map       = array(
			'destination' => 'tbk_destination',
			'type'        => 'tbk_tour_type',
			'from_point'  => 'tbk_departure_point',
		);
		foreach ( $map as $key => $tax ) {
			if ( ! empty( $f[ $key ] ) ) {
				$tax_query[] = array(
					'taxonomy' => $tax,
					'field'    => 'slug',
					'terms'    => $f[ $key ],
				);
			}
		}
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		if ( ! empty( $f['s'] ) ) {
			$args['s'] = $f['s'];
		}
		$meta_query = isset( $args['meta_query'] ) ? $args['meta_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		if ( ! empty( $f['duration'] ) ) {
			$ranges = array(
				'1'   => array( 0, 1 ),
				'2-3' => array( 2, 3 ),
				'4-6' => array( 4, 6 ),
				'7+'  => array( 7, 999 ),
			);
			$key = str_replace( 'p', '+', $f['duration'] );
			if ( isset( $ranges[ $key ] ) ) {
				$meta_query[] = array(
					'key'     => '_tbk_duration_days',
					'value'   => $ranges[ $key ],
					'type'    => 'NUMERIC',
					'compare' => 'BETWEEN',
				);
			}
		}
		if ( ! empty( $f['date'] ) ) {
			$window = max( 0, absint( tbk_get_option( 'search_window_days' ) ) );
			$to     = wp_date( 'Y-m-d', strtotime( $f['date'] . ' +' . $window . ' days' ) );
			$ids    = TBK_Departures::tours_available_between( max( $f['date'], tbk_today() ), $to, max( 1, (int) $f['guests'] ) );
			$args['post__in'] = $ids ? $ids : array( 0 );
		}
		switch ( $f['sort'] ) {
			case 'price_asc':
			case 'price_desc':
				$meta_query['tbk_price'] = array(
					'key'     => '_tbk_price_from',
					'type'    => 'NUMERIC',
					'compare' => 'EXISTS',
				);
				$args['orderby']         = array( 'tbk_price' => 'price_asc' === $f['sort'] ? 'ASC' : 'DESC' );
				break;
			case 'duration':
				$meta_query['tbk_dur'] = array(
					'key'     => '_tbk_duration_days',
					'type'    => 'NUMERIC',
					'compare' => 'EXISTS',
				);
				$args['orderby']       = array( 'tbk_dur' => 'ASC' );
				break;
			case 'departure':
				$meta_query['tbk_next'] = array(
					'key'     => '_tbk_next_departure',
					'compare' => 'EXISTS',
				);
				$args['orderby']        = array( 'tbk_next' => 'ASC' );
				break;
		}
		if ( $meta_query ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		return apply_filters( 'tbk_tour_query_args', $args, $f );
	}

	/**
	 * WP_Query args for hotel listings.
	 *
	 * @param array $f    Filters.
	 * @param array $base Base args.
	 * @return array
	 */
	public static function hotel_query_args( $f, $base = array() ) {
		$args = $base;
		if ( ! empty( $f['destination'] ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'tbk_destination',
					'field'    => 'slug',
					'terms'    => $f['destination'],
				),
			);
		}
		$meta = array();
		if ( ! empty( $f['stars'] ) ) {
			$meta[] = array(
				'key'     => '_tbk_stars',
				'value'   => $f['stars'],
				'type'    => 'NUMERIC',
				'compare' => '>=',
			);
		}
		if ( ! empty( $f['check_in'] ) && ! empty( $f['check_out'] ) && $f['check_out'] > $f['check_in'] ) {
			$ids              = TBK_Hotels::hotels_available( max( $f['check_in'], tbk_today() ), $f['check_out'], max( 1, (int) $f['guests'] ) );
			$args['post__in'] = $ids ? $ids : array( 0 );
		}
		if ( in_array( $f['sort'], array( 'price_asc', 'price_desc' ), true ) ) {
			$meta['tbk_price'] = array(
				'key'     => '_tbk_price_from',
				'type'    => 'NUMERIC',
				'compare' => 'EXISTS',
			);
			$args['orderby']   = array( 'tbk_price' => 'price_asc' === $f['sort'] ? 'ASC' : 'DESC' );
		} elseif ( 'stars' === $f['sort'] ) {
			$meta['tbk_stars'] = array(
				'key'     => '_tbk_stars',
				'type'    => 'NUMERIC',
				'compare' => 'EXISTS',
			);
			$args['orderby']   = array( 'tbk_stars' => 'DESC' );
		}
		if ( $meta ) {
			$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		return apply_filters( 'tbk_hotel_query_args', $args, $f );
	}

	/**
	 * Apply filters to the main tour archive query.
	 *
	 * @param WP_Query $q Query.
	 */
	public static function filter_archive( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( TBK_Hotels::enabled() && $q->is_post_type_archive( TBK_Hotels::POST_TYPE ) ) {
			foreach ( self::hotel_query_args( self::request_filters(), array() ) as $k => $v ) {
				$q->set( $k, $v );
			}
			$q->set( 'posts_per_page', (int) apply_filters( 'tbk_hotels_per_page', 12 ) );
			return;
		}
		if ( $q->is_tax( 'tbk_destination' ) ) {
			// Destination archives list tours; hotels are listed on /hotels/?tbk_dest=...
			$q->set( 'post_type', TBK_Post_Types::POST_TYPE );
		}
		if ( ! $q->is_post_type_archive( TBK_Post_Types::POST_TYPE ) && ! $q->is_tax( array( 'tbk_destination', 'tbk_tour_type', 'tbk_departure_point' ) ) ) {
			return;
		}
		$args = self::query_args( self::request_filters(), array() );
		foreach ( $args as $k => $v ) {
			if ( 'tax_query' === $k ) {
				$existing = (array) $q->get( 'tax_query' );
				$v        = array_merge( $existing, $v );
			}
			$q->set( $k, $v );
		}
		if ( ! $q->get( 'posts_per_page' ) || (int) $q->get( 'posts_per_page' ) === (int) get_option( 'posts_per_page' ) ) {
			$q->set( 'posts_per_page', (int) apply_filters( 'tbk_tours_per_page', 12 ) );
		}
	}
}
