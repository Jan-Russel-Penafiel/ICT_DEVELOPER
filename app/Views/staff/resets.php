<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$requests = $requests ?? [];
$canCreateRequest = staff_can('ict_director', 'ict', 'id_staff', 'it_officer', 'information_system_analyst', 'technical_staff_ict');
$resetStatusTransitions = [
    'requested' => ['verified', 'rejected'],
    'verified' => ['reset', 'rejected'],
    'reset' => ['closed'],
];
?>
<header class="page-heading">
    <div>
        <h1>Password reset tickets</h1>
        <p class="muted">Verify identity before completing a reset.</p>
    </div>
    <?php if ($canCreateRequest): ?><button type="button" class="button" data-modal-open="reset-create">Add Request</button><?php endif ?>
    <?= view('components/recycle_bin', ['queue' => 'resets']) ?>
</header>
<?php if ($canCreateRequest): ?>
<dialog id="reset-create" class="modal modal-wide" data-open-on-error>
    <header class="modal-header">
        <h2>Create password reset request</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid" action="<?= site_url('staff/resets') ?>">
            <?= csrf_field() ?>
            <label>Student number<input name="student_no" maxlength="50" value="<?= esc(old('student_no')) ?>" required></label>
            <label>Name<input name="requester_name" maxlength="160" value="<?= esc(old('requester_name')) ?>" required></label>
            <label class="full">Email or mobile number<input name="contact" maxlength="160" value="<?= esc(old('contact')) ?>" required></label>
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button class="button">Add Request</button>
            </div>
        </form>
    </div>
