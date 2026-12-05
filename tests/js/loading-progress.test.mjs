import test from 'node:test';
import assert from 'node:assert/strict';
import { measuredLength, nextProgress } from '../../public/js/loading-progress.js';

test('unknown, compressed and unbounded responses do not get a percentage', () => {
    assert.equal(measuredLength(new Headers()), null);
    assert.equal(measuredLength(new Headers({ 'Content-Encoding':'gzip', 'Content-Length':'256' })), null);
    assert.equal(measuredLength(new Headers({ 'Content-Length':'900000000' })), null);
});

test('identity and explicitly decoded lengths qualify as measured totals', () => {
    assert.equal(measuredLength(new Headers({ 'Content-Length':'256' })), 256);
    assert.equal(measuredLength(new Headers({ 'Content-Encoding':'gzip', 'X-Expected-Length':'4096' })), 4096);
});

test('smoothing is monotonic and can never overstate measured progress', () => {
    let displayed = 0;
    for (const actual of [15, 20, 35, 70, 100]) {
        for (let i = 0; i < 12; i++) {
            const next = nextProgress(displayed, actual);
            assert.ok(next >= displayed && next <= actual);
            displayed = next;
        }
    }
});
