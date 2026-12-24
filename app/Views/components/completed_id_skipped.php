<?php if ($skipped = session('id_import_skipped')): ?>
    <details>
        <summary>Review skipped worksheet rows</summary>
        <ul>
            <?php foreach ($skipped as $reason => $lines): ?>
                <li><strong><?= esc(str_replace('_', ' ', $reason)) ?></strong> &middot; <?= esc(implode(', ', $lines)) ?></li>
            <?php endforeach ?>
        </ul>
    </details>
<?php endif ?>
