<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Add risk level to task assignments
 * Allows Triads (ICT In-charge) to mark requests as High Risk or Low Risk
 * when routing them to supervisors/chairpersons.
 */
class AddRiskLevelToTaskAssignments extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('risk_level', 'task_assignments')) {
            $this->forge->addColumn('task_assignments', [
                'risk_level' => [
                    'type'       => 'ENUM',
                    'constraint' => ['high', 'low'],
                    'null'       => true,
                    'after'      => 'assignment_stage',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('risk_level', 'task_assignments')) {
            $this->forge->dropColumn('task_assignments', 'risk_level');
        }
    }
}
