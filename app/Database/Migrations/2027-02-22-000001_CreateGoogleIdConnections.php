<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGoogleIdConnections extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'refresh_token' => ['type' => 'TEXT'],
            'can_edit' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'source' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('google_id_connections', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('google_id_connections', true);
    }
}
