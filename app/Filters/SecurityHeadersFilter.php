<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Emits hardened HTTP security headers to prevent clickjacking, MIME sniffing,
 * cross-origin leaks, and protocol downgrade attacks.
 */
final class SecurityHeadersFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $headers = [
            'X-Frame-Options'                   => 'DENY',
            'X-Content-Type-Options'            => 'nosniff',
            'X-Download-Options'                => 'noopen',
            'X-Permitted-Cross-Domain-Policies' => 'none',
            'Referrer-Policy'                   => 'strict-origin-when-cross-origin',
            'Permissions-Policy'                => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy'        => 'same-origin-allow-popups',
        ];

        foreach ($headers as $name => $value) {
            if (! $response->hasHeader($name)) {
                $response->setHeader($name, $value);
            }
        }

        if ($request->isSecure() && ! $response->hasHeader('Strict-Transport-Security')) {
            $response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
