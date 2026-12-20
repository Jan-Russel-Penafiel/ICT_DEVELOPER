<?php

declare(strict_types=1);

use App\Services\RequestFields;
use App\Services\ServiceRequestForm;
use App\Validation\PortalRules;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

final class PortalInputTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $handlers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handlers = config('Settings')->handlers;
        config('Settings')->handlers = ['array'];
        Services::resetSingle('settings');
    }

    protected function tearDown(): void
    {
        config('Settings')->handlers = $this->handlers;
        Services::resetSingle('settings');
        parent::tearDown();
    }

    public function testResetRejectsInvalidIdentityAndContactBeforeCreatingAnAccount(): void
    {
        $response = $this->withHeaders([csrf_header() => csrf_hash()])->post('reset-request', [
            'student_no' => '<script>', 'contact' => 'no phone or email',
            'requester_name' => '1234', 'account_email' => 'invalid',
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('errors');
        self::assertEqualsCanonicalizing(['student_no', 'contact', 'requester_name', 'account_email'], array_keys(session('errors')));
    }

    public function testRegistrationRequiresExplicitConsent(): void
    {
        $this->withHeaders([csrf_header() => csrf_hash()])->post('register/example', [
            'first_name' => 'José', 'last_name' => "D'Angelo", 'middle_name' => '',
            'student_no' => '2026-0021', 'program_strand' => 'BS IT', 'section' => 'A',
            'year_level' => '1', 'contact_no' => '+63 (917) 123-4567', 'email' => '',
            'account_email' => 'student@sksu.edu.ph', 'consent' => '0',
        ])->assertSessionHas('errors');
        self::assertSame(['consent'], array_keys(session('errors')));
    }

    public function testRepairRejectsInvalidFlagsAndMissingOtherDescription(): void
    {
        $data = [
            'office' => 'Library', 'client_name' => 'María Cruz', 'contact_number' => '123',
            'account_email' => 'staff@sksu.edu.ph', 'service_description' => "Line one\nLine two",
        ];
        $this->withHeaders([csrf_header() => csrf_hash()])->post('repair-request', $data + [
            'service_type_network' => 'yes', 'is_priority' => '3', 'schedule' => str_repeat('a', 256),
        ])->assertSessionHas('errors');
        self::assertEqualsCanonicalizing(['service_type_network', 'is_priority', 'schedule'], array_keys(session('errors')));
        $this->withHeaders([csrf_header() => csrf_hash()])->post('repair-request', $data + [
            'service_type_others' => '1',
        ])->assertSessionHas('error', 'Specify the other type of service.');
        self::assertNotNull(ServiceRequestForm::categoryError([]));
        self::assertNull(ServiceRequestForm::categoryError(['service_type_network' => '1']));
    }

    public function testMalformedFieldsAreRejectedBeforeCastingOrFlashing(): void
    {
        foreach ([['account_email' => ['x']], ['student_no' => "AB\n123"], ['office' => "\u{00a0}"], ['campus_id' => '-1']] as $data) {
            $this->withHeaders([csrf_header() => csrf_hash()])->post('replacement-request', $data)
                ->assertSessionHas('error');
            self::assertNull(session('_ci_old_input'));
        }
        $this->get('track', ['ref' => ['x']])->assertStatus(400);
        $this->get('id', ['ref' => 'ID-' . str_repeat('0', 31)])->assertStatus(400);
    }

    public function testInvalidJsonFieldTypesGetAJsonValidationResponse(): void
    {
        $this->withHeaders([csrf_header() => csrf_hash()])->withBodyFormat('json')
            ->post('assistant/faq', ['question' => ['wrong shape']])
            ->assertStatus(422);
    }

    public function testRegistrationWindowsRequireCalendarDatesAndValidYearRanges(): void
    {
        $data = [
            'campus_id' => '1', 'school_year' => '2026 - 2027', 'opens_at' => '2026-01-01T09:30',
            'closes_at' => '2026-01-02T12:00', 'release_date' => '2026-01-05',
        ];
        $validator = Services::validation(null, false)->setRules(PortalRules::LINK);
        self::assertTrue($validator->run($data), implode(', ', $validator->getErrors()));
        foreach (['school_year' => '2026 - 2029', 'opens_at' => 'tomorrow', 'closes_at' => '2026-04-31T10:30',
            'release_date' => '2026-02-29', 'campus_id' => '0'] as $field => $badValue) {
            $validator->reset()->setRules(PortalRules::LINK);
            self::assertFalse($validator->run([$field => $badValue] + $data));
            self::assertArrayHasKey($field, $validator->getErrors());
        }
    }

    public function testFieldFormatsAndBoundaries(): void
    {
        $rules = new PortalRules();
        self::assertTrue($rules->personName('María-José O’Neil'));
        self::assertTrue($rules->phoneNumber('+63 917 123 4567'));
        self::assertTrue($rules->emailOrPhone('name+tag@example.org'));
        self::assertTrue($rules->emailOrPhone('123'));
        self::assertTrue($rules->emailDomain('sksu.edu.ph'));
        self::assertFalse($rules->emailDomain('https://sksu.edu.ph'));
        self::assertFalse($rules->emailDomain('a..b'));
        foreach (['12', '++63912345', '091x123', '1234567890123456', '123)'] as $number) {
            self::assertFalse($rules->phoneNumber($number));
        }
        foreach (['0', '10.01', '99999999.99'] as $amount) {
            self::assertTrue($rules->moneyAmount($amount));
        }
        foreach (['-1', '1.222', '100000000', '1e2'] as $amount) {
            self::assertFalse($rules->moneyAmount($amount));
        }
        foreach ([false, 0, -1, '1.1', '4294967296', ['1']] as $id) {
            self::assertFalse(PortalRules::validId($id));
        }
    }

    public function testRequiredCustomAnswersCannotBeInvisible(): void
    {
        $fields = RequestFields::definitions([['label' => 'Location', 'type' => 'text', 'required' => '1']]);
        $this->expectException(DomainException::class);
        RequestFields::answers($fields, ["\u{200b}"]);
    }
}
