<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\IdManagementService;
use App\Services\RepairRequestService;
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

        return view('staff/triads_requests', [
            'idRequests' => $this->ids->queueData(null, false, null, null, 'new')['requests'],
            'replacements' => $this->ids->replacementsData(null)['requests'],
            'resetRequests' => $this->resets->all(),
            'serviceRequests' => $this->repairs->indexData()['requests'],
            'institutionalEmailRequests' => (new InstitutionalEmailRequestModel())->newestFirst(),
        ]);
    }
}
