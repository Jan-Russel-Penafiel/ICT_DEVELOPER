(() => {
    document.querySelector('form[data-google-upgrade]')?.requestSubmit();
    const openForm = document.getElementById('id-sheet-open-form');
    const saved = openForm?.querySelector('[data-saved-sheets]');
    if (saved) {
        const {registration_link_id: registration, spreadsheet, worksheet} = openForm.elements;
        saved.addEventListener('change', () => {
            if (!saved.value) return;
            const {window: windowId, sheet, tab} = saved.selectedOptions[0].dataset;
            registration.value = windowId;
            spreadsheet.value = sheet;
            worksheet.value = tab;
        });
        openForm.querySelector('[data-add-sheet]').addEventListener('click', () => {
            saved.value = '';
            spreadsheet.value = '';
            worksheet.value = '';
            spreadsheet.focus();
        });
        for (const field of [registration, spreadsheet, worksheet]) {
            field.addEventListener('input', () => { saved.value = ''; });
        }
    }

    const activeTab = document.querySelector('[data-sheet-tab][aria-current]');
    if (activeTab) activeTab.parentElement.scrollLeft = activeTab.offsetLeft - activeTab.parentElement.offsetLeft;

    const sheet = document.querySelector('.id-sheet');
    const table = sheet?.querySelector('table[data-roster], #id-requests-table');
    if (!table) return;

    const roster = table.hasAttribute('data-roster');
    const offset = roster || table.querySelector('[data-bulk-select-all]') ? 1 : 0;
    const headings = [...table.tHead.rows[0].cells];
    headings.slice(offset).forEach(th => { th.dataset.letter = String.fromCharCode(65 + th.cellIndex - offset); });
    const body = table.tBodies[0];
    const hideStatusTooltip = initIdSheetStatusTooltip(body);
    const address = sheet.querySelector('[data-address]');
    const value = sheet.querySelector('[data-value]');
    const toolbar = initIdSheetToolbar(sheet, table);
    const range = initIdSheetRange(table, headings, offset, toolbar, address, activate);
    let selected = null;
    let editor = null;

    function editCell(cell) {
        if (!cell?.classList.contains('editable-cell')) return;
        editor?.open([cell]);
    }

    body.addEventListener('dblclick', event => {
        if (!event.target.closest('input')) editCell(event.target.closest('td'));
    });
    body.addEventListener('keydown', event => {
        if (!event.target.matches('td.editable-cell')) return;
        if (['Enter', 'F2'].includes(event.key)) {
            event.preventDefault();
            editCell(event.target);
        } else if (editor && event.key.length === 1 && !event.ctrlKey && !event.altKey && !event.metaKey) {
            event.preventDefault();
            editor.open([event.target], event.key);
        }
    });

    function selectCell(cell, wholeRows = true) {
        selected = cell;
        toolbar.select(cell);
        range.select(cell, wholeRows);
        if (!cell) {
            address.textContent = 'Cell';
            value.textContent = 'Select a cell to view its contents';
        }
    }

    function activate(cell, wholeRows = true) {
        if (cell.querySelector('.sheet-input')) return cell.querySelector('.sheet-input').focus();
        editor?.close();
        selectCell(cell, wholeRows);
        const current = body.querySelector('td[tabindex="0"]');
        if (current) current.tabIndex = -1;
        cell.tabIndex = 0;
        cell.focus();
        value.textContent = roster ? toolbar.rawValue(cell) : cell.innerText.trim().replace(/\s*\n\s*/g, ' · ');
    }

    body.addEventListener('focusin', event => {
        if (event.target.matches('td') && event.target !== selected) activate(event.target);
    });
    body.addEventListener('keydown', event => {
        const cell = event.target;
        if (!cell.matches('td')) return;
        const moves = {ArrowLeft: [0,-1], ArrowRight: [0,1], ArrowUp: [-1,0], ArrowDown: [1,0]};
        const move = moves[event.key];
        if (!move) return;
        event.preventDefault();
        if (event.shiftKey) return range.move(...move);
        let index = cell.parentElement.sectionRowIndex + move[0];
        while (move[0] && body.rows[index]?.hidden) index += move[0];
        const next = body.rows[index]?.cells[cell.cellIndex + move[1]];
        if (next && next.cellIndex >= offset && next.colSpan === 1) activate(next);
    });

    if (!roster) {
        const first = body.querySelector('tr[data-request-id]')?.cells[offset];
        if (first) first.tabIndex = 0;
        new MutationObserver(() => {
            hideStatusTooltip();
            if (selected?.parentElement.hidden) selectCell(null);
            const current = body.querySelector('td[tabindex="0"]');
            if (current && !current.parentElement.hidden) return;
            if (current) current.tabIndex = -1;
            const visible = body.querySelector('tr[data-request-id]:not([hidden])')?.cells[offset];
            if (visible) visible.tabIndex = 0;
        }).observe(body, {subtree: true, attributeFilter: ['hidden']});
        return;
    }

    const fields = headings.filter(th => th.hasAttribute('data-field')).map(th => th.dataset.field);
    let all = Object.entries(JSON.parse(document.getElementById('roster-values').textContent));
    const records = new Map(all);
    let live;
    const search = sheet.querySelector('[data-sheet-search]');
    const previous = sheet.querySelector('[data-previous]');
    const next = sheet.querySelector('[data-next]');
    const pageSize = 100;
    if (sheet.querySelector('[data-sheet-editor]')) {
        editor = initIdSheetEditor(sheet, table, headings, toolbar, records, selectCell, render);
    }
    let matches = all;
    const highlight = new URLSearchParams(window.location.search).get('highlight');
    const isTarget = record => record.print_id && highlight === 'sheet-' + record.print_id;
    const targetIndex = all.findIndex(([, record]) => isTarget(record));
    let start = Math.floor(Math.max(0, targetIndex) / pageSize) * pageSize;

    function createRequest(record) {
        const form = document.querySelector('#id-create form');
        if (!form) return;
        form.reset();
        for (const name of fields) {
            if (!name) continue;
            const input = form.elements.namedItem(name);
            if (input) input.value = record[name] || '';
        }
        if (record.extension) form.elements.last_name.value += ' ' + record.extension;
        form.elements.registration_link_id.value = sheet.dataset.window;
        form.elements.consent.checked = false;
        document.querySelector('[data-modal-open="id-create"]')?.click();
    }

    function render() {
        hideStatusTooltip();
        editor?.close();
        selectCell(null);
        body.replaceChildren();
        const visible = matches.slice(start, start + pageSize);
        for (const [line, record] of visible) {
            const row = body.insertRow();
            row.dataset.line = line;
            if (isTarget(record)) row.dataset.assistantTarget = highlight;
            row.dataset.printTooltip = record.status_by
                ? record.status + ' by ' + record.status_by + ' · ' + record.status_at
                : 'No verified staff change recorded for this ID.';
            const number = document.createElement('th');
            number.scope = 'row';
            number.textContent = line;
            editor?.rowButton(number, row);
            row.append(number);
            for (const field of fields) {
                const cell = row.insertCell();
                if (!field) {
                    cell.className = 'sheet-spacer';
                    continue;
                }
                cell.textContent = editor?.read(line, field) ?? record[field] ?? '';
                if (editor?.changed(line, field)) cell.classList.add('sheet-modified');
                toolbar.restore(cell);
                if (headings[cell.cellIndex].hasAttribute('data-editable')) {
                    cell.classList.add('editable-cell');
                }
                if (field === 'status' && ['Ready to print', 'Printed'].includes(record.status)) {
                    cell.dataset.printStatus = record.status === 'Printed' ? 'printed' : 'ready_to_print';
                }
            }
            if (table.querySelector('[data-create]')) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'button small outline';
                button.textContent = 'Add to queue';
                button.disabled = !!editor?.dirty();
                button.addEventListener('click', () => createRequest(record));
                row.insertCell().append(button);
            }
        }
        if (visible.length) {
            body.rows[0].cells[1].tabIndex = 0;
        } else {
            const cell = body.insertRow().insertCell();
            cell.colSpan = headings.length;
            cell.textContent = 'No matching rows in this campus.';
        }
        previous.disabled = start === 0;
        next.disabled = start + pageSize >= matches.length;
        sheet.querySelector('[data-page]').textContent = matches.length
            ? (start + 1) + '–' + (start + visible.length) + ' of ' + matches.length : '0 rows';
        sheet.querySelector('.sheet-scroll').scrollTop = 0;
        live?.page();
    }

    previous.addEventListener('click', () => { start -= pageSize; render(); });
    next.addEventListener('click', () => { start += pageSize; render(); });
    let sortHeading = null;
    const collator = new Intl.Collator(undefined, {numeric: true, sensitivity: 'base'});

    function updateRows(keepPage = false) {
        const term = search.value.trim().toLowerCase();
        const current = ([line, record], field) => editor?.read(line, field) ?? record[field] ?? '';
        matches = all.filter(entry => entry[0].includes(term) ||
            fields.some(field => field && current(entry, field).toLowerCase().includes(term)));
        if (sortHeading) {
            const field = sortHeading.dataset.field;
            const direction = sortHeading.getAttribute('aria-sort') === 'ascending' ? 1 : -1;
            matches.sort((a, b) => direction * collator.compare(current(a, field), current(b, field)));
        }
        start = keepPage === true ? Math.min(start, Math.max(0, Math.floor((matches.length - 1) / pageSize) * pageSize)) : 0;
        render();
    }

    search.addEventListener('input', updateRows);
    table.querySelectorAll('.sheet-sort').forEach(button => {
        button.addEventListener('click', () => {
            const heading = button.closest('th');
            const order = heading.getAttribute('aria-sort');
            sortHeading?.removeAttribute('aria-sort');
            sortHeading = order === 'descending' ? null : heading;
            sortHeading?.setAttribute('aria-sort', order === 'ascending' ? 'descending' : 'ascending');
            updateRows();
        });
    });
    render();
    live = initIdSheetSync(sheet, table, toolbar, editor, range, (rows, outside) => {
        const scroll = sheet.querySelector('.sheet-scroll');
        const {scrollLeft, scrollTop} = scroll;
        // Formatting history is keyed by physical row. Drop it if a different student now occupies that row.
        if (all.some(([line, row]) => rows[line]?.student_no !== row.student_no || rows[line]?.campus !== row.campus)) {
            toolbar.resetRows();
        }
        all = Object.entries(rows);
        records.clear();
        for (const [line, row] of all) records.set(line, row);
        sheet.querySelector('.table-count').textContent = all.length + ' campus rows';
        sheet.querySelector('[data-outside]').textContent = outside;
        const count = document.querySelector('[data-import-count]');
        if (count) count.textContent = all.length;
        updateRows(true);
        scroll.scrollLeft = scrollLeft;
        scroll.scrollTop = scrollTop;
    });
})();

