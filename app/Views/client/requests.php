<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<?php
$requests = $requests ?? [];
$requestCounts = $requestCounts ?? [];
$requestTypeFilter = $requestTypeFilter ?? 'all';
$filterTabs = $filterTabs ?? ['all' => 'All requests'];
?>
<header class="page-heading">
    <div>
        <h1>My Requests</h1>
        <p class="muted">Review your requests and their latest status.</p>
    </div>
</header>

<nav class="account-tabs client-request-tabs" aria-label="Request type filters">
    <?php foreach ($filterTabs as $filter => $label): ?>
        <a
            href="<?= $filter === 'all' ? site_url('client/requests') : site_url('client/requests?type=' . rawurlencode($filter)) ?>"
            class="account-tab <?= $requestTypeFilter === $filter ? 'is-active' : '' ?>"
            <?= $requestTypeFilter === $filter ? 'aria-current="page"' : '' ?>
        ><?= esc($label) ?> <span><?= number_format((int) ($requestCounts[$filter] ?? 0)) ?></span></a>
    <?php endforeach ?>
</nav>

<section class="table-workspace">
    <?php if ($requests !== []): ?>
        <?= view('components/table_toolbar', [
            'tableId' => 'client-requests-table',
            'title' => $filterTabs[$requestTypeFilter] ?? 'My Requests',
            'count' => count($requests),
            'searchPlaceholder' => 'Search my requests',
        ]) ?>
        <div class="table-wrap">
            <table id="client-requests-table" class="data-table">
                <thead><tr><th>Reference</th><th>Request</th><th>Status</th><th>Risk</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                        <?php $riskLevel = in_array($request['risk_level'], ['high', 'low'], true) ? $request['risk_level'] : 'unset' ?>
                        <tr data-assistant-target="<?= esc($request['request_type'] . '-' . $request['id']) ?>">
                            <td><strong><?= esc($request['reference_no']) ?></strong></td>
                            <td><?= esc($request['label']) ?></td>
                            <td><span class="chip"><?= esc(ucwords(str_replace('_', ' ', (string) $request['status']))) ?></span></td>
                            <td><span class="risk-chip <?= esc($riskLevel) ?>"><?= $riskLevel === 'unset' ? 'Not set' : ucfirst($riskLevel) . ' Risk' ?></span></td>
                            <td><?= esc(format_manila_datetime($request['created_at'])) ?></td>
                            <td>
                                <button
                                    type="button"
                                    class="button small outline"
                                    data-modal-open="client-request-details-<?= esc($request['request_type']) ?>-<?= esc((string) $request['id']) ?>"
                                >View</button>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="panel" style="text-align:center;padding:48px 24px">
            <h2><?= $requestTypeFilter === 'all' ? 'No requests yet' : 'No ' . esc(strtolower($filterTabs[$requestTypeFilter] ?? 'requests')) . ' found' ?></h2>
            <p class="muted"><?= $requestTypeFilter === 'all' ? 'Your submitted requests will appear here.' : 'Try another request type filter.' ?></p>
        </div>
    <?php endif ?>
</section>

