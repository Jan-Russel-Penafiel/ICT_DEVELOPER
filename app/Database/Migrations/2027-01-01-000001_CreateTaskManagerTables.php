<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Task Manager System Migration
 * Creates tables for hierarchical task assignment, notifications, and audit trail
 */
class CreateTaskManagerTables extends Migration
{
    public function up(): void
    {
        // Extend staff_profiles table with department column
        $fields = [
            'department' => [
                'type' => 'ENUM',
                'constraint' => ['MIT', 'MIS'],
                'null' => true,
                'after' => 'campus_id',
            ],
        ];

        // Check if column already exists
        $db = \Config\Database::connect();
        $fields_in_db = $db->getFieldNames('staff_profiles');

        if (!in_array('department', $fields_in_db)) {
            $this->forge->addColumn('staff_profiles', $fields);
        }

        // Add index for supervisor and department lookups if not exists
        if (!$this->db->query("SHOW INDEX FROM staff_profiles WHERE Key_name = 'idx_staff_profiles_supervisor_dept'")->getNumRows()) {
            $this->db->query('CREATE INDEX idx_staff_profiles_supervisor_dept ON staff_profiles (supervisor_user_id, department)');
        }

        // Create task_assignments table
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'request_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'assigned_to_user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'assigned_by_user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'assignment_notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'assigned_at' => [
                'type' => 'DATETIME',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('request_id');
        $this->forge->addKey('assigned_to_user_id');
        $this->forge->addForeignKey('request_id', 'repair_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('assigned_to_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('assigned_by_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('task_assignments', true);

        // Create notifications table
        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'type' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
            ],
            'request_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            'message' => [
                'type' => 'VARCHAR',
                'constraint' => 500,
            ],
            'data' => [
                'type' => 'TEXT',
                'null' => true,
                'comment' => 'JSON data for notification details',
            ],
            'is_read' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
            ],
            'read_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'is_read', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('request_id', 'repair_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('notifications', true);

        // Create assignment_history table
        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'request_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'event_type' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
            ],
            'from_user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            'to_user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            'from_status' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'null' => true,
            ],
            'to_status' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'null' => true,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'metadata' => [
                'type' => 'TEXT',
                'null' => true,
                'comment' => 'JSON metadata for additional context',
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['request_id', 'created_at']);
        $this->forge->addKey('event_type');
        $this->forge->addForeignKey('request_id', 'repair_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('assignment_history', true);

        // Create task_notes table for general notes
        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'request_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'author_user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'note_type' => [
                'type' => 'ENUM',
                'constraint' => ['assignment', 'status_update', 'general'],
                'default' => 'general',
            ],
            'note' => [
                'type' => 'TEXT',
            ],
            'is_edited' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['request_id', 'created_at']);
        $this->forge->addForeignKey('request_id', 'repair_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('author_user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('task_notes', true);

        // Add indexes for performance
        $this->db->query('CREATE INDEX idx_repair_requests_status_created ON repair_requests (status, created_at)');
        $this->db->query('CREATE INDEX idx_repair_requests_equipment ON repair_requests (equipment)');
        $this->db->query('CREATE INDEX idx_repair_requests_requester ON repair_requests (requester)');
    }

    public function down(): void
    {
        // Drop tables in reverse order
        $this->forge->dropTable('task_notes', true);
        $this->forge->dropTable('assignment_history', true);
        $this->forge->dropTable('notifications', true);
        $this->forge->dropTable('task_assignments', true);

        // Drop indexes
        $this->db->query('DROP INDEX IF EXISTS idx_repair_requests_requester ON repair_requests');
        $this->db->query('DROP INDEX IF EXISTS idx_repair_requests_equipment ON repair_requests');
        $this->db->query('DROP INDEX IF EXISTS idx_repair_requests_status_created ON repair_requests');
        $this->db->query('DROP INDEX IF EXISTS idx_staff_profiles_supervisor_dept ON staff_profiles');

        // Remove columns from staff_profiles
        $this->forge->dropColumn('staff_profiles', ['supervisor_user_id', 'department']);
    }
}
