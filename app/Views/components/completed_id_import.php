<dialog id="completed-id-import" class="modal" aria-labelledby="completed-id-title">
    <header class="modal-header">
        <h2 id="completed-id-title">Import completed IDs</h2>
        <button class="modal-close" type="button" data-modal-close aria-label="Close dialog">&times;</button>
    </header>
    <div class="modal-body">
        <?php if (session('open_modal') === 'completed-id-import' && session('error')): ?>
            <p role="alert"><?= esc(session('error')) ?></p>
            <?= view('components/completed_id_skipped') ?>
        <?php endif ?>
        <?php if ($windows === []): ?>
            <p>No registration window in your campus has reached its release date.</p>
        <?php else: ?>
            <form class="grid" method="post" action="<?= site_url('staff/my-task/completed-ids') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <p class="full">Import IDs already handed out. Each release is saved in your completed ID history only. No task assignment or ID Queue request is created.</p>
                <label class="full">Registration window
                    <select name="registration_link_id" required>
                        <option value="">Choose campus and school year</option>
                        <?php foreach ($windows as $window): ?>
                            <option value="<?= (int) $window['id'] ?>"><?= esc($window['campus']) ?> &middot; <?= esc($window['school_year']) ?> &middot; Release <?= esc($window['release_date']) ?> (#<?= (int) $window['id'] ?>)</option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label class="full">Excel (.xlsx) or CSV file · up to 1 MB
                    <input type="file" name="completed_ids" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                    <span class="muted">Excel supports up to <?= number_format(\App\Services\CompletedIdWorkbook::MAX_ROWS) ?> rows on one sheet. CSV supports <?= \App\Services\CompletedIdImport::MAX_ROWS ?> rows.</span>
                </label>
                <div class="full" id="printed-roster-options">
                    <label>Release date and time for printedID.xlsx (Manila)
                        <input type="datetime-local" name="roster_released_at" max="<?= date('Y-m-d\TH:i') ?>">
                    </label>
                    <p class="muted">Enter the actual handover time if the roster has no release dates. Each student is the receiver unless specified. Missing year and section are marked “Not provided”. Only matching campus rows are imported. Invalid, duplicate and existing records are skipped.</p>
                </div>
                <details class="full">
                    <summary>Using the completed ID template</summary>
                    <a href="<?= site_url('staff/my-task/completed-ids/template') ?>" download>Download CSV template</a>
                    <p class="muted">Save as UTF-8 CSV or Excel. Keep all headings. Middle name and email may be blank. Use YYYY-MM-DD HH:MM:SS in Manila time for released_at. Any invalid template row stops the import.</p>
                </details>
                <label class="full checkbox-label">
                    <input type="checkbox" name="consent" value="1" required>
                    <span>I confirm each student consented and each ID was handed to the named receiver, or to the student if no receiver is listed, at the recorded time.</span>
                </label>
                <div class="modal-footer full">
                    <button class="button secondary" type="button" data-modal-close>Cancel</button>
                    <button class="button">Import records</button>
                </div>
            </form>
            <script <?= csp_script_nonce() ?>>
                (() => {
                    const file = document.querySelector('#completed-id-import [name="completed_ids"]');
                    const options = document.getElementById('printed-roster-options');
                    const update = () => {
                        options.hidden = !/\.xlsx$/i.test(file.files[0]?.name || '');
                        options.querySelector('input').disabled = options.hidden;
                    };
                    file.addEventListener('change', update);
                    update();
                })();
            </script>
        <?php endif ?>
    </div>
</dialog>
