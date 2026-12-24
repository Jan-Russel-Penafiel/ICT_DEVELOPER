const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/js/id-task-details.js'), 'utf8');

function openTasks() {
    const handlers = {};
    const pending = [];
    const element = () => ({
        children: [],
        append(...children) { this.children.push(...children); },
        replaceChildren() { this.children = []; },
    });
    const fields = element();
    const title = element();
    const notice = element();
    const listen = (name, listener) => { handlers[name] = listener; };
    const dialog = {
        open: true, addEventListener: listen,
        querySelector: selector => ({h2: title, '[data-id-notice]': notice, '[data-id-fields]': fields})[selector],
    };
    vm.runInNewContext(script, {
        AbortController,
        document: {getElementById: () => dialog, addEventListener: listen, createElement: element},
        fetch: (url, options) => new Promise(resolve => pending.push({url, options, resolve})),
    });
    return {
        pending, fields, title, notice, handlers,
        load: id => handlers.click({target: {closest: () => ({dataset: {idDetails: '/sheet/' + id}})}}),
    };
}

function record(reference, name) {
    return {ok: true, json: async () => ({reference, notice: '', sections: {Student: {Name: name}}})};
}

test('a late response cannot replace the next ID or expose a closed record', async () => {
    const page = openTasks();
    const first = page.load(1);
    page.handlers.beforetoggle({newState: 'closed'});
    assert.equal(page.pending[0].options.signal.aborted, true);
    const second = page.load(2);
    page.handlers.close(); // A queued close event from the first record.
    assert.equal(page.pending[1].options.cache, 'no-store');
    page.pending[1].resolve(record('ID-2', '<b>Example</b>'));
    await second;
    page.pending[0].resolve(record('ID-1', 'Previous'));
    await first;
    assert.match(page.title.textContent, /ID-2/);
    assert.equal(page.fields.children.length, 1);
    assert.equal(page.fields.children[0].children[1].children[1].textContent, '<b>Example</b>');
    page.handlers.beforetoggle({newState: 'closed'});
    assert.equal(page.fields.children.length, 0);
    assert.equal(page.title.textContent, 'ID Record Details');
});

test('an unavailable record clears the prior details and shows a safe message', async () => {
    const page = openTasks();
    const first = page.load(1);
    page.pending[0].resolve(record('ID-1', 'Previous'));
    await first;
    const next = page.load(2);
    page.pending[1].resolve({ok: false, status: 404});
    await next;
    assert.equal(page.fields.children.length, 0);
    assert.match(page.notice.textContent, /Could not load/);
});
