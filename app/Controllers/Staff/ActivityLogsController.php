<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\ActivityLogService;
use App\Models\UserModel;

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
        $isAdminLevel = $user->inGroup('superadmin', 'admin', 'ict_director', 'triads', 'mit_chairperson', 'mis_chairperson', 'superstaff');

        // Get logs based on user role
        if ($isAdminLevel) {
            // Admins, Directors, and Chairpersons see all logs from target groups
            $targetGroups = [
                'superadmin',
                'admin',
                'ict_director',
                'mit_chairperson',
                'mis_chairperson',
                'superstaff',
                'ict',
                'registrar',
                'cashier'
            ];
            
            if (empty($filters)) {
                $data = $this->activityLogService->getByUserGroups($targetGroups, $page, $perPage);
            } else {
                // Apply filters but still limit to target groups
                $data = $this->activityLogService->getFiltered($filters, $page, $perPage);
            }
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

        $csv = $this->activityLogService->exportCsv($filters);
        
        $filename = 'activity-logs-' . date('Y-m-d-His') . '.csv';
        
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }
}