<?php foreach ($requests as $request): ?>
    <dialog
        id="client-request-details-<?= esc($request['request_type']) ?>-<?= esc((string) $request['id']) ?>"
        class="modal client-request-modal"
        aria-labelledby="client-request-title-<?= esc($request['request_type']) ?>-<?= esc((string) $request['id']) ?>"
    >
        <header class="modal-header">
            <div>
                <h2 id="client-request-title-<?= esc($request['request_type']) ?>-<?= esc((string) $request['id']) ?>"><?= esc($request['label']) ?></h2>
                <p class="muted"><?= esc($request['reference_no']) ?></p>
            </div>
            <button type="button" class="modal-close" data-modal-close aria-label="Close request details">×</button>
        </header>
        <div class="modal-body">
            <p class="client-request-status">
                <span class="chip"><?= esc(ucwords(str_replace('_', ' ', (string) $request['status']))) ?></span>
                <?php $riskLevel = in_array($request['risk_level'], ['high', 'low'], true) ? $request['risk_level'] : 'unset' ?>
                <span class="risk-chip <?= esc($riskLevel) ?>"><?= $riskLevel === 'unset' ? 'Risk not set' : ucfirst($riskLevel) . ' Risk' ?></span>
                <?php if ($request['created_at'] !== ''): ?>
                    <span class="muted">Submitted <?= esc(format_manila_datetime($request['created_at'])) ?></span>
                <?php endif ?>
            </p>
            <dl class="client-request-details">
                <?php foreach ($request['details'] as $label => $value): ?>
                    <?php
                    $displayValue = (string) $value;
                    if (in_array($label, ['Paid at', 'Printed at', 'Released at'], true)) {
                        $displayValue = format_manila_datetime($displayValue);
                    }
                    ?>
                    <div class="client-request-detail <?= $label === 'Description' ? 'is-full' : '' ?>">
                        <dt><?= esc($label) ?></dt>
                        <dd><?= nl2br(esc($displayValue)) ?></dd>
                    </div>
                <?php endforeach ?>
            </dl>
            <section class="client-assignment-section" aria-label="Task assignments">
                <h3>Assigned to</h3>
                <dl class="client-assignment-details">
                    <?php foreach ([
                        'staff' => 'Assigned staff',
                        'supervisor' => 'Assigned MIT/MIS lead',
                    ] as $stage => $label): ?>
                        <?php $assignee = $request['assignees'][$stage] ?? null ?>
                        <div>
                            <dt><?= esc($label) ?></dt>
                            <dd><?= $assignee !== null ? esc(staff_account_label($assignee, 'assigned_to_')) : 'Not assigned' ?></dd>
                            <?php if ($assignee !== null && ! empty($assignee['assigned_at'])): ?>
                                <span class="muted">Assigned <?= esc(format_manila_datetime($assignee['assigned_at'])) ?></span>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                </dl>
            </section>
            <div class="modal-footer">
                <button type="button" class="button secondary" data-modal-close>Close</button>
            </div>
        </div>
    </dialog>
<?php endforeach ?>

<style <?= csp_style_nonce() ?>>
.client-request-tabs {
    overflow-x: auto;
}

.client-request-tabs.account-tabs {
    display: flex;
    gap: 4px;
    margin: 0 0 18px;
    border-bottom: 1px solid var(--line);
}

.client-request-tabs .account-tab {
    padding: 10px 14px;
    border-bottom: 3px solid transparent;
    color: var(--muted);
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    white-space: nowrap;
}

.client-request-tabs .account-tab:hover,
.client-request-tabs .account-tab:focus-visible {
    color: var(--forest);
    outline: 0;
}

.client-request-tabs .account-tab.is-active {
    border-bottom-color: var(--forest);
    color: var(--forest-dark);
}

.client-request-tabs .account-tab span {
    display: inline-block;
    margin-left: 6px;
    padding: 2px 6px;
    border-radius: 999px;
    background: #e7f2eb;
    color: var(--forest-dark);
    font-size: 11px;
}

.client-request-tabs .account-tab.is-active span {
    background: var(--forest);
    color: #fff;
}

.client-request-modal {
    width: min(800px, calc(100% - 28px));
}

.client-request-modal .modal-body {
    max-height: calc(100dvh - 150px);
    overflow-y: auto;
}

.risk-chip {
    display: inline-flex;
    align-items: center;
    padding: 3px 8px;
    border: 1px solid var(--line);
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .03em;
    text-transform: uppercase;
    white-space: nowrap;
}

.risk-chip.high {
    border-color: #fca5a5;
    background: #fecaca;
    color: #991b1b;
}

.risk-chip.low {
    border-color: #86efac;
    background: #dcfce7;
    color: #15803d;
}

.risk-chip.unset {
    border-color: #cbd5e1;
    background: #e5e7eb;
    color: #6b7280;
}

.client-request-status {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 18px;
}

.client-request-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin: 0;
}

.client-request-detail {
    min-width: 0;
    padding: 12px;
    border-radius: 6px;
    background: #f5f8f6;
}

.client-request-detail.is-full {
    grid-column: 1 / -1;
}

.client-request-detail dt {
    margin-bottom: 4px;
    color: var(--muted);
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
}

.client-request-detail dd {
    margin: 0;
    overflow-wrap: anywhere;
}

.client-assignment-section {
    margin-top: 20px;
}

.client-assignment-section h3 {
    margin: 0 0 10px;
    font-size: 14px;
}

.client-assignment-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin: 0;
}

.client-assignment-details > div {
    padding: 12px;
    border: 1px solid var(--line);
    border-radius: 6px;
}

.client-assignment-details dt {
    color: var(--muted);
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
}

.client-assignment-details dd {
    margin: 4px 0;
    overflow-wrap: anywhere;
}

@media (max-width: 560px) {
    .client-request-details {
        grid-template-columns: 1fr;
    }

    .client-assignment-details {
        grid-template-columns: 1fr;
    }

    .client-request-detail.is-full {
        grid-column: auto;
    }
}
</style>
<?= $this->endSection() ?>
