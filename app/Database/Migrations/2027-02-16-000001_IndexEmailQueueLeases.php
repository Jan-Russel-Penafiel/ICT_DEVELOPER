<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class IndexEmailQueueLeases extends Migration
{
    private const TABLE = 'email_notification_queue';
    private const INDEX = 'idx_email_queue_lease';

    public function up(): void
    {
        $this->forge->addKey(['status', 'reserved_at'], false, false, self::INDEX);
        if (! $this->forge->processIndexes(self::TABLE)) {
            throw new \RuntimeException('Could not update the email lease index.');
        }
    }

    public function down(): void
    {
        if (! $this->forge->dropKey(self::TABLE, self::INDEX, false)) {
            throw new \RuntimeException('Could not update the email lease index.');
        }
    }
}
