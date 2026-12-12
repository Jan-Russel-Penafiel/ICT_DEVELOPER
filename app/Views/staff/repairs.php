<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$requests = $requests ?? [];
$offices = $offices ?? [];
$repairStatusTransitions = [
    'submitted' => ['received', 'rejected'],
    'received' => ['rejected'],
    'diagnosed' => ['rejected'],
    'assessed' => ['rejected'],
    'completed' => ['rejected'],
];
?>
<header class="page-heading">
    <div>
        <h1>ICT Service Requests</h1>
        <p class="muted">Process service requests through diagnosis, assessment, and completion.</p>
    </div>
</header>
<?= view('components/filter_bar', [
    'tableId' => 'repair-requests-table',
    'ariaLabel' => 'Service requests filters',
    'summary' => 'Matching requests',
    'count' => count($requests),
    'filters' => [
        ['label' => 'Status', 'column' => 3, 'options' => array_merge(
            [['value' => '', 'label' => 'All statuses']], 
            array_map(static fn ($value) => ['value' => $value, 'label' => ucfirst($value)], 
                ['submitted', 'received', 'diagnosed', 'assessed', 'completed', 'rejected']
            )
        )],
        ['label' => 'Office', 'column' => 2, 'options' => array_merge(
            [['value' => '', 'label' => 'All offices']], 
            array_map(static fn ($item) => ['value' => $item['office'], 'label' => $item['office']], $offices)
        )],
    ],
]) ?>
<section class="table-workspace">
    <?php
    $bulkActions = [];
    $canBulkStatus = ! staff_can('superstaff') && staff_can('ict_director', 'ict');
    foreach ($requests as $requestItem) {
        $isChairperson = staff_can('chief_ict', 'chief_mis');
        $isAssignedStaff = ! staff_can('superstaff')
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
        $bulkActions[] = [
            'value' => 'status',
            'label' => 'Change status',
            'statuses' => ['received', 'rejected'],
            'transitions' => $repairStatusTransitions,
            'fields' => [['name' => 'reason', 'label' => 'Rejection reason', 'status' => 'rejected', 'maxlength' => 2000]],
        ];
    }
    if (staff_can('ict_director')) {
        $bulkActions[] = ['value' => 'archive', 'label' => 'Archive selected'];
    }
    ?>
    <?= view('components/table_toolbar', [
        'tableId' => 'repair-requests-table',
        'title' => 'Service requests',
        'count' => count($requests),
        'searchPlaceholder' => 'Search requests',
        'bulkToolbar' => view('components/bulk_request_actions', ['tableId' => 'repair-requests-table', 'requestType' => 'repair', 'actions' => $bulkActions]),
    ]) ?>
    <div class="table-wrap">
        <table id="repair-requests-table" class="data-table">
            <thead>
                <tr>
                    <?php if ($bulkActions !== []): ?><th><input type="checkbox" aria-label="Select all service requests" data-bulk-select-all></th><?php endif ?>
                    <th>Reference</th>
                    <th>Client</th>
                    <th>Office</th>
                    <th>Status</th>
                    <th>Risk Level</th>
                    <th>Priority</th>
                    <th>Assigned To</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($requests as $item): 
                $serviceTypes = [];
                if (!empty($item['service_type_network'])) $serviceTypes[] = 'Network';
                if (!empty($item['service_type_hardware'])) $serviceTypes[] = 'Hardware';
                if (!empty($item['service_type_software'])) $serviceTypes[] = 'Software';
                if (!empty($item['service_type_it_assistance'])) $serviceTypes[] = 'IT Assistance';
                if (!empty($item['service_type_others'])) $serviceTypes[] = 'Others';
                $riskLevel = $item['risk_level'] ?? null;
                $hasStaffAssignee = !empty($item['assigned_to_username']);
                $hasSupervisorAssignee = !empty($item['supervisor_username']);
                $isChairperson = staff_can('chief_ict', 'chief_mis');
                $isAssignedStaffMember = (int) ($item['assigned_to_user_id'] ?? 0) === (int) auth()->id();
                $isAssignedHighRiskSupervisor = $isChairperson
                    && (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id()
                    && strtolower((string) ($item['supervisor_risk_level'] ?? '')) === 'high';
                $canUpdateWorkflow = ! staff_can('superstaff')
                    && ($isAssignedStaffMember || $isAssignedHighRiskSupervisor);
                $canBulkUpdateStatus = ! staff_can('superstaff')
                    && (staff_can('ict_director', 'ict') || $canUpdateWorkflow);
            ?>
                <tr data-request-id="<?= esc($item['id']) ?>" data-bulk-current-status="<?= esc(strtolower((string) $item['status'])) ?>" data-bulk-status-authorized="<?= $canBulkUpdateStatus ? 'true' : 'false' ?>">
                    <?php if ($bulkActions !== []): ?><td><input type="checkbox" value="<?= esc((string) $item['id']) ?>" aria-label="Select service request <?= esc($item['request_no']) ?>" data-bulk-checkbox></td><?php endif ?>
                    <td>
                        <?= esc($item['request_no']) ?>
                        <span class="row-detail">
                            <?= implode(', ', $serviceTypes) ?>
                        </span>
                    </td>
                    <td>
                        <?= esc($item['client_name']) ?>
                        <span class="row-detail"><?= esc($item['contact_number']) ?></span>
                    </td>
                    <td><?= esc($item['office']) ?></td>
                    <td><span class="chip"><?= esc($item['status']) ?></span></td>
                    <td><span class="risk-chip risk-<?= esc($riskLevel ?? 'unset') ?>"><?= $riskLevel === null ? 'Not set' : ucfirst($riskLevel) . ' Risk' ?></span></td>
                    <td><?= !empty($item['is_priority']) ? '<span style="color: #dc2626; font-weight: 600;">YES</span>' : '<span class="muted">No</span>' ?></td>
                    <td>
                        <?php if ($hasStaffAssignee): ?>
                            <strong>Assigned:</strong> <?= esc(staff_account_label($item)) ?>
                            <?php if (!empty($item['assigned_at'])): ?><br><small class="muted"><?= esc(format_manila_datetime($item['assigned_at'])) ?></small><?php endif; ?>
                        <?php endif; ?>
                        <?php if ($hasSupervisorAssignee): ?>
                            <strong><?= $hasStaffAssignee ? 'Supervisor:' : 'Assigned:' ?></strong> <?= esc(staff_account_label($item, 'supervisor_')) ?>
                        <?php endif; ?>
                        <?php if (!$hasStaffAssignee && !$hasSupervisorAssignee): ?>
                            <span class="muted">Unassigned</span>
                        <?php endif; ?>
                    </td>
                    <td><?= esc(format_manila_datetime($item['created_at'] ?? null)) ?></td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="button small outline" data-modal-open="repair-view-<?= $item['id'] ?>">View</button>
                            
                            <?php if (! staff_can('superstaff') && $item['status'] === 'submitted' && (! $isChairperson || $canUpdateWorkflow)): ?>
                                <form method="post" action="<?= site_url('staff/repairs/' . $item['id'] . '/receive') ?>" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <button class="button small">Receive</button>
                                </form>
                            <?php endif; ?>
                            
                            <?php 
                            // Show assign/reassign button if not completed/rejected and authorized
                            $canAssign = in_array(strtolower($item['status']), ['submitted', 'received', 'diagnosed', 'assessed', 'assigned'], true) 
                                && staff_can('ict_director', 'chief_ict', 'chief_mis', 'superstaff');
                            ?>
                            <?php if ($canAssign): ?>
                                <?= view('components/assign_button', [
                                    'requestId' => $item['id'],
                                    'requestNo' => $item['request_no'],
                                    'requestType' => 'repair',
                                    'isAssigned' => !empty($item['assigned_to_username']) || (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id(),
                                    'isSupervisorAssigned' => ! empty($item['supervisor_user_id']),
                                    'assignmentLabel' => 'Staff',
                                    'riskLevel' => $item['risk_level'] ?? null,
                                ]) ?>
                            <?php endif; ?>
                            
                            <?php if ($canUpdateWorkflow && in_array(strtolower($item['status']), ['received', 'diagnosed', 'assigned'], true)): ?>
                                <button type="button" class="button small" data-modal-open="repair-diagnosis-<?= $item['id'] ?>">Diagnosis</button>
                            <?php endif; ?>
                            
                            <?php if ($canUpdateWorkflow && in_array($item['status'], ['diagnosed', 'assessed'], true)): ?>
                                <button type="button" class="button small" data-modal-open="repair-assessment-<?= $item['id'] ?>">Assessment</button>
                            <?php endif; ?>
                            
                            <?php if ($canUpdateWorkflow && $item['status'] === 'assessed'): ?>
                                <button type="button" class="button small" data-modal-open="repair-conforme-<?= $item['id'] ?>">Conforme</button>
                            <?php endif; ?>
                            
                            <a href="<?= site_url('repair-request/' . $item['request_no'] . '/print') ?>" target="_blank" rel="noopener" class="button small outline">Print</a>
                            
                            <?php if (staff_can('ict_director')): ?>
                                <button type="button" class="button small outline" data-modal-open="repair-edit-<?= $item['id'] ?>">Edit</button>
                                <form method="post" action="<?= site_url('staff/repairs/' . $item['id'] . '/delete') ?>" data-confirm="Archive this service request? Its audit history will be retained." style="display: inline;">
                                    <?= csrf_field() ?>
                                    <button class="button small danger">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($requests === []): ?>
                <tr class="empty-row">
                    <td colspan="<?= $bulkActions !== [] ? '10' : '9' ?>">No service requests found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php foreach ($requests as $item): ?>
<!-- View Modal -->
<dialog id="repair-view-<?= $item['id'] ?>" class="modal modal-large repair-details-modal">
    <header class="modal-header">
        <h2>Service Request Details</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <div class="detail-grid">
            <div class="detail-section">
                <h3>Request Information</h3>
                <dl>
                    <dt>Reference No:</dt>
                    <dd><?= esc($item['request_no']) ?></dd>
                    <dt>Status:</dt>
                    <dd><span class="chip"><?= esc($item['status']) ?></span></dd>
                    <dt>Date Submitted:</dt>
                    <dd><?= date('F j, Y g:i A', strtotime($item['created_at'])) ?></dd>
                    <?php if (!empty($item['is_priority'])): ?>
                    <dt>Priority:</dt>
                    <dd><span style="color: #dc2626; font-weight: 600;">YES</span></dd>
                    <?php endif; ?>
                    <?php if (!empty($item['schedule'])): ?>
                    <dt>Preferred Schedule:</dt>
                    <dd><?= esc($item['schedule']) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
            
            <div class="detail-section">
                <h3>Client Information</h3>
                <dl>
                    <dt>Client Name:</dt>
                    <dd><?= esc($item['client_name']) ?></dd>
                    <dt>Office:</dt>
                    <dd><?= esc($item['office']) ?></dd>
                    <dt>Contact:</dt>
                    <dd><?= esc($item['contact_number']) ?></dd>
                </dl>
            </div>
            
            <div class="detail-section full">
                <h3>Service Type</h3>
                <ul class="service-type-list">
                    <?php if (!empty($item['service_type_network'])): ?><li>Network</li><?php endif; ?>
                    <?php if (!empty($item['service_type_hardware'])): ?><li>Hardware</li><?php endif; ?>
                    <?php if (!empty($item['service_type_software'])): ?><li>Software</li><?php endif; ?>
                    <?php if (!empty($item['service_type_it_assistance'])): ?><li>IT Assistance</li><?php endif; ?>
                    <?php if (!empty($item['service_type_others'])): ?>
                        <li>Others<?= !empty($item['service_type_others_specify']) ? ': ' . esc($item['service_type_others_specify']) : '' ?></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="detail-section full">
                <h3>Service Description</h3>
                <p><?= nl2br(esc($item['service_description'])) ?></p>
            </div>
            
            <?php if (!empty($item['received_at'])): ?>
            <div class="detail-section full">
                <h3>Processing Information</h3>
                <dl>
                    <dt>Received By:</dt>
                    <dd><?= esc(! empty($item['received_by_username']) ? staff_account_label($item, 'received_by_') : 'Technical Staff') ?> on <?= date('F j, Y g:i A', strtotime($item['received_at'])) ?></dd>
                </dl>
            </div>
            <?php endif; ?>
            
            <?php if (isset($item['can_be_repaired'])): ?>
            <div class="detail-section full">
                <h3>Diagnosis</h3>
                <dl>
                    <dt>Can be repaired/installed:</dt>
                    <dd><strong><?= $item['can_be_repaired'] ? 'YES' : 'NO' ?></strong></dd>
                    <?php if (!$item['can_be_repaired']): ?>
                        <?php if (!empty($item['diagnosis_parts_replacement'])): ?>
                        <dt></dt>
                        <dd>☑ Parts needs replacement</dd>
                        <?php endif; ?>
                        <?php if (!empty($item['diagnosis_cost_exceeds_30_percent'])): ?>
                        <dt></dt>
                        <dd>☑ Repair cost exceeds 30% of acquisition cost</dd>
                        <?php endif; ?>
                        <?php if (!empty($item['diagnosis_incompatible_software'])): ?>
                        <dt></dt>
                        <dd>☑ Incompatible Software Requirement</dd>
                        <?php endif; ?>
                        <?php if (!empty($item['acquisition_cost'])): ?>
                        <dt>Acquisition Cost:</dt>
                        <dd>₱<?= number_format($item['acquisition_cost'], 2) ?></dd>
                        <?php endif; ?>
                    <?php endif; ?>
                </dl>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($item['assessment'])): ?>
            <div class="detail-section full">
                <h3>Assessment</h3>
                <p><?= nl2br(esc($item['assessment'])) ?></p>
                <dl>
                    <?php if (!empty($item['assessment_date'])): ?>
                    <dt>Date:</dt>
                    <dd><?= date('F j, Y', strtotime($item['assessment_date'])) ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($item['assessed_by_name'])): ?>
                    <dt>Assessed By:</dt>
                    <dd><?= esc(staff_account_label($item, 'assessed_by_')) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($item['conforme_client_name'])): ?>
            <div class="detail-section full">
                <h3>Client Acknowledgment (Conforme)</h3>
                <dl>
                    <dt>Client Name:</dt>
                    <dd><?= esc($item['conforme_client_name']) ?></dd>
                    <dt>Date:</dt>
                    <dd><?= date('F j, Y g:i A', strtotime($item['conforme_date'])) ?></dd>
                </dl>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button type="button" class="button secondary" data-modal-close>Close</button>
        </div>
    </div>
