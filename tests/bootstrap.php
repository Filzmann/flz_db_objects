<?php
/**
 * PHPUnit-Bootstrap: lädt die Bibliothek ohne laufende WordPress-Instanz.
 * WP-Funktionen, die beim Laden registriert werden, werden als no-op-Stubs
 * definiert.
 *
 * @package flzlib_db_objects
 */

error_reporting( E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/' );
}

// Als eingebettete Kopie registriert die Bibliothek keine Plugin-Hooks.
if ( ! defined( 'FLZLIB_DB_OBJECTS_EMBEDDED' ) ) {
	define( 'FLZLIB_DB_OBJECTS_EMBEDDED', true );
}

if ( ! function_exists( 'register_activation_hook' ) ) {
	function register_activation_hook(): void {}
}
if ( ! function_exists( 'register_deactivation_hook' ) ) {
	function register_deactivation_hook(): void {}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action(): void {}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter(): void {}
}
if ( ! function_exists( 'esc_sql' ) ) {
	function esc_sql( $data ) {
		return $data;
	}
}

require_once dirname( __DIR__ ) . '/flz_db_objects.php';
