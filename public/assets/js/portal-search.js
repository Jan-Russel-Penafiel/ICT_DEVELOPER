(() => {
    const widget = document.querySelector('[data-portal-search]');
    if (!widget) return;

    const form = widget.querySelector('[data-portal-search-form]');
    const input = form.querySelector('input[type="search"]');
    const resultsPanel = widget.querySelector('[data-portal-search-results]');
    const resultsList = widget.querySelector('[data-portal-search-list]');
    const status = widget.querySelector('[data-portal-search-status]');
    let debounceTimer;
    let activeController = null;
    let latestSearch = 0;

    const pageHeading = document.querySelector('#main-content .page-heading');
    if (pageHeading) {
        const actionChildren = new Set();
        pageHeading.querySelectorAll(
            'button[data-modal-open], form button[type="submit"], .heading-actions, .notification-page-actions'
        ).forEach(action => {
            let child = action;
            while (child.parentElement && child.parentElement !== pageHeading) {
                child = child.parentElement;
            }
            if (child.parentElement === pageHeading) actionChildren.add(child);
        });

        const headingTools = document.createElement('div');
        headingTools.className = 'page-heading-tools';
        Array.from(pageHeading.children).forEach(child => {
            if (actionChildren.has(child)) headingTools.append(child);
        });
        if (headingTools.childElementCount > 0) pageHeading.append(headingTools);

        const host = headingTools.childElementCount > 0 ? headingTools : pageHeading;
        host.append(widget);
        widget.classList.add('portal-search-inline');
    }

    const positionResults = () => {
        const bounds = input.getBoundingClientRect();
        const top = Math.min(bounds.bottom + 8, Math.max(12, window.innerHeight - 420));

        widget.style.setProperty('--portal-search-top', `${Math.ceil(top)}px`);
        widget.style.setProperty('--portal-search-right', `${Math.max(12, Math.ceil(window.innerWidth - bounds.right))}px`);
    };

    const showResults = () => {
        positionResults();
        resultsPanel.hidden = false;
    };

    const hideResults = () => {
        resultsPanel.hidden = true;
    };

    const renderResults = records => {
        resultsList.replaceChildren();

        records.forEach(record => {
            if (
                !record
                || typeof record.href !== 'string'
                || typeof record.label !== 'string'
                || typeof record.type !== 'string'
                || typeof record.status !== 'string'
            ) {
                return;
            }

            const resultUrl = new URL(record.href, window.location.origin);
            if (resultUrl.origin !== window.location.origin) return;

            const item = document.createElement('li');
            const link = document.createElement('a');
            const label = document.createElement('strong');
            const details = document.createElement('small');

            label.textContent = record.label;
            details.textContent = `${record.type} · ${record.status}${record.date ? ` · ${record.date}` : ''}`;
            link.href = resultUrl.href;
            link.append(label, details);
            item.append(link);
            resultsList.append(item);
        });
    };

    const search = async (query, searchId) => {

        if (query.length < 2) {
            resultsList.replaceChildren();
            form.removeAttribute('aria-busy');
            if (query.length === 0) {
                status.textContent = '';
                hideResults();
            } else {
                status.textContent = 'Type at least 2 characters to search.';
                showResults();
            }
            return;
        }

        activeController = new AbortController();
        form.setAttribute('aria-busy', 'true');
        resultsList.replaceChildren();
        status.textContent = 'Searching all records available to your account...';
        showResults();

        try {
            const response = await fetch(widget.dataset.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ query }),
                signal: activeController.signal,
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Search is temporarily unavailable.');
            }
            if (searchId !== latestSearch) return;

            const records = Array.isArray(data.results) ? data.results : [];
            renderResults(records);
            status.textContent = resultsList.childElementCount > 0
                ? `Found ${resultsList.childElementCount} matching record${resultsList.childElementCount === 1 ? '' : 's'} across the portal.`
                : 'No matching records are available to your account.';
        } catch (error) {
            if (error.name === 'AbortError' || searchId !== latestSearch) return;
            status.textContent = error.message || 'Search is temporarily unavailable.';
        } finally {
            if (searchId === latestSearch) {
                activeController = null;
                form.removeAttribute('aria-busy');
            }
        }
    };

    input.addEventListener('input', event => {
        window.clearTimeout(debounceTimer);
        if (activeController) {
            activeController.abort();
            activeController = null;
        }
        const searchId = ++latestSearch;
        if (input.value.trim().length < 2) {
            search(input.value.trim(), searchId);
            return;
        }
        if (event.isComposing) return;
        debounceTimer = window.setTimeout(() => search(input.value.trim(), searchId), 300);
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        if (activeController) {
            activeController.abort();
            activeController = null;
        }
        search(input.value.trim(), ++latestSearch);
    });

    document.addEventListener('pointerdown', event => {
        if (!widget.contains(event.target)) hideResults();
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') hideResults();
    });
    window.addEventListener('resize', () => {
        if (!resultsPanel.hidden) positionResults();
    });
    window.addEventListener('scroll', () => {
        if (!resultsPanel.hidden) positionResults();
    }, true);
})();
