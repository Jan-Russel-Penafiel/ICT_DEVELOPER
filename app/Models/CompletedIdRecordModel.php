<?php

declare(strict_types=1);

namespace App\Models;

final class CompletedIdRecordModel extends BaseIctModel
{
    protected $table = 'completed_id_records';
    protected $updatedField = '';
    protected $allowedFields = [
        'student_id', 'registration_link_id', 'recorded_by', 'reference_no', 'source', 'received_by', 'released_at',
    ];

    private function ownedBy(int $userId, ?int $campusId): self
    {
        $this->join('students', 'students.id = completed_id_records.student_id')
            ->where('students.deleted_at', null)
            ->where('completed_id_records.recorded_by', $userId);
        if ($campusId !== null) {
            $this->where('students.campus_id', $campusId);
        }

        return $this;
    }

    public function countForUser(int $userId, ?int $campusId): int
    {
        return $this->ownedBy($userId, $campusId)->countAllResults()
            + $this->sheetPrints($userId, $campusId)->countAllResults();
    }

    private function sheetPrints(int $userId, ?int $campusId, array $statuses = ['printed']): \CodeIgniter\Database\BaseBuilder
    {
        $query = $this->db->table('id_sheet_statuses')
            ->where('changed_by', $userId)->whereIn('status', $statuses);
        if ($campusId !== null) {
            $query->where('id_sheet_statuses.campus_id', $campusId);
        }

        return $query;
    }

    public function printTarget(int $id, int $userId, ?int $campusId): ?array
    {
        return $this->sheetPrints($userId, $campusId, ['ready_to_print', 'printed'])
            ->select('id_sheet_statuses.*, campuses.name campus, registration_links.school_year')
            ->join('campuses', 'campuses.id = id_sheet_statuses.campus_id')
            ->join('registration_links', 'registration_links.id = id_sheet_statuses.registration_link_id')
            ->where('id_sheet_statuses.id', $id)->get()->getRowArray();
    }

    public function importedDetails(int $id, int $userId, ?int $campusId): ?array
    {
        return $this->ownedBy($userId, $campusId)
            ->select(StudentModel::TASK_FIELDS . ', completed_id_records.*, campuses.name campus, registration_links.school_year')
            ->join('campuses', 'campuses.id = students.campus_id')
            ->join('registration_links', 'registration_links.id = completed_id_records.registration_link_id', 'left')
            ->where('completed_id_records.id', $id)->first();
    }

    public function readyForUser(int $userId, ?int $campusId, array $assigned): array
    {
        return array_merge(
            $this->sheetTasks($userId, $campusId, 'ready_to_print'),
            $this->requestPrints($userId, $campusId, $assigned, true)
        );
    }

    /** The printer can be someone other than the assignee. Credit the authenticated status actor. */
    public function requestPrints(int $userId, ?int $campusId, array $existing, bool $ready = false, ?int $requestId = null): array
    {
        $query = $this->db->table('status_logs')
            ->select('id_requests.id request_id, id_requests.reference_no request_no, id_requests.type,
                students.first_name, students.last_name, students.student_no contact_number, campuses.name office,
                status_logs.created_at printed_at')
            ->join('id_requests', 'id_requests.id = status_logs.entity_id')
            ->join('students', 'students.id = id_requests.student_id')
            ->join('campuses', 'campuses.id = students.campus_id')
            ->where('status_logs.entity_type', 'id_request')->where('status_logs.to_status', $ready ? 'verified' : 'printed')
            ->where('status_logs.user_id', $userId)->where('id_requests.deleted_at', null)
            ->where('students.deleted_at', null)
            ->whereIn('id_requests.status', $ready ? ['verified'] : ['printed', 'released']);
        if ($requestId !== null) {
            $query->where('id_requests.id', $requestId);
        }
        if ($ready) {
            // Only the latest verification owns an outstanding ready task.
            $latest = $this->db->table('status_logs')->selectMax('id')
                ->where('entity_type', 'id_request')->where('to_status', 'verified')->groupBy('entity_id');
            $query->whereIn('status_logs.id', $latest);
        }
        if ($campusId !== null) {
            $query->where('students.campus_id', $campusId);
        }
        $seen = [];
        foreach ($existing as $task) {
            if (in_array($task['request_type'], ['id_request', 'replacement'], true)) {
                $seen[$task['request_id']] = true;
            }
        }
        $prints = [];
        foreach ($query->orderBy('status_logs.id', 'DESC')->get()->getResultArray() as $row) {
            if (isset($seen[$row['request_id']])) {
                continue;
            }
            $seen[$row['request_id']] = true;
            if ($ready) {
                $row['assigned_at'] = $row['printed_at'];
                unset($row['printed_at']);
            }
            $prints[] = $row + [
                'client_name' => $row['last_name'] . ', ' . $row['first_name'],
                'request_type' => $row['type'] === 'replacement' ? 'replacement' : 'id_request',
                'status' => $ready ? 'ready_to_print' : 'printed', 'print_task' => true,
            ];
        }

        return $prints;
    }

    public function forUser(int $userId, ?int $campusId): array
    {
        $rows = $this->ownedBy($userId, $campusId)
            ->select('completed_id_records.id, completed_id_records.reference_no request_no, completed_id_records.released_at,
                students.first_name, students.last_name, students.student_no contact_number, campuses.name office')
            ->join('campuses', 'campuses.id = students.campus_id')
            ->orderBy('completed_id_records.released_at', 'DESC')->findAll();
        foreach ($rows as &$row) {
            $row['client_name'] = $row['last_name'] . ', ' . $row['first_name'];
            $row['request_type'] = 'id_request';
            $row['status'] = 'released';
            $row['imported'] = true;
            $row['history_key'] = 'import-' . $row['id'];
        }

        unset($row);
        return array_merge($rows, $this->sheetTasks($userId, $campusId, 'printed'));
    }

    private function sheetTasks(int $userId, ?int $campusId, string $status): array
    {
        $prints = $this->sheetPrints($userId, $campusId, [$status])
            ->select('id_sheet_statuses.id, student_name client_name, student_no contact_number, campuses.name office,
                changed_at, status')
            ->join('campuses', 'campuses.id = id_sheet_statuses.campus_id')
            ->orderBy('changed_at', 'DESC')->get()->getResultArray();
        $rows = [];
        foreach ($prints as $print) {
            $rows[] = $print + [
                'history_key' => 'sheet-' . $print['id'],
                'request_no' => 'ID-PRINT-' . $print['id'], 'request_type' => 'id_request', 'print_task' => true,
                ($status === 'printed' ? 'printed_at' : 'assigned_at') => $print['changed_at'],
            ];
        }

        return $rows;
    }
}
