<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddInstitutionalEmailRepairDetails extends Migration
{
    public function up(): void
    {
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

    public function down(): void
    {
        $this->forge->dropColumn('repair_requests', [
            'service_type_institutional_email',
            'institutional_email',
        ]);
    }
}
