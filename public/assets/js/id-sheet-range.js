function initIdSheetRange(table, headings, offset, toolbar, address, activate) {
    const body = table.tBodies[0];
    let anchor = null;
    let end = null;
    let dragging = false;
    let wholeRows = true;
    let marked = [];
    const classes = ['sheet-range', 'range-top', 'range-bottom', 'range-left', 'range-right', 'range-end', 'range-header'];

    function valid(cell) {
        return cell?.matches('td') && !cell.matches('.sheet-spacer') && cell.colSpan === 1 && cell.cellIndex >= offset
            && !cell.querySelector('input,button,form,.row-actions') && !cell.parentElement.hidden;
    }

    function clear() {
        for (const element of marked) element.classList.remove(...classes);
        marked = [];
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
        if (cells.length) {
            cells.at(-1).classList.add('range-end');
            address.textContent = name(cells[0]) + (cells.length > 1 ? ':' + name(cells.at(-1)) : '');
            toolbar.setRange(cells);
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
        if (event.button !== 0 || event.pointerType === 'touch' || !valid(cell)) return;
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
        if (!valid(event.target.closest('td'))) return;
        if (event.shiftKey && anchor) extend(event.target.closest('td'));
        else if (!event.pointerType || event.pointerType === 'touch') activate(event.target.closest('td'), !event.altKey);
    });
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
