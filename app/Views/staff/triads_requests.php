<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$idRequests = $idRequests ?? [];
$replacements = $replacements ?? [];
$resetRequests = $resetRequests ?? [];
$serviceLabels = $serviceLabels ?? ['repair_request' => 'ICT Service Requests'];
$serviceGroups = $serviceGroups ?? ['repair_request' => $serviceRequests ?? []];
$institutionalEmailRequests = $institutionalEmailRequests ?? [];
?>
<header class="page-heading">
    <div>
        <h1>Request supervision</h1>
        <p class="muted">Review incoming requests and assign each one to the Chief - ICT or Chief - MIS</p>
    </div>
</header>

<nav class="triads-tabs" role="tablist" aria-label="Request categories">
    <button class="triads-tab is-active" id="triads-tab-ids" type="button" role="tab" aria-selected="true" aria-controls="triads-panel-ids" data-triads-tab="triads-panel-ids">ID queue <span><?= count($idRequests) ?></span></button>
    <button class="triads-tab" id="triads-tab-replacements" type="button" role="tab" aria-selected="false" aria-controls="triads-panel-replacements" data-triads-tab="triads-panel-replacements">Lost-ID replacements <span><?= count($replacements) ?></span></button>
    <button class="triads-tab" id="triads-tab-resets" type="button" role="tab" aria-selected="false" aria-controls="triads-panel-resets" data-triads-tab="triads-panel-resets">Password reset tickets <span><?= count($resetRequests) ?></span></button>
    <?php foreach ($serviceLabels as $serviceKey => $label): ?>
        <?php $panelKey = $serviceKey === 'repair_request' ? 'services' : $serviceKey; ?>
        <button class="triads-tab" id="triads-tab-<?= esc($panelKey) ?>" type="button" role="tab" aria-selected="false"
            aria-controls="triads-panel-<?= esc($panelKey) ?>" data-triads-tab="triads-panel-<?= esc($panelKey) ?>"><?= esc($label) ?> <span><?= count($serviceGroups[$serviceKey]) ?></span></button>
    <?php endforeach ?>
    <button class="triads-tab" id="triads-tab-email" type="button" role="tab" aria-selected="false" aria-controls="triads-panel-email" data-triads-tab="triads-panel-email">Institutional Email Repairs <span><?= count($institutionalEmailRequests) ?></span></button>
</nav>

