import { test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

test('select all fills unchecked rows and clears Checked without changing exceptions', () => {
    const control = (conditionKey, value, checked = false) => ({
        dataset: { conditionKey }, value, checked,
        listeners: [],
        addEventListener(_, callback) { this.listeners.push(callback); },
        change() { this.listeners.forEach(callback => callback()); },
    });
    const toggle = control();
    const inputs = [control('bed', 'ok', true), control('tv', 'ok'), control('tv', 'broken', true), control('floor', 'ok')];
    for (const input of [...inputs, toggle]) input.form = { querySelectorAll: () => inputs };
    vm.runInNewContext(fs.readFileSync(new URL('../../public/js/room-checklist-picker.js', import.meta.url), 'utf8'), {
        document: { querySelectorAll: selector => selector === '[data-condition-key]' ? inputs : selector === '[data-condition-select-all]' ? [toggle] : [] },
    });
    assert.equal(toggle.indeterminate, true);
    toggle.checked = true;
    toggle.change();
    assert.deepEqual(inputs.map(input => input.checked), [true, false, true, true]);
    assert.equal(toggle.indeterminate, false);
    toggle.checked = false;
    toggle.change();
    assert.deepEqual(inputs.map(input => input.checked), [false, false, true, false]);
});

test('switches room in place and updates the URL for subsequent saves', () => {
    const cards = ['2', '3'].map((id) => ({ dataset: { checklistCard: id }, hidden: id !== '2' }));
    const tiles = ['2', '3'].map((id) => ({
        dataset: { checklistRoom: id },
        href: 'https://example.test/admin/room-operations?view=checklists&room_id=' + id + '#room-inspection',
        setAttribute(key, value) { this[key] = value; },
        removeAttribute(key) { delete this[key]; },
        addEventListener(_, callback) { this.click = callback; },
    }));
    let selectedUrl;
    let scrolled = false;
    vm.runInNewContext(fs.readFileSync(new URL('../../public/js/room-checklist-picker.js', import.meta.url), 'utf8'), {
        document: {
            querySelectorAll: (selector) => selector === '[data-checklist-room]' ? tiles : selector === '[data-checklist-card]' ? cards : [],
            getElementById: () => ({ scrollIntoView: () => { scrolled = true; } }),
        },
        history: { replaceState(_, __, url) { selectedUrl = url; } },
    });
    let prevented = false;
    tiles[1].click({ button: 0, preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(cards[0].hidden, true);
    assert.equal(cards[1].hidden, false);
    assert.equal(tiles[1]['aria-current'], 'true');
    assert.equal(selectedUrl, tiles[1].href);
    assert.equal(scrolled, true);
});

test('choosing a status clears competing choices, and the last choice can be unticked', () => {
    const inputs = ['tv', 'tv', 'lock'].map(conditionKey => ({
        dataset: { conditionKey }, checked: true,
        addEventListener(_, callback) { this.change = callback; },
    }));
    inputs.forEach(input => { input.form = { querySelectorAll: () => inputs }; });
    vm.runInNewContext(fs.readFileSync(new URL('../../public/js/room-checklist-picker.js', import.meta.url), 'utf8'), {
        document: { querySelectorAll: selector => selector === '[data-condition-key]' ? inputs : [] },
    });
    inputs[1].change();
    assert.deepEqual(inputs.map(input => input.checked), [false, true, true]);
    inputs[1].checked = false;
    inputs[1].change();
    assert.deepEqual(inputs.map(input => input.checked), [false, false, true]);
});
