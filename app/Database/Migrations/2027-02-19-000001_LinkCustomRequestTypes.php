<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class LinkCustomRequestTypes extends Migration
{
    private const INDEX = 'idx_repair_request_type';
    private const FOREIGN_KEY = 'fk_repair_request_type';

    public function up(): void
    {
        $this->forge->addColumn('repair_requests', [
            'request_type_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey(['request_type_id', 'deleted_at'], false, false, self::INDEX);
        if ($this->db->DBDriver !== 'SQLite3') {
            $this->forge->addForeignKey('request_type_id', 'request_types', 'id', 'RESTRICT', 'RESTRICT', self::FOREIGN_KEY);
        }
        if (! $this->forge->processIndexes('repair_requests')) {
            throw new \RuntimeException('Could not index the request type.');
        }

        // Older custom requests without answers are indistinguishable from free-text Others.
        $types = $this->db->table('request_types')->select('id, label')->where('form_key', null)->get()->getResultArray();
        foreach ($types as $type) {
            $this->db->table('repair_requests')
                ->where('request_type_id', null)
                ->where('custom_answers IS NOT NULL')
                ->where('service_type_others', 1)
                ->where('service_type_others_specify', $type['label'])
                ->update(['request_type_id' => $type['id']]);
        }
    }

    public function down(): void
    {
        if ($this->db->DBDriver !== 'SQLite3') {
            $this->forge->dropForeignKey('repair_requests', self::FOREIGN_KEY);
        }
        $this->forge->dropKey('repair_requests', self::INDEX, false);
        $this->forge->dropColumn('repair_requests', 'request_type_id');
    }
}
