<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

final class AddQueryPerformanceIndexes extends Migration
{
    /**
     * @var array<string, array{0: string, 1: list<string>}>
     */
    private array $indexes = [
        'idx_task_assignments_request_stage' => [
            'task_assignments',
            ['request_id', 'request_type', 'assignment_stage', 'deleted_at', 'assigned_at'],
        ],
        'idx_task_assignments_assignee_stage' => [
            'task_assignments',
            ['assigned_to_user_id', 'assignment_stage', 'deleted_at', 'assigned_at'],
        ],
        'idx_notifications_user_deleted_created' => [
            'notifications',
            ['user_id', 'deleted_at', 'created_at'],
        ],
        'idx_repair_requests_deleted_created' => [
            'repair_requests',
            ['deleted_at', 'created_at'],
        ],
        'idx_repair_requests_status_deleted_created' => [
            'repair_requests',
            ['status', 'deleted_at', 'created_at'],
        ],
        'idx_reset_requests_deleted_created' => [
            'reset_requests',
            ['deleted_at', 'created_at'],
        ],
        'idx_reset_requests_student_status' => [
            'reset_requests',
            ['student_id', 'status'],
        ],
        'idx_reset_requests_verified_by' => [
            'reset_requests',
            ['verified_by'],
        ],
        'idx_id_requests_deleted_created' => [
            'id_requests',
            ['deleted_at', 'created_at'],
        ],
        'idx_id_requests_status_deleted_created' => [
            'id_requests',
            ['status', 'deleted_at', 'created_at'],
        ],
        'idx_id_requests_registration_link' => [
            'id_requests',
            ['registration_link_id'],
        ],
        'idx_students_campus_section_deleted' => [
            'students',
            ['campus_id', 'section', 'deleted_at'],
        ],
        'idx_registration_links_active_window' => [
            'registration_links',
            ['is_active', 'deleted_at', 'opens_at', 'closes_at'],
        ],
        'idx_registration_links_created_by' => [
            'registration_links',
            ['created_by'],
        ],
        'idx_accounts_batch_created' => [
            'accounts',
            ['account_batch_id', 'created_at'],
        ],
        'idx_accounts_student_id' => [
            'accounts',
            ['student_id'],
        ],
        'idx_account_batches_campus_created' => [
            'account_batches',
            ['campus_id', 'created_at'],
        ],
        'idx_account_batches_created_by' => [
            'account_batches',
            ['created_by'],
        ],
        'idx_status_logs_entity_created' => [
            'status_logs',
            ['entity_type', 'entity_id', 'created_at'],
        ],
        'idx_status_logs_user_id' => [
            'status_logs',
            ['user_id'],
        ],
        'idx_staff_profiles_department_user' => [
            'staff_profiles',
            ['department', 'user_id'],
        ],
        'idx_activity_logs_module_created_id' => [
            'activity_logs',
            ['module', 'created_at', 'id'],
        ],
        'idx_activity_logs_user_created_id' => [
            'activity_logs',
            ['user_id', 'created_at', 'id'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $indexName => [$table, $columns]) {
            if (isset($this->db->getIndexData($table)[$indexName])) {
                continue;
            }

            $this->forge->addKey($columns, false, false, $indexName);

            if (! $this->forge->processIndexes($table)) {
                throw new RuntimeException("Failed to create index {$indexName} on {$table}.");
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $indexName => [$table]) {
            if (! isset($this->db->getIndexData($table)[$indexName])) {
                continue;
            }

            if (! $this->forge->dropKey($table, $indexName, false)) {
                throw new RuntimeException("Failed to drop index {$indexName} from {$table}.");
            }
        }
    }
}