</dialog>

<!-- Diagnosis Modal -->
<dialog id="repair-diagnosis-<?= $item['id'] ?>" class="modal modal-wide">
    <header class="modal-header">
        <h2>Diagnosis — <?= esc($item['request_no']) ?></h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid" action="<?= site_url('staff/repairs/' . $item['id'] . '/diagnosis') ?>">
            <?= csrf_field() ?>
            
            <label class="full">Can be repaired/installed?
                <select name="can_be_repaired" required data-select2>
                    <option value="">-- Select --</option>
                    <option value="1" <?= isset($item['can_be_repaired']) && $item['can_be_repaired'] == 1 ? 'selected' : '' ?>>YES</option>
                    <option value="0" <?= isset($item['can_be_repaired']) && $item['can_be_repaired'] == 0 ? 'selected' : '' ?>>NO</option>
                </select>
            </label>
            
            <div class="full">
                <label style="display: block; margin-bottom: 0.5rem;">If NO, select applicable reasons:</label>
                <label class="checkbox-label">
                    <input type="checkbox" name="diagnosis_parts_replacement" value="1" <?= !empty($item['diagnosis_parts_replacement']) ? 'checked' : '' ?>>
                    Parts needs replacement
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="diagnosis_cost_exceeds_30_percent" value="1" <?= !empty($item['diagnosis_cost_exceeds_30_percent']) ? 'checked' : '' ?>>
                    Repair cost exceeds 30% of acquisition cost
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="diagnosis_incompatible_software" value="1" <?= !empty($item['diagnosis_incompatible_software']) ? 'checked' : '' ?>>
                    Incompatible Software Requirement
                </label>
            </div>
            
            <label class="full">Acquisition Cost (Optional)
                <input type="number" name="acquisition_cost" step="0.01" value="<?= esc($item['acquisition_cost'] ?? '') ?>" placeholder="0.00">
            </label>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button class="button">Save Diagnosis</button>
            </div>
        </form>
    </div>
