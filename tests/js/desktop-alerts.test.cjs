const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const layout = fs.readFileSync(path.join(__dirname, '../../app/Views/layouts/base.php'), 'utf8');
const controls = layout.slice(layout.indexOf('const alertButton ='), layout.indexOf('const savedIds ='))
    .trimEnd().replace(/try \{$/, '');

function openPortal(permission, session = new Map()) {
    const events = new Map();
    const button = { addEventListener: (_, listener) => events.set('manual', listener) };
    const state = { polls: 0, requests: 0, button, events };
    const Notification = {
        permission,
        async requestPermission() {
            state.requests++;
            this.permission = state.answer || 'granted';
            return this.permission;
        }
    };
    const window = {
        isSecureContext: true, Notification,
        addEventListener: (name, listener) => events.set(name, listener)
    };
    vm.runInNewContext(controls + '\nstartDesktopAlerts();', {
        window, Notification,
        document: {
            ...window, getElementById: () => button,
            removeEventListener: name => events.delete(name)
        },
        sessionStorage: { getItem: key => session.get(key), setItem: key => session.set(key, 1) },
        pollRecentNotifications: () => state.polls++
    });
    return state;
}

test('permission already granted starts polling immediately', () => {
    const portal = openPortal('granted');
    assert.equal(portal.polls, 1);
    assert.equal(portal.button.textContent, 'Desktop Alerts Enabled');
    assert.equal(portal.events.has('click'), false);
});

test('first interaction enables alerts and updates the button', async () => {
    const portal = openPortal('default');
    await portal.events.get('click')({ type: 'click', isTrusted: true });
    assert.equal(portal.requests, 1);
    assert.equal(portal.polls, 1);
    assert.equal(portal.button.disabled, true);
    assert.equal(portal.events.has('keydown'), false);
});

test('dismissal allows manual retry without another automatic prompt', async () => {
    const session = new Map();
    const portal = openPortal('default', session);
    portal.answer = 'default';
    await portal.events.get('keydown')({ type: 'keydown', key: 'Enter', isTrusted: true });
    assert.equal(portal.polls, 0);
    const next = openPortal('default', session);
    assert.equal(next.events.has('click'), false);
    await next.events.get('manual')({ type: 'click', isTrusted: true });
    assert.equal(next.polls, 1);
});

test('blocked permission prevents prompting and polling', () => {
    const portal = openPortal('denied');
    assert.equal(portal.polls, 0);
    assert.equal(portal.events.has('click'), false);
    assert.equal(portal.button.textContent, 'Desktop Alerts Blocked');
});
