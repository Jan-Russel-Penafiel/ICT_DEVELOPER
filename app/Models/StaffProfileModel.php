<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;

final class StaffProfileModel extends BaseIctModel
{
    protected $table = 'staff_profiles';
    protected $useSoftDeletes = true;
    protected $allowedFields = ['user_id', 'campus_id', 'supervisor_user_id', 'deleted_at'];

    public static function staffUserIds(): BaseBuilder
    {
        $roles = array_diff(array_keys(config('AuthGroups')->groups), ['requester']);

        return db_connect()->table(config('Auth')->tables['groups_users'])
            ->select('user_id')
            ->whereIn('group', $roles);
    }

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

    /** A null campus on an active profile allows all campuses. A missing profile allows none. */
    public function campusScopeForUser(int $userId): ?int
    {
        $profile = $this->select('campus_id')->where('user_id', $userId)->first();

        if ($profile === null) {
            return -1;
        }

        return $profile['campus_id'] === null ? null : (int) $profile['campus_id'];
    }

    /**
     * Get active staff assigned to supervisors with the specified chief role.
     */
    public function getStaffBySupervisorRole(string $supervisorRole): array
    {
        if (! \in_array($supervisorRole, ['chief_ict', 'chief_mis'], true)) {
            return [];
        }

        return $this->select("staff_profiles.*, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, users.id as user_id")
            ->select("(SELECT agu.group FROM auth_groups_users agu WHERE agu.user_id = users.id ORDER BY CASE WHEN agu.group IN ('ict', 'id_staff', 'it_officer', 'information_system_analyst', 'technical_staff_ict', 'staff') THEN 0 ELSE 1 END, agu.group LIMIT 1) AS role", false)
            ->select("(SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles", false)
            ->join('users', 'users.id = staff_profiles.user_id')
            ->where(
                'staff_profiles.supervisor_user_id IN (SELECT user_id FROM auth_groups_users WHERE `group` = '
                    . $this->db->escape($supervisorRole) . ')',
                null,
                false
            )
            ->where('users.active', 1)
            ->where('users.deleted_at', null)
            ->findAll();
    }

    /**
     * Get active staff assigned to a supervisor.
     */
    public function getStaffBySupervisor(int $supervisorUserId): array
    {
        return $this->select("staff_profiles.*, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, users.id as user_id")
            ->select("(SELECT agu.group FROM auth_groups_users agu WHERE agu.user_id = users.id ORDER BY CASE WHEN agu.group IN ('ict', 'id_staff', 'it_officer', 'information_system_analyst', 'technical_staff_ict', 'staff') THEN 0 ELSE 1 END, agu.group LIMIT 1) AS role", false)
            ->select("(SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles", false)
            ->join('users', 'users.id = staff_profiles.user_id')
            ->where('staff_profiles.supervisor_user_id', $supervisorUserId)
            ->where('users.active', 1)
            ->where('users.deleted_at', null)
            ->findAll();
    }

    /**
     * Get user IDs for all profiles assigned to a supervisor, including inactive accounts.
     *
     * @return list<int>
     */
    public function getUserIdsBySupervisor(int $supervisorUserId): array
    {
        $profiles = $this->select('user_id')
            ->where('supervisor_user_id', $supervisorUserId)
            ->findAll();

        return array_map(static fn (array $profile): int => (int) $profile['user_id'], $profiles);
    }

    /**
     * Get supervisor for a user
     */
    public function getSupervisorForUser(int $userId): ?int
    {
        $profile = $this->select('supervisor_user_id')->where('user_id', $userId)->first();

        if ($profile === null || empty($profile['supervisor_user_id'])) {
            return null;
        }

        return (int) $profile['supervisor_user_id'];
    }

    public function updateSupervisorAssignment(int $userId, ?int $supervisorUserId): bool
    {
        $profile = $this->withDeleted()->where('user_id', $userId)->first();

        if ($profile === null) {
            return $this->insert([
                'user_id' => $userId,
                'supervisor_user_id' => $supervisorUserId,
            ]) !== false;
        }

        return $this->withDeleted()->update((int) $profile['id'], [
            'supervisor_user_id' => $supervisorUserId,
            'deleted_at' => null,
        ]);
    }
}
