<?php
/**
 * District matching helpers for West Alexandria shipping.
 *
 * @package ProWPSite_West_Alexandria_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ProWPSite_West_Alex_Matcher
 */
class ProWPSite_West_Alex_Matcher {

	/**
	 * Default seed rows (idempotent seed source).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function default_seed_rows() {
		return array(
			array(
				'label'          => 'العامرية',
				'match_strings'  => "العامرية\nالعامريه\nAmreya\nEl Amreya",
				'price'          => 120,
				'enabled'        => true,
			),
			array(
				'label'          => 'الورديان',
				'match_strings'  => "الورديان\nEl Wardian\nWardian",
				'price'          => 120,
				'enabled'        => true,
			),
			array(
				'label'          => 'العجمي',
				'match_strings'  => "العجمي\nالعجمى\nAgamy\nEl Agamy",
				'price'          => 120,
				'enabled'        => true,
			),
		);
	}

	/**
	 * Normalize text for matching only.
	 *
	 * @param string $text Raw district or alias.
	 * @return string
	 */
	public static function normalize( $text ) {
		$text = is_string( $text ) ? $text : '';
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) );

		if ( function_exists( 'mb_strtolower' ) ) {
			$text = mb_strtolower( $text, 'UTF-8' );
		} else {
			$text = strtolower( $text );
		}

		// Arabic orthographic variants (matching only).
		$from = array( 'ى', 'ة', 'أ', 'إ', 'آ', 'ؤ', 'ئ' );
		$to   = array( 'ي', 'ه', 'ا', 'ا', 'ا', 'و', 'ي' );
		$text = str_replace( $from, $to, $text );

		return $text;
	}

	/**
	 * Split match_strings into aliases.
	 *
	 * @param string $match_strings Raw aliases.
	 * @return string[]
	 */
	public static function split_aliases( $match_strings ) {
		$match_strings = is_string( $match_strings ) ? $match_strings : '';
		$parts         = preg_split( '/[\n\r,،]+/u', $match_strings );
		$aliases       = array();

		if ( ! is_array( $parts ) ) {
			return $aliases;
		}

		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( '' !== $part ) {
				$aliases[] = $part;
			}
		}

		return $aliases;
	}

	/**
	 * Find first enabled matching row.
	 *
	 * @param string               $district Customer district text.
	 * @param array<int, mixed>    $rows     Codestar group rows.
	 * @return array<string, mixed>|null
	 */
	public static function match( $district, $rows ) {
		$needle = self::normalize( $district );
		if ( '' === $needle || ! is_array( $rows ) ) {
			return null;
		}

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$enabled = isset( $row['enabled'] ) ? $row['enabled'] : true;
			if ( empty( $enabled ) || '0' === $enabled || false === $enabled ) {
				continue;
			}

			$price = isset( $row['price'] ) ? $row['price'] : null;
			if ( ! is_numeric( $price ) || (float) $price < 0 ) {
				continue;
			}

			$aliases = self::split_aliases( isset( $row['match_strings'] ) ? $row['match_strings'] : '' );
			if ( isset( $row['label'] ) && is_string( $row['label'] ) && '' !== trim( $row['label'] ) ) {
				$aliases[] = $row['label'];
			}

			foreach ( $aliases as $alias ) {
				if ( $needle === self::normalize( $alias ) ) {
					$row['price'] = (float) $price;
					return $row;
				}
			}
		}

		return null;
	}
}
