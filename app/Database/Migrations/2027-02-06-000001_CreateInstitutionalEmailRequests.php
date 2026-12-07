<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateInstitutionalEmailRequests extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'request_no' => ['type' => 'VARCHAR', 'constraint' => 32],
            'office' => ['type' => 'VARCHAR', 'constraint' => 160],
            'client_name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 30],
            'institutional_email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'request_date' => ['type' => 'DATETIME'],
            'service_description' => ['type' => 'TEXT'],
            'is_priority' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'schedule' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'received_by_staff_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'received_by_signature' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'received_at' => ['type' => 'DATETIME', 'null' => true],
            'can_be_repaired' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'diagnosis_parts_replacement' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'diagnosis_cost_exceeds_30_percent' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'diagnosis_incompatible_software' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'acquisition_cost' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'assessment' => ['type' => 'TEXT', 'null' => true],
            'assessment_date' => ['type' => 'DATE', 'null' => true],
            'assessed_by_staff_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'assessed_by_signature' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'conforme_client_name' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'conforme_signature' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'conforme_date' => ['type' => 'DATETIME', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'submitted'],
            'risk_level' => ['type' => 'ENUM', 'constraint' => ['high', 'low'], 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('request_no');
        $this->forge->addKey(['status', 'deleted_at', 'created_at']);
        $this->forge->createTable('institutional_email_requests', true);

        $this->db->query(
            'INSERT INTO institutional_email_requests (
                id, request_no, office, client_name, contact_number, institutional_email, request_date,
                service_description, is_priority, schedule, received_by_staff_id, received_by_signature,
                received_at, can_be_repaired, diagnosis_parts_replacement, diagnosis_cost_exceeds_30_percent,
                diagnosis_incompatible_software, acquisition_cost, assessment, assessment_date,
                assessed_by_staff_id, assessed_by_signature, conforme_client_name, conforme_signature,
                conforme_date, status, risk_level, created_at, updated_at, deleted_at
            )
            SELECT id, request_no, office, client_name, contact_number, institutional_email, request_date,
                service_description, is_priority, schedule, received_by_staff_id, received_by_signature,
                received_at, can_be_repaired, diagnosis_parts_replacement, diagnosis_cost_exceeds_30_percent,
                diagnosis_incompatible_software, acquisition_cost, assessment, assessment_date,
                assessed_by_staff_id, assessed_by_signature, conforme_client_name, conforme_signature,
                conforme_date, status, risk_level, created_at, updated_at, deleted_at
            FROM repair_requests
            WHERE service_type_institutional_email = 1'
        );

        $ids = array_map(
            'intval',
            array_column(
                $this->db->table('institutional_email_requests')->select('id')->get()->getResultArray(),
                'id'
            )
        );
        if ($ids !== []) {
            $this->db->table('task_assignments')
                ->whereIn('request_id', $ids)
                ->where('request_type', 'repair_request')
                ->update(['request_type' => 'institutional_email_request']);
            $this->db->table('assignment_history')
                ->whereIn('request_id', $ids)
                ->where('request_type', 'repair_request')
                ->update(['request_type' => 'institutional_email_request']);
            $this->db->table('notifications')
                ->whereIn('request_id', $ids)
                ->where('request_type', 'repair_request')
                ->update(['request_type' => 'institutional_email_request']);
            $this->db->table('status_logs')
                ->whereIn('entity_id', $ids)
                ->where('entity_type', 'repair_request')
                ->update(['entity_type' => 'institutional_email_request']);
            $this->db->table('repair_requests')->whereIn('id', $ids)->delete();
        }

        $this->forge->dropColumn('repair_requests', [
            'service_type_institutional_email',
            'institutional_email',
        ]);
    }

    public function down(): void
    {
        if (! $this->db->fieldExists('service_type_institutional_email', 'repair_requests')) {
            $this->forge->addColumn('repair_requests', [
                'service_type_institutional_email' => [
                    'type' => 'TINYINT',
                    'constraint' => 1,
                    'default' => 0,
                    'after' => 'service_type_it_assistance',
                ],
                'institutional_email' => [
                    'type' => 'VARCHAR',
                    'constraint' => 190,
                    'null' => true,
                    'after' => 'service_type_institutional_email',
                ],
            ]);
        }

        $this->db->query(
            'INSERT INTO repair_requests (
                id, request_no, office, client_name, contact_number, request_date,
                service_type_network, service_type_hardware, service_type_software,
                service_type_it_assistance, service_type_others, service_type_others_specify,
                service_type_institutional_email, institutional_email, service_description,
                is_priority, schedule, received_by_staff_id, received_by_signature, received_at,
                can_be_repaired, diagnosis_parts_replacement, diagnosis_cost_exceeds_30_percent,
                diagnosis_incompatible_software, acquisition_cost, assessment, assessment_date,
                assessed_by_staff_id, assessed_by_signature, conforme_client_name, conforme_signature,
                conforme_date, status, risk_level, created_at, updated_at, deleted_at
            )
            SELECT id, request_no, office, client_name, contact_number, request_date,
                0, 0, 0, 0, 0, NULL, 1, institutional_email, service_description,
                is_priority, schedule, received_by_staff_id, received_by_signature, received_at,
                can_be_repaired, diagnosis_parts_replacement, diagnosis_cost_exceeds_30_percent,
                diagnosis_incompatible_software, acquisition_cost, assessment, assessment_date,
                assessed_by_staff_id, assessed_by_signature, conforme_client_name, conforme_signature,
                conforme_date, status, risk_level, created_at, updated_at, deleted_at
            FROM institutional_email_requests'
        );

        $ids = array_map(
            'intval',
            array_column(
                $this->db->table('institutional_email_requests')->select('id')->get()->getResultArray(),
                'id'
            )
        );
        if ($ids !== []) {
            $this->db->table('task_assignments')
                ->whereIn('request_id', $ids)
                ->where('request_type', 'institutional_email_request')
                ->update(['request_type' => 'repair_request']);
            $this->db->table('assignment_history')
                ->whereIn('request_id', $ids)
                ->where('request_type', 'institutional_email_request')
                ->update(['request_type' => 'repair_request']);
            $this->db->table('notifications')
                ->whereIn('request_id', $ids)
                ->where('request_type', 'institutional_email_request')
                ->update(['request_type' => 'repair_request']);
            $this->db->table('status_logs')
                ->whereIn('entity_id', $ids)
                ->where('entity_type', 'institutional_email_request')
                ->update(['entity_type' => 'repair_request']);
        }

        $this->forge->dropTable('institutional_email_requests', true);
    }
}
