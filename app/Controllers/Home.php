<?php

namespace App\Controllers;

use App\Models\RequestTypeModel;
use App\Services\LandingPageService;
use App\Services\ClientRequestService;
use App\Services\PublicPortalService;

class Home extends BaseController
{
    public function __construct(
        private readonly LandingPageService $landing = new LandingPageService(),
        private readonly PublicPortalService $portal = new PublicPortalService(),
        private readonly ClientRequestService $clientRequests = new ClientRequestService(),
    ) {}
    public function index(): string
    {
        return view('public/home', [
            'title' => 'SKSU-IOMS Service Portal',
            'isLandingPage' => true,
        ]);
    }

    public function id(): string
    {
        $ref = trim((string) $this->request->getGet('ref'));
        $user = auth()->user();
        $defaults = $user !== null && $user->inGroup('requester')
            ? $this->clientRequests->formDefaults($user)
            : [];

        return view('public/id', (new RequestTypeModel())->catalog() + [
            'title' => 'Submit Request | SKSU-IOMS Service Portal',
            'registrationLinks' => $this->landing->registrationLinks(),
            'campuses' => $this->portal->institutionalAccountRequestPage()['campuses'],
            'ref' => $ref,
            'ticket' => $ref === '' ? null : $this->portal->trackingData($ref)['ticket'],
            'activeRequest' => (string) $this->request->getGet('request'),
            'defaults' => $defaults,
        ]);
    }
}
