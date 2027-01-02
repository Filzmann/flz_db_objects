<?php

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

define( 'ABSPATH', '/tmp/' );

define( 'OBJECT', 'OBJECT' );

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped, WordPress.Security.EscapeOutput.OutputNotEscaped -- Test-Ausgabe auf der Konsole.

function register_activation_hook(): void {}
function register_deactivation_hook(): void {}

// In-Memory-Optionen: name => array( 'value' => mixed, 'autoload' => string )
$GLOBALS['test_options'] = array();

function get_option( $name, $default = false ) {
	return $GLOBALS['test_options'][ $name ]['value'] ?? $default;
}
function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['test_options'][ $name ] = array(
		'value'    => $value,
		'autoload' => $autoload ?? ( $GLOBALS['test_options'][ $name ]['autoload'] ?? 'yes' ),
	);
	return true;
}
function delete_option( $name ) {
	unset( $GLOBALS['test_options'][ $name ] );
	return true;
}
function get_stylesheet(): string {
	return 'flz-tagore';
}
function maybe_serialize( $value ) {
	return is_array( $value ) || is_object( $value ) ? serialize( $value ) : $value;
}
function maybe_unserialize( $value ) {
	if ( is_string( $value ) && str_starts_with( $value, 'a:' ) ) {
		return unserialize( $value );
	}
	return $value;
}

require_once dirname( __DIR__ ) . '/FlzlibPrefixMigration.php';
require_once dirname( __DIR__ ) . '/flz_db_objects.php';

/**
 * Minimaler wpdb-Fake, der die Migrations-Queries gegen In-Memory-Zustand auswertet.
 */
final class FlzlibPrefixMigrationFakeWpdb {
	public string $prefix = 'wp_';
	public string $options = 'wp_options';
	public string $usermeta = 'wp_usermeta';
	public array $tables = array();
	public array $usermeta_rows = array();
	public bool $fail_rename = false;

	public function esc_like( string $text ): string {
		return addcslashes( $text, '_%\\' );
	}

	public function prepare( string $query, ...$args ) {
		foreach ( $args as $arg ) {
			$replacement = is_int( $arg ) ? (string) $arg : "'" . $arg . "'";
			$query       = preg_replace( '/%[si]/', $replacement, $query, 1 );
		}
		return $query;
	}

	public function get_col( string $query ) {
		if ( str_contains( $query, 'FROM wp_options WHERE option_name LIKE' ) ) {
			preg_match( "/LIKE '([^']+)'/", $query, $m );
			$pattern = str_replace( array( '\\%', '\\_' ), array( '%', '_' ), $m[1] );
			$like    = '/^' . str_replace( array( '%', '_' ), array( '.*', '.' ), preg_quote( $pattern, '/' ) ) . '$/';
			// esc_like maskiert %, _ und \; LIKE wandelt % -> % und _ -> _ zurück.
			$like = '/^' . str_replace( array( '%', '_' ), array( '.*', '.' ), str_replace( '\\', '', $pattern ) ) . '$/';
			$out  = array();
			foreach ( array_keys( $GLOBALS['test_options'] ) as $name ) {
				if ( preg_match( $like, $name ) ) {
					$out[] = $name;
				}
			}
			return $out;
		}
		if ( str_starts_with( $query, 'SHOW TABLES LIKE' ) ) {
			preg_match( "/LIKE '([^']+)'/", $query, $m );
			$needle = str_replace( array( '\\%', '\\_' ), array( '%', '_' ), $m[1] );
			$like   = '/^' . str_replace( array( '%', '_' ), array( '.*', '.' ), str_replace( '\\', '', $needle ) ) . '$/';
			$out    = array();
			foreach ( $this->tables as $table ) {
				if ( preg_match( $like, $table ) ) {
					$out[] = $table;
				}
			}
			return $out;
		}
		return array();
	}

	public function get_var( string $query ) {
		if ( str_contains( $query, 'SELECT autoload FROM wp_options WHERE option_name' ) ) {
			preg_match( "/option_name = '([^']+)'/", $query, $m );
			return $GLOBALS['test_options'][ $m[1] ]['autoload'] ?? null;
		}
		if ( str_starts_with( $query, 'SHOW TABLES LIKE' ) ) {
			$col = $this->get_col( $query );
			return $col[0] ?? null;
		}
		return null;
	}

