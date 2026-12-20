<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Shield\Entities\User;

final class ClientRequestService
{
    public function requestsForUser(int $userId, string $accountEmail, string $requestTypeFilter = 'all'): array
    {
        $db = db_connect();
        $requests = [];

        $sources = [
            [
                'repair_requests',
                'ICT service request',
                'repair_request',
                'id, request_no AS reference_no, office, client_name, contact_number, request_date, service_type_network, service_type_hardware, service_type_software, service_type_it_assistance, service_type_others, service_type_others_specify, service_description, request_type_id, custom_answers, is_priority, schedule, status, risk_level, created_at',
            ],
            [
                'institutional_email_requests',
                'Institutional email repair',
                'institutional_email_request',
                'id, request_no AS reference_no, office, client_name, contact_number, institutional_email, request_date, service_description, is_priority, schedule, status, risk_level, created_at',
            ],
            [
                'reset_requests',
                'Password reset request',
                'reset_request',
                'id, ref_no AS reference_no, student_no, requester_name, contact, channel, status, risk_level, created_at',
            ],
        ];

        foreach ($sources as [$table, $label, $type, $fields]) {
            if ($requestTypeFilter !== 'all' && $requestTypeFilter !== $type) {
                continue;
            }

            $rows = $db->table($table)
                ->select($fields)
                ->where('requester_user_id', $userId)
                ->where('deleted_at', null)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $requests[] = $this->formatRequest($row, $label, $type, $accountEmail);
            }
        }

        if (in_array($requestTypeFilter, ['all', 'id_request', 'replacement'], true)) {
            $idRequests = $db->table('id_requests')
                ->select('id_requests.id, id_requests.reference_no, id_requests.type AS id_request_kind, id_requests.status, id_requests.risk_level, id_requests.or_number, id_requests.paid_at, id_requests.printed_at, id_requests.released_at, id_requests.received_by, id_requests.created_at, students.student_no, students.first_name, students.middle_name, students.last_name, students.campus_id, students.program_strand, students.year_level, students.section, students.contact_no, students.email, campuses.name AS campus')
                ->join('students', 'students.id = id_requests.student_id', 'left')
                ->join('campuses', 'campuses.id = students.campus_id', 'left')
                ->where('id_requests.requester_user_id', $userId)
                ->where('id_requests.deleted_at', null)
                ->get()
                ->getResultArray();

            foreach ($idRequests as $row) {
                $type = $row['id_request_kind'] === 'replacement' ? 'replacement' : 'id_request';
                if ($requestTypeFilter !== 'all' && $requestTypeFilter !== $type) {
                    continue;
                }

                $label = $type === 'replacement' ? 'Lost-ID replacement' : 'Campus ID registration';
                $requests[] = $this->formatRequest($row, $label, $type, $accountEmail);
            }
        }

        usort(
            $requests,
            static fn (array $left, array $right): int => strcmp(
                (string) ($right['created_at'] ?? ''),
                (string) ($left['created_at'] ?? '')
            )
        );

        $this->addAssignmentDetails($db, $requests);

