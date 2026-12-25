<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class IndexPortalQueues extends Migration
{
    private const INDEXES = [
        'idx_task_visibility' => ['task_assignments', ['request_type', 'deleted_at', 'assigned_to_user_id', 'assignment_stage', 'request_id']],
        'idx_id_queue_created' => ['id_requests', ['type', 'deleted_at', 'created_at']],
        'idx_email_queue_created' => ['institutional_email_requests', ['deleted_at', 'created_at']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => [$table, $fields]) {
            if (isset($this->db->getIndexData($table)[$name])) {
                continue;
            }
            $this->forge->addKey($fields, false, false, $name);
            if (! $this->forge->processIndexes($table)) {
                throw new RuntimeException("Failed to create {$name}.");
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $name => [$table]) {
            if (isset($this->db->getIndexData($table)[$name]) && ! $this->forge->dropKey($table, $name, false)) {
                throw new RuntimeException("Failed to drop {$name}.");
            }
        }
    }
}
