<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$requests = $requests ?? [];
$canCreateRequest = staff_can('ict_director', 'ict', 'id_staff', 'it_officer', 'information_system_analyst', 'technical_staff_ict', 'staff');
$statusTransitions = [
    'submitted' => ['received', 'completed', 'rejected'],
    'assigned' => ['received', 'completed', 'rejected'],
    'received' => ['completed', 'rejected'],
    'diagnosed' => ['completed', 'rejected'],
    'assessed' => ['completed', 'rejected'],
];
?>
<header class="page-heading">
    <div>
        <h1>Institutional accounts</h1>
        <p class="muted">Institutional email repair requests submitted through the public request form.</p>
    </div>
    <?php if ($canCreateRequest): ?>
        <button type="button" class="button" data-modal-open="institutional-email-create">Add Request</button>
    <?php endif; ?>
    <?= view('components/recycle_bin', ['queue' => 'accounts']) ?>
</header>

<?= view('components/filter_bar', [
    'tableId' => 'institutional-email-requests-table',
    'ariaLabel' => 'Institutional email request filters',
    'summary' => 'Matching requests',
    'count' => count($requests),
    'filters' => [
        ['label' => 'Status', 'column' => 9, 'options' => array_merge(
            [['value' => '', 'label' => 'All statuses']],
            array_map(static fn ($value) => ['value' => $value, 'label' => ucfirst($value)], [
                'submitted', 'assigned', 'received', 'completed', 'rejected',
            ])
        )],
    ],
]) ?>

