<?php
/**
 * Codestar settings for West Alexandria shipping places.
 *
 * @package ProWPSite_West_Alexandria_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ProWPSite_West_Alex_Settings
 */
class ProWPSite_West_Alex_Settings {

	const OPTION_ID   = 'prowpsite_panel';
	const FIELD_ID    = 'west_alex_shipping_places';
	const SEEDED_FLAG = 'prowpsite_west_alex_seeded';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_csf_section' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'maybe_seed_places' ), 30 );
	}

	/**
	 * Attach CSF section to existing prowpsite_panel.
	 *
	 * @return void
	 */
	public static function register_csf_section() {
		if ( ! class_exists( 'CSF' ) ) {
			return;
		}

		CSF::createSection(
			self::OPTION_ID,
			array(
				'title'  => 'شحن غرب الإسكندرية',
				'icon'   => 'fas fa-shipping-fast',
				'fields' => array(
					array(
						'type'    => 'content',
						'content' => '<p><strong>West Alexandria shipping</strong> — عند تطابق حقل «منطقة» في الدفع مع أحد الأسماء، يُستبدل سعر شحن الإسكندرية بهذا السعر (Behavior A).</p><p>When checkout District matches a row, that price <em>replaces</em> the normal Alexandria shipping rate.</p>',
					),
					array(
						'id'           => self::FIELD_ID,
						'type'         => 'group',
						'title'        => 'أماكن الشحن / Shipping places',
						'button_title' => 'إضافة مكان / Add place',
						'accordion_title_number' => true,
						'fields'       => array(
							array(
								'id'    => 'label',
								'type'  => 'text',
								'title' => 'الاسم / Label',
							),
							array(
								'id'          => 'match_strings',
								'type'        => 'textarea',
								'title'       => 'أسماء المطابقة / Match strings',
								'desc'        => 'سطر أو فاصلة لكل اسم بديل (عربي/إنجليزي). One alias per line or comma-separated.',
							),
							array(
								'id'      => 'price',
								'type'    => 'number',
								'title'   => 'السعر (جنيه) / Price (EGP)',
								'default' => 120,
								'unit'    => 'EGP',
							),
							array(
								'id'      => 'enabled',
								'type'    => 'switcher',
								'title'   => 'مفعّل / Enabled',
								'default' => true,
							),
						),
						'default'      => ProWPSite_West_Alex_Matcher::default_seed_rows(),
					),
				),
			)
		);
	}

	/**
	 * Idempotent seed into prowpsite_panel option when empty.
	 *
	 * @return void
	 */
	public static function maybe_seed_places() {
		if ( get_option( self::SEEDED_FLAG ) ) {
			return;
		}

		$options = get_option( self::OPTION_ID, array() );
		if ( ! is_array( $options ) ) {
			$options = array();
		}

		$existing = isset( $options[ self::FIELD_ID ] ) ? $options[ self::FIELD_ID ] : null;
		if ( is_array( $existing ) && ! empty( $existing ) ) {
			update_option( self::SEEDED_FLAG, 1, false );
			return;
		}

		$options[ self::FIELD_ID ] = ProWPSite_West_Alex_Matcher::default_seed_rows();
		update_option( self::OPTION_ID, $options, false );
		update_option( self::SEEDED_FLAG, 1, false );
	}

	/**
	 * All configured place rows.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_places() {
		$options = get_option( self::OPTION_ID, array() );
		if ( ! is_array( $options ) ) {
			return array();
		}

		$places = isset( $options[ self::FIELD_ID ] ) ? $options[ self::FIELD_ID ] : array();
		return is_array( $places ) ? $places : array();
	}

	/**
	 * Whether any enabled place exists.
	 *
	 * @return bool
	 */
	public static function has_enabled_places() {
		foreach ( self::get_places() as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$enabled = isset( $row['enabled'] ) ? $row['enabled'] : true;
			if ( ! empty( $enabled ) && '0' !== $enabled ) {
				return true;
			}
		}
		return false;
	}
}
