<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\IdRequestModel;
use App\Models\CampusModel;
use App\Models\InstitutionalEmailRequestModel;
use App\Models\RegistrationLinkModel;
use App\Models\NotificationModel;
use App\Models\RepairRequestModel;
use App\Models\ResetRequestModel;
use App\Models\StatusLogModel;
use App\Models\StudentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

final class PublicPortalService
{
    public function __construct(
        private readonly RegistrationLinkModel $links = new RegistrationLinkModel(),
        private readonly CampusModel $campuses = new CampusModel(),
        private readonly StudentModel $students = new StudentModel(),
        private readonly ClientAccountService $clientAccounts = new ClientAccountService(),
        private readonly IdRequestModel $idRequests = new IdRequestModel(),
        private readonly RepairRequestModel $repairs = new RepairRequestModel(),
        private readonly InstitutionalEmailRequestModel $institutionalEmailRequests = new InstitutionalEmailRequestModel(),
        private readonly ResetRequestModel $resets = new ResetRequestModel(),
        private readonly StatusLogModel $statusLogs = new StatusLogModel(),
        private readonly NotificationModel $notifications = new NotificationModel(),
    ) {}

    public function institutionalAccountRequestPage(): array
    {
        return ['campuses' => $this->campuses->alphabetical()];
    }

    public function createReplacementRequest(array $data): string
    {
        $studentNo = trim((string) $data['student_no']);
        $campusId = (int) $data['campus_id'];
        $student = $this->students->findByStudentNumber($studentNo, $campusId);
        if ($student === null) {
            throw new RuntimeException('Unable to submit replacement request. Verify the student number, campus, and absence of an active replacement request.');
        }

        $reference = 'IDR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
        $requesterName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')) ?: 'Student';
        $db = db_connect();
        $db->transBegin();
        try {
            $db->query('SELECT id FROM students WHERE id = ? FOR UPDATE', [(int) $student['id']]);
            if ($this->idRequests->where('student_id', $student['id'])
                ->where('type', 'replacement')
                ->whereIn('status', ['submitted', 'processing', 'paid', 'verified', 'printed'])
                ->first() !== null) {
                throw new RuntimeException('Unable to submit replacement request. Verify the student number, campus, and absence of an active replacement request.');
            }

            $requesterUserId = $this->clientAccounts->resolveForSubmission((string) $data['account_email'], $requesterName);
            $requestId = $this->idRequests->insert([
                'student_id' => $student['id'],
                'requester_user_id' => $requesterUserId,
                'reference_no' => $reference,
                'type' => 'replacement',
                'status' => 'submitted',
            ], true);
            if ($requestId === false) {
                throw new RuntimeException('Your replacement request could not be saved.');
            }
            $this->statusLogs->record('id_request', (int) $requestId, 'submitted');
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Your replacement request could not be saved.');
            }
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        $this->notifications->notifyTriadsOfNewRequest((int) $requestId, 'replacement', [
            'request_no' => $reference,
            'requester_name' => $requesterName,
        ]);

        return $reference;
    }

    public function registrationPage(string $token): array
    {
        $link = $this->links->findWithCampusByToken($token);
        if ($link === null) throw PageNotFoundException::forPageNotFound();
        return ['link' => $link, 'open' => $link['is_active'] && time() >= strtotime($link['opens_at']) && time() <= strtotime($link['closes_at'])];
    }

    public function assertOpenRegistration(string $token, string $studentNo): array
    {
        $link = $this->links->findOpenByToken($token);
        if ($link === null) {
            throw new RuntimeException('This registration link is not open.');
        }

        $studentNo = trim($studentNo);
        if ($this->students->studentNumberExistsForCampus($studentNo, (int) $link['campus_id'])) {
            throw new RuntimeException('This student number already has a request for this campus.');
        }

        return $link;
    }

