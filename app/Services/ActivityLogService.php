<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLogModel;
use CodeIgniter\HTTP\IncomingRequest;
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
        $httpRequest = $request instanceof IncomingRequest ? $request : null;
        $data = [
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'record_id' => $recordId,
            'description' => $description,
            'ip_address' => $httpRequest?->getIPAddress(),
            'user_agent' => $httpRequest?->getUserAgent()->getAgentString(),
            'created_at' => date('Y-m-d H:i:s'),
        ];

        return $this->model->insert($data) !== false;
    }

    public function getAll(int $page = 1, int $perPage = 50): array
    {
        return $this->getFiltered([], $page, $perPage);
    }

    public function getFiltered(array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $total = $this->model->countFiltered($filters);
        $perPage = max(1, $perPage);
        $totalPages = (int) ceil($total / $perPage);
        $page = min(max(1, $page), max(1, $totalPages));
        $logs = $total === 0 ? [] : $this->model->getFiltered($filters, $perPage, ($page - 1) * $perPage);

        return compact('logs', 'total', 'page', 'perPage', 'totalPages');
    }

    public function getByUserGroups(array $groups, int $page = 1, int $perPage = 50): array
    {
        if ($groups === []) {
            return ['logs' => [], 'total' => 0, 'page' => 1, 'perPage' => max(1, $perPage), 'totalPages' => 0];
        }

        return $this->getFiltered(['groups' => $groups], $page, $perPage);
    }

    public function getAvailableModules(?int $userId = null): array
    {
        return $this->getFilterOptions('module', $userId);
    }

    public function getAvailableActions(?int $userId = null): array
    {
        return $this->getFilterOptions('action', $userId);
    }

    public function getActiveUsers(): array
    {
        return $this->model->getActiveUsers();
    }

    private function getFilterOptions(string $field, ?int $userId): array
    {
        $query = $this->model->builder()->select($field)->distinct()->orderBy($field, 'ASC');
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return $query->get()->getResultArray();
    }

    /**
     * Export activity logs as CSV
     */
    public function exportCsv(array $filters = []): string
    {
        $logs = $this->model->getFiltered($filters, 10000, 0);

        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['ID', 'User', 'Action', 'Module', 'Description', 'IP Address', 'Date/Time']);

        foreach ($logs as $log) {
            fputcsv($output, sanitize_csv_row([
                (int) ($log['id'] ?? 0),
                staff_account_label($log),
                $log['action'] ?? '',
                $log['module'] ?? '',
                $log['description'] ?? '',
                $log['ip_address'] ?? '',
                $log['created_at'] ?? '',
            ]));
        }

        rewind($output);
        $csv = (string) stream_get_contents($output);
        fclose($output);

        return $csv;
    }
}
