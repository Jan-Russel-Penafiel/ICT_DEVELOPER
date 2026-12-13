<?php

use App\Services\SystemAssistantService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SystemAssistantServiceTest extends CIUnitTestCase
{
    public function testFindsFaqsForRequestTrackingQuestions(): void
    {
        $faqs = (new SystemAssistantService())->relevantFaqs('How can I track my request status?');

        $this->assertNotEmpty($faqs);
        $this->assertSame('How do I track a request?', $faqs[0]['question']);
        $this->assertSame('track', $faqs[0]['path']);
    }

    public function testDoesNotInventFaqMatchesForUnrelatedQuestions(): void
    {
        $this->assertSame([], (new SystemAssistantService())->relevantFaqs('What is the weather tomorrow?'));
    }

    public function testFindsSkSUAndIctDepartmentFaqs(): void
    {
        $service = new SystemAssistantService();

        $this->assertSame(
            'Where is SKSU ICT located and how can I contact the office?',
            $service->relevantFaqs('Where is the SKSU ICT Department?')[0]['question']
        );
        $this->assertSame(
            'What is the SKSU-IOMS Service Portal?',
            $service->relevantFaqs('What is this SKSU system?')[0]['question']
        );
    }

    public function testProvidesTheSystemFaqCatalogForGroundedAnswers(): void
    {
        $knowledge = (new SystemAssistantService())->faqKnowledge();
        $questions = array_column($knowledge, 'question');

        $this->assertContains('What services are available?', $questions);
        $this->assertContains('How do I submit a password-reset request?', $questions);
        $this->assertSame(['question', 'answer'], array_keys($knowledge[0]));

        $faqByQuestion = array_column($knowledge, null, 'question');
        $this->assertStringContainsString(
            'password-reset requests',
            $faqByQuestion['What is the SKSU-IOMS Service Portal?']['answer']
        );
        $this->assertStringContainsString(
            'password-reset requests',
            $faqByQuestion['What services are available?']['answer']
        );
        $this->assertStringContainsString(
            'privacy inquiries',
            $faqByQuestion['How do I contact the ICT office?']['answer']
        );
        $this->assertStringNotContainsString(
            'Registrar',
            $faqByQuestion['How do I register for a Campus ID?']['answer']
        );
    }

    public function testBuildsAFallbackAnswerFromRelevantFaqs(): void
    {
        $service = new SystemAssistantService();
        $faqs = $service->relevantFaqs('How do I contact the ICT office by email?');

        $this->assertGreaterThan(1, count($faqs));
        $this->assertSame(
            implode(' ', array_column($faqs, 'answer')),
            $service->faqFallbackAnswer($faqs)
        );
    }
}
