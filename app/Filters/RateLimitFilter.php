<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Throttle\Throttler;
use CodeIgniter\Throttle\ThrottlerInterface;
use Config\Services;

/**
 * Token-bucket rate limiter backed by CodeIgniter's Throttler service.
 *
 * Usage in routes or Config\Filters:
 *   'throttle:5,60'       -> 5 requests per 60 seconds per IP (+ target email on login)
 *   'throttle:10,60,form' -> 10 requests per 60 seconds scoped to bucket "form"
 */
final class RateLimitFilter implements FilterInterface
{
    public static bool $enforceInTesting = false;

    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (ENVIRONMENT === 'testing' && ! self::$enforceInTesting) {
            return null;
        }

        if (! $request instanceof IncomingRequest) {
            return null;
        }

        $capacity = isset($arguments[0]) && ctype_digit((string) $arguments[0])
            ? max(1, (int) $arguments[0])
            : 10;
        $seconds = isset($arguments[1]) && ctype_digit((string) $arguments[1])
            ? max(1, (int) $arguments[1])
            : 60;
        $scope = isset($arguments[2]) && trim((string) $arguments[2]) !== ''
            ? trim((string) $arguments[2])
            : strtolower($request->getMethod()) . ':' . trim($request->getUri()->getPath(), '/');

        // Loading a form is not a submission. Keep OAuth and lookup GETs limited.
        if ($request->is('get') && ($scope === 'public_portal'
            || ($scope === 'auth_login' && trim($request->getPath(), '/') === 'login'))) {
            return null;
        }

        $ip = (string) $request->getIPAddress();
        $throttler = Services::throttler();

        $ipKey = 'rl_ip_' . hash('sha256', $scope . '|' . $ip);
        $wait = $this->retryAfter($throttler, $ipKey, $capacity, $seconds);
        if ($wait > 0) {
            return $this->deny($request, $wait, $scope, $ip);
        }

        // Also throttle credential-stuffing targeting a single account across distributed IPs
        $email = strtolower(trim((string) ($request->getPost('email') ?? $request->getPost('account_email') ?? '')));
        if ($email !== '' && strtoupper($request->getMethod()) === 'POST') {
            $accountKey = 'rl_acct_' . hash('sha256', $scope . '|' . $email);
            $wait = $this->retryAfter($throttler, $accountKey, $capacity * 2, $seconds);
            if ($wait > 0) {
                return $this->deny($request, $wait, $scope, $ip);
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function retryAfter(ThrottlerInterface $throttler, string $key, int $capacity, int $seconds): int
    {
        if ($throttler->check($key, $capacity, $seconds, 1)) {
            return 0;
        }

        // After a clock rollback, a future timestamp can produce a negative token balance.
        // A valid bucket fully refills within one window. Repair only the affected key, once.
        if ($throttler->getTokenTime() > $seconds && $throttler instanceof Throttler) {
            log_message('warning', 'Reset a rate-limit counter with a wait longer than its refill window.');
            $throttler->remove($key);
            if ($throttler->check($key, $capacity, $seconds, 1)) {
                return 0;
            }
        }

        return max(1, min($seconds, $throttler->getTokenTime()));
    }

    private function deny(IncomingRequest $request, int $retryAfter, string $scope, string $ip): ResponseInterface
    {
        log_message('warning', 'Rate limit exceeded for IP {ip} on scope {scope} (retry in {retry}s).', [
            'ip'    => $ip,
            'scope' => $scope,
            'retry' => $retryAfter,
        ]);

        $response = Services::response()->setStatusCode(429)->noCache()
            ->setHeader('Retry-After', (string) $retryAfter);

        if ($request->isAJAX() || $request->is('json') || str_contains(strtolower($request->getHeaderLine('Accept')), 'application/json')) {
            return $response
                ->setJSON([
                    'success'     => false,
                    'message'     => 'Too many requests. Please wait before trying again.',
                    'retry_after' => $retryAfter,
                ]);
        }

        return $response
            ->setContentType('text/plain; charset=UTF-8')
            ->setBody('429 Too Many Requests. Please wait ' . $retryAfter . ' seconds and try again.');
    }
}
