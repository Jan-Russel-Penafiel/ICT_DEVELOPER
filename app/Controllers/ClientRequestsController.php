<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ClientRequestService;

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
        ];
        $requestTypeFilter = (string) $this->request->getGet('type');
        if (! array_key_exists($requestTypeFilter, $filterTabs)) {
            $requestTypeFilter = 'all';
        }

        $requests = $this->requests->requestsForUser(
            (int) $user->id,
            (string) $user->email
        );
        $requestCounts = array_fill_keys(array_keys($filterTabs), 0);
        $requestCounts['all'] = count($requests);

        foreach ($requests as $request) {
            $type = $request['request_type'];
            if (isset($requestCounts[$type])) {
                $requestCounts[$type]++;
            }
        }

        if ($requestTypeFilter !== 'all') {
            $requests = array_values(array_filter(
                $requests,
                static fn (array $request): bool => $request['request_type'] === $requestTypeFilter
            ));
        }

        return view('client/requests', [
            'title' => 'My Requests | SKSU-IOMS Service Portal',
            'requests' => $requests,
            'requestCounts' => $requestCounts,
            'requestTypeFilter' => $requestTypeFilter,
            'filterTabs' => $filterTabs,
        ]);
    }
}
