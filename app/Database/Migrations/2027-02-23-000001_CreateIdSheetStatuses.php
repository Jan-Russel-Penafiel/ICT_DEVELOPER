<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class CreateIdSheetStatuses extends Migration
{
    public function up(): void
    {
        $id = ['type' => 'INT', 'unsigned' => true];
        $this->forge->addField([
            'id' => $id + ['auto_increment' => true],
            'registration_link_id' => $id,
            'campus_id' => $id,
            'worksheet' => ['type' => 'CHAR', 'constraint' => 64],
            'student_no' => ['type' => 'VARCHAR', 'constraint' => 50],
            'student_name' => ['type' => 'VARCHAR', 'constraint' => 162],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30],
            'changed_by' => $id,
            'changed_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['worksheet', 'student_no']);
        $this->forge->addKey(['changed_by', 'status', 'campus_id']);
        $this->forge->addForeignKey('registration_link_id', 'registration_links', 'id');
        $this->forge->addForeignKey('campus_id', 'campuses', 'id');
        $this->forge->addForeignKey('changed_by', 'users', 'id');
        $this->forge->createTable('id_sheet_statuses');
    }

    public function down(): void
    {
        if ($this->db->table('id_sheet_statuses')->countAllResults()) {
            throw new RuntimeException('Preserve ID printing history before rolling back.');
        }
        $this->forge->dropTable('id_sheet_statuses');
    }
}
