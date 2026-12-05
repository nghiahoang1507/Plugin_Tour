<?php
/**
 * Helper functions.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings.
 *
 * @return array
 */
function tbk_default_settings() {
	return array(
		'hold_minutes'         => 15,
		'offline_hold_hours'   => 24,
		'search_window_days'   => 7,
		'default_capacity'     => 20,
		'default_cutoff_hours' => 24,
		'collect_passengers'   => 'optional', // none|optional|required.
		'manage_page_id'       => 0,
		'tours_page_slug'      => 'tours',
		'hotels_enabled'       => 'yes',
		'hotels_page_slug'     => 'hotels',
		'hotel_archive_image_id' => 0,
		'use_templates'        => 'auto', // auto|yes|no.
		'color_bg'             => '#F8F6F3',
		'color_text'           => '#142D36',
		'color_primary'        => '#B54E15',
		'color_border'         => '#E6E1DA',
		'radius'               => 14,
		'font_family'          => 'Be Vietnam Pro',
		'load_google_font'     => 'yes',
		'admin_email'          => '',
		'email_from_name'      => '',
		'email_footer'         => '',
		'emails_enabled'       => 'yes',
		'archive_image_id'     => 0,
		'github_repo'          => '',
		'delete_data'          => 'no',
	);
}

/**
 * Get a plugin setting.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Fallback.
 * @return mixed
 */
function tbk_get_option( $key, $default = null ) {
	// get_option() is cached by WordPress.
	$saved    = (array) get_option( 'tbk_settings', array() );
	$defaults = tbk_default_settings();
	$fallback = null !== $default ? $default : ( isset( $defaults[ $key ] ) ? $defaults[ $key ] : null );
	if ( ! array_key_exists( $key, $saved ) ) {
		return $fallback;
	}
	$value = $saved[ $key ];
	// Empty numeric settings fall back to their default; empty text stays empty (e.g. font = inherit).
	if ( '' === $value && ( is_int( $fallback ) || null !== $default ) ) {
		return $fallback;
	}
	return $value;
}

/**
 * Is WooCommerce active?
 *
 * @return bool
 */
function tbk_is_wc_active() {
	return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
}

/**
 * Format money.
 *
 * @param float $amount Amount.
 * @return string HTML.
 */
function tbk_price( $amount ) {
	$amount = (float) $amount;
	if ( function_exists( 'wc_price' ) ) {
		return wc_price( $amount );
	}
	$decimals = (int) apply_filters( 'tbk_price_decimals', 0 );
	return esc_html( number_format_i18n( $amount, $decimals ) . ' ' . apply_filters( 'tbk_currency_symbol', '₫' ) );
}

/**
 * Plain text money (for emails / CSV / JS).
 *
 * @param float $amount Amount.
 * @return string
 */
