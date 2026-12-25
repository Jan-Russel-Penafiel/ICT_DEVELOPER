const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/js/id-sheet-range.js'), 'utf8');

function grid() {
    const events = () => ({addEventListener(name, handler) { this[name] = handler; }});
    const window = events();
    const body = {...events(), rows: []};
    const table = {...events(), tBodies: [body]};
    const address = {};
    const toolbar = {setRange(cells) { this.cells = Array.from(cells); }};
    const excluded = [];
    const element = () => {
        const classes = new Set();
        return {classes, classList: {add: (...names) => names.forEach(name => classes.add(name)), remove: (...names) => names.forEach(name => classes.delete(name))}};
    };
    const headings = ['', 'A', 'B', 'C', 'D'].map((letter, cellIndex) => ({
        ...element(), cellIndex, dataset: {letter}, closest: selector => selector === 'th' ? headings[cellIndex] : {},
    }));
    for (let r = 0; r < 4; r++) {
        const row = {sectionRowIndex: r, dataset: {line: String(r + 2)}, hidden: r === 1, parentElement: body};
        row.cells = headings.map((heading, cellIndex) => ({
            ...element(), cellIndex, parentElement: row, colSpan: 1,
            closest: selector => selector === 'td' && cellIndex > 0 ? row.cells[cellIndex]
                : selector === 'th[scope="row"]' && cellIndex === 0 ? row.cells[cellIndex] : null,
            matches: selector => selector === (cellIndex === 0 ? 'th' : 'td'),
            scope: cellIndex === 0 ? 'row' : undefined,
            querySelector: () => cellIndex === 4 ? {} : null, scrollIntoView() {},
        }));
        body.rows.push(row);
    }
    const activate = (cell, rows) => range.select(cell, rows);
    const range = vm.runInNewContext(script + '\ninitIdSheetRange(table, headings, 1, toolbar, address, activate, line => excluded.push(line))',
        {window, table, headings, toolbar, address, activate, excluded});
    const cell = (row, col) => body.rows[row].cells[col];
    const down = (r, c, options = {}) => body.pointerdown({
        target: cell(r, c), button: 0, pointerType: 'mouse', preventDefault() {}, ...options,
    });
    return {window, body, table, address, toolbar, headings, range, cell, down, excluded};
}

test('any data cell selects a whole row and a downward drag skips hidden rows and controls', () => {
    const {window, body, address, toolbar, range, cell, down} = grid();
    down(0, 2);
    assert.equal(address.textContent, 'A2:C2');
    assert.deepEqual(toolbar.cells, [cell(0, 1), cell(0, 2), cell(0, 3)]);
    body.pointerover({buttons: 1, target: cell(3, 1)});
    window.pointerup();
    assert.equal(range.busy(), false);
    assert.equal(address.textContent, 'A2:C5');
    assert.equal(toolbar.cells.length, 9);
    assert.ok(cell(2, 3).classes.has('sheet-range'));
    assert.ok(!cell(1, 2).classes.has('sheet-range'));
    assert.ok(!cell(0, 4).classes.has('sheet-range'));
    down(2, 3);
    assert.equal(toolbar.cells.length, 3);
    assert.ok(!cell(3, 1).classes.has('sheet-range'));
    down(0, 1, {shiftKey: true});
    assert.equal(address.textContent, 'A2:C4');
});

test('touch and Shift+Down extend full rows while Alt-click and explicit column selection stay precise', () => {
    const {body, table, address, toolbar, headings, range, cell, down} = grid();
    body.click({target: cell(0, 3), pointerType: 'touch'});
    range.move(1, 0);
    assert.equal(address.textContent, 'A2:C4');
    down(2, 2, {altKey: true});
    assert.deepEqual(toolbar.cells, [cell(2, 2)]);
    table.click({target: headings[2], shiftKey: true, preventDefault() {}, stopImmediatePropagation() {}});
    assert.deepEqual(toolbar.cells, [cell(0, 2), cell(2, 2), cell(3, 2)]);
});

test('Ctrl+left click toggles individual rows in a multi-row selection', () => {
    const {window, body, address, toolbar, cell, down, excluded} = grid();
    down(0, 2);
    body.pointerover({buttons: 1, target: cell(3, 1)});
    window.pointerup();
    assert.equal(toolbar.cells.length, 9);

    down(3, 1, {ctrlKey: true});
    body.click({target: cell(3, 1), pointerType: 'mouse', ctrlKey: true, detail: 1, preventDefault() {}, stopImmediatePropagation() {}});
    assert.equal(toolbar.cells.length, 6);
    assert.equal(address.textContent, 'Rows 2, 4');
    assert.deepEqual(excluded, ['5']);
    assert.ok(!cell(3, 1).classes.has('sheet-range'));

    down(3, 1, {ctrlKey: true});
    body.click({target: cell(3, 1), pointerType: 'mouse', ctrlKey: true, detail: 1, preventDefault() {}, stopImmediatePropagation() {}});
    assert.equal(toolbar.cells.length, 9);
    assert.equal(address.textContent, 'Rows 2, 4, 5');
    assert.ok(cell(3, 1).classes.has('sheet-range'));
});

test('Ctrl+left click can clear the only selected row', () => {
    const {body, address, toolbar, cell, down} = grid();
    down(0, 2);
    down(0, 2, {ctrlKey: true});
    body.click({target: cell(0, 2), pointerType: 'mouse', ctrlKey: true, detail: 1, preventDefault() {}, stopImmediatePropagation() {}});
    assert.equal(toolbar.cells.length, 0);
    assert.equal(address.textContent, '');
    assert.ok(!cell(0, 2).classes.has('sheet-range'));
});

test('Ctrl+left click on a row number excludes that row from the selection', () => {
    const {window, body, address, toolbar, cell, down} = grid();
    down(0, 2);
    body.pointerover({buttons: 1, target: cell(3, 1)});
    window.pointerup();

    body.pointerdown({
        target: cell(3, 0), button: 0, pointerType: 'mouse', ctrlKey: true, preventDefault() {},
    });
    body.click({target: cell(3, 0), pointerType: 'mouse', ctrlKey: true, detail: 0, preventDefault() {}, stopImmediatePropagation() {}});

    assert.equal(toolbar.cells.length, 6);
    assert.equal(address.textContent, 'Rows 2, 4');
    assert.ok(!cell(3, 1).classes.has('sheet-range'));
});
