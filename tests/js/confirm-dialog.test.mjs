import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

function dialog(form) {
    let factory;
    const Alpine = { data(name, value) { factory = value; }, start() {} };
    const source = readFileSync(new URL('../../resources/js/app.js', import.meta.url), 'utf8').replace(/^import .*;\r?\n/gm, '');
    runInNewContext(source, { Alpine, window: {}, document: { getElementById: () => form } });
    const state = factory('test');
    state.targetForm = 'test-form';
    state.closed = false;
    state.close = () => { state.closed = true; };
    return state;
}

test('invalid native fields keep the dialog open and prevent submission', () => {
    let submissions = 0;
    const state = dialog({ reportValidity: () => false, requestSubmit: () => submissions++ });
    state.confirm();
    assert.equal(submissions, 0);
    assert.equal(state.closed, false);
});

test('valid form is submitted once and the dialog closes', () => {
    let submissions = 0;
    const state = dialog({ reportValidity: () => true, requestSubmit: () => submissions++ });
    state.confirm();
    assert.equal(submissions, 1);
    assert.equal(state.closed, true);
});

test('missing target form does not close the dialog', () => {
    const state = dialog(null);
    state.confirm();
    assert.equal(state.closed, false);
});
