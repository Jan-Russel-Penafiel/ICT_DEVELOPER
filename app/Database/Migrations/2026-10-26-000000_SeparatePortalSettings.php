<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class SeparatePortalSettings extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'key' => ['type' => 'VARCHAR', 'constraint' => 80],
            'value' => ['type' => 'VARCHAR', 'constraint' => 255],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('key', true);
        $this->forge->createTable('ict_settings', true);

        if (! $this->db->tableExists('settings')) {
            return;
        }

        $legacy = $this->db->table('settings')
            ->select('key, value, updated_at')
            ->whereIn('key', ['replacement_fee', 'release_offset_months', 'email_domain'])
            ->where('value IS NOT NULL');
        if ($this->db->fieldExists('class', 'settings')) {
            // Earlier deployments could write portal rows with a blank class in non-strict mode.
            $legacy->where('class', '')->orderBy('id', 'DESC');
        }

        foreach ($legacy->get()->getResultArray() as $row) {
            $this->db->table('ict_settings')->ignore(true)->insert($row);
        }
    }

    public function down(): void
    {
        // Keep the current portal values and the legacy rows available during a code rollback.
    }
}
