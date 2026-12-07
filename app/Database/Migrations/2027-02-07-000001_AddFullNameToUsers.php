<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddFullNameToUsers extends Migration
{
    public function up(): void
    {
        $table = config('Auth')->tables['users'];
        $this->forge->addColumn($table, [
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true, 'after' => 'username'],
        ]);

        $this->db->table($table)
            ->set('full_name', 'username', false)
            ->where('full_name', null)
            ->update();
    }

    public function down(): void
    {
        $this->forge->dropColumn(config('Auth')->tables['users'], 'full_name');
    }
}
