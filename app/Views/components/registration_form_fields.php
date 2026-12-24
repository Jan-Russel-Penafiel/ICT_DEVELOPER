<?php
$values = $values ?? [];
$retry = session('open_modal') === $modalId;
?>
<?php if ($retry && (session('error') || session('errors'))): ?>
    <div role="alert" class="notice error full">
        <?= esc(session('error') ?: implode(' ', (array) session('errors'))) ?>
    </div>
<?php endif ?>
<label class="full">Google Forms responder link (optional)
    <input type="url" name="google_form_url" maxlength="512" placeholder="https://forms.gle/…"
           value="<?= $retry ? old('google_form_url') : esc($values['google_form_url'] ?? '') ?>">
    <span class="muted">Use the full published /viewform link for best embedding support. Leave blank to use the portal registration form.</span>
</label>
<label class="full">Form ID for response monitoring and linked Sheets (optional)
    <input name="google_form_id" maxlength="512" spellcheck="false" placeholder="Form ID or https://docs.google.com/forms/d/…/edit"
           value="<?= $retry ? old('google_form_id') : esc($values['google_form_id'] ?? '') ?>">
    <span class="muted">Paste the same form’s editor URL or the ID between /d/ and /edit. Only the ID is saved. Leave blank to turn off monitoring.</span>
</label>
