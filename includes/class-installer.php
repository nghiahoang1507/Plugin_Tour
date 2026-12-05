<?php
/**
 * Activation, database schema and upgrades.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Installer.
 */
class TBK_Installer {

	/**
	 * Table names.
	 *
	 * @param string $name departures|bookings|passengers.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'tbk_' . $name;
	}

	/**
	 * Activation.
	 */
	public static function activate() {
		self::create_tables();
		self::create_pages();
		TBK_Post_Types::register();
		flush_rewrite_rules();
		TBK_Cron::schedule();
		update_option( 'tbk_db_version', TBK_DB_VERSION );
		add_option( 'tbk_settings', array() );
		set_transient( 'tbk_activated', 1, 60 );
	}

	/**
	 * Deactivation.
	 */
	public static function deactivate() {
		TBK_Cron::unschedule();
		flush_rewrite_rules();
	}

	/**
	 * Run DB upgrade if needed.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'tbk_db_version' ) !== TBK_DB_VERSION ) {
			self::create_tables();
			update_option( 'tbk_db_version', TBK_DB_VERSION );
			TBK_Cron::schedule();
		}
	}

	/**
	 * Create / update tables via dbDelta.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset    = $wpdb->get_charset_collate();
		$departures = self::table( 'departures' );
		$bookings   = self::table( 'bookings' );
		$passengers = self::table( 'passengers' );
		$rooms      = self::table( 'room_types' );
		$rates      = self::table( 'room_rates' );
		$lines      = self::table( 'booking_rooms' );

		$sql = "CREATE TABLE {$departures} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  tour_id bigint(20) unsigned NOT NULL,
  start_date date NOT NULL,
  start_time varchar(5) NOT NULL DEFAULT '',
  capacity int(11) NOT NULL DEFAULT 0,
  price_adult decimal(19,4) DEFAULT NULL,
  price_child decimal(19,4) DEFAULT NULL,
  price_infant decimal(19,4) DEFAULT NULL,
  cutoff_hours int(11) DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'open',
  label varchar(191) NOT NULL DEFAULT '',
  note text NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY tour_date (tour_id,start_date),
  KEY start_date (start_date),
  KEY status (status)
) {$charset};
CREATE TABLE {$bookings} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  booking_code varchar(32) NOT NULL,
  booking_type varchar(20) NOT NULL DEFAULT 'scheduled',
  status varchar(20) NOT NULL DEFAULT 'held',
  tour_id bigint(20) unsigned NOT NULL,
  departure_id bigint(20) unsigned NOT NULL DEFAULT 0,
  requested_date date DEFAULT NULL,
  seats int(11) NOT NULL DEFAULT 0,
  adults int(11) NOT NULL DEFAULT 0,
  children int(11) NOT NULL DEFAULT 0,
  infants int(11) NOT NULL DEFAULT 0,
  pickup varchar(191) NOT NULL DEFAULT '',
  extras longtext NULL,
  breakdown longtext NULL,
  total decimal(19,4) NOT NULL DEFAULT 0,
  pay_mode varchar(20) NOT NULL DEFAULT 'full',
  amount_due_now decimal(19,4) NOT NULL DEFAULT 0,
  paid_amount decimal(19,4) NOT NULL DEFAULT 0,
  currency varchar(10) NOT NULL DEFAULT '',
  customer_name varchar(191) NOT NULL DEFAULT '',
  customer_phone varchar(50) NOT NULL DEFAULT '',
  customer_email varchar(191) NOT NULL DEFAULT '',
  customer_note text NULL,
  staff_note text NULL,
  order_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  session_key varchar(64) NOT NULL DEFAULT '',
  hold_expires datetime DEFAULT NULL,
  secret varchar(64) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY booking_code (booking_code),
  KEY departure_status (departure_id,status),
  KEY tour_id (tour_id),
  KEY order_id (order_id),
  KEY status (status),
  KEY customer_email (customer_email)
) {$charset};
CREATE TABLE {$passengers} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  booking_id bigint(20) unsigned NOT NULL,
  guest_type varchar(20) NOT NULL DEFAULT 'adult',
  full_name varchar(191) NOT NULL DEFAULT '',
  gender varchar(20) NOT NULL DEFAULT '',
  birth_date date DEFAULT NULL,
  id_number varchar(64) NOT NULL DEFAULT '',
  phone varchar(50) NOT NULL DEFAULT '',
  note text NULL,
  sort_order int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY booking_id (booking_id)
) {$charset};
CREATE TABLE {$rooms} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  hotel_id bigint(20) unsigned NOT NULL,
  name varchar(191) NOT NULL DEFAULT '',
  description text NULL,
  image_id bigint(20) unsigned NOT NULL DEFAULT 0,
  quantity int(11) NOT NULL DEFAULT 1,
  max_adults int(11) NOT NULL DEFAULT 2,
  max_children int(11) NOT NULL DEFAULT 0,
  max_extra_beds int(11) NOT NULL DEFAULT 0,
  beds varchar(191) NOT NULL DEFAULT '',
  view varchar(191) NOT NULL DEFAULT '',
  size int(11) NOT NULL DEFAULT 0,
  amenities text NULL,
  base_price decimal(19,4) DEFAULT NULL,
  weekend_price decimal(19,4) DEFAULT NULL,
  extra_bed_price decimal(19,4) DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'active',
  sort_order int(11) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY hotel_id (hotel_id)
) {$charset};
CREATE TABLE {$rates} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  room_type_id bigint(20) unsigned NOT NULL,
  rate_date date NOT NULL,
  price decimal(19,4) DEFAULT NULL,
  allotment int(11) DEFAULT NULL,
  closed tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY room_date (room_type_id,rate_date)
) {$charset};
CREATE TABLE {$lines} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  booking_id bigint(20) unsigned NOT NULL,
  room_type_id bigint(20) unsigned NOT NULL,
  hotel_id bigint(20) unsigned NOT NULL,
  check_in date NOT NULL,
  check_out date NOT NULL,
  rooms int(11) NOT NULL DEFAULT 1,
  extra_beds int(11) NOT NULL DEFAULT 0,
  amount decimal(19,4) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY booking_id (booking_id),
  KEY room_dates (room_type_id,check_in,check_out)
) {$charset};";

		dbDelta( $sql );
	}

	/**
	 * Create the "Manage booking" page.
	 */
	public static function create_pages() {
		$settings = (array) get_option( 'tbk_settings', array() );
		if ( ! empty( $settings['manage_page_id'] ) && get_post( $settings['manage_page_id'] ) ) {
			return;
		}
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'My booking', 'tour-booking' ),
				'post_name'    => 'my-booking',
				'post_content' => '<!-- wp:shortcode -->[tbk_manage_booking]<!-- /wp:shortcode -->',
			)
		);
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			$settings['manage_page_id'] = $page_id;
			update_option( 'tbk_settings', $settings );
		}
	}

	/**
	 * Remove all plugin data (called from uninstall.php when enabled).
	 */
	public static function uninstall() {
		global $wpdb;
		foreach ( array( 'departures', 'bookings', 'passengers', 'room_types', 'room_rates', 'booking_rooms' ) as $t ) {
			$table = self::table( $t );
			$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		delete_option( 'tbk_settings' );
		delete_option( 'tbk_db_version' );
		delete_option( 'tbk_product_id' );
	}
}
