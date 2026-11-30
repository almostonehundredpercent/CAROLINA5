import assert from 'node:assert/strict';
import { after, before, test } from 'node:test';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const scriptUrl = new URL('../../public/js/frontdesk-metric-dialog.js', import.meta.url);
let browser;

before(async () => { browser = await chromium.launch(); });
after(async () => { await browser?.close(); });

test('Today metric cards open their details in place and restore the shift panels on close', async () => {
    const page = await browser.newPage({ viewport: { width: 1000, height: 700 } });
    await page.setContent(`<!doctype html><html><body style="height:2200px">
        <div style="margin-top:420px">
            <button data-frontdesk-metric-panel="shift-arrivals"><span class="frontdesk-metric-label">Arrivals</span><strong>1</strong></button>
            <button data-frontdesk-metric-panel="shift-in-house"><span class="frontdesk-metric-label">In house</span><strong>0</strong></button>
            <button data-frontdesk-metric-panel="shift-departures"><span class="frontdesk-metric-label">Departures</span><strong>0</strong></button>
            <button data-frontdesk-metric-panel="ready-rooms"><span class="frontdesk-metric-label">Rooms ready</span><strong>8</strong></button>
        </div>
        <main id="shift-details">
            <section id="shift-arrivals"><h2>Arrivals detail</h2><button id="arrival-action">Action</button></section>
            <section id="shift-in-house" hidden><h2>In house detail</h2></section>
            <section id="shift-departures" hidden><h2>Departures detail</h2></section>
            <section id="ready-rooms" hidden><h2>Rooms ready detail</h2></section>
        </main>
        <dialog id="frontdesk-metric-dialog" aria-labelledby="frontdesk-metric-dialog-title">
            <h2 id="frontdesk-metric-dialog-title" data-frontdesk-metric-title></h2>
            <button type="button" data-frontdesk-metric-close>Close</button>
            <div data-frontdesk-metric-content></div>
        </dialog>
    </body></html>`);
    await page.evaluate(() => {
        window.arrivalActions = 0;
        document.getElementById('arrival-action').addEventListener('click', () => window.arrivalActions++);
        window.scrollTo(0, 350);
    });
    await page.addScriptTag({ content: await readFile(scriptUrl, 'utf8').catch(() => '/* metric dialog not installed */') });

    for (const [label, panelId, title] of [
        ['Arrivals', 'shift-arrivals', 'Arrivals detail'],
        ['In house', 'shift-in-house', 'In house detail'],
        ['Departures', 'shift-departures', 'Departures detail'],
        ['Rooms ready', 'ready-rooms', 'Rooms ready detail'],
    ]) {
        const trigger = page.locator(`[data-frontdesk-metric-panel="${panelId}"]`);
        const before = await page.evaluate(() => ({ url: location.href, scrollY }));
        await trigger.click();
        assert.equal(await page.locator('#frontdesk-metric-dialog').evaluate(dialog => dialog.open), true);
        assert.equal(await page.locator('[data-frontdesk-metric-title]').textContent(), label);
        assert.equal(await page.locator('[data-frontdesk-metric-content] > section').getAttribute('id'), panelId);
        assert.equal(await page.locator(`#${panelId}`).getByRole('heading').textContent(), title);
        assert.deepEqual(await page.evaluate(() => ({ url: location.href, scrollY })), before);
        if (panelId === 'shift-arrivals') {
            await page.locator('#arrival-action').click();
            assert.equal(await page.evaluate(() => window.arrivalActions), 1);
        }
        await page.getByRole('button', { name: 'Close' }).click();
        assert.equal(await page.locator('#frontdesk-metric-dialog').evaluate(dialog => dialog.open), false);
        await page.waitForFunction(id => document.getElementById(id).parentElement.id === 'shift-details', panelId);
        assert.equal(await page.locator(`#${panelId}`).evaluate(panel => panel.parentElement.id), 'shift-details');
        assert.equal(await page.locator(`#${panelId}`).evaluate(panel => panel.hidden), panelId !== 'shift-arrivals');
        assert.equal(await trigger.evaluate(button => document.activeElement === button), true);
    }

    await page.locator('[data-frontdesk-metric-panel="ready-rooms"]').click();
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('#frontdesk-metric-dialog').evaluate(dialog => dialog.open), false);
    await page.close();
});
