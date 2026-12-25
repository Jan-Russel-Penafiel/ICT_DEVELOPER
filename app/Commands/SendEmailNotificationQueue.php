<?php

declare(strict_types=1);

namespace App\Commands;

use App\Models\EmailNotificationQueueModel;
use App\Services\EmailService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RuntimeException;
use Throwable;

class SendEmailNotificationQueue extends BaseCommand
{
    protected $group = 'Email';
    protected $name = 'email:queue';
    protected $description = 'Deliver queued email notifications';
    protected $usage = 'email:queue [limit] [--watch]';
    protected $arguments = [
        'limit' => 'Maximum number of queued messages to process (default: 25, max: 100)',
    ];
    protected $options = [
        '--watch' => 'Keep polling for new messages for low-latency delivery',
    ];

    private const MAX_BATCH_SIZE = 100;
    private const SENT_RETENTION_DAYS = 30;

    public function run(array $params)
    {
        $limit = isset($params[0]) ? filter_var($params[0], FILTER_VALIDATE_INT) : 25;
        if ($limit === false || $limit === null || $limit < 1 || $limit > self::MAX_BATCH_SIZE) {
            CLI::error('Limit must be an integer between 1 and ' . self::MAX_BATCH_SIZE . '.');
            return EXIT_ERROR;
        }

        $queue = new EmailNotificationQueueModel();
        $watch = CLI::getOption('watch') !== null;
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . self::SENT_RETENTION_DAYS . ' days'));
        $queue->deleteSentBefore($cutoff);

        do {
            $processed = 0;
            $sent = 0;

            while ($processed < $limit && ($job = $queue->claimNext()) !== null) {
                $processed++;

                try {
                    if (!$this->send($job)) {
                        throw new RuntimeException('EmailService did not send the notification.');
                    }

                    if (!$queue->markSent((int) $job['id'])) {
                        throw new RuntimeException('Could not mark the notification as sent.');
                    }

                    $sent++;
                } catch (Throwable $exception) {
                    $queue->markFailed($job, $exception->getMessage());
                    log_message(
                        'error',
                        'Email notification job ' . $job['id'] . ' failed: ' . $exception->getMessage()
                    );
                }
            }

            if ($processed > 0 || !$watch) {
                CLI::write("Processed {$processed} email notification(s); sent {$sent}.");
            }

            if (!$watch) {
                break;
            }

            if ($processed === 0) {
                sleep(1);
            }
        } while (true);

        return EXIT_SUCCESS;
    }

    private function send(array $job): bool
    {
        $data = json_decode((string) $job['payload'], true, 512, JSON_THROW_ON_ERROR);
        if (!\is_array($data)) {
            throw new RuntimeException('Email notification payload must be a JSON object.');
        }

        $emailService = new EmailService();
        if ($job['notification_type'] === 'wrong_input') {
            $recipientEmail = trim((string) ($job['recipient_email'] ?? ''));
            if (filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('Wrong-input email notification has no valid recipient address.');
            }

            return $emailService->sendWrongInputNotification($recipientEmail);
        }

        if ($job['notification_type'] === 'requester_status_update') {
            $recipientEmail = trim((string) ($job['recipient_email'] ?? ''));
            if (filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('Requester email notification has no valid recipient address.');
            }

            return $emailService->sendRequesterStatusUpdateNotification(
                $recipientEmail,
                (string) ($job['recipient_name'] ?? ''),
                $data
            );
        }

        if (empty($job['user_id'])) {
            throw new RuntimeException('User email notification has no recipient user.');
        }
        $user = auth()->getProvider()->findById((int) $job['user_id']);
        if ($user === null) {
            throw new RuntimeException('Notification recipient no longer exists.');
        }

        $recipientEmail = $user->getEmail();
        $recipientName = $user->username ?? 'User';
        if (empty($recipientEmail)) {
            throw new RuntimeException('Notification recipient has no email address.');
        }

        $emailConfig = config('Email');
        if ($job['notification_type'] !== 'assignment' && !empty($emailConfig->centralizedNotificationEmail)) {
            $recipientEmail = $emailConfig->centralizedNotificationEmail;
            $recipientName = 'ICT Support Team';
        }

        return match ($job['notification_type']) {
            'assignment' => $emailService->sendAssignmentNotification($recipientEmail, $recipientName, $data),
            'status_update' => $emailService->sendStatusUpdateNotification($recipientEmail, $recipientName, $data),
            'task_routed' => $emailService->sendTaskRoutedNotification($recipientEmail, $recipientName, $data),
            default => throw new RuntimeException('Unknown email notification type.'),
        };
    }
}
