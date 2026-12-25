<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CompletedIdRecordModel;
use App\Models\IdRequestModel;
use App\Models\StatusLogModel;
use App\Models\TaskAssignmentModel;

final class IdTaskDetails
{
    public function __construct(
        private readonly CompletedIdRecordModel $history = new CompletedIdRecordModel(),
        private readonly GoogleIdAccess $access = new GoogleIdAccess(),
        private readonly GoogleIdSheet $sheets = new GoogleIdSheet(),
    ) {}

    public function forCurrentUser(string $source, int $id): ?array
    {
        $user = auth()->user();
        $userId = (int) $user->id;
        $campus = staff_campus_id();
        $notice = '';
        $actor = staff_account_label([
            'full_name' => $user->full_name, 'username' => $user->username, 'roles' => $user->getGroups(),
        ]);
        if ($source === 'sheet') {
            $row = $this->history->printTarget($id, $userId, $campus);
            if (! $row) {
                return null;
            }
            $row['reference_no'] = 'ID-PRINT-' . $id;
            $row['source'] = 'Google Sheets';
            $row['status_by'] = $actor;
            $live = $this->worksheetRow($row, $userId, $campus);
            if ($live) {
                $row += $live;
            } else {
                $notice = 'Showing saved details. Open the original spreadsheet in ID Management to see all fields for a matching row.';
                $row['full_name'] = $row['student_name'];
            }
        } elseif ($source === 'import') {
            $row = $this->history->importedDetails($id, $userId, $campus);
            if (! $row) {
                return null;
            }
            $row['status'] = 'released';
            $row['recorded_by_name'] = $actor;
        } elseif ($source === 'request') {
            $row = $this->requestRow($id, $userId, $campus);
            if (! $row) {
                return null;
            }
        } else {
            return null;
        }

        return ['reference' => $row['reference_no'], 'notice' => $notice, 'sections' => $this->sections($row)];
    }

    private function requestRow(int $id, int $userId, ?int $campus): ?array
    {
        $row = (new IdRequestModel())->taskRecord($id, $campus);
        if (! $row) {
            return null;
        }
        $stages = ['staff'];
        if (staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson')) {
            $stages[] = 'supervisor';
        }
        $assignment = (new TaskAssignmentModel())->where('assigned_to_user_id', $userId)
            ->where('request_id', $id)->where('request_type', $row['type'] === 'replacement' ? 'replacement' : 'id_request')
            ->whereIn('assignment_stage', $stages)->first();
        if ($assignment) {
            $assigned = (new IdRequestModel())->forAssignments([$assignment], $userId)[$assignment['id']] ?? null;
            $row['assigned_by'] = $assigned ? staff_account_label($assigned, 'assigned_by_') : null;
            $row['assigned_at'] = $assignment['assigned_at'];
            $row['assignment_notes'] = $assignment['assignment_notes'];
        } elseif (! $this->history->requestPrints($userId, $campus, [], $row['status'] === 'verified', $id)) {
            return null;
        }
        $author = (new StatusLogModel())->idPrintAuthors([$id])[$id] ?? null;
        if ($author && in_array($row['status'], ['verified', 'printed', 'released'], true)) {
            $row['status_by'] = staff_account_label($author);
            $row['changed_at'] = $author['created_at'];
        }
        $row['source'] = $row['type'] === 'replacement' ? 'Lost ID replacement' : 'New ID request';

        return $row;
    }

    private function worksheetRow(array $target, int $userId, ?int $campus): ?array
    {
        try {
            if (! staff_can(...GoogleIdAccess::EDIT_GROUPS) || ! ($token = $this->access->token($userId))) {
                return null;
            }
            $source = session('id_sheet_source');
            if (! $source) {
                return null;
            }
            // Resolve the verified worksheet and status without switching the editor's active tab.
            $preview = $this->sheets->preview($source, $campus, $token, $tabs, $target);
            foreach ($preview['rows'] as $line => $record) {
                if (($record['print_id'] ?? null) === (int) $target['id']) {
                    return $record + ['spreadsheet' => $preview['title'], 'worksheet_name' => $preview['tab'], 'line' => $line];
                }
            }
        } catch (\Throwable $error) {
            log_message('warning', 'ID task worksheet unavailable ({type}).', ['type' => $error::class]);
        }

        return null;
    }

    private function sections(array $row): array
    {
        $row['status'] = match ($row['status']) {
            'verified', 'ready_to_print' => 'Ready to print',
            default => ucfirst(str_replace('_', ' ', $row['status'])),
        };
        $fields = [
            'ID record' => [
                'reference_no' => 'Reference', 'status' => 'Status', 'source' => 'Source', 'school_year' => 'School year',
                'spreadsheet' => 'Spreadsheet', 'worksheet_name' => 'Worksheet', 'line' => 'Row',
                'status_by' => 'Print status changed by', 'changed_at' => 'Print status changed on',
                'recorded_by_name' => 'Recorded by', 'created_at' => 'Recorded on', 'risk_level' => 'Risk level',
            ],
            'Student information' => [
                'student_no' => 'ID number', 'full_name' => 'Full name', 'first_name' => 'First name',
                'middle_name' => 'Middle name / initial', 'last_name' => 'Last name', 'extension' => 'Extension',
                'birthday' => 'Birthday', 'campus' => 'Campus', 'program_strand' => 'Course / strand',
                'year_level' => 'Year level', 'section' => 'Section',
            ],
            'Contact information' => [
                'email' => 'Email address', 'contact_no' => 'Contact number', 'address' => 'Address',
                'contact_person' => 'Contact person', 'contact_no_2' => 'Second contact number',
            ],
            'ID and release information' => [
                'photo' => 'Photo', 'signature' => 'Signature', 'qr' => 'QR code',
                'photo_path' => 'Photo', 'signature_path' => 'Signature', 'or_number' => 'OR number',
                'paid_at' => 'Paid on', 'printed_at' => 'Printed on', 'release_date' => 'Scheduled release',
                'released_at' => 'Released on', 'received_by' => 'Received by', 'consent_at' => 'Consent recorded on',
            ],
            'Assignment' => [
                'assigned_by' => 'Assigned by', 'assigned_at' => 'Assigned on', 'assignment_notes' => 'Assignment notes',
            ],
        ];
        $sections = [];
        foreach ($fields as $heading => $labels) {
            foreach ($labels as $field => $label) {
                $value = trim((string) ($row[$field] ?? ''));
                if ($value === '') {
                    continue;
                }
                if (in_array($field, ['photo_path', 'signature_path'], true)) {
                    $value = basename(str_replace('\\', '/', $value));
                }
                if (str_ends_with($field, '_at') && preg_match('/^\d{4}-\d{2}-\d{2} \d\d:\d\d:\d\d$/D', $value)) {
                    $value = format_manila_datetime($value);
                }
                $sections[$heading][$label] = $value;
            }
        }

        return $sections;
    }
}
