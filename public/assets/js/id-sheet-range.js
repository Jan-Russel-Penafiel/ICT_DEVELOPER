function initIdSheetRange(table, headings, offset, toolbar, address, activate, excludeRow = () => {}) {
    const body = table.tBodies[0];
    let anchor = null;
    let end = null;
    let dragging = false;
    let wholeRows = true;
    let ignoreClick = false;
    let marked = [];
    let selectedCells = [];
    const classes = ['sheet-range', 'range-top', 'range-bottom', 'range-left', 'range-right', 'range-end', 'range-header'];

    function valid(cell) {
        return cell?.matches('td') && !cell.matches('.sheet-spacer') && cell.colSpan === 1 && cell.cellIndex >= offset
            && !cell.querySelector('input,button,form,.row-actions') && !cell.parentElement.hidden;
    }

    function clear() {
        for (const element of marked) element.classList.remove(...classes);
        marked = [];
        selectedCells = [];
        toolbar.setRange([]);
    }

    function mark(element, name) {
        element.classList.add(name);
        marked.push(element);
    }

    function name(cell) {
        const row = cell.parentElement;
        return headings[cell.cellIndex].dataset.letter + (row.dataset.line || row.rowIndex + 1);
    }

    function extend(target, rows = wholeRows) {
        if (!anchor || !valid(target)) return;
        if (end && rows === wholeRows && (end === target || (rows && end.parentElement === target.parentElement))) return;
        clear();
        end = target;
        wholeRows = rows;
        const left = rows ? offset : Math.min(anchor.cellIndex, end.cellIndex);
        const right = rows ? headings.length - 1 : Math.max(anchor.cellIndex, end.cellIndex);
        const top = Math.min(anchor.parentElement.sectionRowIndex, end.parentElement.sectionRowIndex);
        const bottom = Math.max(anchor.parentElement.sectionRowIndex, end.parentElement.sectionRowIndex);
        const cells = [];
        if (!rows) {
            for (let c = left; c <= right; c++) mark(headings[c], 'range-header');
        }
        for (let r = top; r <= bottom; r++) {
            const row = body.rows[r];
            if (row.hidden) continue;
            if (row.cells[0].matches('th')) mark(row.cells[0], 'range-header');
            const first = cells.length;
            for (let c = left; c <= right; c++) {
                const cell = row.cells[c];
                if (!valid(cell)) continue;
                cells.push(cell);
                mark(cell, 'sheet-range');
                if (r === top) cell.classList.add('range-top');
                if (r === bottom) cell.classList.add('range-bottom');
            }
            if (cells.length > first) {
                cells[first].classList.add('range-left');
                cells.at(-1).classList.add('range-right');
            }
        }
        selectedCells = cells;
        if (cells.length) {
            cells.at(-1).classList.add('range-end');
            address.textContent = name(cells[0]) + (cells.length > 1 ? ':' + name(cells.at(-1)) : '');
            toolbar.setRange(cells);
        }
    }

    function showSelectedRows(cells) {
        clear();
        const rows = new Map();
        for (const cell of cells) {
            if (!rows.has(cell.parentElement)) rows.set(cell.parentElement, []);
            rows.get(cell.parentElement).push(cell);
        }
        for (const [row, rowCells] of rows) {
            mark(row.cells[0], 'range-header');
            for (const cell of rowCells) mark(cell, 'sheet-range');
            rowCells[0].classList.add('range-top', 'range-bottom', 'range-left');
            rowCells.at(-1).classList.add('range-top', 'range-bottom', 'range-right');
        }
        selectedCells = cells;
        anchor = cells[0];
        end = cells.at(-1);
        wholeRows = true;
        address.textContent = 'Rows ' + [...rows.keys()].map(row => row.dataset.line).join(', ');
        toolbar.setRange(cells);
    }

    function toggleRow(row) {
        const selected = selectedCells.some(cell => cell.parentElement === row);
        if (selected) excludeRow(row.dataset.line);
        const next = selected
            ? selectedCells.filter(cell => cell.parentElement !== row)
            : [...selectedCells, ...[...row.cells].filter(valid)];
        if (next.length) {
            showSelectedRows(next);
        } else {
            clear();
            anchor = null;
            end = null;
            address.textContent = '';
        }
    }

    function select(cell, rows = true) {
        clear();
        anchor = valid(cell) ? cell : null;
        end = null;
        if (anchor) extend(anchor, rows);
    }

    table.addEventListener('click', event => {
        const heading = event.target.closest('th');
        if (!event.shiftKey || !heading) return;
        const row = heading.closest('tr');
        const cells = (row.parentElement === body ? [...row.cells] : [...body.rows].map(item => item.cells[heading.cellIndex]))
            .filter(valid);
        if (!cells.length) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        activate(cells[0], row.parentElement === body);
        extend(cells.at(-1));
    }, true);

    body.addEventListener('pointerdown', event => {
        const cell = event.target.closest('td');
        const rowHeader = event.target.closest('th[scope="row"]');
        const row = valid(cell) ? cell.parentElement
            : rowHeader?.parentElement.parentElement === body && !rowHeader.parentElement.hidden
                ? rowHeader.parentElement : null;
        ignoreClick = false;
        if (event.button !== 0 || event.pointerType === 'touch') return;
        if (event.ctrlKey && anchor && wholeRows && selectedCells.length && row) {
            event.preventDefault();
            toggleRow(row);
            ignoreClick = true;
            return;
        }
        if (!valid(cell)) return;
        event.preventDefault();
        if (event.shiftKey && anchor) extend(cell);
        else activate(cell, !event.altKey);
        dragging = true;
    });
    body.addEventListener('pointerover', event => {
        if (dragging && (event.buttons & 1)) extend(event.target.closest('td'));
    });
    for (const type of ['pointerup', 'pointercancel', 'blur']) {
        window.addEventListener(type, () => { dragging = false; });
    }
    body.addEventListener('click', event => {
        if (ignoreClick) {
            ignoreClick = false;
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        if (!valid(event.target.closest('td'))) return;
        if (event.shiftKey && anchor) extend(event.target.closest('td'));
        else if (!event.pointerType || event.pointerType === 'touch') activate(event.target.closest('td'), !event.altKey);
    });
    body.addEventListener('keydown', () => { ignoreClick = false; }, true);
    function move(vertical, horizontal) {
        if (!end) return;
        let r = end.parentElement.sectionRowIndex + vertical;
        while (vertical && body.rows[r]?.hidden) r += vertical;
        const target = body.rows[r]?.cells[end.cellIndex + horizontal];
        if (valid(target)) {
            extend(target, wholeRows && horizontal === 0);
            target.scrollIntoView({block: 'nearest', inline: 'nearest'});
        }
    }

    return {select, move, busy: () => dragging};
}
