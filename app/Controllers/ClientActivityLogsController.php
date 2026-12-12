<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ActivityLogService;

final class ClientActivityLogsController extends BaseController
{
    public function __construct(private readonly ActivityLogService $activityLogs = new ActivityLogService())
    {
    }

    public function index(): string
    {
        $filters = [];
        foreach (['module', 'action', 'date_from', 'date_to', 'search'] as $key) {
            $value = $this->request->getGet($key);
            if (is_string($value) && trim($value) !== '') {
                $filters[$key] = trim($value);
            }
        }

        $filters['user_id'] = (string) auth()->id();
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $data = $this->activityLogs->getFiltered($filters, $page, 30);

        return view('client/activity-logs', [
            'title' => 'My Activity | SKSU-IOMS Service Portal',
            'logs' => $data['logs'],
            'total' => $data['total'],
            'page' => $data['page'],
            'perPage' => $data['perPage'],
            'totalPages' => $data['totalPages'],
            'filters' => array_diff_key($filters, ['user_id' => true]),
            'modules' => $this->activityLogs->getAvailableModules(),
            'actions' => $this->activityLogs->getAvailableActions(),
        ]);
    }

    public function export(): \CodeIgniter\HTTP\ResponseInterface
    {
        $filters = [];
        foreach (['module', 'action', 'date_from', 'date_to', 'search'] as $key) {
            $value = $this->request->getGet($key);
            if (is_string($value) && trim($value) !== '') {
                $filters[$key] = trim($value);
            }
        }

        $filters['user_id'] = (string) auth()->id();
        $csv = $this->activityLogs->exportCsv($filters);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="my-activity-' . date('Y-m-d-His') . '.csv"')
            ->setBody($csv);
    }
}
