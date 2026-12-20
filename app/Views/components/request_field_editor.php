<details class="field-editor" <?= $expanded ? 'open' : '' ?>>
    <summary>Custom fields (<span data-field-count><?= count($fields) ?></span>)</summary>
    <p class="muted">The form already asks for contact details, a service description, priority and schedule. Add up to <?= \App\Services\RequestFields::MAX_FIELDS ?> questions. Avoid passwords and other sensitive information.</p>
    <div data-field-list data-fields="<?= esc(json_encode($fields, JSON_INVALID_UTF8_SUBSTITUTE), 'attr') ?>"></div>
    <button class="button small outline add-field" type="button" data-field-action="add">Add field</button>
</details>
