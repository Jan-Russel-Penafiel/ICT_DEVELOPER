<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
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
        if (! $request instanceof IncomingRequest) {
            return;
        }

        $path = trim($request->getPath(), '/');
        $status = $response->getStatusCode();
        if ($path === 'staff/ids/google/sync' && $status === 200) {
            return; // The initial worksheet view is logged. Avoid an audit entry for every refresh.
        }
        $method = strtoupper($request->getMethod());
        $action = match (true) {
            $status >= 400 => 'failed',
            $status === 200 && str_ends_with($path, '/activity-logs/export') => 'exported',
            default => match ($method) {
                'GET', 'HEAD' => 'viewed',
                'POST' => 'submitted',
                'PUT', 'PATCH' => 'updated',
                'DELETE' => 'deleted',
                default => 'accessed',
            },
        };

        $segments = explode('/', $path);
        $module = match ($segments[0]) {
            'staff', 'client' => $segments[1] ?? $segments[0],
            '' => 'home',
            default => $segments[0],
        };

        $loggedPath = match ($segments[0]) {
            'register' => '/register/[link]',
            'repair-request' => count($segments) > 1 ? '/repair-request/[reference]/print' : '/repair-request',
            default => '/' . $path,
        };

        log_activity(
            $action,
            mb_substr($module, 0, 50),
            $method . ' ' . mb_substr($loggedPath, 0, 512) . ' (' . $status . ')'
        );
    }
}
