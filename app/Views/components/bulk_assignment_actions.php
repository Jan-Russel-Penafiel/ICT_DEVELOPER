<?php
$tableId = $tableId ?? '';
$formId = $formId ?? '';
$requestType = $requestType ?? '';
if ($tableId === '' || $formId === '' || $requestType === '') {
    return;
}
?>
<form id="<?= esc($formId) ?>" method="post" action="<?= site_url('staff/task-assignment/bulk') ?>" class="bulk-request-actions" data-bulk-assignment-form data-table-id="<?= esc($tableId) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="request_type" value="<?= esc($requestType) ?>">
    <label>
        <select name="risk_level" data-bulk-risk aria-label="Risk level" required>
            <option value="">Choose risk...</option>
            <option value="high">High — assign supervisor</option>
            <option value="low">Low — mark risk only</option>
        </select>
    </label>
    <label data-bulk-assignee-field hidden>
        <select name="assigned_to_user_id" data-bulk-assignee aria-label="Assign supervisor" disabled>
            <option value="">Choose risk level first...</option>
        </select>
    </label>
    <label data-bulk-notes-field hidden>
        <input name="assignment_notes" aria-label="Assignment notes" maxlength="1000" data-bulk-notes disabled>
    </label>
    <small class="error" data-bulk-assignment-error role="status" hidden></small>
    <button class="button small" type="submit" disabled>Apply assignment</button>
</form>
<script <?= csp_script_nonce() ?>>
(() => {
    const form = document.getElementById('<?= esc($formId) ?>');
    const initialize = () => {
        if (!form || form.dataset.initialized === 'true') return;
        form.dataset.initialized = 'true';
        const table = document.getElementById(form.dataset.tableId);
        if (!table) return;

        const risk = form.querySelector('[data-bulk-risk]');
        const assigneeField = form.querySelector('[data-bulk-assignee-field]');
        const assignee = form.querySelector('[data-bulk-assignee]');
        const notesField = form.querySelector('[data-bulk-notes-field]');
        const notes = form.querySelector('[data-bulk-notes]');
        const error = form.querySelector('[data-bulk-assignment-error]');
        const updateSelection = () => {
        const checkboxes = Array.from(table.querySelectorAll('[data-bulk-checkbox]'));
        const selected = checkboxes.filter((checkbox) => checkbox.checked).length;
        form.querySelector('button[type="submit"]').disabled = selected === 0;
        const selectAll = table.querySelector('[data-bulk-select-all]');
        if (selectAll) {
            selectAll.checked = selected > 0 && selected === checkboxes.length;
            selectAll.indeterminate = selected > 0 && selected < checkboxes.length;
        }
        };
        const loadAssignees = async () => {
        assignee.innerHTML = '<option value="">Loading supervisors...</option>';
        const url = new URL('<?= site_url('staff/task-assignment/staff/available') ?>', window.location.origin);
        url.searchParams.set('risk_level', 'high');
        try {
            const response = await fetch(url);
            const result = await response.json();
            if (!response.ok || !result.success || !Array.isArray(result.staff)) {
                throw new Error(result.message || 'Could not load eligible supervisors.');
            }
            assignee.innerHTML = '<option value="">Select a supervisor...</option>';
            result.staff.forEach((staff) => {
                const option = document.createElement('option');
                option.value = staff.user_id;
                option.textContent = staff.display_name || staff.full_name || staff.username;
                assignee.appendChild(option);
            });
            if (result.staff.length === 0) {
                assignee.innerHTML = '<option value="">No eligible supervisors available</option>';
            }
        } catch (error) {
            assignee.innerHTML = '<option value="">Unable to load supervisors</option>';
            const message = error instanceof Error ? error.message : 'Unable to load eligible supervisors.';
            const errorElement = form.querySelector('[data-bulk-assignment-error]');
            errorElement.textContent = message;
            errorElement.hidden = false;
        }
        };

        risk.addEventListener('change', () => {
        error.hidden = true;
        error.textContent = '';
        const isHigh = risk.value === 'high';
        assigneeField.hidden = !isHigh;
        notesField.hidden = !isHigh;
        assignee.disabled = !isHigh;
        assignee.required = isHigh;
        notes.disabled = !isHigh;
        notes.required = isHigh;
        if (isHigh) loadAssignees();
        });
        table.addEventListener('change', (event) => {
        const target = event.target;
        if (target.matches('[data-bulk-select-all]')) {
            table.querySelectorAll('[data-bulk-checkbox]').forEach((checkbox) => { checkbox.checked = target.checked; });
        }
        if (target.matches('[data-bulk-select-all], [data-bulk-checkbox]')) updateSelection();
        });
        form.addEventListener('submit', (event) => {
            const selectedCount = table.querySelectorAll('[data-bulk-checkbox]:checked').length;
            if (selectedCount === 0 || !window.confirm('Apply this risk level and assignment to ' + selectedCount + ' selected request(s)?')) {
                event.preventDefault();
            }
        });
        updateSelection();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})();
</script>
