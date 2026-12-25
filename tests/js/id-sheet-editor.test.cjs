const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/js/id-sheet-editor.js'), 'utf8');

function openEditor({saveResult = {success: true}} = {}) {
    const timers = [];
    const state = {writes: [], format: null, excluded: []};
    function target() {
        const listeners = {};
        return {
            addEventListener(type, handler) { (listeners[type] ??= []).push(handler); },
            dispatch(type, event = {}) { for (const handler of listeners[type] || []) handler(event); },
        };
    }
    const save = {disabled: true};
    const discard = Object.assign(target(), {disabled: true});
    const status = {textContent: ''};
    const error = {textContent: '', hidden: true};
    const help = {textContent: 'Edit cells'};
    const address = {textContent: ''};
    const value = {textContent: ''};
    const prompt = {};
    const colors = ['#87ceeb', '#ffff00'];
    const printStatus = {value: ''};
    const statusForm = Object.assign(target(), {
        querySelector: () => printStatus,
        reset() { printStatus.value = ''; },
        submit() { this.dispatch('submit', {preventDefault() {}}); },
    });
    const legend = colors.map(printColor => ({
        dataset: {printColor},
        click() { state.format([{line: 2, field: 'first_name', format: {backgroundColor: printColor}}]); },
    }));
    const chooser = {
        open: false, showModal() { this.open = true; }, close() { this.open = false; },
        querySelector: selector => selector === 'form' ? statusForm : prompt,
    };
    const form = Object.assign(target(), {
        dataset: {limit: '500', printLimit: '100'},
        querySelector(selector) {
            return ({
                '[data-save]': save,
                '[data-discard]': discard,
                '[data-edit-count]': status,
                '[data-edit-error]': error,
                '.sheet-edit-help': help,
            })[selector];
        },
        requestSubmit(submitter) {
            this.dispatch('submit', {submitter, preventDefault() {}});
        },
    });
    const body = target();
    body.querySelectorAll = () => [];
    const sheet = Object.assign(target(), {
        inert: false,
        dispatchEvent(event) { this.dispatch(event.type, event); },
        querySelector(selector) {
            return ({
                '[data-sheet-editor]': form,
                '[data-save-status]': chooser,
                '[data-address]': address,
                '[data-value]': value,
            })[selector];
        },
        querySelectorAll: selector => selector === '[data-print-color]' ? legend : [],
    });
    const heading = {
        dataset: {field: 'first_name'},
        hasAttribute: attribute => ['data-editable', 'data-mapped'].includes(attribute),
        querySelector: () => ({textContent: 'First name'}),
        prepend() {},
    };
    const cell = {
        cellIndex: 0,
        parentElement: {dataset: {line: '2'}, sectionRowIndex: 0},
        focus() {},
        closest() { return this; },
        matches() { return false; },
        classList: {add() {}, remove() {}, toggle() {}, contains: name => name === 'editable-cell'},
        hasAttribute: () => false,
        replaceChildren(input) { this.input = input; input.parentElement = this; },
    };
    body.rows = [{cells: [cell]}];
    const document = {
        activeElement: null,
        querySelectorAll: () => [],
        createElement: () => Object.assign(target(), {
            dataset: {},
            className: '',
            setAttribute() {},
            focus() {},
            select() {},
        }),
    };
    const window = {...target(), confirm: async () => false};
    const context = {
        document,
        window,
        Event: class Event { constructor(type) { this.type = type; } },
        FormData: class FormData { set(name, value) { this[name] = value; } },
        setTimeout(callback) { timers.push(callback); return timers.length; },
        fetch: async (_, options) => {
            state.writes.push(JSON.parse(options.body.changes));
            return {ok: true, json: async () => saveResult};
        },
    };
    const editor = vm.runInNewContext(script + '\ninitIdSheetEditor(sheet, table, headings, toolbar, records, () => {}, () => {})', {
        ...context,
        sheet,
        table: {tBodies: [{...body}]},
        headings: [heading],
        toolbar: {
            onFormat(handler) { state.format = handler; },
            onSelection(handler) { state.select = handler; },
            excludeRows(lines) { state.excluded.push([...lines]); },
            setValue() {}, resetCloud() {}, rawValue: () => 'Old',
        },
        records: new Map([['2', {first_name: 'Old'}]]),
    });
    editor.open([cell]);
    cell.input.value = 'New';

    return {body, cell, discard, document, editor, error, form, input: cell.input, save, state, status, timers, window,
        chooser, printStatus, statusForm, prompt};
}

const settle = () => new Promise(resolve => setImmediate(resolve));

