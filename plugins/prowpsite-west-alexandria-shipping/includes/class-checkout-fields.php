<?php
/**
 * Checkout district (منطقة) field for Alexandria.
 *
 * @package ProWPSite_West_Alexandria_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ProWPSite_West_Alex_Checkout_Fields
 */
class ProWPSite_West_Alex_Checkout_Fields {

	const ALEX_STATE = 'EGALX';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'add_district_fields' ), 20 );
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate_district_fields' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( __CLASS__, 'save_district_meta' ) );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'display_billing_district' ) );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( __CLASS__, 'display_shipping_district' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
	}

	/**
	 * Field definition shared by billing/shipping.
	 *
	 * Required is enforced in validate_district_fields() only for EGALX,
	 * so WC core does not block other governorates on a hidden field.
	 *
	 * @return array<string, mixed>
	 */
	private static function field_args() {
		return array(
			'type'        => 'text',
			'label'       => 'منطقة / District',
			'placeholder' => 'مثال: العامرية',
			'required'    => false,
			'class'       => array( 'form-row-wide', 'prowpsite-district-field' ),
			'priority'    => 85,
			'clear'       => true,
		);
	}

	/**
	 * Whether current checkout context is Alexandria EG.
	 *
	 * @param string $which billing|shipping.
	 * @return bool
	 */
	public static function is_alexandria_context( $which = 'billing' ) {
		$country = '';
		$state   = '';

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WC checkout update flow.
		if ( 'shipping' === $which ) {
			$country = isset( $_POST['shipping_country'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_country'] ) ) : '';
			$state   = isset( $_POST['shipping_state'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_state'] ) ) : '';
		} else {
			$country = isset( $_POST['billing_country'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_country'] ) ) : '';
			$state   = isset( $_POST['billing_state'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_state'] ) ) : '';
		}
		// phpcs:enable

		if ( '' === $country && function_exists( 'WC' ) && WC()->customer ) {
			if ( 'shipping' === $which ) {
				$country = WC()->customer->get_shipping_country();
				$state   = WC()->customer->get_shipping_state();
			} else {
				$country = WC()->customer->get_billing_country();
				$state   = WC()->customer->get_billing_state();
			}
		}

		return ( 'EG' === $country && self::ALEX_STATE === $state );
	}

	/**
	 * Add district fields.
	 *
	 * @param array<string, mixed> $fields Checkout fields.
	 * @return array<string, mixed>
	 */
	public static function add_district_fields( $fields ) {
		if ( isset( $fields['billing'] ) && is_array( $fields['billing'] ) ) {
			$fields['billing']['billing_district'] = self::field_args();
		}
		if ( isset( $fields['shipping'] ) && is_array( $fields['shipping'] ) ) {
			$fields['shipping']['shipping_district'] = self::field_args();
		}

		return $fields;
	}

	/**
	 * Require district when Alexandria + enabled places.
	 *
	 * @return void
	 */
	public static function validate_district_fields() {
		if ( ! ProWPSite_West_Alex_Settings::has_enabled_places() ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$ship_diff = ! empty( $_POST['ship_to_different_address'] );
		// phpcs:enable

		if ( $ship_diff ) {
			if ( self::is_alexandria_context( 'shipping' ) ) {
				$district = isset( $_POST['shipping_district'] ) ? sanitize_text_field( wp_unslash( $_POST['shipping_district'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
				if ( '' === $district ) {
					wc_add_notice( 'يرجى إدخال المنطقة / Please enter the district.', 'error' );
				}
			}
			return;
		}

		if ( self::is_alexandria_context( 'billing' ) ) {
			$district = isset( $_POST['billing_district'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_district'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( '' === $district ) {
				wc_add_notice( 'يرجى إدخال المنطقة / Please enter the district.', 'error' );
			}
		}
	}

	/**
	 * Persist district meta on the order.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function save_district_meta( $order_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST['billing_district'] ) ) {
			update_post_meta( $order_id, '_billing_district', sanitize_text_field( wp_unslash( $_POST['billing_district'] ) ) );
		}
		if ( isset( $_POST['shipping_district'] ) ) {
			update_post_meta( $order_id, '_shipping_district', sanitize_text_field( wp_unslash( $_POST['shipping_district'] ) ) );
		}
		// phpcs:enable
	}

	/**
	 * Admin billing district display.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function display_billing_district( $order ) {
		$district = $order->get_meta( '_billing_district', true );
		if ( '' === $district || false === $district ) {
			return;
		}
		echo '<p><strong>' . esc_html__( 'منطقة / District', 'prowpsite' ) . ':</strong> ' . esc_html( $district ) . '</p>';
	}

	/**
	 * Admin shipping district display.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public static function display_shipping_district( $order ) {
		$district = $order->get_meta( '_shipping_district', true );
		if ( '' === $district || false === $district ) {
			return;
		}
		echo '<p><strong>' . esc_html__( 'منطقة / District', 'prowpsite' ) . ':</strong> ' . esc_html( $district ) . '</p>';
	}

	/**
	 * Checkout scripts.
	 *
	 * @return void
	 */
	public static function enqueue_scripts() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
			return;
		}

		wp_enqueue_script(
			'prowpsite-west-alex-district',
			PROWPSITE_WEST_ALEX_URL . 'assets/js/checkout-district.js',
			array( 'jquery', 'wc-checkout' ),
			PROWPSITE_WEST_ALEX_VERSION,
			true
		);

		wp_localize_script(
			'prowpsite-west-alex-district',
			'prowpsiteWestAlex',
			array(
				'alexState' => self::ALEX_STATE,
			)
		);
	}
}
