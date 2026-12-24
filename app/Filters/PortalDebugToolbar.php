<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class PortalDebugToolbar extends DebugToolbar
{
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // The development toolbar persists session values and query parameters in its history.
        if (isset($_SESSION['id_google_token']) || isset($_SESSION['id_google_state']) || isset($_SESSION['id_sheet_source'])
            || preg_match('~^(auth/google|staff/ids/google)(/|$)~', trim($request->getPath(), '/'))) {
            return null;
        }

        return parent::after($request, $response, $arguments);
    }
}
