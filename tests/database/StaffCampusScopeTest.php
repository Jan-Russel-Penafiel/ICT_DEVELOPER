<?php

declare(strict_types=1);

use App\Models\StaffProfileModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/** @internal */
final class StaffCampusScopeTest extends CIUnitTestCase
{
    public function testAllCampusesIsDistinctFromMissingAndCampusSpecificProfiles(): void
    {
        $db = Database::connect('tests');
        $db->transBegin();

        try {
            $forge = Database::forge($db);
            $forge->addField([
                'user_id' => ['type' => 'INTEGER'],
                'campus_id' => ['type' => 'INTEGER', 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('user_id', true);
            $forge->createTable('staff_profiles');

            $db->table('staff_profiles')->insertBatch([
                ['user_id' => 1, 'campus_id' => null, 'deleted_at' => null],
                ['user_id' => 2, 'campus_id' => 3, 'deleted_at' => null],
                ['user_id' => 3, 'campus_id' => null, 'deleted_at' => '2026-01-01 00:00:00'],
            ]);

            $profiles = new StaffProfileModel($db);

            $this->assertNull($profiles->campusScopeForUser(1));
            $this->assertSame(3, $profiles->campusScopeForUser(2));
            $this->assertSame(-1, $profiles->campusScopeForUser(3));
            $this->assertSame(-1, $profiles->campusScopeForUser(4));
        } finally {
            $db->transRollback();
        }
    }
}
