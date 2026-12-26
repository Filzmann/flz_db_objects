<?php

namespace flzlib_db_objects\tests {

	use PHPUnit\Framework\TestCase;

	class FlzlibFunctionsTest extends TestCase {

		public function testCsvSafeCellPrefixesFormulaChars() {
			$this->assertSame( "'=1+1", \flzlib_db_objects_csv_safe_cell( '=1+1' ) );
			$this->assertSame( "'+SUM(A1)", \flzlib_db_objects_csv_safe_cell( '+SUM(A1)' ) );
			$this->assertSame( "'-1", \flzlib_db_objects_csv_safe_cell( '-1' ) );
			$this->assertSame( "'@cmd", \flzlib_db_objects_csv_safe_cell( '@cmd' ) );
			$this->assertSame( 'normal', \flzlib_db_objects_csv_safe_cell( 'normal' ) );
			$this->assertSame( 'mit space', \flzlib_db_objects_csv_safe_cell( 'mit space' ) );
		}

		public function testCsvLineQuotesDelimiterAndNewline() {
			$line = \flzlib_db_objects_csv_line( array( 'a;b', "c\nd", 'e"f', 'plain' ), ';' );
			$this->assertSame( "\"a;b\";\"c\nd\";\"e\"\"f\";plain\n", $line );
		}

		public function testBuildCsvStringWithBomAndHeader() {
			$csv = \flzlib_db_objects_build_csv_string(
				array( 'h1', 'h2' ),
				array( array( '=x', 'y' ) )
			);
			$this->assertStringStartsWith( chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ), $csv );
			$this->assertStringContainsString( "h1;h2\n", $csv );
			$this->assertStringContainsString( "'=x;y\n", $csv );
		}

		public function testBuildCsvStringRejectsNonArrayRow() {
			$this->expectException( \InvalidArgumentException::class );
			\flzlib_db_objects_build_csv_string( array(), array( 'keine-zeile' ) );
		}
	}
}
