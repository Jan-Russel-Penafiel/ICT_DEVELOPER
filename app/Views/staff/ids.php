<?= $this->extend('layouts/base') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/id-sheet.css?v=20') ?>">
<script defer src="<?= base_url('assets/js/id-sheet-toolbar.js?v=10') ?>"></script>
<script defer src="<?= base_url('assets/js/id-sheet-editor.js?v=11') ?>"></script>
<script defer src="<?= base_url('assets/js/id-sheet-range.js?v=3') ?>"></script>
<script defer src="<?= base_url('assets/js/id-sheet-sync.js?v=1') ?>"></script>
<script defer src="<?= base_url('assets/js/id-sheet.js?v=20') ?>"></script>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$requests = $requests ?? [];
$campuses = $campuses ?? [];
$registrationLinks = $registrationLinks ?? [];
$canCreateRequest = staff_can('ict_director', 'ict', 'id_staff', 'it_officer', 'information_system_analyst', 'technical_staff_ict');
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
    <div class="row-actions heading-actions">
        <?php if ($canCreateRequest): ?>
            <?php if (staff_can('ict_director', 'ict')): ?>
                <form method="get" action="<?= site_url('staff/ids/export') ?>">
                    <button type="submit" class="button">Export CSV</button>
                </form>
            <?php endif ?>
            <button type="button" class="button" data-modal-open="id-create">Add Request</button>
            <?= view('components/recycle_bin', ['queue' => 'ids']) ?>
        <?php endif ?>
        <button type="button" class="button" data-modal-open="id-sheet-open">Open a Google Sheet</button>
    </div>