<section class="table-workspace">
    <?php
    $bulkActions = [];
    $canBulkStatus = false;
    foreach ($requests as $requestItem) {
        $isAssignedStaff = (int) ($requestItem['assigned_to_user_id'] ?? 0) === (int) auth()->id();
        $isAssignedHighRiskSupervisor = (int) ($requestItem['supervisor_user_id'] ?? 0) === (int) auth()->id()
            && strtolower((string) ($requestItem['supervisor_risk_level'] ?? '')) === 'high';
        if (! staff_can('superstaff') && ($isAssignedStaff || $isAssignedHighRiskSupervisor)) {
            $canBulkStatus = true;
            break;
        }
    }
    if ($canBulkStatus) {
        $bulkActions[] = [
            'value' => 'status',
            'label' => 'Change status',
            'statuses' => ['received', 'completed', 'rejected'],
            'transitions' => $statusTransitions,
            'fields' => [['name' => 'reason', 'label' => 'Rejection reason', 'status' => 'rejected', 'maxlength' => 2000]],
        ];
    }
    if (staff_can('ict_director')) {
        $bulkActions[] = ['value' => 'archive', 'label' => 'Archive selected'];
    }
    ?>
    <?= view('components/table_toolbar', [
        'tableId' => 'institutional-email-requests-table',
        'title' => 'Institutional email repair requests',
        'count' => count($requests),
        'searchPlaceholder' => 'Search email, requester, reference...',
        'searchFixed' => true,
        'bulkToolbar' => view('components/bulk_request_actions', ['tableId' => 'institutional-email-requests-table', 'requestType' => 'institutional_email_request', 'actions' => $bulkActions]),
    ]) ?>
    <div class="table-wrap">
        <table id="institutional-email-requests-table" class="data-table">
            <thead>
                <tr>
                    <?php if ($bulkActions !== []): ?><th><input type="checkbox" aria-label="Select all institutional email requests" data-bulk-select-all></th><?php endif ?>
                    <th>Reference</th>
                    <th>Institutional email</th>
                    <th>Requester</th>
                    <th>Office / Unit</th>
                    <th>Problem</th>
                    <th>Risk Level</th>
                    <th>Priority</th>
                    <th>Date</th>
                    <th>Assigned To</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $request):
                    $hasStaffAssignment = ! empty($request['assigned_to_username']);
                    $hasSupervisorAssignment = ! empty($request['supervisor_username']);
                    $isAssignedStaff = (int) ($request['assigned_to_user_id'] ?? 0) === (int) auth()->id();
                    $isAssignedHighRiskSupervisor = (int) ($request['supervisor_user_id'] ?? 0) === (int) auth()->id()
                        && strtolower((string) ($request['supervisor_risk_level'] ?? '')) === 'high';
                    $riskLevel = $request['risk_level'] ?? null;
                    $riskLabel = $riskLevel === 'high' ? 'High Risk' : ($riskLevel === 'low' ? 'Low Risk' : 'Not set');
                    $nextStatuses = $statusTransitions[strtolower((string) $request['status'])] ?? [];
                    $canUpdateStatus = ! staff_can('superstaff')
                        && ($isAssignedStaff || $isAssignedHighRiskSupervisor)
                        && $nextStatuses !== [];
                ?>
                    <tr data-request-id="<?= esc($request['id']) ?>" data-bulk-current-status="<?= esc(strtolower((string) $request['status'])) ?>" data-bulk-status-authorized="<?= $canUpdateStatus ? 'true' : 'false' ?>">
                        <?php if ($bulkActions !== []): ?><td><input type="checkbox" value="<?= esc((string) $request['id']) ?>" aria-label="Select institutional email request <?= esc($request['request_no']) ?>" data-bulk-checkbox></td><?php endif ?>
                        <td><?= esc($request['request_no']) ?></td>
                        <td><?= esc($request['institutional_email']) ?></td>
                        <td>
                            <?= esc($request['client_name']) ?>
                            <span class="row-detail"><?= esc($request['contact_number']) ?></span>
                        </td>
                        <td><?= esc($request['office']) ?></td>
                        <td>
                            <button type="button" class="button small outline" data-modal-open="institutional-issue-<?= esc((string) $request['id']) ?>">View issue</button>
                        </td>
                        <td><span class="risk-chip risk-<?= esc($riskLevel ?? 'unset') ?>"><?= esc($riskLabel) ?></span></td>
                        <td><?= !empty($request['is_priority']) ? '<span style="color: #dc2626; font-weight: 600;">YES</span>' : '<span class="muted">No</span>' ?></td>
                        <td><?= esc(format_manila_datetime($request['created_at'])) ?></td>
                        <td>
                            <?php if ($hasStaffAssignment): ?>
                                <strong>Staff: <?= esc(staff_account_label($request)) ?></strong>
                                <?php if (! empty($request['assigned_at'])): ?><span class="row-detail"><?= esc(format_manila_datetime($request['assigned_at'])) ?></span><?php endif; ?>
                            <?php endif; ?>
                            <?php if ($hasSupervisorAssignment): ?>
                                <strong><?= $hasStaffAssignment ? 'Supervisor: ' : 'Assigned: ' ?><?= esc(staff_account_label($request, 'supervisor_')) ?></strong>
                            <?php endif; ?>
                            <?php if (! $hasStaffAssignment && ! $hasSupervisorAssignment): ?>
                                <span class="muted">Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="chip chip-<?= esc(strtolower($request['status'])) ?>"><?= esc(ucfirst($request['status'])) ?></span></td>
                        <td>
                            <div class="row-actions">
                                <?php if (staff_can('ict_director', 'ict')): ?>
                                    <button type="button" class="button small outline" data-modal-open="institutional-email-edit-<?= esc((string) $request['id']) ?>">Edit</button>
                                <?php endif; ?>
                                <?php if ($canUpdateStatus): ?>
                                    <button type="button" class="button small outline" data-modal-open="institutional-email-status-<?= esc((string) $request['id']) ?>">Status</button>
                                <?php endif; ?>
                                <?php if (
                                    staff_can('chief_ict', 'chief_mis', 'superstaff')
                                    && (! $hasStaffAssignment || staff_can('superstaff'))
                                    && ! in_array(strtolower((string) $request['status']), ['completed', 'rejected', 'cancelled'], true)
                                ): ?>
                                    <?= view('components/assign_button', [
                                        'requestId' => $request['id'],
                                        'requestNo' => $request['request_no'],
                                        'requestType' => 'institutional_email_request',
                                        'isAssigned' => $hasStaffAssignment
                                            || (int) ($request['supervisor_user_id'] ?? 0) === (int) auth()->id(),
                                        'isSupervisorAssigned' => ! empty($request['supervisor_user_id']),
                                        'assignmentLabel' => 'Staff',
                                        'riskLevel' => $request['risk_level'] ?? null,
                                    ]) ?>
                                <?php endif; ?>
                                <?php if (staff_can('ict_director')): ?>
                                    <form method="post" action="<?= site_url('staff/accounts/institutional-email/' . $request['id'] . '/delete') ?>" data-confirm="Move this institutional email request to the Recycle Bin? Its task history will be retained.">
                                        <?= csrf_field() ?>
                                        <button class="button small danger">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if ($requests === []): ?>
                    <tr class="empty-row">
                        <td colspan="<?= $bulkActions !== [] ? '12' : '11' ?>"><?= staff_can('chief_ict', 'chief_mis')
                            ? 'No assigned or unassigned Low Risk email repair requests found.'
                            : 'No institutional email repair requests are assigned to you.' ?></td>
                    </tr>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</section>
