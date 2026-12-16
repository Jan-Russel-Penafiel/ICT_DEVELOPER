<?php

declare(strict_types=1);

use App\Database\Migrations\SeparatePortalSettings;
use App\Database\Migrations\SetInstitutionalEmailDomain;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

require_once APPPATH . 'Database/Migrations/2026-10-26-000000_SeparatePortalSettings.php';
require_once APPPATH . 'Database/Migrations/2026-10-26-000001_SetInstitutionalEmailDomain.php';

/** @internal */
final class SeparatePortalSettingsMigrationTest extends CIUnitTestCase
{
    private BaseConnection $database;

    protected function setUp(): void
    {
        parent::setUp();
        $this->database = Database::connect('tests', false);
    }

    protected function tearDown(): void
    {
        $this->database->close();
        parent::tearDown();
    }

    public function testFreshInstallUsesDedicatedTableEvenWhenFrameworkSettingsExist(): void
    {
        $this->createFrameworkSettingsTable();
        $forge = Database::forge($this->database);

        (new SeparatePortalSettings($forge))->up();
        (new SetInstitutionalEmailDomain($forge))->up();

        $this->assertSame('sksu.edu.ph', $this->database->table('ict_settings')->get()->getRowArray()['value']);
        $this->assertSame(0, $this->database->table('settings')->countAllResults());
    }

    public function testUpgradeCopiesLatestLegacyValuesAndPreservesFrameworkAndPortalChanges(): void
    {
        $this->createFrameworkSettingsTable();
        $legacy = $this->database->table('settings');
        $legacy->insertBatch([
            ['class' => '', 'key' => 'replacement_fee', 'value' => '100'],
            ['class' => '', 'key' => 'replacement_fee', 'value' => '150'],
            ['class' => '', 'key' => 'email_domain', 'value' => 'example.test'],
            ['class' => 'Config\\Example', 'key' => 'release_offset_months', 'value' => '9'],
        ]);

        $migration = new SeparatePortalSettings(Database::forge($this->database));
        $migration->up();
        $saved = $this->database->table('ict_settings');
        $this->assertSame(['email_domain' => 'example.test', 'replacement_fee' => '150'], array_column(
            $saved->orderBy('key')->get()->getResultArray(),
            'value',
            'key'
        ));

        $saved->where('key', 'replacement_fee')->update(['value' => '175']);
        $migration->up();

        $this->assertSame('175', $saved->where('key', 'replacement_fee')->get()->getRowArray()['value']);
        $this->assertSame(4, $legacy->countAllResults());
    }

    private function createFrameworkSettingsTable(): void
    {
        $forge = Database::forge($this->database);
        $forge->addField([
            'id' => ['type' => 'INTEGER', 'auto_increment' => true],
            'class' => ['type' => 'VARCHAR', 'constraint' => 255],
            'key' => ['type' => 'VARCHAR', 'constraint' => 255],
            'value' => ['type' => 'TEXT', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $forge->addKey('id', true);
        $forge->createTable('settings');
    }
}
