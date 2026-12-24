<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class CreateCompletedIdRecords extends Migration
{
    public function up(): void
    {
        $id = ['type' => 'INT', 'unsigned' => true];
        $this->forge->addField([
            'id' => $id + ['auto_increment' => true],
            'student_id' => $id,
            'registration_link_id' => $id,
            'recorded_by' => $id,
            'reference_no' => ['type' => 'VARCHAR', 'constraint' => 32],
            'source' => ['type' => 'VARCHAR', 'constraint' => 4],
            'received_by' => ['type' => 'VARCHAR', 'constraint' => 160],
            'released_at' => ['type' => 'DATETIME'],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('reference_no');
        $this->forge->addUniqueKey('student_id');
        $this->forge->addKey(['recorded_by', 'released_at']);
        $this->forge->addForeignKey('student_id', 'students', 'id');
        $this->forge->addForeignKey('registration_link_id', 'registration_links', 'id');
        $this->forge->addForeignKey('recorded_by', 'users', 'id');
        $this->forge->createTable('completed_id_records', true);
    }

    public function down(): void
    {
        if ($this->db->table('completed_id_records')->countAllResults() > 0) {
            throw new RuntimeException('Preserve imported ID history before rolling back this migration.');
        }
        $this->forge->dropTable('completed_id_records', true);
    }
}
