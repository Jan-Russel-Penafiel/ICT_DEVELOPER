function initIdSheetEditor(sheet, table, headings, toolbar, records, selectCell, render) {
    const form = sheet.querySelector('[data-sheet-editor]');
    const body = table.tBodies[0];
    const save = form.querySelector('[data-save]');
    const discard = form.querySelector('[data-discard]');
    const status = form.querySelector('[data-edit-count]');
    const error = form.querySelector('[data-edit-error]');
    const help = form.querySelector('.sheet-edit-help');
    const hint = help.textContent;
    const address = sheet.querySelector('[data-address]');
    const value = sheet.querySelector('[data-value]');
    const limit = Number(form.dataset.limit);
    const printLimit = Number(form.dataset.printLimit);
    const legend = new Map([...sheet.querySelectorAll('[data-print-color]')].map(button => [button.dataset.printColor, button]));
    const chooser = sheet.querySelector('[data-save-status]');
    let selection = '';
    const changes = new Map();
    const dirty = () => changes.size > 0;
    const changed = (line, field) => changes.has(line + ':' + field);
    const read = (line, field) => changes.get(line + ':' + field)?.value ?? records.get(line)[field] ?? '';
    let inputs = [];
    let mode = '';
    let saving = false;
    let refreshSaved;

    toolbar.onSelection(cells => {
        const lines = new Set();
        for (const cell of cells) {
            if (headings[cell.cellIndex].hasAttribute('data-mapped')) lines.add(cell.parentElement.dataset.line);
        }
        selection = lines.size === 1 ? 'Row ' + lines.values().next().value : lines.size ? lines.size + ' rows' : '';
        if (!saving) message('');
        if (!saving && !dirty()) {
            save.disabled = !selection;
            status.textContent = selection ? selection + ' selected' : 'No changes';
        }
    });

    toolbar.onFormat(edits => {
        if (saving) return;
        for (const {line, field, format} of edits) {
            const key = line + ':' + field;
            const item = changes.get(key) ?? {line, field};
            item.format = {...item.format, ...format};
            changes.set(key, item);
        }
        sync();
    });

    function message(text) {
        error.textContent = text;
        error.hidden = !text;
    }

    function withinLimit() {
        if (changes.size <= limit) return true;
        const lines = new Set();
        for (const item of changes.values()) {
            if (item.value !== undefined || !legend.has(item.format?.backgroundColor)
                || Object.keys(item.format).length !== 1) return false;
            lines.add(item.line);
        }
        return lines.size <= printLimit;
    }

    function sync() {
        const tooMany = !withinLimit();
        save.disabled = !dirty() || saving || tooMany;
        discard.disabled = !dirty() || saving;
        status.textContent = saving ? 'Saving…' : dirty()
            ? changes.size + (changes.size === 1 ? ' unsaved change' : ' unsaved changes') : 'No changes';
        sheet.querySelectorAll('[data-roster] tbody button.button').forEach(button => { button.disabled = dirty(); });
        document.querySelectorAll('.sheet-settings form.sheet-fields button').forEach(button => { button.disabled = dirty(); });
        message(tooMany ? 'Save up to ' + limit + ' edited cells or ' + printLimit + ' rows of print colors at once.' : '');
    }

    function excludeRow(line) {
        for (const [key, item] of changes) {
            if (String(item.line) !== String(line) || !item.format
                || !Object.prototype.hasOwnProperty.call(item.format, 'backgroundColor')) continue;
            delete item.format.backgroundColor;
            if (Object.keys(item.format).length === 0) delete item.format;
            if (item.value === undefined && !item.format) changes.delete(key);
        }
        toolbar.excludeRows([line]);
        message('');
        sync();
    }

    function stage(cell, text) {
        const line = cell.parentElement.dataset.line;
        const field = headings[cell.cellIndex].dataset.field;
        const key = line + ':' + field;
        const item = changes.get(key) ?? {line: Number(line), field};
        if (text === (records.get(line)[field] ?? '')) delete item.value;
        else item.value = text;
        if (item.value === undefined && !item.format) changes.delete(key);
        else changes.set(key, item);
        cell.classList.toggle('sheet-modified', changes.has(key));
    }

    function close() {
        for (const input of inputs) {
            const cell = input.parentElement;
            const field = headings[cell.cellIndex].dataset.field;
            cell.classList.remove('sheet-editing');
            toolbar.setValue(cell, read(cell.parentElement.dataset.line, field));
        }
        inputs = [];
        mode = '';
        help.textContent = hint;
    }

    body.addEventListener('focusout', event => {
        if (!event.target.matches('.sheet-input')) return;
        setTimeout(() => {
            if (!inputs.includes(document.activeElement)) close();
        }, 0);
    });

    function open(cells, initial, scope = 'cell') {
        if (saving || !cells.length) return;
        close();
        selectCell(null);
        mode = scope;
        if (mode === 'column') help.textContent = 'Enter moves down. Ctrl+Enter fills this column on the current page.';
        if (mode === 'row') help.textContent = 'Tab moves across editable cells. Escape reverts the current cell.';
        for (const cell of cells) {
            const line = cell.parentElement.dataset.line;
            const heading = headings[cell.cellIndex];
            const input = document.createElement('input');
            input.className = 'sheet-input';
            input.autocomplete = 'off';
            input.setAttribute('aria-label', heading.querySelector('.sheet-sort').textContent + ', row ' + line);
            input.defaultValue = read(line, heading.dataset.field);
            input.addEventListener('focus', () => {
                address.textContent = heading.dataset.letter + line;
                value.textContent = input.value;
                input.select();
            });
            input.addEventListener('input', () => {
                stage(cell, input.value);
                value.textContent = input.value;
                sync();
            });
            cell.classList.add('sheet-editing');
            if (!cell.hasAttribute('tabindex')) cell.tabIndex = -1;
            cell.replaceChildren(input);
            inputs.push(input);
        }
        inputs[0].focus();
        if (initial !== undefined) {
            inputs[0].value = initial;
            inputs[0].dispatchEvent(new Event('input'));
        }
    }

    function rowButton(number, row) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'sheet-row-edit';
        button.textContent = number.textContent;
        button.title = 'Edit row ' + number.textContent;
        button.setAttribute('aria-label', button.title);
        button.addEventListener('click', () => open([...row.querySelectorAll('.editable-cell')], undefined, 'row'));
        number.replaceChildren(button);
    }

    for (const heading of headings.filter(th => th.hasAttribute('data-editable'))) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'sheet-column-edit';
        button.textContent = heading.dataset.letter;
        button.title = 'Edit ' + heading.textContent + ' on this page';
        button.setAttribute('aria-label', button.title);
        button.addEventListener('click', () => {
            const cells = [...body.rows].map(row => row.cells[heading.cellIndex]).filter(cell => cell?.classList.contains('editable-cell'));
            open(cells, undefined, 'column');
        });
        heading.prepend(button);
    }

    body.addEventListener('keydown', event => {
        const input = event.target;
        if (!input.matches('.sheet-input') || event.isComposing) return;
        const cell = input.parentElement;
        if (event.key === 'Escape') {
            event.preventDefault();
            stage(cell, input.defaultValue);
            close();
            sync();
            cell.focus();
            return;
        }
        if (!['Enter', 'Tab'].includes(event.key)) return;
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey) && mode === 'column') {
            event.preventDefault();
            for (const target of inputs) {
                target.value = input.value;
                stage(target.parentElement, input.value);
            }
            sync();
            close();
            cell.focus();
            return;
        }
        const direction = event.shiftKey ? -1 : 1;
        const next = inputs[inputs.indexOf(input) + direction];
        if (next) {
            event.preventDefault();
            next.focus();
            return;
        }
        if (mode === 'cell') {
            const row = cell.parentElement;
            let index = cell.cellIndex + direction;
            if (event.key === 'Tab') {
                while (row.cells[index] && !row.cells[index].classList.contains('editable-cell')) index += direction;
            }
            const target = event.key === 'Tab' ? row.cells[index] : body.rows[row.sectionRowIndex + direction]?.cells[cell.cellIndex];
            if (target?.classList.contains('editable-cell')) {
                event.preventDefault();
                if (event.key === 'Enter') {
                    close();
                    target.tabIndex = -1;
                    target.focus();
                } else open([target]);
                return;
            }
        }
        if (event.key === 'Enter') {
            event.preventDefault();
            close();
            cell.focus();
        }
    });

    body.addEventListener('paste', event => {
        const start = event.target.closest('td');
        if (!start || saving || !event.clipboardData) return;
        const text = event.clipboardData.getData('text/plain');
        if (event.target.matches('.sheet-input') && !/[\t\r\n]/.test(text)) return;
        event.preventDefault();
        const rows = text.replace(/\r\n?/g, '\n').replace(/\n$/, '').split('\n');
        const targets = [];
        for (const [r, line] of rows.entries()) {
            const row = body.rows[start.parentElement.sectionRowIndex + r];
            for (const [c, entry] of line.split('\t').entries()) {
                const cell = row?.cells[start.cellIndex + c];
                if (!cell || !headings[cell.cellIndex].dataset.field) {
                    if (entry === '' && cell?.classList.contains('sheet-spacer')) continue;
                    return message('Paste within the visible worksheet rows and columns.');
                }
                if (!cell.classList.contains('editable-cell')) {
                    if (entry === '' || entry === toolbar.rawValue(cell)) continue;
                    return message('The pasted range changes a read-only cell. Check the range and paste again.');
                }
                targets.push([cell, entry]);
                if (targets.length > limit) return message('Paste up to ' + limit + ' editable cells at once.');
            }
        }
        close();
        for (const [cell, entry] of targets) {
            stage(cell, entry);
            toolbar.setValue(cell, entry);
        }
        sync();
        start.focus();
        value.textContent = toolbar.rawValue(start);
    });

    discard.addEventListener('click', async () => {
        if (!await window.confirm('Discard all unsaved worksheet changes, including other pages?')) return;
        close();
        changes.clear();
        toolbar.resetCloud(true);
        sync();
        render();
    });
    window.addEventListener('beforeunload', event => {
        if (!dirty()) return;
        event.preventDefault();
        event.returnValue = true;
    });

    const statusForm = chooser.querySelector('form');
    const printStatus = statusForm.querySelector('[data-save-color]');
    statusForm.addEventListener('submit', event => {
        event.preventDefault();
        const option = legend.get(printStatus.value);
        if (!chooser.open || !selection || dirty() || saving || !option) return;
        chooser.close();
        // Use the same mapped cells, validation and undo history as the toolbar.
        option.click();
        if (dirty() && !save.disabled) saveChanges();
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (event.submitter !== save || save.disabled) return;
        if (dirty()) return saveChanges();
        if (!selection || chooser.open) return;
        statusForm.reset();
        chooser.querySelector('[data-save-selection]').textContent = selection + ' selected';
        chooser.showModal();
    });

    async function saveChanges() {
        saving = true;
        sheet.dispatchEvent(new Event('sheet-saving'));
        close();
        sheet.inert = true;
        sync();
        const data = new FormData(form);
        data.set('changes', JSON.stringify([...changes.values()]));
        let failureMessage = 'Could not confirm the save. Refresh the worksheet before retrying.';
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: data, headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'},
                redirect: 'error',
            });
            const result = await response.json();
            if (!response.ok || result.success !== true) {
                if (typeof result.message === 'string') failureMessage = result.message;
                throw new Error();
            }
            for (const item of changes.values()) {
                if (item.value !== undefined) records.get(String(item.line))[item.field] = item.value.trim();
            }
            changes.clear();
            toolbar.resetCloud();
            body.querySelectorAll('.sheet-modified').forEach(cell => cell.classList.remove('sheet-modified'));
            failureMessage = '';
            await refreshSaved?.();
        } catch {
            // Keep the draft and require a correction or manual retry after a rejected write.
        } finally {
            saving = false;
            sheet.inert = false;
            sync();
            message(failureMessage);
            if (!failureMessage) status.textContent = 'Saved';
            else sheet.dispatchEvent(new Event('sheet-rejected'));
        }
    }

    return {
        open, close, read, changed, dirty, rowButton, excludeRow, busy: () => saving || dirty() || !!inputs.length,
        afterSave(callback) { refreshSaved = callback; },
    };
}
