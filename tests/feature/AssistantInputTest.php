<?php

declare(strict_types=1);

use App\Controllers\AssistantController;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/** @internal */
final class AssistantInputTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $settingsHandlers;

    protected function setUp(): void
    {
        parent::setUp();
        $settings = config('Settings');
        $this->settingsHandlers = $settings->handlers;
        $settings->handlers = ['array'];
        Services::resetSingle('settings');
        $this->withRoutes([['post', 'assistant/faq', '\\' . AssistantController::class . '::faq']]);
    }

    protected function tearDown(): void
    {
        config('Settings')->handlers = $this->settingsHandlers;
        Services::resetSingle('settings');
        parent::tearDown();
    }

    public function testFormFieldsReachAssistantValidation(): void
    {
        $result = $this
            ->withHeaders(['Content-Type' => 'application/x-www-form-urlencoded', csrf_header() => csrf_hash()])
            ->withBody('question=')
            ->post('assistant/faq', ['question' => '']);

        $result->assertStatus(422);
        $result->assertJSONFragment(['success' => false, 'message' => 'Enter a message of 1 to 1000 characters.']);
    }

    public function testJsonConversationHistoryStillReachesAssistantValidation(): void
    {
        $result = $this->withHeaders([csrf_header() => csrf_hash()])->withBodyFormat('json')->post('assistant/faq', [
            'question' => 'How do I track my request?',
            'history' => [['role' => 'user', 'text' => 'Earlier question']],
        ]);

        $result->assertStatus(422);
        $result->assertJSONFragment([
            'success' => false,
            'message' => 'Conversation history is invalid. Start a new chat and try again.',
        ]);
    }
}
