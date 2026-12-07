<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEmailNotificationQueue extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'notification_type' => [
                'type' => 'VARCHAR',
                'constraint' => 40,
            ],
            'payload' => [
                'type' => 'LONGTEXT',
            ],
            'status' => [
                'type' => 'VARCHAR',
                'constraint' => 16,
                'default' => 'pending',
            ],
            'attempts' => [
                'type' => 'TINYINT',
                'constraint' => 3,
                'unsigned' => true,
                'default' => 0,
            ],
            'available_at' => [
                'type' => 'DATETIME',
            ],
            'reserved_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'sent_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'last_error' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'available_at', 'id']);
        $this->forge->addKey(['status', 'sent_at']);
        $this->forge->createTable('email_notification_queue');
    }

    public function down()
    {
        $this->forge->dropTable('email_notification_queue', true);
    }
}