</dialog>

<!-- Assessment Modal -->
<dialog id="repair-assessment-<?= $item['id'] ?>" class="modal modal-wide">
    <header class="modal-header">
        <h2>Assessment — <?= esc($item['request_no']) ?></h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid" action="<?= site_url('staff/repairs/' . $item['id'] . '/assessment') ?>">
            <?= csrf_field() ?>
            
            <label class="full">Assessment
                <textarea name="assessment" rows="6" required><?= esc($item['assessment'] ?? '') ?></textarea>
            </label>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button class="button">Save Assessment</button>
            </div>
        </form>
    </div>
</dialog>

<!-- Conforme Modal -->
<dialog id="repair-conforme-<?= $item['id'] ?>" class="modal modal-wide">
    <header class="modal-header">
        <h2>Client Acknowledgment — <?= esc($item['request_no']) ?></h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid" action="<?= site_url('staff/repairs/' . $item['id'] . '/conforme') ?>">
            <?= csrf_field() ?>
            
            <label class="full">Client Name & Signature
                <input name="conforme_client_name" value="<?= esc($item['conforme_client_name'] ?? $item['client_name']) ?>" required>
            </label>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button class="button">Complete Request</button>
            </div>
        </form>
    </div>
</dialog>

<?php if (staff_can('ict_director')): ?>
<!-- Edit Modal -->
<dialog id="repair-edit-<?= $item['id'] ?>" class="modal modal-wide">
    <header class="modal-header">
        <h2>Edit service request</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid" action="<?= site_url('staff/repairs/' . $item['id'] . '/edit') ?>">
            <?= csrf_field() ?>
            
            <label>Office
                <input name="office" value="<?= esc($item['office']) ?>" required>
            </label>
            <label>Client Name
                <input name="client_name" value="<?= esc($item['client_name']) ?>" required>
            </label>
            <label>Contact Number
                <input name="contact_number" value="<?= esc($item['contact_number']) ?>" required>
            </label>
            
            <div class="full">
                <label>Service Types</label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_network" value="1" <?= !empty($item['service_type_network']) ? 'checked' : '' ?>>
                    Network
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_hardware" value="1" <?= !empty($item['service_type_hardware']) ? 'checked' : '' ?>>
                    Hardware
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_software" value="1" <?= !empty($item['service_type_software']) ? 'checked' : '' ?>>
                    Software
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_it_assistance" value="1" <?= !empty($item['service_type_it_assistance']) ? 'checked' : '' ?>>
                    IT Assistance
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_others" value="1" <?= !empty($item['service_type_others']) ? 'checked' : '' ?>>
                    Others
                </label>
                <input type="text" name="service_type_others_specify" value="<?= esc($item['service_type_others_specify'] ?? '') ?>" placeholder="Specify if Others">
            </div>
            
            <label class="full">Service Description
                <textarea name="service_description" rows="4" required><?= esc($item['service_description']) ?></textarea>
            </label>
            
            <label class="checkbox-label">
                <input type="checkbox" name="is_priority" value="1" <?= !empty($item['is_priority']) ? 'checked' : '' ?>>
                Priority
            </label>
            
            <label class="full">Schedule
                <input name="schedule" value="<?= esc($item['schedule'] ?? '') ?>">
            </label>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button class="button">Save changes</button>
            </div>
        </form>
    </div>
