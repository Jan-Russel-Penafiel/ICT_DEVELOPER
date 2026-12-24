<?php

declare(strict_types=1);

use App\Models\DashboardRequestModel;
use CodeIgniter\Shield\Database\Migrations\CreateAuthTables;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DOMParser;
use CodeIgniter\Test\FeatureTestTrait;
use Config\AuthGroups;
use Config\Database;
use Config\Services;
use PHPUnit\Framework\Attributes\DataProvider;

/** @internal */
final class RoleDashboardTest extends CIUnitTestCase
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
        Services::resetSingle('response');
        setting('Auth.recordActiveDate', false);

        $db = db_connect('tests');
        $db->transBegin();
        $requestFields = 'id INTEGER PRIMARY KEY, requester_user_id INTEGER, status TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT';
        foreach ([
            'repair_requests' => $requestFields . ', request_no TEXT',
            'institutional_email_requests' => $requestFields . ', request_no TEXT',
            'reset_requests' => $requestFields . ', ref_no TEXT',
            'id_requests' => $requestFields . ', reference_no TEXT, type TEXT',
            'task_assignments' => 'request_id INTEGER, request_type TEXT, assigned_to_user_id INTEGER, assigned_by_user_id INTEGER, assignment_notes TEXT, assignment_stage TEXT, deleted_at TEXT',
            'notifications' => 'id INTEGER PRIMARY KEY, user_id INTEGER, is_read INTEGER, deleted_at TEXT',
            'activity_logs' => 'id INTEGER PRIMARY KEY, user_id INTEGER, action TEXT, module TEXT, record_id INTEGER, description TEXT, ip_address TEXT, user_agent TEXT, created_at TEXT',
        ] as $table => $fields) {
            $db->query('CREATE TABLE ' . $db->prefixTable($table) . ' (' . $fields . ')');
        }

        $db->table('repair_requests')->insertBatch([
            ['id' => 1, 'request_no' => 'OWN-REQUEST', 'requester_user_id' => 5, 'status' => 'completed', 'created_at' => '2026-01-01 08:00:00', 'updated_at' => '2026-01-03 08:00:00', 'deleted_at' => null],
            ['id' => 2, 'request_no' => 'OTHER-REQUEST', 'requester_user_id' => 7, 'status' => 'pending', 'created_at' => '2026-01-02 08:00:00', 'updated_at' => null, 'deleted_at' => null],
            ['id' => 3, 'request_no' => 'DELETED-REQUEST', 'requester_user_id' => 5, 'status' => 'pending', 'created_at' => '2026-01-02 08:00:00', 'updated_at' => null, 'deleted_at' => '2026-01-03 08:00:00'],
        ]);
        $db->table('reset_requests')->insert(['id' => 1, 'ref_no' => 'SAME-ID-RESET', 'requester_user_id' => 7, 'status' => 'closed', 'created_at' => '2026-01-01 08:00:00']);
        $db->table('task_assignments')->insertBatch([
            ['request_id' => 1, 'request_type' => 'repair_request', 'assigned_to_user_id' => 5, 'assignment_stage' => 'staff', 'deleted_at' => null],
            ['request_id' => 1, 'request_type' => 'repair_request', 'assigned_to_user_id' => 5, 'assignment_stage' => 'supervisor', 'deleted_at' => null],
            ['request_id' => 2, 'request_type' => 'repair_request', 'assigned_to_user_id' => 5, 'assignment_stage' => 'supervisor', 'deleted_at' => null],
            ['request_id' => 2, 'request_type' => 'repair_request', 'assigned_to_user_id' => 5, 'assignment_stage' => 'staff', 'deleted_at' => '2026-01-03 08:00:00'],
        ]);
        $db->table('notifications')->insertBatch([
            ['user_id' => 5, 'is_read' => 0, 'deleted_at' => null],
            ['user_id' => 5, 'is_read' => 1, 'deleted_at' => null],
            ['user_id' => 5, 'is_read' => 0, 'deleted_at' => '2026-01-03 08:00:00'],
            ['user_id' => 7, 'is_read' => 0, 'deleted_at' => null],
        ]);
    }

    protected function tearDown(): void
    {
        db_connect('tests')->transRollback();
        config('Settings')->handlers = $this->settingsHandlers;
        Services::resetSingle('settings');
        Services::resetSingle('auth');
        Services::resetSingle('response');
        parent::tearDown();
    }

    public static function roles(): iterable
    {
        foreach (config(AuthGroups::class)->groups as $role => $group) {
            yield $role => [$role, $group['title']];
        }
    }

    public function testImportedReleasesDoNotInflateDashboardCounts(): void
    {
        $db = db_connect();
        $db->table('id_requests')->insert(['id' => 1, 'type' => 'new', 'status' => 'released', 'reference_no' => 'HISTORY']);
        $db->table('task_assignments')->insert([
            'request_id' => 1, 'request_type' => 'id_request', 'assigned_by_user_id' => 5, 'assigned_to_user_id' => 5,
            'assignment_stage' => 'staff', 'assignment_notes' => 'Imported completed ID from XLSX',
        ]);
        $overview = (new DashboardRequestModel())->overview(5, 'ict_director');
        self::assertSame(2, $overview['totals']['closed']);
        self::assertNotContains('HISTORY', array_column($overview['recent'], 'reference'));
    }

    #[DataProvider('roles')]
    public function testEachRoleRendersItsScopedDashboard(string $role, string $title): void
    {
        $this->signIn($role);
        $path = $role === 'requester' ? 'client/dashboard' : 'staff/dashboard';
        $result = $this->get($path);

        $result->assertOK();
        $result->assertSee($title, '.dashboard-role');
        $result->assertSee('OWN-REQUEST', '#dashboard-requests');
        $result->assertDontSee('DELETED-REQUEST');
        $result->assertDontSee('Quick links');
        $this->assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));

        $dom = new DOMParser();
        $dom->withString($result->response()->getBody());
        $this->assertFalse($dom->seeXPath('//div[@class="role-dashboard"]//*[self::button or contains(concat(" ", normalize-space(@class), " "), " button ")]'));
        $this->assertTrue($dom->seeXPath('//nav[@id="site-navigation"]//a[@aria-current="page"][@href="' . site_url($path) . '"]/span[text()="Dashboard"]'));
        $this->assertTrue($dom->seeXPath('//dl[@aria-label="Dashboard totals"]/div[dt/a="Unread notifications"]/dd[text()="1"]'));
        $this->assertTrue($dom->seeXPath('//section[@aria-labelledby="dashboard-activity-title"]//table/tbody/tr/td/span[@class="chip"]'));

        if (in_array($role, ['ict_director', 'triads', 'superstaff', 'chief_ict', 'chief_mis'], true)) {
            $result->assertSee('OTHER-REQUEST', '#dashboard-requests');
        } else {
            $result->assertDontSee('OTHER-REQUEST');
        }

        if (in_array($role, ['ict_director', 'triads', 'superstaff'], true)) {
            $result->assertSee('SAME-ID-RESET', '#dashboard-requests');
        } else {
            $result->assertDontSee('SAME-ID-RESET');
        }
    }

    public function testSummaryCountsARequestOnlyOnceAcrossItsAssignmentStages(): void
    {
        $overview = (new DashboardRequestModel())->overview(5, 'chief_ict');

        $this->assertSame(['open' => 1, 'closed' => 1], $overview['totals']);
        $this->assertSame(['OWN-REQUEST', 'OTHER-REQUEST'], array_column($overview['recent'], 'reference'));
    }

    public function testGuestCannotOpenStaffDashboard(): void
    {
        $this->get('staff/dashboard')->assertRedirectTo(site_url('login'));
    }

    public function testGuestCannotOpenClientDashboard(): void
    {
        $this->get('client/dashboard')->assertRedirectTo(site_url('login'));
    }

    public function testRequesterCannotOpenStaffDashboard(): void
    {
        $this->signIn('requester');
        $this->get('staff/dashboard')->assertRedirectTo(site_url('client/dashboard'));
    }

    public function testStaffCannotOpenClientDashboard(): void
    {
        $this->signIn('technical_staff_ict');
        $this->get('client/dashboard')->assertRedirectTo(site_url('staff'));
    }

    public function testStaffEntryOpensDashboard(): void
    {
        $this->signIn('staff');
        $this->get('staff')->assertRedirectTo(site_url('staff/dashboard'));
    }

    public static function signInDestinations(): iterable
    {
        yield 'staff' => ['staff', 'staff/accounts', 'staff/dashboard'];
        yield 'client' => ['requester', 'client/requests', 'client/dashboard'];
    }

    #[DataProvider('signInDestinations')]
    public function testPasswordLoginOpensTheDashboard(string $role, string $protectedPath, string $dashboardPath): void
    {
        require_once ROOTPATH . 'vendor/codeigniter4/shield/src/Database/Migrations/2020-12-28-223112_create_auth_tables.php';
        (new CreateAuthTables(Database::forge('tests')))->up();
        $password = bin2hex(random_bytes(16));
        $email = 'dashboard@example.test';
        $users = auth()->getProvider();
        $users->save(new User(['username' => 'dashboard-tester', 'email' => $email, 'password' => $password, 'active' => true]));
        $users->findById($users->getInsertID())->addGroup($role);

        session()->setTempdata('beforeLoginUrl', site_url($protectedPath));
        $result = $this->withHeaders([csrf_header() => csrf_hash()])
            ->withSession()
            ->post('login', ['email' => $email, 'password' => $password]);

        $result->assertRedirectTo(site_url($dashboardPath));
        $this->assertNull(session()->getTempdata('beforeLoginUrl'));
    }

    #[DataProvider('signInDestinations')]
    public function testGoogleCallbackWithAnActiveSessionOpensTheDashboard(string $role, string $protectedPath, string $dashboardPath): void
    {
        $this->signIn($role);
        session()->setTempdata('beforeLoginUrl', site_url($protectedPath));

        $this->withSession()->get('auth/google/callback')->assertRedirectTo(site_url($dashboardPath));
        $this->assertNull(session()->getTempdata('beforeLoginUrl'));
    }

    private function signIn(string $role): void
    {
        $user = new User(['id' => 5, 'username' => 'dashboard-tester', 'active' => true]);
        $user->setGroupsCache([$role]);
        $user->setPermissionsCache([]);
        $authenticator = auth('session')->getAuthenticator();
        $authenticator->startLogin($user);
        $authenticator->completeLogin($user);
    }
}
