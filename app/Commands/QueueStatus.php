<?php

declare(strict_types=1);

namespace App\Commands;

use App\Models\EmailNotificationQueueModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

final class QueueStatus extends BaseCommand
{
    protected $group = 'Email';
    protected $name = 'email:status';
    protected $description = 'Report queue health as JSON without sending email.';

    public function run(array $params): int
    {
        try {
            $metrics = (new EmailNotificationQueueModel())->metrics();
            $healthy = $metrics['expired'] === 0 && $metrics['failed'] === 0
                && $metrics['oldest_due_seconds'] < 300;
            CLI::write(json_encode(['healthy' => $healthy] + $metrics, JSON_THROW_ON_ERROR));

            return $healthy ? EXIT_SUCCESS : EXIT_ERROR;
        } catch (Throwable) {
            CLI::write('{"healthy":false,"error":"queue_unavailable"}');

            return EXIT_ERROR;
        }
    }
}
