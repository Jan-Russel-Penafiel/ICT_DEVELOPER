<?php
// Keep the blank columns in printedID.xlsx so the formula bar uses the same letters.
$columns = [
    'first_name' => 'FIRST NAME', 'middle_name' => 'MIDDLE INITIAL', 'last_name' => 'LASTNAME',
    'student_no' => 'ID NUMBER', 'campus' => 'CAMPUS', 'program_strand' => 'COURSE',
    'photo' => 'PHOTO', 'signature' => 'SIGNATURE', 'status' => 'STATUS', 'birthday' => 'BIRTHDAY',
    'email' => 'EMAIL ADDRESS', 'contact_no' => 'CONTACT NUMBER', 'address' => 'ADDRESS',
    'contact_person' => 'CONTACT PERSON', 'contact_no_2' => 'CONTACT NUMBER 2',
    'extension' => 'EXTENSION', 'full_name' => 'FULLNAME', 'qr' => 'QR',
];
$additional = array_intersect_key([
    'year_level' => 'YEAR LEVEL', 'section' => 'SECTION', 'received_by' => 'RECEIVED BY', 'released_at' => 'RELEASED AT',
], $preview['columns'] ?? []);
$columns = array_pad($columns + $additional, 21, null);
$activeTab = $preview['tab'] ?? ($source['tab'] ?? '');
$editor = staff_can(...\App\Services\GoogleIdAccess::EDIT_GROUPS);
?>
<dialog class="modal modal-wide" id="id-sheet-open" aria-labelledby="id-sheet-open-title">
    <header class="modal-header">
        <h2 id="id-sheet-open-title">Open a Google Sheet</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">&times;</button>
    </header>
    <div class="modal-body">
        <?php if (! empty($googlePaused) && $sheetError === \App\Services\GoogleIdAccess::RETRY): ?>
            <p><?= esc($sheetError) ?></p>
            <div class="modal-footer">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <a class="button" href="<?= site_url('staff/ids') ?>">Retry</a>
            </div>
        <?php elseif (! $googleConnected || ! empty($googlePaused)): ?>
            <form method="post" action="<?= site_url('staff/ids/google/connect') ?>">
                <?= csrf_field() ?>
                <p><?= $editor ? 'Connect a Google account with Editor access to the registration spreadsheet. Approve Google Sheets editing when prompted.' : 'Connect a Google account that has access to the registration spreadsheet.' ?></p>
                <div class="modal-footer">
                    <button type="button" class="button secondary" data-modal-close>Cancel</button>
                    <button class="button"><?= $googleConnected ? 'Reconnect Google' : 'Connect Google Sheets' ?></button>
                </div>
            </form>
        <?php else: ?>
        <?php
        $retryOpen = session('open_modal') === 'id-sheet-open' && session('error');
        $windows = array_column($registrationLinks, null, 'id');
        $savedSheets = array_values(array_filter($savedSheets ?? [], static fn ($item) => isset($windows[$item['linkId']])));
        $selected = $retryOpen ? (int) old('registration_link_id') : ($source['linkId'] ?? null);
        ?>
        <form id="id-sheet-open-form" method="post" class="grid" action="<?= site_url('staff/ids/google/open') ?>">
            <?= csrf_field() ?>
            <?php if ($retryOpen): ?><p class="notice error full" role="alert"><?= esc(session('error')) ?></p><?php endif ?>
            <?php if (! empty($savedSheets)): ?>
                <div class="sheet-fields full">
                    <label>Saved spreadsheets
                        <select data-saved-sheets>
                            <option value="">Choose a saved spreadsheet</option>
                            <?php foreach ($savedSheets as $index => $saved): ?>
                                <?php
                                $window = $windows[$saved['linkId']];
                                $label = $saved['title'] ?? ($saved['sheet'] === '' ? 'Linked form' : 'Sheet …' . substr($saved['sheet'], -8));
                                $current = ! $retryOpen && $saved['linkId'] === $selected && $saved['sheet'] === ($source['sheet'] ?? null)
                                    && $saved['tab'] === ($source['tab'] ?? null);
                                ?>
                                <option value="<?= $index + 1 ?>" data-window="<?= (int) $saved['linkId'] ?>"
                                        data-sheet="<?= esc($saved['sheet'], 'attr') ?>" data-tab="<?= esc($saved['tab'], 'attr') ?>"
                                        <?= $current ? 'selected' : '' ?>>
                                    <?= esc($label . ' · ' . $window['campus'] . ' · ' . $window['school_year'] . ' · ' . ($saved['tab'] ?: 'First tab')) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </label>
                    <button type="button" class="button secondary" data-add-sheet>Add another sheet</button>
                </div>
            <?php endif ?>
            <label class="full">Registration window
                <select name="registration_link_id" required>
                    <option value="">Select campus and school year</option>
                    <?php foreach ($registrationLinks as $window): ?>
                        <option value="<?= (int) $window['id'] ?>" <?= (int) $window['id'] === $selected ? 'selected' : '' ?>>
                            <?= esc($window['campus'] . ' · ' . $window['school_year'] . ' · ' . $window['release_date']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Spreadsheet URL or ID
                <input name="spreadsheet" maxlength="512" placeholder="Use the form’s linked sheet" value="<?= $retryOpen ? old('spreadsheet') : esc($source['sheet'] ?? '') ?>">
            </label>
            <label>Worksheet name
                <input name="worksheet" maxlength="100" placeholder="First tab" value="<?= $retryOpen ? old('worksheet') : esc($source['tab'] ?? '') ?>">
            </label>
            <p class="muted full">Open a spreadsheet shared with your connected Google account, or leave the URL blank for the form’s linked sheet. The portal saves each readable roster and its last worksheet.</p>
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button class="button">Open sheet</button>
            </div>
        </form>
        <?php endif ?>
    </div>
</dialog>
<?php if ($googleConnected): ?>
<div class="sheet-controls sheet-navigation">
    <?php if ($tabs): ?>
        <form method="post" id="id-sheet-switch" action="<?= site_url('staff/ids/google/open') ?>" hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="registration_link_id" value="<?= (int) $source['linkId'] ?>">
            <input type="hidden" name="spreadsheet" value="<?= esc($source['sheet']) ?>">
        </form>
    <?php endif ?>
    <nav aria-label="ID worksheets">
        <?php if ($source && ! $tabs): ?>
            <a href="<?= site_url('staff/ids') ?>"><?= esc($activeTab ?: 'Google Sheets') ?></a>
        <?php endif ?>
        <?php foreach ($tabs as $sheetId => $tabName): ?>
            <button type="submit" form="id-sheet-switch" name="worksheet" value="<?= esc($tabName) ?>"
                    data-sheet-tab="<?= (int) $sheetId ?>" <?= ! empty($googlePaused) ? 'disabled' : '' ?> <?= ! $queueView && $activeTab === $tabName ? 'aria-current="page"' : '' ?>><?= esc($tabName) ?></button>
        <?php endforeach ?>
    </nav>
    <div class="row-actions sheet-account">
        <?php if (! empty($googlePaused)): ?>
            <?php if ($sheetError === \App\Services\GoogleIdAccess::REAUTHORIZE): ?>
                <button type="button" class="button small" data-modal-open="id-sheet-open">Reconnect Google</button>
            <?php else: ?>
                <a class="button small outline" href="<?= site_url('staff/ids') ?>">Retry</a>
            <?php endif ?>
        <?php endif ?>
        <?php if ($editor && $preview && ! $sheetEditing && empty($googlePaused)): ?>
            <form method="post" action="<?= site_url('staff/ids/google/connect') ?>"
                  <?= ! $sheetError && ! session('error') && session('id_sheet_edit_prompt') !== (int) auth()->id() ? 'data-google-upgrade' : '' ?>>
                <?= csrf_field() ?>
                <button class="button small">Allow Google Sheets editing</button>
            </form>
        <?php endif ?>
        <form method="post" action="<?= site_url('staff/ids/google/disconnect') ?>">
            <?= csrf_field() ?>
            <button class="button small outline">Disconnect Google</button>
        </form>
    </div>
</div>
<?php endif ?>
<?php if ($sheetError): ?><p role="alert" class="notice error"><?= esc($sheetError) ?></p><?php endif ?>
<?php if ($preview): ?>
    <?php
    $total = count($preview['rows']);
    $campusName = array_column($registrationLinks, 'campus', 'id')[$source['linkId']] ?? '';
    ?>
    <section class="table-workspace id-sheet" data-window="<?= (int) $source['linkId'] ?>"
             data-sync-url="<?= site_url('staff/ids/google/sync') ?>" data-scope="<?= esc($preview['scope']) ?>"
             data-preview="<?= esc($preview['fingerprint']) ?>">
        <header class="table-toolbar">
            <div class="table-title">
                <h2><?= esc($campusName) ?> · <?= esc(($preview['title'] ?? '') ?: 'Google Sheets') ?> · <?= esc($activeTab) ?></h2>
                <span class="table-count"><?= $total ?> campus rows</span>
                <span class="sheet-live" data-live role="status">Connecting…</span>
            </div>
            <div class="table-tools">
                <?= view('components/id_sheet_legend', ['canHighlight' => $sheetEditing]) ?>
                <input type="search" class="table-search" data-sheet-search aria-label="Search worksheet" placeholder="Search worksheet">
                <a class="button small outline" href="<?= site_url('staff/ids') ?>">Refresh</a>
            </div>
        </header>
        <?php if ($sheetEditing): ?>
            <form class="sheet-edit-bar" data-sheet-editor data-limit="<?= \App\Services\GoogleIdSheet::MAX_EDITS ?>"
                  data-print-limit="<?= \App\Services\GoogleIdSheet::MAX_PRINT_ROWS ?>" method="post" action="<?= site_url('staff/ids/google/edit') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="preview" value="<?= esc($preview['fingerprint']) ?>">
                <span class="sheet-edit-help">Alt-click for one cell. Shift-click a column heading to select the column.</span>
                <output data-edit-count aria-live="polite">No changes</output>
                <button type="button" class="button small outline" data-discard disabled>Discard changes</button>
                <button type="submit" class="button small" data-save disabled>Save to Google Sheets</button>
                <span role="alert" data-edit-error hidden></span>
            </form>
            <dialog class="modal" data-save-status aria-labelledby="sheet-save-title" aria-describedby="sheet-save-selection">
                <header class="modal-header">
                    <div>
                        <h2 id="sheet-save-title">Save to Google Sheets</h2>
                        <p id="sheet-save-selection" class="muted" data-save-selection></p>
                    </div>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">&times;</button>
                </header>
                <div class="modal-body">
                    <form class="grid" method="dialog">
                        <label class="full">Print status
                            <select name="print_status" required data-save-color>
                                <option value="">Select print status</option>
                                <?php foreach (\App\Services\IdPrintStatus::COLORS as $color => $status): ?>
                                    <option value="<?= $color ?>"><?= $status === 'printed' ? 'Yellow' : 'Sky Blue' ?> – <?= esc(\App\Services\IdPrintStatus::LABELS[$status]) ?></option>
                                <?php endforeach ?>
                            </select>
                        </label>
                        <div class="modal-footer full">
                            <button type="button" class="button secondary" data-modal-close>Cancel</button>
                            <button type="submit" class="button">Save</button>
                        </div>
                    </form>
                </div>
            </dialog>
        <?php endif ?>
        <?= view('components/id_sheet_toolbar') ?>
        <div class="sheet-scroll">
            <table aria-label="Google Sheets campus ID roster" data-roster>
                <thead><tr>
                    <th scope="col">Row</th>
                    <?php foreach ($columns as $key => $heading): ?>
                        <?php if ($heading === null): ?>
                            <th scope="col" data-field="" aria-label="Blank column"></th>
                            <?php continue ?>
                        <?php endif ?>
                        <?php $editable = $sheetEditing && isset($preview['columns'][$key]) && in_array($key, \App\Services\GoogleIdSheet::EDITABLE, true); ?>
                        <th scope="col" data-field="<?= $key ?>" <?= $editable ? 'data-editable' : '' ?> <?= $key === 'status' || isset($preview['columns'][$key]) ? 'data-mapped' : '' ?>><button type="button" class="sheet-sort" title="Sort by <?= esc($heading) ?>"><?= esc($heading) ?></button></th>
                    <?php endforeach ?>
                    <?php if ($canCreateRequest): ?><th scope="col" data-create>Request</th><?php endif ?>
                </tr></thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="sheet-controls">
            <span class="muted"><?= $sheetEditing ? 'Double-click to edit · Tab moves across · Enter moves down · ' : '' ?><?= esc($preview['link']['school_year']) ?> · <span data-outside><?= $preview['outside'] ?></span> other campus rows hidden</span>
            <div class="row-actions">
                <button type="button" class="button small outline" data-previous>Previous</button>
                <output data-page aria-live="polite"></output>
                <button type="button" class="button small outline" data-next>Next</button>
            </div>
        </div>
        <script type="application/json" id="roster-values" <?= csp_script_nonce() ?>><?= json_encode($preview['rows'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
    </section>
    <?= view('components/completed_id_skipped') ?>
    <?php if ($total && staff_can(...\App\Services\CompletedIdImport::GROUPS) && ! empty($preview['link']['release_date']) && $preview['link']['release_date'] <= date('Y-m-d')): ?>
        <details class="sheet-settings">
            <summary>Import released IDs into Completed Tasks</summary>
            <form method="post" action="<?= site_url('staff/ids/google/import') ?>" class="sheet-fields">
                <?= csrf_field() ?>
                <input type="hidden" name="preview" value="<?= esc($preview['fingerprint']) ?>">
                <label>Handover time (Manila) for rows without a release time
                    <input type="datetime-local" name="roster_released_at" max="<?= date('Y-m-d\TH:i') ?>">
                </label>
                <label class="checkbox-label"><input type="checkbox" name="consent" value="1" required>
                    I confirm consent and release for all <span data-import-count><?= $total ?></span> campus rows, including rows outside this search or page.
                </label>
                <button class="button">Import released IDs</button>
            </form>
            <p class="muted">Existing students are skipped. If Received by is blank, the student is recorded as the receiver.</p>
        </details>
    <?php endif ?>
<?php endif ?>
