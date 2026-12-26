<?php

namespace flzlib_db_objects\tests {

	use flzlib_db_objects\FlzlibDbObjectsException;
	use FlzlibZeitraum;
	use PHPUnit\Framework\TestCase;

	class FlzlibZeitraumTest extends TestCase {

		public function testCalculateDurations() {
			$z = new FlzlibZeitraum();
			$this->assertSame(
				array( 'seconds' => 5, 'minutes' => 1, 'hours' => 2, 'days' => 1 ),
				$z->calculateDurations( 93665 )
			);
			$this->assertSame(
				array( 'seconds' => 0, 'minutes' => 0, 'hours' => 0, 'days' => 0 ),
				$z->calculateDurations( 0 )
			);
		}

		public function testCalculateDurationsRejectsNegative() {
			$z = new FlzlibZeitraum();
			$this->expectException( \InvalidArgumentException::class );
			$z->calculateDurations( -1 );
		}

		public function testDauer() {
			$z = new FlzlibZeitraum( array( 'beginn' => 1000, 'ende' => 2300 ) );
			$d = $z->dauer();
			$this->assertSame( 1300, $d['Dauer in Sekunden'] );
			$this->assertSame( 21, $d['Minuten'] );
			$this->assertSame( 40, $d['Sekunden'] );
		}

		public function testDauerDenyCases() {
			$missing = new FlzlibZeitraum();
			try {
				$missing->dauer();
				$this->fail( 'Fehlender Beginn/Ende muss Exception werfen.' );
			} catch ( FlzlibDbObjectsException $e ) {
				$this->assertStringContainsString( 'Beginn und Ende', $e->getMessage() );
			}

			$reversed = new FlzlibZeitraum( array( 'beginn' => 2000, 'ende' => 1000 ) );
			try {
				$reversed->dauer();
				$this->fail( 'Ende vor Beginn muss Exception werfen.' );
			} catch ( FlzlibDbObjectsException $e ) {
				$this->assertStringContainsString( 'nicht vor dem Beginn', $e->getMessage() );
			}
		}
	}
}
