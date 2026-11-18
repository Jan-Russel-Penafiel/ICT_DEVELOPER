<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$logs = $logs ?? [];
$total = $total ?? 0;
$page = $page ?? 1;
$perPage = $perPage ?? 50;
$totalPages = $totalPages ?? 1;
$filters = $filters ?? [];
$modules = $modules ?? [];
$actions = $actions ?? [];
$users = $users ?? [];
$isAdminLevel = $isAdminLevel ?? false;
?>
<body data-admin-view="<?= $isAdminLevel ? 'true' : 'false' ?>">
<header class="page-heading">
    <div>
        <h1><?= $isAdminLevel ? 'Activity Logs' : 'My Activity' ?></h1>
        <p class="muted">
            <?php if ($isAdminLevel): ?>
                Track all activities performed by Superusers, ICT Director, MIS/MIT Chairpersons, and their staff.
            <?php else: ?>
                View your own activity history and track all actions you've performed in the system.
            <?php endif ?>
        </p>
    </div>
    <div class="row-actions">
        <a href="<?= site_url('staff/activity-logs/export' . ($filters ? '?' . http_build_query($filters) : '')) ?>" class="button">
            Export CSV
        </a>
    </div>
</header>

<form method="get" action="<?= site_url('staff/activity-logs') ?>" class="activity-filter-bar" aria-label="Activity log filters">
    <div class="filter-row-main">
        <label>
            Module
            <select name="module">
                <option value="">All modules</option>
                <?php foreach ($modules as $mod): ?>
                    <option value="<?= esc($mod['module']) ?>" <?= ($filters['module'] ?? '') === $mod['module'] ? 'selected' : '' ?>>
                        <?= esc(ucfirst(str_replace('_', ' ', $mod['module']))) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        
        <label>
            Action
            <select name="action">
                <option value="">All actions</option>
                <?php foreach ($actions as $act): ?>
                    <option value="<?= esc($act['action']) ?>" <?= ($filters['action'] ?? '') === $act['action'] ? 'selected' : '' ?>>
                        <?= esc(ucfirst($act['action'])) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        
        <?php if ($isAdminLevel): ?>
            <label>
                User
                <select name="user_id">
                    <option value="">All users</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= esc((string) $user['id']) ?>" <?= ($filters['user_id'] ?? '') === (string) $user['id'] ? 'selected' : '' ?>>
                            <?= esc($user['email'] ?? $user['username']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endif ?>
        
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
            <a href="<?= site_url('staff/activity-logs') ?>" class="button secondary">Clear</a>
        </div>
    </div>
</form>

<section class="table-workspace">
    <div class="table-toolbar">
        <div class="table-title">
            <h2>Activity Log Records</h2>
            <span class="table-count"><?= number_format($total) ?></span>
        </div>
        <div class="table-tools">
            <input 
                type="search" 
                class="table-search" 
                placeholder="Search description, user..." 
                data-table-search 
                data-target="activity-logs-table"
                value="<?= esc($filters['search'] ?? '') ?>"
            >
        </div>
    </div>
    
    <div class="table-wrap">
        <table id="activity-logs-table" class="data-table">
            <thead>
                <tr>
                    <th style="width: 140px;">Date & Time</th>
                    <th style="width: 180px;">User</th>
                    <th style="width: 100px;">Action</th>
                    <th style="width: 120px;">Module</th>
                    <th>Description</th>
                    <th style="width: 120px;">IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr class="empty-row">
                        <td colspan="6">No activity logs found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <span class="row-main"><?= esc(date('M d, Y', strtotime($log['created_at']))) ?></span>
                                <span class="row-detail"><?= esc(date('h:i A', strtotime($log['created_at']))) ?></span>
                            </td>
                            <td>
                                <span class="row-main"><?= esc($log['email'] ?? $log['username'] ?? 'Unknown') ?></span>
                                <?php if (!empty($log['username']) && !empty($log['email'])): ?>
                                    <span class="row-detail"><?= esc($log['username']) ?></span>
                                <?php endif ?>
                            </td>
                            <td>
                                <span class="chip chip-<?= esc(strtolower($log['action'])) ?>"><?= esc(ucfirst($log['action'])) ?></span>
                            </td>
                            <td><?= esc(ucfirst(str_replace('_', ' ', $log['module']))) ?></td>
                            <td>
                                <span class="log-description"><?= esc($log['description']) ?></span>
                                <?php if (!empty($log['record_id'])): ?>
                                    <span class="row-detail">Record ID: <?= esc((string) $log['record_id']) ?></span>
                                <?php endif ?>
                            </td>
                            <td>
                                <span class="row-detail"><?= esc($log['ip_address'] ?? 'N/A') ?></span>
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
                <a href="<?= site_url('staff/activity-logs?' . http_build_query(array_merge($filters, ['page' => $page - 1]))) ?>" class="button small">Previous</a>
            <?php endif ?>
            
            <?php
            $startPage = max(1, $page - 2);
            $endPage = min($totalPages, $page + 2);
            
            if ($startPage > 1): ?>
                <a href="<?= site_url('staff/activity-logs?' . http_build_query(array_merge($filters, ['page' => 1]))) ?>" class="button small outline">1</a>
                <?php if ($startPage > 2): ?>
                    <span class="pagination-ellipsis">...</span>
                <?php endif ?>
            <?php endif ?>
            
            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="button small"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= site_url('staff/activity-logs?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>" class="button small outline"><?= $i ?></a>
                <?php endif ?>
            <?php endfor ?>
            
            <?php if ($endPage < $totalPages): ?>
                <?php if ($endPage < $totalPages - 1): ?>
                    <span class="pagination-ellipsis">...</span>
                <?php endif ?>
                <a href="<?= site_url('staff/activity-logs?' . http_build_query(array_merge($filters, ['page' => $totalPages]))) ?>" class="button small outline"><?= $totalPages ?></a>
            <?php endif ?>
            
            <?php if ($page < $totalPages): ?>
                <a href="<?= site_url('staff/activity-logs?' . http_build_query(array_merge($filters, ['page' => $page + 1]))) ?>" class="button small">Next</a>
            <?php endif ?>
        </div>
    </nav>
<?php endif ?>

<style>
.activity-filter-bar {
    margin-bottom: 18px;
    padding: 14px 24px;
    border: 1px solid #e8f0eb;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 5px 13px rgba(21,35,30,.09);
}

.filter-row-main {
    display: grid;
    gap: 14px;
    align-items: end;
}

/* Admin view: 7 columns (with User filter) */
body[data-admin-view="true"] .filter-row-main {
    grid-template-columns: 1.2fr 1fr 1.2fr 1fr 1fr 0.8fr 1.3fr;
}

/* Staff view: 6 columns (without User filter) */
body[data-admin-view="false"] .filter-row-main {
    grid-template-columns: 1.2fr 1fr 1.1fr 1.1fr 0.9fr 1.4fr;
}

.activity-filter-bar label {
    display: grid;
    gap: 4px;
    color: #263a30;
    font-size: 10px;
    font-weight: 650;
    letter-spacing: 0;
    text-transform: none;
    min-width: 0;
}

.activity-filter-bar input,
.activity-filter-bar select {
    width: 100%;
    min-height: 34px;
    padding: 7px 10px;
    border: 1px solid #cbd7d0;
    border-radius: 7px;
    font-size: 12px;
}

.activity-filter-bar .filter-summary {
    display: grid;
    gap: 2px;
    min-height: 34px;
    padding: 4px 0;
    align-content: center;
    text-align: center;
}

.activity-filter-bar .filter-summary-label {
    color: #708077;
    font-size: 9px;
    font-weight: 650;
    letter-spacing: 0.02em;
    text-transform: uppercase;
}

.activity-filter-bar .filter-summary strong {
    font-size: 16px;
    color: #087b43;
    font-weight: 800;
}

.activity-filter-bar .filter-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    min-width: 160px;
}

.activity-filter-bar .filter-actions .button {
    min-height: 34px;
    padding: 7px 14px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    text-align: center;
    cursor: pointer;
}

.activity-filter-bar .filter-actions .button.secondary {
    border-color: #6e798c;
    background: #6e798c;
    color: #fff;
}

.activity-filter-bar .filter-actions .button.secondary:hover {
    border-color: #5a6475;
    background: #5a6475;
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

.chip-created {
    background: #d4f2df;
    color: #087b43;
}

.chip-updated {
    background: #dce9ff;
    color: #2563db;
}

.chip-deleted,
.chip-archived {
    background: #fee;
    color: #c63f3a;
}

.chip-viewed,
.chip-downloaded,
.chip-exported {
    background: #e8f0eb;
    color: #52645a;
}

.chip-approved {
    background: #d4f2df;
    color: #0a9f54;
}

.chip-rejected,
.chip-cancelled {
    background: #ffe5e3;
    color: #b42318;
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

@media (max-width: 850px) {
    .filter-row-main {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .activity-filter-bar .filter-summary,
    .activity-filter-bar .filter-actions {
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
    .filter-row-main {
        grid-template-columns: 1fr;
    }
    
    .activity-filter-bar .filter-summary,
    .activity-filter-bar .filter-actions {
        grid-column: span 1;
    }
    
    .activity-filter-bar .filter-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }
    
    .data-table {
        min-width: 850px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('[data-table-search]');
    
    if (searchInput) {
        let searchTimeout;
        
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            
            searchTimeout = setTimeout(() => {
                const searchValue = e.target.value.trim();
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
