<?php

namespace flzlib_db_objects\tests {

	use flzlib_db_objects\FlzlibDbObject;
	use flzlib_db_objects\FlzlibDbObjectsException;
	use PHPUnit\Framework\TestCase;
	use ReflectionMethod;

	/**
	 * Konkretes Test-Modell: Tabellenname wird aus dem Klassennamen abgeleitet.
	 */
	class FlzlibTestWidget extends FlzlibDbObject {
		public string $label = '';

		public function __construct( array $data = array() ) {
			parent::__construct( $data['id'] ?? null );
			$this->label = (string) ( $data['label'] ?? '' );
		}

		protected function prepareDataForSaving(): array {
			return array( 'label' => $this->label );
		}
	}

	/**
	 * Modell, dessen prepareDataForSaving ein ungültiges Spalten-Array liefert.
	 */
	class FlzlibBrokenWidget extends FlzlibDbObject {
		protected function prepareDataForSaving(): array {
			return array( 'label; DROP TABLE x' => 'böse' );
		}
	}

	/**
	 * Modell ohne Daten.
	 */
	class FlzlibEmptyWidget extends FlzlibDbObject {
		protected function prepareDataForSaving(): array {
			return array();
		}
	}

	class FakeWpdb {
		public string $prefix = 'wp_';
		public string $last_error = '';
		public int $insert_id = 0;
		/** @var array<int,array{op:string,table:string,data:array,where:array}> */
		public array $writes = array();
		public array $results = array();
		public array $queries = array();

		public function query( $sql ) {
			$this->queries[] = (string) $sql;
			return 1;
		}
		public function prepare( $query, ...$args ) {
			if ( count( $args ) === 1 && is_array( $args[0] ) ) {
				$args = $args[0];
			}
			foreach ( $args as $arg ) {
				$query = preg_replace( '/%[sdf]/', "'" . $arg . "'", (string) $query, 1 );
			}
			return $query;
		}
		public function get_results( $query ) {
			$this->queries[] = (string) $query;
			return $this->results;
		}
		public function get_var( $query ) {
			$this->queries[] = (string) $query;
			return null;
		}
		public function get_row( $query ) {
			$this->queries[] = (string) $query;
			return null;
		}
		public function insert( $table, $data, $format = null ) {
			$this->writes[] = array( 'op' => 'insert', 'table' => (string) $table, 'data' => $data, 'where' => array() );
			$this->insert_id = 77;
			return 1;
		}
		public function update( $table, $data, $where, $format = null, $where_format = null ) {
			$this->writes[] = array( 'op' => 'update', 'table' => (string) $table, 'data' => $data, 'where' => $where );
			return 1;
		}
		public function delete( $table, $where, $format = null ) {
			$this->writes[] = array( 'op' => 'delete', 'table' => (string) $table, 'data' => array(), 'where' => $where );
			return 1;
		}
	}

	class FlzlibDbObjectTest extends TestCase {

		private FakeWpdb $wpdb_fake;

		protected function setUp(): void {
			parent::setUp();
			$this->wpdb_fake = new FakeWpdb();
			$GLOBALS['wpdb'] = $this->wpdb_fake;
		}

		protected function tearDown(): void {
			unset( $GLOBALS['wpdb'] );
			parent::tearDown();
		}

		private static function call_private( string $method, array $args = array() ) {
			$rm = new ReflectionMethod( FlzlibDbObject::class, $method );
			$rm->setAccessible( true );
			return $rm->invoke( null, ...$args );
		}

		public function testTableNameUsesPrefixAndSnakeCase() {
			$rm = new ReflectionMethod( FlzlibTestWidget::class, 'table_name' );
			$rm->setAccessible( true );
			$this->assertSame( 'wp_flzlib_test_widgets', $rm->invoke( null ) );
		}

		public function testValidatedIdentifier() {
			$this->assertSame( '`start`', self::call_private( 'validated_identifier', array( 'start' ) ) );
			$this->assertSame( '`teacher_id`', self::call_private( 'validated_identifier', array( 'teacher_id' ) ) );
		}

		public function testValidatedIdentifierRejectsInjection() {
			foreach ( array( 'id; DROP TABLE x', 'id`--', "a'b", '1abc', '' ) as $bad ) {
				try {
					self::call_private( 'validated_identifier', array( $bad ) );
					$this->fail( 'Ungültiger Identifier akzeptiert: ' . $bad );
				} catch ( \InvalidArgumentException $e ) {
					$this->assertStringContainsString( 'ungültig', $e->getMessage() );
				}
			}
		}

