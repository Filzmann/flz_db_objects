<?php
// Doppel-Include-Contract: Zwei Kopien der Bibliothek über verschiedene Pfade
// (Standalone-Plugin plus vendored Kopie in einem Fachplugin) duerfen in einem
// Request nicht kollidieren. Simuliert durch doppeltes require desselben Files.

// Test-Exceptions werden ausschließlich von der CLI ausgewertet.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

define( 'ABSPATH', '/tmp/' );

function register_activation_hook( string $file, $callback ): void {}
function register_deactivation_hook( string $file, $callback ): void {}

$main = dirname( __DIR__ ) . '/flz_db_objects.php';

require $main; // Kopie A
require $main; // Kopie B (simulierter zweiter Pfad)

$failures = array();

if ( '2.1.0' !== FLZ_DB_OBJECTS_VERSION ) {
	$failures[] = 'FLZ_DB_OBJECTS_VERSION ist nach Doppel-Include nicht 2.1.0.';
}
if ( ! class_exists( 'flz_db_objects\\FlzDbObject' ) || ! class_exists( 'flz_db_objects\\FlzDbObjectsException' ) ) {
	$failures[] = 'Namespaced Klassen fehlen nach Doppel-Include.';
}
if ( ! class_exists( 'FlzPerson' ) || ! class_exists( 'FlzZeitraum' ) || ! class_exists( 'FlzCsvImportStage' ) ) {
	$failures[] = 'Globale Klassen fehlen nach Doppel-Include.';
}
if ( ! function_exists( 'flz_db_objects_csv_safe_cell' ) || ! function_exists( 'flz_db_objects_send_csv_download' ) ) {
	$failures[] = 'Globale Funktionen fehlen nach Doppel-Include.';
}

if ( $failures ) {
	throw new RuntimeException( implode( ' ', $failures ) );
}

echo "OK: flz_db_objects double include smoke test\n";
