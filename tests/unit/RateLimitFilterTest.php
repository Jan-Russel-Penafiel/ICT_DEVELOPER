<?php

declare(strict_types=1);

use App\Filters\RateLimitFilter;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Throttle\ThrottlerInterface;
use Config\Services;

/** @internal */
final class RateLimitFilterTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        RateLimitFilter::$enforceInTesting = true;
    }

    protected function tearDown(): void
    {
        RateLimitFilter::$enforceInTesting = false;
        Services::resetSingle('throttler');
        parent::tearDown();
    }

    public function testRejectedPostReturns429ForBrowsersAndJsonClients(): void
    {
        $throttler = $this->createMock(ThrottlerInterface::class);
        $throttler->expects($this->exactly(2))->method('check')->willReturn(false);
        $throttler->method('getTokenTime')->willReturn(7);
        Services::injectMock('throttler', $throttler);

        $filter = new RateLimitFilter();
        $request = Services::incomingrequest(null, false)->setMethod('POST');
        $response = $filter->before($request, ['15', '60', 'public_portal']);
        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame('7', $response->getHeaderLine('Retry-After'));
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));

        $request->setHeader('Content-Type', 'application/json');
        $response = $filter->before($request, ['10', '60', 'public_assistant']);
        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame(7, json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR)['retry_after']);
    }

    public function testViewingPublicFormDoesNotConsumeSubmissionBudget(): void
    {
        $throttler = $this->createMock(ThrottlerInterface::class);
        $throttler->expects($this->never())->method('check');
        Services::injectMock('throttler', $throttler);

        $request = Services::incomingrequest(null, false)->setMethod('GET');
        $this->assertNull((new RateLimitFilter())->before($request, ['15', '60', 'public_portal']));
    }
}
