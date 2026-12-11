<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddPhoneNumberToUsers extends Migration
{
    public function up(): void
    {
        $table = config('Auth')->tables['users'];
        if (! $this->db->fieldExists('phone_number', $table)) {
            $this->forge->addColumn($table, [
                'phone_number' => [
                    'type' => 'VARCHAR',
                    'constraint' => 30,
                    'null' => true,
                    'after' => 'full_name',
                ],
            ]);
        }
    }

    public function down(): void
    {
        $table = config('Auth')->tables['users'];
        if ($this->db->fieldExists('phone_number', $table)) {
            $this->forge->dropColumn($table, 'phone_number');
        }
    }
}
