<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class RemoveDepartmentFromStaffProfiles extends Migration
{
    private const DEPARTMENT_INDEXES = [
        'idx_staff_profiles_department_user',
        'idx_staff_profiles_supervisor_dept',
    ];

    public function up(): void
    {
        if ($this->db->fieldExists('department', 'staff_profiles')) {
            foreach (['MIT' => 'chief_ict', 'MIS' => 'chief_mis'] as $department => $chiefRole) {
                $this->db->query(
                    'UPDATE staff_profiles
                     SET supervisor_user_id = (
                         SELECT MIN(agu.user_id)
                         FROM auth_groups_users agu
                         JOIN users u ON u.id = agu.user_id
                         WHERE agu.`group` = ?
                           AND u.active = 1
                           AND u.deleted_at IS NULL
                         HAVING COUNT(*) = 1
                     )
                     WHERE supervisor_user_id IS NULL
                       AND department = ?',
                    [$chiefRole, $department]
                );
            }

            $unassignedLegacyProfiles = $this->db->table('staff_profiles')
                ->where('supervisor_user_id', null)
                ->where('department IS NOT NULL', null, false)
                ->countAllResults();
            if ($unassignedLegacyProfiles > 0) {
                log_message(
                    'warning',
                    'Removing staff_profiles.department while {count} legacy staff profiles have no unique active chief supervisor.',
                    ['count' => $unassignedLegacyProfiles]
                );
            }
        }

        $indexes = $this->db->getIndexData('staff_profiles');
        foreach (self::DEPARTMENT_INDEXES as $indexName) {
            if (isset($indexes[$indexName]) && ! $this->forge->dropKey('staff_profiles', $indexName, false)) {
                throw new RuntimeException("Failed to drop index {$indexName} from staff_profiles.");
            }
        }

        if ($this->db->fieldExists('supervisor_user_id', 'staff_profiles')) {
            $indexes = $this->db->getIndexData('staff_profiles');
            if (! isset($indexes['idx_staff_profiles_supervisor'])) {
                $this->forge->addKey('supervisor_user_id', false, false, 'idx_staff_profiles_supervisor');
                if (! $this->forge->processIndexes('staff_profiles')) {
                    throw new RuntimeException('Failed to create the staff supervisor index.');
                }
            }
        }

        if ($this->db->fieldExists('department', 'staff_profiles')) {
            $this->forge->dropColumn('staff_profiles', 'department');
        }
    }

    public function down(): void
    {
        if (! $this->db->fieldExists('department', 'staff_profiles')) {
            $this->forge->addColumn('staff_profiles', [
                'department' => [
                    'type' => 'ENUM',
                    'constraint' => ['MIT', 'MIS'],
                    'null' => true,
                    'after' => 'campus_id',
                ],
            ]);
        }

        $this->db->query(
            'UPDATE staff_profiles sp
             JOIN auth_groups_users agu ON agu.user_id = sp.supervisor_user_id
             SET sp.department = CASE agu.`group`
                 WHEN "chief_ict" THEN "MIT"
                 WHEN "chief_mis" THEN "MIS"
                 ELSE sp.department
             END
             WHERE agu.`group` IN ("chief_ict", "chief_mis")'
        );

        $indexes = $this->db->getIndexData('staff_profiles');
        if (isset($indexes['idx_staff_profiles_supervisor']) && ! $this->forge->dropKey('staff_profiles', 'idx_staff_profiles_supervisor', false)) {
            throw new RuntimeException('Failed to drop the staff supervisor index.');
        }

        $indexes = $this->db->getIndexData('staff_profiles');
        if (! isset($indexes['idx_staff_profiles_supervisor_dept'])) {
            $this->db->query('CREATE INDEX idx_staff_profiles_supervisor_dept ON staff_profiles (supervisor_user_id, department)');
        }
        if (! isset($indexes['idx_staff_profiles_department_user'])) {
            $this->db->query('CREATE INDEX idx_staff_profiles_department_user ON staff_profiles (department, user_id)');
        }
    }
}
