<?php

declare(strict_types=1);

use App\Database\Migrations\CreateActivityLogsTable;
use App\Services\ActivityLogService;
use CodeIgniter\Shield\Database\Migrations\CreateAuthTables;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Config\Services;
use PHPUnit\Framework\Attributes\DataProvider;

/** @internal */
final class ActivityLogsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $settingsHandlers;
    private string $baseURL;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settingsHandlers = config('Settings')->handlers;
        $this->baseURL = config('App')->baseURL;
        config('Settings')->handlers = ['array'];
        config('App')->baseURL = 'http://example.com/ict/public/';
        Services::resetSingle('settings');
        Services::resetSingle('auth');
        Services::resetSingle('response');
        setting('Auth.recordActiveDate', false);

        require_once ROOTPATH . 'vendor/codeigniter4/shield/src/Database/Migrations/2020-12-28-223112_create_auth_tables.php';
        require_once APPPATH . 'Database/Migrations/2027-01-25-000001_CreateActivityLogsTable.php';
        $db = db_connect('tests');
        $db->transBegin();
        $forge = Database::forge('tests');
        (new CreateAuthTables($forge))->up();
        (new CreateActivityLogsTable($forge))->up();
        $forge->addColumn('users', ['full_name' => ['type' => 'TEXT', 'null' => true]]);
        $forge->addColumn('users', ['phone_number' => ['type' => 'TEXT', 'null' => true]]);
        $db->query('CREATE TABLE ' . $db->prefixTable('notifications') . ' (user_id INTEGER, is_read INTEGER, deleted_at TEXT)');
    }

    protected function tearDown(): void
    {
        db_connect('tests')->transRollback();
        config('Settings')->handlers = $this->settingsHandlers;
        config('App')->baseURL = $this->baseURL;
        Services::resetSingle('settings');
        Services::resetSingle('auth');
        Services::resetSingle('response');
        parent::tearDown();
    }

    public static function personalPages(): iterable
    {
        yield 'requester' => ['requester', 'client'];
        yield 'staff' => ['staff', 'staff'];
    }

    #[DataProvider('personalPages')]
    public function testPersonalListAndExportUseSessionOwner(string $role, string $area): void
    {
        $owner = $this->createUser('owner', $role);
        $other = $this->createUser('other', 'ict_director');
        $this->record((int) $owner->id, 'profile', '=OWN-ACTIVITY');
        $this->record((int) $other->id, 'unrelated-module', 'OTHER-ACTIVITY');
        auth('session')->login($owner);

        $query = ['user_id' => (string) $other->id, 'search' => 'ACTIVITY', 'page' => PHP_INT_MAX];
        $path = $area . '/activity-logs';
        $result = $this->withSession()->get($path, $query);
        $result->assertOK();
        $result->assertSee('=OWN-ACTIVITY');
        $result->assertSee('Export CSV', '.page-heading');
        $this->assertStringContainsString('href="' . site_url($path . '/export?search=ACTIVITY') . '"', $result->getBody());
        $result->assertDontSee('OTHER-ACTIVITY');
        $result->assertDontSee('unrelated-module');
        $this->assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));

        $beforeExport = db_connect('tests')->table('activity_logs')->countAllResults();
        $this->withSession()->get($path, ['search' => 'ACTIVITY'])->assertOK();
        $this->assertSame($beforeExport, db_connect('tests')->table('activity_logs')->countAllResults());

        $result = $this->withSession()->get($path . '/export', $query);
        $result->assertOK();
        $csv = $result->response()->getBody();
        $this->assertStringContainsString("'=OWN-ACTIVITY", $csv);
        $this->assertStringNotContainsString('OTHER-ACTIVITY', $csv);
        $this->assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));
        $this->assertSame(1, db_connect('tests')->table('activity_logs')->where('action', 'exported')->countAllResults());
    }

    public function testDirectorCanFilterAcrossRolesAndSubmitMalformedFilters(): void
    {
        $director = $this->createUser('director', 'ict_director');
        $staff = $this->createUser('employee', 'staff');
        $staff->addGroup('it_officer');
        $this->record((int) $staff->id, 'profile', 'STAFF-ENTRY');
        $this->record((int) $director->id, 'profile', 'DIRECTOR-ENTRY');
        auth('session')->login($director);

        $query = ['search' => 'it_officer', 'date_from' => '2026-12-14', 'date_to' => '2026-12-14'];
        $result = $this->withSession()->get('staff/activity-logs', $query);
        $result->assertOK();
        $result->assertSee('STAFF-ENTRY');
        $result->assertSee('Export CSV', '.page-heading');
        $exportUrl = site_url('staff/activity-logs/export?' . http_build_query($query));
        $this->assertStringContainsString('href="' . esc($exportUrl) . '"', $result->getBody());
        $result->assertDontSee('DIRECTOR-ENTRY');
        $this->assertStringContainsString('IT Officer', $result->response()->getBody());
        $this->assertSame(1, (new ActivityLogService())->getFiltered($query)['total']);
        $this->assertSame(1, (new ActivityLogService())->getFiltered(['search' => 'employee@example.test'])['total']);

        $result = $this->withSession()->get('staff/activity-logs', [
            'module' => ['profile'], 'date_to' => '2026-02-30', 'user_id' => ['1'], 'page' => ['1'],
        ]);
        $result->assertOK();
        $result->assertSee('DIRECTOR-ENTRY');
        $result->assertSee('STAFF-ENTRY');

        $result = $this->withSession()->get('staff/activity-logs/export', ['user_id' => (string) $staff->id]);
        $result->assertOK();
        $this->assertStringContainsString('STAFF-ENTRY', $result->response()->getBody());
        $this->assertStringNotContainsString('DIRECTOR-ENTRY', $result->response()->getBody());
    }

    public function testRequestAndSessionEventsRecordActivityWithoutPollingNoise(): void
    {
        $staff = $this->createUser('employee', 'staff');
        $this->withHeaders([csrf_header() => csrf_hash()])->post('login', [
            'email' => 'employee@example.test', 'password' => 'Fixture-only-password-47',
        ])->assertRedirect();

        $this->withSession()->get('profile', ['private' => 'QUERY-VALUE'])->assertOK();
        $this->withSession()->get('staff/notifications/unread-count')->assertOK();
        $this->withSession()->withHeaders([csrf_header() => csrf_hash()])->post('logout')->assertRedirect();

        $rows = db_connect('tests')->table('activity_logs')->orderBy('id')->get()->getResultArray();
        $this->assertSame(['login', 'viewed', 'logout'], array_column($rows, 'action'));
        $this->assertSame(['auth', 'profile', 'auth'], array_column($rows, 'module'));
        $this->assertSame('GET /profile (200)', $rows[1]['description']);
        $this->assertSame([(int) $staff->id], array_unique(array_map('intval', array_column($rows, 'user_id'))));
    }

    public function testGuestCannotDownloadActivityLogs(): void
    {
        $this->get('staff/activity-logs/export')->assertRedirectTo(site_url('login'));
        $this->get('client/activity-logs/export')->assertRedirectTo(site_url('login'));
    }

    public function testAuditWriteFailureDoesNotBreakTheOriginalRequest(): void
    {
        auth('session')->login($this->createUser('employee', 'staff'));
        Database::forge('tests')->renameTable('activity_logs', 'unavailable_activity_logs');

        $this->withSession()->get('profile')->assertOK();
    }

    private function createUser(string $name, string $role): User
    {
        $provider = auth()->getProvider();
        $provider->insert(new User([
            'username' => $name,
            'email' => $name . '@example.test',
            'password' => 'Fixture-only-password-47',
            'active' => true,
        ]));
        $user = $provider->findById($provider->getInsertID());
        $user->addGroup($role);

        return $user;
    }

    private function record(int $userId, string $module, string $description): void
    {
        db_connect('tests')->table('activity_logs')->insert([
            'user_id' => $userId, 'module' => $module, 'action' => 'updated',
            'description' => $description, 'created_at' => '2026-12-14 23:59:59',
        ]);
    }
}
