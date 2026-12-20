<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$requests = $requests ?? [];
$campuses = $campuses ?? [];
$canCreateRequest = staff_can('ict_director', 'ict', 'id_staff', 'it_officer', 'information_system_analyst', 'technical_staff_ict');
$replacementStatusTransitions = [
    'submitted' => ['verified', 'needs_correction', 'rejected'],
    'needs_correction' => ['verified', 'rejected'],
    'verified' => ['printed'],
    'paid' => ['printed'],
    'printed' => ['released'],
];
?>
<header class="page-heading">
    <div>
        <h1>Lost-ID replacements</h1>
        <p class="muted">Record payments and manage replacement requests.</p>
    </div>
    <?php if (staff_can('ict_director', 'id_staff')): ?><button type="button" class="button" data-modal-open="record-payment">Record payment</button><?php endif ?>
    <?php if ($canCreateRequest): ?><button type="button" class="button" data-modal-open="replacement-create">Add Request</button><?php endif ?>
    <?= view('components/recycle_bin', ['queue' => 'replacements']) ?>
</header>
<?php if ($canCreateRequest): ?>
<dialog id="replacement-create" class="modal modal-wide" data-open-on-error>
    <header class="modal-header">
        <h2>Create lost-ID replacement request</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid" action="<?= site_url('staff/replacements/request') ?>">
            <?= csrf_field() ?>
            <label>Student number<input name="student_no" maxlength="50" value="<?= esc(old('student_no')) ?>" required></label>
            <label>Campus
                <select name="campus_id" required>
                    <option value="">Select campus</option>
                    <?php foreach ($campuses as $campus): ?>
                        <option value="<?= esc((string) $campus['id']) ?>" <?= (string) old('campus_id') === (string) $campus['id'] ? 'selected' : '' ?>><?= esc($campus['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button class="button">Add Request</button>
            </div>
        </form>
    </div>
</dialog>
<?php endif ?>
<?= view('components/filter_bar', [
    'tableId' => 'replacements-table',
    'ariaLabel' => 'Replacement request filters',
    'summary' => 'Matching requests',
    'count' => count($requests),
    'filters' => [['label' => 'Status', 'column' => 3, 'options' => array_merge([['value' => '', 'label' => 'All statuses']], array_map(static fn ($value) => ['value' => $value, 'label' => $value], ['Active', 'Completed', 'Cancelled']))]],
]) ?>
<?php if (staff_can('ict_director', 'id_staff')): ?><dialog id="record-payment" class="modal modal-wide" data-open-on-error>
        <header class="modal-header">
            <h2>Record replacement payment</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <form method="post" class="grid"><?= csrf_field() ?><label class="full">Student number<input name="student_no" maxlength="50" required></label>
                <p class="muted full">The official receipt number will be generated automatically when the payment is recorded.</p>
                <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Record payment</button></div>
            </form>
        </div>
    </dialog><?php endif ?>
<section class="table-workspace">
    <?php
    $bulkActions = [];
    $canBulkStatus = ! staff_can('superstaff') && staff_can('ict_director', 'ict', 'id_staff');
    foreach ($requests as $requestItem) {
        $isChairperson = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson');
        $isAssignedStaff = ! $isChairperson && ! staff_can('superstaff')
            && (int) ($requestItem['assigned_to_user_id'] ?? 0) === (int) auth()->id();
        $isAssignedHighRiskSupervisor = $isChairperson
            && (int) ($requestItem['supervisor_user_id'] ?? 0) === (int) auth()->id()
            && strtolower((string) ($requestItem['supervisor_risk_level'] ?? '')) === 'high';
        if (! staff_can('superstaff') && ($isAssignedStaff || $isAssignedHighRiskSupervisor)) {
            $canBulkStatus = true;
            break;
        }
    }
    if ($canBulkStatus) {
        $bulkStatuses = ['verified', 'needs_correction', 'printed', 'released', 'rejected'];
        $bulkActions[] = ['value' => 'status', 'label' => 'Change status', 'statuses' => $bulkStatuses, 'transitions' => $replacementStatusTransitions, 'fields' => [['name' => 'received_by', 'label' => 'Receiver name', 'status' => 'released']]];
    }
    if (staff_can('ict_director', 'id_staff')) {
        $bulkActions[] = ['value' => 'mark_paid', 'label' => 'Mark selected as paid'];
    }
    if (staff_can('ict_director')) {
        $bulkActions[] = ['value' => 'archive', 'label' => 'Archive selected'];
    }
    ?>
    <?= view('components/table_toolbar', [
        'tableId' => 'replacements-table',
        'title' => 'Replacement requests',
        'count' => count($requests),
        'searchPlaceholder' => 'Search replacement requests',
        'searchFixed' => true,
        'bulkToolbar' => view('components/bulk_request_actions', ['tableId' => 'replacements-table', 'requestType' => 'replacement', 'actions' => $bulkActions]),
    ]) ?>
    <div class="table-wrap">
        <table id="replacements-table" class="data-table">
            <thead>
                <tr>
                    <?php if ($bulkActions !== []): ?><th><input type="checkbox" aria-label="Select all replacement requests" data-bulk-select-all></th><?php endif ?>
                    <th>Reference</th>
                    <th>Student</th>
                    <th>Official receipt</th>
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
                $isChairperson = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson');
                $isAssignedStaff = ! $isChairperson && ! staff_can('superstaff')
                    && (int) ($item['assigned_to_user_id'] ?? 0) === (int) auth()->id();
                $isAssignedHighRiskSupervisor = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson')
                    && (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id()
                    && strtolower((string) ($item['supervisor_risk_level'] ?? '')) === 'high';
                $canChangeStatus = ! staff_can('superstaff')
                    && (staff_can('ict_director', 'ict', 'id_staff') || $isAssignedStaff || $isAssignedHighRiskSupervisor);
                $nextStatuses = $replacementStatusTransitions[strtolower((string) $item['status'])] ?? [];
            ?><tr data-request-id="<?= esc($item['id']) ?>" data-bulk-current-status="<?= esc(strtolower((string) $item['status'])) ?>" data-bulk-status-authorized="<?= $canChangeStatus ? 'true' : 'false' ?>">
                        <?php if ($bulkActions !== []): ?><td><input type="checkbox" value="<?= esc((string) $item['id']) ?>" aria-label="Select replacement request <?= esc($item['reference_no']) ?>" data-bulk-checkbox></td><?php endif ?>
                        <td><?= esc($item['reference_no']) ?></td>
                        <td><?= esc($item['last_name'] . ', ' . $item['first_name']) ?></td>
                        <td><?= esc($item['or_number']) ?></td>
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
                            <div class="row-actions"><?php if ($item['or_number'] !== null && trim((string) $item['or_number']) !== ''): ?><a class="button small outline" href="<?= site_url('staff/replacements/' . $item['id'] . '/receipt') ?>" target="_blank" rel="noopener">Print Official Receipt</a><?php endif ?>
                                <?php if ($canChangeStatus): ?><button type="button" class="button small outline" data-modal-open="replacement-status-<?= esc((string) $item['id']) ?>">Status</button><?php endif ?>
                                
                                <?php if (staff_can('ict_director', 'id_staff') && strtolower($item['status']) !== 'paid' && $item['or_number'] === null): ?>
                                    <button type="button" class="button small primary" data-modal-open="mark-paid-<?= $item['id'] ?>">Mark as Paid</button>
                                <?php endif; ?>
                                
                                <?php if (staff_can('ict_director', 'chief_ict', 'chief_mis', 'superstaff')): ?>
                                    <?php 
                                    // Don't show assign button for completed/cancelled
                                    $isCompleted = in_array(strtolower($item['status']), ['completed', 'cancelled'], true);
                                    ?>
                                    <?php if (!$isCompleted): ?>
                                        <?= view('components/assign_button', [
                                            'requestId' => $item['id'],
                                            'requestNo' => $item['reference_no'],
                                            'requestType' => 'replacement',
                                            'isAssigned' => !empty($item['assigned_to_username']) || (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id(),
                                            'isSupervisorAssigned' => ! empty($item['supervisor_user_id']),
                                            'assignmentLabel' => 'Staff',
                                            'riskLevel' => $item['risk_level'] ?? null,
                                        ]) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <?php if (staff_can('ict_director')): ?><form method="post" action="<?= site_url('staff/replacements/' . $item['id'] . '/delete') ?>" data-confirm="Move this replacement request to the Recycle Bin? Its audit history will be retained."><?= csrf_field() ?><button class="button small danger">Delete</button></form><?php endif ?></div>
                        </td>
                    </tr><?php endforeach ?><?php if ($requests === []): ?><tr class="empty-row">
                            <td colspan="<?= $bulkActions !== [] ? '9' : '8' ?>">No replacement requests found.</td>
                    </tr><?php endif ?></tbody>
        </table>
    </div>
</section>

<?php foreach ($requests as $item): ?>
    <?php
    $isChairperson = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson');
    $isAssignedStaff = ! $isChairperson && ! staff_can('superstaff')
        && (int) ($item['assigned_to_user_id'] ?? 0) === (int) auth()->id();
    $isAssignedHighRiskSupervisor = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson')
        && (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id()
        && strtolower((string) ($item['supervisor_risk_level'] ?? '')) === 'high';
    $canChangeStatus = ! staff_can('superstaff')
        && (staff_can('ict_director', 'ict', 'id_staff') || $isAssignedStaff || $isAssignedHighRiskSupervisor);
    $nextStatuses = $replacementStatusTransitions[strtolower((string) $item['status'])] ?? [];
    ?>
    <?php if ($canChangeStatus && $nextStatuses !== []): ?>
        <dialog id="replacement-status-<?= esc((string) $item['id']) ?>" class="modal modal-wide">
            <header class="modal-header">
                <h2>Update replacement status</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
            </header>
            <div class="modal-body">
                <form method="post" class="grid" action="<?= site_url('staff/ids/' . $item['id'] . '/status') ?>"><?= csrf_field() ?>
                    <label class="full">Next status<select name="status" required data-select2 data-placeholder="Select status..." data-allow-clear="false"><?php foreach ($nextStatuses as $status): ?><option value="<?= esc($status) ?>"><?= esc(ucwords(str_replace('_', ' ', $status))) ?></option><?php endforeach ?></select></label>
                    <label class="full">Receiver name <span class="muted">Required only when releasing</span><input name="received_by" maxlength="160" placeholder="Name of receiver"></label>
                    <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Update request</button></div>
                </form>
            </div>
        </dialog>
    <?php endif; ?>
    <?php if (staff_can('ict_director', 'id_staff') && strtolower($item['status']) !== 'paid' && $item['or_number'] === null): ?>
        <dialog id="mark-paid-<?= $item['id'] ?>" class="modal" data-open-on-error>
            <header class="modal-header">
                <h2>Mark Replacement as Paid</h2>
                <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
            </header>
            <div class="modal-body">
                <form method="post" action="<?= site_url('staff/replacements/' . $item['id'] . '/mark-paid') ?>" class="grid">
                    <?= csrf_field() ?>
                    
                    <div class="full">
                        <p><strong>Student:</strong> <?= esc($item['last_name'] . ', ' . $item['first_name']) ?></p>
                        <p><strong>Student No:</strong> <?= esc($item['student_no']) ?></p>
                        <p><strong>Reference:</strong> <?= esc($item['reference_no']) ?></p>
                    </div>
                    
                    <p class="muted full">
                        Marking this replacement as paid will automatically generate an official receipt number 
                        and update the status to "Paid". The replacement will then be queued for processing.
                    </p>
                    
                    <div class="modal-footer full">
                        <button type="button" class="button secondary" data-modal-close>Cancel</button>
                        <button class="button primary">Confirm Payment</button>
                    </div>
                </form>
            </div>
        </dialog>
    <?php endif; ?>
<?php endforeach; ?>

<?= $this->endSection() ?>