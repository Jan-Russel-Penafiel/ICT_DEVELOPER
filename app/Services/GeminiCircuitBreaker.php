<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Cache\CacheInterface;
use Throwable;

final class GeminiCircuitBreaker
{
    private const KEY = 'ict_gemini_failures';
    private const COOLDOWN = 60;
    private const THRESHOLD = 3;

    public function __construct(private readonly CacheInterface $cache)
    {
    }

    public function isOpen(): bool
    {
        return $this->failures() >= self::THRESHOLD;
    }

    public function failure(): void
    {
        try {
            $count = $this->failures() + 1;
            if ($count <= self::THRESHOLD && $this->cache->save(self::KEY, $count, self::COOLDOWN)
                && $count === self::THRESHOLD) {
                log_message('error', 'Gemini circuit opened for 60 seconds.');
            }
        } catch (Throwable) {
            log_message('error', 'Unable to update Gemini circuit state.');
        }
    }

    public function success(): void
    {
        try {
            $this->cache->delete(self::KEY);
        } catch (Throwable) {
            log_message('error', 'Unable to reset Gemini circuit state.');
        }
    }

    private function failures(): int
    {
        try {
            return (int) $this->cache->get(self::KEY);
        } catch (Throwable) {
            // The optional protection must not prevent a bounded request.
            return 0;
        }
    }
}
