<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RepairRequestModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

final class RepairRequestService
{
    public function __construct(private readonly RepairRequestModel $requests = new RepairRequestModel()) {}

    public function indexData(?int $filterByAssignedUserId = null, ?array $supervisedStaffIds = null): array
    { 
        return [
            'requests' => $this->requests->newestFirst($filterByAssignedUserId, $supervisedStaffIds),
            'offices' => $this->requests->officeOptions()
        ]; 
    }

    public function update(int $id, array $data): void
    {
        $request = $this->requests->find($id);
        if (! $request) {
            throw PageNotFoundException::forPageNotFound();
        }

        $updateData = [
            'office' => trim((string)$data['office']),
            'client_name' => trim((string)$data['client_name']),
            'contact_number' => trim((string)$data['contact_number']),
            'service_description' => trim((string)$data['service_description']),
            'is_priority' => !empty($data['is_priority']) ? 1 : 0,
            'schedule' => trim((string)($data['schedule'] ?? '')) ?: null,
        ];

        // Catalog labels and answers are a snapshot of the submitted form.
        if (empty($request['request_type_id']) && empty($request['custom_answers'])) {
            if ($message = ServiceRequestForm::categoryError($data)) {
                throw new \DomainException($message);
            }
            foreach (['network', 'hardware', 'software', 'it_assistance', 'others'] as $category) {
                $key = 'service_type_' . $category;
                $updateData[$key] = ! empty($data[$key]) ? 1 : 0;
            }
            $updateData['service_type_others_specify'] = ! empty($data['service_type_others'])
                ? trim($data['service_type_others_specify']) : null;
        }

        $this->requests->update($id, $updateData);
    }

    public function archive(int $id): void 
    { 
        if (! $this->requests->find($id)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $this->requests->delete($id)) {
            throw new RuntimeException('Could not archive the service request.');
        }
    }

    public function receiveRequest(int $id, int $staffId): void
    {
        $current = $this->requests->find($id);
        if (! $current) {
            throw PageNotFoundException::forPageNotFound();
        }

        $user = auth()->user();
        $staffAssignment = (new \App\Models\TaskAssignmentModel())
            ->getCurrentAssignment($id, 'repair_request', 'staff');
        $isAssignedStaff = $staffAssignment !== null
            && (int) $staffAssignment['assigned_to_user_id'] === $staffId;
        $isAssignedHighRiskSupervisor = $this->isAssignedHighRiskSupervisor($id, $staffId);
        if (
            ! ($user !== null && $user->inGroup('ict_director', 'ict'))
            && ! $isAssignedStaff
            && ! $isAssignedHighRiskSupervisor
        ) {
            throw new RuntimeException('This request must be assigned to you before you can receive it.');
        }

        if ($current['status'] !== 'submitted') {
            throw new RuntimeException('Request has already been received.');
        }

        (new StatusTransitionService(db_connect()))->transition(
            'repair_requests', 
            $id, 
            'received', 
            ['submitted', 'received', 'diagnosed', 'assessed', 'completed', 'rejected'], 
            'repair_request', 
            [
                'received_by_staff_id' => $staffId,
                'received_at' => date('Y-m-d H:i:s'),
            ]
        );
    }

    public function saveDiagnosis(int $id, array $data, int $staffId): bool
    {
        $current = $this->requests->find($id);
        if (! $current) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (!in_array(strtolower($current['status']), ['received', 'diagnosed', 'assigned'], true)) {
            throw new RuntimeException('Cannot diagnose request in current status.');
        }

        // Verify that the staff member is assigned to this request
        $assignmentModel = new \App\Models\TaskAssignmentModel();
        $assignment = $assignmentModel->getCurrentAssignment($id, 'repair_request', 'staff');
        $isSupervisorAssignment = $this->isAssignedHighRiskSupervisor($id, $staffId);
        
        if ($assignment === null && ! $isSupervisorAssignment) {
            throw new RuntimeException('This request must be assigned to a staff member before diagnosis.');
        }

        if (
            ($assignment !== null && (int) $assignment['assigned_to_user_id'] !== $staffId)
            && ! $isSupervisorAssignment
        ) {
            throw new RuntimeException('Only the assigned staff member can perform diagnosis on this request.');
        }

        $diagnosisData = [
            'can_be_repaired' => isset($data['can_be_repaired']) ? (int)$data['can_be_repaired'] : null,
            'diagnosis_parts_replacement' => !empty($data['diagnosis_parts_replacement']) ? 1 : 0,
            'diagnosis_cost_exceeds_30_percent' => !empty($data['diagnosis_cost_exceeds_30_percent']) ? 1 : 0,
            'diagnosis_incompatible_software' => !empty($data['diagnosis_incompatible_software']) ? 1 : 0,
            'acquisition_cost' => ($data['acquisition_cost'] ?? '') !== '' ? (float) $data['acquisition_cost'] : null,
            'status' => 'diagnosed'
        ];

        $rejectionReasons = [];
        if ($diagnosisData['diagnosis_parts_replacement']) {
            $rejectionReasons[] = 'Parts needs replacement';
        }
        if ($diagnosisData['diagnosis_cost_exceeds_30_percent']) {
            $rejectionReasons[] = 'Repair cost exceeds 30% of acquisition cost';
        }
        if ($diagnosisData['diagnosis_incompatible_software']) {
            $rejectionReasons[] = 'Incompatible Software Requirement';
        }

        $shouldReject = $diagnosisData['can_be_repaired'] === 0 && $rejectionReasons !== [];
        if ($shouldReject) {
            $diagnosisData['assessment'] = 'Automatically rejected during diagnosis: ' . implode('; ', $rejectionReasons);
            (new StatusTransitionService(db_connect()))->transition(
                'repair_requests',
                $id,
                'rejected',
                ['submitted', 'received', 'diagnosed', 'assessed', 'completed', 'rejected'],
                'repair_request',
                $diagnosisData
            );

            return true;
        }

        if ($current['status'] !== 'diagnosed') {
            (new StatusTransitionService(db_connect()))->transition(
                'repair_requests', 
                $id, 
                'diagnosed', 
                ['submitted', 'received', 'diagnosed', 'assessed', 'completed', 'rejected'], 
                'repair_request', 
                array_diff_key($diagnosisData, ['status' => true])
            );
        } else {
            $this->requests->update($id, array_diff_key($diagnosisData, ['status' => true]));
        }

        return false;
    }

