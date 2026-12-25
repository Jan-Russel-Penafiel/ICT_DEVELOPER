const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const view = fs.readFileSync(path.join(__dirname, '../../app/Views/staff/my_task.php'), 'utf8');
const setup = view.slice(view.indexOf('function setupTaskReport'), view.indexOf("setupTaskReport('',"))
    .replace(/<\?=.*?\?>/g, '');

test('report dates intersect search and respect ISO weeks, hidden records and print exclusions', () => {
    function control() {
        return {
            value: '', style: {}, closest() { return this; },
            addEventListener(name, handler) { this[name] = handler; },
        };
    }
    const rows = ['2025-12-31', '2026-01-01', '2026-01-20'].map((date, i) => ({
        dataset: { date, week: i < 2 ? '2026-W01' : '2026-W04' },
        style: {}, hasAttribute: () => i === 1,
    }));
    const elements = Object.fromEntries(['table', 'completed-filter', 'day-picker', 'week-picker', 'month-picker',
        'print-completed-tasks', 'print-filter-info'].map(id => [id, control()]));
    const table = elements.table;
    table.querySelectorAll = () => rows;
    table.querySelector = () => null;
    const count = control();
    const document = { getElementById: id => elements[id], querySelector: key => key.includes('count') ? count : control() };
    vm.runInNewContext(setup + "\nsetupTaskReport('', 'table');", { document });
    const period = elements['completed-filter'];
    assert.equal(count.textContent, '3 shown');
    period.value = 'weekly';
    elements['week-picker'].value = '2026-W01';
    period.change();
    assert.equal(count.textContent, '2 shown');
    rows[0].hidden = true;
    table['ict:table-filtered']();
    assert.equal(count.textContent, '1 shown');
    assert.equal(elements['print-completed-tasks'].disabled, true);
    period.value = 'monthly';
    elements['month-picker'].value = '2026-01';
    period.change();
    assert.equal(count.textContent, '2 shown');
    period.value = 'daily';
    elements['day-picker'].value = '2026-01-20';
    period.change();
    assert.equal(count.textContent, '1 shown');
    assert.equal(elements['print-completed-tasks'].disabled, false);
    elements['day-picker'].value = '';
    period.change();
    assert.equal(count.textContent, '0 shown');
    assert.equal(rows[2].style.display, 'none');
});
