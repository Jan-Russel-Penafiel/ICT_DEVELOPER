<?php
use App\Services\RequestFields;

$oldAnswers = old('answers', [], false);
$oldVersion = old('field_version', '', false);
?>
<style <?= csp_style_nonce() ?>>
    .custom-questions{min-width:0;margin:0;padding:16px;border:1px solid var(--line);border-radius:8px}
    .custom-questions[hidden]{display:none}
    .custom-questions label,.custom-questions legend{min-width:0;overflow-wrap:anywhere}
    .custom-questions legend{font-weight:700;font-size:14px;color:var(--forest-dark)}
    .custom-questions select{min-width:0;width:100%}
    .question-options{min-width:0;margin:0;padding:0;border:0}
    .question-options label{display:flex;align-items:center;gap:9px;margin:8px 0;font-weight:500}
    .question-options input{width:16px;height:16px;min-height:0;margin:0;flex:none}
</style>
<?php foreach ($requestFields as $key => $fields): ?>
    <?php
    $version = RequestFields::version($fields);
    $previous = $oldVersion === $version && $key === $serviceKey ? ($oldAnswers[$key] ?? []) : [];
    ?>
    <fieldset class="full custom-questions" data-questions="<?= esc($key, 'attr') ?>" <?= $key === $serviceKey ? '' : 'hidden disabled' ?>>
        <legend>Request details</legend>
        <input type="hidden" name="field_version" value="<?= esc($version, 'attr') ?>">
        <div class="grid">
            <?php foreach ($fields as $index => $field): ?>
                <?php
                $type = $field['type'];
                $name = 'answers[' . $key . '][' . $index . ']';
                $answer = $previous[$index] ?? '';
                $value = is_string($answer) ? $answer : '';
                $required = $field['required'] ? 'required' : '';
                $title = $field['label'] . ($required ? ' *' : ' (optional)');
                ?>
                <?php if ($type === 'radio' || $type === 'checkbox'): ?>
                    <?php $multiple = $type === 'checkbox'; ?>
                    <fieldset class="full question-options" <?= $multiple && $required ? 'data-require-choice' : '' ?>>
                        <legend><?= esc($title) ?></legend>
                        <?php foreach ($field['options'] as $option): ?>
                            <?php $checked = $multiple ? is_array($answer) && in_array($option, $answer, true) : $value === $option; ?>
                            <label>
                                <input type="<?= esc($type) ?>" name="<?= esc($name) ?><?= $multiple ? '[]' : '' ?>"
                                    value="<?= esc($option, 'attr') ?>" <?= $checked ? 'checked' : '' ?> <?= $multiple ? '' : $required ?>>
                                <?= esc($option) ?>
                            </label>
                        <?php endforeach ?>
                    </fieldset>
                <?php elseif ($type === 'select'): ?>
                    <label><?= esc($title) ?>
                        <select name="<?= esc($name) ?>" <?= $required ?>>
                            <option value="">Select an option</option>
                            <?php foreach ($field['options'] as $option): ?>
                                <option value="<?= esc($option, 'attr') ?>" <?= $value === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                            <?php endforeach ?>
                        </select>
                    </label>
                <?php elseif ($type === 'textarea'): ?>
                    <label class="full"><?= esc($title) ?>
                        <textarea name="<?= esc($name) ?>" rows="3" maxlength="2000" <?= $required ?>><?= esc($value) ?></textarea>
                    </label>
                <?php else: ?>
                    <label><?= esc($title) ?>
                        <input type="<?= esc($type) ?>" name="<?= esc($name) ?>" value="<?= esc($value, 'attr') ?>" <?= $required ?>
                            <?= $type === 'number' ? 'step="any"' : ($type === 'email' ? 'maxlength="254"' : 'maxlength="255"') ?>>
                    </label>
                <?php endif ?>
            <?php endforeach ?>
        </div>
    </fieldset>
<?php endforeach ?>
<script <?= csp_script_nonce() ?>>
(() => {
    const service = document.currentScript.closest('form');
    service.querySelectorAll('[data-require-choice]').forEach(group => {
        const first = group.querySelector('input');
        const validate = () => first.setCustomValidity(group.querySelector(':checked') ? '' : 'Choose at least one option.');
        group.addEventListener('change', validate);
        validate();
    });
})();
</script>
