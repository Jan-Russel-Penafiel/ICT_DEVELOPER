const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const layout = fs.readFileSync(path.join(__dirname, '../../app/Views/layouts/base.php'), 'utf8');
// Exercise the layout's actual startup and timers with the PHP URL expressions stubbed.
const controls = layout.slice(layout.indexOf("const notificationBadge ="), layout.indexOf('})();', layout.indexOf('const notificationBadge =')))
    .replace(/<\?php if \(! empty\(\$isDashboardPage\)[\s\S]*?<\?php else: \?>/, '')
    .replace(/<\?php endif \?>/g, '')
    .replace(/<\?= json_encode.*?\?>/g, '"recent"')
    .replace(/<\?=.*?\?>/g, 'badge');

function openPortal(permission, session = new Map(), answer = 'granted') {
    const events = new Map();
    const timers = new Map();
    const state = { polls: 0, counts: 0, requests: 0, events, timers };
    const Notification = {
        permission,
        async requestPermission() {
            state.requests++;
            this.permission = answer;
            return answer;
        },
    };
    const window = {
        Notification,
        addEventListener: (name, listener) => events.set(name, listener),
        dispatchEvent: event => events.get(event.type)?.(),
    };
    state.document = { ...window, hidden: false, querySelector: () => ({ style: {} }) };
    vm.runInNewContext(controls, {
        window, Notification, Event, document: state.document,
        sessionStorage: { getItem: key => session.get(key), setItem: (key, value) => session.set(key, String(value)) },
        localStorage: { getItem: () => null, setItem: () => {} },
        setInterval: callback => timers.set(callback.name, callback),
        fetch: async url => {
            if (url === 'recent') state.polls++;
            else state.counts++;
            return { ok: true, json: async () => ({ success: true, notifications: [], count: 0 }) };
        },
    });
    return state;
}

test('granted alerts poll immediately and suppress overlapping requests', () => {
    const portal = openPortal('granted');
    portal.timers.get('pollRecentNotifications')();
    portal.timers.get('updateNotificationCount')();
    assert.equal(portal.polls, 1);
    assert.equal(portal.counts, 1);
    assert.equal(portal.requests, 0);
});

test('granting permission starts recent notification polling', async () => {
    const portal = openPortal('default');
    await new Promise(setImmediate);
    assert.equal(portal.requests, 1);
    assert.equal(portal.polls, 1);
});

test('dismissal prevents repeated startup prompts during the session', async () => {
    const session = new Map();
    const portal = openPortal('default', session, 'default');
    await new Promise(setImmediate);
    assert.equal(portal.polls, 0);
    assert.equal(openPortal('default', session).requests, 0);
});

test('denied permission skips desktop polls and hidden tabs skip badge updates', async () => {
    const portal = openPortal('denied');
    await new Promise(setImmediate);
    assert.equal(portal.requests, 0);
    assert.equal(portal.polls, 0);
    portal.document.hidden = true;
    portal.timers.get('updateNotificationCount')();
    assert.equal(portal.counts, 1);
    portal.document.hidden = false;
    portal.events.get('visibilitychange')();
    assert.equal(portal.counts, 2);
});
