<?php

declare(strict_types=1);

namespace App\Models;

final class StaffProfileModel extends BaseIctModel
{
    protected $table = 'staff_profiles';
    protected $useSoftDeletes = true;
    protected $allowedFields = ['user_id', 'campus_id', 'department', 'supervisor_user_id', 'deleted_at'];

    public function replaceCampusAssignment(int $userId, ?int $campusId): void
    {
        $profile = $this->withDeleted()->where('user_id', $userId)->first();

        if ($campusId === null) {
            // "No campus restriction" means access to all campuses.
            // Keep the profile row with a null campus_id so the account
            // list resolves to "All campuses" instead of a stale value.
            if ($profile !== null) {
                $this->withDeleted()->update((int) $profile['id'], ['campus_id' => null, 'deleted_at' => null]);
            }

            return;
        }

        if ($profile !== null) {
            $this->withDeleted()->update((int) $profile['id'], ['campus_id' => $campusId, 'deleted_at' => null]);
            return;
        }

        $this->insert(['user_id' => $userId, 'campus_id' => $campusId]);
    }

    public function replaceCampusAndSupervisor(int $userId, ?int $campusId, ?int $supervisorId): void
    {
        $profile = $this->withDeleted()->where('user_id', $userId)->first();

        $data = [
            'campus_id' => $campusId,
            'supervisor_user_id' => $supervisorId,
            'deleted_at' => null
        ];

        if ($profile !== null) {
            $this->withDeleted()->update((int) $profile['id'], $data);
            return;
        }

        $data['user_id'] = $userId;
        $this->insert($data);
    }

    public function campusIdForUser(int $userId): ?int
    {
        $profile = $this->select('campus_id')->where('user_id', $userId)->first();

        return $profile === null ? null : (int) $profile['campus_id'];
    }

    /**
     * Get staff members for a specific department
     */
    public function getStaffByDepartment(string $department): array
    {
        $result = $this->select("staff_profiles.*, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, users.id as user_id")
            ->select("(SELECT agu.group FROM auth_groups_users agu WHERE agu.user_id = users.id ORDER BY CASE WHEN agu.group IN ('ict', 'id_staff', 'registrar', 'cashier', 'it_officer', 'information_system_analyst', 'technical_staff_ict', 'staff') THEN 0 ELSE 1 END, agu.group LIMIT 1) AS role", false)
            ->select("(SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles", false)
            ->join('users', 'users.id = staff_profiles.user_id')
            ->where('staff_profiles.department', $department)
            ->where('users.active', 1)
            ->where('users.deleted_at', null)
            ->findAll();
            
        // Log for debugging
        if (empty($result)) {
            log_message('info', "No staff found for department: {$department}");
        }
        
        return $result;
    }

    /**
     * Get staff members for a specific supervisor
     */
    public function getStaffBySupervisor(int $supervisorUserId): array
    {
        return $this->select("staff_profiles.*, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, users.id as user_id")
            ->select("(SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles", false)
            ->join('users', 'users.id = staff_profiles.user_id')
            ->where('staff_profiles.supervisor_user_id', $supervisorUserId)
            ->where('users.active', 1)
            ->where('users.deleted_at', null)
            ->findAll();
    }

    /**
     * Get department for a user
     */
    public function getDepartmentForUser(int $userId): ?string
    {
        $profile = $this->select('department')->where('user_id', $userId)->first();

        return $profile['department'] ?? null;
    }

    /**
     * Get supervisor for a user
     */
    public function getSupervisorForUser(int $userId): ?int
    {
        $profile = $this->select('supervisor_user_id')->where('user_id', $userId)->first();

        return $profile === null ? null : (int) $profile['supervisor_user_id'];
    }

    /**
     * Update staff department and supervisor
     */
    public function updateDepartmentAssignment(
        int $userId,
        string $department,
        int $supervisorUserId
    ): bool {
        $profile = $this->where('user_id', $userId)->first();

        if ($profile === null) {
            // Create new profile if doesn't exist
            return $this->insert([
                'user_id' => $userId,
                'department' => $department,
                'supervisor_user_id' => $supervisorUserId,
            ]) !== false;
        }

        return $this->update((int) $profile['id'], [
            'department' => $department,
            'supervisor_user_id' => $supervisorUserId,
        ]);
    }

    /**
     * Check if user belongs to department
     */
    public function isUserInDepartment(int $userId, string $department): bool
    {
        return $this->where('user_id', $userId)
            ->where('department', $department)
            ->countAllResults() > 0;
    }
}
