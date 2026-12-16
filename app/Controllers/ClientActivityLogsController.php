<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ActivityLogService;
use CodeIgniter\HTTP\ResponseInterface;

final class ClientActivityLogsController extends BaseController
{
    public function __construct(private readonly ActivityLogService $activityLogs = new ActivityLogService())
    {
    }

    public function index(): string
    {
        $filters = $this->scopedFilters();
        $page = filter_var($this->request->getGet('page'), FILTER_VALIDATE_INT) ?: 1;
        $data = $this->activityLogs->getFiltered($filters, $page, 30);
        $this->response->noCache();

        return view('client/activity-logs', [
            'title' => 'My Activity | SKSU-IOMS Service Portal',
            'logs' => $data['logs'],
            'total' => $data['total'],
            'page' => $data['page'],
            'perPage' => $data['perPage'],
            'totalPages' => $data['totalPages'],
            'filters' => array_diff_key($filters, ['user_id' => true]),
            'modules' => $this->activityLogs->getAvailableModules($filters['user_id']),
            'actions' => $this->activityLogs->getAvailableActions($filters['user_id']),
        ]);
    }

    public function export(): ResponseInterface
    {
        return $this->response
            ->noCache()
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="my-activity-' . date('Y-m-d-His') . '.csv"')
            ->setBody($this->activityLogs->exportCsv($this->scopedFilters()));
    }

    private function scopedFilters(): array
    {
        $filters = activity_log_filters($this->request->getGet());
        $filters['user_id'] = (int) auth()->id();

        return $filters;
    }
}
