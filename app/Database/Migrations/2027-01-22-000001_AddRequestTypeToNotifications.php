<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Add request_type column to notifications table
 * to support different request types (repair_request, id_request, replacement, reset)
 */
class AddRequestTypeToNotifications extends Migration
{
    public function up()
    {
        $fields = [
            'request_type' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'null' => true,
                'default' => 'repair_request',
                'after' => 'request_id',
            ],
        ];

        // Check if column already exists
        $db = \Config\Database::connect();
        $fields_in_db = $db->getFieldNames('notifications');

        if (!in_array('request_type', $fields_in_db)) {
            $this->forge->addColumn('notifications', $fields);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('notifications', 'request_type');
    }
}
