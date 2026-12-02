<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Add risk level to request tables
 * Allows Triads to mark requests High/Low Risk without requiring a staff assignment.
 */
class AddRiskLevelToRequests extends Migration
{
    public function up(): void
    {
        $tables = ['id_requests', 'repair_requests', 'reset_requests'];

        foreach ($tables as $table) {
            if (!$this->db->fieldExists('risk_level', $table)) {
                $this->forge->addColumn($table, [
                    'risk_level' => [
                        'type'       => 'ENUM',
                        'constraint' => ['high', 'low'],
                        'null'       => true,
                        'after'      => 'status',
                    ],
                ]);
            }
        }
    }

    public function down(): void
    {
        $tables = ['id_requests', 'repair_requests', 'reset_requests'];

        foreach ($tables as $table) {
            if ($this->db->fieldExists('risk_level', $table)) {
                $this->forge->dropColumn($table, 'risk_level');
            }
        }
    }
}
