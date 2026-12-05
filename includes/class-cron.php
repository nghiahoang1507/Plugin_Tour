<?php
/**
 * Scheduled jobs.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cron.
 */
class TBK_Cron {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval
		add_action( 'tbk_expire_holds', array( __CLASS__, 'expire_holds' ) );
		add_action( 'tbk_daily', array( __CLASS__, 'daily' ) );
	}

	/**
	 * Add a 5-minute schedule.
	 *
	 * @param array $s Schedules.
	 * @return array
	 */
	public static function schedules( $s ) {
		$s['tbk_five_minutes'] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 5 minutes (Tour Booking)', 'tour-booking' ),
		);
		return $s;
	}

	/**
	 * Schedule events.
	 */
	public static function schedule() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval
		if ( ! wp_next_scheduled( 'tbk_expire_holds' ) ) {
			wp_schedule_event( time() + 60, 'tbk_five_minutes', 'tbk_expire_holds' );
		}
		if ( ! wp_next_scheduled( 'tbk_daily' ) ) {
			wp_schedule_event( strtotime( 'tomorrow 00:15' ), 'daily', 'tbk_daily' );
		}
	}

	/**
	 * Unschedule.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( 'tbk_expire_holds' );
		wp_clear_scheduled_hook( 'tbk_daily' );
	}

	/**
	 * Expire holds.
	 */
	public static function expire_holds() {
		TBK_Bookings::expire_holds();
	}

	/**
	 * Daily maintenance: mark past trips completed, refresh tour listing caches.
	 */
	public static function daily() {
		TBK_Bookings::complete_past();
		$ids = get_posts(
			array(
				'post_type'      => TBK_Post_Types::POST_TYPE,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => -1,
			)
		);
		foreach ( $ids as $id ) {
			TBK_Departures::refresh_tour_cache( $id );
		}
	}
}
