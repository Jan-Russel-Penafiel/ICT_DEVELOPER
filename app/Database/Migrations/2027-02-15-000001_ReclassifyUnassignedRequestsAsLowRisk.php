<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class ReclassifyUnassignedRequestsAsLowRisk extends Migration
{
    private const REQUEST_TYPES = [
        'repair_requests' => ['repair_request'],
        'institutional_email_requests' => ['institutional_email_request'],
        'id_requests' => ['id_request', 'replacement'],
        'reset_requests' => ['reset'],
    ];

    public function up(): void
    {
        foreach (self::REQUEST_TYPES as $table => $requestTypes) {
            if (! $this->db->tableExists($table) || ! $this->db->fieldExists('risk_level', $table)) {
                continue;
            }

            $escapedTypes = implode(', ', array_map(
                fn (string $requestType): string => $this->db->escape($requestType),
                $requestTypes
            ));
            $tableName = $this->db->getPrefix() . $table;
            $assignmentTable = $this->db->getPrefix() . 'task_assignments';

            $this->db->query(
                'UPDATE ' . $tableName
                . ' SET risk_level = ' . $this->db->escape('low')
                . ' WHERE deleted_at IS NULL'
                . ' AND (risk_level IS NULL OR risk_level <> ' . $this->db->escape('low') . ')'
                . ' AND NOT EXISTS (SELECT 1 FROM ' . $assignmentTable . ' ta'
                . ' WHERE ta.request_id = ' . $tableName . '.id'
                . ' AND ta.request_type IN (' . $escapedTypes . ')'
                . ' AND ta.deleted_at IS NULL)'
            );
        }
    }

    public function down(): void
    {
        // Original risk levels cannot be recovered after reclassification.
    }
}
