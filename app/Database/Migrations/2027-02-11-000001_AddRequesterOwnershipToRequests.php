<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddRequesterOwnershipToRequests extends Migration
{
    private array $tables = [
        'id_requests',
        'repair_requests',
        'institutional_email_requests',
        'reset_requests',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! $this->db->fieldExists('requester_user_id', $table)) {
                $this->forge->addColumn($table, [
                    'requester_user_id' => [
                        'type' => 'INT',
                        'constraint' => 11,
                        'unsigned' => true,
                        'null' => true,
                    ],
                ]);
            }

            $index = 'idx_' . $table . '_requester_user_id';
            if (! isset($this->db->getIndexData($table)[$index])) {
                $this->db->query("CREATE INDEX {$index} ON {$table} (requester_user_id)");
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            $index = 'idx_' . $table . '_requester_user_id';
            if (isset($this->db->getIndexData($table)[$index])) {
                $this->db->query("DROP INDEX {$index} ON {$table}");
            }

            if ($this->db->fieldExists('requester_user_id', $table)) {
                $this->forge->dropColumn($table, 'requester_user_id');
            }
        }
    }
}