function tbk_price_text( $amount ) {
	return html_entity_decode( wp_strip_all_tags( tbk_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
}

/**
 * Number of decimals used for amounts.
 *
 * @return int
 */
function tbk_decimals() {
	return function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : (int) apply_filters( 'tbk_price_decimals', 0 );
}

/**
 * Round an amount using store decimals.
 *
 * @param float $amount Amount.
 * @return float
 */
function tbk_round( $amount ) {
	return round( (float) $amount, tbk_decimals() );
}

/**
 * Format a Y-m-d date using the site date format.
 *
 * @param string $date   Y-m-d.
 * @param string $format Optional format.
 * @return string
 */
function tbk_format_date( $date, $format = '' ) {
	if ( empty( $date ) || '0000-00-00' === $date ) {
		return '';
	}
	$format = $format ? $format : get_option( 'date_format', 'd/m/Y' );
	$dt     = date_create_immutable( $date, wp_timezone() );
	return $dt ? wp_date( $format, $dt->getTimestamp() ) : $date;
}

/**
 * Weekday + date label, e.g. "Sat, 20/12/2026".
 *
 * @param string $date Y-m-d.
 * @return string
 */
function tbk_format_date_long( $date ) {
	return tbk_format_date( $date, 'D, ' . get_option( 'date_format', 'd/m/Y' ) );
}

/**
 * Tour meta getter with ACF override support.
 *
 * @param int    $tour_id Tour ID.
 * @param string $key     Key without prefix.
 * @param mixed  $default Default.
 * @return mixed
 */
function tbk_get_tour_meta( $tour_id, $key, $default = '' ) {
	$value = get_post_meta( $tour_id, '_tbk_' . $key, true );
	if ( '' === $value || null === $value || array() === $value ) {
		$value = $default;
	}
	/**
	 * Filter a tour field. ACF integration uses this to supply values from ACF fields.
	 */
	return apply_filters( 'tbk_tour_meta', $value, $tour_id, $key, $default );
}

/**
 * Split a textarea into non-empty lines.
 *
 * @param string|array $text Text.
 * @return array
 */
function tbk_lines( $text ) {
	if ( is_array( $text ) ) {
		return array_values( array_filter( array_map( 'trim', $text ) ) );
	}
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
}

/**
 * Duration label, e.g. "3 days 2 nights".
 *
 * @param int $tour_id Tour.
 * @return string
 */
function tbk_duration_label( $tour_id ) {
	$custom = tbk_get_tour_meta( $tour_id, 'duration_text' );
	if ( $custom ) {
		return $custom;
	}
	$days   = (int) tbk_get_tour_meta( $tour_id, 'duration_days', 0 );
	$nights = (int) tbk_get_tour_meta( $tour_id, 'duration_nights', 0 );
	if ( ! $days ) {
		return '';
	}
	/* translators: %d: number of days */
	$label = sprintf( _n( '%d day', '%d days', $days, 'tour-booking' ), $days );
	if ( $nights ) {
		/* translators: %d: number of nights */
		$label .= ' ' . sprintf( _n( '%d night', '%d nights', $nights, 'tour-booking' ), $nights );
	}
	return $label;
}

/**
 * Term names for a tour taxonomy.
 *
 * @param int    $tour_id  Tour.
 * @param string $taxonomy Taxonomy.
 * @return string
 */
function tbk_term_list( $tour_id, $taxonomy ) {
	$terms = get_the_terms( $tour_id, $taxonomy );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return '';
	}
	return implode( ', ', wp_list_pluck( $terms, 'name' ) );
}

/**
 * Locate a template (theme override: yourtheme/tour-booking/{name}).
 *
 * @param string $name Template file name.
 * @return string
 */
function tbk_locate_template( $name ) {
	$theme = locate_template( array( 'tour-booking/' . $name ) );
	$path  = $theme ? $theme : TBK_PATH . 'templates/' . $name;
	return apply_filters( 'tbk_locate_template', $path, $name );
}

/**
 * Render a template and return HTML.
 *
 * @param string $name Template.
 * @param array  $args Variables.
 * @return string
 */
function tbk_get_template_html( $name, $args = array() ) {
	$file = tbk_locate_template( $name );
	if ( ! file_exists( $file ) ) {
		return '';
	}
	ob_start();
	// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	extract( $args, EXTR_SKIP );
	include $file;
	return ob_get_clean();
}

/**
 * Booking statuses.
 *
 * @return array
 */
function tbk_booking_statuses() {
	return apply_filters(
		'tbk_booking_statuses',
		array(
			'held'         => __( 'Seats held', 'tour-booking' ),
			'pending'      => __( 'Awaiting payment', 'tour-booking' ),
			'confirmed'    => __( 'Confirmed', 'tour-booking' ),
			'completed'    => __( 'Completed', 'tour-booking' ),
			'needs_review' => __( 'Needs review', 'tour-booking' ),
			'request'      => __( 'Private request', 'tour-booking' ),
			'quoted'       => __( 'Quoted', 'tour-booking' ),
			'cancelled'    => __( 'Cancelled', 'tour-booking' ),
			'expired'      => __( 'Expired', 'tour-booking' ),
		)
	);
}

/**
 * Status label.
 *
 * @param string $status Status.
 * @return string
 */
function tbk_status_label( $status ) {
	$all = tbk_booking_statuses();
	return isset( $all[ $status ] ) ? $all[ $status ] : $status;
}

/**
 * Guest types.
 *
 * @param int $tour_id Optional tour for custom labels.
 * @return array
 */
function tbk_guest_types( $tour_id = 0 ) {
	$types = array(
		'adult'  => __( 'Adult', 'tour-booking' ),
		'child'  => __( 'Child', 'tour-booking' ),
		'infant' => __( 'Infant', 'tour-booking' ),
	);
	if ( $tour_id ) {
		foreach ( array_keys( $types ) as $type ) {
			$custom = tbk_get_tour_meta( $tour_id, $type . '_label' );
			if ( $custom ) {
				$types[ $type ] = $custom;
			}
		}
	}
	return $types;
}

/**
 * Current UTC MySQL datetime.
 *
 * @param int $offset_seconds Offset.
 * @return string
 */
function tbk_utc_now( $offset_seconds = 0 ) {
	return gmdate( 'Y-m-d H:i:s', time() + (int) $offset_seconds );
}

/**
 * Today's date in site timezone.
 *
 * @return string Y-m-d.
 */
function tbk_today() {
	return wp_date( 'Y-m-d' );
}

/**
 * Sanitize a decimal amount.
 *
 * @param mixed $value Value.
 * @return float
 */
function tbk_sanitize_amount( $value ) {
	if ( is_string( $value ) ) {
		$value = str_replace( array( ' ', "\xc2\xa0" ), '', $value );
		// Accept "1.500.000" or "1,500,000" style thousands separators for integer currencies.
		if ( preg_match( '/^\d{1,3}([.,]\d{3})+$/', $value ) ) {
			$value = str_replace( array( '.', ',' ), '', $value );
		} else {
			$value = str_replace( ',', '.', $value );
		}
	}
	return max( 0, (float) $value );
}

/**
 * Sanitize a Y-m-d date.
 *
 * @param string $date Date.
 * @return string Empty if invalid.
 */
function tbk_sanitize_date( $date ) {
	$date = sanitize_text_field( (string) $date );
	$dt   = DateTime::createFromFormat( 'Y-m-d', $date );
	return ( $dt && $dt->format( 'Y-m-d' ) === $date ) ? $date : '';
}

/**
 * Sanitize H:i time.
 *
 * @param string $time Time.
 * @return string
 */
function tbk_sanitize_time( $time ) {
	$time = sanitize_text_field( (string) $time );
	return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $time ) ? $time : '';
}