</dialog>
<?php endif; ?>

<?php endforeach; ?>

<style <?= csp_style_nonce() ?>>
.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.5rem;
}

.detail-section {
    min-width: 0;
    background: #f8fafc;
    padding: 1rem;
    border-radius: 0.5rem;
}

.detail-section.full {
    grid-column: 1 / -1;
}

.detail-section h3 {
    margin: 0 0 1rem 0;
    font-size: 1rem;
    color: #047857;
    border-bottom: 2px solid #047857;
    padding-bottom: 0.5rem;
}

.detail-section dl {
    margin: 0;
}

.detail-section dt {
    font-weight: 600;
    margin-top: 0.75rem;
}

.detail-section dt:first-child {
    margin-top: 0;
}

.detail-section dd {
    margin: 0.25rem 0 0 0;
    overflow-wrap: anywhere;
}

.repair-details-modal {
    position: fixed;
    inset: 0;
    margin: auto;
    width: min(900px, calc(100% - 28px));
    height: fit-content;
    max-height: calc(100dvh - 40px);
}

.repair-details-modal .modal-body {
    max-height: calc(100dvh - 160px);
    overflow-y: auto;
    overscroll-behavior: contain;
}

.service-type-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.service-type-list li {
    background: #047857;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 0.25rem;
    font-size: 0.875rem;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    margin: 0;
}

.modal-large {
    max-width: 900px;
}

@media (max-width: 640px) {
    .detail-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .detail-section.full {
        grid-column: auto;
    }

    .repair-details-modal {
        max-height: calc(100dvh - 20px);
    }
}

.status-message {
    padding: 0.75rem 1rem;
    border-radius: 0.5rem;
    margin-top: 1rem;
    font-weight: 500;
}

.status-message.success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #059669;
}

.status-message.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #ef4444;
}
</style>

<?= $this->endSection() ?>