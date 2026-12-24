<div class="sheet-legend" role="group" aria-label="ID print status">
    <?php foreach (\App\Services\IdPrintStatus::COLORS as $color => $status): ?>
        <button type="button" data-print-color="<?= $color ?>" data-print-status="<?= $status ?>" disabled>
            <span aria-hidden="true"></span><?= $status === 'printed' ? 'Yellow' : 'Sky Blue' ?> – <?= esc(\App\Services\IdPrintStatus::LABELS[$status]) ?>
        </button>
    <?php endforeach ?>
    <span data-print-hint role="status" <?= ! empty($canHighlight) ? 'data-can-highlight' : 'hidden' ?>></span>
</div>
