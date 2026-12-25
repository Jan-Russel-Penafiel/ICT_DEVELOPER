<?php

declare(strict_types=1);

use App\Models\RegistrationLinkModel;
use App\Services\CompletedIdImport;
use App\Services\GoogleFormLink;
use App\Services\GoogleFormsMonitor;
use App\Services\GoogleIdAccess;
use App\Services\IdManagementService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Google\Auth\FetchAuthTokenInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;

final class RegistrationFormsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const URL = 'https://docs.google.com/forms/d/e/public-123/viewform?usp=sharing';
    private const ROW = '001-23,Jan,Reyes,,BSIT,1,A,09123456789,,Jan Reyes,2024-06-01 08:30:00';
    private array $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = config('Settings')->handlers;
        config('Settings')->handlers = ['array'];
        foreach (['settings', 'auth', 'rbac', 'response', 'renderer'] as $service) {
            \Config\Services::resetSingle($service);
        }
        setting('Auth.recordActiveDate', false);
        $db = db_connect('tests');
        $db->resetTransStatus();
        $fields = 'id INTEGER PRIMARY KEY, created_at TEXT, updated_at TEXT, deleted_at TEXT';
        foreach ([
            'campuses' => 'code TEXT, name TEXT',
            'registration_links' => 'campus_id INTEGER, token TEXT, school_year TEXT, opens_at TEXT, closes_at TEXT,
                release_date TEXT, is_active INTEGER DEFAULT 1, created_by INTEGER, google_form_url TEXT, google_form_id TEXT,
                form_response_count INTEGER, form_latest_at TEXT, form_checked_at TEXT',
            'students' => 'campus_id INTEGER, student_no TEXT, first_name TEXT, last_name TEXT, middle_name TEXT,
                program_strand TEXT, year_level TEXT, section TEXT, contact_no TEXT, email TEXT, photo_path TEXT, signature_path TEXT, consent_at TEXT, UNIQUE(student_no,campus_id)',
            'id_requests' => 'student_id INTEGER, registration_link_id INTEGER, reference_no TEXT, type TEXT, status TEXT, released_at TEXT, received_by TEXT, or_number TEXT',
            'users' => 'username TEXT, full_name TEXT',
            'auth_groups_users' => 'user_id INTEGER, "group" TEXT',
            'task_assignments' => 'request_id INTEGER, request_type TEXT, assignment_stage TEXT, assigned_to_user_id INTEGER,
                assigned_by_user_id INTEGER, assignment_notes TEXT, assigned_at TEXT',
            'status_logs' => 'entity_type TEXT, entity_id INTEGER, from_status TEXT, to_status TEXT, user_id INTEGER',
            'activity_logs' => 'user_id INTEGER, action TEXT, module TEXT, record_id INTEGER, description TEXT, ip_address TEXT, user_agent TEXT',
            'request_types' => 'label TEXT, form_key TEXT, form_fields TEXT',
            'staff_profiles' => 'campus_id INTEGER, user_id INTEGER, supervisor_user_id INTEGER',
        ] as $table => $columns) {
            $db->query('CREATE TABLE ' . $db->prefixTable($table) . " ($fields, $columns)");
        }
        require_once APPPATH . 'Database/Migrations/2027-02-21-000001_CreateCompletedIdRecords.php';
        (new \App\Database\Migrations\CreateCompletedIdRecords())->up();
        require_once APPPATH . 'Database/Migrations/2027-02-22-000001_CreateGoogleIdConnections.php';
        (new \App\Database\Migrations\CreateGoogleIdConnections())->up();
        require_once APPPATH . 'Database/Migrations/2027-02-23-000001_CreateIdSheetStatuses.php';
        (new \App\Database\Migrations\CreateIdSheetStatuses())->up();
        $db->table('users')->insert(['id' => 5, 'username' => 'form-test']);
        $db->table('campuses')->insert(['id' => 2, 'code' => 'MAIN', 'name' => 'Main']);
        (new IdManagementService())->createLink([
            'campus_id' => 2, 'school_year' => '2024', 'opens_at' => '2024-01-01T09:00',
            'closes_at' => '2099-01-01T09:00', 'release_date' => '2024-05-01',
            'google_form_url' => self::URL, 'google_form_id' => 'editor_id_test',
        ], 5);
    }

    protected function tearDown(): void
    {
        $db = db_connect('tests');
        foreach (['id_sheet_statuses', 'google_id_connections', 'completed_id_records', 'campuses', 'registration_links', 'students', 'id_requests', 'task_assignments',
            'status_logs', 'activity_logs', 'request_types', 'staff_profiles', 'users', 'auth_groups_users'] as $table) {
            $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable($table));
        }
        $db->resetTransStatus();
        config('Settings')->handlers = $this->settings;
        foreach (['settings', 'auth', 'rbac', 'response'] as $service) {
            \Config\Services::resetSingle($service);
        }
        parent::tearDown();
    }

    private function signIn(string $role): void
    {
        $user = new \CodeIgniter\Shield\Entities\User(['id' => 5, 'username' => 'form-test', 'active' => true]);
        $user->email = 'form-test@sksu.edu.ph';
        $user->setGroupsCache([$role]);
        $user->setPermissionsCache([]);
        $session = auth('session')->getAuthenticator();
        $session->startLogin($user);
        $session->completeLogin($user);
    }

    public function testPublicRegistrationRespectsWindowAndInternalFallback(): void
    {
        $links = new RegistrationLinkModel();
        $token = $links->find(1)['token'];
        self::assertCount(1, $links->activeForLandingPage());
        self::assertNull($links->findOpenByToken($token));
        $page = $this->get('register/' . $token);
        $page->assertOK();
        self::assertStringContainsString('embedded=true', html_entity_decode($page->getBody()));
        self::assertStringNotContainsString('editor_id_test', $page->getBody());
        $links->update(1, ['is_active' => 0]);
        self::assertSame([], $links->activeForLandingPage());
        $this->get('register/' . $token)->assertSee('Registration unavailable');
        $links->update(1, ['is_active' => 1, 'google_form_url' => null, 'google_form_id' => null]);
        self::assertNotNull($links->findOpenByToken($token));
        $this->get('register/' . $token)->assertSee('Start registration');
    }

    public function testSubmitRequestOpensGoogleResponderInNewTabAndKeepsPortalFallback(): void
    {
        foreach (['id', 'repair', 'institutional-email', 'replacement', 'reset'] as $key) {
            db_connect()->table('request_types')->insert(['form_key' => $key, 'label' => $key]);
        }
        $link = (new RegistrationLinkModel())->find(1);
        $page = $this->get('id?request=id');
        $page->assertSee('Open Google Form');
        self::assertStringContainsString('href="' . self::URL . '" target="_blank" rel="noopener noreferrer"', html_entity_decode($page->getBody()));
        self::assertStringNotContainsString('google-registration', $page->getBody());
        self::assertStringNotContainsString('register/' . $link['token'], $page->getBody());
        $links = new RegistrationLinkModel();
        $links->update(1, ['google_form_url' => null, 'google_form_id' => null]);
        self::assertStringContainsString('register/' . $link['token'], $this->get('id?request=id')->getBody());
        $links->update(1, ['google_form_url' => 'https://forms.gle.invalid.example/test']);
        self::assertStringNotContainsString('forms.gle.invalid.example', $this->get('id?request=id')->getBody());
        $links->update(1, ['google_form_url' => self::URL, 'is_active' => 0]);
        $this->get('id?request=id')->assertSee('No registration links are open');
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['ict_director', '1Test_abc-123456789'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['superstaff', ' https://docs.google.com/forms/u/0/d/1Test_abc-123456789/edit?usp=sharing#responses '])]
    public function testCreateRegistrationLinkWithMonitoring(string $role, string $editor): void
    {
        $this->signIn($role);
        $responder = 'https://forms.gle/abcDEF123456';
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/links', [
            'campus_id' => '2', 'school_year' => '2026 - 2027', 'opens_at' => '2026-01-01T08:00',
            'closes_at' => '2027-02-01T16:00', 'release_date' => '2026-01-02',
            'google_form_url' => $responder, 'google_form_id' => $editor,
        ])->assertRedirectTo(site_url('staff/links'));
        $saved = (new RegistrationLinkModel())->where('google_form_url', $responder)->first();
        self::assertNotNull($saved);
        self::assertSame('1Test_abc-123456789', $saved['google_form_id']);
        self::assertSame(5, (int) $saved['created_by']);
        self::assertSame('Registration link created.', session('success'));
    }

    public function testInvalidMonitoringUrlReopensCreateWithoutSaving(): void
    {
        $this->signIn('ict_director');
        $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/links', [
            'campus_id' => '2', 'school_year' => '2026 - 2027', 'opens_at' => '2026-01-01T08:00',
            'closes_at' => '2027-02-01T16:00', 'release_date' => '2026-01-02',
            'google_form_url' => self::URL, 'google_form_id' => 'https://docs.google.com.invalid/forms/d/1Test_abc-123456789/edit',
        ])->assertRedirect();
        self::assertSame('create-link', session('open_modal'));
        self::assertSame(1, (new RegistrationLinkModel())->countAllResults());
        $page = $this->withSession()->get('staff/links')->response()->getBody();
        $dom = new DOMDocument();
        $dom->loadHTML($page, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);
        self::assertSame('2026 - 2027', $xpath->evaluate('string(//dialog[@id="create-link"]//input[@name="school_year"]/@value)'));
        self::assertSame('2026-01-01T08:00', $xpath->evaluate('string(//dialog[@id="create-link"]//input[@name="opens_at"]/@value)'));
        self::assertSame(1, $xpath->query('//dialog[@id="create-link"]//*[@role="alert"]')->length);
    }

    public function testOnlyGoogleResponderUrlsAreAllowed(): void
    {
        self::assertTrue(GoogleFormLink::isResponderUrl('https://forms.gle/abcd1234'));
        self::assertTrue(GoogleFormLink::isResponderUrl(self::URL));
        foreach (['https://forms.gle.invalid/test', 'https://forms.gle@invalid.test/example',
            'http://forms.gle/test', 'https://docs.google.com/forms/d/abcdef/edit', 'javascript:alert(1)'] as $url) {
            self::assertFalse(GoogleFormLink::isResponderUrl($url));
        }
        $this->expectException(RuntimeException::class);
        GoogleFormLink::fields(['google_form_id' => 'editor_id_test']);
    }

    private function monitor(MockHandler $handler): GoogleFormsMonitor
    {
        $credentials = $this->createMock(FetchAuthTokenInterface::class);
        $credentials->method('fetchAuthToken')->willReturn(['access_token' => 'test-only']);

        return new GoogleFormsMonitor(new Client(['handler' => $handler]), $credentials);
    }

    public function testMonitoringReadsAllPagesAndResetsAfterLinkChange(): void
    {
        $handler = new MockHandler([
            new Response(503),
            new Response(200, [], '{"responses":[{"lastSubmittedTime":"2024-05-01T22:00:00.123456789Z"}],"nextPageToken":"more"}'),
            new Response(200, [], '{"responses":[{"lastSubmittedTime":"2024-04-01T01:00:00Z"}]}'),
        ]);
        $this->monitor($handler)->refresh(1);
        $request = $handler->getLastRequest();
        self::assertSame('forms.googleapis.com', $request->getUri()->getHost());
        self::assertSame('/v1/forms/editor_id_test/responses', $request->getUri()->getPath());
        self::assertStringContainsString('pageToken=more', $request->getUri()->getQuery());
        self::assertStringContainsString('lastSubmittedTime', $request->getUri()->getQuery());
        $links = new RegistrationLinkModel();
        $link = $links->find(1);
        self::assertSame(2, (int) $link['form_response_count']);
        self::assertSame('2024-05-02 06:00:00', $link['form_latest_at']);
        self::assertNotEmpty($link['form_checked_at']);
        (new IdManagementService())->updateLink(1, ['google_form_url' => 'https://forms.gle/different'] + $link);
        self::assertNull($links->find(1)['form_response_count']);
    }

    public function testFailedPageKeepsLastCompleteSnapshot(): void
    {
        $links = new RegistrationLinkModel();
        $links->update(1, ['form_response_count' => 42]);
        try {
            $this->monitor(new MockHandler([
                new Response(200, [], '{"nextPageToken":"more"}'), new Response(403, [], 'private error'),
            ]))->refresh(1);
            self::fail('A failed page must abort the refresh.');
        } catch (RuntimeException $error) {
            self::assertStringNotContainsString('private error', $error->getMessage());
        }
        self::assertSame(42, (int) $links->find(1)['form_response_count']);
        $this->monitor(new MockHandler([new Response(200, [], '{}')]))->refresh(1);
        self::assertSame(0, (int) $links->find(1)['form_response_count']);
    }

    private function upload(string $rows, int $campus = 2): int
    {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, "\xEF\xBB\xBF" . implode(',', CompletedIdImport::COLUMNS) . "\r\n" . $rows);
        rewind($stream);
        try {
            return (new CompletedIdImport())->import($stream, 1, $campus, 5);
        } finally {
            fclose($stream);
        }
    }

    private const ROSTER_HEADINGS = [
        'FIRST NAME ', 'MIDDLE INITIAL', 'LASTNAME', 'ID NUMBER', 'CAMPUS', 'COURSE', 'PHOTO',
        'SIGNATURE', '', 'BIRTHDAY', 'EMAIL ADDRESS', 'CONTACT NUMBER', 'ADDRESS', 'CONTACT PERSON',
        'CONTACT NUMBER 2', 'EXTENSION', 'FULLNAME', 'QR',
    ];

    /** @return resource */
    private function workbook(array $rows)
    {
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
        $stream = tmpfile();
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->setPreCalculateFormulas(false)->save($stream);
        $book->disconnectWorksheets();
        fflush($stream);

        return $stream;
    }

    public function testPrintedRosterScopesCampusAndReportsRowsWithoutOverwriting(): void
    {
        $db = db_connect();
        $db->table('campuses')->where('id', 2)->update(['name' => 'ACCESS Campus (Main)', 'code' => 'ACCESS']);
        $db->table('campuses')->insert(['id' => 3, 'code' => 'ISULAN', 'name' => 'Isulan Campus']);
        $row = ['Jan', 'A.', 'Reyes', '00123', ' ACCESS CAMPUS ', 'BSIT', 'unused', '', '', 42500, 'a@example.org', 9123456789];
        $stream = $this->workbook([
            self::ROSTER_HEADINGS, $row, $row, array_replace($row, [4 => 'Isulan Campus']),
            array_replace($row, [2 => '', 3 => '100']), array_replace($row, [3 => '101']), array_replace($row, [0 => 'Juan', 3 => '101']),
            array_replace($row, [4 => '']), array_replace($row, [4 => 'Unknown Campus']),
        ]);
        try {
            $path = stream_get_meta_data($stream)['uri'];
            $import = new CompletedIdImport();
            $result = $import->importWorkbook($path, 1, 2, 5, '2024-06-01T08:30');
            self::assertSame(1, $result['count']);
            self::assertSame(1, $result['outside']);
            self::assertSame([3], $result['skipped']['Duplicate']);
            self::assertSame([5], $result['skipped']['Check last_name']);
            self::assertSame([6, 7], $result['skipped']['Conflicting student number']);
            self::assertSame([8], $result['skipped']['Missing campus']);
            self::assertSame([9], $result['skipped']['Unknown campus']);
            $student = $db->table('students')->get()->getRow();
            self::assertSame('00123', $student->student_no);
            self::assertSame('09123456789', $student->contact_no);
            self::assertSame('BSIT', $student->program_strand);
            self::assertSame('Not provided', $student->section);
            $release = $db->table('completed_id_records')->get()->getRow();
            self::assertSame('XLSX', $release->source);
            self::assertSame('Jan A. Reyes', $release->received_by);
            self::assertSame('2024-06-01 08:30:00', $release->released_at);
            self::assertSame(0, $import->importWorkbook($path, 1, 2, 5, '2024-06-01T08:30')['count']);
            self::assertSame(1, $db->table('status_logs')->countAllResults());
        } finally {
            fclose($stream);
        }
    }

    public function testExcelTemplateSupportsExcelDatesAndMoreThanCsvLimit(): void
    {
        $row = explode(',', self::ROW);
        $row[10] = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new DateTimeImmutable('2024-06-01 08:30:00'));
        $rows = [CompletedIdImport::COLUMNS];
        for ($i = 1; $i <= 251; ++$i) {
            $rows[] = ['ID-' . $i] + $row;
        }
        $stream = $this->workbook($rows);
        try {
            $result = (new CompletedIdImport())->importWorkbook(stream_get_meta_data($stream)['uri'], 1, 2, 5, '');
            self::assertSame(251, $result['count']);
            self::assertSame(251, db_connect()->table('completed_id_records')->where('released_at', '2024-06-01 08:30:00')->where('recorded_by', 5)->countAllResults());
            self::assertSame(0, db_connect()->table('task_assignments')->countAllResults());
            self::assertSame(0, db_connect()->table('id_requests')->countAllResults());
        } finally {
            fclose($stream);
        }
    }

    public function testXlsxRejectsWrongCampusMissingOrInvalidHandoverAndInvalidFiles(): void
    {
        $stream = $this->workbook([self::ROSTER_HEADINGS, ['Jan', '', 'Reyes', 123, 'Main', 'BSIT', '', '', '', '', '', '09123456789']]);
        try {
            $path = stream_get_meta_data($stream)['uri'];
            foreach ([[3, '2024-06-01T08:30'], [2, ''], [2, '2024-04-01T08:30'], [2, '2099-01-01T00:00'], [2, '2024-06-31T10:30'], [2, 'invalid file']] as [$campus, $time]) {
                if ($time === 'invalid file') {
                    ftruncate($stream, 0);
                }
                try {
                    (new CompletedIdImport())->importWorkbook($path, 1, $campus, 5, $time);
                    self::fail('Invalid upload accepted.');
                } catch (DomainException) {
                    self::assertSame(0, db_connect()->table('students')->countAllResults());
                }
            }
        } finally {
            fclose($stream);
        }
    }

    public function testCompletedRecordsAreHistoryOnlyAndCannotBeReimported(): void
    {
        self::assertSame(1, $this->upload(self::ROW));
        $db = db_connect();
        self::assertSame('001-23', $db->table('students')->get()->getRow()->student_no);
        $request = $db->table('completed_id_records')->get()->getRow();
        self::assertSame('CSV', $request->source);
        self::assertSame(5, (int) $request->recorded_by);
        self::assertSame('Jan Reyes', $request->received_by);
        self::assertSame('2024-06-01 08:30:00', $request->released_at);
        self::assertSame(0, $db->table('task_assignments')->countAllResults());
        self::assertSame(0, $db->table('id_requests')->countAllResults());
        self::assertSame(1, $db->table('status_logs')->where('to_status', 'released')->where('entity_type', 'completed_id')->countAllResults());
        $history = new \App\Models\CompletedIdRecordModel();
        self::assertSame([], $history->forUser(6, null));
        self::assertSame(0, $history->countForUser(5, 3));
        self::assertSame(1, $history->countForUser(5, 2));
        $this->expectException(DomainException::class);
        $this->upload(self::ROW);
    }

    public static function invalidRows(): iterable
    {
        yield 'empty' => [''];
        yield 'incomplete' => [self::ROW . "\nonly,three,fields"];
        yield 'duplicate' => [self::ROW . "\n" . self::ROW];
        yield 'early' => [str_replace('2024-06', '2024-04', self::ROW)];
        yield 'future' => [str_replace('2024-', '2099-', self::ROW)];
        yield 'bad phone' => [str_replace('09123456789', 'bad', self::ROW)];
        yield 'wrong campus' => [self::ROW, 3];
    }

    #[DataProvider('invalidRows')]
    public function testInvalidFileLeavesNoRecords(string $rows, int $campus = 2): void
    {
        try {
            $this->upload($rows, $campus);
            self::fail('Invalid CSV accepted.');
        } catch (DomainException) {
            self::assertSame(0, db_connect()->table('students')->countAllResults());
        }
    }

    public function testDatabaseErrorRollsBackEntireFile(): void
    {
        $db = db_connect();
        $db->query('CREATE TRIGGER fail_log BEFORE INSERT ON ' . $db->prefixTable('status_logs')
            . " WHEN NEW.entity_id = 2 BEGIN SELECT RAISE(ABORT, 'test error'); END");
        try {
            $this->upload(self::ROW . "\n" . str_replace('001-23', '002-23', self::ROW));
            self::fail('Database failure was ignored.');
        } catch (RuntimeException) {
            foreach (['students', 'completed_id_records', 'id_requests', 'task_assignments', 'status_logs'] as $table) {
                self::assertSame(0, $db->table($table)->countAllResults());
            }
        }
    }

    public function testIdStaffCanAccessModalAndTemplate(): void
    {
        $this->signIn('id_staff');
        auth()->user()->full_name = 'Jamie A. Cruz & Co.';
        db_connect()->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $this->upload(self::ROW);
        db_connect()->table('id_requests')->insert([
            'student_id' => 1, 'type' => 'replacement', 'status' => 'released', 'reference_no' => 'LOST-TEST',
        ]);
        db_connect()->table('task_assignments')->insert([
            'request_id' => 1, 'request_type' => 'replacement', 'assignment_stage' => 'staff',
            'assigned_to_user_id' => 5, 'assigned_by_user_id' => 5, 'assigned_at' => '2024-06-01 08:30:00',
        ]);
        $completed = $this->get('staff/my-task?type=completed');
        $completed->assertSee('ID Tasks (1)');
        $completed->assertSee('My ID Tasks Report');
        $completed->assertSee('Import completed IDs');
        $completed->assertSee('Download CSV template');
        $completed->assertSee('printedID.xlsx');
        self::assertStringContainsString('name="roster_released_at"', $completed->response()->getBody());
        $completed->assertSee('Reyes, Jan');
        $completed->assertSee('Released');
        $completed->assertSee('LOST-TEST');
        $html = $completed->response()->getBody();
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        self::assertSame(2, $xpath->query('//div[@class="print-header"]/p[. = "Printed by Jamie A. Cruz & Co."]')->length);
        self::assertSame(1, $xpath->query('//table[@id="my-tasks-table"]/tbody/tr[@data-id-task][contains(., "Completed ID")]')->length);
        self::assertSame(1, $xpath->query('//table[@id="my-tasks-table"]/tbody/tr[@data-id-task]//button[@data-modal-open="id-task-details"]')->length);
        self::assertSame(2, $xpath->query('//button[contains(@data-id-details,"my-task/id-details/import/1")]')->length);
        self::assertSame(1, $xpath->query('//dialog[@id="id-task-details"]')->length);
        self::assertSame(1, $xpath->query('//tr[@data-request-type="completed_task"]//a[contains(@href,"highlight=import-1&highlight_type=completed_id")]')->length);
        self::assertSame(1, $xpath->query('//tr[@data-request-type="completed_id"]//a[contains(@href,"highlight=import-1&highlight_type=completed_task")]')->length);
        self::assertSame(1, $xpath->query('//a[contains(@href,"staff/replacements?highlight=1")][.="LOST-TEST"]')->length);
        self::assertSame(1, $xpath->query('//table[@id="my-tasks-table"]/tbody/tr[not(@data-id-task)][contains(., "LOST-TEST")]')->length);
        self::assertSame(0, $xpath->query('//table[@id="completed-ids-table"]//tr[@data-id-task]')->length);
        $actions = $xpath->query(
            '//div[contains(@class, "task-report-actions")][button[@data-modal-open="completed-id-tasks"]]'
            . '[.//select[@id="completed-filter"]][.//button[@id="print-completed-tasks"]]'
        );
        self::assertSame(1, $actions->length);
        self::assertSame(1, substr_count($html, 'data-modal-open="completed-id-import"'));
        self::assertSame(1, preg_match('~<dialog id="completed-id-tasks".*?</dialog>~s', $html, $match));
        self::assertStringContainsString('data-modal-open="completed-id-import"', $match[0]);
        self::assertStringContainsString('id="id-print-completed-tasks"', $match[0]);
        self::assertStringContainsString('id="id-week-picker"', $match[0]);
        self::assertStringContainsString('id="id-month-picker"', $match[0]);
        self::assertStringContainsString('data-date="2024-06-01" data-week="2024-W22"', $match[0]);
        self::assertSame(1, substr_count($html, 'id="print-completed-tasks"'));
        self::assertStringContainsString('Reyes, Jan', $match[0]);
        self::assertStringNotContainsString('LOST-TEST', $match[0]);
        self::assertMatchesRegularExpression('~class="full checkbox-label">\s*<input type="checkbox" name="consent" value="1" required>~', $html);
        $this->get('staff/my-task?type=id_request')->assertDontSee('Import completed IDs');
        $details = $this->get('staff/my-task/id-details/import/1');
        $details->assertOK();
        $data = json_decode($details->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('BSIT', $data['sections']['Student information']['Course / strand']);
        self::assertSame('Jan Reyes', $data['sections']['ID and release information']['Received by']);
        self::assertSame('09123456789', $data['sections']['Contact information']['Contact number']);
        $this->get('staff/my-task/id-details/request/1')->assertOK();
        db_connect()->table('users')->insert(['id' => 6, 'username' => 'other-importer']);
        db_connect()->table('completed_id_records')->where('id', 1)->update(['recorded_by' => 6]);
        $this->get('staff/my-task/id-details/import/1')->assertStatus(404);
        self::assertSame(implode(',', CompletedIdImport::COLUMNS), trim($this->get('staff/my-task/completed-ids/template')->response()->getBody()));
    }

    public function testLegacyImportIsCompletedOnlyAndRegularIdKeepsItsAssignment(): void
    {
        $this->signIn('id_staff');
        $db = db_connect();
        $db->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $this->upload(self::ROW);
        $ref = $db->table('completed_id_records')->get()->getRow()->reference_no;
        foreach (['ID-LEGACY' => 'Imported completed ID from CSV', 'ID-NORMAL' => 'Assigned normally'] as $reference => $note) {
            $db->table('id_requests')->insert([
                'student_id' => 1, 'reference_no' => $reference, 'type' => 'new',
                'status' => 'released', 'released_at' => '2024-06-01 08:30:00',
            ]);
            $db->table('task_assignments')->insert([
                'request_id' => $db->insertID(), 'request_type' => 'id_request', 'assignment_stage' => 'staff',
                'assigned_to_user_id' => 5, 'assigned_by_user_id' => 5, 'assignment_notes' => $note,
                'assigned_at' => '2024-06-01 08:30:00',
            ]);
        }
        foreach (['staff/my-task', 'staff/my-task?type=id_request'] as $url) {
            $page = $this->get($url);
            $page->assertSee('ID-NORMAL');
            $page->assertDontSee('ID-LEGACY');
            $page->assertDontSee($ref);
        }
        $completed = $this->get('staff/my-task?type=completed');
        $completed->assertSee('ID Tasks (3)');
        $completed->assertSee('ID-LEGACY');
        $completed->assertSee('ID-NORMAL');
        self::assertStringContainsString('highlight=legacy-1&amp;highlight_type=completed_id', $completed->response()->getBody());
        self::assertStringContainsString('staff/ids?highlight=2&amp;view=queue', $completed->response()->getBody());
        $completed->assertSee($ref);
        $monitored = (new \App\Models\TaskAssignmentModel())->withoutImportedReleases()->findAll();
        self::assertSame([2], array_map('intval', array_column($monitored, 'request_id')));
        $model = new \App\Models\IdRequestModel();
        self::assertFalse($model->archiveAccessible(1, 2, 'new'));
        self::assertTrue($model->archiveAccessible(2, 2, 'new'));
    }

    public function testEmptyCompletedIdsDialogIsAvailableBeforeFirstImport(): void
    {
        $this->signIn('ict');
        $page = $this->get('staff/my-task?type=completed');
        $page->assertSee('ID Tasks (0)');
        self::assertSame(2, substr_count($page->response()->getBody(), 'Printed by form-test'));
        self::assertMatchesRegularExpression('~id="id-print-completed-tasks"[^>]*disabled~', $page->response()->getBody());
        $page->assertSee('No completed ID tasks yet.');
        $page->assertSee('Import completed IDs');
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['csv'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['xlsx'])]
    public function testUploadControllerRequiresConsentAndAcceptsAValidFile(string $format): void
    {
        $this->signIn('id_staff');
        db_connect()->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $handle = $format === 'csv' ? tmpfile() : $this->workbook([
            self::ROSTER_HEADINGS, ['Jan', '', 'Reyes', '00123', 'Main Campus', 'BSIT', '', '', '', '', '', '09123456789'],
            ['Missing', '', '', 1234, 'Main Campus', 'BSIT'],
        ]);
        try {
            if ($format === 'csv') {
                fwrite($handle, implode(',', CompletedIdImport::COLUMNS) . "\n" . self::ROW);
            }
            fflush($handle);
            $file = $this->getMockBuilder(\CodeIgniter\HTTP\Files\UploadedFile::class)
                ->setConstructorArgs([stream_get_meta_data($handle)['uri'], 'ids.' . $format, null, fstat($handle)['size'], UPLOAD_ERR_OK])
                ->onlyMethods(['isValid'])->getMock();
            $file->method('isValid')->willReturn(true);
            foreach (['0', '1'] as $consent) {
                $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
                $request->method('getFiles')->willReturn(['completed_ids' => $file]);
                $request->method('getPost')->willReturnCallback(static fn ($key) => match ($key) {
                    'consent' => $consent, 'roster_released_at' => '2024-06-01T08:30', default => '1',
                });
                $controller = new \App\Controllers\Staff\CompletedIdController();
                $controller->initController($request, service('response'), service('logger'));
                $response = $controller->import();
                self::assertSame($consent === '1' ? 'completed-id-tasks' : 'completed-id-import', session('open_modal'));
                self::assertStringContainsString('staff/my-task?type=completed', $response->getHeaderLine('Location'));
                self::assertSame((int) $consent, db_connect()->table('completed_id_records')->countAllResults());
                self::assertSame(0, db_connect()->table('id_requests')->countAllResults());
                self::assertSame(0, db_connect()->table('task_assignments')->countAllResults());
                if ($format === 'xlsx' && $consent === '1') {
                    self::assertSame(['Check last_name' => [3]], session('id_import_skipped'));
                    self::assertStringContainsString('Check last name', view('components/completed_id_skipped'));
                }
            }
        } finally {
            fclose($handle);
        }
    }

    public function testQueueConsentIsSeparateAndRejectsInvalidState(): void
    {
        $this->signIn('ict_director');
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $_ENV['GOOGLE_REDIRECT_URI'] = 'https://example.org/auth/google/callback';
            $start = $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/ids/google/connect');
            $start->assertRedirect();
            $url = $start->response()->getHeaderLine('Location');
            parse_str((string) parse_url($url, PHP_URL_QUERY), $params);
            self::assertSame('accounts.google.com', parse_url($url, PHP_URL_HOST));
            self::assertSame('test-client', $params['client_id']);
            self::assertSame($_ENV['GOOGLE_REDIRECT_URI'], $params['redirect_uri']);
            self::assertContains('https://www.googleapis.com/auth/spreadsheets', explode(' ', $params['scope']));
            self::assertSame('offline', $params['access_type']);
            self::assertStringContainsString('forms.body.readonly', $params['scope']);
            self::assertStringContainsString('forms.responses.readonly', $params['scope']);
            self::assertStringStartsWith('ids.', $params['state']);
            self::assertStringNotContainsString('test-only', $url);
            $this->get('auth/google/callback?state=ids.invalid&code=invalid')->assertRedirectTo(site_url('staff/ids'));
            self::assertNull(session('id_google_token'));
            self::assertNull(session('id_google_state'));
        } finally {
            $_ENV = $previous;
        }
    }

    public function testGoogleDenialConsumesStateAndShowsTesterGuidanceWithoutExchangingCode(): void
    {
        $this->signIn('ict');
        $pending = ['user' => 5, 'state' => 'ids.test', 'expires' => time() + 300];
        $this->withSession(['id_google_state' => $pending])
            ->get('auth/google/callback?state=ids.test&error=access_denied&code=ignored')
            ->assertRedirectTo(site_url('staff/ids'));
        self::assertStringContainsString('Audience > Test users', (string) session('error'));
        self::assertNull(session('id_google_token'));
        self::assertNull(session('id_google_state'));

        $this->withSession(['id_google_state' => $pending])
            ->get('auth/google/callback?state=ids.invalid&error=access_denied')
            ->assertRedirectTo(site_url('staff/ids'));
        self::assertStringContainsString('could not be matched', (string) session('error'));
        self::assertNull(session('id_google_token'));
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['ict'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['superstaff'])]
    public function testGoogleGrantIsBoundToStaffSessionAndExpires(string $role): void
    {
        $this->signIn($role);
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $handler = new MockHandler();
            $access = new \App\Services\GoogleIdAccess(new Client(['handler' => $handler]));
            parse_str((string) parse_url($access->start(5), PHP_URL_QUERY), $query);
            self::assertSame($role === 'superstaff', str_contains($query['scope'], 'forms.responses.readonly'));
            $handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'scope' => $query['scope'], 'expires_in' => 3600, 'access_token' => 'fake-token',
                'refresh_token' => 'persistent-token',
            ])));
            $access->finish(5, $query['state'], 'example-code');
            self::assertNull(session('id_google_state'));
            self::assertSame('fake-token', $access->token(5));
            self::assertTrue($access->canEdit(5));
            $linked = ['linkId' => 1, 'sheet' => '', 'tab' => 'Responses'];
            $access->rememberSource(5, $linked);
            $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
            $access->rememberSource(5, $source);
            foreach ([true, false] as $edit) {
                if (! $edit) {
                    $access->disconnect(5);
                    self::assertNull($access->token(5));
                }
                parse_str((string) parse_url($access->start(5, $edit), PHP_URL_QUERY), $grant);
                self::assertSame($edit, in_array('https://www.googleapis.com/auth/spreadsheets', explode(' ', $grant['scope']), true));
                $handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                    'scope' => $grant['scope'], 'expires_in' => 3600, 'access_token' => 'test-only',
                    'refresh_token' => 'persistent-token',
                ])));
                $access->finish(5, $grant['state'], 'test-code');
                self::assertSame($edit, $access->canEdit(5));
                self::assertSame($source, session('id_sheet_source'));
                self::assertSame([$source, $linked], $access->savedSources(5, [['id' => 1]]));
            }
            self::assertNull($access->token(6));
            $handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'expires_in' => 3600, 'access_token' => 'resumed-token',
            ])));
            self::assertSame('resumed-token', $access->token(5));
            $access->disconnect(5);
            self::assertNull($access->token(5));
            session()->set('id_google_token', ['user' => 5, 'token' => 'expired', 'expires' => time() - 1]);
            self::assertNull($access->token(5));
        } finally {
            $_ENV = $previous;
        }
    }

    public static function queueRoles(): iterable
    {
        foreach (\Config\AuthGroups::REQUEST_QUEUE_VIEW_GROUPS as $role) {
            yield $role => [$role];
        }
    }

    #[DataProvider('queueRoles')]
    public function testGoogleIdConnectionResumesAfterSignOutUntilExplicitDisconnect(string $role): void
    {
        $this->signIn($role);
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $handler = new MockHandler();
            $access = new \App\Services\GoogleIdAccess(new Client(['handler' => $handler]));
            $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
            parse_str((string) parse_url($access->start(5), PHP_URL_QUERY), $grant);
            self::assertSame('offline', $grant['access_type']);
            self::assertContains('https://www.googleapis.com/auth/spreadsheets', explode(' ', $grant['scope']));
            $handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'scope' => $grant['scope'], 'expires_in' => 3600, 'access_token' => 'initial-token',
                'refresh_token' => 'persistent-token',
            ])));
            $access->finish(5, $grant['state'], 'test-code');
            $access->rememberSource(5, $source);
            $saved = db_connect()->table('google_id_connections')->where('user_id', 5)->get()->getRowArray();
            self::assertNotSame('persistent-token', $saved['refresh_token']);
            $selectedSource = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Alternate'];
            $access->rememberSource(5, $selectedSource);

            session()->remove(['id_google_token', 'id_sheet_source', 'id_sheet_source_user', 'id_sheet_preview', 'id_sheet_tabs']);
            $handler->append(new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'expires_in' => 3600, 'access_token' => 'resumed-token', 'refresh_token' => 'rotated-grant',
            ])));
            self::assertSame('resumed-token', $access->token(5));
            self::assertSame($selectedSource, session('id_sheet_source'));
            self::assertTrue($access->canEdit(5));
            $rotated = db_connect()->table('google_id_connections')->where('user_id', 5)->get()->getRowArray();
            self::assertNotSame($saved['refresh_token'], $rotated['refresh_token']);
            self::assertNotSame('rotated-grant', $rotated['refresh_token']);
            $access->clearAccessToken();
            $handler->append(new Response(200, [], '{"expires_in":3600,"access_token":"next-session"}'));
            self::assertSame('next-session', $access->token(5));
            parse_str((string) $handler->getLastRequest()->getBody(), $refresh);
            self::assertSame('rotated-grant', $refresh['refresh_token']);
            self::assertTrue($access->canEdit(5));

            $otherSession = session('id_google_token');
            $this->withHeaders([csrf_header() => csrf_hash()])->post('staff/ids/google/disconnect')
                ->assertRedirectTo(site_url('staff/ids'));
            self::assertNull($access->token(5));
            $disconnected = db_connect()->table('google_id_connections')->where('user_id', 5)->get()->getRowArray();
            self::assertSame('', $disconnected['refresh_token']);
            self::assertSame(0, (int) $disconnected['can_edit']);
            self::assertSame($selectedSource, json_decode($disconnected['source'], true));
            session()->set('id_google_token', $otherSession);
            self::assertNull($access->token(5));
            self::assertNull(session('id_sheet_source'));

            session()->remove(['id_sheet_resume', 'id_sheet_source_user']);
            parse_str((string) parse_url($access->start(5), PHP_URL_QUERY), $grant);
            $handler->append(new Response(200, [], json_encode([
                'scope' => $grant['scope'], 'expires_in' => 3600, 'access_token' => 'new-token',
                'refresh_token' => 'new-grant',
            ])));
            $access->finish(5, $grant['state'], 'test-code');
            self::assertSame($selectedSource, session('id_sheet_source'));
        } finally {
            $_ENV = $previous;
        }
    }

    public function testCanceledEditingRequestAndDisconnectKeepAccountsSeparate(): void
    {
        $this->signIn('ict');
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
            $this->mockSheetSession($source);
            $other = ['linkId' => 1, 'sheet' => 'another_sheet_456', 'tab' => 'Other'];
            $db = db_connect();
            $db->table('users')->insert(['id' => 6, 'username' => 'other']);
            $db->table('google_id_connections')->insert([
                'user_id' => 6, 'refresh_token' => base64_encode(service('encrypter')->encrypt('other-grant')),
                'can_edit' => 0, 'source' => json_encode($other),
            ]);
            $handler = new MockHandler([new Response(200, [], '{"expires_in":3600,"access_token":"other-token"}')]);
            $access = new GoogleIdAccess(new Client(['handler' => $handler]));
            parse_str((string) parse_url($access->start(5), PHP_URL_QUERY), $pending);
            try {
                $access->finish(5, $pending['state'], '', 'access_denied');
                self::fail('Canceled authorization should be reported.');
            } catch (DomainException $error) {
                self::assertStringContainsString('declined', $error->getMessage());
            }
            self::assertSame('test-only', $access->token(5));
            self::assertFalse($access->canEdit(5));
            self::assertSame($source, session('id_sheet_source'));
            self::assertSame(5, session('id_sheet_edit_prompt'));
            $access->disconnect(5);
            self::assertNull(session('id_sheet_edit_prompt'));
            self::assertSame('other-token', $access->token(6));
            self::assertSame($other, session('id_sheet_source'));
            self::assertNull($access->token(5));
            self::assertNull(session('id_sheet_source'));
        } finally {
            $_ENV = $previous;
        }
    }

    public function testDisconnectWinsOverAnOutstandingGoogleUpgradeAndRefresh(): void
    {
        $this->signIn('ict');
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
            $this->mockSheetSession($source);
            $handler = new MockHandler();
            $access = new GoogleIdAccess(new Client(['handler' => $handler]));
            parse_str((string) parse_url($access->start(5), PHP_URL_QUERY), $pending);
            $otherSession = session('id_google_state');
            $access->disconnect(5);
            session()->set('id_google_state', $otherSession);
            try {
                $access->finish(5, $pending['state'], 'late-code');
                self::fail('An old authorization must not restore a disconnected account.');
            } catch (DomainException $error) {
                self::assertStringContainsString('another session', $error->getMessage());
            }
            self::assertNull($access->token(5));
            self::assertNull($handler->getLastRequest());

            $connection = db_connect()->table('google_id_connections');
            $connection->where('user_id', 5)->update([
                'refresh_token' => base64_encode(service('encrypter')->encrypt('new-grant')),
            ]);
            $handler->append(static function () use ($access) {
                $access->disconnect(5);
                return new Response(200, [], '{"expires_in":3600,"access_token":"late-token","refresh_token":"late-grant"}');
            });
            self::assertNull($access->token(5));
            self::assertNull(session('id_google_token'));
            self::assertNull(session('id_sheet_source'));
            $saved = $connection->where('user_id', 5)->get()->getRowArray();
            self::assertSame('', $saved['refresh_token']);
            self::assertSame($source, json_decode($saved['source'], true));
        } finally {
            $_ENV = $previous;
        }
    }

    private function mockSheetSession(array $source, bool $edit = false, ?string $preview = null): void
    {
        $encrypted = base64_encode(service('encrypter')->encrypt('test-refresh'));
        db_connect()->table('google_id_connections')->insert([
            'user_id' => 5, 'refresh_token' => $encrypted, 'can_edit' => (int) $edit,
            'source' => json_encode($source),
        ]);
        session()->set([
            'id_google_token' => [
                'user' => 5, 'token' => 'test-only', 'expires' => time() + 600,
                'edit' => $edit, 'connection' => hash('sha256', $encrypted),
            ],
            'id_sheet_source' => $source, 'id_sheet_source_user' => 5, 'id_sheet_preview' => $preview,
        ]);
    }

    public function testSwitchSavedSpreadsheetsWithOneReadOnlyGoogleConnection(): void
    {
        $this->signIn('id_staff');
        db_connect()->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $first = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
        $second = ['linkId' => 1, 'sheet' => 'second_sheet_123', 'tab' => "IDs '26"];
        $this->mockSheetSession($first, false, 'old-preview');
        $access = new GoogleIdAccess();
        $handler = new MockHandler();
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $page = new \App\Controllers\Staff\IdController(access: $access, sheets: $sheets);
        $page->initController(service('request'), service('response'), service('logger'));
        $open = function (string $sheet, string $tab) use ($access, $sheets): void {
            $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
            $request->method('getPost')->willReturnCallback(static fn ($key) => match ($key) {
                'registration_link_id' => '1', 'spreadsheet' => $sheet, 'worksheet' => $tab,
            });
            $controller = new \App\Controllers\Staff\IdSheetController($access, $sheets);
            $controller->initController($request, service('response'), service('logger'));
            $controller->open();
        };
        $roster = function (string $title) use ($handler): void {
            $metadata = json_decode((string) $this->tabsResponse()->getBody(), true);
            $metadata['properties']['title'] = $title;
            $handler->append(new Response(200, [], json_encode($metadata)),
                new Response(200, [], json_encode(['values' => [self::ROSTER_HEADINGS]])));
        };
        $windows = [['id' => 1]];
        $roster('Original');
        $html = $page->index();
        self::assertStringContainsString('Add another sheet', $html);
        self::assertStringNotContainsString('Create worksheet', $html);
        $open('https://docs.google.com/spreadsheets/d/second_sheet_123/edit', $second['tab']);
        self::assertSame($second, session('id_sheet_source'), (string) session('error'));
        self::assertNull(session('id_sheet_preview'));
        self::assertNull(session('id_sheet_tabs'));
        $roster('Second <private>');
        $html = $page->index();
        self::assertStringContainsString('Second &lt;private&gt;', $html);
        self::assertStringContainsString('Original', $html);
        self::assertSame('Bearer test-only', $handler->getLastRequest()->getHeaderLine('Authorization'));
        self::assertStringContainsString('/second_sheet_123/values/', $handler->getLastRequest()->getUri()->getPath());
        self::assertFalse($access->canEdit(5));
        self::assertSame([], $access->savedSources(6, $windows));
        self::assertSame([], $access->savedSources(5, [['id' => 3]]));

        $open($second['sheet'], 'Roster');
        $roster('Second');
        $page->index();
        $open($first['sheet'], $first['tab']);
        $roster('Original');
        $page->index();
        self::assertSame([$first + ['title' => 'Original'], array_replace($second, ['tab' => 'Roster', 'title' => 'Second'])],
            $access->savedSources(5, $windows));

        $open('unavailable_123', '');
        $handler->append(new Response(403));
        $page->index();
        session()->remove(['id_sheet_source', 'id_sheet_source_user']);
        self::assertSame('test-only', $access->token(5));
        self::assertSame($first, session('id_sheet_source'));
        self::assertCount(2, $access->savedSources(5, $windows));
        self::assertSame(0, db_connect()->table('students')->countAllResults());
    }

    public function testGoogleRefreshFailuresKeepTheSelectionAndLiveSyncRetries(): void
    {
        $this->signIn('ict');
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
            $this->mockSheetSession($source, true);
            session()->remove(['id_google_token', 'id_sheet_source', 'id_sheet_source_user']);
            $handler = new MockHandler([
                new \GuzzleHttp\Exception\ConnectException('Timeout', new \GuzzleHttp\Psr7\Request('POST', 'https://example.org')),
                new Response(503, [], 'unavailable'),
                new Response(400, [], '{"error":"invalid_grant"}'),
                new Response(200, [], '{"expires_in":3600,"access_token":"renewed"}'),
            ]);
            $access = new GoogleIdAccess(new Client(['handler' => \GuzzleHttp\HandlerStack::create($handler)]));
            $sync = new \App\Controllers\Staff\IdSheetController($access);
            $sync->initController(service('request'), service('response'), service('logger'));
            self::assertSame(503, $sync->sync()->getStatusCode());
            self::assertSame($source, session('id_sheet_source'));
            $page = new \App\Controllers\Staff\IdController(access: $access);
            $page->initController(service('request'), service('response'), service('logger'));
            $html = $page->index();
            self::assertStringContainsString('Disconnect Google', $html);
            self::assertStringContainsString('>Retry</a>', $html);
            self::assertStringNotContainsString('>Reconnect Google</button>', $html);
            self::assertStringContainsString('>Roster</a>', $html);
            self::assertStringNotContainsString('data-sync-url=', $html);
            self::assertStringContainsString('>Reconnect Google</button>', $page->index());
            self::assertSame(GoogleIdAccess::REAUTHORIZE, $access->refreshError());
            self::assertSame('renewed', $access->token(5));
            self::assertTrue($access->canEdit(5));
            self::assertSame($source, session('id_sheet_source'));
            self::assertNull($access->token(6));
            self::assertNull(session('id_sheet_source'));
        } finally {
            $_ENV = $previous;
        }
    }

    public function testUnreadableCredentialNeverErasesTheSavedSheet(): void
    {
        $this->signIn('ict');
        $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
        $this->mockSheetSession($source);
        $access = new GoogleIdAccess();
        $db = db_connect();
        foreach (['!invalid!', base64_encode(str_repeat('x', 160))] as $invalid) {
            $db->table('google_id_connections')->where('user_id', 5)->update(['refresh_token' => $invalid]);
            self::assertNull($access->token(5));
            self::assertSame(GoogleIdAccess::REAUTHORIZE, $access->refreshError());
            self::assertSame($source, session('id_sheet_source'));
            $saved = $db->table('google_id_connections')->where('user_id', 5)->get()->getRowArray();
            self::assertSame($invalid, $saved['refresh_token']);
            self::assertSame($source, json_decode($saved['source'], true));
        }
    }

    public function testRejectedSheetReadRefreshesOnceAndRestoresTabs(): void
    {
        $this->signIn('ict');
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $this->mockSheetSession(['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster']);
            $handler = new MockHandler([
                new Response(401), new Response(200, [], '{"expires_in":3600,"access_token":"renewed"}'),
                $this->tabsResponse(), new Response(200, [], json_encode(['values' => [
                    self::ROSTER_HEADINGS, ['Jan', '', 'Reyes', '001-23', 'MAIN', 'BSIT', '', '', '', '', '', '09123456789'],
                ]])),
            ]);
            $http = new Client(['handler' => $handler]);
            $page = new \App\Controllers\Staff\IdController(access: new GoogleIdAccess($http), sheets: new \App\Services\GoogleIdSheet($http));
            $page->initController(service('request'), service('response'), service('logger'));
            $html = $page->index();
            self::assertSame('Bearer renewed', $handler->getLastRequest()->getHeaderLine('Authorization'));
            self::assertStringContainsString('data-sheet-tab="9"', $html);
            self::assertStringContainsString('data-sync-url=', $html);
            self::assertStringNotContainsString('Google access expired', $html);
        } finally {
            $_ENV = $previous;
        }
    }

    private function tabsResponse(): Response
    {
        return new Response(200, [], json_encode(['sheets' => [
            ['properties' => ['sheetId' => 9, 'title' => "IDs '26", 'index' => 1]],
            ['properties' => ['sheetId' => 0, 'title' => 'Roster', 'index' => 0]],
            ['properties' => ['sheetId' => 7, 'title' => 'Private', 'index' => 2, 'hidden' => true]],
        ]]));
    }

    public function testLinkedSheetIsScopedAndWritesOnlyConfirmedHistory(): void
    {
        $this->signIn('ict');
        $db = db_connect();
        $db->table('campuses')->insert(['id' => 3, 'code' => 'EAST', 'name' => 'East']);
        $values = [
            self::ROSTER_HEADINGS,
            ['Jan', 'A', 'Reyes', '001-23', 'MAIN', 'BSIT', 'photo.png', 'signature.png', 'unlabelled',
                36526, 'jan@example.org', '9123456789', "Sample\nStreet", 'Test Contact', 9234567890, 'Jr',
                'Jan A Reyes Jr', 'https://example.org/qr?id=123'],
            ['Other', '', 'Student', '002-23', 'EAST', 'BSIT', 'outside-photo', '', '', '', '', '9123456789'],
        ];
        $responses = [];
        for ($i = 0; $i < 2; ++$i) {
            $responses[] = new Response(200, [], '{"linkedSheetId":"test_sheet_123"}');
            $responses[] = $this->tabsResponse();
            $responses[] = new Response(200, [], json_encode(compact('values')));
        }
        $handler = new MockHandler($responses);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $source = $sheets->source(1, '', "IDs '26", 2);
        $preview = $sheets->preview($source, 2, 'test-only');
        self::assertSame([2], array_keys($preview['rows']));
        self::assertSame(1, $preview['outside']);
        self::assertSame('09123456789', $preview['rows'][2]['contact_no']);
        self::assertSame('photo.png', $preview['rows'][2]['photo']);
        self::assertSame('signature.png', $preview['rows'][2]['signature']);
        self::assertSame('2000-01-01', $preview['rows'][2]['birthday']);
        self::assertSame('jan@example.org', $preview['rows'][2]['email']);
        self::assertSame("Sample\nStreet", $preview['rows'][2]['address']);
        self::assertSame('Test Contact', $preview['rows'][2]['contact_person']);
        self::assertSame('09234567890', $preview['rows'][2]['contact_no_2']);
        self::assertSame('Jr', $preview['rows'][2]['extension']);
        self::assertSame('Jan A Reyes Jr', $preview['rows'][2]['full_name']);
        self::assertSame('https://example.org/qr?id=123', $preview['rows'][2]['qr']);
        self::assertSame('sheets.googleapis.com', $handler->getLastRequest()->getUri()->getHost());
        self::assertStringEndsWith("/'IDs ''26'!A1:Z", rawurldecode($handler->getLastRequest()->getUri()->getPath()));
        self::assertSame(0, $db->table('students')->countAllResults());

        $this->mockSheetSession($source);
        $controller = new \App\Controllers\Staff\IdController(sheets: $sheets);
        $controller->initController(service('request'), service('response'), service('logger'));
        $html = $controller->index();
        self::assertSame($preview['fingerprint'], session('id_sheet_preview'));
        self::assertSame([0 => 'Roster', 9 => "IDs '26"], session('id_sheet_tabs'));
        self::assertStringContainsString('data-modal-open="id-sheet-open"', $html);
        self::assertStringNotContainsString('data-sheet-menu', $html);
        self::assertStringNotContainsString('>ID requests</a>', $html);
        self::assertStringContainsString('id="id-sheet-switch"', $html);
        self::assertStringContainsString('form="id-sheet-switch" name="worksheet" value="Roster"', $html);
        self::assertStringContainsString('data-sheet-tab="0"', $html);
        self::assertStringContainsString('data-sheet-tab="9"', $html);
        self::assertStringContainsString('data-google-upgrade', $html);
        self::assertStringContainsString('Allow Google Sheets editing', $html);
        self::assertStringNotContainsString('id-sheet-permission', $html);
        self::assertStringNotContainsString('Enable editing', $html);
        self::assertStringNotContainsString('Import released IDs into Completed Tasks', $html);
        self::assertStringNotContainsString('data-create', $html);
        self::assertStringNotContainsString('id-create', $html);
        $this->assertSheetToolbar($html);
        self::assertStringContainsString('class="sheet-sort"', $html);
        self::assertStringNotContainsString('data-edit-cell', $html);
        self::assertStringNotContainsString('Rows with missing or unknown campus names', $html);
        self::assertStringContainsString('roster-values', $html);
        self::assertStringContainsString('id-sheet.js', $html);
        self::assertStringNotContainsString('002-23', $html);
        self::assertStringContainsString('photo.png', $html);
        self::assertStringNotContainsString('outside-photo', $html);
        self::assertStringNotContainsString('unlabelled', $html);
        preg_match_all('/<th scope="col" data-field="[^"]*"[^>]*>(.*?)<\/th>/s', $html, $headers);
        $headings = array_map('trim', self::ROSTER_HEADINGS);
        $headings[8] = 'STATUS';
        self::assertSame(array_pad($headings, 21, ''), array_map('strip_tags', $headers[1]));
        foreach (['photo', 'signature', 'birthday', 'address', 'contact_person', 'contact_no_2', 'full_name', 'qr'] as $field) {
            self::assertStringNotContainsString('data-field="' . $field . '" data-editable', $html);
        }
        self::assertStringNotContainsString('id-requests-table', $html);

        $changed = $values;
        $changed[1][0] = 'Changed';
        foreach ([$changed, $values] as $snapshot) {
            $handler->append(new Response(200, [], '{"linkedSheetId":"test_sheet_123"}'));
            $handler->append($this->tabsResponse());
            $handler->append(new Response(200, [], json_encode(['values' => $snapshot])));
        }
        foreach (['0', '1', '1'] as $attempt => $consent) {
            session()->set('id_sheet_preview', $preview['fingerprint']);
            $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
            $request->method('getPost')->willReturnCallback(static fn ($key) => match ($key) {
                'consent' => $consent, 'roster_released_at' => '2024-06-01T08:30', 'preview' => $preview['fingerprint'],
            });
            $controller = new \App\Controllers\Staff\IdSheetController(sheets: $sheets);
            $controller->initController($request, service('response'), service('logger'));
            $controller->import();
            self::assertSame($attempt === 2 ? 1 : 0, $db->table('completed_id_records')->countAllResults());
            if ($attempt === 1) {
                self::assertStringContainsString('changed', session('error'));
            }
        }
        self::assertSame('GSHT', $db->table('completed_id_records')->get()->getRow()->source);
        self::assertSame('Reyes Jr', $db->table('students')->get()->getRow()->last_name);
        self::assertSame(0, $db->table('id_requests')->countAllResults());
        $again = (new CompletedIdImport())->importSheet($preview['rows'], 1, 2, 5, '2024-06-01T08:30');
        self::assertSame(['Already registered' => [2]], $again['skipped']);
    }

    public function testTabsStayAvailableOnQueueAndOnUnmappedWorksheets(): void
    {
        $this->signIn('ict');
        $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
        $handler = new MockHandler([$this->tabsResponse(), new Response(200, [], '{"values":[["Notes"]]}')]);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $this->mockSheetSession($source);
        $controller = new \App\Controllers\Staff\IdController(sheets: $sheets);
        $controller->initController(service('request'), service('response'), service('logger'));
        $html = $controller->index();
        self::assertStringContainsString('data-sheet-tab="9"', $html);
        self::assertStringNotContainsString('data-sheet-tab="7"', $html);
        self::assertNull(session('id_sheet_preview'));
        $queue = view('staff/ids', [
            'queueView' => true, 'tabs' => session('id_sheet_tabs'), 'source' => $source,
            'googleConnected' => true, 'sheetEditing' => false, 'sheetError' => null, 'preview' => null,
            'requests' => [], 'campuses' => [], 'registrationLinks' => [],
        ]);
        self::assertStringContainsString('id-requests-table', $queue);
        self::assertStringContainsString('ID Management', $queue);
        self::assertStringNotContainsString('id-create', $queue);
        self::assertStringNotContainsString('data-create', $queue);
        self::assertStringNotContainsString('Import released IDs into Completed Tasks', $queue);
        $this->assertSheetToolbar($queue);
        self::assertStringContainsString('data-sheet-tab="0"', $queue);
        self::assertStringContainsString('data-sheet-tab="9"', $queue);
    }

    private function assertSheetToolbar(string $html): void
    {
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        self::assertStringNotContainsString('Read only', $html);
        self::assertSame(0, $xpath->query('//*[@class="sheet-menubar"]//input[@type="color"]')->length);
        foreach (['color', 'backgroundColor'] as $tool) {
            $options = $xpath->query('//select[@data-tool="' . $tool . '"]/option');
            self::assertSame(['#87ceeb', '#ffff00', '#ffffff'], array_map(static fn ($option) => $option->getAttribute('value'), iterator_to_array($options)));
        }
        self::assertSame(1, $xpath->query('//*[@class="sheet-legend"]')->length);
        self::assertSame(1, $xpath->query(
            '//div[@class="table-tools"]/input[@type="search"]/preceding-sibling::*[1]'
            . '[descendant-or-self::div[@class="sheet-legend"][@aria-label="ID print status"]]'
        )->length);
        self::assertSame(1, substr_count($html, 'aria-label="Sheet toolbar"'));
        self::assertStringContainsString('id-sheet-toolbar.js', $html);
        self::assertStringContainsString('aria-controls="sheet-tools"', $html);
        self::assertStringContainsString('class="sheet-formula"', $html);
        self::assertLessThan(strpos($html, 'class="sheet-formula"'), strpos($html, 'class="sheet-menubar"'));
        foreach (['find', 'undo', 'redo', 'print', 'paint', 'zoom', 'number', 'fontFamily', 'size',
            'bold', 'italic', 'strike', 'color', 'backgroundColor', 'border', 'textAlign', 'verticalAlign',
            'whiteSpace', 'writingMode', 'more', 'collapse'] as $tool) {
            self::assertSame(1, substr_count($html, 'data-tool="' . $tool . '"'), $tool);
        }
    }

    public function testEditingRequiresAnAuthorizedRole(): void
    {
        $this->signIn('triads');
        $this->mockSheetSession(['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'], true);
        $access = new \App\Services\GoogleIdAccess();
        self::assertFalse($access->canEdit(5));
        $this->expectException(DomainException::class);
        $access->start(5, true);
    }

    public function testIdStaffConnectionRequestsSheetEditingWithoutFormResponseAccess(): void
    {
        $this->signIn('id_staff');
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $response = $this->withHeaders([csrf_header() => csrf_hash()])
                ->post('staff/ids/google/connect');
            parse_str((string) parse_url($response->response()->getHeaderLine('Location'), PHP_URL_QUERY), $params);
            $scopes = explode(' ', $params['scope']);
            self::assertContains('https://www.googleapis.com/auth/spreadsheets', $scopes);
            self::assertNotContains('https://www.googleapis.com/auth/forms.responses.readonly', $scopes);
        } finally {
            $_ENV = $previous;
        }
    }

    #[DataProvider('queueRoles')]
    public function testEveryQueueRoleCanSeeAnotherStaffMembersPrintHistoryButCannotChangeTheirStatus(string $role): void
    {
        $this->signIn($role);
        $db = db_connect();
        $db->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $db->table('users')->insert(['id' => 6, 'username' => 'other', 'full_name' => 'Another Printer']);
        $db->table('auth_groups_users')->insert(['user_id' => 6, 'group' => 'superstaff']);
        $db->table('auth_groups_users')->insert(['user_id' => 5, 'group' => $role]);
        $db->table('users')->where('id', 5)->update(['full_name' => 'Current Staff']);
        $db->table('registration_links')->insert(['id' => 2, 'campus_id' => 2, 'school_year' => '2025']);
        $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
        $this->mockSheetSession($source, true);
        $db->table('id_sheet_statuses')->insert([
            'registration_link_id' => 2, 'campus_id' => 2, 'student_no' => '001-23', 'student_name' => 'Reyes, Jan',
            'worksheet' => hash('sha256', '2:2:test_sheet_123:0'),
            'changed_by' => 6, 'changed_at' => '2026-12-23 09:00:00', 'status' => 'ready_to_print',
        ]);
        $values = [
            ['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER', 'STATUS'],
            ['MAIN', '001-23', 'Reyes', 'BSIT', 'Jan', '09123456789', 'Ready to print'],
            ['OTHER', '002-23', 'Smith', 'BSIT', 'Sam', '09123456789', 'Printed'],
        ];
        $read = static fn () => new Response(200, [], json_encode(['values' => $values]));
        $cells = array_map(static fn ($text) => [
            'formattedValue' => $text, 'userEnteredValue' => ['stringValue' => $text],
        ], $values[1]);
        $grid = ['properties' => ['sheetId' => 0], 'data' => [['startRow' => 1, 'rowData' => [['values' => $cells]]]]];
        $handler = new MockHandler([
            $this->tabsResponse(), $read(), $this->tabsResponse(), $read(),
            new Response(200, [], json_encode(['sheets' => [$grid]])),
            new Response(200, [], '{"spreadsheetId":"test_sheet_123","replies":[{},{}]}'),
        ]);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $page = new \App\Controllers\Staff\IdController(sheets: $sheets);
        $page->initController(service('request'), service('response'), service('logger'));
        $html = $page->index();
        self::assertStringContainsString('Save to Google Sheets', $html);
        self::assertStringContainsString('data-wrong-input-action', $html);
        self::assertStringContainsString('data-wrong-input-url', $html);
        self::assertStringContainsString('data-can-highlight', $html);
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $dialog = '//dialog[@data-save-status][@class="modal"]';
        self::assertSame(1, $xpath->query($dialog . '/header[@class="modal-header"]/button[@data-modal-close]')->length);
        $form = $dialog . '/div[@class="modal-body"]/form[@class="grid"]';
        $options = $xpath->query($form . '//select[@data-save-color][@required]/option');
        self::assertSame(['', '#87ceeb', '#ffff00', '#ffffff'], array_map(static fn ($option) => $option->getAttribute('value'), iterator_to_array($options)));
        self::assertSame(1, $xpath->query($form . '/div[@class="modal-footer full"]/button[@data-modal-close]')->length);
        self::assertSame(1, $xpath->query($form . '/div[@class="modal-footer full"]/button[@type="submit"]')->length);
        self::assertStringContainsString('data-editable', $html);
        self::assertStringContainsString('"status_by":"Another Printer (Super Staff)"', $html);
        self::assertStringContainsString('"status_at":', $html);
        self::assertStringNotContainsString('002-23', $html);
        $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
        $request->method('getPost')->willReturnCallback(static fn ($key) => match ($key) {
            'preview' => session('id_sheet_preview'),
            'changes' => json_encode([[
                'line' => 2, 'field' => 'first_name', 'value' => 'Jane', 'format' => ['backgroundColor' => '#ffff00'],
            ]]),
        });
        $editor = new \App\Controllers\Staff\IdSheetController(sheets: $sheets);
        $editor->initController($request, service('response'), service('logger'));
        $response = $editor->edit();
        self::assertSame(422, $response->getStatusCode(), $response->getBody());
        self::assertStringContainsString('staff member who set the current print status', $response->getBody());
        $status = $db->table('id_sheet_statuses')->where('student_no', '001-23')->get()->getRowArray();
        self::assertSame('ready_to_print', $status['status']);
        self::assertSame(6, (int) $status['changed_by']);
        self::assertSame(1, $db->table('id_sheet_statuses')->countAllResults());
        self::assertSame(1, $handler->count(), 'A rejected status change must not write to Google Sheets.');
    }

    #[DataProvider('queueRoles')]
    public function testViewerAutomaticallyRequestsEditingOnceAndReturnsToTheSameSheet(string $role): void
    {
        $this->signIn($role);
        db_connect()->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
        $this->mockSheetSession($source);
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $handler = new MockHandler();
            $http = new Client(['handler' => $handler]);
            $access = new GoogleIdAccess($http);
            $page = new \App\Controllers\Staff\IdController(access: $access, sheets: new \App\Services\GoogleIdSheet($http));
            $page->initController(service('request'), service('response'), service('logger'));
            $open = function () use ($handler, $page): string {
                $handler->append($this->tabsResponse(), new Response(200, [], json_encode(['values' => [self::ROSTER_HEADINGS]])));
                return $page->index();
            };
            $viewer = $open();
            self::assertStringContainsString('data-google-upgrade', $viewer);
            self::assertStringNotContainsString('data-sheet-editor', $viewer);
            parse_str((string) parse_url($access->start(5), PHP_URL_QUERY), $grant);
            self::assertContains('https://www.googleapis.com/auth/spreadsheets', explode(' ', $grant['scope']));
            $interrupted = $open();
            self::assertStringNotContainsString('data-google-upgrade', $interrupted);
            self::assertStringContainsString('Allow Google Sheets editing', $interrupted);
            $handler->append(new Response(200, [], json_encode([
                'scope' => $grant['scope'], 'expires_in' => 3600, 'access_token' => 'editor-token',
                'refresh_token' => 'editor-grant',
            ])));
            $access->finish(5, $grant['state'], 'approved-code');
            self::assertSame($source, session('id_sheet_source'));
            $editing = $open();
            self::assertStringContainsString('data-sheet-editor', $editing);
            self::assertStringContainsString('Save to Google Sheets', $editing);
            self::assertStringNotContainsString('data-google-upgrade', $editing);
            self::assertStringNotContainsString('Allow Google Sheets editing', $editing);
        } finally {
            $_ENV = $previous;
        }
    }

    public function testRefreshedViewerScopeDisablesAnOlderEditingGrant(): void
    {
        $this->signIn('ict');
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $this->mockSheetSession(['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'], true);
            $handler = new MockHandler([new Response(200, [], json_encode([
                'expires_in' => 3600, 'access_token' => 'resumed-token', 'scope' => 'https://www.googleapis.com/auth/spreadsheets.readonly',
            ]))]);
            $access = new GoogleIdAccess(new Client(['handler' => $handler]));
            $access->clearAccessToken();
            self::assertSame('resumed-token', $access->token(5));
            self::assertFalse($access->canEdit(5));
            self::assertSame(0, (int) db_connect()->table('google_id_connections')->get()->getRowArray()['can_edit']);
        } finally {
            $_ENV = $previous;
        }
    }

    public function testIdStaffAutomaticallyUsesConfirmedEditingScopeAcrossSessions(): void
    {
        $this->signIn('id_staff');
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID'] = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
            $this->mockSheetSession($source);
            $olderSession = session('id_google_token');
            $response = static fn () => new Response(200, [], json_encode([
                'expires_in' => 3600, 'access_token' => 'approved', 'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            ]));
            $handler = new MockHandler([$response(), $response()]);
            $access = new GoogleIdAccess(new Client(['handler' => $handler]));
            $access->clearAccessToken();
            self::assertTrue($access->canEdit(5));
            self::assertSame(1, (int) db_connect()->table('google_id_connections')->get()->getRowArray()['can_edit']);
            session()->set('id_google_token', $olderSession);
            self::assertTrue($access->canEdit(5));
            self::assertSame('approved', $access->token(5));
            self::assertSame($source, session('id_sheet_source'));
            self::assertSame(0, $handler->count());
        } finally {
            $_ENV = $previous;
        }
    }

    public function testPrintAttributionStaysWithinTheCampusSpreadsheetTabAndMatchingStudent(): void
    {
        $db = db_connect();
        $db->table('auth_groups_users')->insert(['user_id' => 5, 'group' => 'id_staff']);
        $db->table('users')->where('id', 5)->update(['full_name' => 'ID Printer']);
        $db->table('id_sheet_statuses')->insert([
            'registration_link_id' => 1, 'campus_id' => 2, 'student_no' => '001-23', 'student_name' => 'Reyes, Jan',
            'worksheet' => hash('sha256', '1:2:test_sheet_123:0'), 'changed_by' => 5,
            'changed_at' => '2026-12-23 09:00:00', 'status' => 'printed',
        ]);
        $row = ['student_no' => '001-23', 'status' => 'Printed'];
        foreach ([[3, 'test_sheet_123', 0], [2, 'another_sheet', 0], [2, 'test_sheet_123', 1]] as [$campus, $file, $tab]) {
            $keys = \App\Services\IdPrintStatus::worksheetKeys(['campus_id' => $campus], $file, $tab);
            $rows = [2 => $row];
            \App\Services\IdPrintStatus::annotate($rows, $keys);
            self::assertArrayNotHasKey('status_by', $rows[2]);
        }
        $keys = \App\Services\IdPrintStatus::worksheetKeys(['campus_id' => 2], 'test_sheet_123', 0);
        foreach ([[2 => $row, 3 => $row], [2 => ['status' => 'Ready to print'] + $row]] as $rows) {
            \App\Services\IdPrintStatus::annotate($rows, $keys);
            self::assertArrayNotHasKey('status_by', $rows[2]);
        }
        $rows = [2 => ['status' => 'PRINTED'] + $row];
        \App\Services\IdPrintStatus::annotate($rows, $keys);
        self::assertSame('ID Printer (ID Staff)', $rows[2]['status_by']);
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['save'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['campus'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['formula'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['stale'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['outside'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['invalid'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['modified'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['protected'])]
    public function testSheetCellEditing(string $scenario): void
    {
        $this->signIn($scenario === 'save' ? 'superstaff' : 'ict');
        $values = [
            ['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER'],
            ['MAIN', '001-23', 'Reyes', 'BSIT', 'Jan', '09123456789'],
            ['UNKNOWN', '002-23', 'Smith', 'BSIT', 'Jo', '09123456789'],
        ];
        $read = fn () => new Response(200, [], json_encode(['values' => $values]));
        $cells = array_map(static fn ($text) => ['formattedValue' => $text, 'userEnteredValue' => ['stringValue' => $text]], $values[1]);
        if ($scenario === 'modified') {
            $cells[3]['formattedValue'] = 'Updated';
        }
        if ($scenario === 'formula') {
            $cells[3]['userEnteredValue'] = ['formulaValue' => '=A1'];
        }
        $grid = ['properties' => ['sheetId' => 0], 'data' => [['startRow' => 1, 'rowData' => [['values' => $cells]]]]];
        $handler = new MockHandler([
            $this->tabsResponse(), $read(), $this->tabsResponse(), $read(),
            new Response(200, [], json_encode(['sheets' => [$grid]])),
            new Response($scenario === 'protected' ? 403 : 200, [], '{"spreadsheetId":"test_sheet_123","replies":[{}]}'),
        ]);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $source = $sheets->source(1, 'test_sheet_123', '', 2);
        $preview = $sheets->preview($source, 2, 'test-only');
        self::assertSame('Roster', $preview['tab']);
        if ($scenario === 'save') {
            helper('rbac');
            $viewData = [
                'preview' => $preview, 'source' => $source, 'queueView' => false,
                'googleConnected' => true, 'sheetError' => null,
                'tabs' => [0 => 'Roster', 9 => "IDs '26"], 'requests' => [], 'campuses' => [],
                'registrationLinks' => (new RegistrationLinkModel())->newestWithCampus(),
            ];
            $readOnly = view('staff/ids', $viewData + ['sheetEditing' => false]);
            self::assertStringContainsString('data-google-upgrade', $readOnly);
            self::assertStringContainsString('Allow Google Sheets editing', $readOnly);
            self::assertStringNotContainsString('Reconnect Google', $readOnly);
            self::assertStringNotContainsString('Save to Google Sheets', $readOnly);
            $html = view('staff/ids', $viewData + ['sheetEditing' => true]);
            self::assertStringContainsString('data-sheet-editor', $html);
            self::assertStringNotContainsString('data-google-upgrade', $html);
            self::assertStringContainsString('id-sheet-editor.js', $html);
            self::assertStringContainsString('data-discard', $html);
            self::assertStringNotContainsString('id="id-sheet-edit"', $html);
            $this->assertSheetToolbar($html);
            self::assertStringContainsString('Save to Google Sheets', $html);
            self::assertStringNotContainsString('Changes save automatically', $html);
            self::assertStringNotContainsString('Enable editing', $html);
        }
        $field = match ($scenario) {
            'campus' => 'campus', 'invalid' => 'email', default => 'program_strand',
        };
        try {
            if ($scenario === 'save') {
                $this->mockSheetSession($source, true, $preview['fingerprint']);
                $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
                $request->method('getPost')->willReturnCallback(static fn ($key) => match ($key) {
                    'changes' => null, 'line' => '2', 'field' => $field, 'cell_value' => '=literal', 'preview' => $preview['fingerprint'],
                });
                $controller = new \App\Controllers\Staff\IdSheetController(sheets: $sheets);
                $controller->initController($request, service('response'), service('logger'));
                $controller->edit();
                self::assertSame('Cell saved to Google Sheets.', session('success'), (string) session('error'));
            } else {
                $sheets->editCell($source, 2, 'test-only', $scenario === 'stale' ? 'old' : $preview['fingerprint'],
                    $scenario === 'outside' ? 3 : 2, $field, '=literal');
            }
            self::assertSame('save', $scenario);
        } catch (DomainException $error) {
            self::assertNotSame('save', $scenario, $error->getMessage());
            if ($scenario !== 'protected') {
                self::assertSame('GET', $handler->getLastRequest()->getMethod());
                return;
            }
            self::assertStringContainsString('Editor access', $error->getMessage());
        }
        $write = $handler->getLastRequest();
        self::assertSame('POST', $write->getMethod());
        self::assertSame('/v4/spreadsheets/test_sheet_123:batchUpdate', $write->getUri()->getPath());
        $requests = json_decode((string) $write->getBody(), true)['requests'];
        self::assertCount(1, $requests);
        $update = $requests[0]['updateCells'];
        self::assertSame(['sheetId' => 0, 'rowIndex' => 1, 'columnIndex' => 3], $update['start']);
        self::assertSame('userEnteredValue', $update['fields']);
        self::assertSame(['stringValue' => '=literal'], $update['rows'][0]['values'][0]['userEnteredValue']);
        self::assertSame(0, db_connect()->table('students')->countAllResults());
    }

    #[\PHPUnit\Framework\Attributes\TestWith(['save'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['formula'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['outside'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['duplicate'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['invalid'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['read-only'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['too-large'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['invalid-color'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['protected-value'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['protected-number-format'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['forged-status'])]
    #[\PHPUnit\Framework\Attributes\TestWith(['unknown-format'])]
    public function testSheetRangeEditsAreVerifiedBeforeOneWrite(string $scenario): void
    {
        $this->signIn('ict');
        $values = [
            ['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER'],
            ['MAIN', '001-23', 'Reyes', 'BSIT', 'Jan', '09123456789'],
            ['UNKNOWN', '002-23', 'Smith', 'BSIT', 'Jo', '09123456789'],
            ['MAIN', '003-23', 'Dela Cruz', 'BSIT', 'Sam', '09123456789'],
        ];
        $data = [];
        foreach ([3, 1] as $index) {
            $cells = array_map(static fn ($text) => [
                'formattedValue' => $text, 'userEnteredValue' => ['stringValue' => $text],
            ], $values[$index]);
            if ($index === 3 && $scenario === 'formula') {
                $cells[3]['userEnteredValue'] = ['formulaValue' => '=A1'];
            }
            $data[] = ['startRow' => $index, 'rowData' => [['values' => $cells]]];
        }
        $read = fn () => new Response(200, [], json_encode(['values' => $values]));
        $handler = new MockHandler([
            $this->tabsResponse(), $read(), $this->tabsResponse(), $read(),
            new Response(200, [], json_encode(['sheets' => [['properties' => ['sheetId' => 0], 'data' => $data]]])),
            new Response(200, [], '{"spreadsheetId":"test_sheet_123","replies":[{},{},{}]}'),
        ]);
        $history = [];
        $stack = \GuzzleHttp\HandlerStack::create($handler);
        $stack->push(\GuzzleHttp\Middleware::history($history));
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $stack]));
        $source = $sheets->source(1, 'test_sheet_123', '', 2);
        $preview = $sheets->preview($source, 2, 'test-only');
        $this->mockSheetSession($source, $scenario !== 'read-only', $preview['fingerprint']);
        $changes = [
            ['line' => 2, 'field' => 'first_name', 'value' => 'Jane', 'format' => ['bold' => true]],
            ['line' => 2, 'field' => 'student_no', 'format' => ['backgroundColor' => '#ffcc00']],
            ['line' => $scenario === 'outside' ? 3 : 4, 'field' => 'program_strand', 'value' => '=literal'],
        ];
        if ($scenario === 'duplicate') {
            $changes[] = $changes[0];
        } elseif ($scenario === 'invalid') {
            $changes[2]['value'] = '';
        } elseif ($scenario === 'too-large') {
            $changes = array_fill(0, 501, $changes[0]);
        } elseif ($scenario === 'invalid-color') {
            $changes[1]['format']['backgroundColor'] = 'url(invalid)';
        } elseif ($scenario === 'protected-value') {
            $changes[1]['value'] = '1234';
        } elseif ($scenario === 'protected-number-format') {
            $changes[1]['format'] = ['number' => 'percent', 'digits' => 2];
        } elseif ($scenario === 'forged-status') {
            $changes[1] = ['line' => 2, 'field' => 'status', 'value' => 'Printed', 'format' => ['bold' => true]];
        } elseif ($scenario === 'unknown-format') {
            $changes[1]['format']['userEnteredValue'] = 'invalid';
        }
        $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
        $request->method('getPost')->willReturnCallback(static fn ($key) => match ($key) {
            'changes' => json_encode($changes), 'preview' => $preview['fingerprint'],
        });
        $controller = new \App\Controllers\Staff\IdSheetController(sheets: $sheets);
        $controller->initController($request, service('response'), service('logger'));
        $response = $controller->edit();
        $payload = json_decode($response->getBody(), true);
        $writes = array_filter($history, static fn ($entry) => $entry['request']->getMethod() === 'POST');
        if ($scenario !== 'save') {
            self::assertFalse($payload['success']);
            self::assertSame($scenario === 'read-only' ? 403 : 422, $response->getStatusCode());
            self::assertCount(0, $writes);
            self::assertSame($preview['fingerprint'], session('id_sheet_preview'));
            return;
        }
        self::assertSame(200, $response->getStatusCode(), $payload['message']);
        self::assertTrue($payload['success']);
        self::assertNull(session('id_sheet_preview'));
        self::assertCount(1, $writes);
        $query = rawurldecode($history[4]['request']->getUri()->getQuery());
        self::assertStringContainsString("ranges='Roster'!A2:Z2&ranges='Roster'!A4:Z4", $query);
        $updates = array_column(json_decode((string) $handler->getLastRequest()->getBody(), true)['requests'], 'updateCells');
        self::assertSame([1, 1, 3], array_column(array_column($updates, 'start'), 'rowIndex'));
        self::assertSame([4, 1, 3], array_column(array_column($updates, 'start'), 'columnIndex'));
        self::assertSame('userEnteredFormat.textFormat.bold,userEnteredValue', $updates[0]['fields']);
        self::assertSame('userEnteredFormat.backgroundColorStyle', $updates[1]['fields']);
        self::assertSame(['userEnteredFormat' => ['backgroundColorStyle' => ['rgbColor' =>
            ['red' => 1, 'green' => 0.8, 'blue' => 0]]]], $updates[1]['rows'][0]['values'][0]);
        self::assertSame(['stringValue' => '=literal'], $updates[2]['rows'][0]['values'][0]['userEnteredValue']);
        self::assertSame(0, db_connect()->table('students')->countAllResults());
    }

    public function testNumberFormatsRoundTripWithBoundedPrecisionAndClearWithoutChangingData(): void
    {
        foreach (['decimal' => '#,##0.000', 'currency' => '"$"#,##0.000', 'percent' => '0.000%'] as $number => $pattern) {
            $format = ['number' => $number, 'digits' => 3];
            [$payload, $mask] = \App\Services\IdSheetFormat::patch($format);
            self::assertSame(['userEnteredFormat.numberFormat'], $mask);
            self::assertSame($pattern, $payload['userEnteredFormat']->numberFormat['pattern']);
            self::assertSame($format, \App\Services\IdSheetFormat::read((array) $payload['userEnteredFormat']));
        }
        [$payload, $mask] = \App\Services\IdSheetFormat::patch(['number' => null, 'digits' => null]);
        self::assertSame(['userEnteredFormat.numberFormat'], $mask);
        self::assertSame([], (array) $payload['userEnteredFormat']);
        $this->expectException(DomainException::class);
        \App\Services\IdSheetFormat::patch(['number' => 'percent', 'digits' => 13]);
    }

    public function testPrintHighlightsPersistToGoogleAndCreditOnlyThePrinter(): void
    {
        $this->signIn('ict');
        $db = db_connect();
        $db->table('users')->insert(['id' => 6, 'username' => 'other']);
        $db->table('users')->where('id', 5)->update(['full_name' => 'Test Printer']);
        $db->table('auth_groups_users')->insert(['user_id' => 5, 'group' => 'ict']);
        $handler = new MockHandler();
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $source = $sheets->source(1, 'test_sheet_123', '', 2);
        $values = [
            ['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER'],
            ['MAIN', '001-23', 'Reyes', 'BSIT', 'Jan', '09123456789'],
            ['MAIN', '002-23', 'Cruz', 'BSIT', 'Sam', '09123456789'],
        ];
        $read = function () use (&$values, $handler): void {
            $handler->append($this->tabsResponse(), new Response(200, [], json_encode(['values' => $values])));
        };
        $save = function (string $color, bool $reject = false) use (&$values, $handler, $sheets, $source, $read): array {
            $read();
            $preview = $sheets->preview($source, 2, 'test-only');
            $read();
            $adding = ! isset($preview['columns']['status']);
            if ($adding) {
                $handler->append(new Response(200, [], '{"range":"Roster!G1:G1000"}'));
            }
            $data = [];
            foreach ([1, 2] as $index) {
                $cells = array_map(static fn ($text) => [
                    'formattedValue' => $text, 'userEnteredValue' => ['stringValue' => $text],
                ], $values[$index]);
                $data[] = ['startRow' => $index, 'rowData' => [['values' => $cells]]];
            }
            $handler->append(new Response(200, [], json_encode(['sheets' => [['properties' => ['sheetId' => 0], 'data' => $data]]])),
                new Response($reject ? 403 : 200, [], json_encode([
                    'spreadsheetId' => 'test_sheet_123', 'replies' => array_fill(0, $adding ? 6 : 5, []),
                ])));
            $sheets->editCells($source, 2, 'test-only', $preview['fingerprint'], [
                ['line' => 2, 'field' => 'student_no', 'format' => ['backgroundColor' => $color]],
                ['line' => 2, 'field' => 'first_name', 'format' => ['backgroundColor' => $color]],
                ['line' => 2, 'field' => 'status', 'format' => ['backgroundColor' => $color, 'bold' => true, 'textAlign' => 'center']],
                ['line' => 3, 'field' => 'first_name', 'format' => ['backgroundColor' => $color]],
            ]);
            $writes = json_decode((string) $handler->getLastRequest()->getBody(), true)['requests'];
            $updates = array_column($writes, 'updateCells');
            foreach ($updates as $update) {
                $cell = $update['rows'][0]['values'][0];
                if (array_key_exists('userEnteredValue', $cell)) {
                    self::assertSame(6, $update['start']['columnIndex']);
                    if ($update['start']['rowIndex'] === 1) {
                        self::assertTrue($cell['userEnteredFormat']['textFormat']['bold']);
                        self::assertSame('CENTER', $cell['userEnteredFormat']['horizontalAlignment']);
                        self::assertSame(strtolower($color), \App\Services\IdSheetFormat::read($cell['userEnteredFormat'])['backgroundColor']);
                        self::assertSame(1, substr_count($update['fields'], 'backgroundColorStyle'));
                    }
                    $values[$update['start']['rowIndex']][6] = $cell['userEnteredValue']['stringValue'] ?? '';
                }
            }

            return $preview;
        };
        $history = new \App\Models\CompletedIdRecordModel();
        $initial = $save('#87CEEB');
        self::assertSame(['STATUS', 'Ready to print', 'Ready to print'], array_column($values, 6));
        self::assertSame(0, $history->countForUser(5, 2));
        $queue = $this->get('staff/my-task?type=id_request');
        $queue->assertSee('Ready to print');
        $queue->assertSee('Reyes, Jan');
        self::assertSame(2, substr_count($queue->response()->getBody(), 'data-modal-open="id-task-details"'));
        $this->get('staff/my-task?type=completed')->assertDontSee('ID-PRINT-');
        self::assertSame([], $history->readyForUser(6, 2, []));
        self::assertSame([], $history->readyForUser(5, 3, []));
        try {
            $save('#ffff00', true);
            self::fail('Rejected Google changes must roll back.');
        } catch (DomainException $error) {
            self::assertStringContainsString('Google denied', $error->getMessage());
        }
        self::assertSame(0, $history->countForUser(5, 2));
        self::assertSame(2, $db->table('status_logs')->countAllResults());
        self::assertCount(2, $history->readyForUser(5, 2, []));
        $ready = $save('#ffff00');
        self::assertSame([], $history->readyForUser(5, 2, []));
        self::assertSame($initial['scope'], $ready['scope']);
        self::assertSame('Test Printer (ICT Staff)', $ready['rows'][2]['status_by']);
        self::assertSame(['STATUS', 'Printed', 'Printed'], array_column($values, 6));
        [$values[1], $values[2]] = [$values[2], $values[1]];
        $printed = $save('#ffff00');
        self::assertSame('Test Printer (ICT Staff)', $printed['rows'][3]['status_by']);
        self::assertNotEmpty($printed['rows'][2]['status_at']);
        $writeAttempted = false;
        try {
            \App\Services\IdPrintStatus::save($printed, [2 => 'ready_to_print'], 6, static function () use (&$writeAttempted): void {
                $writeAttempted = true;
            });
            self::fail('A different staff member changed the current print status.');
        } catch (DomainException $error) {
            self::assertStringContainsString('staff member who set the current print status', $error->getMessage());
        }
        self::assertFalse($writeAttempted);
        \App\Services\IdPrintStatus::save($printed, [2 => 'printed'], 6, static fn () => null);
        self::assertSame(2, $history->countForUser(5, 2));
        self::assertSame(0, $history->countForUser(6, 2));
        self::assertSame([], $history->forUser(5, 3));
        self::assertSame(4, $db->table('status_logs')->countAllResults());
        self::assertSame(0, $db->table('students')->countAllResults());
        self::assertSame(0, $db->table('completed_id_records')->countAllResults());
        $page = $this->get('staff/my-task?type=completed');
        $page->assertSee('ID Tasks (2)');
        self::assertSame(4, substr_count($page->response()->getBody(), 'data-modal-open="id-task-details"'));
        $page->assertSee('Reyes, Jan');
        $page->assertSee('Printed');
        $printId = $printed['rows'][3]['print_id'];
        self::assertSame(2, substr_count($page->response()->getBody(), 'staff/ids?highlight=sheet-' . $printId . '"'));
        self::assertNull($history->printTarget($printId, 6, 2));
        self::assertNull($history->printTarget($printId, 5, 3));
        $target = $history->printTarget($printId, 5, 2);
        $read();
        $located = $sheets->preview(array_replace($source, ['tab' => "IDs '26"]), 2, 'test-only', $tabs, $target);
        self::assertSame('Roster', $located['tab']);
        self::assertSame($printId, $located['rows'][3]['print_id']);
        self::assertNull(\App\Services\IdPrintStatus::printTab($target, $located['link'], 'different_file', $tabs));
        self::assertNull(\App\Services\IdPrintStatus::printTab($target, $located['link'], $source['sheet'], [9 => "IDs '26"]));
        $this->get('staff/my-task')->assertDontSee('ID-PRINT-');
        $save('#ffffff');
        self::assertSame(['STATUS', '', ''], array_column($values, 6));
        self::assertSame(0, $history->countForUser(5, 2));
        self::assertSame(6, $db->table('status_logs')->countAllResults());
        $clearRequests = json_decode((string) $handler->getLastRequest()->getBody(), true)['requests'];
        $clearCell = array_values(array_filter(array_column($clearRequests, 'updateCells'), static fn ($update) =>
            $update['start']['rowIndex'] === 1 && $update['start']['columnIndex'] === 6))[0];
        self::assertNull($clearCell['rows'][0]['values'][0]['userEnteredValue']);
        self::assertSame('#ffffff', \App\Services\IdSheetFormat::read($clearCell['rows'][0]['values'][0]['userEnteredFormat'])['backgroundColor']);
        $statuses = $db->table('id_sheet_statuses')->orderBy('student_no')->get()->getResultArray();
        self::assertSame(['cleared', 'cleared'], array_column($statuses, 'status'));
    }

    public function testIdRequestStatusChangesBelongToTheCurrentSetterOrAssignedStaff(): void
    {
        $db = db_connect();
        $requestId = 7001;
        $db->table('status_logs')->insert([
            'entity_type' => 'id_request', 'entity_id' => $requestId, 'from_status' => null,
            'to_status' => 'submitted', 'user_id' => null,
        ]);
        $service = new IdManagementService();
        $ownerGuard = new \ReflectionMethod(IdManagementService::class, 'assertStatusOwner');
        $ownerGuard->setAccessible(true);

        try {
            $ownerGuard->invoke($service, ['id' => $requestId, 'status' => 'submitted'], 6, false);
            self::fail('A non-assigned staff member made the first status change.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('currently assigned staff member', $error->getMessage());
        }
        $ownerGuard->invoke($service, ['id' => $requestId, 'status' => 'submitted'], 5, true);

        $db->table('status_logs')->insert([
            'entity_type' => 'id_request', 'entity_id' => $requestId, 'from_status' => 'submitted',
            'to_status' => 'verified', 'user_id' => 5,
        ]);
        try {
            $ownerGuard->invoke($service, ['id' => $requestId, 'status' => 'verified'], 6, true);
            self::fail('A different staff member changed a status set by another staff member.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('staff member who set this request status', $error->getMessage());
        }
        $ownerGuard->invoke($service, ['id' => $requestId, 'status' => 'verified'], 5, false);
    }

    public function testPrintReferenceOpensVerifiedTabOrFallsBackToOwnHistory(): void
    {
        $this->signIn('id_staff');
        $db = db_connect();
        $db->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $db->table('id_sheet_statuses')->insert([
            'registration_link_id' => 1, 'campus_id' => 2, 'student_no' => '001-23', 'student_name' => 'Reyes, Jan',
            'worksheet' => hash('sha256', '1:2:test_sheet_123:0'), 'changed_by' => 5,
            'changed_at' => '2026-12-23 09:00:00', 'status' => 'printed',
        ]);
        $id = $db->insertID();
        $url = 'staff/ids?highlight=sheet-' . $id;
        $fallback = site_url('staff/my-task?type=completed&highlight=sheet-' . $id . '&highlight_type=completed_id');
        $this->get($url)->assertRedirectTo($fallback);
        $this->mockSheetSession(['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => "IDs '26"], true);
        $values = [
            ['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER', 'STATUS'],
            ['MAIN', '001-23', 'Reyes', 'BSIT', 'Jan', '09123456789', 'Printed'],
        ];
        $handler = new MockHandler([$this->tabsResponse(), new Response(200, [], json_encode(['values' => $values]))]);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $page = new \App\Controllers\Staff\IdController(sheets: $sheets);
        $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
        $request->method('getGet')->willReturnCallback(static fn ($key) => $key === 'highlight' ? 'sheet-' . $id : null);
        $page->initController($request, service('response'), service('logger'));
        self::assertStringContainsString('"print_id":' . $id, $page->index());
        self::assertSame('Roster', session('id_sheet_source')['tab']);
        $values[1][6] = 'Ready to print';
        $handler->append($this->tabsResponse(), new Response(200, [], json_encode(['values' => $values])));
        self::assertSame($fallback, $page->index()->getHeaderLine('Location'));
        $db->table('users')->insert(['id' => 6, 'username' => 'other-printer']);
        $db->table('id_sheet_statuses')->where('id', $id)->update(['changed_by' => 6]);
        self::assertSame(site_url('staff/my-task?type=completed'), $page->index()->getHeaderLine('Location'));
    }

    public function testFullPageOfPrintColorsIsBoundedAndCannotIncludeValueChanges(): void
    {
        $this->signIn('ict');
        $values = [['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER', 'STATUS']];
        $changes = $data = [];
        foreach (range(2, 101) as $line) {
            $values[] = $row = ['MAIN', 'S-' . $line, 'Cruz', 'BSIT', 'Sam', '09123456789'];
            $cells = array_map(static fn ($text) => ['formattedValue' => $text], $row);
            $data[] = ['startRow' => $line - 1, 'rowData' => [['values' => $cells]]];
            foreach (['campus', 'student_no', 'last_name', 'program_strand', 'first_name', 'contact_no', 'status'] as $field) {
                $changes[] = compact('line', 'field') + ['format' => ['backgroundColor' => '#ffff00']];
            }
        }
        $read = static fn () => new Response(200, [], json_encode(['values' => $values]));
        $handler = new MockHandler([
            $this->tabsResponse(), $read(), $this->tabsResponse(), $read(),
            new Response(200, [], json_encode(['sheets' => [['properties' => ['sheetId' => 0], 'data' => $data]]])),
            new Response(200, [], json_encode(['spreadsheetId' => 'test_sheet_123', 'replies' => array_fill(0, 700, [])])),
        ]);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $source = $sheets->source(1, 'test_sheet_123', '', 2);
        $preview = $sheets->preview($source, 2, 'test-only');
        foreach ([['line' => 102], ['field' => 'middle_name', 'value' => 'New'], ['field' => 'middle_name', 'format' => ['bold' => true]]] as $invalid) {
            try {
                $sheets->editCells($source, 2, 'test-only', $preview['fingerprint'], [...$changes, $invalid + $changes[0]]);
                self::fail('Invalid large print batch was accepted.');
            } catch (DomainException $error) {
                self::assertStringContainsString('100 rows of print colors', $error->getMessage());
                self::assertSame(4, $handler->count());
            }
        }
        $sheets->editCells($source, 2, 'test-only', $preview['fingerprint'], $changes);
        self::assertSame(100, (new \App\Models\CompletedIdRecordModel())->countForUser(5, 2));
        self::assertSame(100, db_connect()->table('status_logs')->where('to_status', 'printed')->countAllResults());
    }

    public function testPrintLegendProtectsAmbiguousAndUnrelatedRows(): void
    {
        $mark = ['line' => 2, 'field' => 'student_no', 'format' => ['backgroundColor' => '#ffff00']];
        $row = ['student_no' => 'ID-1'];
        $blue = ['line' => 2, 'field' => 'last_name', 'format' => ['backgroundColor' => '#87ceeb']];
        foreach ([
            [[$mark], [2 => $row, 4 => ['student_no' => 'id-1']]],
            [[$mark], [2 => ['student_no' => '']]],
            [[$mark], [2 => $row + ['status' => 'Released']]],
            [[$mark, $blue], [2 => $row]],
        ] as [$changes, $rows]) {
            try {
                \App\Services\IdPrintStatus::changes($changes, $rows);
                self::fail('Expected a protected print status.');
            } catch (DomainException $error) {
                self::assertStringContainsString('row 2', strtolower($error->getMessage()));
            }
        }
        self::assertSame([], \App\Services\IdPrintStatus::changes([
            ['line' => 2, 'format' => ['color' => '#ffff00', 'backgroundColor' => '#ffcc00']],
        ], [2 => $row]));
        self::assertSame([2 => true, 3 => true, 4 => true, 5 => true], \App\Services\IdPrintStatus::invalidStudentNumberRows([
            2 => ['student_no' => 'ID-1'],
            3 => ['student_no' => ''],
            4 => ['student_no' => 'NO-DIGITS'],
            5 => ['student_no' => 'id-1'],
            6 => ['student_no' => '2027/003'],
        ]));
    }

    public function testPrintStatusErrorExplainsWhyTheStudentNumberIsInvalid(): void
    {
        $change = ['line' => 114, 'field' => 'student_no', 'format' => ['backgroundColor' => '#ffff00']];
        $cases = [
            [[114 => ['student_no' => '']], 'Row 114 has a blank student number.'],
            [[114 => ['student_no' => 'NO-DIGITS']], 'Row 114 has an invalid student number format. Start with a letter or digit, include at least one digit, and use only letters, digits, spaces, periods, slashes, underscores, or hyphens.'],
            [[114 => ['student_no' => str_repeat('1', 51)]], 'Row 114 has a student number longer than the 50-character limit.'],
            [
                [70 => ['student_no' => '26812'], 114 => ['student_no' => '26812']],
                'Row 114 has a duplicate student number; the same number also appears in row 70.',
            ],
        ];

        foreach ($cases as [$rows, $expected]) {
            try {
                \App\Services\IdPrintStatus::changes([$change], $rows);
                self::fail('An invalid student number was accepted for print status.');
            } catch (DomainException $error) {
                self::assertSame($expected, $error->getMessage());
            }
        }
    }

    public function testWrongStudentNumberActionQueuesNoticeToTheRowEmail(): void
    {
        $this->signIn('ict');
        $db = db_connect();
        $db->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => 'Roster'];
        $this->mockSheetSession($source, true);
        $values = [
            ['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER', 'EMAIL ADDRESS'],
            ['MAIN', 'NO-DIGITS', 'Reyes', 'BSIT', 'Jan', '09123456789', 'student@example.test'],
        ];
        $read = static fn () => new Response(200, [], json_encode(['values' => $values]));
        $handler = new MockHandler([
            $this->tabsResponse(), $read(), $this->tabsResponse(), $read(),
        ]);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $preview = $sheets->preview($source, 2, 'test-only');
        self::assertTrue($preview['rows'][2]['wrong_input']);
        session()->set('id_sheet_preview', $preview['fingerprint']);
        $db->query('CREATE TABLE ' . $db->prefixTable('email_notification_queue') . ' (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NULL, recipient_email TEXT NULL,
            recipient_name TEXT NULL, notification_type TEXT NOT NULL, payload TEXT NOT NULL,
            status TEXT NOT NULL, attempts INTEGER NOT NULL, available_at TEXT NOT NULL,
            reserved_at TEXT NULL, sent_at TEXT NULL, last_error TEXT NULL, created_at TEXT NULL, updated_at TEXT NULL
        )');
        try {
            $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
            $request->method('getPost')->willReturnCallback(static fn ($key) => match ($key) {
                'line' => '2', 'preview' => $preview['fingerprint'], default => null,
            });
            $controller = new \App\Controllers\Staff\IdSheetController(sheets: $sheets);
            $controller->initController($request, service('response'), service('logger'));
            $response = $controller->sendWrongInput();

            self::assertSame(200, $response->getStatusCode());
            self::assertTrue(json_decode($response->getBody(), true)['success']);
            $job = $db->table('email_notification_queue')->get()->getRowArray();
            self::assertSame('student@example.test', $job['recipient_email']);
            self::assertSame('wrong_input', $job['notification_type']);
            self::assertSame('pending', $job['status']);
        } finally {
            $db->query('DROP TABLE IF EXISTS ' . $db->prefixTable('email_notification_queue'));
        }
    }

    public function testReadySheetDetailsReadOnlyMatchingStudentAndFallBackToSavedData(): void
    {
        $this->signIn('id_staff');
        $db = db_connect();
        $db->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $db->table('id_sheet_statuses')->insert([
            'registration_link_id' => 1, 'campus_id' => 2, 'student_no' => '001-23', 'student_name' => 'Reyes, Jan',
            'worksheet' => hash('sha256', '1:2:test_sheet_123:0'), 'changed_by' => 5,
            'changed_at' => '2026-12-23 09:00:00', 'status' => 'ready_to_print',
        ]);
        $this->get('staff/ids?highlight=sheet-1')->assertRedirectTo(site_url('staff/my-task?type=id_request&highlight=sheet-1&highlight_type=ready_id'));
        $response = $this->get('staff/my-task/id-details/sheet/1');
        $response->assertOK();
        $saved = json_decode($response->response()->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Ready to print', $saved['sections']['ID record']['Status']);
        self::assertSame('Reyes, Jan', $saved['sections']['Student information']['Full name']);
        self::assertNotEmpty($saved['notice']);
        $source = ['linkId' => 1, 'sheet' => 'test_sheet_123', 'tab' => "IDs '26"];
        $this->mockSheetSession($source, true);
        $values = [
            ['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER', 'STATUS', 'ADDRESS', 'PHOTO', 'SIGNATURE', 'QR'],
            ['MAIN', '002-23', 'Other', 'BSIT', 'Sam', '09125555555', 'Ready to print', 'Other address'],
            ['MAIN', '001-23', 'Reyes', 'BSIT', 'Jan', '09123456789', 'Ready to print', 'Sample address', 'photo.png', 'signature.png', 'test-qr'],
        ];
        $handler = new MockHandler([$this->tabsResponse(), new Response(200, [], json_encode(['values' => $values]))]);
        $service = new \App\Services\IdTaskDetails(sheets: new \App\Services\GoogleIdSheet(new Client(['handler' => $handler])));
        $details = $service->forCurrentUser('sheet', 1);
        self::assertSame('', $details['notice']);
        self::assertSame('Sample address', $details['sections']['Contact information']['Address']);
        self::assertSame('test-qr', $details['sections']['ID and release information']['QR code']);
        self::assertSame('Roster', $details['sections']['ID record']['Worksheet']);
        self::assertSame($source, session('id_sheet_source'));
        self::assertStringNotContainsString('Other address', json_encode($details));
        $db->table('users')->insert(['id' => 6, 'username' => 'other-printer']);
        $db->table('id_sheet_statuses')->where('id', 1)->update(['changed_by' => 6]);
        $this->get('staff/my-task/id-details/sheet/1')->assertStatus(404);
    }

    public function testReadyLocalTaskUsesLatestActorWithoutDuplicatingAnAssignment(): void
    {
        $this->signIn('id_staff');
        $db = db_connect();
        $db->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $db->table('students')->insert(['campus_id' => 2, 'student_no' => '123', 'first_name' => 'Jo', 'last_name' => 'Cruz']);
        $db->table('id_requests')->insert(['student_id' => 1, 'type' => 'new', 'reference_no' => 'ID-LOCAL-READY', 'status' => 'verified']);
        $logs = new \App\Models\StatusLogModel();
        $logs->record('id_request', 1, 'verified', 'submitted', 5);
        $queue = $this->get('staff/my-task?type=id_request');
        $queue->assertSee('Ready to print');
        $this->get('staff/my-task/id-details/request/1')->assertOK();
        $logs->record('id_request', 1, 'verified', 'submitted', 6);
        $this->get('staff/my-task?type=id_request')->assertDontSee('ID-LOCAL-READY');
        $this->get('staff/my-task/id-details/request/1')->assertStatus(404);
        $logs->record('id_request', 1, 'verified', 'submitted', 5);
        $db->table('task_assignments')->insert([
            'request_id' => 1, 'request_type' => 'id_request', 'assignment_stage' => 'staff',
            'assigned_to_user_id' => 5, 'assigned_by_user_id' => 5, 'assigned_at' => '2024-06-01 08:30:00',
        ]);
        $queue = $this->get('staff/my-task?type=id_request');
        self::assertSame(1, substr_count($queue->response()->getBody(), 'data-modal-open="id-task-details"'));
        $db->table('students')->where('id', 1)->update(['campus_id' => 3]);
        $this->get('staff/my-task?type=id_request')->assertDontSee('ID-LOCAL-READY');
        $this->get('staff/my-task/id-details/request/1')->assertStatus(404);
    }

    public function testLocalQueuePrintHistoryUsesActorAndCampus(): void
    {
        $this->signIn('id_staff');
        $db = db_connect();
        $db->table('staff_profiles')->insert(['user_id' => 5, 'campus_id' => 2]);
        $db->table('students')->insert(['campus_id' => 2, 'student_no' => '123', 'first_name' => 'Jo', 'last_name' => 'Cruz']);
        $db->table('id_requests')->insert(['student_id' => 1, 'type' => 'new', 'reference_no' => 'ID-PRINT-LOCAL', 'status' => 'printed']);
        $logs = new \App\Models\StatusLogModel();
        $db->table('auth_groups_users')->insert(['user_id' => 5, 'group' => 'id_staff']);
        $db->table('users')->where('id', 5)->update(['full_name' => 'Local Printer']);
        $logs->record('id_request', 1, 'verified', 'submitted', 6);
        $logs->record('id_request', 1, 'printed', 'verified', 5);
        self::assertSame('form-test', $logs->idPrintAuthors([1])[1]['username']);
        self::assertSame('Local Printer (ID Staff)', staff_account_label($logs->idPrintAuthors([1])[1]));
        $history = new \App\Models\CompletedIdRecordModel();
        self::assertCount(1, $history->requestPrints(5, 2, []));
        self::assertSame([], $history->requestPrints(5, 3, []));
        self::assertSame([], $history->requestPrints(6, 2, []));
        $page = $this->get('staff/my-task?type=completed');
        $page->assertSee('ID-PRINT-LOCAL');
        self::assertSame(2, substr_count($page->response()->getBody(), 'staff/ids?highlight=1&amp;view=queue'));
        $page->assertSee('ID Tasks (1)');
    }

    public function testSyncOnlyReturnsCampusRowsAndVisibleFormats(): void
    {
        $this->signIn('ict');
        $values = [
            ['CAMPUS', 'ID NUMBER', 'LASTNAME', 'COURSE', 'FIRST NAME', 'CONTACT NUMBER'],
            ['MAIN', '001-23', 'Reyes', 'BSIT', 'Jan', '09123456789'],
            ['UNKNOWN', '002-23', 'Smith', 'BSIT', 'Jo', '09123456789'],
        ];
        $cells = array_map(static fn ($text) => ['formattedValue' => $text], $values[1]);
        $cells[2]['effectiveFormat'] = [
            'backgroundColorStyle' => ['rgbColor' => ['red' => 1, 'green' => 0.8]],
            'textFormat' => ['bold' => true, 'foregroundColorStyle' => ['rgbColor' => ['blue' => 1]]],
        ];
        $cells[3] = [
            'formattedValue' => '30.00%', 'effectiveValue' => ['numberValue' => 0.3],
            'effectiveFormat' => ['numberFormat' => ['type' => 'PERCENT', 'pattern' => '0.00%']],
        ];
        $values[1][3] = '30.00%';
        $grid = ['properties' => ['sheetId' => 0], 'data' => [['startRow' => 1, 'rowData' => [['values' => $cells]]]]];
        $read = fn () => new Response(200, [], json_encode(['values' => $values]));
        $format = fn () => new Response(200, [], json_encode(['sheets' => [$grid]]));
        $handler = new MockHandler([
            $this->tabsResponse(), $read(), $this->tabsResponse(), $read(), $format(),
            $this->tabsResponse(), $read(), $format(), $this->tabsResponse(), $read(),
        ]);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        $source = $sheets->source(1, 'test_sheet_123', '', 2);
        $preview = $sheets->preview($source, 2, 'test-only');
        $this->mockSheetSession($source);
        foreach (['initial', 'unchanged', 'different-tab'] as $case) {
            $request = $this->createMock(\CodeIgniter\HTTP\IncomingRequest::class);
            $request->method('getPost')->willReturnCallback(static fn ($key) => match ($key) {
                'lines' => '[2,3]', 'scope' => $case === 'different-tab' ? 'old' : $preview['scope'],
                'preview' => $case === 'initial' ? 'old' : $preview['fingerprint'],
            });
            $controller = new \App\Controllers\Staff\IdSheetController(sheets: $sheets);
            $controller->initController($request, service('response'), service('logger'));
            $response = $controller->sync();
            $payload = json_decode($response->getBody(), true);
            if ($case === 'different-tab') {
                self::assertSame(409, $response->getStatusCode());
                self::assertArrayNotHasKey('rows', $payload);
                continue;
            }
            self::assertSame(200, $response->getStatusCode());
            self::assertSame($case === 'initial', isset($payload['rows']));
            self::assertStringNotContainsString('002-23', $response->getBody());
            self::assertStringNotContainsString('A3:Z3', rawurldecode($handler->getLastRequest()->getUri()->getQuery()));
            self::assertSame('#ffcc00', $payload['formats'][2]['last_name']['backgroundColor']);
            self::assertSame('#0000ff', $payload['formats'][2]['last_name']['color']);
            self::assertTrue($payload['formats'][2]['last_name']['bold']);
            self::assertSame('0.3', $payload['formats'][2]['program_strand']['rawNumber']);
            self::assertSame('30.00%', $payload['formats'][2]['program_strand']['formattedNumber']);
            self::assertSame($preview['fingerprint'], session('id_sheet_preview'));
        }
    }

    public function testSheetRejectsWrongCampusUntrustedUrlAndRedirects(): void
    {
        $handler = new MockHandler([new Response(302, ['Location' => 'https://invalid.example'])]);
        $sheets = new \App\Services\GoogleIdSheet(new Client(['handler' => $handler]));
        foreach ([[3, 'test_sheet_123'], [2, 'https://docs.google.com.invalid/spreadsheets/d/test_sheet_123/edit']] as [$campus, $url]) {
            try {
                $sheets->source(1, $url, '', $campus);
                self::fail('Invalid sheet or campus accepted');
            } catch (DomainException) {
                self::assertCount(1, $handler);
            }
        }
        $source = $sheets->source(1, 'https://docs.google.com/spreadsheets/d/test_sheet_123/edit#gid=0', '', 2);
        self::assertSame('test_sheet_123', $source['sheet']);
        $this->expectException(DomainException::class);
        $sheets->preview($source, 2, 'test-only');
    }

    public function testDirectorSeesFormMonitoring(): void
    {
        $this->signIn('ict_director');
        $page = $this->get('staff/links');
        $page->assertSee('Refresh responses');
        $page->assertSee('Google Forms responder link');
    }

    public function testUnrelatedStaffCannotImportOrRefresh(): void
    {
        $this->signIn('staff');
        $this->get('staff/my-task/completed-ids/template')->assertRedirect();
        foreach (['staff/my-task/completed-ids', 'staff/links/1/refresh', 'staff/ids/google/connect'] as $path) {
            $this->withHeaders([csrf_header() => csrf_hash()])->post($path)->assertRedirect();
        }
        $postRoutes = array_keys(service('routes')->loadRoutes()->getRoutes('POST'));
        self::assertNotContains('staff/ids', $postRoutes);
        self::assertNotContains('staff/ids/google/import', $postRoutes);
        self::assertSame(0, db_connect()->table('students')->countAllResults());
    }
}
