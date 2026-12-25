<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Cache\CacheInterface;
use Redis;
use Throwable;

/** Cache public dropdown values only. Campus access and validation always use the database. */
final class CampusDirectoryCache
{
    private const TTL = 300;

    public function __construct(private readonly ?CacheInterface $store = null)
    {
    }

    public function remember(callable $load): array
    {
        if ($this->store === null && ENVIRONMENT !== 'production') {
            return $load();
        }

        $key = 'ict_campuses_v1_' . hash('sha256', config('App')->baseURL);
        try {
            $store = $this->store ?? $this->connect();
            $value = $store->get($key);
            if (is_string($value)) {
                $rows = json_decode($value, true);
                if (is_array($rows) && array_is_list($rows)) {
                    return $rows;
                }
            }
        } catch (Throwable) {
            log_message('warning', 'Campus directory cache unavailable. Reading the database.');

            return $load();
        }

        $rows = $load();
        try {
            $value = json_encode($rows, JSON_THROW_ON_ERROR);
            if ($store instanceof Redis) {
                $store->setex($key, self::TTL, $value);
            } else {
                $store->save($key, $value, self::TTL);
            }
        } catch (Throwable) {
            log_message('warning', 'Could not cache the campus directory.');
        }

        return $rows;
    }

    private function connect(): CacheInterface|Redis
    {
        $host = trim((string) env('ICT_REDIS_HOST', ''));
        if ($host === '' || ! extension_loaded('redis')) {
            return service('cache');
        }

        // Keep Redis failures separate from sessions, throttles and the email worker.
        $redis = new Redis();
        $redis->connect($host, (int) env('ICT_REDIS_PORT', 6379), 0.2, null, 0, 0.2);
        $password = (string) env('ICT_REDIS_PASSWORD', '');
        if ($password !== '' && ! $redis->auth($password)) {
            throw new \RuntimeException('Cache authentication failed.');
        }

        return $redis;
    }
}
