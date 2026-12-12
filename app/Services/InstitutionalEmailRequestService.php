<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\InstitutionalEmailRequestModel;
use App\Models\TaskAssignmentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

final class InstitutionalEmailRequestService
{
    public function __construct(
        private readonly InstitutionalEmailRequestModel $requests = new InstitutionalEmailRequestModel(),
        private readonly TaskAssignmentModel $assignments = new TaskAssignmentModel(),
    ) {
    }

    public function update(int $id, array $data): void
    {
        if (! $this->requests->find($id)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $updated = $this->requests->update($id, [
            'office' => trim((string) $data['office']),
            'client_name' => trim((string) $data['client_name']),
            'contact_number' => trim((string) $data['contact_number']),
            'institutional_email' => trim((string) $data['institutional_email']),
            'service_description' => trim((string) $data['service_description']),
            'is_priority' => ! empty($data['is_priority']) ? 1 : 0,
            'schedule' => trim((string) ($data['schedule'] ?? '')) ?: null,
        ]);

        if (! $updated) {
            throw new RuntimeException(
                'The institutional email request could not be updated: '
                . implode(', ', $this->requests->errors())
            );
        }
    }

    public function archive(int $id): void
    {
        if (! $this->requests->find($id)) {
            throw PageNotFoundException::forPageNotFound();
        }

        if (! $this->requests->delete($id)) {
            throw new RuntimeException('The institutional email request could not be archived.');
        }
    }

    public function transition(int $id, string $status, int $userId, ?string $reason = null): void
    {
        if (auth()->user()?->inGroup('superstaff') === true) {
            throw new RuntimeException('Super Staff cannot update request status.');
        }

        $request = $this->requests->find($id);
        if (! $request) {
            throw PageNotFoundException::forPageNotFound();
        }

        $staffAssignment = $this->assignments->getCurrentAssignment(
            $id,
            'institutional_email_request',
            'staff'
        );
        $supervisorAssignment = $this->assignments->getCurrentAssignment(
            $id,
            'institutional_email_request',
            'supervisor'
        );
        $isAssignedStaff = $staffAssignment !== null
            && (int) $staffAssignment['assigned_to_user_id'] === $userId;
        $isAssignedHighRiskSupervisor = $supervisorAssignment !== null
            && (int) $supervisorAssignment['assigned_to_user_id'] === $userId
            && strtolower((string) ($supervisorAssignment['risk_level'] ?? '')) === 'high';
        if (
            ! $isAssignedStaff
            && ! $isAssignedHighRiskSupervisor
        ) {
            throw new RuntimeException('Only the assigned staff member or High Risk supervisor can update this request.');
        }

        $flow = [
            'submitted' => ['received', 'completed', 'rejected'],
            'assigned' => ['received', 'completed', 'rejected'],
            'received' => ['completed', 'rejected'],
            'diagnosed' => ['completed', 'rejected'],
            'assessed' => ['completed', 'rejected'],
        ];
        if (! in_array($status, $flow[strtolower((string) $request['status'])] ?? [], true)) {
            throw new RuntimeException('That status change is not allowed.');
        }
        if ($status === 'rejected' && trim((string) $reason) === '') {
            throw new RuntimeException('A rejection reason is required.');
        }

        $extra = [];
        if ($status === 'received') {
            $extra = ['received_by_staff_id' => $userId, 'received_at' => date('Y-m-d H:i:s')];
        } elseif ($status === 'rejected') {
            $extra = ['assessment' => trim((string) $reason)];
        }
        (new StatusTransitionService(db_connect()))->transition(
            'institutional_email_requests',
            $id,
            $status,
            ['submitted', 'assigned', 'received', 'diagnosed', 'assessed', 'completed', 'rejected'],
            'institutional_email_request',
            $extra
        );
    }
}
