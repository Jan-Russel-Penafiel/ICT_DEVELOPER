<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAssignmentStageToTaskAssignments extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('task_assignments', [
            'assignment_stage' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'staff',
                'after'      => 'request_type',
            ],
        ]);

        if ($this->db->tableExists('auth_groups_users')) {
            $this->db->query(
                "UPDATE task_assignments
                 SET assignment_stage = 'supervisor'
                 WHERE assigned_by_user_id IN (
                     SELECT user_id FROM auth_groups_users WHERE `group` = 'triads'
                 )
                 AND assigned_to_user_id IN (
                     SELECT user_id FROM auth_groups_users WHERE `group` IN ('mit_chairperson', 'mis_chairperson')
                 )"
            );
        }
    }

    public function down(): void
    {
        $this->forge->dropColumn('task_assignments', 'assignment_stage');
    }
}
