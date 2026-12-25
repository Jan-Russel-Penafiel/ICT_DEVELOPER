<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;

final class AssignmentDetails
{
    private const SOURCES = [
        'repair_request' => ['repair_requests', 'r.request_no, r.client_name, r.contact_number, r.office,
            r.service_description, r.is_priority, r.service_type_network, r.service_type_hardware,
            r.service_type_software, r.service_type_it_assistance, r.service_type_others,
            r.request_type_id, r.service_type_others_specify'],
        'institutional_email_request' => ['institutional_email_requests', 'r.request_no, r.client_name,
            r.contact_number, r.office, r.institutional_email, r.service_description, r.is_priority'],
        'reset' => ['reset_requests', 'r.ref_no, r.requester_name, r.student_no, r.channel'],
        'id_request' => ['id_requests', 'r.reference_no, r.type, r.or_number,
            students.student_no, students.first_name, students.last_name, campuses.name AS campus'],
    ];

    /** Only fetch details for the caller's already scoped assignments, keyed by assignment ID. */
    public function forAssignments(array $assignments, ?int $userId = null): array
    {
        $batches = [];
        foreach ($assignments as $assignment) {
            $type = $assignment['request_type'];
            $source = $type === 'replacement' ? 'id_request' : $type;
            if (! isset(self::SOURCES[$source]) || ($userId === null && $type === 'reset')) {
                continue;
            }
            // My Tasks uses the dedicated ID query with campus and history fields.
            if ($userId !== null && $source === 'id_request') {
                continue;
            }
            $batches[$source][$assignment['id']] = $assignment;
        }

        $details = [];
        foreach ($batches as $source => $batch) {
            [$table, $fields] = self::SOURCES[$source];
            foreach (array_chunk($batch, 500, true) as $chunk) {
                $query = db_connect()->table('task_assignments ta')
                    ->select('ta.id AS assignment_id, ta.request_id, ta.request_type, ta.assigned_to_user_id,
                        ta.assignment_stage, r.status, r.updated_at')
                    ->select($fields)
                    ->join($table . ' r', 'r.id = ta.request_id')
                    ->where('ta.deleted_at', null)->where('r.deleted_at', null)
                    ->whereIn('ta.id', array_keys($chunk));
                $this->joinStaff($query, 'assigned_by');
                if ($userId !== null) {
                    $query->where('ta.assigned_to_user_id', $userId);
                } else {
                    $this->joinStaff($query, 'assigned_to');
                    $query->where('ta.assignment_stage', 'staff');
                }
                if ($source === 'id_request') {
                    $query->join('students', 'students.id = r.student_id')
                        ->join('campuses', 'campuses.id = students.campus_id');
                }

                foreach ($query->get()->getResultArray() as $row) {
                    $id = $row['assignment_id'];
                    $original = $chunk[$id];
                    // A task can be routed between the initial list and this batch.
                    if ($row['request_type'] === $original['request_type']
                        && $row['assignment_stage'] === $original['assignment_stage']
                        && (int) $row['request_id'] === (int) $original['request_id']
                        && (int) $row['assigned_to_user_id'] === (int) $original['assigned_to_user_id']) {
                        $details[$id] = $row;
                    }
                }
            }
        }

        return $details;
    }

    private function joinStaff(BaseBuilder $query, string $alias): void
    {
        $groups = db_connect()->prefixTable('auth_groups_users');
        $query->join("users {$alias}", "{$alias}.id = ta.{$alias}_user_id", 'left')
            ->select("{$alias}.username AS {$alias}_username")
            ->select("COALESCE(NULLIF({$alias}.full_name, ''), {$alias}.username) AS {$alias}_full_name", false)
            ->select("(SELECT GROUP_CONCAT(agu.`group`) FROM {$groups} agu WHERE agu.user_id = {$alias}.id) AS {$alias}_roles", false);
    }
}
