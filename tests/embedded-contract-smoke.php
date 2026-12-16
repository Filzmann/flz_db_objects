<?php
// Embedded-Contract: flzlib_db_objects muss als vendored Kopie in ein Fachplugin
// ladbar sein, ohne Plugin-Hooks zu registrieren und ohne Redefine-Warnung.

// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

define( 'ABSPATH', '/tmp/' );

$GLOBALS['flz_test_activation_files'] = array();
$GLOBALS['flz_test_deactivation_files'] = array();

function register_activation_hook( string $file, $callback ): void {
	$GLOBALS['flz_test_activation_files'][] = $file;
}

function register_deactivation_hook( string $file, $callback ): void {
	$GLOBALS['flz_test_deactivation_files'][] = $file;
}

// Sentinel: Eine andere Kopie (Standalone-Plugin oder anderes Fachplugin) war zuerst.
define( 'FLZLIB_DB_OBJECTS_VERSION', '2.1.2' );
// Embedded-Modus: Plugin-Hooks duerfen nicht registriert werden.
define( 'FLZLIB_DB_OBJECTS_EMBEDDED', true );

set_error_handler( static function ( int $errno, string $errstr ): bool {
	throw new ErrorException( $errstr, $errno );
}, E_WARNING | E_NOTICE );

require dirname( __DIR__ ) . '/flz_db_objects.php';

restore_error_handler();

$failures = array();

if ( '2.1.2' !== FLZLIB_DB_OBJECTS_VERSION ) {
	$failures[] = 'FLZLIB_DB_OBJECTS_VERSION wurde ueberschrieben.';
}
if ( array() !== $GLOBALS['flz_test_activation_files'] ) {
	$failures[] = 'Embedded-Modus registriert Activation-Hooks.';
}
if ( array() !== $GLOBALS['flz_test_deactivation_files'] ) {
	$failures[] = 'Embedded-Modus registriert Deactivation-Hooks.';
}
if ( ! class_exists( 'flzlib_db_objects\\FlzlibDbObject' ) ) {
	$failures[] = 'FlzlibDbObject fehlt nach dem Laden.';
}
if ( ! function_exists( 'flzlib_db_objects_csv_safe_cell' ) ) {
	$failures[] = 'Globale Helper-Funktion fehlt nach dem Laden.';
}

if ( $failures ) {
	throw new RuntimeException( implode( ' ', $failures ) );
}

echo "OK: flzlib_db_objects embedded contract smoke test\n";
