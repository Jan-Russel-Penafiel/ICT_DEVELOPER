<?php

declare(strict_types=1);

use App\Models\AssignmentDetails;
use App\Models\TaskAssignmentModel;
use App\Services\CampusDirectoryCache;
use App\Services\SystemAssistantService;
use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;

final class PortalPerformanceTest extends CIUnitTestCase
{
    public function testDateBoundsIncludeLeapDayAndRollOverAtNewYear(): void
    {
        self::assertSame(['2024-02-01 00:00:00', '2024-03-01 00:00:00'], TaskAssignmentModel::assignmentPeriod(2024, 2));
        self::assertSame(['2026-12-01 00:00:00', '2027-01-01 00:00:00'], TaskAssignmentModel::assignmentPeriod(2026, 12));
        self::assertSame(['2026-01-01 00:00:00', '2027-01-01 00:00:00'], TaskAssignmentModel::assignmentPeriod(2026));
        $this->expectException(InvalidArgumentException::class);
        TaskAssignmentModel::assignmentPeriod(2026, 13);
    }

    public function testPublicDirectoryCacheHitAndFailure(): void
    {
        $store = $this->createMock(CacheInterface::class);
        $store->expects(self::once())->method('get')->willReturn('[{"id":3,"code":"A","name":"Main"}]');
        self::assertSame('A', (new CampusDirectoryCache($store))->remember(static fn () => self::fail('Unexpected read'))[0]['code']);

        $offline = $this->createMock(CacheInterface::class);
        $offline->method('get')->willThrowException(new RuntimeException());
        self::assertSame([], (new CampusDirectoryCache($offline))->remember(static fn () => []));
    }

    public function testSearchAndAssignmentBatchesPreserveVisibility(): void
    {
        $db = db_connect('tests');
        $db->transBegin();
        try {
            $common = 'id INTEGER PRIMARY KEY, requester_user_id INTEGER, status TEXT, risk_level TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT';
            $repair = $common . ', request_no TEXT, client_name TEXT, office TEXT, contact_number TEXT, request_date TEXT,
                schedule TEXT, service_description TEXT, assessment TEXT, is_priority INTEGER';
            foreach ([
                'repair_requests' => $repair . ', request_type_id INTEGER, service_type_others_specify TEXT, service_type_hardware INTEGER,
                    service_type_network INTEGER, service_type_software INTEGER, service_type_it_assistance INTEGER, service_type_others INTEGER',
                'institutional_email_requests' => $repair . ', institutional_email TEXT',
                'reset_requests' => $common . ', ref_no TEXT, requester_name TEXT, contact TEXT, channel TEXT, student_no TEXT',
                'id_requests' => $common . ', reference_no TEXT, student_id INTEGER, type TEXT, or_number TEXT, received_by TEXT',
                'students' => 'id INTEGER, campus_id INTEGER, student_no TEXT, first_name TEXT, middle_name TEXT, last_name TEXT,
                    program_strand TEXT, year_level TEXT, section TEXT, contact_no TEXT, email TEXT',
                'campuses' => 'id INTEGER, name TEXT',
                'task_assignments' => 'id INTEGER, request_type TEXT, request_id INTEGER, assigned_to_user_id INTEGER,
                    assigned_by_user_id INTEGER, assignment_stage TEXT, deleted_at TEXT',
                'users' => 'id INTEGER, username TEXT, full_name TEXT',
                'auth_groups_users' => 'user_id INTEGER, "group" TEXT',
                'staff_profiles' => 'user_id INTEGER, campus_id INTEGER, deleted_at TEXT',
            ] as $table => $fields) {
                $db->query('CREATE TABLE ' . $db->prefixTable($table) . ' (' . $fields . ')');
            }
            $db->table('users')->insert(['id' => 2, 'username' => 'assigner']);
            $db->table('auth_groups_users')->insert(['user_id' => 2, 'group' => 'chief_ict']);
            $db->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 3]);
            $db->table('students')->insert(['id' => 1, 'campus_id' => 7]);
            $db->table('campuses')->insert(['id' => 7, 'name' => 'Other']);
            $db->table('id_requests')->insert(['id' => 1, 'student_id' => 1, 'type' => 'new', 'reference_no' => 'MATCH-ID']);
            $db->table('repair_requests')->insert(['id' => 1, 'requester_user_id' => 5, 'request_no' => 'MATCH-OWN']);
            $db->table('repair_requests')->insert(['id' => 2, 'request_no' => 'MATCH-DELETED', 'deleted_at' => '2026-01-01']);
            $db->table('reset_requests')->insert(['id' => 1, 'requester_user_id' => 7, 'ref_no' => 'MATCH-RESET']);
            $assignments = [];
            foreach (['repair_request', 'id_request', 'reset', 'repair_request'] as $i => $type) {
                $assignments[] = [
                    'id' => $i + 10, 'request_id' => $i === 3 ? 2 : 1, 'request_type' => $type,
                    'assigned_to_user_id' => $i === 2 ? 7 : 5, 'assigned_by_user_id' => 2, 'assignment_stage' => 'staff',
                ];
            }
            $db->table('task_assignments')->insertBatch($assignments);
            $details = (new AssignmentDetails())->forAssignments($assignments, 5);
            self::assertSame([10], array_keys($details));
            self::assertSame('chief_ict', $details[10]['assigned_by_roles']);
            self::assertSame('assigner', $details[10]['assigned_by_full_name']);
            self::assertSame('MATCH-ID', (new AssignmentDetails())->forAssignments($assignments)[11]['reference_no']);

            $search = new SystemAssistantService();
            foreach (['requester', 'staff', 'ict_director'] as $role) {
                $user = new User(['id' => 5]);
                $user->setGroupsCache([$role]);
                $rows = $search->searchRequests('match', $user);
                $expected = $role === 'ict_director' ? ['MATCH-OWN', 'MATCH-ID', 'MATCH-RESET'] : ['MATCH-OWN'];
                self::assertEqualsCanonicalizing($expected, array_column($rows, 'reference'));
                self::assertEqualsCanonicalizing($expected, array_column($search->searchRequests('request', $user), 'reference'));
            }
        } finally {
            $db->transRollback();
        }
    }
}
