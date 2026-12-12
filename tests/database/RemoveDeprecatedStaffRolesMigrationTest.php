<?php

use App\Database\Migrations\RemoveDeprecatedStaffRoles;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;

require_once APPPATH . 'Database/Migrations/2027-02-14-000001_RemoveDeprecatedStaffRoles.php';

/**
 * @internal
 */
final class RemoveDeprecatedStaffRolesMigrationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;

    private string $membershipTable = 'role_removal_test_groups_users';

    private string $originalMembershipTable;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('sqlite3')) {
            $this->markTestSkipped('The SQLite3 extension is required for database migration tests.');
        }

        $this->testDb = db_connect('tests');
        $authConfig = config('Auth');
        $this->originalMembershipTable = $authConfig->tables['groups_users'];
        $authConfig->tables['groups_users'] = $this->membershipTable;

        $forge = \Config\Database::forge($this->testDb);
        $forge->dropTable($this->membershipTable, true);
        $forge->addField([
            'id' => ['type' => 'INTEGER', 'auto_increment' => true],
            'user_id' => ['type' => 'INTEGER'],
            'group' => ['type' => 'VARCHAR', 'constraint' => 100],
        ]);
        $forge->addKey('id', true);
        $forge->createTable($this->membershipTable);

        $this->testDb->table($this->membershipTable)->insertBatch([
            ['user_id' => 1, 'group' => 'cashier'],
            ['user_id' => 1, 'group' => 'ict'],
            ['user_id' => 2, 'group' => 'superadmin'],
            ['user_id' => 2, 'group' => 'requester'],
            ['user_id' => 3, 'group' => 'registrar'],
            ['user_id' => 4, 'group' => 'admin'],
            ['user_id' => 5, 'group' => 'superuser'],
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->testDb)) {
            \Config\Database::forge($this->testDb)->dropTable($this->membershipTable, true);
            config('Auth')->tables['groups_users'] = $this->originalMembershipTable;
        }

        parent::tearDown();
    }

    public function testRemovesDeprecatedMembershipsWithoutReassigningOtherGroups(): void
    {
        $migration = new RemoveDeprecatedStaffRoles();
        $this->setPrivateProperty($migration, 'db', $this->testDb);

        $migration->up();

        $rows = $this->testDb->table($this->membershipTable)
            ->select('user_id, group')
            ->orderBy('user_id')
            ->get()
            ->getResultArray();

        $memberships = array_map(
            static fn (array $row): array => [
                'user_id' => (int) $row['user_id'],
                'group' => $row['group'],
            ],
            $rows
        );

        $this->assertSame([
            ['user_id' => 1, 'group' => 'ict'],
            ['user_id' => 2, 'group' => 'requester'],
        ], $memberships);
    }
}
