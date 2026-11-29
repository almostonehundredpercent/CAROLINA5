import assert from 'node:assert/strict';
import test from 'node:test';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const view = await readFile(new URL('../../resources/views/bookings/create.blade.php', import.meta.url), 'utf8');
const promoPanel = view.match(/<details class="promo-entry"[\s\S]*?<\/details>/)[0];
const promoScript = [...view.matchAll(/<script>([\s\S]*?)<\/script>/g)]
    .map(([, script]) => script)
    .find(script => script.includes('section.dataset.promoQuoteUrl'));

const panelMarkup = promoPanel
    .replace(/@if\(old\('promo_code'\)\) open @endif/, 'open')
    .replace(/@foreach\(\$roomPromos as \$availablePromo\)([\s\S]*?)@endforeach/, (_, offer) => [
        ['CAROLINA', 'Carolina 10% Off', 'Save 10% on your stay.'],
        ['BERMONTHS', 'Monthly discount', 'Save up to 2,000 pesos.'],
    ].map(([code, name, description]) => offer
        .replaceAll('{{ $availablePromo->code }}', code)
        .replace('{{ $availablePromo->name }}', name)
        .replace('{{ $availablePromo->description }}', description)).join(''))
    .replace("{{ route('rooms.promos.quote', $room) }}", '/promo-quote')
    .replace("{{ old('promo_code') }}", 'EXISTING');

test('each offer copies its own promo code without changing the booking form', async () => {
    const browser = await chromium.launch();
    try {
        const context = await browser.newContext({ permissions: ['clipboard-read', 'clipboard-write'] });
        await context.route('http://localhost:8600/**', async route => {
            assert.equal(route.request().url(), 'http://localhost:8600/');
            await route.fulfill({
                contentType: 'text/html',
                body: `<form>${panelMarkup}</form><script>${promoScript}</script>`,
            });
        });
        const page = await context.newPage();
        await page.goto('http://localhost:8600/');
        const promoMessage = page.locator('#promo-message');
        const initialMessage = await promoMessage.textContent();
        const promoInput = page.getByPlaceholder('Enter promo code');

        for (const code of ['CAROLINA', 'BERMONTHS']) {
            await page.getByRole('button', { name: `Copy promo code ${code}`, exact: true }).click({ timeout: 2000 });
            await page.getByRole('status').filter({ hasText: `Copied ${code} to clipboard.` }).waitFor({ timeout: 2000 });
            assert.equal(await page.evaluate(() => navigator.clipboard.readText()), code);
            assert.equal(await promoInput.inputValue(), 'EXISTING');
            assert.equal(await promoMessage.textContent(), initialMessage);
        }
    } finally {
        await browser.close();
    }
});
