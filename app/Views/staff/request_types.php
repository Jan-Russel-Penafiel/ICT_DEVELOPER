<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
use App\Services\RequestFields;

$editing = session('catalog_editor');
$retryCreate = $editing !== null && (int) $editing === 0;
$oldLabel = old('label', '', false);
$oldFields = old('fields', [], false);
?>
<style <?= csp_style_nonce() ?>>
    .request-catalog{max-width:980px;margin-inline:auto;padding:clamp(14px,3vw,26px);background:var(--surface);border:1px solid var(--line);border-radius:10px}
    .request-catalog>h2{font-size:18px;margin:0 0 6px}
    .request-catalog .catalog-row{display:flex;align-items:flex-start;flex-wrap:wrap;gap:10px;padding:16px 0;border-top:1px solid var(--line)}
    .request-catalog .catalog-form{flex:1 1 440px;min-width:0}
    .request-catalog .row-actions{align-items:end;gap:10px}
    .request-catalog .row-actions>label{flex:1 1 220px;min-width:0}
    .request-catalog .archive-type{margin-top:23px}
    .request-catalog .field-editor{margin:12px 0}
    .request-catalog summary{cursor:pointer;color:var(--forest-dark);font-size:14px;font-weight:700}
    .request-catalog .field-row{margin:12px 0;padding:14px;border:1px solid var(--line);border-radius:8px;background:var(--canvas);min-width:0}
    .request-catalog .field-row legend{padding:0 5px;font-size:13px;font-weight:700}
    .request-catalog .field-tools{margin-top:12px;align-items:center}
    .request-catalog .field-tools label{display:flex;align-items:center;gap:8px;flex:1 1 100px}
    .request-catalog .field-tools input{width:16px;min-height:0;height:16px;margin:0}
    .request-catalog .field-options{margin-top:12px}
    .request-catalog [hidden]{display:none}
    .request-catalog .muted{font-size:13px;line-height:1.5;margin:8px 0 14px}
    .request-catalog .add-field{margin-top:10px}
    @media(max-width:620px){.request-catalog .archive-type{margin-top:0}.request-catalog .field-tools label{flex-basis:100%}}
</style>
<header class="page-heading">
    <div>
        <h1>Request Types</h1>
        <p class="muted">Changes appear on Submit Request. Custom requests go to the ICT queue.</p>
    </div>
    <button type="button" class="button" data-modal-open="request-type-create">Request Type</button>
    <?= view('components/recycle_bin', ['queue' => 'request-types']) ?>
</header>
<section class="request-catalog">
    <dialog id="request-type-create" class="modal modal-wide" aria-labelledby="request-type-title">
        <header class="modal-header">
            <h2 id="request-type-title">Request Type</h2>
            <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">&times;</button>
        </header>
        <div class="modal-body">
            <?php if ($retryCreate && session('error')): ?>
                <p class="notice error" role="alert"><?= esc(session('error')) ?></p>
            <?php endif ?>
            <form method="post" action="<?= site_url('staff/request-types') ?>">
                <?= csrf_field() ?>
                <label>Request type name
                    <input name="label" value="<?= $retryCreate && is_string($oldLabel) ? esc($oldLabel, 'attr') : '' ?>" maxlength="100" required autofocus>
                </label>
                <?= view('components/request_field_editor', [
                    'expanded' => true,
                    'fields' => $retryCreate && is_array($oldFields) ? array_values($oldFields) : [],
                ]) ?>
                <div class="modal-footer">
                    <button type="button" class="button secondary" data-modal-close>Cancel</button>
                    <button class="button" type="submit">Add request type</button>
                </div>
            </form>
        </div>
    </dialog>
    <h2>Available requests</h2>
    <p class="muted">Rename built-in forms or edit the fields of a custom service. Existing tickets keep their original answers.</p>
    <?php foreach ($types as $type): ?>
        <?php
        $id = (int) $type['id'];
        $retry = $editing !== null && (int) $editing === $id;
        $fields = $retry && is_array($oldFields) ? array_values($oldFields) : json_decode($type['form_fields'] ?? '[]', true, 8, JSON_THROW_ON_ERROR);
        $label = $retry && is_string($oldLabel) ? $oldLabel : $type['label'];
        ?>
        <div class="catalog-row">
            <form method="post" class="catalog-form" action="<?= site_url('staff/request-types/' . $id . '/edit') ?>">
                <?= csrf_field() ?>
                <div class="row-actions">
                    <label><?= esc(match ($type['form_key']) {
                        'id' => 'Campus ID form',
                        'repair' => 'ICT service form',
                        'institutional-email' => 'Institutional email form',
                        'reset' => 'Password reset form',
                        'replacement' => 'Lost-ID replacement form',
                        default => 'Custom service',
                    }) ?>
                        <input name="label" value="<?= esc($label, 'attr') ?>" maxlength="100" required>
                    </label>
                    <button class="button small outline" type="submit">Save</button>
                    <?php if ($type['form_key'] === null): ?>
                        <a class="button small outline" href="<?= site_url('staff/repairs') ?>?type=custom-<?= $id ?>">View records</a>
                    <?php endif ?>
                </div>
                <?php if ($type['form_key'] === null): ?>
                    <?= view('components/request_field_editor', ['expanded' => $retry, 'fields' => $fields]) ?>
                <?php endif ?>
            </form>
            <?php if ($type['form_key'] === null): ?>
                <form class="archive-type" method="post" action="<?= site_url('staff/request-types/' . $id . '/delete') ?>" data-confirm="Move this type to the Recycle Bin?">
                    <?= csrf_field() ?>
                    <button class="button small danger" type="submit">Archive</button>
                </form>
            <?php endif ?>
        </div>
    <?php endforeach ?>
