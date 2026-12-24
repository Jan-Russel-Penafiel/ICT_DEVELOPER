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
    const element = () => {
        const classes = new Set();
        return {classes, classList: {add: name => classes.add(name), remove: (...names) => names.forEach(name => classes.delete(name))}};
    };
    const headings = ['', 'A', 'B', 'C', 'D'].map((letter, cellIndex) => ({
        ...element(), cellIndex, dataset: {letter}, closest: selector => selector === 'th' ? headings[cellIndex] : {},
    }));
    for (let r = 0; r < 4; r++) {
        const row = {sectionRowIndex: r, dataset: {line: String(r + 2)}, hidden: r === 1, parentElement: body};
        row.cells = headings.map((heading, cellIndex) => ({
            ...element(), cellIndex, parentElement: row, colSpan: 1,
            closest: selector => selector === 'td' ? row.cells[cellIndex] : null,
            matches: selector => selector === (cellIndex === 0 ? 'th' : 'td'),
            querySelector: () => cellIndex === 4 ? {} : null, scrollIntoView() {},
        }));
        body.rows.push(row);
    }
    const activate = (cell, rows) => range.select(cell, rows);
    const range = vm.runInNewContext(script + '\ninitIdSheetRange(table, headings, 1, toolbar, address, activate)',
        {window, table, headings, toolbar, address, activate});
    const cell = (row, col) => body.rows[row].cells[col];
    const down = (r, c, options = {}) => body.pointerdown({
        target: cell(r, c), button: 0, pointerType: 'mouse', preventDefault() {}, ...options,
    });
    return {window, body, table, address, toolbar, headings, range, cell, down};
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
