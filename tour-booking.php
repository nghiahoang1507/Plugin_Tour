<?php
/**
 * Plugin Name:       Tour Booking
 * Plugin URI:        https://github.com/your-github-user/tour-booking
 * Description:       Tour and hotel booking for WordPress: tours, departure schedules, hotel rooms and nightly rates, per-guest pricing, seat and room holds, WooCommerce checkout, ACF fields and Bricks Builder dynamic data.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Your Name
 * Author URI:        https://github.com/your-github-user
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tour-booking
 * Domain Path:       /languages
 * Update URI:        https://github.com/your-github-user/tour-booking
 * WC requires at least: 7.0
 * WC tested up to:   9.5
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

define( 'TBK_VERSION', '1.1.0' );
define( 'TBK_DB_VERSION', '1.1.0' );
define( 'TBK_FILE', __FILE__ );
define( 'TBK_PATH', plugin_dir_path( __FILE__ ) );
define( 'TBK_URL', plugin_dir_url( __FILE__ ) );
define( 'TBK_BASENAME', plugin_basename( __FILE__ ) );

/*
 * GitHub repository used by the updater ("owner/repo").
 * Override in wp-config.php with define( 'TBK_GITHUB_REPO', 'owner/repo' );
 * For a private repository also define( 'TBK_GITHUB_TOKEN', 'ghp_...' );
 */
if ( ! defined( 'TBK_GITHUB_REPO' ) ) {
	define( 'TBK_GITHUB_REPO', 'your-github-user/tour-booking' );
}

require_once TBK_PATH . 'includes/functions.php';
require_once TBK_PATH . 'includes/class-installer.php';
require_once TBK_PATH . 'includes/class-post-types.php';
require_once TBK_PATH . 'includes/class-tour-meta.php';
require_once TBK_PATH . 'includes/class-departures.php';
require_once TBK_PATH . 'includes/class-bookings.php';
require_once TBK_PATH . 'includes/class-pricing.php';
require_once TBK_PATH . 'includes/class-hotels.php';
require_once TBK_PATH . 'includes/class-hotel-meta.php';
require_once TBK_PATH . 'includes/class-emails.php';
require_once TBK_PATH . 'includes/class-ajax.php';
require_once TBK_PATH . 'includes/class-frontend.php';
require_once TBK_PATH . 'includes/class-shortcodes.php';
require_once TBK_PATH . 'includes/class-cron.php';
require_once TBK_PATH . 'includes/class-updater.php';
require_once TBK_PATH . 'includes/integrations/class-woocommerce.php';
require_once TBK_PATH . 'includes/integrations/class-acf.php';
require_once TBK_PATH . 'includes/integrations/class-bricks.php';
require_once TBK_PATH . 'includes/class-plugin.php';

if ( is_admin() ) {
	require_once TBK_PATH . 'includes/admin/class-admin.php';
	require_once TBK_PATH . 'includes/admin/class-bookings-list-table.php';
	require_once TBK_PATH . 'includes/admin/class-settings.php';
}

register_activation_hook( __FILE__, array( 'TBK_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'TBK_Installer', 'deactivate' ) );

// Declare compatibility with WooCommerce HPOS and Cart/Checkout blocks.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Main plugin instance.
 *
 * @return TBK_Plugin
 */
function tbk() {
	return TBK_Plugin::instance();
}

tbk();
