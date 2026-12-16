<?php
// Standalone-Contract: Als eigenes Plugin registriert flzlib_db_objects seine
// Activation-/Deactivation-Hooks am Hauptfile.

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

$main = dirname( __DIR__ ) . '/flz_db_objects.php';
require $main;

$failures = array();

if ( '2.1.2' !== FLZLIB_DB_OBJECTS_VERSION ) {
	$failures[] = 'FLZLIB_DB_OBJECTS_VERSION ist nach dem Laden nicht 2.1.2.';
}
if ( array( $main ) !== $GLOBALS['flz_test_activation_files'] ) {
	$failures[] = 'Standalone-Modus registriert den Activation-Hook nicht am Hauptfile.';
}
if ( array( $main ) !== $GLOBALS['flz_test_deactivation_files'] ) {
	$failures[] = 'Standalone-Modus registriert den Deactivation-Hook nicht am Hauptfile.';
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

echo "OK: flzlib_db_objects standalone hooks smoke test\n";
