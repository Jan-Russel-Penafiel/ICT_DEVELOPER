<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\IdManagementService;
use App\Models\RequestTypeModel;
use App\Services\RepairRequestService;
use App\Services\RequestTabs;
use App\Services\ResetTicketService;
use App\Models\InstitutionalEmailRequestModel;

final class TriadsRequestsController extends BaseController
{
    public function __construct(
        private readonly IdManagementService $ids = new IdManagementService(),
        private readonly ResetTicketService $resets = new ResetTicketService(),
        private readonly RepairRequestService $repairs = new RepairRequestService(),
    ) {
    }

    public function index(): string
    {
        if (! auth()->user()->inGroup('triads')) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $serviceLabels = ['repair_request' => 'ICT Service Requests'] + (new RequestTypeModel())->customTabs();

        return view('staff/triads_requests', [
            'idRequests' => $this->ids->queueData(null, null, null, 'new')['requests'],
            'replacements' => $this->ids->replacementsData(null)['requests'],
            'resetRequests' => $this->resets->all(),
            'serviceLabels' => $serviceLabels,
            'serviceGroups' => RequestTabs::group($this->repairs->indexData()['requests'], $serviceLabels),
            'institutionalEmailRequests' => (new InstitutionalEmailRequestModel())->newestFirst(),
        ]);
    }
}
