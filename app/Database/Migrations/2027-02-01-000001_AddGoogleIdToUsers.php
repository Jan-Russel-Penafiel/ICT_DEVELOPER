<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGoogleIdToUsers extends Migration
{
    private const INDEX_NAME = 'users_google_id_unique';

    public function up(): void
    {
        if (! $this->db->fieldExists('google_id', 'users')) {
            $this->forge->addColumn('users', [
                'google_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
            ]);
        }

        $this->forge->addUniqueKey('google_id', self::INDEX_NAME);
        $this->forge->processIndexes('users');
    }

    public function down(): void
    {
        $this->forge->dropKey('users', self::INDEX_NAME, false);
        $this->forge->dropColumn('users', 'google_id');
    }
}
