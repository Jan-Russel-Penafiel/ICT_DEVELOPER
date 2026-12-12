<?php

use App\Database\Migrations\ReclassifyUnassignedRequestsAsLowRisk;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;

require_once APPPATH . 'Database/Migrations/2027-02-15-000001_ReclassifyUnassignedRequestsAsLowRisk.php';

/**
 * @internal
 */
final class ReclassifyUnassignedRequestsAsLowRiskMigrationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;

    private array $requestTables = [
        'repair_requests',
        'institutional_email_requests',
        'id_requests',
        'reset_requests',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('sqlite3')) {
            $this->markTestSkipped('The SQLite3 extension is required for database migration tests.');
        }

        $this->testDb = db_connect('tests');
        $forge = \Config\Database::forge($this->testDb);

        foreach ($this->requestTables as $table) {
            $forge->dropTable($table, true);
            $forge->addField([
                'id' => ['type' => 'INTEGER', 'auto_increment' => true],
                'risk_level' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            if ($table === 'id_requests') {
                $forge->addField([
                    'type' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                ]);
            }
            $forge->addKey('id', true);
            $forge->createTable($table);
        }

        $forge->dropTable('task_assignments', true);
        $forge->addField([
            'id' => ['type' => 'INTEGER', 'auto_increment' => true],
            'request_id' => ['type' => 'INTEGER'],
            'request_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'assignment_stage' => ['type' => 'VARCHAR', 'constraint' => 20],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $forge->addKey('id', true);
        $forge->createTable('task_assignments');

        $this->testDb->table('repair_requests')->insertBatch([
            ['id' => 1, 'risk_level' => 'high'],
            ['id' => 2, 'risk_level' => 'high'],
            ['id' => 3, 'risk_level' => null],
            ['id' => 4, 'risk_level' => 'high'],
        ]);
        $this->testDb->table('task_assignments')->insertBatch([
            ['request_id' => 2, 'request_type' => 'repair_request', 'assignment_stage' => 'staff', 'deleted_at' => null],
            ['request_id' => 4, 'request_type' => 'repair_request', 'assignment_stage' => 'staff', 'deleted_at' => '2026-01-01 00:00:00'],
        ]);
        $this->testDb->table('id_requests')->insertBatch([
            ['id' => 1, 'type' => 'replacement', 'risk_level' => 'high'],
            ['id' => 2, 'type' => 'new', 'risk_level' => 'high'],
        ]);
        $this->testDb->table('institutional_email_requests')->insert([
            'id' => 1,
            'risk_level' => 'high',
        ]);
        $this->testDb->table('reset_requests')->insert([
            'id' => 1,
            'risk_level' => 'high',
        ]);
        $this->testDb->table('task_assignments')->insert([
            'request_id' => 1,
            'request_type' => 'replacement',
            'assignment_stage' => 'supervisor',
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->testDb)) {
            $forge = \Config\Database::forge($this->testDb);
            foreach ($this->requestTables as $table) {
                $forge->dropTable($table, true);
            }
            $forge->dropTable('task_assignments', true);
        }

        parent::tearDown();
    }

    public function testReclassifiesOnlyRequestsWithoutAnActiveAssignment(): void
    {
        $migration = new ReclassifyUnassignedRequestsAsLowRisk();
        $this->setPrivateProperty($migration, 'db', $this->testDb);

        $migration->up();

        $riskLevels = $this->testDb->table('repair_requests')
            ->select('id, risk_level')
            ->orderBy('id')
            ->get()
            ->getResultArray();

        $this->assertSame([
            ['id' => 1, 'risk_level' => 'low'],
            ['id' => 2, 'risk_level' => 'high'],
            ['id' => 3, 'risk_level' => 'low'],
            ['id' => 4, 'risk_level' => 'low'],
        ], $riskLevels);

        $this->assertSame(
            'high',
            $this->testDb->table('id_requests')->where('id', 1)->get()->getRowArray()['risk_level']
        );
        $this->assertSame(
            'low',
            $this->testDb->table('id_requests')->where('id', 2)->get()->getRowArray()['risk_level']
        );
        $this->assertSame(
            'low',
            $this->testDb->table('institutional_email_requests')->where('id', 1)->get()->getRowArray()['risk_level']
        );
        $this->assertSame(
            'low',
            $this->testDb->table('reset_requests')->where('id', 1)->get()->getRowArray()['risk_level']
        );
    }
}
