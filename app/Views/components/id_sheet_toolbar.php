<?php
$icons = [
    'find' => 'M16 10a6 6 0 1 1-12 0 6 6 0 1 1 12 0Zm-2 4 6 6',
    'undo' => 'M9 6 5 10l4 4M5 10h10a4 4 0 0 1 0 8H8',
    'redo' => 'm15 6 4 4-4 4m4-4H9a4 4 0 0 0 0 8h7',
    'print' => 'M6 8V4h12v4M6 17H3v-7q0-2 2-2h14q2 0 2 2v7h-3M6 14h12v6H6zM17 11h1',
    'paint' => 'M4 3h13v6H4zM17 6h3v6h-9v3m-1 0h2v7h-2z',
    'smaller' => 'M6 12h12',
    'larger' => 'M6 12h12M12 6v12',
    'fill' => 'm4 3 8 8M9 5l8 8-7 7-8-8zM5 15h9m-7 2h5M20 13q-4 5 0 5t0-5Z',
    'border' => 'M4 4h16v16H4zM4 12h16M12 4v16',
    'merge' => 'M8 4H4v4m12-4h4v4M4 16v4h4m8 0h4v-4M2 12h7l-2-2m2 2-2 2m15-2h-7l2-2m-2 2 2 2',
    'textAlign' => 'M3 4h18M3 9h11M3 14h18M3 19h11',
    'verticalAlign' => 'M12 4v12m-5-5 5 5 5-5M4 20h16',
    'whiteSpace' => 'M4 5v14m16-14v14M8 9h5a4 4 0 0 1 0 8H9m2-3-3 3 3 3',
    'writingMode' => 'M3 19h18m-3-3 3 3-3 3M5 14l4-11 4 11m-6-4h4',
    'more' => 'M12 5v1m0 6v1m0 6v1',
    'collapse' => 'm7 14 5-5 5 5',
];
$icon = static function (string $key) use ($icons): void { ?>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icons[$key] ?>"/></svg>
<?php };
$button = static function (string $key, string $label, string $text = '') use ($icon): void { ?>
    <button type="button" data-tool="<?= $key ?>" aria-label="<?= esc($label) ?>" title="<?= esc($label) ?>">
        <?php if ($text === ''): $icon($key); else: ?><?= esc($text) ?><?php endif ?>
    </button>
<?php };
$choice = static function (string $key, string $label, array $options) use ($icon): void { ?>
    <label class="sheet-choice" title="<?= esc($label) ?>">
        <?php $icon($key) ?>
        <select aria-label="<?= esc($label) ?>" data-tool="<?= $key ?>">
            <?php foreach ($options as $value => $name): ?>
                <option value="<?= esc($value) ?>"><?= esc($name) ?></option>
            <?php endforeach ?>
        </select>
    </label>
<?php };
?>
<div class="sheet-menubar" role="group" aria-label="Sheet toolbar" aria-describedby="sheet-format-help">
    <div class="sheet-format" id="sheet-tools">
        <?php
        $button('find', 'Search rows');
        $button('undo', 'Undo formatting');
        $button('redo', 'Redo formatting');
        $button('print', 'Print visible rows');
        $button('paint', 'Paint format onto another cell');
        ?>
        <label class="sheet-choice" title="Zoom">
            <select data-tool="zoom" aria-label="Zoom">
                <?php foreach ([50, 75, 90, 100, 110, 125, 150, 200] as $percent): ?>
                    <option value="<?= $percent ?>" <?= $percent === 100 ? 'selected' : '' ?>><?= $percent ?>%</option>
                <?php endforeach ?>
            </select>
        </label>
        <span class="sheet-divider"></span>
        <?php
        $button('currency', 'Format as currency', '$');
        $button('percent', 'Format as percent', '%');
        $button('less', 'Decrease decimal places', '.0');
        $button('moreDecimals', 'Increase decimal places', '.00');
        ?>
        <label class="sheet-choice" title="Number format">
            <span aria-hidden="true">123</span>
            <select data-tool="number" aria-label="Number format">
                <option value="">Automatic</option>
                <option value="decimal">Number</option>
                <option value="currency">Currency ($)</option>
                <option value="percent">Percent</option>
            </select>
        </label>
        <span class="sheet-divider"></span>
        <label class="sheet-choice" title="Font">
            <select data-tool="fontFamily" aria-label="Font">
                <option value="">Default</option>
                <?php foreach (['Arial', 'Arial Black', 'Calibri', 'Courier New', 'Georgia', 'Tahoma', 'Times New Roman', 'Verdana'] as $font): ?>
                    <option><?= $font ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <span class="sheet-divider"></span>
        <?php $button('smaller', 'Decrease font size') ?>
        <input type="number" data-tool="size" aria-label="Font size" title="Font size" min="8" max="48" value="13">
        <?php $button('larger', 'Increase font size') ?>
        <span class="sheet-divider"></span>
        <?php
        $button('bold', 'Bold', 'B');
        $button('italic', 'Italic', 'I');
        $button('strike', 'Strikethrough', 'S');
        ?>
        <?php foreach (['color' => 'Text color', 'backgroundColor' => 'Fill color'] as $tool => $title): ?>
            <label class="sheet-color" title="<?= $title ?>">
                <?php if ($tool === 'color'): ?><span aria-hidden="true">A</span><?php else: $icon('fill'); endif ?>
                <select data-tool="<?= $tool ?>" aria-label="<?= $title ?>">
                    <?php foreach (\App\Services\IdPrintStatus::COLORS as $color => $status): ?>
                        <option value="<?= $color ?>"><?= $status === 'printed' ? 'Yellow' : ($status === 'clear' ? 'White' : 'Sky Blue') ?><?= $tool === 'backgroundColor' ? ' – ' . esc(\App\Services\IdPrintStatus::LABELS[$status]) : '' ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endforeach ?>
        <?php $button('border', 'Cell borders') ?>
        <button type="button" disabled title="Merging is unavailable for fixed ID fields" aria-label="Merge cells unavailable"><?php $icon('merge') ?></button>
        <span class="sheet-divider"></span>
        <?php
        $choice('textAlign', 'Horizontal alignment', ['left' => 'Left', 'center' => 'Center', 'right' => 'Right']);
        $choice('verticalAlign', 'Vertical alignment', ['middle' => 'Middle', 'top' => 'Top', 'bottom' => 'Bottom']);
        $choice('whiteSpace', 'Text wrapping', ['nowrap' => 'No wrap', 'normal' => 'Wrap']);
        $choice('writingMode', 'Text rotation', ['horizontal-tb' => 'Horizontal', 'vertical-rl' => 'Rotate down', 'sideways-lr' => 'Rotate up']);
        ?>
        <span class="sheet-divider"></span>
        <?php $choice('more', 'More options', ['' => 'More options', 'clear' => 'Clear cell formatting', 'grid' => 'Toggle gridlines', 'formula' => 'Toggle formula bar']) ?>
    </div>
    <button type="button" data-tool="collapse" aria-controls="sheet-tools" aria-expanded="true" aria-label="Collapse toolbar" title="Collapse toolbar"><?php $icon('collapse') ?></button>
</div>
<div class="sheet-formula">
    <output data-address>Cell</output><span aria-hidden="true">ƒx</span>
    <output data-value>Select a cell to view its contents</output>
    <span id="sheet-format-help" class="sheet-help"><?= ! empty($sheetEditing) && ! empty($preview) ? 'Drag to select a range' : 'Formatting resets on reload' ?></span>
</div>
