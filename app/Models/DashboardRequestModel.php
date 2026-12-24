<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

final class DashboardRequestModel
{
    private const RECENT_LIMIT = 6;

    private const SOURCES = [
        'repair_request' => ['repair_requests', 'request_no', 'ICT service requests', ['completed', 'rejected']],
        'institutional_email_request' => ['institutional_email_requests', 'request_no', 'Institutional email repairs', ['completed', 'rejected']],
        'id_request' => ['id_requests', 'reference_no', 'Campus ID registrations', ['released', 'rejected', 'cancelled']],
        'replacement' => ['id_requests', 'reference_no', 'Lost-ID replacements', ['released', 'rejected', 'cancelled']],
        'reset' => ['reset_requests', 'ref_no', 'Password resets', ['closed', 'rejected']],
    ];

    public function overview(int $userId, string $role): array
    {
        $db = db_connect();
        $totals = ['open' => 0, 'closed' => 0];
        $categories = [];
        $recent = [];

        foreach (self::SOURCES as $type => [$table, $reference, $label, $closedStatuses]) {
            $requests = $this->scopedRequests($db, $table, $type, $userId, $role);
            $open = 0;
            $statusCounts = (clone $requests)->select('status')
                ->selectCount('id', 'total')
                ->groupBy('status')
                ->get()
                ->getResultArray();

            foreach ($statusCounts as $status) {
                $count = (int) $status['total'];
                if (in_array(strtolower((string) $status['status']), $closedStatuses, true)) {
                    $totals['closed'] += $count;
                } else {
                    $open += $count;
                }
            }

            $totals['open'] += $open;
            $categories[] = ['label' => $label, 'open' => $open];

            $rows = $requests->select($reference . ' AS reference, status')
                ->select('COALESCE(updated_at, created_at) AS changed_at', false)
                ->orderBy('changed_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(self::RECENT_LIMIT)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $recent[] = $row + ['label' => $label];
            }
        }

        usort($recent, static fn (array $a, array $b): int => strcmp((string) $b['changed_at'], (string) $a['changed_at']));

        return [
            'totals' => $totals,
            'categories' => $categories,
            'recent' => array_slice($recent, 0, self::RECENT_LIMIT),
        ];
    }

    private function scopedRequests(BaseConnection $db, string $table, string $type, int $userId, string $role): BaseBuilder
    {
        $requests = $db->table($table)->where('deleted_at', null);

        if ($type === 'id_request') {
            $requests->where('type', 'new')
                ->groupStart()->where('status !=', 'released')
                ->orWhereNotIn('id', IdRequestModel::importRequestIds($db))->groupEnd();
        } elseif ($type === 'replacement') {
            $requests->where('type', 'replacement');
        }

        if ($role === 'requester') {
            return $requests->where('requester_user_id', $userId);
        }

        if (in_array($role, ['ict_director', 'triads', 'superstaff'], true)) {
            return $requests;
        }

        $stages = in_array($role, ['chief_ict', 'chief_mis'], true) ? ['staff', 'supervisor'] : ['staff'];
        $assignments = $db->table('task_assignments')
            ->select('request_id')
            ->where('request_type', $type)
            ->where('assigned_to_user_id', $userId)
            ->where('deleted_at', null)
            ->whereIn('assignment_stage', $stages);

        return $requests->whereIn('id', $assignments);
    }
}
