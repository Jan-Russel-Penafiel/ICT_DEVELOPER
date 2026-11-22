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

<form method="get" action="<?= site_url('staff/activity-logs') ?>" class="panel filter-bar" aria-label="Activity log filters">
    <label>
        Module
        <select name="module" data-select2>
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
        <select name="action" data-select2>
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
            <select name="user_id" data-select2>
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
        <a href="<?= site_url('staff/activity-logs') ?>" class="button secondary">Reset</a>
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
/* Activity Logs specific filter bar - single row layout */
body[data-admin-view="true"] .filter-bar {
    display: grid;
    grid-template-columns: 1fr 1fr 1.2fr 0.9fr 0.9fr auto auto;
    gap: 10px;
    align-items: end;
    flex-wrap: nowrap;
}

body[data-admin-view="false"] .filter-bar {
    display: grid;
    grid-template-columns: 1fr 1fr 0.9fr 0.9fr auto auto;
    gap: 10px;
    align-items: end;
    flex-wrap: nowrap;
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

@media (max-width: 1200px) {
    body[data-admin-view="true"] .filter-bar,
    body[data-admin-view="false"] .filter-bar {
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
    body[data-admin-view="true"] .filter-bar,
    body[data-admin-view="false"] .filter-bar {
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
    body[data-admin-view="true"] .filter-bar,
    body[data-admin-view="false"] .filter-bar {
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
