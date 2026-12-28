<?php
/**
 * Acceptance-Prüffälle für flz_db_objects (Shared Library: API-Verträge).
 *
 * Alleinige Quelle der Wahrheit für:
 *  - die automatisierte DDEV-Prüfung (scripts/check-acceptance, Workspace tagore-plugins)
 *  - die generierte Doku docs/acceptance-cases.md (scripts/acceptance/generate-docs.php)
 *
 * Die 'pruefung'-Closures laufen innerhalb von WordPress (lokale DDEV-Instanz)
 * und werfen bei Fehlschlag eine Exception. Sie verwenden ausschließlich
 * synthetische Daten und registrieren ihren Aufräumbedarf über acc_cleanup().
 */

defined('ABSPATH') || exit;

/**
 * Minimale Test-Entity auf Basis von FlzlibDbObject.
 */
class FlzlibAccTestEntity extends \flzlib_db_objects\FlzlibDbObject
{
	public ?string $name;

	public function __construct(array $data = array())
	{
		parent::__construct($data['id'] ?? null);
		$this->name = $data['name'] ?? null;
	}

	protected static function get_table_schema(): string
	{
		return "(
			id INT(11) NOT NULL AUTO_INCREMENT,
			name VARCHAR(255) NOT NULL,
			PRIMARY KEY (id))";
	}

	public function errors(): array
	{
		return empty($this->name) ? array('NO_NAME') : array();
	}

	protected function prepareDataForSaving(): array
	{
		return array('name' => sanitize_text_field((string) $this->name));
	}
}

