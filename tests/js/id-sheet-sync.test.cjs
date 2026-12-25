const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/js/id-sheet-sync.js'), 'utf8');

function syncPage({rowCount, viewport, hiddenRows = []}) {
    const timers = [];
    let requestBody;
    const status = {classList: {toggle() {}}, textContent: '', title: ''};
    const scroll = {
        getBoundingClientRect: () => viewport,
        addEventListener(name, handler) { this[name] = handler; },
    };
    const body = {
        rows: Array.from({length: rowCount}, (_, index) => ({
            hidden: hiddenRows.includes(index + 1),
            dataset: {line: String(index + 1)},
            getBoundingClientRect: () => ({top: index * 10, bottom: index * 10 + 10}),
        })),
    };
    const table = {tBodies: [body]};
    const sheet = {
        dataset: {scope: 'scope', preview: 'fingerprint', syncUrl: '/sync'},
        querySelector(selector) {
            return selector === '[data-live]' ? status : selector === '.sheet-scroll' ? scroll : null;
        },
        addEventListener() {},
    };
    const document = {
        hidden: false,
        addEventListener() {},
        querySelector() { return null; },
    };
    const window = {addEventListener() {}};
    const context = {
        AbortController,
        document,
        window,
        FormData: class {
            set(key, value) { this[key] = value; }
        },
        setTimeout(callback, delay) {
            timers.push({callback, delay});
            return timers.length;
        },
        clearTimeout() {},
        fetch: async (_, options) => {
            requestBody = options.body;
            return {ok: true, json: async () => ({preview: 'fingerprint', formats: {}})};
        },
    };
    vm.runInNewContext(script + '\ninitIdSheetSync(sheet, table, {receive() {}}, null, {busy: () => false}, () => {})',
        {...context, sheet, table});

    return {get requestBody() { return requestBody; }, scroll, timers};
}

test('sheet sync requests formatting only for rows in the scroll viewport', async () => {
    const page = syncPage({
        rowCount: 150,
        viewport: {top: 100, bottom: 200},
        hiddenRows: [15],
    });
    await page.timers[0].callback();

    assert.deepEqual(JSON.parse(page.requestBody.lines), [11, 12, 13, 14, 16, 17, 18, 19, 20]);
    page.scroll.scroll();
    assert.equal(page.timers.at(-1).delay, 800);
});

test('sheet sync caps the requested visible range at 100 rows', async () => {
    const page = syncPage({rowCount: 150, viewport: {top: 0, bottom: 5000}});
    await page.timers[0].callback();

    const lines = JSON.parse(page.requestBody.lines);
    assert.equal(lines.length, 100);
    assert.deepEqual(lines, Array.from({length: 100}, (_, index) => index + 1));
});