    public function register(string $token, array $data, ?string $photoPath): string
    {
        $link = $this->links->findOpenByToken($token);
        if ($link === null) throw new RuntimeException('This registration link is not open.');
        $studentNo = trim((string) $data['student_no']);
        if ($this->students->studentNumberExistsForCampus($studentNo, (int) $link['campus_id'])) throw new RuntimeException('This student number already has a request for this campus.');
        $now = date('Y-m-d H:i:s'); $reference = 'ID-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
        $db = db_connect(); $db->transBegin();
        try {
            $middleName = trim((string) ($data['middle_name'] ?? ''));
            $requesterName = implode(' ', array_filter([
                trim((string) $data['first_name']),
                $middleName,
                trim((string) $data['last_name']),
            ], static fn (string $name): bool => $name !== ''));
            $requesterUserId = $this->clientAccounts->resolveForSubmission((string) $data['account_email'], $requesterName);
            $studentId = $this->students->insert([
                'student_no' => $studentNo,
                'first_name' => trim((string) $data['first_name']),
                'last_name' => trim((string) $data['last_name']),
                'middle_name' => $middleName !== '' ? $middleName : null,
                'campus_id' => $link['campus_id'],
                'program_strand' => trim((string) $data['program_strand']),
                'year_level' => trim((string) $data['year_level']),
                'section' => trim((string) $data['section']),
                'contact_no' => trim((string) $data['contact_no']),
                'email' => trim((string) ($data['email'] ?? '')) ?: null,
                'photo_path' => $photoPath,
                'consent_at' => $now,
            ], true);
            if ($studentId === false) {
                throw new RuntimeException('Your registration could not be submitted. Please try again.');
            }
            $requestId = $this->idRequests->insert(['student_id'=>$studentId,'requester_user_id'=>$requesterUserId,'registration_link_id'=>$link['id'],'reference_no'=>$reference,'type'=>'new','status'=>'submitted'], true);
            if ($requestId === false) {
                throw new RuntimeException('Your registration could not be submitted. Please try again.');
            }
            $this->statusLogs->record('id_request', (int) $requestId, 'submitted');
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Your registration could not be submitted. Please try again.');
            }
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
        $this->notifications->notifyTriadsOfNewRequest((int) $requestId, 'id_request', [
            'request_no' => $reference,
            'requester_name' => $requesterName,
        ]);
        return $reference;
    }

    public function trackingData(string $reference): array
    {
        $ticket = $this->idRequests->findForTracking($reference); $entityType = 'id_request';
        if ($ticket === null) {
            $ticket = $this->institutionalEmailRequests->findForTracking($reference);
            $entityType = 'institutional_email_request';
        }
        if ($ticket === null) { $ticket = $this->repairs->findForTracking($reference); $entityType = 'repair_request'; }
        if ($ticket === null) { $ticket = $this->resets->findForTracking($reference); $entityType = 'reset_request'; }
        return ['ticket' => $ticket, 'history' => $ticket === null ? [] : $this->statusLogs->forEntity($entityType, (int) $ticket['id'])];
    }

    public function createResetRequest(array $data): string
    {
        $studentNo = trim((string) $data['student_no']); $student = $this->students->findByStudentNumber($studentNo); $reference = 'RST-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
        $requesterName = trim((string) $data['requester_name']);
        $db = db_connect();
        $db->transBegin();
        try {
            $requesterUserId = $this->clientAccounts->resolveForSubmission((string) $data['account_email'], $requesterName);
            $requestId = $this->resets->insert(['ref_no'=>$reference,'requester_user_id'=>$requesterUserId,'student_id'=>$student['id'] ?? null,'student_no'=>$studentNo,'requester_name'=>$requesterName,'contact'=>trim((string) $data['contact']),'channel'=>'online','status'=>'requested'], true);
            if ($requestId === false) {
                throw new RuntimeException('Your password reset request could not be saved.');
            }
            $this->statusLogs->record('reset_request', (int) $requestId, 'requested');
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Your password reset request could not be saved.');
            }
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
        $this->notifications->notifyTriadsOfNewRequest((int) $requestId, 'reset', [
            'request_no' => $reference,
            'requester_name' => trim((string) $data['requester_name']),
        ]);
        return $reference;
    }

