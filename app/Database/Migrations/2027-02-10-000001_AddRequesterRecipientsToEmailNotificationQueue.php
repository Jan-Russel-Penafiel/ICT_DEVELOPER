<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRequesterRecipientsToEmailNotificationQueue extends Migration
{
    public function up(): void
    {
        $this->forge->modifyColumn('email_notification_queue', [
            'user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
        ]);
        $this->forge->addColumn('email_notification_queue', [
            'recipient_email' => [
                'type' => 'VARCHAR',
                'constraint' => 254,
                'null' => true,
                'after' => 'user_id',
            ],
            'recipient_name' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'after' => 'recipient_email',
            ],
        ]);
    }

    public function down(): void
    {
        $this->db->table('email_notification_queue')
            ->where('notification_type', 'requester_status_update')
            ->delete();

        $this->forge->dropColumn('email_notification_queue', ['recipient_email', 'recipient_name']);
        $this->forge->modifyColumn('email_notification_queue', [
            'user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => false,
            ],
        ]);
    }
}
