<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Drop task_notes table
 * Removes the staff member task notes functionality
 */
class DropTaskNotesTable extends Migration
{
    public function up(): void
    {
        // Drop task_notes table if it exists
        $this->forge->dropTable('task_notes', true);
    }

    public function down(): void
    {
        // Recreate task_notes table if migration is rolled back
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
    }
}
