function initIdSheetSync(sheet, table, toolbar, editor, range, replaceRows) {
    const status = sheet.querySelector('[data-live]');
    const scroll = sheet.querySelector('.sheet-scroll');
    const visible = () => {
        const viewport = scroll.getBoundingClientRect();

        return [...table.tBodies[0].rows]
            .filter(row => {
                if (row.hidden) return false;
                const bounds = row.getBoundingClientRect();
                return bounds.bottom > viewport.top && bounds.top < viewport.bottom;
            })
            .slice(0, 100)
            .map(row => Number(row.dataset.line))
            .filter(Boolean);
    };
    let timer;
    let request;
    let retry = 10000;

    function schedule(delay) {
        clearTimeout(timer);
        if (!document.hidden) timer = setTimeout(refresh, delay);
    }

    function report(text, paused = false) {
        status.textContent = text;
        status.classList.toggle('paused', paused);
    }

    function busy() {
        return editor?.busy() || range.busy() || document.querySelector('dialog[open]');
    }

    async function refresh(afterSave = false) {
        if (!afterSave && document.hidden) return;
        if (!afterSave && busy()) {
            report(editor?.dirty() ? 'Pending' : 'Paused', true);
            return schedule(2500);
        }
        request?.abort();
        const controller = new AbortController();
        request = controller;
        const timeout = setTimeout(() => controller.abort(), 25000);
        const lines = visible();
        const preview = sheet.dataset.preview;
        const data = new FormData();
        data.set('scope', sheet.dataset.scope);
        data.set('preview', preview);
        data.set('lines', JSON.stringify(lines));
        const csrf = document.querySelector('meta[name="csrf-hash"]');
        const header = document.querySelector('meta[name="csrf-header"]');
        const headers = {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'};
        if (csrf && header) headers[header.content] = csrf.content;

        try {
            const response = await fetch(sheet.dataset.syncUrl, {
                method: 'POST', body: data, headers, redirect: 'error', cache: 'no-store', signal: controller.signal,
            });
            const result = await response.json();
            if (controller !== request || (!afterSave && document.hidden)) return;
            if ([403, 409].includes(response.status)) {
                report(response.status === 403 ? 'Reconnect' : 'Refresh', true);
                return;
            }
            if (!response.ok || typeof result.preview !== 'string' || !result.formats) throw new Error();
            if (!afterSave && (busy() || sheet.dataset.preview !== preview || visible().join() !== lines.join())) return schedule(2500);
            if (result.rows) {
                sheet.dataset.preview = result.preview;
                document.querySelectorAll('.sheet-edit-bar [name="preview"],.sheet-fields [name="preview"]').forEach(input => {
                    input.value = result.preview;
                });
                const consent = document.querySelector('.sheet-fields [name="consent"]');
                if (consent) consent.checked = false;
                replaceRows(result.rows, result.outside);
            }
            toolbar.receive(result.formats);
            retry = 10000;
            report('Live');
            status.title = 'Last checked ' + new Date().toLocaleTimeString();
            schedule(visible().join() === lines.join() ? retry : 1200);
        } catch {
            if (controller !== request) return;
            report('Retrying', true);
            retry = Math.min(60000, retry * 2);
            schedule(retry);
        } finally {
            clearTimeout(timeout);
        }
    }

    function cancel() {
        clearTimeout(timer);
        request?.abort();
        request = null;
    }
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && !editor?.busy()) cancel();
        else schedule(200);
    });
    scroll.addEventListener('scroll', () => schedule(800), {passive: true});
    window.addEventListener('online', () => schedule(300));
    sheet.addEventListener('sheet-saving', cancel);
    editor?.afterSave(() => refresh(true));
    sheet.addEventListener('sheet-rejected', () => schedule(2500));
    schedule(50);
    return {page: () => schedule(800)};
}