/**
 * Brand CSS variables.
 *
 * @return string
 */
function tbk_css_variables() {
	$font = sanitize_text_field( tbk_get_option( 'font_family' ) );
	$vars = array(
		'--tbk-bg'      => sanitize_hex_color( tbk_get_option( 'color_bg' ) ),
		'--tbk-text'    => sanitize_hex_color( tbk_get_option( 'color_text' ) ),
		'--tbk-primary' => sanitize_hex_color( tbk_get_option( 'color_primary' ) ),
		'--tbk-border'  => sanitize_hex_color( tbk_get_option( 'color_border' ) ),
		'--tbk-radius'  => absint( tbk_get_option( 'radius' ) ) . 'px',
		'--tbk-font'    => $font ? '"' . str_replace( '"', '', $font ) . '", system-ui, -apple-system, "Segoe UI", sans-serif' : 'inherit',
	);
	$css = '';
	foreach ( $vars as $k => $v ) {
		if ( $v ) {
			$css .= $k . ':' . $v . ';';
		}
	}
	return ':root{' . $css . '}';
}

/**
 * URL of the "manage my booking" page for a booking.
 *
 * @param object $booking Booking row.
 * @return string
 */
function tbk_manage_url( $booking ) {
	$page_id = (int) tbk_get_option( 'manage_page_id' );
	$base    = $page_id ? get_permalink( $page_id ) : home_url( '/' );
	return add_query_arg(
		array(
			'tbk_booking' => rawurlencode( $booking->booking_code ),
			'tbk_key'     => TBK_Bookings::access_key( $booking ),
		),
		$base
	);
}

/**
 * Log helper (uses WC logger when available).
 *
 * @param string $message Message.
 * @param string $level   Level.
 */
function tbk_log( $message, $level = 'info' ) {
	if ( function_exists( 'wc_get_logger' ) ) {
		wc_get_logger()->log( $level, $message, array( 'source' => 'tour-booking' ) );
	} elseif ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( '[tour-booking] ' . $message );
	}
}

/**
 * URL of a plugin admin page (registered under the Tours menu).
 *
 * @param string $page Page slug.
 * @param array  $args Query args.
 * @return string
 */
function tbk_admin_url( $page, $args = array() ) {
	return add_query_arg( array_merge( array( 'post_type' => 'tbk_tour', 'page' => $page ), $args ), admin_url( 'edit.php' ) );
}

/**
 * Open the page: classic theme header, or block theme header template part.
 */
function tbk_get_header() {
	if ( ! wp_is_block_theme() ) {
		get_header();
		return;
	}
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
	<?php
	echo do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Close the page (classic footer or block theme footer template part).
 */
function tbk_get_footer() {
	if ( ! wp_is_block_theme() ) {
		get_footer();
		return;
	}
	echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	?>
</div>
	<?php wp_footer(); ?>
</body>
</html>
	<?php
}