return array(

	array(
		'id' => 'DBO-01',
		'bereich' => 'Schema',
		'titel' => 'create_table ist idempotent',
		'schritte' => 'Tabelle der Test-Entity zweimal anlegen.',
		'erwartung' => 'Beide Aufrufe laufen fehlerfrei; die Tabelle existiert genau einmal.',
		'pruefung' => static function (): void {
			FlzlibAccTestEntity::create_table();
			FlzlibAccTestEntity::create_table();
			acc_assert(FlzlibAccTestEntity::count_by(array()) === 0, 'Tabelle ist nach doppeltem Anlegen nicht leer/nutzbar.');
			acc_cleanup(static function (): void { FlzlibAccTestEntity::delete_table(); });
		},
	),
	array(
		'id' => 'DBO-02',
		'bereich' => 'CRUD',
		'titel' => 'save/get/count/delete einer Entity',
		'schritte' => 'Entity speichern, laden, zählen, aktualisieren, löschen.',
		'erwartung' => 'Jeder Schritt liefert den erwarteten Zustand; nach delete ist die Entity weg.',
		'pruefung' => static function (): void {
			FlzlibAccTestEntity::create_table();
			acc_cleanup(static function (): void { FlzlibAccTestEntity::delete_table(); });

			$entity = new FlzlibAccTestEntity(array('name' => 'Synth-' . substr(wp_generate_password(8, false, false), 0, 8)));
			$id = $entity->save();
			acc_assert($id > 0, 'save() lieferte keine ID.');

			$loaded = FlzlibAccTestEntity::get_by_id($id);
			acc_assert($loaded instanceof FlzlibAccTestEntity && $loaded->name === $entity->name, 'get_by_id lieferte falsche Daten.');
			acc_assert(FlzlibAccTestEntity::count_by(array('name' => $entity->name)) === 1, 'count_by zählt falsch.');

			$loaded->name = 'Synth-updated';
			$loaded->save();
			acc_assert(FlzlibAccTestEntity::get_by_id($id)->name === 'Synth-updated', 'Update wurde nicht gespeichert.');

			$loaded->delete();
			acc_assert(FlzlibAccTestEntity::get_by_id($id) === null, 'Entity wurde nicht gelöscht.');
		},
	),
	array(
		'id' => 'DBO-03',
		'bereich' => 'Transaktion',
		'titel' => 'FlzlibDbTransaction räumt bei Exception auf (Rollback)',
		'schritte' => 'Transaktion mit absichtlicher Exception ausführen; prüfen, dass nichts gespeichert wurde.',
		'erwartung' => 'Die Exception wird als FlzlibDbObjectsException durchgereicht; die Entity existiert nicht.',
		'pruefung' => static function (): void {
			FlzlibAccTestEntity::create_table();
			acc_cleanup(static function (): void { FlzlibAccTestEntity::delete_table(); });

			$name = 'Synth-rollback-' . substr(wp_generate_password(8, false, false), 0, 8);
			$caught = null;
			try {
				\flzlib_db_objects\FlzlibDbTransaction::run(static function () use ($name): void {
					$e = new FlzlibAccTestEntity(array('name' => $name));
					$e->save();
					throw new RuntimeException('absichtlicher Fehler');
				}, 'Acceptance-Rollback-Test');
			} catch (\flzlib_db_objects\FlzlibDbObjectsException $e) {
				$caught = $e;
			}
			acc_assert($caught !== null, 'Transaktionsfehler wurde nicht als FlzlibDbObjectsException gemeldet.');
			acc_assert(FlzlibAccTestEntity::count_by(array('name' => $name)) === 0, 'Rollback hat nicht aufgeräumt.');
		},
	),
	array(
		'id' => 'DBO-04',
		'bereich' => 'CSV-Staging',
		'titel' => 'FlzlibCsvImportStage store/consume/discard',
		'schritte' => 'Zeilen stagen, prüfen, konsumieren, erneut prüfen; verworfene Staging-Daten sind weg.',
		'erwartung' => 'store legt an, exists meldet true, consume liefert die Zeilen und räumt auf, discard entfernt.',
		'pruefung' => static function (): void {
			$admin = acc_admin_user_id();
			$scope = 'acc-' . substr(wp_generate_password(8, false, false), 0, 8);
			$rows = array(array('a' => '1'), array('b' => '2'));
			\FlzlibCsvImportStage::store($scope, $admin, $rows, 'proof', 900);
			acc_assert(\FlzlibCsvImportStage::exists($scope, $admin), 'Staging fehlt nach store.');
			$consumed = \FlzlibCsvImportStage::consume($scope, $admin);
			acc_assert(is_array($consumed) && ($consumed['rows'] ?? null) === $rows && ($consumed['proof'] ?? '') === 'proof', 'consume lieferte nicht die gestagten Zeilen.');
			acc_assert(!\FlzlibCsvImportStage::exists($scope, $admin), 'Staging wurde nach consume nicht aufgeräumt.');

			\FlzlibCsvImportStage::store($scope, $admin, $rows, 'proof', 900);
			\FlzlibCsvImportStage::discard($scope, $admin);
			acc_assert(!\FlzlibCsvImportStage::exists($scope, $admin), 'discard hat nicht aufgeräumt.');
			acc_assert(\FlzlibCsvImportStage::consume($scope, $admin) === null, 'consume ohne Staging lieferte Daten.');
		},
	),
	array(
		'id' => 'DBO-05',
		'bereich' => 'Präfix-Migration',
		'titel' => 'FlzlibPrefixMigration benennt nur eigene Präfixe um',
		'schritte' => 'Migration mit synthetischem Mapping aufrufen; fremde Präfixe bleiben unberührt.',
		'erwartung' => 'Nur Namen mit eigenem Präfix werden umbenannt; wp_/fremde Optionen bleiben.',
		'pruefung' => static function (): void {
			update_option('flzlibacc_old', 'wert');
			update_option('wp_acc_fremd', 'wert');
			acc_cleanup(static function (): void {
				delete_option('flznew_old');
				delete_option('flzlibacc_old');
				delete_option('wp_acc_fremd');
				delete_option('flzlibacc_migration_done');
			});
			$migrator = new \FlzlibPrefixMigration('flzlibacc_', 'flznew_', 'flzlibacc_migration_done');
			acc_assert($migrator->renamed('flzlibacc_old') === 'flznew_old', 'renamed() bildet eigenes Präfix falsch ab.');
			acc_assert($migrator->renamed('wp_acc_fremd') === 'wp_acc_fremd', 'renamed() hat fremdes Präfix verändert.');
			acc_assert($migrator->is_done() === false, 'Migration meldet vor Lauf bereits done.');
			$migrator->run(array(\FlzlibPrefixMigration::SECTION_OPTIONS));
			acc_assert(get_option('flznew_old') === 'wert', 'Option wurde nicht migriert.');
			acc_assert(get_option('flzlibacc_old') === false, 'Alte Option existiert noch.');
			acc_assert(get_option('wp_acc_fremd') === 'wert', 'Fremde Option wurde angefasst.');
			acc_assert($migrator->is_done() === true, 'Migration meldet nach Lauf nicht done.');
			$migrator->run(array(\FlzlibPrefixMigration::SECTION_OPTIONS));
		},
	),
	array(
		'id' => 'DBO-06',
		'bereich' => 'Key-Value-Settings',
		'titel' => 'FlzlibKeyValueSetting speichert und liest Werte',
		'schritte' => 'Wert über Test-Setting anlegen, lesen, überschreiben.',
		'erwartung' => 'Lesen liefert gespeicherten bzw. Default-Wert.',
		'pruefung' => static function (): void {
			FlzlibAccTestSetting::create_table();
			acc_cleanup(static function (): void { FlzlibAccTestSetting::delete_table(); });
			acc_assert(FlzlibAccTestSetting::get_value_by_name('AccKey') === '', 'Default-Wert ist nicht leer.');
			$setting = new FlzlibAccTestSetting(array('name' => 'AccKey', 'value' => 'synth-123'));
			$setting->save();
			acc_assert(FlzlibAccTestSetting::get_value_by_name('AccKey') === 'synth-123', 'Gespeicherter Wert wurde nicht gelesen.');
		},
	),
);

/**
 * Minimale Key-Value-Setting-Entity für DBO-06.
 */
class FlzlibAccTestSetting extends \flzlib_db_objects\FlzlibKeyValueSetting
{
	public function __construct(array $data)
	{
		parent::__construct($data);
	}

	protected static function get_table_schema(): string
	{
		return "(
			id INT(11) NOT NULL AUTO_INCREMENT,
			name VARCHAR(255) NOT NULL,
			value LONGTEXT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY name (name))";
	}
}
