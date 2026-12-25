const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/js/id-sheet-toolbar.js'), 'utf8');

function openSheet(canHighlight = true) {
    const controls = {};
    const classList = {add() {}, remove() {}, toggle() {}};
    const tools = 'find undo redo print paint zoom currency percent less moreDecimals number fontFamily smaller size larger bold italic strike color backgroundColor border textAlign verticalAlign whiteSpace writingMode more collapse';
    for (const tool of tools.split(' ')) {
        controls[tool] = {
            dataset: {tool}, value: '', matches: () => true, setAttribute() {},
            parentElement: {style: {setProperty() {}}},
            querySelector: () => ({}),
            addEventListener(_, handler) { this.run = handler; },
        };
    }
    const bar = {querySelectorAll: () => Object.values(controls)};
    const legend = ['#87ceeb', '#ffff00'].map((printColor, index) => ({
        dataset: {printColor, printStatus: index ? 'printed' : 'ready_to_print'},
        addEventListener(_, handler) { this.run = handler; },
    }));
    const hint = {hasAttribute: () => canHighlight, textContent: 'Select cells'};
    const sheet = {
        querySelector: selector => selector === '[data-print-hint]' ? hint : bar,
        querySelectorAll: () => legend, addEventListener() {},
    };
    const visible = new Map();
    const table = {
        classList,
        tHead: {rows: [{cells: ['year_level', 'student_no', 'contact_no', 'contact_no_2', 'birthday', 'qr', 'status'].map(field => ({
            dataset: {field}, hasAttribute: name => name === 'data-mapped',
        }))}]},
        tBodies: [{querySelector: selector => visible.get(selector), querySelectorAll: () => [...visible.values()]}],
    };
    const toolbar = vm.runInNewContext(script + '\ninitIdSheetToolbar(sheet, table)', {
        sheet, table, CSS: {escape: id => id},
    });
    function row(line, cellIndex, textContent) {
        const cell = {
            parentElement: {dataset: {line}}, cellIndex, textContent,
            dataset: {}, style: {}, classList, matches: () => false, querySelector: () => null,
        };
        visible.set('[data-format-id="' + line + ':' + cellIndex + '"]', cell);
        toolbar.restore(cell);
        return cell;
    }
    return {row, controls, toolbar, legend, hint, visible};
}

test('manual save keeps confirmed row formatting across pages and discard restores it', () => {
    const {row, controls, toolbar, legend, visible} = openSheet();
    const cells = [row(2, 0, '3'), row(2, 1, '0123'), row(2, 6, 'Printed')];
    const writes = [];
    toolbar.onFormat(edits => writes.push(JSON.parse(JSON.stringify(edits))));
    toolbar.select(cells[0]);
    toolbar.setRange(cells);
    legend[1].run();
    controls.bold.run();
    assert.deepEqual(writes[1][2], {line: 2, field: 'status', format: {bold: true}});
    controls.currency.run();
    controls.moreDecimals.run();
    assert.deepEqual(writes.at(-1), [{line: 2, field: 'year_level', format: {number: 'currency', digits: 3}}]);
    toolbar.resetCloud();
    visible.clear();
    row(103, 0, '4');
    toolbar.receive({});
    const restored = row(2, 6, 'Printed');
    assert.equal(restored.style.backgroundColor, '#ffff00');
    assert.equal(restored.style.fontWeight, 'bold');
    assert.equal(row(2, 0, '3').textContent, '$3.000');
    toolbar.select(restored);
    legend[0].run();
    toolbar.resetCloud(true);
    assert.equal(row(2, 6, 'Printed').style.backgroundColor, '#ffff00');
    toolbar.receive({});
    assert.equal(row(2, 6, 'Printed').style.backgroundColor, undefined);
});

test('print legend highlights mapped ranges and blocks read-only fills', () => {
    const {row, toolbar, legend} = openSheet();
    assert.equal(legend[0].disabled, true);
    const cells = [row(2, 1, '0001'), row(5, 1, '0002')];
    const writes = [];
    toolbar.onFormat(edits => writes.push(JSON.parse(JSON.stringify(edits))));
    toolbar.select(cells[0]);
    toolbar.setRange(cells);
    for (const button of legend) {
        assert.equal(button.disabled, false);
        button.run();
        assert.deepEqual(writes.at(-1), [2, 5].map(line => ({
            line, field: 'student_no', format: {backgroundColor: button.dataset.printColor},
        })));
    }
    const readOnly = openSheet(false);
    const cell = readOnly.row(2, 1, '0001');
    readOnly.toolbar.select(cell);
    assert.equal(readOnly.legend[1].disabled, true);
    readOnly.controls.backgroundColor.value = '#ffff00';
    readOnly.controls.backgroundColor.run();
    assert.match(readOnly.hint.textContent, /permission/);
    assert.equal(cell.style.backgroundColor, undefined);
});

