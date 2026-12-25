<?php

declare(strict_types=1);

namespace App\Models;

use DomainException;
use RuntimeException;

final class IdSheetStatusModel extends BaseIctModel
{
    protected $table = 'id_sheet_statuses';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'registration_link_id', 'campus_id', 'worksheet', 'student_no', 'student_name', 'status', 'changed_by', 'changed_at',
    ];

    public function forWorksheet(array $worksheetKeys, array $lockNumbers = []): array
    {
        $query = $this->db->table($this->table)->whereIn('worksheet', $worksheetKeys)
            ->orderBy('student_no')->orderBy('changed_at', 'DESC')->orderBy('id_sheet_statuses.id', 'DESC');
        if ($lockNumbers) {
            // Serialize simultaneous fills of the same student without locking staff profiles.
            $query->select('id, student_no, status, changed_by')->whereIn('student_no', $lockNumbers);
            $sql = $query->getCompiledSelect();
            $records = $this->db->query($sql . ($this->db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : ''))->getResultArray();
        } else {
            $groups = $this->db->prefixTable('auth_groups_users');
            $records = $query->select('id_sheet_statuses.id, student_no, id_sheet_statuses.status, changed_at, actor.username, actor.full_name')
                ->select('(SELECT GROUP_CONCAT(agu.`group`) FROM ' . $groups . ' agu WHERE agu.user_id = actor.id) roles', false)
                ->join('users actor', 'actor.id = id_sheet_statuses.changed_by')->get()->getResultArray();
        }
        $result = [];
        foreach ($records as $record) {
            // When legacy windows overlap, display and update the latest recorded change.
            $result[strtolower($record['student_no'])] ??= $record;
        }

        return $result;
    }

    /** Stage local history only for real transitions. A repeated fill must never take another printer's credit. */
    public function recordChanges(array $current, array $statuses, int $userId): void
    {
        $numbers = array_column(array_intersect_key($current['rows'], $statuses), 'student_no');
        $existing = $this->forWorksheet($current['worksheetKeys'], $numbers);
        $inserts = $updates = $transitions = [];
        $now = date('Y-m-d H:i:s');
        foreach ($statuses as $line => $status) {
            $row = $current['rows'][$line];
            $key = strtolower($row['student_no']);
            $previous = $existing[$key] ?? null;
            if ($status === 'clear' && ! $previous) {
                continue;
            }
            $storedStatus = $status === 'clear' ? 'cleared' : $status;
            if (($previous['status'] ?? null) === $storedStatus) {
                continue;
            }
            if ($previous && (int) ($previous['changed_by'] ?? 0) !== $userId) {
                throw new DomainException("Only the staff member who set the current print status can change it (row {$line}).");
            }
            $data = [
                'status' => $storedStatus, 'changed_by' => $userId, 'changed_at' => $now,
                'student_name' => mb_substr(trim($row['last_name'] . ', ' . $row['first_name'], ', '), 0, 162),
            ];
            if ($previous) {
                $updates[] = ['id' => $previous['id']] + $data;
            } else {
                $inserts[] = $data + [
                    'registration_link_id' => $current['link']['id'], 'campus_id' => $current['link']['campus_id'],
                    'worksheet' => $current['worksheetKeys'][0], 'student_no' => $row['student_no'],
                ];
            }
            $transitions[$key] = [
                'entity_type' => 'id_sheet', 'user_id' => $userId, 'created_at' => $now,
                'from_status' => $previous['status'] ?? null, 'to_status' => $storedStatus,
            ];
        }
        if (! $transitions) {
            return;
        }
        if (($inserts && $this->insertBatch($inserts) !== count($inserts))
            || ($updates && $this->updateBatch($updates, 'id') !== count($updates))) {
            throw new DomainException('The print status changed. Refresh the worksheet and retry.');
        }
        $saved = $inserts ? $this->forWorksheet($current['worksheetKeys'], $numbers) : $existing;
        $logs = [];
        foreach ($transitions as $key => $transition) {
            $logs[] = $transition + ['entity_id' => $saved[$key]['id']];
        }
        if ((new StatusLogModel())->insertBatch($logs) !== count($logs)) {
            throw new RuntimeException('Could not save the ID printing history.');
        }
    }
}
