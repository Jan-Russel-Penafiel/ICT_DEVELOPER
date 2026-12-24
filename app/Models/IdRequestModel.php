<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\RawSql;

final class IdRequestModel extends BaseIctModel
{
    private const IMPORT_NOTES = ['Imported completed ID from CSV', 'Imported completed ID from XLSX'];

    public static function importRequestIds(BaseConnection $db): BaseBuilder
    {
        return $db->table('task_assignments')
            ->select('request_id')->where('request_type', 'id_request')->where('assignment_stage', 'staff')
            ->where('assigned_to_user_id = assigned_by_user_id', null, false)
            ->where('deleted_at', null)->whereIn('assignment_notes', self::IMPORT_NOTES);
    }

    /** Historical imports used a self-assigned, released new-ID request. Preserve the original audit rows. */
    public static function isImportedRelease(array $assignment, array $request): bool
    {
        return $assignment['request_type'] === 'id_request' && $assignment['assignment_stage'] === 'staff'
            && $request['type'] === 'new' && $request['status'] === 'released'
            && (int) $assignment['assigned_to_user_id'] === (int) $assignment['assigned_by_user_id']
            && in_array($assignment['assignment_notes'] ?? '', self::IMPORT_NOTES, true);
    }

    public const ACTIVE_REPLACEMENT_STATUSES = ['submitted', 'processing', 'paid', 'verified', 'printed'];

    protected $table = 'id_requests';
    protected $useSoftDeletes = true;
    protected $allowedFields = ['student_id', 'requester_user_id', 'registration_link_id', 'reference_no', 'type', 'status', 'or_number', 'paid_at', 'printed_at', 'released_at', 'received_by'];