test('selecting rows enables Save and canceling the status choice never writes', () => {
    const {cell, editor, form, save, state, status, chooser, printStatus, prompt, discard} = openEditor();
    state.select([cell, cell, {cellIndex: 0, parentElement: {dataset: {line: '7'}}}]);
    assert.equal(save.disabled, false);
    assert.equal(discard.disabled, true);
    assert.equal(status.textContent, '2 rows selected');
    assert.equal(editor.dirty(), false);
    form.requestSubmit(save);
    assert.equal(chooser.open, true);
    assert.match(prompt.textContent, /2 rows selected/);
    printStatus.value = '#ffff00';
    chooser.close();
    assert.equal(chooser.open, false);
    assert.deepEqual(state.writes, []);
    form.requestSubmit(save);
    assert.equal(printStatus.value, '');
    chooser.close();
    state.select([]);
    assert.equal(save.disabled, true);
});

test('Save on a selected row requires an explicit print status and uses the normal manual save', async () => {
    for (const color of ['#87ceeb', '#ffff00']) {
        const {cell, form, save, state, status, chooser, printStatus, statusForm} = openEditor();
        state.select([cell]);
        assert.equal(status.textContent, 'Row 2 selected');
        form.requestSubmit(save);
        assert.equal(state.writes.length, 0);
        statusForm.submit();
        assert.equal(chooser.open, true);
        printStatus.value = color;
        assert.equal(state.writes.length, 0);
        statusForm.submit();
        statusForm.submit();
        await settle();
        assert.equal(chooser.open, false);
        assert.deepEqual(state.writes, [[{line: 2, field: 'first_name', format: {backgroundColor: color}}]]);
        assert.equal(status.textContent, 'Saved');
        assert.equal(save.disabled, true);
    }
});

test('leaving an edited cell and navigating away never save a draft', async () => {
    const {body, editor, form, input, save, state, status, timers, window} = openEditor();
    input.dispatch('input');
    body.dispatch('focusout', {target: {matches: () => true}});
    for (const callback of timers) callback();
    let warned = false;
    window.dispatch('beforeunload', {preventDefault() { warned = true; }});
    form.requestSubmit();
    await settle();
    assert.equal(warned, true);
    assert.equal(editor.dirty(), true);
    assert.equal(status.textContent, '1 unsaved change');
    assert.equal(save.disabled, false);
    assert.deepEqual(state.writes, []);
});

test('pasted values and print colors wait for one explicit Save to Google Sheets submission', async () => {
    const {body, cell, editor, form, save, state, status, timers} = openEditor();
    body.dispatch('paste', {target: cell, clipboardData: {getData: () => 'Pasted'}, preventDefault() {}});
    state.format([{line: 2, field: 'first_name', format: {backgroundColor: '#ffff00'}}]);
    state.format([{line: 2, field: 'first_name', format: {bold: true, textAlign: 'center'}}]);
    state.format([{line: 2, field: 'status', format: {backgroundColor: '#ffff00'}}]);
    state.format([{line: 2, field: 'status', format: {italic: true}}]);
    for (const callback of timers) callback();
    assert.equal(state.writes.length, 0);
    assert.equal(status.textContent, '2 unsaved changes');
    form.requestSubmit(save);
    form.requestSubmit(save);
    await settle();
    assert.deepEqual(state.writes, [[
        {line: 2, field: 'first_name', value: 'Pasted', format: {backgroundColor: '#ffff00', bold: true, textAlign: 'center'}},
        {line: 2, field: 'status', format: {backgroundColor: '#ffff00', italic: true}},
    ]]);
    assert.equal(editor.dirty(), false);
    assert.equal(status.textContent, 'Saved');
    assert.equal(save.disabled, true);
});

test('excluding a row removes its pending print color while keeping other row edits', () => {
    const {editor, error, input, state, status} = openEditor();
    input.dispatch('input');
    state.format([{line: 2, field: 'first_name', format: {backgroundColor: '#ffff00'}}]);
    error.textContent = 'Row 2 needs a valid, unique student number before changing print status.';
    error.hidden = false;

    editor.excludeRow('2');

    assert.deepEqual(state.excluded, [['2']]);
    assert.equal(editor.read('2', 'first_name'), 'New');
    assert.equal(editor.dirty(), true);
    assert.equal(status.textContent, '1 unsaved change');
    assert.equal(error.hidden, true);
});

