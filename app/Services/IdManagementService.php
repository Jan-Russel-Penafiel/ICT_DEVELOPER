<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CampusModel;
use App\Models\IdRequestModel;
use App\Models\RegistrationLinkModel;
use App\Models\StatusLogModel;
use App\Models\StudentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

final class IdManagementService
{
    public function __construct(
        private readonly IdRequestModel $requests = new IdRequestModel(),
        private readonly RegistrationLinkModel $links = new RegistrationLinkModel(),
        private readonly CampusModel $campuses = new CampusModel(),
        private readonly StudentModel $students = new StudentModel(),
        private readonly StatusLogModel $statusLogs = new StatusLogModel(),
    ) {
    }

    public function queueData(?int $campusId, ?int $filterByAssignedUserId = null, ?array $supervisedStaffIds = null, ?string $type = null): array
    {
        $campuses = $this->campuses->alphabetical();
        if ($campusId !== null) {
            $campuses = array_values(array_filter(
                $campuses,
                static fn (array $campus): bool => (int) $campus['id'] === $campusId
            ));
        }

        $requests = $this->requests->accessibleRequests($campusId, $type, $filterByAssignedUserId, $supervisedStaffIds);
        $printing = array_filter($requests, static fn ($row) => in_array($row['status'], ['verified', 'printed'], true));
        return [
            'requests' => $requests,
            'printAuthors' => $this->statusLogs->idPrintAuthors(array_column($printing, 'id')),
            'campuses' => $campuses,
            'registrationLinks' => $this->availableRegistrationLinks($campusId),
        ];
    }

    public function linksData(): array
    {
        $links = $this->links->newestWithCampus();
        foreach ($links as &$link) {
            $link['status'] = (! empty($link['is_active']) && time() <= strtotime((string) $link['closes_at'])) ? 'Active' : 'Inactive';
            if (time() > strtotime((string) $link['closes_at'])) {
                $link['is_active'] = 0;
            }
        }
        unset($link);

        return ['campuses' => $this->campuses->alphabetical(), 'links' => $links];
    }

    public function createLink(array $data, ?int $userId): void
    {
        $this->assertCampus((int) $data['campus_id']);
        $saved = $this->links->insert($this->linkData($data) + [
            'token' => bin2hex(random_bytes(24)),
            'created_by' => $userId,
        ]);
        if (! $saved) {
            throw new RuntimeException('Could not save the registration link. Please try again.');
        }
    }

    public function updateLink(int $id, array $data): void
    {
        $current = $this->findLink($id);
        $this->assertCampus((int) $data['campus_id']);
        $changes = $this->linkData($data + $current);
        if ($changes['google_form_id'] !== $current['google_form_id'] || $changes['google_form_url'] !== $current['google_form_url']) {
            $changes += ['form_response_count' => null, 'form_latest_at' => null, 'form_checked_at' => null];
        }
        $this->links->update($id, $changes + ['is_active' => (int) $data['is_active']]);
    }

    public function archiveLink(int $id): void
    {
        $this->findLink($id);
        $this->links->delete($id);
    }

    public function linkForQr(int $id, ?int $campusId): array
    {
        $link = $this->findLink($id);
        if ($campusId !== null && (int) $link['campus_id'] !== $campusId) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $link;
    }

    public function updateRequest(int $id, array $data, ?int $campusId): void
    {
        $request = $this->findRequest($id, $campusId);
        $studentData = $this->studentData($data);

        if ($this->students->studentNumberExistsForCampus($studentData['student_no'], (int) $request['campus_id'], (int) $request['student_id'])) {
            throw new RuntimeException('That student number already exists in this campus.');
        }

        $this->students->update((int) $request['student_id'], $studentData);
    }

    public function updateReplacement(int $id, string $orNumber, ?int $campusId): void
    {
        $this->findRequest($id, $campusId, 'replacement');
        $this->requests->update($id, ['or_number' => trim($orNumber)]);
    }

