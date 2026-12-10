<?php
/**
 * Plugin Name: ProWPSite West Alexandria Shipping
 * Description: Codestar-managed West Alexandria district shipping (Behavior A replace) for prowpsite_panel + WooCommerce.
 * Version: 1.0.0
 * Author: ProWPSite / Drdiamond
 * Text Domain: prowpsite
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 *
 * @package ProWPSite_West_Alexandria_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PROWPSITE_WEST_ALEX_VERSION', '1.0.0' );
define( 'PROWPSITE_WEST_ALEX_FILE', __FILE__ );
define( 'PROWPSITE_WEST_ALEX_DIR', plugin_dir_path( __FILE__ ) );
define( 'PROWPSITE_WEST_ALEX_URL', plugin_dir_url( __FILE__ ) );

require_once PROWPSITE_WEST_ALEX_DIR . 'includes/class-matcher.php';
require_once PROWPSITE_WEST_ALEX_DIR . 'includes/class-settings.php';
require_once PROWPSITE_WEST_ALEX_DIR . 'includes/class-checkout-fields.php';
require_once PROWPSITE_WEST_ALEX_DIR . 'includes/class-rates.php';
require_once PROWPSITE_WEST_ALEX_DIR . 'includes/class-plugin.php';

add_action( 'plugins_loaded', array( 'ProWPSite_West_Alex_Plugin', 'init' ), 20 );

register_activation_hook(
	__FILE__,
	static function () {
		if ( ! get_option( ProWPSite_West_Alex_Settings::SEEDED_FLAG ) ) {
			ProWPSite_West_Alex_Settings::maybe_seed_places();
		}
	}
);
