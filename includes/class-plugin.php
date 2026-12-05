<?php
/**
 * Bootstrap.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin.
 */
final class TBK_Plugin {

	/**
	 * Instance.
	 *
	 * @var TBK_Plugin|null
	 */
	protected static $instance = null;

	/**
	 * Singleton.
	 *
	 * @return TBK_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'boot' ), 20 );
		add_action( 'init', array( $this, 'load_textdomain' ), 1 );
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'tour-booking', false, dirname( TBK_BASENAME ) . '/languages' );
	}

	/**
	 * Boot modules.
	 */
	public function boot() {
		TBK_Installer::maybe_upgrade();
		TBK_Post_Types::init();
		TBK_Tour_Meta::init();
		TBK_Hotel_Meta::init();
		TBK_Emails::init();
		TBK_Ajax::init();
		TBK_Frontend::init();
		TBK_Shortcodes::init();
		TBK_Cron::init();
		TBK_WooCommerce::init();
		TBK_ACF::init();
		TBK_Bricks::init();
		TBK_Updater::init();

		if ( is_admin() ) {
			TBK_Admin::init();
			TBK_Settings::init();
		}

		do_action( 'tbk_loaded' );
	}
}
