<?php
// Reservierte MySQL-Schlüsselwörter (start, end, ...) müssen in DDL und DML
// gequotet sein, sonst schlägt CREATE TABLE auf MySQL fehl (Review-Befund
// wordpress.org: Aktivierungs-Fatal wegen unquoted `end`).

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

// Test-Exceptions und -Ausgaben werden ausschließlich von der CLI ausgewertet.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped, WordPress.Security.EscapeOutput.OutputNotEscaped

define( 'ABSPATH', '/tmp/' );

function register_activation_hook(): void {}
function register_deactivation_hook(): void {}

require_once dirname( __DIR__ ) . '/flz_db_objects.php';

use flzlib_db_objects\FlzlibDbObject;

function flz_db_quoting_check( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $message );
	}
	echo "ok: $message\n";
}

$ref        = new ReflectionClass( FlzlibDbObject::class );
$validated  = $ref->getMethod( 'validated_identifier' );
$validated->setAccessible( true );
$quote      = $ref->getMethod( 'quote_schema_identifiers' );
$quote->setAccessible( true );

flz_db_quoting_check( '`end`' === $validated->invoke( null, 'end' ), 'validated_identifier quotet Spaltennamen in Backticks' );
flz_db_quoting_check( '`wp_flz_est_appointments`' === $validated->invoke( null, 'wp_flz_est_appointments' ), 'Tabellennamen werden gequotet' );

try {
	$validated->invoke( null, 'bad-name; DROP TABLE x' );
	flz_db_quoting_check( false, 'ungültige Bezeichner müssen weiterhin abgelehnt werden' );
} catch ( InvalidArgumentException $e ) {
	flz_db_quoting_check( true, 'ungültige Bezeichner werden abgelehnt' );
}

$schema = "(\n            id INT(11) NOT NULL AUTO_INCREMENT,\n            start INT(11) NOT NULL,\n            end INT(11) NOT NULL,\n            record_uuid char(36) NULL,\n            UNIQUE KEY record_uuid (record_uuid),\n            PRIMARY KEY (id)\n        )";
$quoted = $quote->invoke( null, $schema );

flz_db_quoting_check( str_contains( $quoted, '`id` INT(11)' ), 'Feldname wird gequotet' );
flz_db_quoting_check( str_contains( $quoted, "`start` INT(11)" ), 'reserviertes `start` wird gequotet' );
flz_db_quoting_check( str_contains( $quoted, "`end` INT(11)" ), 'reserviertes `end` wird gequotet' );
flz_db_quoting_check( str_contains( $quoted, "`record_uuid` char(36)" ), 'Feldname wird gequotet, Typ-Argument char(36) bleibt unberührt' );
flz_db_quoting_check( str_contains( $quoted, 'INT(11)' ), 'numerische Typ-Argumente bleiben unquoted' );
flz_db_quoting_check( str_contains( $quoted, 'UNIQUE KEY record_uuid (`record_uuid`)' ), 'Key-Spalten werden gequotet, Schlüsselwort UNIQUE KEY bleibt stehen' );
flz_db_quoting_check( str_contains( $quoted, 'PRIMARY KEY (`id`)' ), 'PRIMARY KEY bleibt Schlüsselwort, Spalte gequotet' );
flz_db_quoting_check( ! str_contains( $quoted, '`PRIMARY`' ) && ! str_contains( $quoted, '`UNIQUE`' ), 'SQL-Schlüsselwörter werden nicht gequotet' );

echo "OK: schema identifier quoting smoke\n";
