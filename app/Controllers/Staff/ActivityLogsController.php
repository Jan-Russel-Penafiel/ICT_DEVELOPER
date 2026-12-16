<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\ActivityLogService;
use CodeIgniter\HTTP\ResponseInterface;

final class ActivityLogsController extends BaseController
{
    private ActivityLogService $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    public function index(): string
    {
        $user = auth()->user();
        $isAdminLevel = $user?->inGroup('ict_director') ?? false;
        $userId = $isAdminLevel ? null : (int) $user?->id;
        $filters = $this->scopedFilters($userId);
        $page = filter_var($this->request->getGet('page'), FILTER_VALIDATE_INT) ?: 1;
        $data = $this->activityLogService->getFiltered($filters, $page, 50);
        $this->response->noCache();

        return view('staff/activity-logs', [
            ...$data,
            'filters' => $isAdminLevel ? $filters : array_diff_key($filters, ['user_id' => true]),
            'modules' => $this->activityLogService->getAvailableModules($userId),
            'actions' => $this->activityLogService->getAvailableActions($userId),
            'users' => $isAdminLevel ? $this->activityLogService->getActiveUsers() : [],
            'isAdminLevel' => $isAdminLevel,
        ]);
    }

    public function export(): ResponseInterface
    {
        $user = auth()->user();
        $userId = $user?->inGroup('ict_director') ? null : (int) $user?->id;
        $csv = $this->activityLogService->exportCsv($this->scopedFilters($userId));
        $filename = 'activity-logs-' . date('Y-m-d-His') . '.csv';

        return $this->response
            ->noCache()
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }

    private function scopedFilters(?int $userId): array
    {
        $filters = activity_log_filters($this->request->getGet());
        if ($userId !== null) {
            $filters['user_id'] = $userId;
        }

        return $filters;
    }
}
