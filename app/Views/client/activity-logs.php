<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$logs = $logs ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$perPage = $perPage ?? 30;
$totalPages = $totalPages ?? 1;
$filters = $filters ?? [];
$modules = $modules ?? [];
$actions = $actions ?? [];
$query = static fn (array $changes = []): string => http_build_query(array_merge($filters, $changes));
?>
<div class="activity-log-page" data-admin-view="false">
<header class="page-heading">
    <div>
        <h1>My Activity</h1>
        <p class="muted">View your own activity history and track actions recorded for your account.</p>
    </div>
</header>

<form method="get" action="<?= site_url('client/activity-logs') ?>" class="panel filter-bar" aria-label="Activity log filters">
    <label>
        Module
        <select name="module">
            <option value="">All modules</option>
            <?php foreach ($modules as $module): ?>
                <option value="<?= esc($module['module']) ?>" <?= ($filters['module'] ?? '') === $module['module'] ? 'selected' : '' ?>>
                    <?= esc(ucfirst(str_replace('_', ' ', $module['module']))) ?>
                </option>
            <?php endforeach ?>
        </select>
    </label>
    <label>
        Action
        <select name="action">
            <option value="">All actions</option>
            <?php foreach ($actions as $action): ?>
                <option value="<?= esc($action['action']) ?>" <?= ($filters['action'] ?? '') === $action['action'] ? 'selected' : '' ?>>
                    <?= esc(ucfirst($action['action'])) ?>
                </option>
            <?php endforeach ?>
        </select>
    </label>
    <label>
        Date From
        <input type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '') ?>">
    </label>
    <label>
        Date To
        <input type="date" name="date_to" value="<?= esc($filters['date_to'] ?? '') ?>">
    </label>
    <div class="filter-summary">
        <span class="filter-summary-label">Total Logs</span>
        <strong><?= number_format($total) ?></strong>
    </div>
    <div class="filter-actions">
        <button type="submit" class="button">Apply</button>
        <a href="<?= site_url('client/activity-logs') ?>" class="button secondary">Reset</a>
    </div>
</form>

<section class="table-workspace" aria-labelledby="activity-records-title">
    <div class="table-toolbar">
        <div class="table-title">
            <h2 id="activity-records-title">Activity Log Records</h2>
            <span class="table-count"><?= number_format($total) ?></span>
        </div>
        <div class="table-tools">
            <div class="table-toolbar-actions">
                <a href="<?= site_url('client/activity-logs/export' . ($filters ? '?' . $query() : '')) ?>" class="button">Export CSV</a>
            </div>
            <input
                type="search"
                class="table-search"
                placeholder="Search activity..."
                data-table-search
                value="<?= esc($filters['search'] ?? '') ?>"
            >
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 180px;">Date</th>
                    <th style="width: 110px;">Action</th>
                    <th style="width: 140px;">Module</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($logs === []): ?>
                    <tr class="empty-row">
                        <td colspan="4">No activity logs found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= esc(format_manila_datetime($log['created_at'] ?? '')) ?></td>
                            <td><span class="chip chip-<?= esc(strtolower((string) ($log['action'] ?? ''))) ?>"><?= esc(ucfirst((string) ($log['action'] ?? 'Activity'))) ?></span></td>
                            <td><?= esc(ucfirst(str_replace('_', ' ', (string) ($log['module'] ?? '')))) ?></td>
                            <td>
                                <span class="log-description"><?= esc($log['description'] ?? '') ?></span>
                                <?php if (! empty($log['record_id'])): ?>
                                    <span class="row-detail">Record ID: <?= esc((string) $log['record_id']) ?></span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Activity logs pagination">
        <div class="pagination-info">
            Showing <?= number_format(($page - 1) * $perPage + 1) ?> to <?= number_format(min($page * $perPage, $total)) ?> of <?= number_format($total) ?> logs
        </div>
        <div class="pagination-controls">
            <?php if ($page > 1): ?>
                <a href="<?= site_url('client/activity-logs?' . $query(['page' => $page - 1])) ?>" class="button small">Previous</a>
            <?php endif ?>

            <?php
            $startPage = max(1, $page - 2);
            $endPage = min($totalPages, $page + 2);

            if ($startPage > 1): ?>
                <a href="<?= site_url('client/activity-logs?' . $query(['page' => 1])) ?>" class="button small outline">1</a>
                <?php if ($startPage > 2): ?>
                    <span class="pagination-ellipsis">...</span>
                <?php endif ?>
            <?php endif ?>

            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="button small"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= site_url('client/activity-logs?' . $query(['page' => $i])) ?>" class="button small outline"><?= $i ?></a>
                <?php endif ?>
            <?php endfor ?>

            <?php if ($endPage < $totalPages): ?>
                <?php if ($endPage < $totalPages - 1): ?>
                    <span class="pagination-ellipsis">...</span>
                <?php endif ?>
                <a href="<?= site_url('client/activity-logs?' . $query(['page' => $totalPages])) ?>" class="button small outline"><?= $totalPages ?></a>
            <?php endif ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= site_url('client/activity-logs?' . $query(['page' => $page + 1])) ?>" class="button small">Next</a>
            <?php endif ?>
        </div>
    </nav>