</section>
<template id="request-field-template">
    <fieldset class="field-row">
        <legend></legend>
        <div class="row-actions">
            <label>Field label<input data-key="label" required maxlength="100" placeholder="e.g. Device model"></label>
            <label>Input type
                <select data-key="type">
                    <?php foreach (RequestFields::TYPES as $value => $title): ?>
                        <option value="<?= esc($value) ?>"><?= esc($title) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        </div>
        <label class="field-options" hidden>Options (one per line, up to 30)
            <textarea maxlength="3058" data-key="options" rows="3" placeholder="Laptop&#10;Desktop&#10;Printer"></textarea>
        </label>
        <div class="row-actions field-tools">
            <label><input type="checkbox" data-key="required" value="1"> Required</label>
            <button class="button small outline" type="button" data-field-action="up">Move up</button>
            <button class="button small outline" type="button" data-field-action="down">Move down</button>
            <button class="button small danger" type="button" data-field-action="remove">Remove</button>
        </div>
    </fieldset>
</template>
<script <?= csp_script_nonce() ?>>
(() => {
    const template = document.getElementById('request-field-template');
    const max = <?= RequestFields::MAX_FIELDS ?>;
    const choices = <?= json_encode(RequestFields::CHOICES) ?>;
    document.querySelectorAll('.field-editor').forEach(editor => {
        const list = editor.querySelector('[data-field-list]');
        const add = editor.querySelector('[data-field-action="add"]');
        const refresh = () => {
            const count = list.children.length;
            editor.querySelector('[data-field-count]').textContent = count;
            add.disabled = count >= max;
            Array.from(list.children).forEach((row, i) => {
                row.querySelector('legend').textContent = 'Field ' + (i + 1);
                row.querySelector('[data-field-action="up"]').disabled = i === 0;
                row.querySelector('[data-field-action="down"]').disabled = i === count - 1;
                row.querySelectorAll('[data-key]').forEach(control => {
                    control.name = 'fields[' + i + '][' + control.dataset.key + ']';
                });
            });
        };
        const append = data => {
            const row = template.content.firstElementChild.cloneNode(true);
            const type = row.querySelector('select');
            const options = row.querySelector('textarea');
            const toggleOptions = () => {
                const enabled = choices.includes(type.value);
                options.closest('label').hidden = options.disabled = !enabled;
                options.required = enabled;
            };
            row.querySelector('[data-key="label"]').value = data.label ?? '';
            type.value = data.type ?? 'text';
            row.querySelector('[data-key="required"]').checked = data.required === true || data.required === '1';
            options.value = Array.isArray(data.options) ? data.options.join('\n') : data.options ?? '';
            type.addEventListener('change', toggleOptions);
            toggleOptions();
            list.append(row);
            return row;
        };
        JSON.parse(list.dataset.fields).slice(0, max).forEach(data => append(data ?? {}));
        refresh();
        const marker = document.createElement('input');
        marker.type = 'hidden';
        marker.name = 'edit_fields';
        marker.value = '1';
        editor.append(marker);
        editor.addEventListener('invalid', () => { editor.open = true; }, true);
        editor.addEventListener('click', event => {
            const action = event.target.closest('[data-field-action]')?.dataset.fieldAction;
            if (!action) return;
            let row = event.target.closest('.field-row');
            if (action === 'add' && !add.disabled) row = append({});
            if (action === 'remove') row.remove();
            if (action === 'up') list.insertBefore(row, row.previousElementSibling);
            if (action === 'down') list.insertBefore(row.nextElementSibling, row);
            refresh();
            if (action === 'add') row.querySelector('input').focus();
            if (action === 'remove') add.focus();
        });
    });
})();
</script>
<?= $this->endSection() ?>
