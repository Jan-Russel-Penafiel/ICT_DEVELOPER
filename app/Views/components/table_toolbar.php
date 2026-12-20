<?php
$tableId = (string) ($tableId ?? '');
$title = (string) ($title ?? 'Records');
$count = (int) ($count ?? 0);
$searchPlaceholder = (string) ($searchPlaceholder ?? 'Search records');
$searchFixed = ! empty($searchFixed);
$leadingToolbar = $leadingToolbar ?? '';
$actionsAfterBulk = trim((string) ($actionsAfterBulk ?? ''));
$bulkToolbar = $bulkToolbar ?? '';
?>
<header class="table-toolbar">
    <div class="table-title">
        <h2><?= esc($title) ?></h2>
        <span class="table-count" data-table-count="<?= esc($tableId) ?>"><?= $count ?> shown</span>
    </div>
    <div class="table-tools">
        <?php if ($leadingToolbar !== ''): ?>
            <div class="table-toolbar-actions"><?= $leadingToolbar ?></div>
        <?php endif; ?>
        <?= $bulkToolbar ?>
        <?php if ($actionsAfterBulk !== ''): ?>
            <div class="table-toolbar-actions"><?= $actionsAfterBulk ?></div>
        <?php endif; ?>
        <input class="table-search<?= $searchFixed ? ' table-search-fixed' : '' ?>" type="search" maxlength="300" data-table-search="<?= esc($tableId) ?>" placeholder="<?= esc($searchPlaceholder) ?>" aria-label="<?= esc($searchPlaceholder) ?>">
    </div>
</header>
