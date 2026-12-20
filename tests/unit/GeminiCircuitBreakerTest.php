<?php

declare(strict_types=1);

use App\Services\GeminiCircuitBreaker;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockCache;

final class GeminiCircuitBreakerTest extends CIUnitTestCase
{
    public function testFailuresAreSharedAndSuccessResetsCounter(): void
    {
        $cache = new MockCache();
        $breaker = new GeminiCircuitBreaker($cache);
        $breaker->failure();
        $breaker->failure();
        $this->assertFalse($breaker->isOpen());
        $breaker->success();
        $breaker->failure();
        $this->assertFalse($breaker->isOpen());
        $breaker->failure();
        $breaker->failure();
        $this->assertTrue((new GeminiCircuitBreaker($cache))->isOpen());
        $cache->clean();
        $this->assertFalse($breaker->isOpen());
    }
}
