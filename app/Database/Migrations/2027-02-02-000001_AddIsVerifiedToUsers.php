<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddIsVerifiedToUsers extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('is_verified', 'users')) {
            $this->forge->addColumn('users', [
                'is_verified' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
                ],
            ]);
        }

        $this->db->table('users')->update(['is_verified' => 1]);
    }

    public function down(): void
    {
        if ($this->db->fieldExists('is_verified', 'users')) {
            $this->forge->dropColumn('users', 'is_verified');
        }
    }
}