<section id="triads-panel-ids" class="triads-panel" role="tabpanel" aria-labelledby="triads-tab-ids">
    <section class="table-workspace">
        <?= view('components/table_toolbar', [
            'tableId' => 'triads-ids-table',
            'title' => 'ID requests',
            'count' => count($idRequests),
            'searchPlaceholder' => 'Search ID requests',
            'bulkToolbar' => view('components/bulk_assignment_actions', ['tableId' => 'triads-ids-table', 'formId' => 'triads-bulk-ids', 'requestType' => 'id_request']),
        ]) ?>
        <div class="table-wrap">
            <table id="triads-ids-table" class="data-table">
                <thead><tr><th><input type="checkbox" form="triads-bulk-ids" aria-label="Select all ID requests" data-bulk-select-all></th><th>Reference</th><th>Student</th><th>Campus</th><th>Status</th><th>Risk Level</th><th>Supervisor / staff</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($idRequests as $item): ?>
                    <tr data-request-id="<?= esc($item['id']) ?>" data-request-type="id_request">
                        <td><input type="checkbox" form="triads-bulk-ids" name="request_ids[]" value="<?= esc((string) $item['id']) ?>" aria-label="Select ID request <?= esc($item['reference_no']) ?>" data-bulk-checkbox></td>
                        <td><span class="row-main"><?= esc($item['reference_no']) ?></span><span class="row-detail"><?= esc($item['type']) ?></span></td>
                        <td><span class="row-main"><?= esc($item['last_name'] . ', ' . $item['first_name']) ?></span><span class="row-detail"><?= esc($item['student_no']) ?></span></td>
                        <td><?= esc($item['campus']) ?></td>
                        <td><span class="chip"><?= esc($item['status']) ?></span></td>
                        <td>
                            <span class="risk-chip risk-<?= esc($item['risk_level'] ?? 'unset') ?>">
                                <?= $item['risk_level'] === 'high' ? 'High Risk' : ($item['risk_level'] === 'low' ? 'Low Risk' : 'Not set') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (! empty($item['supervisor_username'])): ?><span class="row-main"><?= esc(staff_account_label($item, 'supervisor_')) ?></span><span class="row-detail">Supervisor</span><?php endif ?>
                            <?php if (! empty($item['assigned_to_username'])): ?><span class="row-main"><?= esc(staff_account_label($item)) ?></span><span class="row-detail">Staff</span><?php elseif (empty($item['supervisor_username'])): ?><span class="muted">Unassigned</span><?php endif ?>
                        </td>
                        <td><?= esc(format_manila_datetime($item['created_at'] ?? null)) ?></td>
                        <td><?php if (empty($item['assigned_to_username']) && ! in_array(strtolower($item['status']), ['released', 'rejected', 'cancelled'], true)): ?>
                            <?= view('components/assign_button', ['requestId' => $item['id'], 'requestNo' => $item['reference_no'], 'requestType' => 'id_request', 'isAssigned' => ! empty($item['supervisor_user_id']), 'assignmentLabel' => 'Supervisor', 'riskLevel' => $item['risk_level'] ?? null]) ?>
                        <?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($idRequests === []): ?><tr class="empty-row"><td colspan="9">No ID requests found.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<section id="triads-panel-replacements" class="triads-panel" role="tabpanel" aria-labelledby="triads-tab-replacements" hidden>
    <section class="table-workspace">
        <?= view('components/table_toolbar', [
            'tableId' => 'triads-replacements-table',
            'title' => 'Lost-ID replacements',
            'count' => count($replacements),
            'searchPlaceholder' => 'Search replacement requests',
            'bulkToolbar' => view('components/bulk_assignment_actions', ['tableId' => 'triads-replacements-table', 'formId' => 'triads-bulk-replacements', 'requestType' => 'replacement']),
        ]) ?>
        <div class="table-wrap">
            <table id="triads-replacements-table" class="data-table">
                <thead><tr><th><input type="checkbox" form="triads-bulk-replacements" aria-label="Select all replacement requests" data-bulk-select-all></th><th>Reference</th><th>Student</th><th>Receipt</th><th>Status</th><th>Risk Level</th><th>Supervisor / staff</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($replacements as $item): ?>
                    <tr data-request-id="<?= esc($item['id']) ?>" data-request-type="replacement">
                        <td><input type="checkbox" form="triads-bulk-replacements" name="request_ids[]" value="<?= esc((string) $item['id']) ?>" aria-label="Select replacement request <?= esc($item['reference_no']) ?>" data-bulk-checkbox></td>
                        <td><?= esc($item['reference_no']) ?></td>
                        <td><span class="row-main"><?= esc($item['last_name'] . ', ' . $item['first_name']) ?></span><span class="row-detail"><?= esc($item['student_no']) ?></span></td>
                        <td><?= esc($item['or_number'] ?: '-') ?></td>
                        <td><span class="chip"><?= esc($item['status']) ?></span></td>
                        <td>
                            <span class="risk-chip risk-<?= esc($item['risk_level'] ?? 'unset') ?>">
                                <?= $item['risk_level'] === 'high' ? 'High Risk' : ($item['risk_level'] === 'low' ? 'Low Risk' : 'Not set') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (! empty($item['supervisor_username'])): ?><span class="row-main"><?= esc(staff_account_label($item, 'supervisor_')) ?></span><span class="row-detail">Supervisor</span><?php endif ?>
                            <?php if (! empty($item['assigned_to_username'])): ?><span class="row-main"><?= esc(staff_account_label($item)) ?></span><span class="row-detail">Staff</span><?php elseif (empty($item['supervisor_username'])): ?><span class="muted">Unassigned</span><?php endif ?>
                        </td>
                        <td><?= esc(format_manila_datetime($item['created_at'] ?? null)) ?></td>
                        <td><?php if (empty($item['assigned_to_username']) && ! in_array(strtolower($item['status']), ['completed', 'cancelled', 'closed', 'rejected'], true)): ?>
                            <?= view('components/assign_button', ['requestId' => $item['id'], 'requestNo' => $item['reference_no'], 'requestType' => 'replacement', 'isAssigned' => ! empty($item['supervisor_user_id']), 'assignmentLabel' => 'Supervisor', 'riskLevel' => $item['risk_level'] ?? null]) ?>
                        <?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($replacements === []): ?><tr class="empty-row"><td colspan="9">No Lost-ID replacement requests found.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<section id="triads-panel-resets" class="triads-panel" role="tabpanel" aria-labelledby="triads-tab-resets" hidden>
    <section class="table-workspace">
        <?= view('components/table_toolbar', [
            'tableId' => 'triads-resets-table',
            'title' => 'Password reset tickets',
            'count' => count($resetRequests),
            'searchPlaceholder' => 'Search reset tickets',
            'bulkToolbar' => view('components/bulk_assignment_actions', ['tableId' => 'triads-resets-table', 'formId' => 'triads-bulk-resets', 'requestType' => 'reset']),
        ]) ?>
        <div class="table-wrap">
            <table id="triads-resets-table" class="data-table">
                <thead><tr><th><input type="checkbox" form="triads-bulk-resets" aria-label="Select all reset requests" data-bulk-select-all></th><th>Reference</th><th>Requester</th><th>Channel</th><th>Status</th><th>Risk Level</th><th>Supervisor / staff</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($resetRequests as $item): ?>
                    <tr data-request-id="<?= esc($item['id']) ?>" data-request-type="reset">
                        <td><input type="checkbox" form="triads-bulk-resets" name="request_ids[]" value="<?= esc((string) $item['id']) ?>" aria-label="Select reset request <?= esc($item['ref_no']) ?>" data-bulk-checkbox></td>
                        <td><?= esc($item['ref_no']) ?></td>
                        <td><span class="row-main"><?= esc($item['requester_name']) ?></span><span class="row-detail"><?= esc($item['student_no']) ?></span></td>
                        <td><?= esc($item['channel']) ?></td>
                        <td><span class="chip"><?= esc($item['status']) ?></span></td>
                        <td>
                            <span class="risk-chip risk-<?= esc($item['risk_level'] ?? 'unset') ?>">
                                <?= $item['risk_level'] === 'high' ? 'High Risk' : ($item['risk_level'] === 'low' ? 'Low Risk' : 'Not set') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (! empty($item['supervisor_username'])): ?><span class="row-main"><?= esc(staff_account_label($item, 'supervisor_')) ?></span><span class="row-detail">Supervisor</span><?php endif ?>
                            <?php if (! empty($item['assigned_to_username'])): ?><span class="row-main"><?= esc(staff_account_label($item)) ?></span><span class="row-detail">Staff</span><?php elseif (empty($item['supervisor_username'])): ?><span class="muted">Unassigned</span><?php endif ?>
                        </td>
                        <td><?= esc(format_manila_datetime($item['created_at'] ?? null)) ?></td>
                        <td><?php if (empty($item['assigned_to_username']) && ! in_array(strtolower($item['status']), ['closed', 'rejected'], true)): ?>
                            <?= view('components/assign_button', ['requestId' => $item['id'], 'requestNo' => $item['ref_no'], 'requestType' => 'reset', 'isAssigned' => ! empty($item['supervisor_user_id']), 'assignmentLabel' => 'Supervisor', 'riskLevel' => $item['risk_level'] ?? null]) ?>
                        <?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($resetRequests === []): ?><tr class="empty-row"><td colspan="9">No password reset tickets found.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<?php foreach ($serviceLabels as $serviceKey => $label): ?>
