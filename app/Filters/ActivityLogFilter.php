<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class ActivityLogFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        unset($request, $arguments);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        unset($arguments);

        if (! auth()->loggedIn()) {
            return;
        }

        $path = trim($request->getUri()->getPath(), '/');

        $method = strtoupper($request->getMethod());
        $action = match ($method) {
            'GET', 'HEAD' => 'viewed',
            'POST' => 'submitted',
            'PUT', 'PATCH' => 'updated',
            'DELETE' => 'deleted',
            default => 'accessed',
        };

        $segments = explode('/', $path);
        $module = $segments[0] === 'staff' ? ($segments[1] ?? 'dashboard') : ($segments[0] ?: 'home');

        log_activity(
            $action,
            substr($module, 0, 50),
            $method . ' ' . ($path === '' ? '/' : '/' . $path) . ' (' . $response->getStatusCode() . ')'
        );
    }
}