</dialog>
<?php endif ?>
<?= view('components/filter_bar', [
    'tableId' => 'reset-tickets-table',
    'ariaLabel' => 'Password reset ticket filters',
    'summary' => 'Matching tickets',
    'count' => count($requests),
    'filters' => [
        ['label' => 'Channel', 'column' => 2, 'options' => [['value' => '', 'label' => 'All channels'], ['value' => 'online', 'label' => 'Online'], ['value' => 'walk-in', 'label' => 'Walk-in'], ['value' => 'email', 'label' => 'Email'], ['value' => 'phone', 'label' => 'Phone']]],
        ['label' => 'Status', 'column' => 3, 'options' => array_merge([['value' => '', 'label' => 'All statuses']], array_map(static fn ($value) => ['value' => $value, 'label' => $value], ['verified', 'reset', 'closed', 'rejected']))],
    ],
]) ?>
<section class="table-workspace">
    <?php
    $bulkActions = [];
    $canBulkStatus = ! staff_can('superstaff') && staff_can('ict_director', 'ict');
    foreach ($requests as $requestItem) {
        $isAssignedStaff = ! staff_can('chief_ict', 'chief_mis', 'superstaff')
            && (int) ($requestItem['assigned_to_user_id'] ?? 0) === (int) auth()->id();
        $isAssignedHighRiskSupervisor = staff_can('chief_ict', 'chief_mis')
            && (int) ($requestItem['supervisor_user_id'] ?? 0) === (int) auth()->id()
            && strtolower((string) ($requestItem['supervisor_risk_level'] ?? '')) === 'high';
        if (! staff_can('superstaff') && ($isAssignedStaff || $isAssignedHighRiskSupervisor)) {
            $canBulkStatus = true;
            break;
        }
    }
    if ($canBulkStatus) {
        $bulkActions[] = ['value' => 'status', 'label' => 'Change status', 'statuses' => ['verified', 'reset', 'closed', 'rejected'], 'transitions' => $resetStatusTransitions];
    }
    if (staff_can('ict_director')) {
        $bulkActions[] = ['value' => 'archive', 'label' => 'Archive selected'];
    }
    ?>
    <?= view('components/table_toolbar', [
        'tableId' => 'reset-tickets-table',
        'title' => 'Reset requests',
        'count' => count($requests),
        'searchPlaceholder' => 'Search reset tickets',
        'bulkToolbar' => view('components/bulk_request_actions', ['tableId' => 'reset-tickets-table', 'requestType' => 'reset', 'actions' => $bulkActions]),
    ]) ?>
    <div class="table-wrap">
        <table id="reset-tickets-table" class="data-table">
            <thead>
                <tr>
                    <?php if ($bulkActions !== []): ?><th><input type="checkbox" aria-label="Select all password reset requests" data-bulk-select-all></th><?php endif ?>
                    <th>Reference</th>
                    <th>Requester</th>
                    <th>Channel</th>
                    <th>Status</th>
                    <th>Risk Level</th>
                    <th>Assigned To</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody><?php foreach ($requests as $item):
                $hasStaffAssignee = !empty($item['assigned_to_username']);
                $hasSupervisorAssignee = !empty($item['supervisor_username']);
                $isAssignedStaff = ! staff_can('chief_ict', 'chief_mis', 'superstaff')
                    && (int) ($item['assigned_to_user_id'] ?? 0) === (int) auth()->id();
                $isAssignedHighRiskSupervisor = staff_can('chief_ict', 'chief_mis')
                    && (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id()
                    && strtolower((string) ($item['supervisor_risk_level'] ?? '')) === 'high';
                $canChangeStatus = ! staff_can('superstaff')
                    && (staff_can('ict_director', 'ict') || $isAssignedStaff || $isAssignedHighRiskSupervisor);
                $nextStatuses = $resetStatusTransitions[strtolower((string) $item['status'])] ?? [];
            ?><tr data-request-id="<?= esc($item['id']) ?>" data-bulk-current-status="<?= esc(strtolower((string) $item['status'])) ?>" data-bulk-status-authorized="<?= $canChangeStatus ? 'true' : 'false' ?>">
                        <?php if ($bulkActions !== []): ?><td><input type="checkbox" value="<?= esc((string) $item['id']) ?>" aria-label="Select reset request <?= esc($item['ref_no']) ?>" data-bulk-checkbox></td><?php endif ?>
                        <td><?= esc($item['ref_no']) ?></td>
                        <td><?= esc($item['requester_name']) ?><span class="row-detail"><?= esc($item['student_no']) ?></span></td>
                        <td><?= esc($item['channel']) ?></td>
                        <td><span class="chip"><?= esc($item['status']) ?></span></td>
                        <?php $riskLevel = $item['risk_level'] ?? null; ?>
                        <td><span class="risk-chip risk-<?= esc($riskLevel ?? 'unset') ?>"><?= $riskLevel === null ? 'Not set' : ucfirst($riskLevel) . ' Risk' ?></span></td>
                        <td>
                            <?php if ($hasStaffAssignee): ?>
                                <strong>Assigned: <?= esc(staff_account_label($item)) ?></strong>
                                <?php if (!empty($item['assigned_at'])): ?><br><small class="muted"><?= esc(format_manila_datetime($item['assigned_at'])) ?></small><?php endif; ?>
                            <?php endif; ?>
                            <?php if ($hasSupervisorAssignee): ?>
                                <strong><?= $hasStaffAssignee ? 'Supervisor:' : 'Assigned:' ?> <?= esc(staff_account_label($item, 'supervisor_')) ?></strong>
                            <?php endif; ?>
                            <?php if (!$hasStaffAssignee && !$hasSupervisorAssignee): ?>
                                <span class="muted">Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc(format_manila_datetime($item['created_at'] ?? null)) ?></td>
                        <td>
                            <div class="row-actions"><?php if (staff_can('ict_director', 'ict')): ?><button type="button" class="button small outline" data-modal-open="reset-edit-<?= $item['id'] ?>">Edit</button><?php endif ?><?php if ($canChangeStatus): ?><button type="button" class="button small outline" data-modal-open="reset-status-<?= $item['id'] ?>">Status</button><?php endif ?>
                                
                                <?php if (staff_can('ict_director', 'chief_ict', 'chief_mis', 'superstaff')): ?>
                                    <?php 
                                    // Don't show assign button for closed/rejected
                                    $isCompleted = in_array(strtolower($item['status']), ['closed', 'rejected'], true);
                                    ?>
                                    <?php if (!$isCompleted): ?>
                                        <?= view('components/assign_button', [
                                            'requestId' => $item['id'],
                                            'requestNo' => $item['ref_no'],
                                            'requestType' => 'reset',
                                            'isAssigned' => !empty($item['assigned_to_username']) || (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id(),
                                            'isSupervisorAssigned' => ! empty($item['supervisor_user_id']),
                                            'assignmentLabel' => 'Staff',
                                            'riskLevel' => $item['risk_level'] ?? null,
                                        ]) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <?php if (staff_can('ict_director')): ?><form method="post" action="<?= site_url('staff/resets/' . $item['id'] . '/delete') ?>" data-confirm="Move this reset ticket to the Recycle Bin? Its audit history will be retained."><?= csrf_field() ?><button class="button small danger">Delete</button></form><?php endif ?></div>
                        </td>
                    </tr><?php endforeach ?><?php if ($requests === []): ?><tr class="empty-row">
                            <td colspan="<?= $bulkActions !== [] ? '9' : '8' ?>">No password reset requests found.</td>
                    </tr><?php endif ?></tbody>
        </table>
    </div>
</section>
<?php foreach ($requests as $item): ?>
    <?php
    $isAssignedStaff = ! staff_can('chief_ict', 'chief_mis', 'superstaff')
        && (int) ($item['assigned_to_user_id'] ?? 0) === (int) auth()->id();
    $isAssignedHighRiskSupervisor = staff_can('chief_ict', 'chief_mis')
        && (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id()
        && strtolower((string) ($item['supervisor_risk_level'] ?? '')) === 'high';
    $canChangeStatus = ! staff_can('superstaff')
        && (staff_can('ict_director', 'ict') || $isAssignedStaff || $isAssignedHighRiskSupervisor);
    $nextStatuses = $resetStatusTransitions[strtolower((string) $item['status'])] ?? [];
    ?>
    <?php if (staff_can('ict_director', 'ict')): ?>
    <dialog id="reset-edit-<?= $item['id'] ?>" class="modal modal-wide">
        <header class="modal-header">
            <h2>Edit reset ticket</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <form method="post" class="grid" action="<?= site_url('staff/resets/' . $item['id'] . '/edit') ?>"><?= csrf_field() ?><label>Student number<input name="student_no" maxlength="50" value="<?= esc($item['student_no']) ?>" required></label><label>Requester<input name="requester_name" maxlength="160" value="<?= esc($item['requester_name']) ?>" required></label><label>Contact<input name="contact" maxlength="160" value="<?= esc($item['contact']) ?>" required></label><label>Channel<select name="channel" required data-select2><?php foreach (['online' => 'Online', 'walk-in' => 'Walk-in', 'email' => 'Email', 'phone' => 'Phone'] as $value => $label): ?><option value="<?= $value ?>" <?= $item['channel'] === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></label>
                <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Save changes</button></div>
            </form>
        </div>
    </dialog>
    <?php endif; ?>
    <?php if ($canChangeStatus && $nextStatuses !== []): ?>
    <dialog id="reset-status-<?= $item['id'] ?>" class="modal modal-wide">
        <header class="modal-header">
            <h2>Update reset status</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <form method="post" class="grid" action="<?= site_url('staff/resets/' . $item['id'] . '/status') ?>"><?= csrf_field() ?><label class="full">Next status<select name="status" required data-select2>
                        <?php foreach ($nextStatuses as $status): ?><option value="<?= esc($status) ?>"><?= esc(ucfirst($status)) ?></option><?php endforeach; ?>
                    </select></label>
                <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Update status</button></div>
            </form>
        </div>
    </dialog>
    <?php endif; ?>
<?php endforeach ?>
<?= $this->endSection() ?>