<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\ActivityLogService;

final class ActivityLogsController extends BaseController
{
    private ActivityLogService $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Display activity logs page
     */
    public function index(): string
    {
        // Get filter parameters
        $filters = [
            'module' => $this->request->getGet('module') ?? '',
            'action' => $this->request->getGet('action') ?? '',
            'user_id' => $this->request->getGet('user_id') ?? '',
            'date_from' => $this->request->getGet('date_from') ?? '',
            'date_to' => $this->request->getGet('date_to') ?? '',
            'search' => $this->request->getGet('search') ?? '',
        ];

        // Remove empty filters
        $filters = array_filter($filters, fn($value) => $value !== '');

        // Get page number
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 50;

        // Determine access level
        $user = auth()->user();
        $isAdminLevel = $user->inGroup('superadmin', 'admin', 'ict_director', 'triads', 'chief_ict', 'chief_mis', 'superstaff');

        // Get logs based on user role
        if ($isAdminLevel) {
            // Admin-level users can view logs from every account, including accounts
            // that do not currently belong to a configured group.
            $data = $this->activityLogService->getFiltered($filters, $page, $perPage);
        } else {
            // Regular staff see only their own logs
            $filters['user_id'] = (string) auth()->id();
            $data = $this->activityLogService->getFiltered($filters, $page, $perPage);
        }

        // Get filter options
        $modules = $this->activityLogService->getAvailableModules();
        $actions = $this->activityLogService->getAvailableActions();
        
        // Only show user filter for admin level users
        if ($isAdminLevel) {
            $users = $this->activityLogService->getActiveUsers();
        } else {
            $users = [];
        }

        return view('staff/activity-logs', [
            'logs' => $data['logs'],
            'total' => $data['total'],
            'page' => $data['page'],
            'perPage' => $data['perPage'],
            'totalPages' => $data['totalPages'],
            'filters' => $filters,
            'modules' => $modules,
            'actions' => $actions,
            'users' => $users,
            'isAdminLevel' => $isAdminLevel,
        ]);
    }

    /**
     * Export activity logs as CSV
     */
    public function export()
    {
        // Get filter parameters
        $filters = [
            'module' => $this->request->getGet('module') ?? '',
            'action' => $this->request->getGet('action') ?? '',
            'user_id' => $this->request->getGet('user_id') ?? '',
            'date_from' => $this->request->getGet('date_from') ?? '',
            'date_to' => $this->request->getGet('date_to') ?? '',
            'search' => $this->request->getGet('search') ?? '',
        ];

        // Remove empty filters
        $filters = array_filter($filters, fn($value) => $value !== '');

        $user = auth()->user();
        $isAdminLevel = $user->inGroup('superadmin', 'admin', 'ict_director', 'triads', 'chief_ict', 'chief_mis', 'superstaff');
        if (!$isAdminLevel) {
            $filters['user_id'] = (string) $user->id;
        }

        $csv = $this->activityLogService->exportCsv($filters);
        
        $filename = 'activity-logs-' . date('Y-m-d-His') . '.csv';
        
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }
}