<?php endif ?>
</div>

<style <?= csp_style_nonce() ?>>
.activity-log-page[data-admin-view="false"] .filter-bar {
    display: grid;
    grid-template-columns: 1fr 1fr 0.9fr 0.9fr auto auto;
    gap: 10px;
    align-items: end;
}

.filter-bar label {
    flex: unset;
    min-width: 0;
}

.filter-bar .filter-summary {
    flex: unset;
    min-width: 120px;
}

.filter-bar .filter-actions {
    flex: unset;
    min-width: 180px;
}

.chip {
    display: inline-flex;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.chip-created,
.chip-approved {
    background: #d4f2df;
    color: #087b43;
}

.chip-updated {
    background: #dce9ff;
    color: #2563db;
}

.chip-deleted,
.chip-archived,
.chip-rejected,
.chip-cancelled {
    background: #ffe5e3;
    color: #b42318;
}

.chip-viewed,
.chip-downloaded,
.chip-exported {
    background: #e8f0eb;
    color: #52645a;
}

.chip-assigned {
    background: #f5e6ff;
    color: #7c3aed;
}

.chip-completed {
    background: #ccf0eb;
    color: #0d9488;
}

.log-description {
    display: block;
    line-height: 1.4;
}

.pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 20px;
    padding: 16px 24px;
    background: #fff;
    border: 1px solid #e0ebe5;
    border-radius: 8px;
}

.pagination-info {
    color: var(--muted);
    font-size: 12px;
}

.pagination-controls {
    display: flex;
    align-items: center;
    gap: 6px;
}

.pagination-ellipsis {
    padding: 0 4px;
    color: var(--muted);
    font-size: 12px;
}

@media (max-width: 1200px) {
    .activity-log-page[data-admin-view="false"] .filter-bar {
        grid-template-columns: repeat(3, 1fr);
    }

    .filter-bar .filter-summary {
        grid-column: 1;
    }

    .filter-bar .filter-actions {
        grid-column: 2 / -1;
    }
}

@media (max-width: 850px) {
    .activity-log-page[data-admin-view="false"] .filter-bar {
        grid-template-columns: repeat(2, 1fr);
    }

    .filter-bar .filter-summary,
    .filter-bar .filter-actions {
        grid-column: span 2;
    }

    .pagination {
        flex-direction: column;
        align-items: flex-start;
    }

    .pagination-controls {
        width: 100%;
        flex-wrap: wrap;
    }
}

@media (max-width: 520px) {
    .activity-log-page[data-admin-view="false"] .filter-bar {
        grid-template-columns: 1fr;
    }

    .filter-bar label,
    .filter-bar .filter-summary,
    .filter-bar .filter-actions {
        grid-column: span 1;
    }

    .data-table {
        min-width: 850px;
    }
}
</style>

<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('[data-table-search]');

    if (searchInput) {
        let searchTimeout;

        searchInput.addEventListener('input', (event) => {
            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(() => {
                const searchValue = event.target.value.trim();
                const url = new URL(window.location.href);

                if (searchValue) {
                    url.searchParams.set('search', searchValue);
                } else {
                    url.searchParams.delete('search');
                }

                url.searchParams.delete('page');
                window.location.href = url.toString();
            }, 500);
        });
    }
});
</script>
<?= $this->endSection() ?>