<?php
$serviceRequests = $serviceGroups[$serviceKey];
$panelKey = $serviceKey === 'repair_request' ? 'services' : $serviceKey;
$tableId = 'triads-' . $panelKey . '-table';
$formId = 'triads-bulk-' . $panelKey;
?>
<section id="triads-panel-<?= esc($panelKey) ?>" class="triads-panel" role="tabpanel" aria-labelledby="triads-tab-<?= esc($panelKey) ?>" hidden>
    <section class="table-workspace">
        <?= view('components/table_toolbar', [
            'tableId' => $tableId,
            'title' => $label,
            'count' => count($serviceRequests),
            'searchPlaceholder' => 'Search service requests',
            'bulkToolbar' => view('components/bulk_assignment_actions', ['tableId' => $tableId, 'formId' => $formId, 'requestType' => 'repair_request']),
        ]) ?>
        <div class="table-wrap">
            <table id="<?= esc($tableId) ?>" class="data-table">
                <thead><tr><th><input type="checkbox" form="<?= esc($formId) ?>" aria-label="Select all service requests" data-bulk-select-all></th><th>Reference</th><th>Requester</th><th>Office</th><th>Status</th><th>Risk Level</th><th>Supervisor / staff</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($serviceRequests as $item): ?>
                    <tr data-request-id="<?= esc($item['id']) ?>" data-request-type="repair_request">
                        <td><input type="checkbox" form="<?= esc($formId) ?>" name="request_ids[]" value="<?= esc((string) $item['id']) ?>" aria-label="Select service request <?= esc($item['request_no']) ?>" data-bulk-checkbox></td>
                        <td>
                            <?= esc($item['request_no']) ?>
                            <span class="row-detail"><?= ! empty($item['request_type_id']) || ! empty($item['custom_answers'])
                                ? esc($item['service_type_others_specify']) : 'ICT service request' ?></span>
                        </td>
                        <td><?= esc($item['client_name']) ?></td>
                        <td><?= esc($item['office']) ?></td>
                        <td><span class="chip"><?= esc($item['status']) ?></span></td>
                        <td>
                            <span class="risk-chip risk-<?= esc($item['risk_level'] ?? 'unset') ?>">
                                <?= $item['risk_level'] === 'high' ? 'High Risk' : ($item['risk_level'] === 'low' ? 'Low Risk' : 'Not set') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (! empty($item['supervisor_username'])): ?><span class="row-main"><?= esc(staff_account_label($item, 'supervisor_')) ?></span><span class="row-detail">Supervisor</span><?php endif ?>
                            <?php if (! empty($item['assigned_to_username'])): ?><span class="row-main"><?= esc(staff_account_label($item)) ?></span><span class="row-detail">Staff</span><?php elseif (empty($item['supervisor_username'])): ?><span class="muted">Unassigned</span><?php endif ?>
                        </td>
                        <td><?= esc(format_manila_datetime($item['created_at'] ?? null)) ?></td>
                        <td><?php if (empty($item['assigned_to_username']) && ! in_array(strtolower($item['status']), ['completed', 'rejected', 'cancelled'], true)): ?>
                            <?= view('components/assign_button', ['requestId' => $item['id'], 'requestNo' => $item['request_no'], 'requestType' => 'repair', 'isAssigned' => ! empty($item['supervisor_user_id']), 'assignmentLabel' => 'Supervisor', 'riskLevel' => $item['risk_level'] ?? null]) ?>
                        <?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($serviceRequests === []): ?><tr class="empty-row"><td colspan="9">No matching service requests found.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<?php endforeach ?>

