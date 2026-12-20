<?php

declare(strict_types=1);

use App\Database\Migrations\CreateActivityLogsTable;
use App\Services\RepairRequestService;
use CodeIgniter\Shield\Database\Migrations\CreateAuthTables;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Config\Services;

final class RepairDiagnosisTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $settingsHandlers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settingsHandlers = config('Settings')->handlers;
        config('Settings')->handlers = ['array'];
        Services::resetSingle('settings');
        Services::resetSingle('auth');
        Services::resetSingle('rbac');
        setting('Auth.recordActiveDate', false);

        require_once ROOTPATH . 'vendor/codeigniter4/shield/src/Database/Migrations/2020-12-28-223112_create_auth_tables.php';
        require_once APPPATH . 'Database/Migrations/2027-01-25-000001_CreateActivityLogsTable.php';
        $db = db_connect('tests');
        $db->resetTransStatus()->transBegin();
        $forge = Database::forge('tests');
        (new CreateAuthTables($forge))->up();
        (new CreateActivityLogsTable($forge))->up();
        $db->query('CREATE TABLE ' . $db->prefixTable('repair_requests') . ' (
            id INTEGER PRIMARY KEY, status TEXT, can_be_repaired INTEGER, acquisition_cost REAL,
            assessment TEXT, assessment_date TEXT, assessed_by_staff_id INTEGER,
            conforme_client_name TEXT, conforme_date TEXT,
            diagnosis_parts_replacement INTEGER, diagnosis_cost_exceeds_30_percent INTEGER,
            diagnosis_incompatible_software INTEGER, updated_at TEXT, deleted_at TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('task_assignments') . ' (
            id INTEGER PRIMARY KEY, request_id INTEGER, request_type TEXT, assignment_stage TEXT,
            assigned_to_user_id INTEGER, assigned_by_user_id INTEGER, assigned_at TEXT, deleted_at TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('status_logs') . ' (
            id INTEGER PRIMARY KEY, entity_type TEXT, entity_id INTEGER, from_status TEXT,
            to_status TEXT, user_id INTEGER, created_at TEXT)');

        $provider = auth()->getProvider();
        $provider->insert(new User(['username' => 'diagnostician', 'email' => 'diagnosis@example.test',
            'password' => bin2hex(random_bytes(16)), 'active' => true]));
        $user = $provider->findById($provider->getInsertID());
        $user->addGroup('id_staff');
        auth('session')->login($user);
        $db->table('repair_requests')->insert(['id' => 1, 'status' => 'received']);
        $db->table('task_assignments')->insert([
            'request_id' => 1, 'request_type' => 'repair_request', 'assignment_stage' => 'staff',
            'assigned_to_user_id' => $user->id, 'assigned_by_user_id' => $user->id,
        ]);
    }

    protected function tearDown(): void
    {
        db_connect('tests')->transRollback();
        config('Settings')->handlers = $this->settingsHandlers;
        Services::resetSingle('settings');
        Services::resetSingle('auth');
        Services::resetSingle('rbac');
        parent::tearDown();
    }

    public function testDiagnosisWithNoAndApplicableReasonsAutomaticallyRejectsRequest(): void
    {
        $response = $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/diagnosis', [
            'can_be_repaired' => '0',
            'diagnosis_parts_replacement' => '1',
            'diagnosis_cost_exceeds_30_percent' => '1',
            'diagnosis_incompatible_software' => '1',
            'acquisition_cost' => '125.50',
        ]);
        $response->assertRedirectTo(site_url('staff/repairs'));
        $response->assertSessionHas('success', 'Diagnosis saved and request rejected.');

        $db = db_connect('tests');
        $row = $db->table('repair_requests')->get()->getRowArray();
        $this->assertSame('rejected', $row['status']);
        $this->assertSame('0', (string) $row['can_be_repaired']);
        $this->assertSame(1, (int) $row['diagnosis_parts_replacement']);
        $this->assertSame(1, (int) $row['diagnosis_cost_exceeds_30_percent']);
        $this->assertSame(1, (int) $row['diagnosis_incompatible_software']);
        $this->assertSame(125.5, (float) $row['acquisition_cost']);
        $this->assertSame(
            'Automatically rejected during diagnosis: Parts needs replacement; Repair cost exceeds 30% of acquisition cost; Incompatible Software Requirement',
            $row['assessment']
        );
        $this->assertSame(1, $db->table('status_logs')->where([
            'entity_id' => 1, 'from_status' => 'received', 'to_status' => 'rejected',
        ])->countAllResults());
    }

    public function testOnlyTheSelectedDiagnosisReasonIsRecorded(): void
    {
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/diagnosis', [
                'can_be_repaired' => '0',
                'diagnosis_cost_exceeds_30_percent' => '1',
            ])->assertRedirectTo(site_url('staff/repairs'));

        $row = db_connect('tests')->table('repair_requests')->where('id', 1)->get()->getRowArray();
        $this->assertSame('rejected', $row['status']);
        $this->assertSame(0, (int) $row['diagnosis_parts_replacement']);
        $this->assertSame(1, (int) $row['diagnosis_cost_exceeds_30_percent']);
        $this->assertSame(0, (int) $row['diagnosis_incompatible_software']);
    }

    public function testDiagnosisWithNoAndNoApplicableReasonsRemainsDiagnosed(): void
    {
        $rejected = (new RepairRequestService())->saveDiagnosis(1, ['can_be_repaired' => '0'], (int) auth()->id());

        $this->assertFalse($rejected);
        $this->assertSame('diagnosed', db_connect('tests')->table('repair_requests')->get()->getRow()->status);
    }

    public function testApplicableReasonDoesNotRejectWhenRepairIsPossible(): void
    {
        $rejected = (new RepairRequestService())->saveDiagnosis(1, [
                'can_be_repaired' => '1',
                'diagnosis_parts_replacement' => '1',
            ], (int) auth()->id());

        $this->assertFalse($rejected);
        $this->assertSame('diagnosed', db_connect('tests')->table('repair_requests')->get()->getRow()->status);
    }

    public function testAssignedIdStaffCanAssessDiagnosedRequest(): void
    {
        $db = db_connect('tests');
        $db->table('repair_requests')->update(['status' => 'diagnosed']);
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/assessment', ['assessment' => 'Replace the damaged cable.'])->assertRedirect();

        $row = $db->table('repair_requests')->get()->getRow();
        $this->assertSame('assessed', $row->status);
        $this->assertSame('Replace the damaged cable.', $row->assessment);
        $this->assertSame((int) auth()->id(), (int) $row->assessed_by_staff_id);
    }

    public function testAssessmentRequiresDiagnosis(): void
    {
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/assessment', ['assessment' => 'Premature assessment.'])
            ->assertSessionHas('error', 'Request must be diagnosed first.');
        $this->assertSame('received', db_connect('tests')->table('repair_requests')->get()->getRow()->status);
    }

    public function testFormerAssigneeCannotAssess(): void
    {
        $db = db_connect('tests');
        $db->table('repair_requests')->update(['status' => 'diagnosed']);
        $db->table('task_assignments')->update(['deleted_at' => '2026-12-15 10:00:00']);
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/assessment', ['assessment' => 'Former assignment.'])->assertRedirect();
        $this->assertSame('diagnosed', $db->table('repair_requests')->get()->getRow()->status);
    }

    public function testAssignedIdStaffCanCompleteAssessedRequest(): void
    {
        $db = db_connect('tests');
        $db->table('repair_requests')->update(['status' => 'assessed']);
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/conforme', ['conforme_client_name' => 'Test Client'])->assertRedirect();

        $row = $db->table('repair_requests')->get()->getRow();
        $this->assertSame('completed', $row->status);
        $this->assertSame('Test Client', $row->conforme_client_name);
        $this->assertNotEmpty($row->conforme_date);
        $this->assertSame(1, $db->table('status_logs')->where([
            'entity_id' => 1, 'from_status' => 'assessed', 'to_status' => 'completed',
            'user_id' => auth()->id(),
        ])->countAllResults());
    }

    public function testConformeRequiresAssessment(): void
    {
        $db = db_connect('tests');
        $db->table('repair_requests')->update(['status' => 'diagnosed']);
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/conforme', ['conforme_client_name' => 'Test Client'])
            ->assertSessionHas('error', 'Request must be assessed before client acknowledgment.');
        $this->assertSame('diagnosed', $db->table('repair_requests')->get()->getRow()->status);
    }

    public function testFormerAssigneeCannotCompleteRequest(): void
    {
        $db = db_connect('tests');
        $db->table('repair_requests')->update(['status' => 'assessed']);
        $db->table('task_assignments')->update(['deleted_at' => '2026-12-15 10:00:00']);
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/conforme', ['conforme_client_name' => 'Test Client'])->assertSessionHas('error');
        $this->assertSame('assessed', $db->table('repair_requests')->get()->getRow()->status);
        $this->assertSame(0, $db->table('status_logs')->countAllResults());
    }

    public function testInvalidDiagnosisCannotAdvanceStatus(): void
    {
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/diagnosis', ['can_be_repaired' => '2', 'acquisition_cost' => '-1'])
            ->assertSessionHas('errors');
        $this->assertSame('received', db_connect('tests')->table('repair_requests')->get()->getRow()->status);
    }

    public function testFormerAssigneeCannotDiagnose(): void
    {
        $db = db_connect('tests');
        $db->table('task_assignments')->update(['deleted_at' => '2026-12-15 10:00:00']);
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])
            ->post('staff/repairs/1/diagnosis', ['can_be_repaired' => '1'])->assertRedirect();
        $this->assertSame('received', $db->table('repair_requests')->get()->getRow()->status);
        $this->assertSame(0, $db->table('status_logs')->countAllResults());
    }
}