	public function query( string $query ) {
		if ( str_starts_with( $query, 'RENAME TABLE' ) ) {
			if ( $this->fail_rename ) {
				return false;
			}
			// Der Fake quotet String-Args: RENAME TABLE 'wp_x' TO 'wp_y'
			preg_match( "/RENAME TABLE '?(\w+)'? TO '?(\w+)'?/", $query, $m );
			$old = $m[1];
			$new = $m[2];
			$this->tables = array_values( array_map( fn( $t ) => $t === $old ? $new : $t, $this->tables ) );
			return 1;
		}
		return 1;
	}

	public function update( string $table, array $data, array $where ) {
		if ( $table === 'wp_usermeta' && isset( $where['umeta_id'] ) ) {
			foreach ( $this->usermeta_rows as &$row ) {
				if ( (int) $row['umeta_id'] === (int) $where['umeta_id'] ) {
					$row['meta_value'] = $data['meta_value'];
				}
			}
			unset( $row );
			return 1;
		}
		return 0;
	}

	public function get_results( string $query, string $output = OBJECT ) {
		if ( str_contains( $query, 'FROM wp_usermeta WHERE meta_key' ) ) {
			$out = array();
			foreach ( $this->usermeta_rows as $row ) {
				if ( str_contains( $query, "'wp_capabilities'" ) && $row['meta_key'] === 'wp_capabilities' ) {
					$out[] = (object) $row;
				}
			}
			return $out;
		}
		return array();
	}
}

$failures = array();
function check( string $label, bool $cond ): void {
	global $failures;
	if ( ! $cond ) {
		$failures[] = $label;
		echo "FAIL: $label\n";
	} else {
		echo "ok:   $label\n";
	}
}

function reset_state(): FlzlibPrefixMigrationFakeWpdb {
	$GLOBALS['test_options'] = array(
		'flz_ags_alt'         => array( 'value' => 'wert-alt', 'autoload' => 'no' ),
		'flz_ags_keep'        => array( 'value' => 'neu-wins', 'autoload' => 'yes' ),
		'flzags_keep'         => array( 'value' => 'schon-da', 'autoload' => 'yes' ),
		'unrelated'           => array( 'value' => 1, 'autoload' => 'yes' ),
		'cron'                => array( 'value' => array( 123 => array( 'flz_ags_hook' => array( 'args' ), 'other_hook' => array( 'args' ) ) ), 'autoload' => 'yes' ),
		'wp_user_roles'       => array( 'value' => array( 'flz_ags_leitung' => array( 'capabilities' => array( 'flz_ags_leiten' => true, 'read' => true ) ) ), 'autoload' => 'yes' ),
		'theme_mods_flz-tagore' => array( 'value' => array( 'flz_ags_farbe' => 'blau', 'logo' => 5 ), 'autoload' => 'yes' ),
	);
	$wpdb                   = new FlzlibPrefixMigrationFakeWpdb();
	$wpdb->tables           = array( 'wp_flz_ags_kurse', 'wp_flz_ags_anmeldungen', 'wp_posts' );
	$wpdb->usermeta_rows    = array(
		array( 'umeta_id' => 7, 'meta_key' => 'wp_capabilities', 'meta_value' => serialize( array( 'flz_ags_leitung' => true, 'subscriber' => true ) ) ),
	);
	$GLOBALS['wpdb']        = $wpdb;
	return $wpdb;
}

