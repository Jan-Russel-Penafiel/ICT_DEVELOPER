<?php if (staff_can('ict_director')): ?>
<?php
$binTitle = match ($queue) {
    'ids' => 'ID requests',
    'replacements' => 'Lost-ID replacements',
    'accounts' => 'Institutional accounts',
    'repairs' => 'ICT service requests',
    'resets' => 'Password reset tickets',
    'links' => 'ID registration links',
    'staff-accounts' => 'Staff accounts',
    'request-types' => 'Request types',
    default => 'Archived records',
};
?>
<button type="button" class="button outline" data-modal-open="recycle-bin" id="open-recycle-bin">Recycle Bin</button>
<style <?= csp_style_nonce() ?>>
    .page-heading:has(#open-recycle-bin){flex-wrap:wrap}
    #recycle-bin [hidden]{display:none}
    #recycle-bin .modal-header p{margin:4px 0 0}
    #recycle-bin .modal-close{flex:none}
    #recycle-bin .table-wrap{max-height:50dvh;overflow-y:auto;border:1px solid var(--line);border-radius:8px}
    #recycle-bin .data-table{min-width:0;table-layout:fixed}
    #recycle-bin th{position:sticky;top:0;background:var(--canvas)}
    #recycle-bin td{vertical-align:middle;overflow-wrap:anywhere}
    #recycle-bin :is(th,td):last-child{width:98px;text-align:right}
    #recycle-bin .row-detail{margin-top:4px}
    #bin-status{margin:0;padding:28px 12px;text-align:center;background:var(--canvas);border-radius:8px}
    #bin-pagination{align-items:center;justify-content:space-between}
    #recycle-bin .modal-footer{grid-template-columns:1fr}
</style>
<dialog class="modal" id="recycle-bin" aria-labelledby="bin-title" aria-describedby="bin-context">
    <header class="modal-header">
        <div>
            <h2 id="bin-title">Recycle Bin</h2>
            <p class="muted" id="bin-context"><?= esc($binTitle) ?></p>
        </div>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">&times;</button>
    </header>
    <div class="modal-body grid">
        <?php if ($queue === 'accounts'): ?>
            <label class="full">Record type
                <select id="bin-source">
                    <option value="accounts">Institutional email requests</option>
                    <option value="individuals">Individual accounts</option>
                    <option value="batches">Account batches</option>
                </select>
            </label>
        <?php endif ?>
        <div class="full">
            <p class="muted" role="status" id="bin-status"></p>
            <div class="table-wrap" id="bin-list" hidden>
                <table class="data-table" aria-label="Archived records">
                    <thead><tr><th scope="col">Record</th><th scope="col">Action</th></tr></thead>
                    <tbody id="bin-records"></tbody>
                </table>
            </div>
        </div>
        <template id="bin-row">
            <tr>
                <td><strong class="row-main"></strong><span class="row-detail"></span></td>
                <td>
                    <form method="post">
                        <?= csrf_field() ?>
                        <button class="button small" type="submit">Restore</button>
                    </form>
                </td>
            </tr>
        </template>
        <nav class="row-actions full" id="bin-pagination" aria-label="Archived records pages" hidden>
            <span class="muted" id="bin-page" aria-live="polite"></span>
            <div class="row-actions">
                <button class="button small outline" type="button" id="bin-prev" hidden>Previous</button>
                <button class="button small outline" type="button" id="bin-next" hidden>Next</button>
            </div>
        </nav>
        <div class="modal-footer full">
            <button type="button" class="button secondary" data-modal-close>Close</button>
        </div>
    </div>
</dialog>
<script <?= csp_script_nonce() ?>>
(() => {
    const source = document.getElementById('bin-source');
    const list = document.getElementById('bin-list');
    const records = document.getElementById('bin-records');
    const status = document.getElementById('bin-status');
    const pagination = document.getElementById('bin-pagination');
    const pageLabel = document.getElementById('bin-page');
    const prev = document.getElementById('bin-prev');
    const next = document.getElementById('bin-next');
    const base = <?= json_encode(site_url('staff/recycle-bin'), JSON_HEX_TAG) ?>;
    let page = 1;
    let sequence = 0;
    async function load(number) {
        const current = ++sequence;
        const queue = source?.value ?? <?= json_encode($queue, JSON_HEX_TAG) ?>;
        page = number;
        records.replaceChildren();
        list.hidden = pagination.hidden = true;
        status.hidden = false;
        status.textContent = 'Loading archived records...';
        try {
            const response = await fetch(base + '/' + queue + '?page=' + page, {
                cache: 'no-store',
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (current !== sequence) return;
            for (const row of data.rows) {
                const tr = document.getElementById('bin-row').content.firstElementChild.cloneNode(true);
                const form = tr.querySelector('form');
                form.action = base + '/' + queue + '/' + row.id + '/restore';
                const label = row.record_label || 'Record #' + row.id;
                tr.querySelector('.row-main').textContent = label;
                tr.querySelector('.row-detail').textContent = '#' + row.id + ' · Deleted ' + row.deleted_at;
                form.querySelector('button').setAttribute('aria-label', 'Restore ' + label);
                records.append(tr);
            }
            status.hidden = data.rows.length > 0;
            status.textContent = status.hidden ? '' : 'No archived records.';
            list.hidden = !status.hidden;
            list.scrollTop = 0;
            pageLabel.textContent = 'Page ' + page;
            prev.hidden = page === 1;
            next.hidden = !data.more;
            pagination.hidden = prev.hidden && next.hidden;
        } catch {
            if (current === sequence) status.textContent = 'Could not load records. Close and reopen to retry.';
        }
    }
    document.getElementById('open-recycle-bin').addEventListener('click', () => load(1));
    source?.addEventListener('change', () => load(1));
    prev.addEventListener('click', () => load(page - 1));
    next.addEventListener('click', () => load(page + 1));
})();
</script>
<?php endif ?>
