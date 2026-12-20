<?php
$tableId = $tableId ?? '';
$requestType = $requestType ?? '';
$actions = $actions ?? [];
if ($tableId === '' || $requestType === '' || $actions === []) {
    return;
}
?>
<form method="post" action="<?= site_url('staff/bulk-requests/apply') ?>" class="bulk-request-actions" data-bulk-request-form data-table-id="<?= esc($tableId) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="request_type" value="<?= esc($requestType) ?>">
    <select name="action" data-bulk-action aria-label="Bulk request action" required>
        <option value="">Choose action...</option>
        <?php foreach ($actions as $action): ?>
            <option value="<?= esc($action['value']) ?>"><?= esc($action['label']) ?></option>
        <?php endforeach; ?>
    </select>
    <label data-bulk-status-field hidden>
        <select name="status" data-bulk-status aria-label="New status">
            <option value="">Choose status...</option>
            <?php foreach ($actions as $action): ?>
                <?php foreach (($action['statuses'] ?? []) as $status): ?>
                    <?php
                    $allowedFrom = [];
                    foreach (($action['transitions'] ?? []) as $fromStatus => $toStatuses) {
                        if (in_array($status, $toStatuses, true)) {
                            $allowedFrom[] = strtolower((string) $fromStatus);
                        }
                    }
                    ?>
                    <option value="<?= esc($status) ?>" data-bulk-status-action="<?= esc($action['value']) ?>" data-bulk-allowed-from="<?= esc(implode(',', $allowedFrom)) ?>"><?= esc(ucwords(str_replace('_', ' ', $status))) ?></option>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </select>
    </label>
    <?php foreach ($actions as $action): ?>
        <?php foreach (($action['fields'] ?? []) as $field): ?>
            <label data-bulk-field="<?= esc($field['name']) ?>" data-bulk-field-action="<?= esc($action['value']) ?>" data-bulk-field-status="<?= esc($field['status']) ?>" hidden>
                <input name="<?= esc($field['name']) ?>" aria-label="<?= esc($field['label']) ?>" maxlength="<?= esc((string) ($field['maxlength'] ?? 160)) ?>">
            </label>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <button class="button small" type="submit" disabled>Apply</button>
</form>
<script <?= csp_script_nonce() ?>>
(() => {
    const form = document.currentScript.previousElementSibling;
    const initialize = () => {
        if (!form || form.dataset.initialized === 'true') return;
        form.dataset.initialized = 'true';
        const table = document.getElementById(form.dataset.tableId);
        if (!table) return;

        const actionSelect = form.querySelector('[data-bulk-action]');
        const statusSelect = form.querySelector('[data-bulk-status]');
        const statusField = form.querySelector('[data-bulk-status-field]');
        const checkboxes = () => Array.from(table.querySelectorAll('[data-bulk-checkbox]'));
        const updateSelection = () => {
        const selected = checkboxes().filter((checkbox) => checkbox.checked).length;
        form.querySelector('button[type="submit"]').disabled = selected === 0;
        const visibleCheckboxes = checkboxes().filter((checkbox) => !checkbox.closest('tr').hidden);
        const visibleSelected = visibleCheckboxes.filter((checkbox) => checkbox.checked).length;
        const selectAll = table.querySelector('[data-bulk-select-all]');
        if (selectAll) {
            selectAll.checked = visibleSelected > 0 && visibleSelected === visibleCheckboxes.length;
            selectAll.indeterminate = visibleSelected > 0 && visibleSelected < visibleCheckboxes.length;
        }
        };
        const allowedSourceStatuses = () => {
        if (actionSelect.value !== 'status' || !statusSelect.value) return null;
        const option = statusSelect.selectedOptions[0];
        if (!option || option.dataset.bulkAllowedFrom === undefined) return null;
        return new Set(option.dataset.bulkAllowedFrom.split(',').filter(Boolean));
        };
        const isEligibleForStatus = (checkbox, allowedStatuses) => {
        const row = checkbox.closest('tr');
        if (actionSelect.value !== 'status') return true;
        if (row?.dataset.bulkStatusAuthorized === 'false') return false;
        if (allowedStatuses === null) return true;
        const currentStatus = row?.dataset.bulkCurrentStatus?.toLowerCase();
        return currentStatus !== undefined && allowedStatuses.has(currentStatus);
        };
        const removeIneligibleSelections = () => {
        if (actionSelect.value !== 'status') {
            updateSelection();
            return;
        }
        const allowedStatuses = allowedSourceStatuses();
        checkboxes().forEach((checkbox) => {
            if (checkbox.checked && !isEligibleForStatus(checkbox, allowedStatuses)) {
                checkbox.checked = false;
            }
        });
        updateSelection();
        };
        const updateFields = () => {
        const action = actionSelect.value;
        let selectedStatus = statusSelect.value;
        Array.from(statusSelect.options).forEach((option) => {
            if (!option.value) return;
            option.hidden = option.dataset.bulkStatusAction !== action;
            option.disabled = option.hidden;
        });
        if (selectedStatus && statusSelect.selectedOptions[0].disabled) {
            statusSelect.value = '';
            selectedStatus = '';
        }
        statusField.hidden = !Array.from(statusSelect.options).some((option) => option.dataset.bulkStatusAction === action);
        statusSelect.required = !statusField.hidden;
        form.querySelectorAll('[data-bulk-field]').forEach((field) => {
            const visible = field.dataset.bulkFieldAction === action
                && (!field.dataset.bulkFieldStatus || field.dataset.bulkFieldStatus === selectedStatus);
            field.hidden = !visible;
            field.querySelector('input').required = visible;
        });
        };

        table.addEventListener('change', (event) => {
        const target = event.target;
        if (target.matches('[data-bulk-select-all]')) {
            const allowedStatuses = allowedSourceStatuses();
            checkboxes().filter((checkbox) => !checkbox.closest('tr').hidden).forEach((checkbox) => {
                if (!target.checked) {
                    checkbox.checked = false;
                } else if (!isEligibleForStatus(checkbox, allowedStatuses)) {
                    checkbox.checked = false;
                } else {
                    checkbox.checked = true;
                }
            });
            updateSelection();
        } else if (target.matches('[data-bulk-checkbox]')) {
            const allowedStatuses = allowedSourceStatuses();
            if (target.checked && !isEligibleForStatus(target, allowedStatuses)) {
                target.checked = false;
            }
            updateSelection();
        }
        });
        actionSelect.addEventListener('change', () => {
            updateFields();
            removeIneligibleSelections();
        });
        statusSelect.addEventListener('change', () => {
            updateFields();
            removeIneligibleSelections();
        });
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            removeIneligibleSelections();
            const selected = checkboxes().filter((checkbox) => checkbox.checked);
            if (selected.length === 0) return;

            const action = actionSelect.value;
            const messages = {
                archive: 'Move ' + selected.length + ' selected request(s) to the Recycle Bin? You can restore them later.',
                mark_paid: 'Mark ' + selected.length + ' selected replacement(s) as paid? An official receipt number will be generated for each.',
            };
            // The portal's SweetAlert wrapper returns a promise, while native confirm returns a boolean.
            if (messages[action] && !await window.confirm(messages[action])) return;
            if (actionSelect.value !== action || !form.reportValidity()) return;

            form.querySelectorAll('[data-bulk-request-id]').forEach((input) => input.remove());
            selected.forEach((checkbox) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'request_ids[]';
                input.value = checkbox.value;
                input.dataset.bulkRequestId = 'true';
                form.appendChild(input);
            });
            form.submit();
        });
        updateFields();
        updateSelection();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})();
</script>
