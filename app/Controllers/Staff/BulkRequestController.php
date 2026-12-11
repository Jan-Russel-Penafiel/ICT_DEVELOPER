<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\IdManagementService;
use App\Services\InstitutionalEmailRequestService;
use App\Services\RepairRequestService;
use App\Services\ResetTicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;
use RuntimeException;

final class BulkRequestController extends BaseController
{
    public function __construct(
        private readonly IdManagementService $ids = new IdManagementService(),
        private readonly ResetTicketService $resets = new ResetTicketService(),
        private readonly RepairRequestService $repairs = new RepairRequestService(),
        private readonly InstitutionalEmailRequestService $institutionalEmails = new InstitutionalEmailRequestService(),
    ) {
    }

    public function apply()
    {
        $data = $this->request->getPost();
        $requestIds = $this->requestIds($data['request_ids'] ?? null);
        $type = $this->postString($data, 'request_type');
        $action = $this->postString($data, 'action');

        if ($requestIds === null) {
            return redirect()->back()->with('error', 'Select between 1 and 100 requests.');
        }

        if (! in_array($type, ['id_request', 'replacement', 'reset', 'repair', 'institutional_email_request'], true)) {
            return redirect()->back()->with('error', 'The selected request type is not supported.');
        }

        if (! in_array($action, ['status', 'archive', 'mark_paid'], true)) {
            return redirect()->back()->with('error', 'Select a supported bulk action.');
        }

        if ($action === 'archive' && ! $this->canArchive($type)) {
            return redirect()->back()->with('error', 'You do not have permission to archive these requests.');
        }
        if ($action === 'mark_paid' && ($type !== 'replacement' || ! staff_can('superadmin', 'superuser', 'admin', 'cashier'))) {
            return redirect()->back()->with('error', 'You do not have permission to record these replacement payments.');
        }
        if ($action === 'status' && ! $this->canChangeStatus($type)) {
            return redirect()->back()->with('error', 'You do not have permission to update the status of these requests.');
        }

        $status = $this->postString($data, 'status');
        $reason = $this->postString($data, 'reason');
        $receivedBy = $this->postString($data, 'received_by');

        if ($action === 'status' && ! $this->validBulkStatus($type, $status)) {
            return redirect()->back()->with('error', 'Select a supported status for this request type.');
        }
        if ($action === 'status' && in_array($type, ['id_request', 'replacement'], true) && $status === 'released' && $receivedBy === '') {
            return redirect()->back()->with('error', 'Receiver name is required when releasing ID requests.');
        }
        if ($action === 'status' && $type === 'institutional_email_request' && $status === 'rejected' && $reason === '') {
            return redirect()->back()->with('error', 'A rejection reason is required.');
        }
        if ($action === 'status' && $type === 'repair' && $status === 'rejected' && $reason === '') {
            return redirect()->back()->with('error', 'A rejection reason is required.');
        }

        $succeeded = [];
        $failed = [];

        foreach ($requestIds as $id) {
            try {
                if ($action === 'archive') {
                    $this->archive($type, $id);
                } elseif ($action === 'mark_paid') {
                    $this->ids->markReplacementAsPaid($id, staff_campus_id(), auth()->id());
                } else {
                    $this->changeStatus($type, $id, $status, $receivedBy, $reason);
                }
                $succeeded[] = $id;
            } catch (PageNotFoundException | RuntimeException | DomainException $exception) {
                $failed[$id] = $exception->getMessage();
            }
        }

        $verb = match ($action) {
            'archive' => 'archived',
            'mark_paid' => 'marked as paid',
            default => 'updated',
        };
        $successMessage = count($succeeded) . ' of ' . count($requestIds) . ' selected requests ' . $verb . '.';
        $failureMessage = $this->failureMessage($failed);
        $redirect = redirect()->back();

        if ($succeeded !== []) {
            $redirect = $redirect->with('success', $successMessage);
        }
        if ($failureMessage !== '') {
            $redirect = $redirect->with('error', $failureMessage);
        }

        return $redirect;
    }