test('number formats preserve the literal edit value and exclude ID and phone columns', () => {
    const {row, controls, toolbar} = openSheet();
    const year = row(2, 0, '3');
    toolbar.select(year);
    controls.currency.run();
    assert.equal(year.textContent, '$3.00');
    assert.equal(toolbar.rawValue(year), '3');
    controls.undo.run();
    assert.equal(year.textContent, '3');
    for (const [column, text] of [[1, '12345'], [2, '9123456789'], [3, '9234567890'], [4, '36526'], [5, '1234'], [0, '001'], [0, 'First year']]) {
        toolbar.select(row(3, column, text));
        assert.equal(controls.number.disabled, true);
        assert.equal(controls.currency.disabled, true);
    }
});

test('a saved percentage can be reformatted and painted without copying the underlying value', () => {
    const {row, controls, toolbar} = openSheet();
    const year = row(2, 0, '300.00%');
    const target = row(3, 0, '4');
    const writes = [];
    toolbar.onFormat(edits => writes.push(JSON.parse(JSON.stringify(edits))));
    toolbar.receive({2: {year_level: {number: 'percent', digits: 2, rawNumber: '3', formattedNumber: '300.00%'}}});
    toolbar.select(year);
    assert.equal(controls.number.disabled, false);
    controls.paint.run();
    toolbar.select(target);
    assert.equal(target.textContent, '400.00%');
    assert.deepEqual(writes[0][0].format, {number: 'percent', digits: 2});
    toolbar.select(year);
    controls.number.value = '';
    controls.number.run();
    assert.equal(year.textContent, '3');
    assert.deepEqual(writes[1][0].format, {number: null, digits: null});
});

test('paint, undo and redo track the original row after the preview is redrawn', () => {
    const {row, controls, toolbar} = openSheet();
    toolbar.select(row(2, 0, '3'));
    controls.bold.run();
    controls.paint.run();
    toolbar.select(row(15, 0, '4'));
    toolbar.select(null);
    const target = row(15, 0, '4');
    assert.equal(target.style.fontWeight, 'bold');
    assert.equal(row(9, 0, '4').style.fontWeight, undefined);
    controls.undo.run();
    assert.equal(target.style.fontWeight, '');
    controls.redo.run();
    assert.equal(target.style.fontWeight, 'bold');
    assert.equal(toolbar.rawValue(target), '4');
    assert.equal(controls.bold.disabled, true);
});

test('a range highlight changes only the fill of mapped cells and undoes as one action', () => {
    const {row, controls, toolbar} = openSheet();
    const cells = [row(3, 0, '2'), row(3, 1, '0099'), row(5, 0, '4'), row(5, 1, '0100')];
    const writes = [];
    toolbar.onFormat(edits => writes.push(JSON.parse(JSON.stringify(edits))));
    toolbar.receive({3: {student_no: {backgroundColor: '#ffee00', bold: true}}});
    toolbar.select(cells[0]);
    toolbar.setRange(cells);
    controls.backgroundColor.value = '#abcdff';
    controls.backgroundColor.run();
    assert.equal(writes.length, 1);
    assert.deepEqual(writes[0].map(edit => edit.line), [3, 3, 5, 5]);
    assert.deepEqual(writes[0][1], {line: 3, field: 'student_no', format: {backgroundColor: '#abcdff'}});
    assert.equal(cells[1].style.fontWeight, 'bold');
    assert.equal(cells[1].textContent, '0099');
    controls.undo.run();
    assert.equal(writes[1][1].format.backgroundColor, '#ffee00');
    assert.equal(writes[1][2].format.backgroundColor, null);
    controls.redo.run();
    assert.equal(cells[3].style.backgroundColor, '#abcdff');
});

test('excluding a row drops draft print colors but keeps confirmed formats and other undoable edits', () => {
    const {row, controls, toolbar} = openSheet();
    const cell = row(3, 0, '2');
    toolbar.receive({3: {year_level: {backgroundColor: '#87ceeb', bold: true}}});
    toolbar.onFormat(() => {});
    toolbar.select(cell);
    toolbar.setRange([cell]);
    controls.backgroundColor.value = '#ffff00';
    controls.backgroundColor.run();
    controls.italic.run();

    toolbar.excludeRows(['3']);

    assert.equal(cell.style.backgroundColor, '#87ceeb');
    assert.equal(cell.style.fontWeight, 'bold');
    assert.equal(cell.style.fontStyle, 'italic');
    assert.equal(controls.undo.disabled, false);
    controls.undo.run();
    assert.equal(cell.style.fontStyle, '');
    assert.equal(cell.style.backgroundColor, '#87ceeb');
});
