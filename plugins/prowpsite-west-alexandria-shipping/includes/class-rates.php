<?php
/**
 * Behavior A: replace paid package rates when district matches.
 *
 * @package ProWPSite_West_Alexandria_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ProWPSite_West_Alex_Rates
 */
class ProWPSite_West_Alex_Rates {

	const ALEX_STATE = 'EGALX';

	/**
	 * Method IDs that must never be rewritten to district price.
	 *
	 * @var string[]
	 */
	private static $preserve_method_ids = array(
		'free_shipping',
		'local_pickup',
		'pickup_location',
	);

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_package_rates', array( __CLASS__, 'filter_package_rates' ), 100, 2 );
	}

	/**
	 * Resolve customer district for the package.
	 *
	 * @param array<string, mixed> $package Shipping package.
	 * @return string
	 */
	public static function resolve_district( $package ) {
		$district = '';

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WC checkout AJAX.
		$ship_diff = ! empty( $_POST['ship_to_different_address'] );
		if ( $ship_diff && isset( $_POST['shipping_district'] ) ) {
			$district = sanitize_text_field( wp_unslash( $_POST['shipping_district'] ) );
		} elseif ( isset( $_POST['billing_district'] ) ) {
			$district = sanitize_text_field( wp_unslash( $_POST['billing_district'] ) );
		}
		// phpcs:enable

		if ( '' === $district && function_exists( 'WC' ) && WC()->session ) {
			$session_district = WC()->session->get( 'prowpsite_west_alex_district' );
			if ( is_string( $session_district ) ) {
				$district = $session_district;
			}
		}

		if ( '' === $district && function_exists( 'WC' ) && WC()->checkout() ) {
			$checkout = WC()->checkout();
			$from_ship = $checkout->get_value( 'shipping_district' );
			$from_bill = $checkout->get_value( 'billing_district' );
			if ( $ship_diff && is_string( $from_ship ) && '' !== $from_ship ) {
				$district = $from_ship;
			} elseif ( is_string( $from_bill ) ) {
				$district = $from_bill;
			}
		}

		return is_string( $district ) ? $district : '';
	}

	/**
	 * Remember district in session when posted.
	 *
	 * @return void
	 */
	public static function capture_district_session() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST['shipping_district'] ) && ! empty( $_POST['ship_to_different_address'] ) ) {
			WC()->session->set( 'prowpsite_west_alex_district', sanitize_text_field( wp_unslash( $_POST['shipping_district'] ) ) );
		} elseif ( isset( $_POST['billing_district'] ) ) {
			WC()->session->set( 'prowpsite_west_alex_district', sanitize_text_field( wp_unslash( $_POST['billing_district'] ) ) );
		}
		// phpcs:enable
	}

	/**
	 * Filter rates — Behavior A replace.
	 *
	 * @param array<string, WC_Shipping_Rate> $rates   Rates.
	 * @param array<string, mixed>            $package Package.
	 * @return array<string, WC_Shipping_Rate>
	 */
	public static function filter_package_rates( $rates, $package ) {
		self::capture_district_session();

		if ( empty( $rates ) || ! is_array( $rates ) ) {
			return $rates;
		}

		$state = '';
		if ( isset( $package['destination']['state'] ) ) {
			$state = (string) $package['destination']['state'];
		}
		if ( self::ALEX_STATE !== $state ) {
			return $rates;
		}

		// Free shipping wins — do not force district price.
		foreach ( $rates as $rate ) {
			if ( $rate instanceof WC_Shipping_Rate && 'free_shipping' === $rate->get_method_id() ) {
				return $rates;
			}
		}

		$district = self::resolve_district( $package );
		if ( '' === $district ) {
			return $rates;
		}

		$match = ProWPSite_West_Alex_Matcher::match( $district, ProWPSite_West_Alex_Settings::get_places() );
		if ( null === $match ) {
			return $rates;
		}

		$price = (float) $match['price'];
		$label = isset( $match['label'] ) ? (string) $match['label'] : '';

		foreach ( $rates as $rate_id => $rate ) {
			if ( ! $rate instanceof WC_Shipping_Rate ) {
				continue;
			}

			$method_id = $rate->get_method_id();
			if ( in_array( $method_id, self::$preserve_method_ids, true ) ) {
				continue;
			}

			$rate->set_cost( $price );

			if ( '' !== $label ) {
				$current_label = $rate->get_label();
				if ( false === strpos( $current_label, $label ) ) {
					$rate->set_label( $current_label . ' — ' . $label );
				}
			}

			$rates[ $rate_id ] = $rate;
		}

		return $rates;
	}
}
