<?php
/**
 * Uninstall: removes data only when "Delete data on uninstall" is enabled in settings.
 *
 * @package TourBooking
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$tbk_settings = (array) get_option( 'tbk_settings', array() );
if ( empty( $tbk_settings['delete_data'] ) || 'yes' !== $tbk_settings['delete_data'] ) {
	return;
}

global $wpdb;
foreach ( array( 'departures', 'bookings', 'passengers', 'room_types', 'room_rates', 'booking_rooms' ) as $tbk_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'tbk_' . $tbk_table ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
}
$tbk_product = (int) get_option( 'tbk_product_id' );
if ( $tbk_product ) {
	wp_delete_post( $tbk_product, true );
}
foreach ( array( 'tbk_settings', 'tbk_db_version', 'tbk_product_id' ) as $tbk_option ) {
	delete_option( $tbk_option );
}
delete_site_transient( 'tbk_github_release' );
wp_clear_scheduled_hook( 'tbk_expire_holds' );
wp_clear_scheduled_hook( 'tbk_daily' );
