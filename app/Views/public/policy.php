<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<article class="panel policy-page" aria-labelledby="policy-title">
    <h1 id="policy-title"><?= esc($policyTitle) ?></h1>
    <p class="notice" role="note"><strong>Draft for University review.</strong> The operational details below are based on the code currently in this project. Confirm the institution’s formal policies and approve this text before relying on it as a final legal notice.</p>
    <?php foreach ($sections as $index => $section): ?>
        <section aria-labelledby="policy-section-<?= $index ?>">
            <h2 id="policy-section-<?= $index ?>"><?= esc($section['heading']) ?></h2>
            <?php foreach ($section['paragraphs'] ?? [] as $paragraph): ?>
                <p><?= esc($paragraph) ?></p>
            <?php endforeach ?>
            <?php if (! empty($section['items'])): ?>
                <ul>
                    <?php foreach ($section['items'] as $item): ?>
                        <li><?= esc($item) ?></li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    <?php endforeach ?>
</article>
<style <?= csp_style_nonce() ?>>
    .policy-page{max-width:900px;margin-inline:auto}
    .policy-page>section{margin-top:28px}
    .policy-page>section h2{margin-bottom:10px}
    .policy-page li{margin:0 0 8px;padding-left:4px}
    .policy-page .notice{margin:18px 0 24px}
</style>
<?= $this->endSection() ?>
