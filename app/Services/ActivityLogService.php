<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLogModel;
use CodeIgniter\HTTP\RequestInterface;

final class ActivityLogService
{
    private ActivityLogModel $model;

    public function __construct()
    {
        $this->model = new ActivityLogModel();
    }

    /**
     * Log an activity
     */
    public function log(
        int $userId,
        string $action,
        string $module,
        string $description,
        ?int $recordId = null,
        ?RequestInterface $request = null
    ): bool {
        $data = [
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'record_id' => $recordId,
            'description' => $description,
            'ip_address' => $request ? $request->getIPAddress() : null,
            'user_agent' => $request ? $request->getUserAgent()->getAgentString() : null,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        return $this->model->insert($data) !== false;
    }

    /**
     * Get all activity logs with pagination
     */
    public function getAll(int $page = 1, int $perPage = 50): array
    {
        $offset = ($page - 1) * $perPage;
        $logs = $this->model->getAllWithUsers($perPage, $offset);
        $total = $this->model->countAll();

        return [
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get filtered activity logs
     */
    public function getFiltered(array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $offset = ($page - 1) * $perPage;
        $logs = $this->model->getFiltered($filters, $perPage, $offset);
        $total = $this->model->countFiltered($filters);

        return [
            'logs' => $logs,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get activity logs for specific user groups (superadmin, directors, chairpersons, staff)
     */
    public function getByUserGroups(array $groups, int $page = 1, int $perPage = 50): array
    {
        $offset = ($page - 1) * $perPage;
        $logs = $this->model->getByUserGroups($groups, $perPage, $offset);
        
        // Count for these groups
        $total = $this->model->builder()
            ->select('COUNT(DISTINCT activity_logs.id) as count')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id', 'left')
            ->whereIn('auth_groups_users.group', $groups)
            ->get()
            ->getRow()
            ->count ?? 0;

        return [
            'logs' => $logs,
            'total' => (int) $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get available modules from logs
     */
    public function getAvailableModules(): array
    {
        return $this->model->select('module')
            ->distinct()
            ->orderBy('module', 'ASC')
            ->findAll();
    }

    /**
     * Get available actions from logs
     */
    public function getAvailableActions(): array
    {
        return $this->model->select('action')
            ->distinct()
            ->orderBy('action', 'ASC')
            ->findAll();
    }

    /**
     * Get staff users who have activity logs
     */
    public function getActiveUsers(): array
    {
        return $this->model->builder()
            ->select("users.id, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, auth_identities.secret as email")
            ->select("(SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles", false)
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->join('auth_identities', 'auth_identities.user_id = users.id AND auth_identities.type = "email_password"', 'left')
            ->distinct()
            ->orderBy('users.username', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Export activity logs as CSV
     */
    public function exportCsv(array $filters = []): string
    {
        $logs = $this->model->getFiltered($filters, 10000, 0);
        
        $csv = "ID,User,Action,Module,Description,IP Address,Date/Time\n";
        
        foreach ($logs as $log) {
            $csv .= sprintf(
                "%d,%s,%s,%s,%s,%s,%s\n",
                $log['id'],
                $this->escapeCsv(staff_account_label($log)),
                $this->escapeCsv($log['action']),
                $this->escapeCsv($log['module']),
                $this->escapeCsv($log['description']),
                $this->escapeCsv($log['ip_address'] ?? ''),
                $log['created_at']
            );
        }
        
        return $csv;
    }

    private function escapeCsv(string $value): string
    {
        if (str_contains($value, ',') || str_contains($value, '"') || str_contains($value, "\n")) {
            return '"' . str_replace('"', '""', $value) . '"';
        }
        return $value;
    }
}