<section id="triads-panel-email" class="triads-panel" role="tabpanel" aria-labelledby="triads-tab-email" hidden>
    <section class="table-workspace">
        <?= view('components/table_toolbar', [
            'tableId' => 'triads-email-table',
            'title' => 'Institutional Email Repairs',
            'count' => count($institutionalEmailRequests),
            'searchPlaceholder' => 'Search email repair requests',
            'bulkToolbar' => view('components/bulk_assignment_actions', ['tableId' => 'triads-email-table', 'formId' => 'triads-bulk-email', 'requestType' => 'institutional_email_request']),
        ]) ?>
        <div class="table-wrap">
            <table id="triads-email-table" class="data-table">
                <thead><tr><th><input type="checkbox" form="triads-bulk-email" aria-label="Select all institutional email requests" data-bulk-select-all></th><th>Reference</th><th>Requester</th><th>Institutional email</th><th>Office</th><th>Status</th><th>Risk Level</th><th>Supervisor / staff</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($institutionalEmailRequests as $item): ?>
                    <tr data-request-id="<?= esc($item['id']) ?>" data-request-type="institutional_email_request">
                        <td><input type="checkbox" form="triads-bulk-email" name="request_ids[]" value="<?= esc((string) $item['id']) ?>" aria-label="Select institutional email request <?= esc($item['request_no']) ?>" data-bulk-checkbox></td>
                        <td><?= esc($item['request_no']) ?></td>
                        <td><span class="row-main"><?= esc($item['client_name']) ?></span><span class="row-detail"><?= esc($item['contact_number']) ?></span></td>
                        <td><?= esc($item['institutional_email'] ?? '-') ?></td>
                        <td><?= esc($item['office']) ?></td>
                        <td><span class="chip"><?= esc($item['status']) ?></span></td>
                        <td>
                            <span class="risk-chip risk-<?= esc($item['risk_level'] ?? 'unset') ?>">
                                <?= $item['risk_level'] === 'high' ? 'High Risk' : ($item['risk_level'] === 'low' ? 'Low Risk' : 'Not set') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (! empty($item['supervisor_username'])): ?><span class="row-main"><?= esc(staff_account_label($item, 'supervisor_')) ?></span><span class="row-detail">Supervisor</span><?php endif ?>
                            <?php if (! empty($item['assigned_to_username'])): ?><span class="row-main"><?= esc(staff_account_label($item)) ?></span><span class="row-detail">Staff</span><?php elseif (empty($item['supervisor_username'])): ?><span class="muted">Unassigned</span><?php endif ?>
                        </td>
                        <td><?= esc(format_manila_datetime($item['created_at'] ?? null)) ?></td>
                        <td><?php if (empty($item['assigned_to_username']) && ! in_array(strtolower($item['status']), ['completed', 'rejected', 'cancelled'], true)): ?>
                            <?= view('components/assign_button', ['requestId' => $item['id'], 'requestNo' => $item['request_no'], 'requestType' => 'institutional_email_request', 'isAssigned' => ! empty($item['supervisor_user_id']), 'assignmentLabel' => 'Supervisor', 'riskLevel' => $item['risk_level'] ?? null]) ?>
                        <?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                <?php if ($institutionalEmailRequests === []): ?><tr class="empty-row"><td colspan="10">No institutional email repair requests found.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</section>

