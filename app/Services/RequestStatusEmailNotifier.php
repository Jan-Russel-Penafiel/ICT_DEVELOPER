<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\StudentModel;
use App\Models\EmailNotificationQueueModel;

final class RequestStatusEmailNotifier
{
    public function __construct(
        private readonly EmailNotificationQueueModel $emailQueue = new EmailNotificationQueueModel(),
        private readonly StudentModel $students = new StudentModel(),
    ) {
    }

    public function notify(string $requestType, array $request, string $fromStatus, string $toStatus): void
    {
        try {
            $requestId = (int) ($request['id'] ?? 0);
            $requestNo = (string) ($request['request_no'] ?? $request['reference_no'] ?? $request['ref_no'] ?? '#' . $requestId);
            $requesterName = (string) ($request['client_name'] ?? $request['requester_name'] ?? '');
            $email = '';

            $requesterUserId = (int) ($request['requester_user_id'] ?? 0);
            if ($requesterUserId > 0) {
                $requester = model(setting('Auth.userProvider'))->findById($requesterUserId);
                if ($requester !== null) {
                    $email = trim((string) $requester->email);
                    $requesterName = $requesterName !== ''
                        ? $requesterName
                        : trim((string) ($requester->full_name ?? $requester->username));
                }
            }

            if ($email === '' && $requestType === 'institutional_email_request') {
                $email = trim((string) ($request['institutional_email'] ?? ''));
            } elseif ($email === '' && in_array($requestType, ['id_request', 'replacement', 'reset_request', 'reset'], true)) {
                $studentId = (int) ($request['student_id'] ?? 0);
                $student = $studentId > 0 ? $this->students->find($studentId) : null;

                if (in_array($requestType, ['reset_request', 'reset'], true)) {
                    $contact = trim((string) ($request['contact'] ?? ''));
                    $email = filter_var($contact, FILTER_VALIDATE_EMAIL)
                        ? $contact
                        : trim((string) ($student['email'] ?? ''));
                } else {
                    $email = trim((string) ($request['email'] ?? $student['email'] ?? ''));
                }

                if ($requesterName === '' && $student !== null) {
                    $requesterName = trim((string) ($student['first_name'] ?? '') . ' ' . (string) ($student['last_name'] ?? ''));
                }
            } elseif ($email === '') {
                $email = trim((string) ($request['requester_email'] ?? $request['email'] ?? ''));
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                log_message('info', "Requester status email skipped for {$requestType} {$requestNo}: no valid request email is stored.");
                return;
            }

            $queueId = $this->emailQueue->enqueueRequesterStatusUpdate($email, $requesterName, [
                'request_no' => $requestNo,
                'request_type' => $requestType,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
            ]);

            if ($queueId === false) {
                log_message('warning', "Requester status email could not be queued for {$requestType} {$requestNo}.");
            }
        } catch (\Throwable $exception) {
            log_message('error', 'Failed to queue requester status email: ' . $exception->getMessage());
        }
    }
}
