<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRequestTypeToAssignmentHistory extends Migration
{
    public function up()
    {
        // Drop the foreign key constraint on request_id if it exists
        $db = \Config\Database::connect();
        $foreignKeys = $db->getForeignKeyData('assignment_history');
        
        foreach ($foreignKeys as $key) {
            if ($key->constraint_name === 'assignment_history_request_id_foreign') {
                $this->forge->dropForeignKey('assignment_history', 'assignment_history_request_id_foreign');
                break;
            }
        }
        
        // Add request_type column
        $this->forge->addColumn('assignment_history', [
            'request_type' => [
                'type' => 'VARCHAR',
                'constraint' => '50',
                'default' => 'repair_request',
                'after' => 'request_id',
            ],
        ]);
        
        // Add index for better query performance
        $this->db->query('CREATE INDEX idx_assignment_history_request ON assignment_history (request_id, request_type, created_at)');
    }

    public function down()
    {
        // Drop the index
        $this->db->query('DROP INDEX IF EXISTS idx_assignment_history_request ON assignment_history');
        
        // Remove the request_type column
        $this->forge->dropColumn('assignment_history', 'request_type');
    }
}