<?php foreach ($requests as $request): ?>
    <?php
    $nextStatuses = $statusTransitions[strtolower((string) $request['status'])] ?? [];
    $isAssignedStaff = (int) ($request['assigned_to_user_id'] ?? 0) === (int) auth()->id();
    $isAssignedHighRiskSupervisor = (int) ($request['supervisor_user_id'] ?? 0) === (int) auth()->id()
        && strtolower((string) ($request['supervisor_risk_level'] ?? '')) === 'high';
    ?>
    <dialog id="institutional-issue-<?= esc((string) $request['id']) ?>" class="modal">
        <header class="modal-header">
            <div>
                <h2>Issue details</h2>
                <p class="muted"><?= esc($request['request_no']) ?></p>
            </div>
            <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <p><strong>Institutional email:</strong> <?= esc($request['institutional_email']) ?></p>
            <p><strong>Requester:</strong> <?= esc($request['client_name']) ?> (<?= esc($request['contact_number']) ?>)</p>
            <p><strong>Office / Unit:</strong> <?= esc($request['office']) ?></p>
            <?php if (! empty($request['schedule'])): ?><p><strong>Preferred schedule:</strong> <?= esc($request['schedule']) ?></p><?php endif; ?>
            <p><?= nl2br(esc($request['service_description'])) ?></p>
            <div class="modal-footer">
                <button type="button" class="button secondary" data-modal-close>Close</button>
            </div>
        </div>
    </dialog>

    <?php if (staff_can('ict_director', 'ict')): ?>
        <dialog id="institutional-email-edit-<?= esc((string) $request['id']) ?>" class="modal modal-wide">
            <header class="modal-header">
                <h2>Edit institutional email request</h2>
                <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
            </header>
            <div class="modal-body">
                <form method="post" class="grid" action="<?= site_url('staff/accounts/institutional-email/' . $request['id'] . '/edit') ?>">
                    <?= csrf_field() ?>
                    <label>Requester name<input name="client_name" maxlength="160" value="<?= esc($request['client_name']) ?>" required></label>
                    <label>Contact number<input name="contact_number" type="tel" maxlength="30" value="<?= esc($request['contact_number']) ?>" required></label>
                    <label>Institutional email<input type="email" name="institutional_email" maxlength="190" value="<?= esc($request['institutional_email']) ?>" required></label>
                    <label>Office / Unit<input name="office" maxlength="160" value="<?= esc($request['office']) ?>" required></label>
                    <label class="full">Preferred schedule<input name="schedule" maxlength="255" value="<?= esc($request['schedule'] ?? '') ?>"></label>
                    <label class="full">Issue description<textarea name="service_description" rows="4" maxlength="2000" required><?= esc($request['service_description']) ?></textarea></label>
                    <label class="full"><input type="hidden" name="is_priority" value="0"><input type="checkbox" name="is_priority" value="1" <?= ! empty($request['is_priority']) ? 'checked' : '' ?>> Priority request</label>
                    <div class="modal-footer full">
                        <button type="button" class="button secondary" data-modal-close>Cancel</button>
                        <button class="button">Save changes</button>
                    </div>
                </form>
            </div>
        </dialog>
    <?php endif; ?>

    <?php if (! staff_can('superstaff') && ($isAssignedStaff || $isAssignedHighRiskSupervisor) && $nextStatuses !== []): ?>
        <dialog id="institutional-email-status-<?= esc((string) $request['id']) ?>" class="modal modal-wide">
            <header class="modal-header">
                <h2>Update request status</h2>
                <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
            </header>
            <div class="modal-body">
                <form method="post" class="grid" action="<?= site_url('staff/accounts/institutional-email/' . $request['id'] . '/status') ?>">
                    <?= csrf_field() ?>
                    <label class="full">Next status
                        <select name="status" required data-institutional-status>
                            <?php foreach ($nextStatuses as $status): ?>
                                <option value="<?= esc($status) ?>"><?= esc(ucfirst($status)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="full" data-rejection-reason hidden>Rejection reason
                        <textarea name="reason" rows="3" maxlength="2000"></textarea>
                    </label>
                    <div class="modal-footer full">
                        <button type="button" class="button secondary" data-modal-close>Cancel</button>
                        <button class="button">Update status</button>
                    </div>
                </form>
            </div>
        </dialog>
    <?php endif; ?>

<?php endforeach ?>
<?php if ($canCreateRequest): ?>
    <dialog id="institutional-email-create" class="modal modal-wide" data-open-on-error>
        <header class="modal-header">
            <h2>Create institutional email request</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <form method="post" class="grid" action="<?= site_url('staff/accounts/institutional-email') ?>">
                <?= csrf_field() ?>
                <label>Requester name<input name="client_name" maxlength="160" value="<?= esc(old('client_name')) ?>" required></label>
                <label>Contact number<input name="contact_number" type="tel" maxlength="30" value="<?= esc(old('contact_number')) ?>" required></label>
                <label>Institutional email<input type="email" name="institutional_email" maxlength="190" value="<?= esc(old('institutional_email')) ?>" required></label>
                <label>Office / Unit<input name="office" maxlength="160" value="<?= esc(old('office')) ?>" required></label>
                <label class="full">Preferred schedule<input name="schedule" maxlength="255" value="<?= esc(old('schedule')) ?>"></label>
                <label class="full">Issue description<textarea name="service_description" rows="4" maxlength="2000" required><?= esc(old('service_description')) ?></textarea></label>
                <label class="checkbox-label full"><input type="hidden" name="is_priority" value="0"><input type="checkbox" name="is_priority" value="1" <?= old('is_priority') ? 'checked' : '' ?>>Priority request</label>
                <div class="modal-footer full">
                    <button type="button" class="button secondary" data-modal-close>Cancel</button>
                    <button class="button">Add Request</button>
                </div>
            </form>
        </div>
    </dialog>
<?php endif; ?>
<script <?= csp_script_nonce() ?>>
document.querySelectorAll('[data-institutional-status]').forEach((select) => {
    const reasonField = select.form.querySelector('[data-rejection-reason]');
    const reasonInput = reasonField.querySelector('textarea');
    const updateReasonField = () => {
        const rejected = select.value === 'rejected';
        reasonField.hidden = !rejected;
        reasonInput.required = rejected;
    };
    select.addEventListener('change', updateReasonField);
    updateReasonField();
});
</script>
<?= $this->endSection() ?>