// 1) Kompletter Lauf (ags-ähnlich inkl. Tabellen, Theme-Mods, Rollen, User-Meta).
$wpdb = reset_state();
$m    = new FlzlibPrefixMigration( 'flz_ags_', 'flzags_', 'flzags_legacy_prefix_migrated' );
check( 'vorher nicht done', ! $m->is_done() );
$m->run( array( 'options', 'cron', 'tables', 'roles', 'theme_mods' ) );
check( 'Option umbenannt', get_option( 'flzags_alt' ) === 'wert-alt' && null === get_option( 'flz_ags_alt', null ) );
check( 'Autoload erhalten', $GLOBALS['test_options']['flzags_alt']['autoload'] === 'no' );
check( 'bestehende Zieloption gewinnt', get_option( 'flzags_keep' ) === 'schon-da' && null === get_option( 'flz_ags_keep', null ) );
check( 'unrelated Option unverändert', get_option( 'unrelated' ) === 1 );
check( 'Cron-Hook umbenannt', isset( $GLOBALS['test_options']['cron']['value'][123]['flzags_hook'] ) && ! isset( $GLOBALS['test_options']['cron']['value'][123]['flz_ags_hook'] ) );
check( 'Tabelle umbenannt', in_array( 'wp_flzags_kurse', $wpdb->tables, true ) && ! in_array( 'wp_flz_ags_kurse', $wpdb->tables, true ) );
check( 'andere Tabelle unberührt', in_array( 'wp_posts', $wpdb->tables, true ) );
$roles = $GLOBALS['test_options']['wp_user_roles']['value'];
check( 'Rolle umbenannt', isset( $roles['flzags_leitung'] ) && ! isset( $roles['flz_ags_leitung'] ) );
check( 'Capability umbenannt', isset( $roles['flzags_leitung']['capabilities']['flzags_leiten'] ) && isset( $roles['flzags_leitung']['capabilities']['read'] ) );
check( 'User-Meta-Cap umbenannt', $wpdb->usermeta_rows[0]['meta_value'] === serialize( array( 'flzags_leitung' => true, 'subscriber' => true ) ) );
check( 'Theme-Mod umbenannt', $GLOBALS['test_options']['theme_mods_flz-tagore']['value']['flzags_farbe'] === 'blau' );
check( 'Flag gesetzt', $m->is_done() );

// 2) Idempotenz: zweiter Lauf ändert nichts.
$before = $GLOBALS['test_options'];
$m->run();
check( 'zweiter Lauf ist No-Op', $GLOBALS['test_options'] === $before );

// 3) Kein wpdb (Test-/CLI-Kontext): No-Op, Flag bleibt aus.
unset( $GLOBALS['wpdb'] );
$GLOBALS['test_options'] = array();
$m2                     = new FlzlibPrefixMigration( 'flz_ags_', 'flzags_', 'flzags_legacy_prefix_migrated' );
$m2->run();
check( 'ohne wpdb kein Lauf, Flag aus', ! $m2->is_done() && $GLOBALS['test_options'] === array() );

// 4) Ungültiger Abschnitt wird abgelehnt.
$wpdb = reset_state();
$m3   = new FlzlibPrefixMigration( 'flz_ags_', 'flzags_', 'flzags_legacy_prefix_migrated' );
$threw = false;
try {
	$m3->run( array( 'unbekannt' ) );
} catch ( InvalidArgumentException $e ) {
	$threw = true;
}
check( 'unbekannter Abschnitt wirft InvalidArgumentException', $threw );
check( 'Flag nach Fehler nicht gesetzt', ! $m3->is_done() );

// 5) Tabellen-Rename-Fehler wirft RuntimeException.
$wpdb              = reset_state();
$wpdb->fail_rename = true;
$m4                = new FlzlibPrefixMigration( 'flz_ags_', 'flzags_', 'flzags_legacy_prefix_migrated' );
$threw             = false;
try {
	$m4->run( array( 'tables' ) );
} catch ( RuntimeException $e ) {
	$threw = true;
}
check( 'fehlgeschlagener Tabellen-Rename wirft RuntimeException', $threw );

// 6) renamed() nur mit Präfix.
$m5 = new FlzlibPrefixMigration( 'flz_ags_', 'flzags_', 'flag' );
check( 'renamed() mit Präfix', $m5->renamed( 'flz_ags_x' ) === 'flzags_x' );
check( 'renamed() ohne Präfix unverändert', $m5->renamed( 'other_x' ) === 'other_x' );

// Kein exit(): Der phpcov-Wrapper muss nach dem Test das Clover-Report schreiben.
if ( $failures ) {
	echo "\n" . count( $failures ) . " FAILURES\n";
	throw new RuntimeException( 'prefix-migration-smoke: ' . count( $failures ) . ' Fehler' );
}
echo "\nALL OK\n";