    public function createRepairRequest(array $data): string
    {
        $reference = 'SRF-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
        $db = db_connect();
        $db->transBegin();
        try {
            $requesterUserId = $this->clientAccounts->resolveForSubmission(
                (string) $data['account_email'],
                trim((string) $data['client_name'])
            );

            $requestData = [
                'request_no' => $reference,
                'requester_user_id' => $requesterUserId,
                'office' => trim((string) $data['office']),
                'client_name' => trim((string) $data['client_name']),
                'contact_number' => trim((string) $data['contact_number']),
                'request_date' => date('Y-m-d H:i:s'),
                'service_type_network' => ! empty($data['service_type_network']) ? 1 : 0,
                'service_type_hardware' => ! empty($data['service_type_hardware']) ? 1 : 0,
                'service_type_software' => ! empty($data['service_type_software']) ? 1 : 0,
                'service_type_it_assistance' => ! empty($data['service_type_it_assistance']) ? 1 : 0,
                'service_type_others' => ! empty($data['service_type_others']) ? 1 : 0,
                'service_type_others_specify' => trim((string) ($data['service_type_others_specify'] ?? '')) ?: null,
                'service_description' => trim((string) $data['service_description']),
                'is_priority' => ! empty($data['is_priority']) ? 1 : 0,
                'schedule' => trim((string) ($data['schedule'] ?? '')) ?: null,
                'status' => 'submitted',
            ];

            $requestId = $this->repairs->insert($requestData, true);
            if ($requestId === false) {
                throw new RuntimeException('Your service request could not be saved.');
            }
            $this->statusLogs->record('repair_request', (int) $requestId, 'submitted');
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Your service request could not be saved.');
            }
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        $this->notifications->notifyTriadsOfNewRequest((int) $requestId, 'repair_request', [
            'request_no' => $reference,
            'client_name' => $requestData['client_name'],
            'office' => $requestData['office'],
        ]);
        return $reference;
    }

    public function createInstitutionalEmailRequest(array $data, bool $submittedByStaff = false): string
    {
        $reference = 'IER-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
        $db = db_connect();
        $db->transBegin();
        try {
            $requesterUserId = $submittedByStaff ? null : $this->clientAccounts->resolveForSubmission(
                (string) $data['account_email'],
                trim((string) $data['client_name'])
            );

            $requestData = [
                'request_no' => $reference,
                'requester_user_id' => $requesterUserId,
                'office' => trim((string) $data['office']),
                'client_name' => trim((string) $data['client_name']),
                'contact_number' => trim((string) $data['contact_number']),
                'institutional_email' => trim((string) $data['institutional_email']),
                'request_date' => date('Y-m-d H:i:s'),
                'service_description' => trim((string) $data['service_description']),
                'is_priority' => ! empty($data['is_priority']) ? 1 : 0,
                'schedule' => trim((string) ($data['schedule'] ?? '')) ?: null,
                'status' => 'submitted',
            ];

            $requestId = $this->institutionalEmailRequests->insert($requestData, true);
            if ($requestId === false) {
                throw new RuntimeException('Your institutional email repair request could not be saved.');
            }
            $this->statusLogs->record('institutional_email_request', (int) $requestId, 'submitted');
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Your institutional email repair request could not be saved.');
            }
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
        $this->notifications->notifyTriadsOfNewRequest((int) $requestId, 'institutional_email_request', [
            'request_no' => $reference,
            'request_label' => 'institutional email repair request',
            'client_name' => $requestData['client_name'],
            'office' => $requestData['office'],
            'institutional_email' => $requestData['institutional_email'],
        ]);

        return $reference;
    }

    public function repairForPrint(string $reference): array
    {
        $request = $this->repairs->findByRequestNumber($reference);
        if ($request === null) throw PageNotFoundException::forPageNotFound();
        return $request;
    }
}