    /** Load ID rows and their assigners for My Tasks in one query. */
    public function forAssignments(array $assignments, int $userId): array
    {
        $ids = [];
        foreach ($assignments as $assignment) {
            if (in_array($assignment['request_type'], ['id_request', 'replacement'], true)) {
                $ids[] = (int) $assignment['id'];
            }
        }
        if (! $ids) {
            return [];
        }

        $groups = $this->db->prefixTable('auth_groups_users');
        $rows = $this->select('ta.id assignment_id, id_requests.reference_no, id_requests.type, id_requests.or_number,
                id_requests.status, id_requests.released_at, students.campus_id, students.student_no, students.first_name, students.last_name,
                campuses.name campus, assigned_by.username assigned_by_username, assigned_by.full_name assigned_by_full_name')
            ->select('(SELECT GROUP_CONCAT(agu.`group`) FROM ' . $groups . ' agu WHERE agu.user_id = assigned_by.id) assigned_by_roles', false)
            ->join('task_assignments ta', 'ta.request_id = id_requests.id')
            ->join('students', 'students.id = id_requests.student_id')
            ->join('campuses', 'campuses.id = students.campus_id')
            ->join('users assigned_by', 'assigned_by.id = ta.assigned_by_user_id', 'left')
            ->where('ta.assigned_to_user_id', $userId)
            ->where('students.deleted_at', null)
            ->where('ta.deleted_at', null)
            ->whereIn('ta.id', $ids)
            ->findAll();

        return array_column($rows, null, 'assignment_id');
    }

    public function taskRecord(int $id, ?int $campusId): ?array
    {
        $query = $this->select(StudentModel::TASK_FIELDS . ', id_requests.*, campuses.name campus, registration_links.school_year, registration_links.release_date')
            ->join('students', 'students.id = id_requests.student_id')
            ->join('campuses', 'campuses.id = students.campus_id')
            ->join('registration_links', 'registration_links.id = id_requests.registration_link_id', 'left')
            ->where('students.deleted_at', null);
        if ($campusId !== null) {
            $query->where('students.campus_id', $campusId);
        }

        return $query->find($id);
    }

    public function archiveAccessible(int $id, ?int $campusId, ?string $type): bool
    {
        $this->applyTypeFilter($this, $type);
        if ($campusId !== null) {
            $students = $this->db->table('students')->select('id')->where('campus_id', $campusId);
            $this->whereIn('student_id', $students);
        }

        return $this->delete($id) && $this->db->affectedRows() === 1;
    }

    public function accessibleRequests(
        ?int $campusId,
        ?string $type = null,
        ?int $filterByAssignedUserId = null,
        ?array $supervisedStaffIds = null
    ): array {
        $query = $this->detailsQuery($campusId, $type);
        $this->applyTypeFilter($query, $type);

        if ($filterByAssignedUserId !== null || $supervisedStaffIds !== null) {
            $visibleStaffIds = $supervisedStaffIds ?? [$filterByAssignedUserId];
            if ($visibleStaffIds === []) {
                $visibleStaffIds = [-1];
            }

            $query->groupStart()
                ->whereIn('ta.assigned_to_user_id', $visibleStaffIds);

            $user = auth()->user();
            if ($user !== null && $user->inGroup('chief_ict', 'chief_mis')) {
                $query->orWhere('supervisor_assignment.assigned_to_user_id', (int) $user->id)
                    ->orGroupStart()
                    ->where('ta.assigned_to_user_id', null)
                    ->where('supervisor_assignment.assigned_to_user_id', null)
                    ->where('id_requests.risk_level', 'low')
                    ->groupEnd();
            } elseif ($filterByAssignedUserId !== null) {
                $query->orWhere('supervisor_assignment.assigned_to_user_id', $filterByAssignedUserId);
            } else {
                $query->orWhereIn('supervisor_assignment.assigned_to_user_id', $visibleStaffIds);
            }

            $query->groupEnd();
        }

        return $query->orderBy('id_requests.created_at', 'DESC')->findAll();
    }

    public function accessibleCounts(?int $campusId = null, ?string $type = null): array
    {
        $query = $this->detailsQuery($campusId, $type);
        $this->applyTypeFilter($query, $type);

        return [
            'id' => $query->where('id_requests.status', 'open')->countAllResults(),
        ];
    }

    public function accessibleRequest(int $id, ?int $campusId, ?string $type = null): ?array
    {
        $query = $this->detailsQuery($campusId, $type)->where('id_requests.id', $id);
        $this->applyTypeFilter($query, $type);

        return $query->first();
    }

    public function findForTracking(string $reference): ?array
    {
        return $this->select('id_requests.id, id_requests.reference_no, id_requests.type, id_requests.status, id_requests.created_at, id_requests.printed_at, id_requests.released_at, campuses.name campus')
            ->join('students', 'students.id = id_requests.student_id')
            ->join('campuses', 'campuses.id = students.campus_id')
            ->where('id_requests.reference_no', $reference)
            ->first();
    }

    private function detailsQuery(?int $campusId, ?string $type = null): self
    {
        $assignmentType = $type === 'replacement'
            ? '"replacement"'
            : ($type === 'new'
                ? '"id_request"'
                : 'CASE WHEN id_requests.type = "replacement" THEN "replacement" ELSE "id_request" END');

        $query = $this->select('id_requests.*, students.student_no, students.first_name, students.last_name, students.middle_name, students.campus_id, students.program_strand, students.year_level, students.section, students.contact_no, students.email, campuses.name campus, registration_links.release_date, ta.assigned_to_user_id, assigned_user.username as assigned_to_username, COALESCE(NULLIF(assigned_user.full_name, \'\'), assigned_user.username) as assigned_to_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_user.id) as assigned_to_roles, ta.assigned_at, supervisor_assignment.assigned_to_user_id as supervisor_user_id, supervisor_user.username as supervisor_username, COALESCE(NULLIF(supervisor_user.full_name, \'\'), supervisor_user.username) as supervisor_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = supervisor_user.id) as supervisor_roles, supervisor_assignment.assigned_at as supervisor_assigned_at, supervisor_assigner.username as supervisor_assigned_by_username, CASE WHEN EXISTS (SELECT 1 FROM auth_groups_users WHERE user_id = supervisor_assignment.assigned_to_user_id AND `group` = "chief_ict") THEN "Chief - Information Communication Technology" WHEN EXISTS (SELECT 1 FROM auth_groups_users WHERE user_id = supervisor_assignment.assigned_to_user_id AND `group` = "chief_mis") THEN "Chief - Management Information System" ELSE "Supervisor" END as supervisor_role, supervisor_assignment.risk_level as supervisor_risk_level')
            ->join('students', 'students.id = id_requests.student_id')
            ->join('campuses', 'campuses.id = students.campus_id')
            ->join('registration_links', 'registration_links.id = id_requests.registration_link_id', 'left')
            ->join('task_assignments ta', new RawSql('ta.request_id = id_requests.id AND ta.request_type = ' . $assignmentType . ' AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL'), 'left')
            ->join('users as assigned_user', 'assigned_user.id = ta.assigned_to_user_id', 'left')
            ->join('task_assignments supervisor_assignment', new RawSql('supervisor_assignment.request_id = id_requests.id AND supervisor_assignment.request_type = ' . $assignmentType . ' AND supervisor_assignment.assignment_stage = "supervisor" AND supervisor_assignment.deleted_at IS NULL'), 'left')
            ->join('users as supervisor_user', 'supervisor_user.id = supervisor_assignment.assigned_to_user_id', 'left')
            ->join('users as supervisor_assigner', 'supervisor_assigner.id = supervisor_assignment.assigned_by_user_id', 'left');

        if ($campusId !== null) {
            $query->where('students.campus_id', $campusId);
        }

        return $query;
    }

    private function applyTypeFilter(self $query, ?string $type): void
    {
        if ($type !== 'replacement') {
            $query->groupStart()
                ->where('id_requests.type !=', 'new')->orWhere('id_requests.status !=', 'released')
                ->orWhereNotIn('id_requests.id', self::importRequestIds($this->db))
                ->groupEnd();
        }
        if ($type !== null) {
            $query->where('id_requests.type', $type);
        }
    }
}
