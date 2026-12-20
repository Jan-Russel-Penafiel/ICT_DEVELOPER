<nav class="account-tabs request-tabs" aria-label="<?= esc($tabTitle) ?>">
    <?php foreach ($tabLabels as $key => $name): ?>
        <?php
        $query = $tabQuery;
        if ($key !== 'all') {
            $query[$tabParam] = $key;
        }
        $url = site_url($tabPath) . ($query === [] ? '' : '?' . http_build_query($query));
        ?>
        <a href="<?= esc($url) ?>" class="account-tab <?= $tabSelected === $key ? 'is-active' : '' ?>"
           <?= $tabSelected === $key ? 'aria-current="page"' : '' ?>><?= esc($name) ?> <span><?= number_format((int) ($tabCounts[$key] ?? 0)) ?></span></a>
    <?php endforeach ?>
</nav>
<style <?= csp_style_nonce() ?>>
.request-tabs {
    overflow-x: auto;
}

.request-tabs.account-tabs {
    display: flex;
    gap: 4px;
    margin: 0 0 18px;
    border-bottom: 1px solid var(--line);
}

.request-tabs .account-tab {
    flex: none;
    padding: 10px 14px;
    border-bottom: 3px solid transparent;
    color: var(--muted);
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    white-space: nowrap;
}

.request-tabs .account-tab:hover,
.request-tabs .account-tab:focus-visible {
    color: var(--forest);
}

.request-tabs .account-tab:focus-visible {
    outline: 2px solid var(--forest);
    outline-offset: -2px;
}

.request-tabs .account-tab.is-active {
    border-bottom-color: var(--forest);
    color: var(--forest-dark);
}

.request-tabs .account-tab span {
    display: inline-block;
    margin-left: 6px;
    padding: 2px 6px;
    border-radius: 999px;
    background: #e7f2eb;
    color: var(--forest-dark);
    font-size: 11px;
}

.request-tabs .account-tab.is-active span {
    background: var(--forest);
    color: #fff;
}

@media (max-width: 700px) {
    .request-tabs .account-tab { padding: 8px 10px; font-size: 11px; }
}
</style>
<script <?= csp_script_nonce() ?>>
(() => {
    const tabs = document.querySelector('.request-tabs');
    const current = tabs?.querySelector('[aria-current="page"]');
    if (current && tabs.scrollWidth > tabs.clientWidth) {
        tabs.scrollLeft = current.getBoundingClientRect().left - tabs.getBoundingClientRect().left - 12;
    }
})();
</script>
