<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$requests = $requests ?? [];
$campuses = $campuses ?? [];
$idStatusTransitions = [
    'submitted' => ['verified', 'needs_correction', 'rejected'],
    'needs_correction' => ['verified', 'rejected'],
    'verified' => ['printed'],
    'paid' => ['printed'],
    'printed' => ['released'],
];
?>
<header class="page-heading">
    <div>
        <h1>ID queue</h1>
        <p class="muted">Review, produce, and release student identification requests.</p>
    </div>
    <?php if (staff_can('admin', 'ict')): ?><form method="get" action="<?= site_url('staff/ids/export') ?>"><button type="submit" class="button">Export production CSV</button></form><?php endif ?>
</header>
<?= view('components/filter_bar', [
    'tableId' => 'id-requests-table',
    'ariaLabel' => 'ID request filters',
    'summary' => 'Matching requests',
    'count' => count($requests),
    'filters' => [
        ['label' => 'Status', 'column' => 3, 'options' => array_merge([['value' => '', 'label' => 'All statuses']], array_map(static fn ($value) => ['value' => $value, 'label' => $value], ['Submitted', 'Verified', 'Needs correction', 'Printed', 'Released', 'Rejected']))],
        ['label' => 'Request type', 'column' => 0, 'options' => [['value' => '', 'label' => 'All request types'], ['value' => 'new', 'label' => 'new'], ['value' => 'replacement', 'label' => 'replacement']]],
        ['label' => 'Campus', 'column' => 2, 'options' => array_merge([['value' => '', 'label' => 'All campuses']], array_map(static fn ($campus) => ['value' => $campus['name'], 'label' => $campus['name']], $campuses))],
    ],
]) ?>
<section class="table-workspace">
    <?php
    $bulkActions = [];
    $canBulkStatus = staff_can('admin', 'ict', 'registrar');
    foreach ($requests as $requestItem) {
        $isChairperson = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson');
        $isAssignedStaff = ! $isChairperson && (int) ($requestItem['assigned_to_user_id'] ?? 0) === (int) auth()->id();
        $isAssignedHighRiskSupervisor = $isChairperson
            && (int) ($requestItem['supervisor_user_id'] ?? 0) === (int) auth()->id()
            && strtolower((string) ($requestItem['supervisor_risk_level'] ?? '')) === 'high';
        if ($isAssignedStaff || $isAssignedHighRiskSupervisor) {
            $canBulkStatus = true;
            break;
        }
    }
    if ($canBulkStatus) {
        $bulkStatuses = staff_can('registrar') && ! staff_can('admin', 'ict')
            ? ['released']
            : ['verified', 'needs_correction', 'printed', 'released', 'rejected'];
        $bulkActions[] = ['value' => 'status', 'label' => 'Change status', 'statuses' => $bulkStatuses, 'transitions' => $idStatusTransitions, 'fields' => [['name' => 'received_by', 'label' => 'Receiver name', 'status' => 'released']]];
    }
    if (staff_can('admin')) {
        $bulkActions[] = ['value' => 'archive', 'label' => 'Archive selected'];
    }
    ?>
    <?= view('components/table_toolbar', [
        'tableId' => 'id-requests-table',
        'title' => 'ID requests',
        'count' => count($requests),
        'searchPlaceholder' => 'Search reference or student',
        'bulkToolbar' => view('components/bulk_request_actions', ['tableId' => 'id-requests-table', 'requestType' => 'id_request', 'actions' => $bulkActions]),
    ]) ?>
    <div class="table-wrap">
        <table id="id-requests-table" class="data-table">
            <thead>
                <tr>
                    <?php if ($bulkActions !== []): ?><th><input type="checkbox" aria-label="Select all ID requests" data-bulk-select-all></th><?php endif ?>
                    <th>Reference</th>
                    <th>Student</th>
                    <th>Campus</th>
                    <th>Status</th>
                    <th>Risk Level</th>
                    <th>Assigned To</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $item):
                    $hasStaffAssignee = !empty($item['assigned_to_username']);
                    $hasSupervisorAssignee = !empty($item['supervisor_username']);
                    $isChairperson = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson');
                    $isAssignedStaff = ! $isChairperson && (int) ($item['assigned_to_user_id'] ?? 0) === (int) auth()->id();
                    $isAssignedHighRiskSupervisor = $isChairperson
                        && (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id()
                        && strtolower((string) ($item['supervisor_risk_level'] ?? '')) === 'high';
                    $canChangeStatus = staff_can('admin', 'ict', 'registrar') || $isAssignedStaff || $isAssignedHighRiskSupervisor;
                    $nextStatuses = $idStatusTransitions[strtolower((string) $item['status'])] ?? [];
                ?>
                    <tr data-request-id="<?= esc($item['id']) ?>" data-bulk-current-status="<?= esc(strtolower((string) $item['status'])) ?>" data-bulk-status-authorized="<?= $canChangeStatus ? 'true' : 'false' ?>">
                        <?php if ($bulkActions !== []): ?><td><input type="checkbox" value="<?= esc((string) $item['id']) ?>" aria-label="Select ID request <?= esc($item['reference_no']) ?>" data-bulk-checkbox></td><?php endif ?>
                        <td><span class="row-main"><?= esc($item['reference_no']) ?></span><span class="row-detail"><?= esc($item['type']) ?></span></td>
                        <td><span class="row-main"><?= esc($item['last_name'] . ', ' . $item['first_name']) ?></span><span class="row-detail"><?= esc($item['student_no']) ?></span></td>
                        <td><?= esc($item['campus']) ?></td>
                        <td><span class="chip"><?= esc($item['status']) ?></span></td>
                        <?php $riskLevel = $item['risk_level'] ?? null; ?>
                        <td><span class="risk-chip risk-<?= esc($riskLevel ?? 'unset') ?>"><?= $riskLevel === null ? 'Not set' : ucfirst($riskLevel) . ' Risk' ?></span></td>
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
                            <div class="row-actions"><?php if (staff_can('admin', 'ict')): ?><button type="button" class="button small outline" data-modal-open="id-edit-<?= esc((string) $item['id']) ?>">Edit</button><?php endif ?><?php if ($canChangeStatus): ?><button type="button" class="button small outline" data-modal-open="id-status-<?= esc((string) $item['id']) ?>">Status</button><?php endif ?>
                                
                                <?php if (staff_can('ict_director', 'chief_ict', 'chief_mis', 'superstaff')): ?>
                                    <?php 
                                    // Don't show assign button for completed/rejected/cancelled/released
                                    $isCompleted = in_array(strtolower($item['status']), ['released', 'rejected', 'cancelled'], true);
                                    ?>
                                    <?php if (!$isCompleted): ?>
                                        <?= view('components/assign_button', [
                                            'requestId' => $item['id'],
                                            'requestNo' => $item['reference_no'],
                                            'requestType' => 'id_request',
                                            'isAssigned' => !empty($item['assigned_to_username']) || (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id(),
                                            'assignmentLabel' => 'Staff',
                                        ]) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <?php if (!empty($item['assigned_to_username']) && auth()->id() == $item['assigned_to_user_id'] && in_array($item['status'], ['assigned', 'in_progress'], true)): ?>
                                    <button type="button" class="button small primary" data-modal-open="id-task-status-<?= $item['id'] ?>">Update Task Status</button>
                                <?php endif; ?>
                                
                                <?php if (staff_can('admin')): ?><form method="post" action="<?= site_url('staff/ids/' . $item['id'] . '/delete') ?>" data-confirm="Archive this ID request? Its audit history will be retained."><?= csrf_field() ?><button class="button small danger">Delete</button></form><?php endif ?></div>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if ($requests === []): ?><tr class="empty-row">
                        <td colspan="<?= $bulkActions !== [] ? '9' : '8' ?>">No ID requests found.</td>
                    </tr><?php endif ?>
            </tbody>
        </table>
    </div>
</section>
<?php foreach ($requests as $item): ?>
    <?php
    $isChairperson = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson');
    $isAssignedStaff = ! $isChairperson && (int) ($item['assigned_to_user_id'] ?? 0) === (int) auth()->id();
    $isAssignedHighRiskSupervisor = $isChairperson
        && (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id()
        && strtolower((string) ($item['supervisor_risk_level'] ?? '')) === 'high';
    $canChangeStatus = staff_can('admin', 'ict', 'registrar') || $isAssignedStaff || $isAssignedHighRiskSupervisor;
    $nextStatuses = $idStatusTransitions[strtolower((string) $item['status'])] ?? [];
    ?>
    <?php if ($canChangeStatus && $nextStatuses !== []): ?>
    <dialog id="id-status-<?= esc((string) $item['id']) ?>" class="modal modal-wide">
        <header class="modal-header">
            <div>
                <h2>Update ID request</h2>
                <p class="muted"><?= esc($item['reference_no']) ?> · <?= esc($item['last_name'] . ', ' . $item['first_name']) ?></p>
            </div><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <form method="post" class="grid" action="<?= site_url('staff/ids/' . $item['id'] . '/status') ?>"><?= csrf_field() ?><label class="full">Next status<select name="status" data-select2 data-placeholder="Select status..." data-allow-clear="false"><?php foreach ($nextStatuses as $status): ?><option value="<?= esc($status) ?>"><?= esc(ucwords(str_replace('_', ' ', $status))) ?></option><?php endforeach ?></select></label><label class="full">Receiver name <span class="muted">Required only when releasing</span><input name="received_by" placeholder="Name of receiver"></label>
                <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Update request</button></div>
            </form>
        </div>
    </dialog>
    <?php endif; ?>
<?php endforeach ?>
<?php foreach ($requests as $item): ?>
    <?php if (staff_can('admin', 'ict')): ?><dialog id="id-edit-<?= esc((string)$item['id']) ?>" class="modal modal-wide">
            <header class="modal-header">
                <h2>Edit ID request</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
            </header>
            <div class="modal-body">
                <form method="post" class="grid" action="<?= site_url('staff/ids/' . $item['id'] . '/edit') ?>"><?= csrf_field() ?><label>Student number<input name="student_no" value="<?= esc($item['student_no']) ?>" required></label><label>First name<input name="first_name" value="<?= esc($item['first_name']) ?>" required></label><label>Last name<input name="last_name" value="<?= esc($item['last_name']) ?>" required></label><label>Middle name<input name="middle_name" value="<?= esc($item['middle_name'] ?? '') ?>"></label><label>Program or strand<input name="program_strand" value="<?= esc($item['program_strand']) ?>" required></label><label>Year level<input name="year_level" value="<?= esc($item['year_level']) ?>" required></label><label>Section<input name="section" value="<?= esc($item['section']) ?>" required></label><label>Contact number<input name="contact_no" value="<?= esc($item['contact_no']) ?>" required></label><label class="full">Email address<input type="email" name="email" value="<?= esc($item['email'] ?? '') ?>"></label>
                    <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Save changes</button></div>
                </form>
            </div>
        </dialog><?php endif ?>
        
    <!-- Task Status Update Modal -->
    <?php if (!empty($item['assigned_to_username']) && auth()->id() == $item['assigned_to_user_id']): ?>
    <dialog id="id-task-status-<?= $item['id'] ?>" class="modal modal-wide">
        <header class="modal-header">
            <h2>Update Task Status — <?= esc($item['reference_no']) ?></h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <form id="id-task-status-form-<?= $item['id'] ?>" class="grid">
                <?= csrf_field() ?>
                
                <div class="full">
                    <p><strong>Current Status:</strong> <span class="chip"><?= esc($item['status']) ?></span></p>
                </div>
                
                <label class="full">New Status
                    <select name="status" required data-select2 data-placeholder="-- Select Status --" data-allow-clear="false">
                        <option value="">-- Select Status --</option>
                        <?php if ($item['status'] === 'assigned'): ?>
                            <option value="in_progress">In Progress</option>
                            <option value="cancelled">Cancelled</option>
                        <?php elseif ($item['status'] === 'in_progress'): ?>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        <?php endif; ?>
                    </select>
                </label>
                
                <label class="full">Progress Notes (required, minimum 10 characters)
                    <textarea name="notes" rows="5" required placeholder="Describe the work done, issues encountered, or reason for status change..."></textarea>
                    <small class="muted">These notes will be sent to your supervisor.</small>
                </label>
                
                <div class="modal-footer full">
                    <button type="button" class="button secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="button primary">Update Status</button>
                </div>
            </form>
            <div id="id-task-status-message-<?= $item['id'] ?>" class="status-message" style="display: none;"></div>
        </div>
    </dialog>

    <script <?= csp_script_nonce() ?>>
    (function() {
        const form = document.getElementById('id-task-status-form-<?= $item['id'] ?>');
        const messageDiv = document.getElementById('id-task-status-message-<?= $item['id'] ?>');
        
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(form);
            const data = {
                status: formData.get('status'),
                notes: formData.get('notes')
            };
            
            try {
                const response = await fetch('<?= site_url('staff/ids/' . $item['id'] . '/task-status') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                messageDiv.style.display = 'block';
                messageDiv.className = 'status-message ' + (result.success ? 'success' : 'error');
                messageDiv.textContent = result.message;
                
                if (result.success) {
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                }
            } catch (error) {
                messageDiv.style.display = 'block';
                messageDiv.className = 'status-message error';
                messageDiv.textContent = 'An error occurred. Please try again.';
            }
        });
    })();
    </script>
    <?php endif; ?>
<?php endforeach ?>

<style <?= csp_style_nonce() ?>>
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