function initIdSheetStatusTooltip(body) {
    const tip = document.createElement('div');
    tip.id = 'id-sheet-print-tooltip';
    tip.className = 'sheet-print-tooltip';
    tip.setAttribute('role', 'tooltip');
    tip.hidden = true;
    document.body.append(tip);
    let anchor;

    function hide() {
        if (!anchor) return;
        anchor.removeAttribute('aria-describedby');
        anchor = null;
        tip.hidden = true;
    }

    function show(event) {
        const cell = event.target.closest('td, th');
        const text = cell?.parentElement.dataset.printTooltip;
        if (!text || event.buttons || event.target.closest('button, input, a, select, textarea')) return hide();
        if (cell === anchor) return;
        hide();
        anchor = cell;
        tip.textContent = text;
        tip.hidden = false;
        cell.setAttribute('aria-describedby', tip.id);
        const rect = cell.getBoundingClientRect();
        const left = Math.min(rect.left, window.innerWidth - tip.offsetWidth - 8);
        const top = rect.top >= tip.offsetHeight + 8 ? rect.top - tip.offsetHeight - 6 : rect.bottom + 6;
        tip.style.left = Math.max(8, left) + 'px';
        tip.style.top = Math.max(8, Math.min(top, window.innerHeight - tip.offsetHeight - 8)) + 'px';
    }

    body.addEventListener('pointerover', show);
    body.addEventListener('pointerleave', hide);
    body.addEventListener('focusin', show);
    body.addEventListener('focusout', hide);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') hide(); });
    window.addEventListener('scroll', hide, true);
    window.addEventListener('resize', hide);
    return hide;
}
