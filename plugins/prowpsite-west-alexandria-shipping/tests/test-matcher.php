<?php
/**
 * Lightweight matcher tests (no WordPress bootstrap).
 *
 * Run: php plugins/prowpsite-west-alexandria-shipping/tests/test-matcher.php
 *
 * @package ProWPSite_West_Alexandria_Shipping
 */

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/includes/class-matcher.php';

$rows = ProWPSite_West_Alex_Matcher::default_seed_rows();

$amreya = ProWPSite_West_Alex_Matcher::match( 'العامرية', $rows );
if ( ! $amreya || 120.0 !== (float) $amreya['price'] ) {
	fwrite( STDERR, "FAIL: Arabic العامرية should match 120\n" );
	exit( 1 );
}

$latin = ProWPSite_West_Alex_Matcher::match( 'Amreya', $rows );
if ( ! $latin || 'العامرية' !== $latin['label'] ) {
	fwrite( STDERR, "FAIL: Latin Amreya should match العامرية\n" );
	exit( 1 );
}

$wardian = ProWPSite_West_Alex_Matcher::match( 'El Wardian', $rows );
if ( ! $wardian || 'الورديان' !== $wardian['label'] ) {
	fwrite( STDERR, "FAIL: El Wardian should match الورديان\n" );
	exit( 1 );
}

$agamy = ProWPSite_West_Alex_Matcher::match( 'العجمى', $rows );
if ( ! $agamy || 'العجمي' !== $agamy['label'] ) {
	fwrite( STDERR, "FAIL: العجمى variant should match العجمي\n" );
	exit( 1 );
}

$unknown = ProWPSite_West_Alex_Matcher::match( 'unknown-place', $rows );
if ( null !== $unknown ) {
	fwrite( STDERR, "FAIL: unknown should be null\n" );
	exit( 1 );
}

$disabled_rows = array_map(
	static function ( $row ) {
		if ( 'العجمي' === $row['label'] ) {
			$row['enabled'] = false;
		}
		return $row;
	},
	$rows
);
$disabled = ProWPSite_West_Alex_Matcher::match( 'العجمي', $disabled_rows );
if ( null !== $disabled ) {
	fwrite( STDERR, "FAIL: disabled row must be ignored\n" );
	exit( 1 );
}

echo "OK\n";
exit( 0 );
