const assert = require('node:assert/strict');
const script = require('node:fs').readFileSync('public/js/admin-notification-toast.js', 'utf8');
const storage = new Map();
async function page(after, user = '1') {
    const toast = {
        hidden: true, dataset: { after, user, recentUrl: '/recent' },
        querySelector: () => ({ addEventListener() {} }),
    };
    require('node:vm').runInNewContext(script, {
        document: { querySelector: selector => selector === '[data-admin-notice]' ? toast : null, addEventListener() {} },
        window: { addEventListener() {} },
        sessionStorage: { getItem: k => storage.get(k), setItem: (k,v) => storage.set(k,v) },
        location: { href: 'https://example.test/admin' }, URL, setInterval() {},
        fetch: async url => ({ ok: true, json: async () => ({
            events: Number(url.searchParams.get('after')) < 11 ? [{id:11,title:'Rescheduled'}] : [],
            unread: 1,
        }) }),
    });
    await new Promise(resolve => setImmediate(resolve));
    return toast.hidden;
}
(async () => {
    assert.equal(await page('10'), true);
    assert.equal(await page('11','2'), true);
    assert.equal(await page('11'), false);
    assert.equal(await page('11'), true);
})();
