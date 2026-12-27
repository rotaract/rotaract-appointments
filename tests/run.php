<?php
/**
 * Dependency-free tests. Run: php tests/run.php
 * WordPress functions are stubbed; only plugin logic is under test.
 */

const ABSPATH = '/';

function sanitize_text_field( $v ) {
	return trim( strip_tags( (string) $v ) );
}
function sanitize_hex_color( $v ) {
	return preg_match( '/^#[0-9a-f]{3}([0-9a-f]{3})?$/i', $v ) ? $v : null;
}
function absint( $v ) {
	return abs( (int) $v );
}
function esc_url_raw( $url, $protocols ) {
	return preg_match( '#^(' . implode( '|', $protocols ) . ')://#i', $url ) ? $url : '';
}

$notices = array();
function add_settings_error( $setting, $code, $message, $type ) {
	global $notices;
	$notices[] = $message;
}
function get_option( $name ) {
	return array( array( 'name' => "saved $name" ) );
}
function esc_html( $v ) {
	return htmlspecialchars( $v );
}
function __( $v ) {
	return $v;
}

require __DIR__ . '/../public/class-rotaract-appointments-public.php';
require __DIR__ . '/../admin/class-rotaract-appointments-admin.php';

$failed = 0;
function check( string $name, $actual, $expected ): void {
	global $failed;
	if ( $actual !== $expected ) {
		++$failed;
		echo "FAIL $name\n  expected " . json_encode( $expected ) . "\n  got      " . json_encode( $actual ) . "\n";
	}
}

$norm = fn( array $a ) => Rotaract_Appointments_Public::normalize_atts( $a + array(
	'views' => 'listQuarter,dayGridMonth',
	'init'  => 'listQuarter',
	'style' => 'normal',
	'days'  => '0',
) );

check( 'defaults', $norm( array() ), array( 'views' => 'listQuarter,dayGridMonth', 'init' => 'listQuarter', 'style' => 'normal', 'days' => null ) );
check( 'unknown views dropped', $norm( array( 'views' => "listDay,');alert(1);//,dayGridWeek" ) )['views'], 'listDay,dayGridWeek' );
check( 'all views unknown -> default', $norm( array( 'views' => 'x,y' ) )['views'], 'listQuarter,dayGridMonth' );
check( 'init outside views -> first view', $norm( array( 'views' => 'listWeek', 'init' => 'dayGridMonth' ) )['init'], 'listWeek' );
check( 'style injection', $norm( array( 'style' => 'x" onclick="y' ) )['style'], 'normal' );
check( 'style short', $norm( array( 'style' => 'short' ) )['style'], 'short' );
check( 'days numeric', $norm( array( 'days' => '50' ) )['days'], 50 );
check( 'days junk', $norm( array( 'days' => '1);alert(1' ) )['days'], 1 );
check( 'days null string', $norm( array( 'days' => 'null' ) )['days'], null );

$admin = new Rotaract_Appointments_Admin( 'x', '1' );
check( 'ics null input', $admin->sanitize_rotaract_appointment_ics( null ), array() );
check( 'ics missing keys', $admin->sanitize_rotaract_appointment_ics( array( array( 'name' => 'a' ) ) ), array() );
check( 'ics non-http scheme', $admin->sanitize_rotaract_appointment_ics( array( array( 'name' => 'a', 'url' => 'file:///etc/passwd', 'color' => '#fff' ) ) ), array() );
check( 'ics javascript scheme', $admin->sanitize_rotaract_appointment_ics( array( array( 'name' => 'a', 'url' => 'javascript:alert(1)', 'color' => '#fff' ) ) ), array() );
check( 'ics https kept', $admin->sanitize_rotaract_appointment_ics( array( array( 'name' => 'a', 'url' => ' https://example.org/c.ics ', 'color' => '#fff' ) ) ), array( array( 'name' => 'a', 'url' => 'https://example.org/c.ics', 'color' => '#fff' ) ) );
check( 'owners null input', $admin->sanitize_rotaract_appointment_owners( null ), array() );
check( 'owners missing keys', $admin->sanitize_rotaract_appointment_owners( array( array( 'name' => 'a' ) ) ), array() );

$feed  = fn( string $name, string $url = 'https://example.org/c.ics', string $color = '#fff' ) => compact( 'name', 'url', 'color' );
$names = fn( array $feeds ) => array_column( $admin->sanitize_rotaract_appointment_ics( $feeds ), 'name' );
$count = function ( callable $run ) {
	global $notices;
	$notices = array();
	$run();
	return count( $notices );
};

check( 'ics duplicate names numbered', $names( array( $feed( 'A' ), $feed( 'A (2)' ), $feed( 'A' ) ) ), array( 'A', 'A (2)', 'A (3)' ) );
check( 'ics rename reported', $count( fn() => $names( array( $feed( 'A' ), $feed( 'A' ) ) ) ), 1 );
check( 'ics dropped row reported', $count( fn() => $names( array( $feed( 'A', '' ) ) ) ), 1 );
check( 'ics blank row silent', $count( fn() => $names( array( $feed( '', '', '' ) ) ) ), 0 );
check( 'owners blank prototype silent', $count( fn() => $admin->sanitize_rotaract_appointment_owners( array( array( 'name' => '', 'type' => '', 'slug' => '', 'color' => '#fff' ) ) ) ), 0 );
check( 'owners dropped row reported', $count( fn() => $admin->sanitize_rotaract_appointment_owners( array( array( 'name' => 'a' ) ) ) ), 1 );

foreach ( array( 'ics', 'owners' ) as $kind ) {
	$sanitize = "sanitize_rotaract_appointment_$kind";
	check( "$kind non-array input keeps saved value", $admin->$sanitize( 'junk' ), get_option( "rotaract_appointment_$kind" ) );
	check( "$kind non-array row skipped", $admin->$sanitize( array( 'junk' ) ), array() );
	check( "$kind non-string field skipped", $admin->$sanitize( array( array( 'name' => array( 'x' ), 'url' => array( 'x' ) ) ) ), array() );
}

echo $failed ? "$failed failed\n" : "ok\n";
exit( $failed ? 1 : 0 );
