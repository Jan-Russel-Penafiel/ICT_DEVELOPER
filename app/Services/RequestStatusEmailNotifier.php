<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\StudentModel;

final class RequestStatusEmailNotifier
{
    public function __construct(
        private readonly EmailService $emails = new EmailService(),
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

            if ($requestType === 'institutional_email_request') {
                $email = trim((string) ($request['institutional_email'] ?? ''));
            } elseif (in_array($requestType, ['id_request', 'replacement', 'reset_request', 'reset'], true)) {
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
            } else {
                $email = trim((string) ($request['requester_email'] ?? $request['email'] ?? ''));
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                log_message('info', "Requester status email skipped for {$requestType} {$requestNo}: no valid request email is stored.");
                return;
            }

            $sent = $this->emails->sendRequesterStatusUpdateNotification($email, $requesterName, [
                'request_no' => $requestNo,
                'request_type' => $requestType,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
            ]);

            if (! $sent) {
                log_message('warning', "Requester status email could not be sent for {$requestType} {$requestNo}.");
            }
        } catch (\Exception $exception) {
            log_message('error', 'Failed to send requester status email: ' . $exception->getMessage());
        }
    }
}
