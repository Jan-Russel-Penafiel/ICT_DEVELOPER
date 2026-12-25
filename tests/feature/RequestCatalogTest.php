<?php

declare(strict_types=1);

use App\Models\RecycleBin;
use App\Models\RequestTypeModel;
use App\Services\RequestFields;
use App\Services\RequestTabs;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class RequestCatalogTest extends CIUnitTestCase
{
    use \CodeIgniter\Test\FeatureTestTrait;

    private array $settingsHandlers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settingsHandlers = config('Settings')->handlers;
        config('Settings')->handlers = ['array'];
        \Config\Services::resetSingle('settings');
        \Config\Services::resetSingle('auth');
        \Config\Services::resetSingle('rbac');
        \Config\Services::resetSingle('response');
        setting('Auth.recordActiveDate', false);
        $db = db_connect('tests');
        $db->resetTransStatus()->transBegin();
        $db->query('CREATE TABLE ' . $db->prefixTable('activity_logs') . ' (
            id INTEGER PRIMARY KEY, user_id INTEGER, action TEXT, module TEXT, record_id INTEGER,
            description TEXT, ip_address TEXT, user_agent TEXT, created_at TEXT)');
        $fields = 'id INTEGER PRIMARY KEY, created_at TEXT, updated_at TEXT, deleted_at TEXT';
        $db->query('CREATE TABLE ' . $db->prefixTable('request_types') . " ($fields, label TEXT, form_key TEXT, form_fields TEXT)");
        $db->query('CREATE TABLE ' . $db->prefixTable('id_requests') . " ($fields, student_id INTEGER DEFAULT 1, type TEXT, reference_no TEXT, status TEXT)");
    }

    protected function tearDown(): void
    {
        db_connect('tests')->transRollback();
        config('Settings')->handlers = $this->settingsHandlers;
        \Config\Services::resetSingle('settings');
        \Config\Services::resetSingle('auth');
        \Config\Services::resetSingle('rbac');
        \Config\Services::resetSingle('response');
        parent::tearDown();
    }

    private function signIn(string $role): void
    {
        $user = new \CodeIgniter\Shield\Entities\User(['id' => 5, 'username' => 'catalog-test', 'active' => true]);
        $user->email = 'catalog-test@sksu.edu.ph';
        $user->setGroupsCache([$role]);
        $user->setPermissionsCache([]);
        $authenticator = auth('session')->getAuthenticator();
        $authenticator->startLogin($user);
        $authenticator->completeLogin($user);
    }

    public function testDirectorCanOpenCatalog(): void
    {
        $this->signIn('ict_director');
        $result = $this->get('staff/request-types');
        $result->assertOK();
        $result->assertSee('Add request type');
        $result->assertSee('Add field');
        self::assertStringContainsString('data-modal-open="request-type-create">Request Type</button>', $result->getBody());
        self::assertStringContainsString('<h2 id="request-type-title">Request Type</h2>', $result->getBody());
        self::assertMatchesRegularExpression(
            '~<dialog id="request-type-create"[^>]*>.*?name="label".*?data-field-list.*?data-modal-close>Cancel</button>.*?>Add request type</button>.*?</dialog>~s',
            $result->getBody()
        );
        self::assertStringNotContainsString('href="' . site_url('id') . '">Submit Request</a>', $result->getBody());
        $result->assertSee('Recycle Bin');
        self::assertStringContainsString('href="' . site_url('staff/request-types') . '"', $result->getBody());
    }

    public function testCreateErrorReopensTheModalWithTheDraft(): void
    {
        $this->signIn('ict_director');
        $response = $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types', [
            'label' => 'Equipment',
            'fields' => [['label' => 'Device', 'type' => 'select', 'options' => "Laptop\nLaptop"]],
        ]);
        $response->assertRedirectTo(site_url('staff/request-types'));
        $response->assertSessionHas('open_modal', 'request-type-create');
        $response->assertSessionHas('error');
        self::assertSame(0, (new RequestTypeModel())->countAllResults());

        $retry = $this->withSession()->get('staff/request-types');
        $retry->assertOK();
        $retry->assertSee('distinct options');
        $retry->assertSeeInField('label', 'Equipment');
        self::assertStringContainsString('Device', $retry->getBody());
        self::assertStringContainsString('const openModalId = "request-type-create"', $retry->getBody());
    }

    public function testRecycleBinUsesTheSharedDetailDialogOnEveryQueue(): void
    {
        $this->signIn('ict_director');
        foreach (['ids', 'replacements', 'accounts', 'repairs', 'resets', 'links', 'request-types', 'staff-accounts'] as $queue) {
            $html = view('components/recycle_bin', ['queue' => $queue]);
            self::assertStringContainsString('aria-labelledby="bin-title"', $html);
            self::assertStringContainsString('class="modal-header"', $html);
            self::assertStringContainsString('class="modal-footer full"', $html);
            self::assertStringContainsString('data-modal-close>Close</button>', $html);
            self::assertStringContainsString('aria-label="Archived records"', $html);
            self::assertStringContainsString('name="' . csrf_token() . '"', $html);
            self::assertSame($queue === 'accounts', str_contains($html, 'id="bin-source"'));
        }
    }

    public function testRecycleBinControlsAreHiddenFromRegularStaff(): void
    {
        $this->signIn('ict');
        $html = view('components/recycle_bin', ['queue' => 'repairs']);
        self::assertStringNotContainsString('data-modal-open="recycle-bin"', $html);
        self::assertStringNotContainsString('<dialog', $html);
    }

    public static function headerActions(): array
    {
        return [
            ['ids', 'Export CSV', 'Add Request'],
            ['links', 'Create registration link', 'Recycle Bin'],
            ['staff_accounts', 'Create staff account', 'Recycle Bin'],
        ];
    }

    #[DataProvider('headerActions')]
    public function testDirectorHeaderActionOrder(string $page, string $first, string $second): void
    {
        $this->signIn('ict_director');
        helper('rbac');
        \Config\Services::resetSingle('renderer');
        $html = view('staff/' . $page, [], ['saveData' => false]);
        $heading = explode('</header>', explode('<header class="page-heading">', $html, 2)[1], 2)[0];
        preg_match_all('~<button [^>]+>([^<]+)</button>~', $heading, $buttons);
        self::assertSame([$first, $second], array_slice($buttons[1], 0, 2));
        self::assertSame(1, substr_count($html, '>' . $first . '</button>'));
        self::assertSame(1, substr_count($html, 'id="recycle-bin"'));
    }

    public function testEditSettingsOpensFromThePageHeading(): void
    {
        $this->signIn('ict_director');
        helper('rbac');
        \Config\Services::resetSingle('renderer');
        $html = view('staff/settings', [], ['saveData' => false]);
        $heading = explode('</header>', explode('<header class="page-heading">', $html, 2)[1], 2)[0];
        self::assertStringContainsString('data-modal-open="settings-modal"', $heading);
        self::assertSame(1, substr_count($html, 'data-modal-open="settings-modal"'));
        self::assertStringContainsString('id="settings-modal"', $html);
    }

    public function testMyStaffCreateAccountOpensFromThePageHeading(): void
    {
        $this->signIn('chief_ict');
        helper('rbac');
        \Config\Services::resetSingle('renderer');
        $html = view('staff/my-staff/index', ['viewType' => 'supervised'], ['saveData' => false]);
        $heading = explode('</header>', explode('<header class="page-heading">', $html, 2)[1], 2)[0];
        self::assertStringContainsString('data-modal-open="create-staff-account-modal"', $heading);
        self::assertSame(1, substr_count($html, 'data-modal-open="create-staff-account-modal"'));
        self::assertStringContainsString('id="create-staff-account-modal"', $html);
        self::assertStringContainsString('data-table-search="staff-table"', $html);
    }

    private function seedStaffAccounts(): void
    {
        $db = db_connect();
        $db->query('CREATE TABLE ' . $db->prefixTable('users') . ' (
            id INTEGER PRIMARY KEY, username TEXT, full_name TEXT, active INTEGER, updated_at TEXT, deleted_at TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('auth_groups_users') . ' (user_id INTEGER, `group` TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('auth_identities') . ' (user_id INTEGER, type TEXT, secret TEXT, secret2 TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('auth_remember_tokens') . ' (user_id INTEGER)');
        $db->query('CREATE TABLE ' . $db->prefixTable('task_assignments') . ' (assigned_to_user_id INTEGER)');
        $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        foreach ([5 => 'ict_director', 6 => 'id_staff', 7 => 'requester', 8 => 'ict'] as $id => $role) {
            $db->table('users')->insert(['id' => $id, 'username' => 'user' . $id, 'full_name' => 'Person ' . $id, 'active' => (int) ($id !== 8)]);
            $db->table('auth_groups_users')->insert(['user_id' => $id, 'group' => $role]);
            $db->table('auth_identities')->insert(['user_id' => $id, 'type' => 'email_password', 'secret' => "user{$id}@example.org", 'secret2' => $hash]);
            $db->table('auth_remember_tokens')->insert(['user_id' => $id]);
            $db->table('task_assignments')->insert(['assigned_to_user_id' => $id]);
        }
    }

    public function testStaffArchiveBlocksShieldLookupAndRestoreKeepsStatusAndAssignments(): void
    {
        $this->signIn('ict_director');
        $this->seedStaffAccounts();
        $db = db_connect();
        $provider = auth()->getProvider();
        foreach ([6 => 1, 8 => 0] as $id => $active) {
            $credentials = ['email' => "user{$id}@example.org"];
            self::assertNotNull($provider->findById($id));
            $this->withHeaders([csrf_header() => csrf_hash()])->post("staff/users/{$id}/delete")
                ->assertRedirectTo(site_url('staff/users'));
            self::assertNull($provider->findById($id));
            self::assertNull($provider->findByCredentials($credentials));
            self::assertSame(0, $db->table('auth_remember_tokens')->where('user_id', $id)->countAllResults());
            self::assertSame(1, $db->table('task_assignments')->where('assigned_to_user_id', $id)->countAllResults());
            $response = $this->get('staff/recycle-bin/staff-accounts');
            $response->assertOK();
            $rows = json_decode($response->getJSON(), true, 512, JSON_THROW_ON_ERROR)['rows'];
            self::assertSame(['Person ' . $id], array_column($rows, 'record_label'));
            $this->withHeaders([csrf_header() => csrf_hash()])->post("staff/recycle-bin/staff-accounts/{$id}/restore")
                ->assertRedirectTo(site_url('staff/users'));
            self::assertSame($active, (int) $provider->findById($id)->active);
            self::assertSame($id, (int) $provider->findByCredentials($credentials)->id);
            $events = $db->table('activity_logs')->where('record_id', $id)->where('module', 'users')->orderBy('id')->get()->getResultArray();
            self::assertSame(['archived', 'restored'], array_column($events, 'action'));
            self::assertFalse((new RecycleBin())->restore('staff-accounts', $id));
        }
        self::assertSame(2, $db->table('auth_remember_tokens')->countAllResults());
    }

    public function testDirectorCannotArchiveSelfOrArchiveAndRestoreRequesters(): void
    {
        $this->signIn('ict_director');
        $this->seedStaffAccounts();
        foreach ([5, 7] as $id) {
            $this->withHeaders([csrf_header() => csrf_hash()])->post("staff/users/{$id}/delete")->assertSessionHas('error');
            self::assertNotNull(auth()->getProvider()->findById($id));
        }
        db_connect()->table('users')->where('id', 7)->update(['deleted_at' => '2026-12-01']);
        $bin = new RecycleBin();
        self::assertSame([], $bin->page('staff-accounts', 1)['rows']);
        self::assertFalse($bin->restore('staff-accounts', 7));
    }

    public function testRegularStaffCannotArchiveListOrRestoreStaffAccounts(): void
    {
        $this->signIn('ict');
        $this->seedStaffAccounts();
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/users/6/delete')->assertRedirect();
        self::assertNotNull(auth()->getProvider()->findById(6));
        db_connect()->table('users')->where('id', 6)->update(['deleted_at' => '2026-12-01']);
        $this->get('staff/recycle-bin/staff-accounts')->assertRedirect();
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/recycle-bin/staff-accounts/6/restore')->assertRedirect();
        self::assertNull(auth()->getProvider()->findById(6));
    }

    public function testSubmitRequestHandlesIncompleteCatalog(): void
    {
        $html = view('public/id', [
            'requestChoices' => ['track' => 'Request tracking'],
            'activeRequest' => 'repair',
        ]);

        self::assertStringContainsString('<option value="track"', $html);
        self::assertStringNotContainsString('<option value="repair"', $html);
        self::assertStringContainsString('data-request-panel="repair" hidden', $html);
    }

    public function testSubmitRequestShowsCurrentCatalogAndSelectedService(): void
    {
        $db = db_connect();
        $db->query('CREATE TABLE ' . $db->prefixTable('campuses') . ' (id INTEGER PRIMARY KEY, code TEXT, name TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('registration_links') . ' (id INTEGER PRIMARY KEY, campus_id INTEGER, token TEXT, school_year TEXT, opens_at TEXT, closes_at TEXT, is_active INTEGER, google_form_url TEXT, deleted_at TEXT)');
        foreach (['id', 'repair', 'institutional-email', 'replacement', 'reset'] as $key) {
            $db->table('request_types')->insert(['form_key' => $key, 'label' => 'Renamed ' . $key]);
        }
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer & scanner', 'form_fields' => json_encode(self::questions())]);
        $types->delete($types->insert(['label' => 'Hidden service']));
        $response = $this->get('id?request=custom-' . $id);
        $response->assertOK();
        self::assertStringContainsString('<h2>Renamed reset</h2>', $response->getBody());
        self::assertStringContainsString('<h2>Printer &amp; scanner</h2>', $response->getBody());
        self::assertStringContainsString('name="form_type" value="custom-' . $id . '"', $response->getBody());
        self::assertStringContainsString('hidden disabled', $response->getBody());
        $response->assertDontSee('Hidden service');
        $response->assertSee('Request tracking');
        $response->assertSee('Equipment');
        $response->assertSee('Location');
        self::assertStringContainsString('data-questions="custom-' . $id . '"', $response->getBody());
        self::assertStringContainsString('name="field_version" value="' . RequestFields::version(self::questions()) . '"', $response->getBody());
    }

    private static function questions(): array
    {
        return RequestFields::definitions([
            ['label' => 'Equipment', 'type' => 'select', 'options' => "Laptop\nPrinter", 'required' => '1'],
            ['label' => 'Location', 'type' => 'text', 'required' => '1'],
            ['label' => 'Accessories', 'type' => 'checkbox', 'options' => "Cable\nAdapter", 'required' => '1'],
            ['label' => 'Date needed', 'type' => 'date'],
            ['label' => 'Quantity', 'type' => 'number'],
            ['label' => 'More information', 'type' => 'textarea'],
            ['label' => 'Delivery', 'type' => 'radio', 'options' => "Pickup\nOffice"],
            ['label' => 'Alternate email', 'type' => 'email'],
        ]);
    }

    public function testDirectorCanConfigureEditAndClearQuestions(): void
    {
        $this->signIn('ict_director');
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types', [
            'label' => 'Equipment request', 'fields' => [
                ['label' => 'Equipment', 'type' => 'select', 'options' => "Laptop\r\nPrinter", 'required' => '1'],
                ['label' => 'Location', 'type' => 'text', 'required' => '1'],
            ],
        ])->assertSessionHas('success');
        $model = new RequestTypeModel();
        self::assertSame(array_slice(self::questions(), 0, 2), $model->catalog()['requestFields']['custom-1']);
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types/1/edit', [
            'label' => 'Equipment request', 'fields' => [['label' => 'Quantity', 'type' => 'number']],
        ])->assertSessionHas('success');
        self::assertSame([self::questions()[4]], $model->catalog()['requestFields']['custom-1']);
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types/1/edit', [
            'label' => 'Equipment request', 'edit_fields' => '1',
        ])->assertSessionHas('success');
        self::assertSame([], $model->catalog()['requestFields']);
    }

    public function testBuiltInFormsCannotBeGivenCustomQuestions(): void
    {
        $this->signIn('ict_director');
        db_connect()->table('request_types')->insert(['form_key' => 'repair', 'label' => 'Service']);
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types/1/edit', [
            'label' => 'Service', 'fields' => [['label' => 'Quantity', 'type' => 'number']],
        ])->assertSessionHas('error');
        self::assertNull(session('open_modal'));
        self::assertNull((new RequestTypeModel())->find(1)['form_fields']);
    }

    public static function invalidDefinitions(): array
    {
        return [
            [[['label' => 'Invalid', 'type' => 'html']]],
            [[['label' => 'Item', 'type' => 'select', 'options' => '  ']]],
            [[['label' => 'Item', 'type' => 'radio', 'options' => "One\nOne"]]],
            [[['label' => 'Item', 'type' => 'text'], ['label' => 'item', 'type' => 'date']]],
            [array_fill(0, 21, ['label' => 'Item', 'type' => 'text'])],
        ];
    }

    #[DataProvider('invalidDefinitions')]
    public function testInvalidDefinitionsAreRejected(array $fields): void
    {
        $this->expectException(DomainException::class);
        RequestFields::definitions($fields);
    }

    public static function invalidAnswers(): array
    {
        return [
            [[0 => 'Other']], [[1 => ' ']], [[2 => []]], [[2 => ['Cable', 'Cable']]], [[2 => 'Cable']],
            [[3 => '2026-02-30']], [[4 => 'two']], [[5 => str_repeat('a', 2001)]],
            [[6 => 'Courier']], [[7 => 'not-an-email']], [[8 => 'unknown']],
        ];
    }

    #[DataProvider('invalidAnswers')]
    public function testAnswersMustMatchServerDefinitions(array $answers): void
    {
        $this->expectException(DomainException::class);
        RequestFields::answers(self::questions(), $answers + ['Printer', 'Library', ['Cable']]);
    }

    public function testStaleQuestionsCannotBeSubmitted(): void
    {
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Test', 'form_fields' => json_encode(self::questions())]);
        $this->withHeaders([csrf_header() => csrf_hash()])->post('repair-request', [
            'form_type' => 'custom-' . $id, 'field_version' => 'outdated',
        ])->assertSessionHas('error', 'The questions for this request changed. Review the updated form and submit again.');
    }

    private function createServiceTables(): void
    {
        $db = db_connect();
        $db->query('CREATE TABLE ' . $db->prefixTable('repair_requests') . ' (
            id INTEGER PRIMARY KEY, request_no TEXT, requester_user_id INTEGER, office TEXT, client_name TEXT,
            contact_number TEXT, request_date TEXT, service_type_network INTEGER, service_type_hardware INTEGER,
            service_type_software INTEGER, service_type_it_assistance INTEGER, service_type_others INTEGER,
            service_type_others_specify TEXT, service_description TEXT, custom_answers TEXT, request_type_id INTEGER,
            received_by_staff_id INTEGER, assessed_by_staff_id INTEGER, risk_level TEXT, is_priority INTEGER, schedule TEXT,
            status TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('status_logs') . ' (
            id INTEGER PRIMARY KEY, entity_type TEXT, entity_id INTEGER, from_status TEXT, to_status TEXT,
            user_id INTEGER, created_at TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('users') . ' (id INTEGER PRIMARY KEY, active INTEGER, username TEXT, full_name TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('auth_groups_users') . ' (user_id INTEGER, "group" TEXT)');
        $db->query('CREATE TABLE ' . $db->prefixTable('task_assignments') . ' (
            id INTEGER PRIMARY KEY, request_id INTEGER, request_type TEXT, assignment_stage TEXT, risk_level TEXT,
            assigned_to_user_id INTEGER, assigned_by_user_id INTEGER, assigned_at TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT)');
    }

    public function testCatalogSubmissionStoresTrustedServiceAndKeepsHistory(): void
    {
        $this->signIn('requester');
        $this->createServiceTables();
        $db = db_connect();
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer setup', 'form_fields' => json_encode(self::questions())]);
        $response = $this->withHeaders([csrf_header() => csrf_hash()])->post('repair-request', [
            'field_version' => RequestFields::version(self::questions()),
            'answers' => ['custom-' . $id => ['Printer', '<em>Library</em>', ['Cable', 'Adapter'], '2026-12-18', '0', 'Notes', 'Pickup', 'test@example.org']],
            'form_type' => 'custom-' . $id, 'office' => 'Library', 'client_name' => 'Catalog test',
            'contact_number' => '123', 'account_email' => 'catalog-test@sksu.edu.ph',
            'service_description' => 'Please install a printer', 'service_type_network' => 1,
            'service_type_others_specify' => 'Untrusted value',
        ]);
        self::assertNull(session('error'));
        self::assertNull(session('errors'));
        $response->assertRedirectTo(site_url('client/requests'));
        $types->delete($id);
        $request = $db->table('repair_requests')->get()->getRowArray();
        self::assertSame((int) $id, (int) $request['request_type_id']);
        self::assertSame('Printer setup', $request['service_type_others_specify']);
        $client = new \App\Services\ClientRequestService();
        $history = $client->requestsForUser(5, 'catalog-test@sksu.edu.ph', 'repair_request');
        self::assertSame('Printer setup', $history[0]['label']);
        self::assertSame($request['custom_answers'], $history[0]['custom_answers']);
        self::assertSame([], $client->requestsForUser(6, 'other@example.org', 'repair_request'));
        $answers = RequestFields::display($request['custom_answers']);
        self::assertCount(8, $answers);
        self::assertSame(['label' => 'Accessories', 'value' => "Cable\nAdapter"], $answers[2]);
        self::assertSame('0', $answers[4]['value']);
        $html = view('components/request_answers', ['answerJson' => $request['custom_answers']]);
        self::assertStringContainsString('&lt;em&gt;Library&lt;/em&gt;', $html);
        self::assertStringNotContainsString('<em>Library</em>', $html);
        self::assertSame(1, (int) $request['service_type_others']);
        self::assertSame(0, (int) $request['service_type_network']);
        self::assertSame(5, (int) $request['requester_user_id']);
        self::assertSame('submitted', $db->table('status_logs')->get()->getRowArray()['to_status']);
    }

    public function testStaffCanRecordAndRetrieveCatalogRequestsByType(): void
    {
        $this->signIn('ict_director');
        $this->createServiceTables();
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer setup', 'form_fields' => json_encode(self::questions())]);
        $otherId = $types->insert(['label' => 'Room access']);
        $key = 'custom-' . $id;
        $data = [
            'office' => 'Library', 'client_name' => 'Catalog test', 'contact_number' => '123',
            'service_description' => 'New printer', 'request_type_id' => $otherId, 'service_type_hardware' => '1',
            'service_type_others_specify' => 'Untrusted', 'custom_answers' => 'Forged',
        ];
        $response = $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/repairs', $data + [
            'form_type' => $key, 'field_version' => RequestFields::version(self::questions()),
            'answers' => [$key => ['Printer', 'Room 205', ['Cable']]],
        ]);
        $response->assertRedirectTo(site_url('staff/repairs') . '?type=' . $key);
        $db = db_connect();
        $row = $db->table('repair_requests')->get()->getRowArray();
        self::assertSame((int) $id, (int) $row['request_type_id']);
        self::assertSame('Printer setup', $row['service_type_others_specify']);
        self::assertSame(0, (int) $row['service_type_hardware']);
        self::assertSame('Room 205', RequestFields::display($row['custom_answers'])[1]['value']);
        self::assertSame(5, (int) $db->table('task_assignments')->get()->getRowArray()['assigned_to_user_id']);
        self::assertSame('submitted', $db->table('status_logs')->get()->getRowArray()['to_status']);

        $types->update($id, ['label' => 'Printer installation']);
        $repairs = new \App\Services\RepairRequestService();
        $repairs->update((int) $row['id'], $data);
        self::assertSame([], $repairs->indexData(6)['requests']);
        $visible = $repairs->indexData(5)['requests'];
        $tabs = $types->customTabs();
        self::assertSame([], RequestTabs::filter($visible, $tabs, 'custom-' . $otherId)['records']);
        $stored = RequestTabs::filter($visible, $tabs, $key)['records'][0];
        self::assertSame('Printer setup', $stored['service_type_others_specify']);
        self::assertSame($row['custom_answers'], $stored['custom_answers']);

        $this->withSession()->get('staff/request-types')->assertSee('View records');
        $page = $this->withSession()->get('staff/repairs?type=' . $key);
        $page->assertOK();
        $page->assertSee('Printer installation', 'h1');
        $page->assertSee('Room 205');
        $page->assertSee($row['request_no']);
        self::assertMatchesRegularExpression('~data-questions="' . $key . '"\s*>~', $page->getBody());
        $repairs->archive((int) $row['id']);
        self::assertSame([], $repairs->indexData(5)['requests']);
        self::assertTrue((new RecycleBin())->restore('repairs', (int) $row['id']));
        $restored = RequestTabs::filter($repairs->indexData(5)['requests'], $tabs, $key)['records'][0];
        self::assertSame($row['custom_answers'], $restored['custom_answers']);
    }

    public function testTypeWithoutQuestionsIsDistinctFromManualOtherService(): void
    {
        $this->signIn('ict_director');
        $this->createServiceTables();
        $id = (new RequestTypeModel())->insert(['label' => 'Room access']);
        $data = [
            'office' => 'Library', 'client_name' => 'Catalog test', 'contact_number' => '123',
            'service_description' => 'Request access', 'service_type_others' => '1',
            'service_type_others_specify' => 'Room access', 'request_type_id' => $id, 'custom_answers' => 'Forged',
        ];
        foreach (['repair', 'custom-' . $id] as $key) {
            $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/repairs', $data + ['form_type' => $key])
                ->assertRedirect();
        }
        $rows = db_connect()->table('repair_requests')->orderBy('id')->get()->getResultArray();
        self::assertCount(2, $rows);
        self::assertNull($rows[0]['request_type_id']);
        self::assertNull($rows[0]['custom_answers']);
        self::assertSame((int) $id, (int) $rows[1]['request_type_id']);
        self::assertNull($rows[1]['custom_answers']);
        $page = $this->withSession()->get('staff/repairs?type=custom-' . $id);
        $page->assertOK();
        $page->assertSee($rows[1]['request_no']);
        $page->assertDontSee($rows[0]['request_no']);
        $page->assertSee('Room access', 'h1');
        self::assertStringContainsString('Room access <span>1</span>', $page->getBody());
        self::assertStringContainsString('All ICT service requests <span>2</span>', $page->getBody());
    }

    public function testStaffCannotBypassCatalogValidation(): void
    {
        $this->signIn('ict_director');
        $this->createServiceTables();
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer setup', 'form_fields' => json_encode(self::questions())]);
        $data = ['form_type' => 'custom-' . $id, 'field_version' => RequestFields::version(self::questions())];
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/repairs', $data)
            ->assertSessionHas('open_modal', 'repair-create');
        $types->delete($id);
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/repairs', $data)
            ->assertRedirectTo(site_url('staff/repairs'));
        self::assertSame(0, db_connect()->table('repair_requests')->countAllResults());
    }

    public function testRequestTabsFollowCatalogChangesAndKeepWorkflowKeys(): void
    {
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer setup']);
        $second = $types->insert(['label' => 'Room access']);
        $key = 'custom-' . $id;
        $labels = ['all' => 'All', 'repair_request' => 'ICT service', 'reset' => 'Resets'];
        $records = [
            ['request_type' => 'repair_request', 'request_type_id' => $id, 'request_id' => 12],
            ['request_type' => 'repair_request', 'request_id' => 13],
            ['request_type' => 'reset', 'request_id' => 12],
        ];
        $result = RequestTabs::filter($records, $labels + $types->customTabs(), $key);
        self::assertSame([$records[0]], $result['records']);
        self::assertSame(['all' => 3, 'repair_request' => 1, 'reset' => 1, $key => 1, 'custom-' . $second => 0], $result['counts']);
        $types->update($id, ['label' => 'Printer & scanner']);
        self::assertSame('Printer & scanner', $types->customTabs()[$key]);
        $types->delete($id);
        $result = RequestTabs::filter($records, $labels + $types->customTabs(), $key);
        self::assertSame('all', $result['selected']);
        self::assertSame(2, $result['counts']['repair_request']);
        self::assertArrayNotHasKey($key, $result['counts']);
        self::assertTrue((new RecycleBin())->restore('request-types', (int) $id));
        self::assertSame([$records[0]], RequestTabs::filter($records, $labels + $types->customTabs(), $key)['records']);
        self::assertSame($records, RequestTabs::filter($records, $labels, ['bad'])['records']);
    }

    public function testRequestTabsRenderForStaffAndRequesterPages(): void
    {
        $this->signIn('ict');
        $labels = ['all' => 'All', 'repair_request' => 'ICT service', 'custom-7' => 'Printer & scanner'];
        foreach (['tasks', 'visible'] as $view) {
            $html = view('staff/my_task', [
                'pageView' => $view, 'filterTabs' => $labels, 'typeCounts' => ['custom-7' => 0],
                'requestTypeFilter' => 'custom-7', 'unassignedRequests' => [], 'tasks' => [],
            ]);
            self::assertStringContainsString('Printer &amp; scanner <span>0</span>', $html);
            self::assertStringContainsString($view === 'visible' ? '?view=visible&amp;visible_type=custom-7' : '?type=custom-7', $html);
        }
        $html = view('client/requests', [
            'filterTabs' => $labels, 'requestCounts' => ['custom-7' => 0],
            'requestTypeFilter' => 'custom-7', 'requests' => [],
        ]);
        self::assertStringContainsString('client/requests?type=custom-7', $html);
        self::assertStringContainsString('Printer &amp; scanner <span>0</span>', $html);
        unset($labels['all']);
        $html = view('staff/triads_requests', [
            'serviceLabels' => $labels, 'serviceGroups' => RequestTabs::group([], $labels),
        ]);
        self::assertStringContainsString('data-triads-tab="triads-panel-custom-7"', $html);
        self::assertStringContainsString('id="triads-custom-7-table"', $html);
        self::assertStringContainsString('id="triads-bulk-custom-7"', $html);
    }

    public function testArchivedServiceCannotBeSubmittedFromAnOldPage(): void
    {
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer setup']);
        $types->delete($id);
        $this->withHeaders([csrf_header() => csrf_hash()])->post('repair-request', ['form_type' => 'custom-' . $id])
            ->assertRedirectTo(site_url('id'));
    }

    public function testDirectorCannotArchiveBuiltInForm(): void
    {
        $this->signIn('ict_director');
        db_connect()->table('request_types')->insert(['form_key' => 'repair', 'label' => 'Service']);
        $this->expectException(PageNotFoundException::class);
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types/1/delete');
    }

    public function testStaffCannotRestoreOrChangeTheCatalog(): void
    {
        $this->signIn('ict');
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer setup']);
        $types->delete($id);
        $this->withHeaders([csrf_header() => csrf_hash()])->post("staff/recycle-bin/request-types/{$id}/restore")->assertRedirect();
        self::assertNull($types->find($id));
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types', ['label' => 'New type'])->assertRedirect();
        self::assertSame(0, $types->countAllResults());
    }

    public static function recordQueues(): array
    {
        return [
            ['repairs', 'repair_requests', 'request_no', 'repairs'],
            ['accounts', 'institutional_email_requests', 'request_no', 'accounts/institutional-email'],
            ['resets', 'reset_requests', 'ref_no', 'resets'],
            ['links', 'registration_links', 'school_year', 'links'],
            ['individuals', 'accounts', 'email', 'accounts/individual'],
            ['batches', 'account_batches', 'section', 'accounts'],
        ];
    }

    #[DataProvider('recordQueues')]
    public function testDeleteMovesRecordToItsBinAndRestorePreservesState(string $queue, string $table, string $field, string $path): void
    {
        $this->signIn('ict_director');
        $db = db_connect();
        $db->query('CREATE TABLE ' . $db->prefixTable($table) . " (id INTEGER PRIMARY KEY, {$field} TEXT,
            account_batch_id INTEGER, status TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT)");
        $db->table($table)->insert([$field => 'Example', 'status' => 'submitted']);
        $this->withHeaders([csrf_header() => csrf_hash()])->post("staff/{$path}/1/delete")->assertRedirect();
        self::assertNotNull($db->table($table)->get()->getRowArray()['deleted_at']);
        $bin = new RecycleBin();
        self::assertSame('Example', $bin->page($queue, 1)['rows'][0]['record_label']);
        self::assertTrue($bin->restore($queue, 1));
        $record = $db->table($table)->get()->getRowArray();
        self::assertNull($record['deleted_at']);
        self::assertSame('submitted', $record['status']);
        self::assertSame([], $bin->page($queue, 1)['rows']);
    }

    public function testActiveReplacementPreventsRestoringAnotherAcrossBothBins(): void
    {
        $table = db_connect()->table('id_requests');
        $table->insert(['type' => 'replacement', 'status' => 'paid', 'deleted_at' => '2026-12-01']);
        $table->insert(['type' => 'replacement', 'status' => 'submitted']);
        $bin = new RecycleBin();
        foreach (['ids', 'replacements'] as $queue) {
            try {
                $bin->restore($queue, 1);
                self::fail('A second active replacement was restored.');
            } catch (DomainException $exception) {
                self::assertStringContainsString('active replacement', $exception->getMessage());
            }
            self::assertCount(1, $bin->page($queue, 1)['rows']);
        }
    }

    public function testStaffCannotReadBin(): void
    {
        $this->signIn('ict');
        $this->get('staff/recycle-bin/repairs')->assertRedirect();
    }

    public function testDirectorCanSaveChoice(): void
    {
        $this->signIn('ict_director');
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types', ['label' => 'Printer setup'])
            ->assertRedirectTo(site_url('staff/request-types'));
        self::assertSame('Printer setup', (new RequestTypeModel())->customLabel('custom-1'));
    }

    public function testDirectorCanReadArchivedChoices(): void
    {
        $this->signIn('ict_director');
        $types = new RequestTypeModel();
        $types->delete($types->insert(['label' => 'Printer setup']));
        $result = $this->get('staff/recycle-bin/request-types');
        $result->assertOK();
        $data = json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Printer setup', $data['rows'][0]['record_label']);
    }

    public function testDirectorCanRestoreChoice(): void
    {
        $this->signIn('ict_director');
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer setup']);
        $types->delete($id);
        $this->withHeaders([csrf_header() => csrf_hash()])->post("staff/recycle-bin/request-types/{$id}/restore")
            ->assertRedirectTo(site_url('staff/request-types'));
        self::assertSame('Printer setup', $types->customLabel('custom-' . $id));
    }

    public function testCustomChoiceFollowsRenameArchiveAndRestore(): void
    {
        db_connect()->table('request_types')->insert(['form_key' => 'repair', 'label' => 'Service']);
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'WiFi']);
        $key = 'custom-' . $id;
        self::assertSame('WiFi', $types->choices()[$key]);
        self::assertNull($types->customLabel('custom-1'));
        self::assertNull($types->customLabel('custom-2x'));
        $types->update($id, ['label' => 'WiFi access']);
        self::assertSame('WiFi access', $types->customLabel($key));
        $types->delete($id);
        self::assertNull($types->customLabel($key));
        self::assertArrayNotHasKey($key, $types->choices());
        $bin = new RecycleBin();
        self::assertSame('WiFi access', $bin->page('request-types', 1)['rows'][0]['record_label']);
        self::assertTrue($bin->restore('request-types', $id));
        self::assertFalse($bin->restore('request-types', $id));
        self::assertSame('WiFi access', $types->choices()[$key]);
    }

    private function createIdAssignmentTable(): void
    {
        $db = db_connect();
        $db->query('CREATE TABLE ' . $db->prefixTable('task_assignments') . ' (
            request_id INTEGER, request_type TEXT, assignment_stage TEXT, assigned_to_user_id INTEGER,
            assigned_by_user_id INTEGER, assignment_notes TEXT, deleted_at TEXT)');
    }

    public function testSingleAndBulkIdDeletionCanBeUndone(): void
    {
        $this->createIdAssignmentTable();
        $this->signIn('ict_director');
        $table = db_connect()->table('id_requests');
        foreach (['new', 'replacement'] as $type) {
            $table->insert(['type' => $type, 'reference_no' => $type, 'status' => 'verified']);
        }
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/replacements/2/delete')->assertRedirect();
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/bulk-requests/apply', [
            'request_type' => 'id_request', 'action' => 'archive', 'request_ids' => ['1'],
        ])->assertRedirect();
        $bin = new RecycleBin();
        self::assertCount(2, $bin->page('ids', 1)['rows']);
        self::assertCount(1, $bin->page('replacements', 1)['rows']);
        self::assertTrue($bin->restore('ids', 1));
        self::assertTrue($bin->restore('replacements', 2));
        self::assertSame(2, $table->where('deleted_at', null)->where('status', 'verified')->countAllResults());
    }

    public function testReplacementDeleteCannotArchiveNewId(): void
    {
        $this->signIn('ict_director');
        db_connect()->table('id_requests')->insert(['type' => 'new', 'reference_no' => 'Sample']);
        $this->expectException(PageNotFoundException::class);
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/replacements/1/delete');
    }

    public function testArchiveHonorsCampusScope(): void
    {
        $this->createIdAssignmentTable();
        $db = db_connect();
        $db->query('CREATE TABLE ' . $db->prefixTable('students') . ' (id INTEGER PRIMARY KEY, campus_id INTEGER)');
        $db->table('students')->insert(['id' => 1, 'campus_id' => 3]);
        $db->table('id_requests')->insert(['type' => 'new', 'reference_no' => 'Sample']);
        $model = new \App\Models\IdRequestModel();
        self::assertFalse($model->archiveAccessible(1, 2, 'new'));
        self::assertTrue($model->archiveAccessible(1, 3, 'new'));
        self::assertNull($model->find(1));
        self::assertSame('Sample', $model->onlyDeleted()->find(1)['reference_no']);
    }

    public function testSuperstaffCannotBulkArchiveRepairs(): void
    {
        $this->signIn('superstaff');
        $response = $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/bulk-requests/apply', [
            'request_type' => 'repair', 'action' => 'archive', 'request_ids' => ['1'],
        ]);
        $response->assertSessionHas('error', 'You do not have permission to archive these requests.');
    }

    public function testRenameAndArchiveUpdatePublicChoices(): void
    {
        $this->signIn('ict_director');
        $types = new RequestTypeModel();
        $id = $types->insert(['label' => 'Printer setup']);
        $this->withHeaders([csrf_header() => csrf_hash()])->post("staff/request-types/{$id}/edit", [
            'label' => 'Printer installation',
        ])->assertRedirectTo(site_url('staff/request-types'));
        self::assertSame('Printer installation', $types->choices()['custom-' . $id]);
        $this->withHeaders([csrf_header() => csrf_hash()])->post("staff/request-types/{$id}/delete")->assertRedirect();
        self::assertArrayNotHasKey('custom-' . $id, $types->choices());
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/request-types', [
            'label' => 'Printer installation',
        ])->assertSessionHas('error');
        self::assertSame(1, $types->withDeleted()->countAllResults());
    }

    public function testReplacementScopeAndStatusArePreserved(): void
    {
        $table = db_connect()->table('id_requests');
        foreach (['new', 'replacement'] as $type) {
            $table->insert(['type' => $type, 'reference_no' => $type, 'status' => 'paid', 'deleted_at' => '2026-12-01']);
        }
        $bin = new RecycleBin();
        self::assertCount(1, $bin->page('replacements', 1)['rows']);
        self::assertFalse($bin->restore('replacements', 1));
        self::assertTrue($bin->restore('replacements', 2));
        self::assertSame('paid', $table->where('deleted_at', null)->get()->getRowArray()['status']);
        self::assertSame([], $bin->page('replacements', 1)['rows']);
    }

    public function testBinPaginationIsStableWhenRecordsAreArchivedTogether(): void
    {
        $rows = [];
        for ($i = 1; $i <= 21; $i++) {
            $rows[] = ['label' => 'Service ' . $i, 'deleted_at' => '2026-12-01'];
        }
        db_connect()->table('request_types')->insertBatch($rows);
        $bin = new RecycleBin();
        $first = $bin->page('request-types', 1);
        $last = $bin->page('request-types', 2);
        self::assertTrue($first['more']);
        self::assertCount(20, $first['rows']);
        self::assertSame('Service 21', $first['rows'][0]['record_label']);
        self::assertFalse($last['more']);
        self::assertSame(['Service 1'], array_column($last['rows'], 'record_label'));
    }

    public function testUnknownQueueIsRejected(): void
    {
        $this->expectException(PageNotFoundException::class);
        (new RecycleBin())->page('users', 1);
    }
}