		public function testBuildWhereClause() {
			[ $where, $values ] = self::call_private( 'build_where_clause', array( array(
				'name'  => 'abc',
				'count' => 5,
				'flag'  => true,
				'ratio' => 1.5,
				'empty' => null,
				'list'  => array( 1, 2, 3 ),
				'withnull' => array( 7, null ),
				'emptylist' => array(),
			) ) );

			$this->assertStringContainsString( '`name` = %s', $where );
			$this->assertStringContainsString( '`count` = %d', $where );
			$this->assertStringContainsString( '`flag` = %d', $where );
			$this->assertStringContainsString( '`ratio` = %f', $where );
			$this->assertStringContainsString( '`empty` IS NULL', $where );
			$this->assertStringContainsString( '`list` IN (%d, %d, %d)', $where );
			$this->assertStringContainsString( '(`withnull` IN (%d) OR `withnull` IS NULL)', $where );
			$this->assertStringContainsString( '1 = 0', $where );
			$this->assertSame( array( 'abc', 5, true, 1.5, 1, 2, 3, 7 ), $values );
		}

		public function testBuildWhereClauseRejectsBadColumnAndNonScalarValue() {
			try {
				self::call_private( 'build_where_clause', array( array( 'id; DROP' => 1 ) ) );
				$this->fail( 'Injektion im Spaltennamen akzeptiert.' );
			} catch ( \InvalidArgumentException $e ) {
				// erwartet
			}
			try {
				self::call_private( 'build_where_clause', array( array( 'id' => (object) array( 'x' => 'y' ) ) ) );
				// assoziatives Array ist auch ein Array -> IN-Liste mit nicht-skalarem Wert
				$this->fail( 'Nicht-skalarer Vergleichswert akzeptiert.' );
			} catch ( \InvalidArgumentException $e ) {
				$this->assertStringContainsString( 'skalar', $e->getMessage() );
			}
		}

		public function testSaveInsertSetsIdFromInsertId() {
			$widget = new FlzlibTestWidget();
			$widget->label = 'neu';
			$this->assertSame( 1, $widget->save() );
			$this->assertSame( 77, $widget->id );
			$this->assertCount( 1, $this->wpdb_fake->writes );
			$this->assertSame( 'insert', $this->wpdb_fake->writes[0]['op'] );
			$this->assertSame( 'wp_flzlib_test_widgets', $this->wpdb_fake->writes[0]['table'] );
		}

		public function testSaveUpdateUsesIdInWhere() {
			$widget = new FlzlibTestWidget( array( 'id' => 9 ) );
			$widget->label = 'alt';
			$this->assertSame( 1, $widget->save() );
			$this->assertSame( 'update', $this->wpdb_fake->writes[0]['op'] );
			$this->assertSame( array( 'id' => 9 ), $this->wpdb_fake->writes[0]['where'] );
		}

		public function testSaveRejectsEmptyDataWithoutDbWrite() {
			$widget = new FlzlibEmptyWidget();
			$widget->id = 3;
			try {
				$widget->save();
				$this->fail( 'Leere Speicherdaten müssen eine Exception werfen.' );
			} catch ( FlzlibDbObjectsException $e ) {
				$this->assertStringContainsString( 'keine Tabellenspalten', $e->getMessage() );
			}
			$this->assertSame( array(), $this->wpdb_fake->writes );
		}

		public function testSaveRejectsInvalidColumnWithoutDbWrite() {
			$widget = new FlzlibBrokenWidget();
			$widget->id = 3;
			try {
				$widget->save();
				$this->fail( 'Ungültiger Spaltenname muss eine Exception werfen.' );
			} catch ( \InvalidArgumentException $e ) {
				$this->assertStringContainsString( 'ungültig', $e->getMessage() );
			}
			$this->assertSame( array(), $this->wpdb_fake->writes );
		}

		public function testGetByFieldsEmptyReturnsNullWithoutDb() {
			$this->assertNull( FlzlibTestWidget::get_by_fields( array() ) );
			$this->assertSame( array(), $this->wpdb_fake->queries );
		}

		public function testGetByFieldsHydratesRow() {
			$this->wpdb_fake->results = array( (object) array( 'id' => 4, 'label' => 'zeile' ) );
			$found = FlzlibTestWidget::get_by_fields( array( 'label' => 'zeile' ) );
			$this->assertInstanceOf( FlzlibTestWidget::class, $found );
			$this->assertSame( 4, $found->id );
			$this->assertCount( 1, $this->wpdb_fake->queries );
			$this->assertStringContainsString( 'wp_flzlib_test_widgets', $this->wpdb_fake->queries[0] );
			$this->assertStringContainsString( 'WHERE', $this->wpdb_fake->queries[0] );
		}

		public function testExceptionFactories() {
			$e = FlzlibDbObjectsException::invalid_model_state( 'X', 'Details' );
			$this->assertStringContainsString( 'X', $e->getMessage() );
			$this->assertStringContainsString( 'Details', $e->getMessage() );

			$inner = new \RuntimeException( 'innen' );
			$chain = FlzlibDbObjectsException::describe_chain( $inner );
			$this->assertStringContainsString( 'innen', $chain );
		}
	}
}