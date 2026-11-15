<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRequestTypeToTaskAssignments extends Migration
{
    public function up()
    {
        // Drop the foreign key constraint on request_id
        $this->forge->dropForeignKey('task_assignments', 'task_assignments_request_id_foreign');
        
        // Add request_type column
        $this->forge->addColumn('task_assignments', [
            'request_type' => [
                'type' => 'VARCHAR',
                'constraint' => '50',
                'default' => 'repair_request',
                'after' => 'request_id',
            ],
        ]);
        
        // Add index for better query performance
        $this->forge->addKey(['request_id', 'request_type']);
    }

    public function down()
    {
        // Remove the request_type column
        $this->forge->dropColumn('task_assignments', 'request_type');
        
        // Re-add the foreign key constraint
        $this->forge->processIndexes('task_assignments');
        $foreignKeys = [
            [
                'constraint_name' => 'task_assignments_request_id_foreign',
                'table' => 'task_assignments',
                'column' => 'request_id',
                'foreign_table' => 'repair_requests',
                'foreign_column' => 'id',
                'on_delete' => 'CASCADE',
                'on_update' => 'CASCADE',
            ],
        ];
        
        foreach ($foreignKeys as $key) {
            $this->forge->addForeignKey(
                $key['column'],
                $key['foreign_table'],
                $key['foreign_column'],
                $key['on_delete'],
                $key['on_update']
            );
        }
    }
}