    public function archiveRequest(int $id, ?int $campusId, ?string $type = null): void
    {
        if (! $this->requests->archiveAccessible($id, $campusId, $type)) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    public function changeStatus(int $id, string $toStatus, string $receivedBy, ?int $campusId, ?int $userId, ?string $expectedType = null): void
    {
        $request = $this->findRequest($id, $campusId, $expectedType);
        $user = auth()->user();
        $requestType = $request['type'] === 'replacement' ? 'replacement' : 'id_request';
        $assignments = new \App\Models\TaskAssignmentModel();
        $staffAssignment = $assignments->getCurrentAssignment($id, $requestType, 'staff');
        $supervisorAssignment = $assignments->getCurrentAssignment($id, $requestType, 'supervisor');
        $isAssignedStaff = $staffAssignment !== null
            && (int) $staffAssignment['assigned_to_user_id'] === $userId;
        $isAssignedHighRiskSupervisor = $supervisorAssignment !== null
            && (int) $supervisorAssignment['assigned_to_user_id'] === $userId
            && strtolower((string) ($supervisorAssignment['risk_level'] ?? '')) === 'high';
        $this->assertStatusOwner($request, $userId, $isAssignedStaff);

        if ($user !== null && $user->inGroup('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson')) {
            if (! $isAssignedHighRiskSupervisor) {
                throw new RuntimeException('Only the chairperson assigned this High Risk request by Triads can update its status.');
            }
        } elseif (
            ! ($user !== null && $user->inGroup('ict_director', 'ict', 'id_staff'))
            && ! $isAssignedStaff
            && ! $isAssignedHighRiskSupervisor
        ) {
            throw new RuntimeException('Only the assigned staff member can update this request status.');
        }

        $isReplacement = $request['type'] === 'replacement';
        $flow = $isReplacement
            ? [
                'submitted'        => ['needs_correction', 'rejected'],
                'needs_correction' => ['rejected'],
                'paid'             => ['verified', 'printed', 'needs_correction', 'rejected'],
                'verified'         => ['printed'],
                'printed'          => ['released'],
            ]
            : [
                'submitted'        => ['verified', 'needs_correction', 'rejected'],
                'needs_correction' => ['verified', 'rejected'],
                'verified'         => ['printed'],
                'paid'             => ['printed'],
                'printed'          => ['released'],
            ];

        if (! in_array($toStatus, $flow[$request['status']] ?? [], true)) {
            if ($isReplacement && in_array($toStatus, ['verified', 'printed', 'released'], true) && trim((string) ($request['or_number'] ?? '')) === '') {
                throw new RuntimeException('Lost-ID replacement payment must be recorded before verification, printing, or release.');
            }
            throw new RuntimeException('That status change is not allowed for this request.');
        }

        if (
            $isReplacement
            && in_array($toStatus, ['verified', 'printed', 'released'], true)
            && (trim((string) ($request['or_number'] ?? '')) === '' || empty($request['paid_at']))
        ) {
            throw new RuntimeException('Lost-ID replacement payment must be recorded before verification, printing, or release.');
        }

        $allowedStatuses = ['verified', 'needs_correction', 'printed', 'released', 'rejected'];
        if (! in_array($toStatus, $allowedStatuses, true)) {
            throw new RuntimeException('That status change is not allowed for this role.');
        }

        $extra = [];
        if ($toStatus === 'printed') {
            $extra['printed_at'] = date('Y-m-d H:i:s');
        }
        if ($toStatus === 'released') {
            if ($request['type'] !== 'replacement' && ($request['release_date'] === null || $request['release_date'] > date('Y-m-d'))) {
                throw new RuntimeException('This ID is not yet available for release.');
            }
            if (trim($receivedBy) === '') {
                throw new RuntimeException('Receiver name is required.');
            }
            $extra = ['released_at' => date('Y-m-d H:i:s'), 'received_by' => trim($receivedBy)];
        }

        $db = db_connect();
        $db->transStart();
        if (! $this->requests->where('status', $request['status'])->where('deleted_at', null)
            ->update($id, $extra + ['status' => $toStatus]) || $db->affectedRows() !== 1) {
            $db->transRollback();
            throw new RuntimeException('This request changed. Refresh the queue before updating its status.');
        }
        $this->statusLogs->record('id_request', $id, $toStatus, (string) $request['status'], $userId);
        
        // Notify chairpersons and supervisor on status update
        $this->notifyOnStatusUpdate($id, $request, (string) $request['status'], $toStatus, $userId);
        
        $db->transComplete();

        if (! $db->transStatus()) {
            throw new RuntimeException('Could not record status change.');
        }

        $this->notifyRequesterOnStatusUpdate($id, $request, $requestType, (string) $request['status'], $toStatus);

        (new RequestStatusEmailNotifier())->notify(
            $request['type'] === 'replacement' ? 'replacement' : 'id_request',
            $request,
            (string) $request['status'],
            $toStatus
        );
    }

    public function replacementsData(?int $campusId, ?int $filterByAssignedUserId = null, ?array $supervisedStaffIds = null): array
    {
        $campuses = $this->campuses->alphabetical();
        if ($campusId !== null) {
            $campuses = array_values(array_filter(
                $campuses,
                static fn (array $campus): bool => (int) $campus['id'] === $campusId
            ));
        }

        return [
            'requests' => $this->requests->accessibleRequests($campusId, 'replacement', $filterByAssignedUserId, $supervisedStaffIds),
            'campuses' => $campuses,
        ];
    }

    public function replacementReceiptForPrint(int $id, ?int $campusId): array
    {
        $request = $this->findRequest($id, $campusId, 'replacement');
        if (trim((string) $request['or_number']) === '') {
            throw new RuntimeException('This replacement does not have an official receipt.');
        }

        return $request;
    }

    public function recordReplacement(array $data, ?int $campusId, ?int $userId): void
    {
        $student = $this->students->findByStudentNumber(trim((string) $data['student_no']), $campusId);
        if ($student === null) {
            throw new RuntimeException('Student was not found in your campus.');
        }

        $now = date('Y-m-d H:i:s');
        $orNumber = $this->generateOfficialReceiptNumber();
        $db = db_connect();
        $db->transBegin();
        try {
            $db->query('SELECT id FROM students WHERE id = ? FOR UPDATE', [(int) $student['id']]);
            $request = $this->requests->where('student_id', $student['id'])
                ->where('type', 'replacement')
                ->whereIn('status', ['submitted', 'processing'])
                ->first();
            if ($request !== null) {
                $id = (int) $request['id'];
                $assignment = (new \App\Models\TaskAssignmentModel())->getCurrentAssignment($id, 'replacement', 'staff');
                $isAssignedStaff = $assignment !== null
                    && (int) $assignment['assigned_to_user_id'] === $userId;
                $this->assertStatusOwner($request, $userId, $isAssignedStaff);
                if (! $this->requests->where('status', $request['status'])->where('deleted_at', null)->update($id, [
                    'status' => 'paid',
                    'or_number' => $orNumber,
                    'paid_at' => $now,
                ]) || $db->affectedRows() !== 1) {
                    throw new RuntimeException('This request changed. Refresh the queue before recording payment.');
                }
            } else {
                $activePaid = $this->requests->where('student_id', $student['id'])
                    ->where('type', 'replacement')
                    ->whereIn('status', ['paid', 'verified', 'printed'])
                    ->first();
                if ($activePaid !== null) {
                    throw new RuntimeException('An active paid replacement request is already in production for this student.');
                }
                $id = $this->requests->insert([
                    'student_id' => $student['id'],
                    'reference_no' => 'IDR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8))),
                    'type' => 'replacement',
                    'status' => 'paid',
                    'or_number' => $orNumber,
                    'paid_at' => $now,
                ], true);
            }
            $this->statusLogs->record('id_request', (int) $id, 'paid', $request['status'] ?? null, $userId);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Replacement payment could not be recorded.');
            }
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        if ($request !== null) {
            $this->notifyRequesterOnStatusUpdate((int) $id, $request, 'replacement', (string) $request['status'], 'paid');
            (new RequestStatusEmailNotifier())->notify(
                'replacement',
                $request,
                (string) $request['status'],
                'paid'
            );
        }
    }

    public function markReplacementAsPaid(int $id, ?int $campusId, ?int $userId): void
    {
        $request = $this->findRequest($id, $campusId, 'replacement');

        $now = date('Y-m-d H:i:s');
        $orNumber = $this->generateOfficialReceiptNumber();

        $db = db_connect();
        $db->transBegin();
        try {
            $locked = $db->query('SELECT id, status, or_number FROM id_requests WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id])->getRowArray();
            if ($locked === null) {
                throw new RuntimeException('Replacement request not found.');
            }
            $currentStatus = strtolower((string) ($locked['status'] ?? ''));
            if ($currentStatus === 'paid' || ! empty($locked['or_number'])) {
                throw new RuntimeException('This replacement has already been marked as paid.');
            }
            if (! in_array($currentStatus, ['submitted', 'processing', 'needs_correction'], true)) {
                throw new RuntimeException('Only pending replacement requests can be marked as paid.');
            }
            $request['status'] = $currentStatus;
            $assignment = (new \App\Models\TaskAssignmentModel())->getCurrentAssignment($id, 'replacement', 'staff');
            $isAssignedStaff = $assignment !== null
                && (int) $assignment['assigned_to_user_id'] === $userId;
            $this->assertStatusOwner($request, $userId, $isAssignedStaff);

            if (! $this->requests->where('status', $currentStatus)->where('deleted_at', null)->update($id, [
                'status' => 'paid',
                'or_number' => $orNumber,
                'paid_at' => $now,
            ]) || $db->affectedRows() !== 1) {
                throw new RuntimeException('This request changed. Refresh the queue before recording payment.');
            }

            $this->statusLogs->record('id_request', $id, 'paid', (string) $locked['status'], $userId);

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Replacement payment could not be recorded.');
            }
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        $this->notifyRequesterOnStatusUpdate($id, $request, 'replacement', (string) $locked['status'], 'paid');

        (new RequestStatusEmailNotifier())->notify(
            'replacement',
            $request,
            (string) $locked['status'],
            'paid'
        );
    }

    private function notifyRequesterOnStatusUpdate(
        int $requestId,
        array $request,
        string $requestType,
        string $fromStatus,
        string $toStatus
    ): void {
        $requesterUserId = (int) ($request['requester_user_id'] ?? 0);
        if ($requesterUserId <= 0) {
            return;
        }

        $student = $this->students->find((int) ($request['student_id'] ?? 0));
        $requestNumber = (string) ($request['reference_no'] ?? '#' . $requestId);
        $requestLabel = $requestType === 'replacement' ? 'Lost-ID replacement' : 'Campus ID request';

        (new \App\Models\NotificationModel())->createRequesterStatusNotification(
            $requesterUserId,
            $requestId,
            [
                'request_no' => $requestNumber,
                'request_label' => $requestLabel,
                'request_type' => $requestType,
                'requester_name' => trim((string) ($student['first_name'] ?? '') . ' ' . (string) ($student['last_name'] ?? '')),
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
            ],
            $requestType
        );
    }

    private function assertStatusOwner(array $request, ?int $userId, bool $isAssignedStaff): void
    {
        $latest = $this->statusLogs->latestForEntity('id_request', (int) $request['id']);
        if (
            $latest !== null
            && strtolower((string) $latest['to_status']) === strtolower((string) $request['status'])
            && $latest['user_id'] !== null
        ) {
            if ($userId === null || (int) $latest['user_id'] !== $userId) {
                throw new RuntimeException('Only the staff member who set this request status can change it.');
            }

            return;
        }

        if (! $isAssignedStaff) {
            throw new RuntimeException('Only the currently assigned staff member can make the first status change.');
        }
    }

    private function generateOfficialReceiptNumber(): string
    {
        return 'OR-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    public function productionRows(?int $campusId): array
    {
        return array_values(array_filter(
            $this->requests->accessibleRequests($campusId),
            static fn (array $request): bool => in_array($request['status'], ['verified', 'printed'], true),
        ));
    }

    private function findRequest(int $id, ?int $campusId, ?string $type = null): array
    {
        $request = $this->requests->accessibleRequest($id, $campusId, $type);
        if ($request === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $request;
    }

    private function findLink(int $id): array
    {
        $link = $this->links->find($id);
        if ($link === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $link;
    }

    public function availableRegistrationLinks(?int $campusId): array
    {
        $links = $this->links->newestWithCampus();
        if ($campusId === null) {
            return $links;
        }

        return array_values(array_filter(
            $links,
            static fn (array $link): bool => (int) $link['campus_id'] === $campusId
        ));
    }

    private function assertCampus(int $campusId): void
    {
        if (! $this->campuses->exists($campusId)) {
            throw new RuntimeException('Choose a valid campus.');
        }
    }

    private function linkData(array $data): array
    {
        $opensAt = strtotime((string) $data['opens_at']);
        $closesAt = strtotime((string) $data['closes_at']);
        if ($opensAt === false || $closesAt === false || $closesAt <= $opensAt) {
            throw new RuntimeException('Closing time must be after opening time.');
        }

        if ($data['release_date'] < date('Y-m-d', $opensAt)) {
            throw new RuntimeException('Release date cannot be earlier than the registration opening date.');
        }

        $schoolYear = trim((string) $data['school_year']);
        if (preg_match('/^\\d{4}$/', $schoolYear) === 1) {
            $schoolYear .= ' - ' . ((int) $schoolYear + 1);
        }

        return GoogleFormLink::fields($data) + [
            'campus_id' => (int) $data['campus_id'],
            'school_year' => $schoolYear,
            'opens_at' => date('Y-m-d H:i:s', $opensAt),
            'closes_at' => date('Y-m-d H:i:s', $closesAt),
            'release_date' => (string) $data['release_date'],
        ];
    }

    private function studentData(array $data): array
    {
        return [
            'student_no' => trim((string) $data['student_no']),
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'middle_name' => trim((string) ($data['middle_name'] ?? '')) ?: null,
            'program_strand' => trim((string) $data['program_strand']),
            'year_level' => trim((string) $data['year_level']),
            'section' => trim((string) $data['section']),
            'contact_no' => trim((string) $data['contact_no']),
            'email' => trim((string) ($data['email'] ?? '')) ?: null,
        ];
    }
    
    /**
     * Notify chairpersons and supervisor when ID request status is updated
     */
    private function notifyOnStatusUpdate(int $requestId, array $request, string $fromStatus, string $toStatus, ?int $staffId): void
    {
        try {
            if ($staffId === null) {
                return;
            }
            
            $notificationModel = new \App\Models\NotificationModel();
            $taskAssignmentModel = new \App\Models\TaskAssignmentModel();
            
            // Determine request type
            $requestType = $request['type'] === 'replacement' ? 'replacement' : 'id_request';
            
            // Get staff info
            $userModel = auth()->getProvider();
            $staff = $userModel->findById($staffId);
            $staffName = $staff->username ?? 'Staff member';
            
            // Get student and campus details
            $student = $this->students->find($request['student_id']);
            $campus = null;
            if ($student) {
                $campus = $this->campuses->find($student['campus_id']);
            }
            
            $clientName = $student ? trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')) : 'N/A';
            $office = $campus['name'] ?? 'Unknown Campus';
            
            // Create notification data
            $notificationData = [
                'request_no' => $request['reference_no'] ?? '#' . $requestId,
                'request_type' => $requestType,
                'client_name' => $clientName,
                'office' => $office,
                'staff_name' => $staffName,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
            ];
            
            // Get the assignment to notify the supervisor
            $assignment = $taskAssignmentModel->getCurrentAssignment($requestId, $requestType);
            
            if ($assignment !== null) {
                $supervisorId = (int) $assignment['assigned_by_user_id'];
                $assignedStaffId = (int) $assignment['assigned_to_user_id'];
                
                // Notify supervisor if different from the staff making the change
                if ($supervisorId !== $staffId && $assignedStaffId === $staffId) {
                    $notificationModel->createStatusUpdateNotification(
                        $supervisorId,
                        $requestId,
                        $notificationData,
                        $requestType
                    );
                }
            }
            
            // Notify chairpersons
            $this->notifyChairpersonsForIdUpdate($staffId, $requestId, $notificationData, $requestType, $notificationModel);
            
        } catch (\Exception $e) {
            // Log error but don't break the status change
            log_message('error', 'Failed to send ID status update notifications: ' . $e->getMessage());
        }
    }
    
    /**
     * Notify the supervising chief when their staff member updates an ID request.
     */
    private function notifyChairpersonsForIdUpdate(int $staffId, int $requestId, array $notificationData, string $requestType, $notificationModel): void
    {
        try {
            // Resolve the staff member's supervising chief.
            $staffProfileModel = new \App\Models\StaffProfileModel();
            $supervisorId = $staffProfileModel->getSupervisorForUser($staffId);
            if ($supervisorId === null || $supervisorId === $staffId) {
                return;
            }

            $supervisor = auth()->getProvider()->findById($supervisorId);
            if (
                $supervisor === null
                || ! $supervisor->active
                || ! ($supervisor->inGroup('chief_ict') || $supervisor->inGroup('chief_mis'))
            ) {
                return;
            }

            $chairpersons = [['id' => $supervisorId]];
            foreach ($chairpersons as $chairperson) {
                $chairpersonId = (int) $chairperson['id'];
                
                // Don't send notification to the staff member themselves if they are also a chairperson
                if ($chairpersonId === $staffId) {
                    continue;
                }
                
                // Create notification for chairperson
                $notificationModel->createStatusUpdateNotification(
                    $chairpersonId,
                    $requestId,
                    $notificationData,
                    $requestType
                );
            }
            
        } catch (\Exception $e) {
            // Log error but don't break the status change
            log_message('error', 'Failed to notify chairpersons for ID update: ' . $e->getMessage());
        }
    }
}
