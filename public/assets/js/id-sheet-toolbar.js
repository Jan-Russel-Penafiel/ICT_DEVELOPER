function initIdSheetToolbar(sheet, table) {
    const bar = sheet.querySelector('.sheet-menubar');
    const controls = Object.fromEntries([...bar.querySelectorAll('[data-tool]')].map(el => [el.dataset.tool, el]));
    const formats = new Map();
    const originals = new WeakMap();
    const undo = [];
    const redo = [];
    const toggles = ['bold', 'italic', 'strike', 'border'];
    const properties = ['fontFamily', 'color', 'backgroundColor', 'textAlign', 'verticalAlign', 'whiteSpace', 'writingMode'];
    const defaults = Object.fromEntries(properties.map(name => [name, controls[name].value]));
    const numericTools = ['currency', 'percent', 'less', 'moreDecimals', 'number'];
    let selected = null;
    let brush = null;
    const legend = [...sheet.querySelectorAll('[data-print-color]')];
    const hint = sheet.querySelector('[data-print-hint]');
    const canHighlight = table.hasAttribute?.('data-roster')
        ? !!sheet.querySelector('[data-sheet-editor]')
        : hint?.hasAttribute?.('data-can-highlight');
    const initialHint = hint?.textContent;
    const printColor = value => legend.find(button => button.dataset.printColor === value?.toLowerCase());

    // Sorting and paging change the visible position, but not the physical worksheet line.
    function key(cell) {
        const row = cell.parentElement.dataset;
        return (row.line || row.requestId) + ':' + cell.cellIndex;
    }

    function rawValue(cell) {
        return originals.get(cell) ?? cell.textContent;
    }

    function isNumeric(cell) {
        const field = table.tHead.rows[0].cells[cell.cellIndex].dataset.field;
        return field && !['student_no', 'contact_no', 'contact_no_2', 'birthday', 'released_at', 'qr', 'status'].includes(field)
            && /^-?(?:0|[1-9]\d*)(?:\.\d+)?$/.test(rawValue(cell)) && rawValue(cell).length <= 15;
    }

    function display(cell, format) {
        for (const name of properties) cell.style[name] = format[name] || '';
        cell.style.fontSize = format.size ? format.size + 'px' : '';
        cell.style.fontWeight = format.bold ? 'bold' : '';
        cell.classList.toggle('sheet-ink', !!format.color);
        cell.classList.toggle('sheet-sized', !!format.size);
        cell.classList.toggle('sheet-bold', !!format.bold);
        cell.style.fontStyle = format.italic ? 'italic' : '';
        cell.style.textDecoration = format.strike ? 'line-through' : '';
        cell.style.boxShadow = format.border ? 'inset 0 0 0 1px currentColor' : '';
        cell.style.maxWidth = format.whiteSpace === 'normal' ? '15em' : '';
        if (cell.querySelector('.sheet-input')) return;
        if (format.rawNumber !== undefined && cell.textContent === format.formattedNumber) {
            originals.set(cell, format.rawNumber);
        }
        if (format.number && isNumeric(cell)) {
            const raw = rawValue(cell);
            originals.set(cell, raw);
            const digits = format.digits ?? 2;
            cell.textContent = Number(raw).toLocaleString('en-US', {
                style: format.number, currency: 'USD', minimumFractionDigits: digits, maximumFractionDigits: digits,
            });
        } else if (originals.has(cell)) {
            cell.textContent = originals.get(cell);
            originals.delete(cell);
        }
    }

    function sync() {
        for (const button of legend) button.disabled = !canHighlight || !selected;
        const format = selected ? effective(key(selected)) : {};
        const numeric = selected && isNumeric(selected);
        for (const name of [...properties, ...toggles, 'paint', 'smaller', 'larger', 'size']) {
            controls[name].disabled = !selected;
        }
        for (const name of numericTools) controls[name].disabled = !numeric;
        for (const name of toggles) controls[name].setAttribute('aria-pressed', !!format[name]);
        for (const name of properties) controls[name].value = format[name] || defaults[name];
        for (const name of ['color', 'backgroundColor']) {
            // Allow the same color to be chosen twice, including on an already highlighted row.
            controls[name].selectedIndex = -1;
            controls[name].parentElement.style.setProperty('--swatch', format[name] || (name === 'color' ? '#87ceeb' : '#ffff00'));
        }
        controls.backgroundColor.disabled = !selected || !canHighlight;
        controls.number.value = format.number || '';
        controls.size.value = format.size ?? 13;
        controls.undo.disabled = !undo.length;
        controls.redo.disabled = !redo.length;
        controls.paint.setAttribute('aria-pressed', !!brush);
        controls.more.querySelector('[value="clear"]').disabled = !selected;
        table.classList.toggle('sheet-painting', !!brush);
    }

    const cloudKeys = [...toggles, ...properties, 'size', 'number', 'digits'];
    let range = [];
    let onFormat = null;
    let onSelection = null;
    const remote = new Map();
    const effective = id => ({...remote.get(id), ...formats.get(id)});

    function apply(steps, direction) {
        const edits = [];
        const visible = new Map([...table.tBodies[0].querySelectorAll('td[data-format-id]')].map(cell => [key(cell), cell]));
        for (const step of steps) {
            const {id, line, field, names} = step;
            const format = {...formats.get(id)};
            for (const name of names) format[name] = step[direction][name] ?? null;
            formats.set(id, format);
            const cell = visible.get(id);
            const result = effective(id);
            if (cell) display(cell, result);
            if (onFormat && field) {
                const patch = {};
                for (const name of names) {
                    if (cloudKeys.includes(name)) patch[name] = result[name] === '' ? null : result[name] ?? null;
                }
                if (Object.keys(patch).length) edits.push({line, field, format: patch});
            }
        }
        if (edits.length) onFormat(edits);
        sync();
    }

    function change(format, names = Object.keys(format || {})) {
        if (!selected || selected.parentElement.hidden) return;
        const target = range.length ? range : [selected];
        const mark = names.includes('backgroundColor') && printColor(format?.backgroundColor);
        if (mark) {
            if (!canHighlight) {
                hint.textContent = 'Editing permission is required to change print status.';
                return;
            }
            if (!onFormat) return updateRequests(target, mark.dataset.printStatus);
            if (!target.some(cell => table.tHead.rows[0].cells[cell.cellIndex].hasAttribute('data-mapped'))) {
                hint.textContent = 'Select a column in the connected sheet or the Status column.';
                return;
            }
        }
        const steps = [];
        for (const cell of target) {
            if (cell.matches('.sheet-spacer')) continue;
            const id = key(cell);
            const before = effective(id);
            const after = {...before};
            const heading = table.tHead.rows[0].cells[cell.cellIndex];
            const field = heading.hasAttribute?.('data-mapped') ? heading.dataset.field : null;
            if (onFormat && !field) continue;
            const keys = (format ? names : cloudKeys).filter(name => cloudKeys.includes(name)
                && (!['number', 'digits'].includes(name) || isNumeric(cell)));
            if (!keys.length) continue;
            for (const name of keys) after[name] = format?.[name] ?? null;
            steps.push({id, before, after, names: keys, line: Number(cell.parentElement.dataset.line), field});
        }
        if (!steps.length) return;
        undo.push(steps);
        if (undo.length > 100) undo.shift();
        redo.length = 0;
        apply(steps, 'after');
    }

    function updateRequests(cells, status) {
        const form = sheet.querySelector('[data-bulk-request-form]');
        const rows = [...new Set(cells.map(cell => cell.parentElement))].filter(row => !row.hidden);
        if (!form || !rows.length || rows.length > 100) {
            hint.textContent = 'Select up to 100 visible requests.';
            return;
        }
        const next = status === 'printed' ? 'printed' : 'verified';
        const action = form.querySelector('[data-bulk-action]');
        const select = form.querySelector('[data-bulk-status]');
        const allowed = select.querySelector('[value="' + next + '"]').dataset.bulkAllowedFrom.split(',');
        const changed = rows.filter(row => row.dataset.bulkCurrentStatus !== next);
        if (!changed.length || changed.some(row => row.dataset.bulkStatusAuthorized !== 'true'
            || !allowed.includes(row.dataset.bulkCurrentStatus))) {
            hint.textContent = !changed.length ? 'Already at this status.' : 'Check permissions and the next allowed status for each selected request.';
            return;
        }
        action.value = 'status';
        action.dispatchEvent(new Event('change'));
        select.value = next;
        select.dispatchEvent(new Event('change'));
        for (const box of table.querySelectorAll('[data-bulk-checkbox]')) box.checked = changed.includes(box.closest('tr'));
        form.requestSubmit();
    }

    function history(from, to, direction) {
        const steps = from.pop();
        if (!steps) return;
        to.push(steps);
        apply(steps, direction);
    }

    function receive(styles) {
        for (const cell of table.tBodies[0].querySelectorAll('td[data-format-id]')) {
            const id = key(cell);
            const field = table.tHead.rows[0].cells[cell.cellIndex].dataset.field;
            const format = styles[cell.parentElement.dataset.line]?.[field];
            const prior = remote.get(id);
            if (format) remote.set(id, format);
            else remote.delete(id);
            if (JSON.stringify(prior) !== JSON.stringify(format)) display(cell, effective(id));
        }
        sync();
    }

    function resetCloud(discard = false) {
        // A successful save confirms drafts across all pages, even if the next read is delayed.
        if (!discard) for (const id of formats.keys()) remote.set(id, effective(id));
        formats.clear();
        if (discard) {
            undo.length = 0;
            redo.length = 0;
        }
    }

    function select(cell) {
        range = [];
        if (legend.length) hint.textContent = initialHint;
        selected?.classList.remove('sheet-selected');
        selected = cell && !cell.matches('.sheet-spacer') && !cell.querySelector('button, form, input, .row-actions') ? cell : null;
        selected?.classList.add('sheet-selected');
        if (selected) selected.dataset.formatId = key(selected);
        const copy = brush;
        brush = null;
        if (copy && selected) {
            if (!isNumeric(selected)) {
                delete copy.number;
                delete copy.digits;
            }
            change(copy);
        } else sync();
    }

    function restore(cell) {
        const id = key(cell);
        cell.dataset.formatId = id;
        if (formats.has(id) || remote.has(id)) display(cell, effective(id));
    }

    function toggleBar() {
        const tools = bar.querySelector('.sheet-format');
        tools.hidden = !tools.hidden;
        controls.collapse.setAttribute('aria-expanded', !tools.hidden);
        controls.collapse.title = tools.hidden ? 'Expand toolbar' : 'Collapse toolbar';
        controls.collapse.setAttribute('aria-label', controls.collapse.title);
    }

    function command(name, value) {
        const format = selected ? effective(key(selected)) : {};
        switch (name) {
            case 'find': {
                const search = sheet.querySelector('.table-search');
                search.focus();
                search.select();
                return;
            }
            case 'print': return window.print();
            case 'undo': return history(undo, redo, 'before');
            case 'redo': return history(redo, undo, 'after');
            case 'collapse': return toggleBar();
            case 'zoom':
                table.style.zoom = Number(value) / 100;
                return;
            case 'more':
                controls.more.value = '';
                if (value === 'clear') change(undefined);
                if (value === 'grid') table.classList.toggle('sheet-no-grid');
                if (value === 'formula') sheet.querySelector('.sheet-formula').toggleAttribute('hidden');
                return;
            case 'paint':
                brush = brush ? null : format;
                return sync();
            case 'size':
            case 'larger':
            case 'smaller': {
                const size = name === 'size' ? Number(value) : (format.size ?? 13) + (name === 'larger' ? 1 : -1);
                if (!Number.isInteger(size) || size < 8 || size > 48) return sync();
                format.size = size;
                break;
            }
            case 'less':
            case 'moreDecimals': {
                const digits = format.digits ?? (format.number ? 2 : (rawValue(selected).split('.')[1] || '').length);
                format.digits = Math.max(0, Math.min(12, digits + (name === 'less' ? -1 : 1)));
                format.number ||= 'decimal';
                break;
            }
            case 'currency':
            case 'percent':
            case 'number':
                format.number = name === 'number' ? value : name;
                delete format.digits;
                break;
            default:
                if (toggles.includes(name)) format[name] = !format[name];
                else if (properties.includes(name)) format[name] = value;
                else return;
        }
        if (['smaller', 'larger', 'size'].includes(name)) change(format, ['size']);
        else if (numericTools.includes(name)) change(format, ['number', 'digits']);
        else change(format, [name]);
    }

    for (const button of legend) {
        button.addEventListener('click', () => command('backgroundColor', button.dataset.printColor));
    }
    for (const [name, control] of Object.entries(controls)) {
        const event = control.matches('button') ? 'click' : 'change';
        control.addEventListener(event, () => command(name, control.value));
    }
    sheet.addEventListener('keydown', event => {
        if (event.key === 'Escape' && brush) {
            brush = null;
            sync();
        }
    });
    sync();
    function setValue(cell, text) {
        originals.delete(cell);
        cell.textContent = text;
        restore(cell);
    }

    function excludeRows(lines) {
        const excluded = new Set(lines.map(String));
        for (const [id, format] of formats) {
            const line = id.slice(0, id.indexOf(':'));
            if (!excluded.has(line) || !Object.prototype.hasOwnProperty.call(format, 'backgroundColor')) continue;
            delete format.backgroundColor;
            if (Object.keys(format).length) formats.set(id, format);
            else formats.delete(id);
        }
        for (const stack of [undo, redo]) {
            for (let index = stack.length - 1; index >= 0; index--) {
                stack[index] = stack[index].filter(step => {
                    if (!excluded.has(String(step.line))) return true;
                    step.names = step.names.filter(name => name !== 'backgroundColor');
                    return step.names.length > 0;
                });
                if (!stack[index].length) stack.splice(index, 1);
            }
        }
        for (const cell of table.tBodies[0].querySelectorAll('td[data-format-id]')) {
            if (excluded.has(String(cell.parentElement.dataset.line))) display(cell, effective(key(cell)));
        }
        sync();
    }

    return {
        select, restore, rawValue, setValue, receive, resetCloud, excludeRows,
        resetRows() {
            formats.clear();
            remote.clear();
            resetCloud(true);
        },
        setRange(cells) {
            range = cells;
            onSelection?.(cells);
        },
        onSelection(callback) { onSelection = callback; },
        onFormat(callback) { onFormat = callback; },
    };
}
