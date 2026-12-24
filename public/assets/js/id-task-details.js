(() => {
    const dialog = document.getElementById('id-task-details');
    if (!dialog) return;
    const notice = dialog.querySelector('[data-id-notice]');
    const fields = dialog.querySelector('[data-id-fields]');
    const title = dialog.querySelector('h2');
    let active;

    function clear() {
        active?.abort();
        title.textContent = 'ID Record Details';
        fields.replaceChildren();
        notice.textContent = '';
    }

    function render(sections) {
        for (const [heading, values] of Object.entries(sections)) {
            const section = document.createElement('section');
            section.className = 'detail-section';
            const name = document.createElement('h3');
            name.textContent = heading;
            const list = document.createElement('dl');
            for (const [label, value] of Object.entries(values)) {
                const term = document.createElement('dt');
                const description = document.createElement('dd');
                term.textContent = label;
                description.textContent = value;
                list.append(term, description);
            }
            section.append(name, list);
            fields.append(section);
        }
    }

    // Remove personal data immediately, even when the browser queues the close event.
    dialog.addEventListener('beforetoggle', event => {
        if (event.newState === 'closed') clear();
    });
    dialog.addEventListener('close', () => {
        if (!dialog.open) clear();
    });
    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-id-details]');
        if (!button) return;
        clear();
        const request = new AbortController();
        active = request;
        notice.textContent = 'Loading ID details…';
        try {
            const response = await fetch(button.dataset.idDetails, {
                signal: request.signal, cache: 'no-store', redirect: 'error',
                headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request.signal.aborted) return;
            render(data.sections);
            title.textContent = 'ID Record Details — ' + data.reference;
            notice.textContent = data.notice;
        } catch {
            if (!request.signal.aborted) notice.textContent = 'Could not load this ID record. Refresh My Tasks and try again.';
        }
    });
})();
