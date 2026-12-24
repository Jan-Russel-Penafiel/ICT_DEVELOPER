<?php

declare(strict_types=1);

use App\Filters\RateLimitFilter;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockCache;
use CodeIgniter\Throttle\Throttler;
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

    public function testClockRollbackRepairsOnlyTheFutureBucketAndStillLimitsRequests(): void
    {
        $throttler = new Throttler(new MockCache());
        Services::injectMock('throttler', $throttler);
        $filter = new RateLimitFilter();
        $request = Services::incomingrequest(null, false)->setMethod('GET');
        $this->setPrivateProperty($request, 'path', 'auth/google/callback');
        $login = ['1', '60', 'auth_login'];
        $lookup = ['1', '60', 'public_lookup'];

        $throttler->setTestTime(1000);
        self::assertNull($filter->before($request, $lookup));
        $throttler->setTestTime(1000 + 255994);
        self::assertNull($filter->before($request, $login));
        $throttler->setTestTime(1000);
        self::assertNull($filter->before($request, $login));
        foreach ([$login, $lookup] as $scope) {
            $denied = $filter->before($request, $scope);
            self::assertSame(429, $denied->getStatusCode());
            self::assertSame('60', $denied->getHeaderLine('Retry-After'));
            self::assertStringContainsString('wait 60 seconds', $denied->getBody());
        }
        $throttler->setTestTime(1060);
        self::assertNull($filter->before($request, $login));
    }

    public function testFutureAccountTimestampRecoversWithoutBypassingIpBudget(): void
    {
        $throttler = new Throttler(new MockCache());
        Services::injectMock('throttler', $throttler);
        $filter = new RateLimitFilter();
        $request = Services::incomingrequest(null, false)->setMethod('POST');
        $request->setGlobal('post', ['email' => 'test@example.org']);
        $key = 'rl_acct_' . hash('sha256', 'auth_login|test@example.org');
        $throttler->setTestTime(300000);
        self::assertTrue($throttler->check($key, 2, 60, 1));
        $throttler->setTestTime(1000);
        self::assertNull($filter->before($request, ['1', '60', 'auth_login']));
        self::assertTrue($throttler->check($key, 2, 60, 1));
        self::assertFalse($throttler->check($key, 2, 60, 1));
        self::assertSame(429, $filter->before($request, ['1', '60', 'auth_login'])->getStatusCode());
    }

    public function testViewingPublicFormDoesNotConsumeSubmissionBudget(): void
    {
        $throttler = $this->createMock(ThrottlerInterface::class);
        $throttler->expects($this->never())->method('check');
        Services::injectMock('throttler', $throttler);

        $request = Services::incomingrequest(null, false)->setMethod('GET');
        $this->assertNull((new RateLimitFilter())->before($request, ['15', '60', 'public_portal']));
        $this->setPrivateProperty($request, 'path', 'login');
        $this->assertNull((new RateLimitFilter())->before($request, ['8', '60', 'auth_login']));
    }
}
