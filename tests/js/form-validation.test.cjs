const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../../public/assets/js/form-validation.js'), 'utf8');

function submit(values, categories = []) {
    let listener;
    let stopped = false;
    let prevented = false;
    let invalid = null;
    vm.runInNewContext(script, {
        document: { addEventListener(name, callback, capture) {
            assert.equal(name, 'submit');
            assert.equal(capture, true);
            listener = callback;
        } },
    });
    const elements = [];
    for (const [name, input] of Object.entries(values)) {
        const field = {
            name, value: '', willValidate: true, dataset: {},
            closest() { return null; },
            setCustomValidity(message) { this.message = message; },
            reportValidity() { assert.ok(this.message); invalid = name; },
            ...(typeof input === 'string' ? { value: input } : input),
        };
        elements.push(field);
        elements[name] = field;
    }
    listener({
        target: { elements, querySelectorAll: () => categories.map(key => elements[key]) },
        preventDefault() { prevented = true; },
        stopImmediatePropagation() { stopped = true; },
    });
    assert.equal(prevented, invalid !== null);
    assert.equal(stopped, prevented);
    return invalid;
}

test('contact, student and name formats permit valid campus details', () => {
    assert.equal(submit({ contact_number: '+63 (917) 123-4567', contact: 'a@example.org',
        client_name: 'José O’Neil', student_no: '2026-123', phone_number: '' }), null);
    assert.equal(submit({ contact: 'bad' }), 'contact');
    assert.equal(submit({ student_no: '---' }), 'student_no');
    assert.equal(submit({ office: '  ' }), 'office');
    assert.equal(submit({ account_email: 'a@example.org' }), 'account_email');
});

test('required categories and enabled dependent fields are checked before submission', () => {
    const keys = ['service_type_network', 'service_type_others'];
    const values = { service_type_network: { checked: false }, service_type_others: { checked: false },
        service_type_others_specify: '' };
    assert.equal(submit(values, keys), 'service_type_network');
    values.service_type_others.checked = true;
    assert.equal(submit(values, keys), 'service_type_others_specify');
    values.service_type_others_specify = 'Printer';
    assert.equal(submit(values, keys), null);
    assert.equal(submit({ service_type_others_specify: { willValidate: false } }), null);
    assert.equal(submit({ status: 'released', received_by: '' }), 'received_by');
});

test('invalid dates, amounts, passwords, uploads and custom choices block submit handlers', () => {
    assert.equal(submit({ opens_at: '2026-07-01T10:00', closes_at: '2026-07-01T09:00' }), 'closes_at');
    assert.equal(submit({ opens_at: '2026-07-01T10:00', release_date: '2026-06-30' }), 'release_date');
    assert.equal(submit({ date_from: '2026-01-02', date_to: '2026-01-01' }), 'date_to');
    assert.equal(submit({ school_year: '2026-2028' }), 'school_year');
    assert.equal(submit({ replacement_fee: '1.234' }), 'replacement_fee');
    assert.equal(submit({ password: 'a', password_confirm: 'b' }), 'password_confirm');
    assert.equal(submit({ photo: { value: 'image.png', files: [{ type: 'image/png', size: 6000000 }] } }), 'photo');
    assert.equal(submit({ choices: { value: 'a\na', dataset: { key: 'options' } } }), 'choices');
});