    public function saveAssessment(int $id, array $data, int $staffId): void
    {
        $current = $this->requests->find($id);
        if (! $current) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (!in_array($current['status'], ['diagnosed', 'assessed'], true)) {
            throw new RuntimeException('Request must be diagnosed first.');
        }

        // Verify that the staff member is assigned to this request
        $assignmentModel = new \App\Models\TaskAssignmentModel();
        $assignment = $assignmentModel->getCurrentAssignment($id, 'repair_request', 'staff');
        $isSupervisorAssignment = $this->isAssignedHighRiskSupervisor($id, $staffId);
        
        if ($assignment === null && ! $isSupervisorAssignment) {
            throw new RuntimeException('This request must be assigned to a staff member before assessment.');
        }

        if (
            ($assignment !== null && (int) $assignment['assigned_to_user_id'] !== $staffId)
            && ! $isSupervisorAssignment
        ) {
            throw new RuntimeException('Only the assigned staff member can perform assessment on this request.');
        }

        $assessmentData = [
            'assessment' => trim((string)$data['assessment']),
            'assessment_date' => date('Y-m-d'),
            'assessed_by_staff_id' => $staffId,
            'status' => 'assessed'
        ];

        if ($current['status'] !== 'assessed') {
            (new StatusTransitionService(db_connect()))->transition(
                'repair_requests', 
                $id, 
                'assessed', 
                ['submitted', 'received', 'diagnosed', 'assessed', 'completed', 'rejected'], 
                'repair_request', 
                array_diff_key($assessmentData, ['status' => true])
            );
        } else {
            $this->requests->update($id, array_diff_key($assessmentData, ['status' => true]));
        }
    }

    public function saveConforme(int $id, array $data): void
    {
        $current = $this->requests->find($id);
        if (! $current) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($current['status'] !== 'assessed') {
            throw new RuntimeException('Request must be assessed before client acknowledgment.');
        }

        // Verify that the current user is the assigned staff member
        $assignmentModel = new \App\Models\TaskAssignmentModel();
        $assignment = $assignmentModel->getCurrentAssignment($id, 'repair_request', 'staff');
        $currentUserId = (int) auth()->id();
        $isSupervisorAssignment = $this->isAssignedHighRiskSupervisor($id, $currentUserId);
        
        if ($assignment === null && ! $isSupervisorAssignment) {
            throw new RuntimeException('This request must be assigned to a staff member.');
        }

        if (
            ($assignment !== null && (int) $assignment['assigned_to_user_id'] !== $currentUserId)
            && ! $isSupervisorAssignment
        ) {
            throw new RuntimeException('Only the assigned staff member can complete this request.');
        }

        $conformeData = [
            'conforme_client_name' => trim((string)$data['conforme_client_name']),
            'conforme_date' => date('Y-m-d H:i:s'),
            'status' => 'completed'
        ];

        (new StatusTransitionService(db_connect()))->transition(
            'repair_requests', 
            $id, 
            'completed', 
            ['submitted', 'received', 'diagnosed', 'assessed', 'completed', 'rejected'], 
            'repair_request', 
            array_diff_key($conformeData, ['status' => true])
        );
    }

    public function rejectRequest(int $id, string $reason, int $staffId): void
    {
        $current = $this->requests->find($id);
        if (! $current) {
            throw PageNotFoundException::forPageNotFound();
        }

        $assignment = (new \App\Models\TaskAssignmentModel())
            ->getCurrentAssignment($id, 'repair_request', 'staff');
        $isAssignedStaff = $assignment !== null
            && (int) $assignment['assigned_to_user_id'] === $staffId;
        $user = auth()->user();
        $isPrivileged = $user !== null && $user->inGroup('ict_director', 'ict');
        if (
            ! $isPrivileged
            && ! $isAssignedStaff
            && ! $this->isAssignedHighRiskSupervisor($id, $staffId)
        ) {
            throw new RuntimeException('Only the assigned staff member can reject this request.');
        }

        (new StatusTransitionService(db_connect()))->transition(
            'repair_requests', 
            $id, 
            'rejected', 
            ['submitted', 'received', 'diagnosed', 'assessed', 'completed', 'rejected'], 
            'repair_request', 
            ['assessment' => $reason]
        );
    }

    private function isAssignedHighRiskSupervisor(int $requestId, int $userId): bool
    {
        $user = auth()->user();
        if ($user === null || ! $user->inGroup('chief_ict', 'chief_mis')) {
            return false;
        }

        $assignment = (new \App\Models\TaskAssignmentModel())
            ->getCurrentAssignment($requestId, 'repair_request', 'supervisor');

        return $assignment !== null
            && (int) $assignment['assigned_to_user_id'] === $userId
            && strtolower((string) ($assignment['risk_level'] ?? '')) === 'high';
    }
}
