<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\RequestTypeModel;
use App\Services\ClientRequestService;
use App\Services\RequestTabs;

final class ClientRequestsController extends BaseController
{
    public function __construct(private readonly ClientRequestService $requests = new ClientRequestService())
    {
    }

    public function index(): string
    {
        $user = auth()->user();
        $filterTabs = [
            'all' => 'All requests',
            'repair_request' => 'ICT service requests',
            'institutional_email_request' => 'Institutional email repairs',
            'id_request' => 'Campus ID registrations',
            'replacement' => 'Lost-ID replacements',
            'reset_request' => 'Password resets',
        ] + (new RequestTypeModel())->customTabs();
        $requests = $this->requests->requestsForUser((int) $user->id, (string) $user->email);
        $tabs = RequestTabs::filter($requests, $filterTabs, $this->request->getGet('type'));

        return view('client/requests', [
            'title' => 'My Requests | SKSU-IOMS Service Portal',
            'requests' => $tabs['records'],
            'requestCounts' => $tabs['counts'],
            'requestTypeFilter' => $tabs['selected'],
            'filterTabs' => $filterTabs,
        ]);
    }
}