test('rejected manual saves retain the draft without retrying automatically', async () => {
    const {editor, error, form, input, save, state, timers} = openEditor({saveResult: {success: false, message: 'Save failed'}});
    input.dispatch('input');
    form.requestSubmit(save);
    await settle();
    for (const callback of timers) callback();
    assert.equal(state.writes.length, 1);
    assert.equal(editor.dirty(), true);
    assert.equal(save.disabled, false);
    assert.equal(error.textContent, 'Save failed');
});

test('discard waits for confirmation and never sends pending changes', async () => {
    const {discard, editor, input, state, window} = openEditor();
    input.dispatch('input');
    discard.dispatch('click');
    await settle();
    assert.equal(editor.dirty(), true);
    window.confirm = async () => true;
    discard.dispatch('click');
    await settle();
    assert.equal(editor.dirty(), false);
    assert.deepEqual(state.writes, []);
});

test('status tooltip shows the recorded staff member on hover and focus, and hides on uncredited rows', () => {
    const events = () => ({addEventListener(type, callback) { this[type] = callback; }});
    const body = events();
    const tip = {style: {}, offsetWidth: 220, offsetHeight: 38, setAttribute() {}};
    const document = {
        ...events(), querySelector: () => null, getElementById: () => null,
        createElement: () => tip, body: {append() {}},
    };
    const window = {...events(), innerWidth: 320, innerHeight: 480};
    const cell = {
        parentElement: {dataset: {printTooltip: 'Printed by Alex <Staff> · 9:30 AM'}},
        closest: selector => selector === 'td, th' ? cell : null,
        getBoundingClientRect: () => ({left: 250, top: 10, bottom: 40}),
        setAttribute(name, value) { this[name] = value; },
        removeAttribute(name) { delete this[name]; },
    };
    const sheet = fs.readFileSync(path.join(__dirname, '../../public/assets/js/id-sheet.js'), 'utf8');
    vm.runInNewContext(sheet + '\ninitIdSheetStatusTooltip(body)', {document, window, body});
    body.pointerover({target: cell});
    assert.equal(tip.hidden, false);
    assert.equal(tip.textContent, 'Printed by Alex <Staff> · 9:30 AM');
    assert.equal(tip.style.left, '92px');
    assert.equal(cell['aria-describedby'], tip.id);
    document.keydown({key: 'Escape'});
    assert.equal(tip.hidden, true);
    assert.equal(cell['aria-describedby'], undefined);
    body.focusin({target: cell});
    assert.equal(tip.hidden, false);
    window.scroll();
    assert.equal(tip.hidden, true);
    body.pointerover({target: cell, buttons: 1});
    assert.equal(tip.hidden, true);
    delete cell.parentElement.dataset.printTooltip;
    body.focusin({target: cell});
    assert.equal(tip.hidden, true);
});

test('only a flagged viewer form requests Google editing automatically, without submitting any edits', () => {
    let submits = 0;
    let eligible = true;
    const document = {
        getElementById: () => null,
        querySelector: selector => eligible && selector === 'form[data-google-upgrade]'
            ? {requestSubmit() { submits++; }} : null,
    };
    const sheet = fs.readFileSync(path.join(__dirname, '../../public/assets/js/id-sheet.js'), 'utf8');
    vm.runInNewContext(sheet, {document});
    assert.equal(submits, 1);
    eligible = false;
    vm.runInNewContext(sheet, {document});
    assert.equal(submits, 1);
});

test('add another sheet clears file and tab while a saved choice restores all three fields', () => {
    const field = value => ({value, addEventListener(type, handler) { this[type] = handler; }});
    const saved = field('1');
    const add = field('');
    const registration = field('1');
    const spreadsheet = field('old_sheet');
    const worksheet = field('Old');
    spreadsheet.focus = () => { spreadsheet.focused = true; };
    const form = {
        elements: {registration_link_id: registration, spreadsheet, worksheet},
        querySelector: selector => selector === '[data-saved-sheets]' ? saved : add,
    };
    const document = {getElementById: () => form, querySelector: () => null};
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/assets/js/id-sheet.js'), 'utf8'), {document});
    add.click();
    assert.deepEqual([registration.value, spreadsheet.value, worksheet.value, saved.value], ['1', '', '', '']);
    assert.equal(spreadsheet.focused, true);
    saved.value = '2';
    saved.selectedOptions = [{dataset: {window: '2', sheet: 'other_sheet', tab: 'Campus roster'}}];
    saved.change();
    assert.deepEqual([registration.value, spreadsheet.value, worksheet.value], ['2', 'other_sheet', 'Campus roster']);
    spreadsheet.input();
    assert.equal(saved.value, '');
});
