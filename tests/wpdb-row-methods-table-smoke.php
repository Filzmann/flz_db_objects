<?php
// Review-Befund wordpress.org (Aktivierungs-Fatal): FlzlibDbObject::save() und
// delete() übergaben $wpdb->insert()/update()/delete() einen bereits in
// Backticks quoteten Tabellennamen; wpdb quotet selbst nochmal und erzeugt
// damit ungültiges SQL (``wp_...``). Die Row-Methoden erwarten den nackten,
// von validated_identifier() geprüften Namen.

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

// Test-Exceptions und -Ausgaben werden ausschließlich von der CLI ausgewertet.
// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped, WordPress.Security.EscapeOutput.OutputNotEscaped

define( 'ABSPATH', '/tmp/' );

function register_activation_hook(): void {}
function register_deactivation_hook(): void {}
function esc_sql( $value ) {
	return $value;
}

require_once dirname( __DIR__ ) . '/flz_db_objects.php';

use flzlib_db_objects\FlzlibDbObject;

final class FlzlibDbObjectsRowTableFakeWpdb {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public int $insert_id = 0;
	public array $insert_tables = [];
	public array $update_tables = [];
	public array $delete_tables = [];

	public function prepare( string $query, ...$args ) {
		return $query;
	}

	public function get_results( string $query, string $output = 'OBJECT' ) {
		return [];
	}

	public function get_var( string $query ) {
		return '0';
	}

	public function query( string $query ) {
		return 1;
	}

	public function insert( string $table, array $data ) {
		$this->insert_tables[] = $table;
		$this->insert_id       = 41;

		return 1;
	}

	public function update( string $table, array $data, array $where ) {
		$this->update_tables[] = $table;

		return 1;
	}

	public function delete( string $table, array $where, array $format ) {
		$this->delete_tables[] = $table;

		return 1;
	}

	public function get_charset_collate(): string {
		return 'DEFAULT CHARACTER SET utf8mb4';
	}
}

class FlzlibDbObjectsRowTableTestRecord extends FlzlibDbObject {
	public string|null $name = null;

	public function __construct( array $data = [] ) {
		parent::__construct( $data['id'] ?? null );
		$this->name = $data['name'] ?? null;
	}

	protected static function table_name(): string {
		return 'wp_test_records';
	}

	protected function prepareDataForSaving(): array {
		return [ 'name' => $this->name ];
	}
}

function flz_row_table_check( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $message );
	}
	echo "ok: $message\n";
}

$GLOBALS['wpdb'] = new FlzlibDbObjectsRowTableFakeWpdb();
$wpdb           = $GLOBALS['wpdb'];

// Insert-Pfad: save() ohne ID muss wpdb->insert den nackten Namen liefern.
$record       = new FlzlibDbObjectsRowTableTestRecord( [ 'name' => 'neu' ] );
$record->save();
flz_row_table_check(
	$wpdb->insert_tables === [ 'wp_test_records' ],
	'insert erhält den nackten Tabellennamen ohne Backticks (war: ' . var_export( $wpdb->insert_tables, true ) . ')'
);

// Update-Pfad: save() mit ID muss wpdb->update den nackten Namen liefern.
$record       = new FlzlibDbObjectsRowTableTestRecord( [ 'id' => 7, 'name' => 'alt' ] );
$record->save();
flz_row_table_check(
	$wpdb->update_tables === [ 'wp_test_records' ],
	'update erhält den nackten Tabellennamen ohne Backticks (war: ' . var_export( $wpdb->update_tables, true ) . ')'
);

// Delete-Pfad.
$record->delete();
flz_row_table_check(
	$wpdb->delete_tables === [ 'wp_test_records' ],
	'delete erhält den nackten Tabellennamen ohne Backticks (war: ' . var_export( $wpdb->delete_tables, true ) . ')'
);

echo "OK: wpdb row methods table smoke\n";
