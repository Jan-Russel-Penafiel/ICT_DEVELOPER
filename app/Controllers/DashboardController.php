<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\RoleDashboardService;
use CodeIgniter\HTTP\ResponseInterface;

final class DashboardController extends BaseController
{
    public function __construct(private readonly RoleDashboardService $dashboard = new RoleDashboardService())
    {
    }

    public function index(): ResponseInterface
    {
        return $this->response->noCache()->setBody(view('dashboard/index', [
            'title' => 'Dashboard | SKSU-IOMS Service Portal',
            'isDashboardPage' => true,
            ...$this->dashboard->forUser(auth()->user()),
        ]));
    }
}