<style <?= csp_style_nonce() ?>>
.triads-tabs{display:flex;gap:4px;margin:0 0 18px;overflow-x:auto;border-bottom:1px solid var(--line)}
.triads-tab{display:inline-flex;align-items:center;gap:6px;flex:0 0 auto;padding:10px 14px;border:0;border-bottom:3px solid transparent;background:transparent;color:var(--muted);font:inherit;font-size:12px;font-weight:800;cursor:pointer}
.triads-tab:hover,.triads-tab:focus-visible{color:var(--forest);outline:0}
.triads-tab.is-active{border-bottom-color:var(--forest);color:var(--forest-dark)}
.triads-tab span{display:inline-flex;min-width:20px;justify-content:center;padding:2px 6px;border-radius:999px;background:var(--mint);font-size:10px}
.triads-panel[hidden]{display:none}
.risk-chip{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.03em;border:1px solid var(--line)}
.risk-chip.high{background:#fecaca;color:#991b1b;border-color:#fca5a5}
.risk-chip.low{background:#dcfce7;color:#15803d;border-color:#86efac}
.risk-chip.unset{background:#e5e7eb;color:#6b7280;border-color:#cbd5e1}
</style>
<script <?= csp_script_nonce() ?>>
const triadsTabs = Array.from(document.querySelectorAll('[data-triads-tab]'));
const activateTriadsTab = (tab, updateLocation) => {
    triadsTabs.forEach((item) => {
        const active = item === tab;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('.triads-panel').forEach((panel) => {
        panel.hidden = panel.id !== tab.dataset.triadsTab;
    });
    if (updateLocation) {
        history.replaceState(null, '', '#' + tab.dataset.triadsTab);
    }
};

triadsTabs.forEach((tab) => tab.addEventListener('click', () => activateTriadsTab(tab, true)));
const initialTriadsTab = triadsTabs.find((tab) => tab.dataset.triadsTab === window.location.hash.slice(1));
if (initialTriadsTab) {
    activateTriadsTab(initialTriadsTab, false);
}
</script>
<?= $this->endSection() ?>