</header>
<?= view('components/id_sheet', [
    'savedSheets' => $savedSheets ?? [],
    'googleConnected' => $googleConnected ?? false, 'googlePaused' => $googlePaused ?? false, 'source' => $source ?? null,
    'queueView' => $queueView ?? empty($preview), 'tabs' => $tabs ?? [], 'sheetEditing' => $sheetEditing ?? false,
    'preview' => $preview ?? null, 'sheetError' => $sheetError ?? null,
    'registrationLinks' => $registrationLinks, 'canCreateRequest' => $canCreateRequest,
]) ?>
<?php if ($queueView ?? empty($preview)): ?>
<?= view('components/filter_bar', [
    'tableId' => 'id-requests-table',
    'ariaLabel' => 'ID request filters',
    'summary' => 'Matching requests',
    'count' => count($requests),
    'filters' => [
        ['label' => 'Status', 'column' => 3, 'options' => array_merge([['value' => '', 'label' => 'All statuses']], array_map(static fn ($value) => ['value' => $value, 'label' => $value], ['Submitted', 'Ready to print', 'Needs correction', 'Printed', 'Released', 'Rejected']))],
        ['label' => 'Request type', 'column' => 0, 'options' => [['value' => '', 'label' => 'All request types'], ['value' => 'new', 'label' => 'new'], ['value' => 'replacement', 'label' => 'replacement']]],
        ['label' => 'Campus', 'column' => 2, 'options' => array_merge([['value' => '', 'label' => 'All campuses']], array_map(static fn ($campus) => ['value' => $campus['name'], 'label' => $campus['name']], $campuses))],
    ],
]) ?>
<section class="table-workspace id-sheet">
    <?php
    $bulkActions = [];
    $canBulkStatus = staff_can('ict_director', 'ict', 'id_staff');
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
        $bulkStatuses = ['verified', 'needs_correction', 'printed', 'released', 'rejected'];
        $bulkActions[] = ['value' => 'status', 'label' => 'Change status', 'statuses' => $bulkStatuses, 'transitions' => $idStatusTransitions, 'fields' => [['name' => 'received_by', 'label' => 'Receiver name', 'status' => 'released']]];
    }
    if (staff_can('ict_director')) {
        $bulkActions[] = ['value' => 'archive', 'label' => 'Archive selected'];
    }
    ?>
    <?= view('components/table_toolbar', [
        'tableId' => 'id-requests-table',
        'title' => 'ID requests',
        'count' => count($requests),
        'searchPlaceholder' => 'Search reference or student',
        'searchFixed' => true,
        'actionsAfterBulk' => view('components/id_sheet_legend', ['canHighlight' => $canBulkStatus]),
        'bulkToolbar' => view('components/bulk_request_actions', ['tableId' => 'id-requests-table', 'requestType' => 'id_request', 'actions' => $bulkActions]),
    ]) ?>
    <?= view('components/id_sheet_toolbar') ?>
    <div class="table-wrap sheet-scroll">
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
                    $canChangeStatus = staff_can('ict_director', 'ict', 'id_staff') || $isAssignedStaff || $isAssignedHighRiskSupervisor;
                    $nextStatuses = $idStatusTransitions[strtolower((string) $item['status'])] ?? [];
                    $author = $printAuthors[$item['id']] ?? null;
                    $label = match ($item['status']) {
                        'verified' => 'Ready to print', 'printed' => 'Printed', default => $item['status'],
                    };
                    $details = [];
                    if ($author && $author['to_status'] === $item['status']) {
                        $details[] = $label . ' by ' . staff_account_label($author) . ' · ' . format_manila_datetime($author['created_at']);
                    }
                    if ($hasStaffAssignee) {
                        $details[] = 'Assigned to ' . staff_account_label($item, 'assigned_to_');
                    }
                    if ($hasSupervisorAssignee) {
                        $details[] = 'Supervised by ' . staff_account_label($item, 'supervisor_');
                    }
                    $tooltip = implode("\n", $details) ?: 'No staff assignment or print change recorded.';
                ?>
                    <tr data-print-tooltip="<?= esc($tooltip, 'attr') ?>" data-request-id="<?= esc($item['id']) ?>" data-bulk-current-status="<?= esc(strtolower((string) $item['status'])) ?>" data-bulk-status-authorized="<?= $canChangeStatus ? 'true' : 'false' ?>">
                        <?php if ($bulkActions !== []): ?><td><input type="checkbox" value="<?= esc((string) $item['id']) ?>" aria-label="Select ID request <?= esc($item['reference_no']) ?>" data-bulk-checkbox></td><?php endif ?>
                        <td><span class="row-main"><?= esc($item['reference_no']) ?></span><span class="row-detail"><?= esc($item['type']) ?></span></td>
                        <td><span class="row-main"><?= esc($item['last_name'] . ', ' . $item['first_name']) ?></span><span class="row-detail"><?= esc($item['student_no']) ?></span></td>
                        <td><?= esc($item['campus']) ?></td>
                        <td><span class="chip"><?= esc($label) ?></span></td>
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
                            <div class="row-actions"><?php if (staff_can('ict_director', 'ict')): ?><button type="button" class="button small outline" data-modal-open="id-edit-<?= esc((string) $item['id']) ?>">Edit</button><?php endif ?><?php if ($canChangeStatus): ?><button type="button" class="button small outline" data-modal-open="id-status-<?= esc((string) $item['id']) ?>">Status</button><?php endif ?>
                                
                                <?php if (staff_can('ict_director', 'chief_ict', 'chief_mis', 'superstaff')): ?>
                                    <?php 
                                    // Don't show assign button for completed/rejected/cancelled/released
                                    $isCompleted = in_array(strtolower($item['status']), ['released', 'rejected', 'cancelled'], true);
                                    ?>
                                    <?php if (!$isCompleted): ?>
                                        <?= view('components/assign_button', [
                                            'requestId' => $item['id'],
                                            'requestNo' => $item['reference_no'],
                                            'requestType' => ($item['type'] ?? '') === 'replacement' ? 'replacement' : 'id_request',
                                            'isAssigned' => !empty($item['assigned_to_username']) || (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id(),
                                            'isSupervisorAssigned' => ! empty($item['supervisor_user_id']),
                                            'assignmentLabel' => 'Staff',
                                            'riskLevel' => $item['risk_level'] ?? null,
                                        ]) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                                
                                <?php if (staff_can('ict_director')): ?><form method="post" action="<?= site_url('staff/ids/' . $item['id'] . '/delete') ?>" data-confirm="Move this ID request to the Recycle Bin? Its audit history will be retained."><?= csrf_field() ?><button class="button small danger">Delete</button></form><?php endif ?></div>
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
<?php endif ?>
<?php foreach ($requests as $item): ?>
    <?php
    $isChairperson = staff_can('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson');
    $isAssignedStaff = ! $isChairperson && (int) ($item['assigned_to_user_id'] ?? 0) === (int) auth()->id();
    $isAssignedHighRiskSupervisor = $isChairperson
        && (int) ($item['supervisor_user_id'] ?? 0) === (int) auth()->id()
        && strtolower((string) ($item['supervisor_risk_level'] ?? '')) === 'high';
    $canChangeStatus = staff_can('ict_director', 'ict', 'id_staff') || $isAssignedStaff || $isAssignedHighRiskSupervisor;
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
            <form method="post" class="grid" action="<?= site_url('staff/ids/' . $item['id'] . '/status') ?>"><?= csrf_field() ?><label class="full">Next status<select name="status" required data-select2 data-placeholder="Select status..." data-allow-clear="false"><?php foreach ($nextStatuses as $status): ?><option value="<?= esc($status) ?>"><?= esc(ucwords(str_replace('_', ' ', $status))) ?></option><?php endforeach ?></select></label><label class="full">Receiver name <span class="muted">Required only when releasing</span><input name="received_by" maxlength="160" placeholder="Name of receiver"></label>
                <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Update request</button></div>
            </form>
        </div>
    </dialog>
    <?php endif; ?>
<?php endforeach ?>

<?php if ($canCreateRequest): ?>
<dialog id="id-create" class="modal modal-wide" data-open-on-error>
    <header class="modal-header">
        <h2>Create ID request</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid" action="<?= site_url('staff/ids') ?>">
            <?= csrf_field() ?>
            <label>Registration / release cycle
                <select name="registration_link_id" required>
                    <option value="">Select registration cycle</option>
                    <?php foreach ($registrationLinks as $registrationLink): ?>
                        <option value="<?= esc((string) $registrationLink['id']) ?>" <?= (string) old('registration_link_id') === (string) $registrationLink['id'] ? 'selected' : '' ?>>
                            <?= esc($registrationLink['campus']) ?> · <?= esc($registrationLink['school_year']) ?> · release <?= esc(format_manila_date($registrationLink['release_date'])) ?> (<?= esc($registrationLink['status']) ?>)
                        </option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Student number<input name="student_no" maxlength="50" value="<?= esc(old('student_no')) ?>" required></label>
            <label>First name<input name="first_name" maxlength="80" value="<?= esc(old('first_name')) ?>" required></label>
            <label>Last name<input name="last_name" maxlength="80" value="<?= esc(old('last_name')) ?>" required></label>
            <label>Middle name<input name="middle_name" maxlength="80" value="<?= esc(old('middle_name')) ?>"></label>
            <label>Program / strand<input name="program_strand" maxlength="120" value="<?= esc(old('program_strand')) ?>" required></label>
            <label>Year level<input name="year_level" maxlength="30" value="<?= esc(old('year_level')) ?>" required></label>
            <label>Section<input name="section" maxlength="50" value="<?= esc(old('section')) ?>" required></label>
            <label>Contact number<input name="contact_no" type="tel" maxlength="30" value="<?= esc(old('contact_no')) ?>" required></label>
            <label class="full">Email address<input type="email" name="email" maxlength="160" value="<?= esc(old('email')) ?>"></label>
            <label class="full checkbox-label">
                <input type="checkbox" name="consent" value="1" <?= old('consent') ? 'checked' : '' ?> required>
                I confirm the student's consent for their information to be processed for Campus ID registration.
            </label>
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button class="button">Add Request</button>
            </div>
        </form>
    </div>
</dialog>
<?php endif; ?>
<?php foreach ($requests as $item): ?>
    <?php if (staff_can('ict_director', 'ict')): ?><dialog id="id-edit-<?= esc((string)$item['id']) ?>" class="modal modal-wide">
            <header class="modal-header">
                <h2>Edit ID request</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
            </header>
            <div class="modal-body">
                <form method="post" class="grid" action="<?= site_url('staff/ids/' . $item['id'] . '/edit') ?>"><?= csrf_field() ?><label>Student number<input name="student_no" maxlength="50" value="<?= esc($item['student_no']) ?>" required></label><label>First name<input name="first_name" maxlength="80" value="<?= esc($item['first_name']) ?>" required></label><label>Last name<input name="last_name" maxlength="80" value="<?= esc($item['last_name']) ?>" required></label><label>Middle name<input name="middle_name" maxlength="80" value="<?= esc($item['middle_name'] ?? '') ?>"></label><label>Program or strand<input name="program_strand" maxlength="120" value="<?= esc($item['program_strand']) ?>" required></label><label>Year level<input name="year_level" maxlength="30" value="<?= esc($item['year_level']) ?>" required></label><label>Section<input name="section" maxlength="50" value="<?= esc($item['section']) ?>" required></label><label>Contact number<input name="contact_no" maxlength="30" type="tel" value="<?= esc($item['contact_no']) ?>" required></label><label class="full">Email address<input type="email" name="email" maxlength="160" value="<?= esc($item['email'] ?? '') ?>"></label>
                    <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Save changes</button></div>
                </form>
            </div>
        </dialog><?php endif ?>
        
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
