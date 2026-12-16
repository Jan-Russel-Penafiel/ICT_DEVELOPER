<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

final class PortalCsrfFilter extends CSRF
{
    public function before(RequestInterface $request, $arguments = null): ?RedirectResponse
    {
        if (
            ! $request instanceof IncomingRequest
            || ! $request->is('post')
            || trim($request->getPath(), '/') !== 'login'
            || $request->isAJAX()
            || $request->is('json')
        ) {
            return parent::before($request, $arguments);
        }

        try {
            service('security')->verify($request);
        } catch (SecurityException) {
            return redirect()->route('login', [], 303)
                ->with('error', 'Your sign-in form expired. Enter your credentials again.');
        }

        return null;
    }
}
