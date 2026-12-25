<?php

declare(strict_types=1);

namespace App\Models;

final class EmailNotificationQueueModel extends BaseIctModel
{
    protected $table = 'email_notification_queue';
    protected $allowedFields = [
        'user_id',
        'recipient_email',
        'recipient_name',
        'notification_type',
        'payload',
        'status',
        'attempts',
        'available_at',
        'reserved_at',
        'sent_at',
        'last_error',
    ];

    /**
     * Add an email notification for background delivery.
     */
    public function enqueue(int $userId, string $type, array $data): int|false
    {
        $id = $this->insert([
            'user_id' => $userId,
            'notification_type' => $type,
            'payload' => json_encode($data, JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => date('Y-m-d H:i:s'),
        ]);

        return $id === false ? false : (int) $id;
    }

    public function enqueueRequesterStatusUpdate(string $recipientEmail, string $recipientName, array $data): int|false
    {
        $recipientEmail = trim($recipientEmail);
        if (filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('A valid requester email address is required.');
        }

        $id = $this->insert([
            'user_id' => null,
            'recipient_email' => $recipientEmail,
            'recipient_name' => trim($recipientName),
            'notification_type' => 'requester_status_update',
            'payload' => json_encode($data, JSON_THROW_ON_ERROR),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => date('Y-m-d H:i:s'),
        ]);

        return $id === false ? false : (int) $id;
    }

    public function enqueueWrongInput(string $recipientEmail): int|false
    {
        $recipientEmail = trim($recipientEmail);
        if (filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('A valid student email address is required.');
        }

        $id = $this->insert([
            'user_id' => null,
            'recipient_email' => $recipientEmail,
            'recipient_name' => '',
            'notification_type' => 'wrong_input',
            'payload' => '{}',
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => date('Y-m-d H:i:s'),
        ]);

        return $id === false ? false : (int) $id;
    }

    /**
     * Atomically reserve the next available job for one worker.
     */
    public function claimNext(): ?array
    {
        $now = date('Y-m-d H:i:s');
        $expiredAt = date('Y-m-d H:i:s', time() - 300);

        $this->builder()
            ->where('status', 'processing')
            ->where('reserved_at <', $expiredAt)
            ->where('attempts <', 5)
            ->update([
                'status' => 'pending',
                'reserved_at' => null,
                'available_at' => $now,
            ]);

        $this->builder()
            ->where('status', 'processing')
            ->where('reserved_at <', $expiredAt)
            ->where('attempts >=', 5)
            ->update([
                'status' => 'failed',
                'reserved_at' => null,
                'last_error' => 'Worker lease expired after maximum attempts.',
            ]);

        $job = $this->where('status', 'pending')
            ->where('available_at <=', $now)
            ->where('attempts <', 5)
            ->orderBy('id', 'ASC')
            ->first();

        if ($job === null) {
            return null;
        }

        $this->builder()
            ->where('id', $job['id'])
            ->where('status', 'pending')
            ->update([
                'status' => 'processing',
                'attempts' => (int) $job['attempts'] + 1,
                'reserved_at' => $now,
            ]);

        if ($this->db->affectedRows() !== 1) {
            return null;
        }

        return $this->find((int) $job['id']);
    }

    public function markSent(int $id): bool
    {
        return $this->update($id, [
            'status' => 'sent',
            'reserved_at' => null,
            'sent_at' => date('Y-m-d H:i:s'),
            'last_error' => null,
        ]);
    }

    public function markFailed(array $job, string $error): bool
    {
        $attempts = (int) $job['attempts'];
        $permanentlyFailed = $attempts >= 5;
        $delay = min(300, 15 * 2 ** max(0, $attempts - 1));

        return $this->update((int) $job['id'], [
            'status' => $permanentlyFailed ? 'failed' : 'pending',
            'available_at' => date('Y-m-d H:i:s', time() + $delay),
            'reserved_at' => null,
            'last_error' => \mb_substr($error, 0, 2000),
        ]);
    }

    public function deleteSentBefore(string $cutoff): int
    {
        $this->where('status', 'sent')
            ->where('sent_at <', $cutoff)
            ->delete();

        return $this->db->affectedRows();
    }
}