    /**
     * @return list<int>|null
     */
    private function requestIds(mixed $value): ?array
    {
        if (! is_array($value) || $value === [] || count($value) > 100) {
            return null;
        }

        $ids = [];
        foreach ($value as $item) {
            if (! is_scalar($item) || ! ctype_digit((string) $item) || (int) $item < 1) {
                return null;
            }
            $ids[] = (int) $item;
        }

        return array_values(array_unique($ids));
    }

    private function validBulkStatus(string $type, string $status): bool
    {
        $statuses = [
            'id_request' => ['verified', 'needs_correction', 'printed', 'released', 'rejected'],
            'replacement' => ['verified', 'needs_correction', 'printed', 'released', 'rejected'],
            'reset' => ['verified', 'reset', 'closed', 'rejected'],
            'repair' => ['received', 'rejected'],
            'institutional_email_request' => ['received', 'completed', 'rejected'],
        ];

        return in_array($status, $statuses[$type] ?? [], true);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function postString(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function canArchive(string $type): bool
    {
        return match ($type) {
            'repair' => $this->can('repairs.delete'),
            'replacement' => staff_can('superadmin', 'superuser', 'admin'),
            'id_request', 'reset', 'institutional_email_request' => staff_can('superadmin', 'admin'),
            default => false,
        };
    }

    private function canChangeStatus(string $type): bool
    {
        $user = auth()->user();
        if ($user === null) {
            return false;
        }

        return match ($type) {
            'id_request' => staff_can('superadmin', 'admin', 'ict', 'registrar', 'id_staff')
                || $user->inGroup('chief_ict', 'chief_mis', 'information_system_analyst', 'technical_staff_ict'),
            'replacement' => staff_can('superadmin', 'admin', 'ict', 'id_staff')
                || $user->inGroup('chief_ict', 'chief_mis', 'information_system_analyst', 'technical_staff_ict'),
            'reset', 'institutional_email_request' => staff_can('superadmin', 'admin', 'ict')
                || $user->inGroup('chief_ict', 'chief_mis', 'information_system_analyst', 'technical_staff_ict'),
            'repair' => $this->can('repairs.update'),
            default => false,
        };
    }

    private function archive(string $type, int $id): void
    {
        switch ($type) {
            case 'id_request':
                $this->ids->archiveRequest($id, staff_campus_id());
                return;
            case 'replacement':
                $this->ids->archiveRequest($id, staff_campus_id(), 'replacement');
                return;
            case 'reset':
                $this->resets->archive($id);
                return;
            case 'repair':
                $this->repairs->archive($id);
                return;
            case 'institutional_email_request':
                $this->institutionalEmails->archive($id);
                return;
        }

        throw new RuntimeException('Unsupported request type.');
    }

    private function changeStatus(string $type, int $id, string $status, string $receivedBy, string $reason): void
    {
        $userId = (int) auth()->id();
        switch ($type) {
            case 'id_request':
            case 'replacement':
                $this->ids->changeStatus(
                $id,
                $status,
                $receivedBy,
                staff_campus_id(),
                staff_can('registrar') && ! staff_can('admin', 'ict'),
                $userId,
                $type === 'replacement' ? 'replacement' : null
            );
                return;
            case 'reset':
                $this->resets->transition($id, $status, $userId);
                return;
            case 'repair':
                if ($status === 'received') {
                    $this->repairs->receiveRequest($id, $userId);
                } else {
                    $this->repairs->rejectRequest($id, $reason, $userId);
                }
                return;
            case 'institutional_email_request':
                $this->institutionalEmails->transition($id, $status, $userId, $reason);
                return;
        }

        throw new RuntimeException('Unsupported request type.');
    }

    /**
     * @param array<int, string> $failed
     */
    private function failureMessage(array $failed): string
    {
        if ($failed === []) {
            return '';
        }

        $details = [];
        foreach (array_slice($failed, 0, 5, true) as $id => $message) {
            $details[] = '#' . $id . ': ' . $message;
        }
        if (count($failed) > 5) {
            $details[] = 'and ' . (count($failed) - 5) . ' more';
        }

        return 'Could not process ' . count($failed) . ' request(s). ' . implode(' ', $details);
    }
}
