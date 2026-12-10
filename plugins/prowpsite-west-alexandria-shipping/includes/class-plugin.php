<?php
/**
 * Plugin bootstrap wiring.
 *
 * @package ProWPSite_West_Alexandria_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ProWPSite_West_Alex_Plugin
 */
class ProWPSite_West_Alex_Plugin {

	/**
	 * Boot modules after WooCommerce is available.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_woocommerce_notice' ) );
			return;
		}

		ProWPSite_West_Alex_Settings::init();
		ProWPSite_West_Alex_Checkout_Fields::init();
		ProWPSite_West_Alex_Rates::init();
	}

	/**
	 * Admin notice when WooCommerce missing.
	 *
	 * @return void
	 */
	public static function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'ProWPSite West Alexandria Shipping requires WooCommerce.', 'prowpsite' );
		echo '</p></div>';
	}
}
