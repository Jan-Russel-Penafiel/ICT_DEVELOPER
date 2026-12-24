<dialog id="completed-id-tasks" class="modal modal-wide" aria-labelledby="completed-id-tasks-title">
    <header class="modal-header">
        <h2 id="completed-id-tasks-title">ID Tasks</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close ID tasks">&times;</button>
    </header>
    <div class="modal-body">
        <?php if (session('print_notice')): ?>
            <p role="status"><?= esc(session('print_notice')) ?></p>
        <?php endif ?>
        <?php if (session('open_modal') === 'completed-id-tasks' && session('success')): ?>
            <p role="status"><?= esc(session('success')) ?></p>
            <?= view('components/completed_id_skipped') ?>
        <?php endif ?>
        <?= view('components/task_print_controls', ['prefix' => 'id-', 'dateFilter' => 'all', 'disabled' => $completedIds === []]) ?>
        <section class="table-workspace">
            <header class="table-toolbar">
                <div class="table-title">
                    <h3>Completed IDs</h3>
                    <span class="table-count" data-table-count="completed-ids-table"><?= count($completedIds) ?> shown</span>
                </div>
                <div class="table-tools">
                    <input type="search" class="table-search" data-table-search="completed-ids-table"
                           placeholder="Search ID tasks" aria-label="Search ID tasks" maxlength="300">
                    <?php if (isset($importWindows)): ?>
                        <button type="button" class="button" data-modal-open="completed-id-import" aria-haspopup="dialog">Import completed IDs</button>
                    <?php endif ?>
                </div>
            </header>
            <div class="table-wrap">
                <table class="data-table" id="completed-ids-table" aria-labelledby="completed-id-tasks-title">
                    <thead>
                        <tr><th>Reference</th><th>Student</th><th>Campus</th><th>Status</th><th>Completed</th><th class="id-task-actions">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($completedIds as $record): ?>
                        <?php $taskTime = strtotime($record['printed_at'] ?? $record['released_at'] ?? $record['assigned_at']); ?>
                        <tr data-date="<?= date('Y-m-d', $taskTime) ?>" data-week="<?= date('o-\WW', $taskTime) ?>"
                            <?php if (isset($record['history_key'])): ?>data-request-type="completed_id" data-request-id="<?= esc($record['history_key'], 'attr') ?>"<?php endif ?>>
                            <td>
                                <a class="row-main" href="<?= esc(staff_task_reference_url($record, true)) ?>"><?= esc($record['request_no']) ?></a>
                            </td>
                            <td>
                                <span class="row-main"><?= esc($record['client_name']) ?></span>
                                <span class="row-detail"><?= esc($record['contact_number']) ?></span>
                            </td>
                            <td><?= esc($record['office']) ?></td>
                            <td><span class="chip chip-<?= esc(strtolower($record['status'])) ?>"><?= esc(ucfirst($record['status'])) ?></span></td>
                            <td><?= esc(format_manila_datetime($record['printed_at'] ?? $record['released_at'] ?? $record['assigned_at'])) ?></td>
                            <td class="id-task-actions">
                                <button type="button" class="button small outline" aria-haspopup="dialog"
                                        data-modal-open="id-task-details" data-id-details="<?= esc(staff_id_task_details_url($record)) ?>">View Details</button>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <tr class="empty-row" <?= $completedIds !== [] ? 'hidden' : '' ?>>
                        <td colspan="6"><?= $completedIds === [] ? 'No completed ID tasks yet.' : 'No matching ID tasks.' ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</dialog>
<section id="id-tasks-report">
    <div class="print-header">
        <h1>My ID Tasks Report</h1>
        <p>Printed by <?= esc($reportName) ?></p>
        <p>Generated on <?= date('F d, Y h:i A') ?></p>
        <p id="id-print-filter-info"></p>
    </div>
</section>
<?php if (isset($importWindows)): ?>
    <?= view('components/completed_id_import', ['windows' => $importWindows]) ?>
    <?php if (session('open_modal') === 'completed-id-import'): ?>
        <script <?= csp_script_nonce() ?>>
            // The layout opens the import dialog next. Keep its parent available on Cancel.
            document.getElementById('completed-id-tasks').showModal();
        </script>
    <?php endif ?>
<?php endif ?>
<style <?= csp_style_nonce() ?>>
    #id-tasks-report { display: none; }
    #completed-id-tasks .filter-print-controls { margin-bottom: 14px; justify-content: flex-end; flex-wrap: wrap; }
    #completed-id-tasks .date-picker-container { max-width: 100%; }
    #completed-id-tasks .date-picker-input { min-width: 0; }
    @media print {
        #id-tasks-report:has(table) { display: block; }
        #id-tasks-report:has(table) ~ .table-workspace { display: none !important; }
        #id-tasks-report table { min-width: 0; table-layout: fixed; }
        #id-tasks-report :is(th, td, .row-main, .row-detail) { white-space: normal; overflow-wrap: anywhere; }
        #id-tasks-report thead { display: table-header-group; }
    }
    #completed-id-tasks .table-title h3 { margin: 0; font-size: 14px; }
    #completed-id-tasks .table-tools .button { flex: none; }
    #completed-id-import .checkbox-label { align-items: flex-start; margin: 0; line-height: 1.5; cursor: pointer; }
    #completed-id-import .checkbox-label input[type="checkbox"] { margin-top: 2px; }
    #completed-id-import .grid > label { min-width: 0; }
    #completed-id-import .grid :is(input[type="file"], select) { min-width: 0; max-width: 100%; }
    @media (max-width: 760px) {
        #completed-id-tasks .table-toolbar, #completed-id-tasks .table-tools { flex-direction: column; align-items: stretch; }
        #completed-id-tasks .table-tools .table-search { flex: none; width: 100%; min-width: 0; }
    }
</style>
