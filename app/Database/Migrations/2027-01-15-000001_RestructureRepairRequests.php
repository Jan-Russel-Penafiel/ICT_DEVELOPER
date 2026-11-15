<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RestructureRepairRequests extends Migration
{
    public function up()
    {
        // Drop old repair_requests table
        $this->forge->dropTable('repair_requests', true);

        // Create new repair_requests table based on the diagram
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true
            ],
            'request_no' => [
                'type' => 'VARCHAR',
                'constraint' => 32
            ],
            // Client Information
            'office' => [
                'type' => 'VARCHAR',
                'constraint' => 160
            ],
            'client_name' => [
                'type' => 'VARCHAR',
                'constraint' => 160
            ],
            'contact_number' => [
                'type' => 'VARCHAR',
                'constraint' => 30
            ],
            'request_date' => [
                'type' => 'DATETIME'
            ],
            // Service Type (checkbox options)
            'service_type_network' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'service_type_hardware' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'service_type_software' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'service_type_it_assistance' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'service_type_others' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'service_type_others_specify' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true
            ],
            // Service Description
            'service_description' => [
                'type' => 'TEXT'
            ],
            // Priority and Schedule
            'is_priority' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'schedule' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true
            ],
            // Request received by
            'received_by_staff_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true
            ],
            'received_by_signature' => [
                'type' => 'VARCHAR',
                'constraint' => 160,
                'null' => true
            ],
            'received_at' => [
                'type' => 'DATETIME',
                'null' => true
            ],
            // Diagnosis
            'can_be_repaired' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'null' => true,
                'comment' => '1=Yes, 0=No, NULL=Not yet diagnosed'
            ],
            'diagnosis_parts_replacement' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'diagnosis_cost_exceeds_30_percent' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'diagnosis_incompatible_software' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0
            ],
            'acquisition_cost' => [
                'type' => 'DECIMAL',
                'constraint' => '10,2',
                'null' => true
            ],
            // Assessment
            'assessment' => [
                'type' => 'TEXT',
                'null' => true
            ],
            'assessment_date' => [
                'type' => 'DATE',
                'null' => true
            ],
            'assessed_by_staff_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true
            ],
            'assessed_by_signature' => [
                'type' => 'VARCHAR',
                'constraint' => 160,
                'null' => true
            ],
            // Conforme (Client Acknowledgment)
            'conforme_client_name' => [
                'type' => 'VARCHAR',
                'constraint' => 160,
                'null' => true
            ],
            'conforme_signature' => [
                'type' => 'VARCHAR',
                'constraint' => 160,
                'null' => true
            ],
            'conforme_date' => [
                'type' => 'DATETIME',
                'null' => true
            ],
            // Status tracking
            'status' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'default' => 'submitted'
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true
            ]
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('request_no');
        $this->forge->addKey('status');
        $this->forge->addKey('received_by_staff_id');
        $this->forge->addKey('assessed_by_staff_id');
        $this->forge->createTable('repair_requests', true);
    }

    public function down()
    {
        $this->forge->dropTable('repair_requests', true);
    }
}
