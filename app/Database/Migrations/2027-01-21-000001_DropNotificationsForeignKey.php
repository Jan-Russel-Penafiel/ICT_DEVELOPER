<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Drop foreign key constraint on notifications.request_id
 * to allow notifications for different request types (repair, ID, replacement)
 */
class DropNotificationsForeignKey extends Migration
{
    public function up()
    {
        // Check if foreign key exists before dropping
        $db = \Config\Database::connect();
        $foreignKeys = $db->query("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'notifications' 
            AND CONSTRAINT_NAME = 'notifications_request_id_foreign'
        ")->getResult();

        if (!empty($foreignKeys)) {
            $this->forge->dropForeignKey('notifications', 'notifications_request_id_foreign');
        }
    }

    public function down()
    {
        // Re-add the foreign key constraint (note: this will fail if there are notifications for non-repair requests)
        $this->db->query("
            ALTER TABLE notifications 
            ADD CONSTRAINT notifications_request_id_foreign 
            FOREIGN KEY (request_id) 
            REFERENCES repair_requests(id) 
            ON DELETE CASCADE 
            ON UPDATE CASCADE
        ");
    }
}