        return $requests;
    }

    private function formatRequest(array $request, string $label, string $type, string $accountEmail): array
    {
        return [
            'id' => (int) $request['id'],
            'reference_no' => (string) $request['reference_no'],
            'label' => ! empty($request['request_type_id']) || ! empty($request['custom_answers'])
                ? ($request['service_type_others_specify'] ?? $label)
                : $label,
            'request_type' => $type,
            'request_type_id' => $request['request_type_id'] ?? null,
            'status' => (string) $request['status'],
            'risk_level' => $request['risk_level'] ?? null,
            'created_at' => (string) ($request['created_at'] ?? $request['request_date'] ?? ''),
            'details' => $this->requestDetails($request, $type, $accountEmail),
            'custom_answers' => $request['custom_answers'] ?? null,
            'assignees' => ['staff' => null, 'supervisor' => null],
        ];
    }

    private function addAssignmentDetails(BaseConnection $db, array &$requests): void
    {
        $requestIdsByType = [];
        foreach ($requests as $request) {
            $assignmentType = $request['request_type'] === 'reset_request'
                ? 'reset'
                : $request['request_type'];
            $requestIdsByType[$assignmentType][] = (int) $request['id'];
        }

        $assignmentsByRequest = [];
        foreach ($requestIdsByType as $requestType => $requestIds) {
            $assignments = $db->table('task_assignments')
                ->select("task_assignments.request_id, task_assignments.assignment_stage, task_assignments.risk_level, task_assignments.assigned_at, assignee.username AS assigned_to_username, COALESCE(NULLIF(assignee.full_name, ''), assignee.username) AS assigned_to_full_name, GROUP_CONCAT(DISTINCT membership.`group`) AS assigned_to_roles")
                ->join('users assignee', 'assignee.id = task_assignments.assigned_to_user_id', 'left')
                ->join('auth_groups_users membership', 'membership.user_id = assignee.id', 'left')
                ->whereIn('task_assignments.request_id', array_values(array_unique($requestIds)))
                ->where('task_assignments.request_type', $requestType)
                ->where('task_assignments.deleted_at', null)
                ->groupBy([
                    'task_assignments.id',
                    'task_assignments.request_id',
                    'task_assignments.assignment_stage',
                    'task_assignments.risk_level',
                    'task_assignments.assigned_at',
                    'assignee.username',
                    'assignee.full_name',
                ])
                ->orderBy('task_assignments.assigned_at', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($assignments as $assignment) {
                $requestId = (int) $assignment['request_id'];
                $stage = $assignment['assignment_stage'];
                if (! in_array($stage, ['staff', 'supervisor'], true)
                    || isset($assignmentsByRequest[$requestType][$requestId][$stage])
                ) {
                    continue;
                }

                $assignmentsByRequest[$requestType][$requestId][$stage] = [
                    'assigned_to_username' => $assignment['assigned_to_username'],
                    'assigned_to_full_name' => $assignment['assigned_to_full_name'],
                    'assigned_to_roles' => $assignment['assigned_to_roles'],
                    'risk_level' => $assignment['risk_level'],
                    'assigned_at' => $assignment['assigned_at'],
                ];
            }
        }

        foreach ($requests as &$request) {
            $requestType = $request['request_type'] === 'reset_request'
                ? 'reset'
                : $request['request_type'];
            $assignments = $assignmentsByRequest[$requestType][(int) $request['id']] ?? [];
            $request['assignees']['staff'] = $assignments['staff'] ?? null;
            $request['assignees']['supervisor'] = $assignments['supervisor'] ?? null;

            if (! in_array($request['risk_level'], ['high', 'low'], true)) {
                $request['risk_level'] = $assignments['supervisor']['risk_level']
                    ?? $assignments['staff']['risk_level']
                    ?? null;
            }
        }
        unset($request);
    }

    private function requestDetails(array $request, string $type, string $accountEmail): array
    {
        $details = [
            'SKSU account email' => $accountEmail,
        ];

        if ($type === 'repair_request') {
            $details += [
                'Office / unit' => $request['office'] ?? '',
                'Client name' => $request['client_name'] ?? '',
                'Contact number' => $request['contact_number'] ?? '',
                'Service type' => $this->serviceTypes($request),
                'Description' => $request['service_description'] ?? '',
                'Priority' => ! empty($request['is_priority']) ? 'Yes' : 'No',
                'Preferred schedule' => $request['schedule'] ?? '',
            ];
        } elseif ($type === 'institutional_email_request') {
            $details += [
                'Office / unit' => $request['office'] ?? '',
                'Client name' => $request['client_name'] ?? '',
                'Contact number' => $request['contact_number'] ?? '',
                'Institutional email to repair' => $request['institutional_email'] ?? '',
                'Description' => $request['service_description'] ?? '',
                'Priority' => ! empty($request['is_priority']) ? 'Yes' : 'No',
                'Preferred schedule' => $request['schedule'] ?? '',
            ];
        } elseif ($type === 'reset_request') {
            $details += [
                'Student number' => $request['student_no'] ?? '',
                'Requester name' => $request['requester_name'] ?? '',
                'Contact' => $request['contact'] ?? '',
                'Request channel' => $request['channel'] ?? '',
            ];
        } else {
            $studentName = implode(' ', array_filter(
                [
                    $request['first_name'] ?? '',
                    $request['middle_name'] ?? '',
                    $request['last_name'] ?? '',
                ],
                static fn ($part): bool => trim((string) $part) !== ''
            ));

            $details += [
                'Request type' => $type === 'replacement' ? 'Lost-ID replacement' : 'Campus ID registration',
                'Student number' => $request['student_no'] ?? '',
                'Student name' => $studentName,
                'Campus' => $request['campus'] ?? '',
                'Program / strand' => $request['program_strand'] ?? '',
                'Year level' => $request['year_level'] ?? '',
                'Section' => $request['section'] ?? '',
                'Contact number' => $request['contact_no'] ?? '',
                'Personal email' => $request['email'] ?? '',
                'Receipt number' => $request['or_number'] ?? '',
                'Paid at' => $request['paid_at'] ?? '',
                'Printed at' => $request['printed_at'] ?? '',
                'Released at' => $request['released_at'] ?? '',
                'Received by' => $request['received_by'] ?? '',
            ];
        }

        return array_filter(
            $details,
            static fn ($value): bool => $value !== null && trim((string) $value) !== ''
        );
    }

    private function serviceTypes(array $request): string
    {
        $types = [];
        foreach ([
            'service_type_network' => 'Network',
            'service_type_hardware' => 'Hardware',
            'service_type_software' => 'Software',
            'service_type_it_assistance' => 'IT assistance',
        ] as $field => $label) {
            if (! empty($request[$field])) {
                $types[] = $label;
            }
        }

        if (! empty($request['service_type_others'])) {
            $other = trim((string) ($request['service_type_others_specify'] ?? ''));
            $types[] = ! empty($request['request_type_id']) || ! empty($request['custom_answers'])
                ? $other
                : ($other !== '' ? 'Other: ' . $other : 'Other');
        }

        return implode(', ', $types);
    }

    public function formDefaults(User $user): array
    {
        $fullName = trim((string) ($user->full_name ?? '')) ?: (string) $user->username;
        $nameParts = preg_split('/\s+/', $fullName) ?: [];
        $defaults = [
            'account_email' => strtolower((string) $user->email),
            'client_name' => $fullName,
            'requester_name' => $fullName,
            'first_name' => array_shift($nameParts) ?? '',
            'last_name' => implode(' ', $nameParts),
            'office' => '',
            'contact_number' => '',
            'student_no' => '',
            'campus_id' => '',
            'contact' => '',
            'institutional_email' => strtolower((string) $user->email),
        ];

        $db = db_connect();
        $repair = $db->table('repair_requests')
            ->select('office, client_name, contact_number')
            ->where('requester_user_id', (int) $user->id)
            ->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')
            ->get(1)
            ->getRowArray();

        $institutionalEmail = $db->table('institutional_email_requests')
            ->select('office, client_name, contact_number')
            ->where('requester_user_id', (int) $user->id)
            ->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')
            ->get(1)
            ->getRowArray();
        $serviceDefaults = $repair ?? $institutionalEmail;

        if ($serviceDefaults !== null) {
            $defaults['office'] = (string) $serviceDefaults['office'];
            $defaults['client_name'] = (string) $serviceDefaults['client_name'];
            $defaults['requester_name'] = (string) $serviceDefaults['client_name'];
            $defaults['contact_number'] = (string) $serviceDefaults['contact_number'];
            $defaults['contact'] = (string) $serviceDefaults['contact_number'];
        }

        $student = $db->table('id_requests')
            ->select('students.student_no, students.contact_no, students.campus_id, students.first_name, students.last_name')
            ->join('students', 'students.id = id_requests.student_id')
            ->where('id_requests.requester_user_id', (int) $user->id)
            ->where('id_requests.deleted_at', null)
            ->orderBy('id_requests.created_at', 'DESC')
            ->get(1)
            ->getRowArray();

        if ($student !== null) {
            $defaults['first_name'] = (string) $student['first_name'];
            $defaults['last_name'] = (string) $student['last_name'];
            $defaults['student_no'] = (string) $student['student_no'];
            $defaults['campus_id'] = (string) $student['campus_id'];
            $defaults['contact_number'] = $defaults['contact_number'] ?: (string) $student['contact_no'];
            $defaults['contact'] = $defaults['contact'] ?: (string) $student['contact_no'];
            $defaults['requester_name'] = trim((string) $student['first_name'] . ' ' . (string) $student['last_name']);
        }

        $emailRequest = $db->table('institutional_email_requests')
            ->select('institutional_email')
            ->where('requester_user_id', (int) $user->id)
            ->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')
            ->get(1)
            ->getRowArray();

        if ($emailRequest !== null) {
            $defaults['institutional_email'] = (string) $emailRequest['institutional_email'];
        }

        $reset = $db->table('reset_requests')
            ->select('student_no, requester_name, contact')
            ->where('requester_user_id', (int) $user->id)
            ->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')
            ->get(1)
            ->getRowArray();

        if ($reset !== null) {
            $defaults['student_no'] = $defaults['student_no'] ?: (string) $reset['student_no'];
            $defaults['requester_name'] = (string) $reset['requester_name'];
            $defaults['contact'] = (string) $reset['contact'];
        }

        return $defaults;
    }
}
