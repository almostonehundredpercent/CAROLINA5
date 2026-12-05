import assert from 'node:assert/strict';
import test from 'node:test';
import { after, before } from 'node:test';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const [view, baseStyles, paletteStyles] = await Promise.all([
    readFile(new URL('../../resources/views/bookings/create.blade.php', import.meta.url), 'utf8'),
    readFile(new URL('../../public/css/site.css', import.meta.url), 'utf8'),
    readFile(new URL('../../public/css/palette.css', import.meta.url), 'utf8'),
]);
const bookingStyles = [...view.matchAll(/<style>([\s\S]*?)<\/style>/g)].map(match => match[1]).join('\n');
const estimateScript = view.match(/<script>\s*(document.addEventListener\('DOMContentLoaded', \(\) => \{\s*const total = document.getElementById\('booking-summary-total'[\s\S]*?)<\/script>/)?.[1];
const bookingBackScript = view.match(/<script id="booking-review-back-navigation">([\s\S]*?)<\/script>/)?.[1] ?? '';
const loaderScript = (await readFile(new URL('../../public/js/loading-progress.js', import.meta.url), 'utf8')).replace(/^export /gm, '');
const loaderMarkup = (await readFile(new URL('../../resources/views/partials/loading-progress.blade.php', import.meta.url), 'utf8'))
    .split('<script>')[0].replace(/\{\{[^}]+\}\}/g, '');
const datePickerScript = view.match(/const ranges = @json\(\$blockedRanges\);\s*([\s\S]*?)\s*const updatePropertyDate =/)?.[1];
let browser;

test('mobile summary mirrors the existing total and closes when review opens', async () => {
    const page = await browser.newPage({ viewport:{width:390,height:844}, reducedMotion:'reduce' });
    try {
        const script = await readFile(new URL('../../public/js/checkout-lobby.js', import.meta.url), 'utf8');
        const css = await readFile(new URL('../../public/css/checkout-lobby.css', import.meta.url), 'utf8');
        await page.setContent(`<style>${css}</style><section class="booking-page checkout-lobby">
            <section id="booking-review-panel" hidden>Review</section>
            <aside class="booking-summary"><button class="checkout-summary-toggle" aria-expanded="false" hidden>Room 1 <span></span></button>
            <div id="checkout-summary-content"><strong id="booking-summary-total">₱350</strong></div></aside>
            </section><script>${script}</script>`);
        const toggle = page.locator('.checkout-summary-toggle');
        await toggle.click();
        assert.equal(await page.locator('#checkout-summary-content').isVisible(), true);
        await page.evaluate(() => {
            document.querySelector('#booking-summary-total').textContent = '₱450';
            document.querySelector('#booking-review-panel').hidden = false;
        });
        assert.match(await toggle.textContent(), /₱450/);
        assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
        assert.equal(await page.locator('#checkout-summary-content').isHidden(), true);
    } finally { await page.close(); }
});

before(async () => { browser = await chromium.launch({ headless: true }); });
after(async () => { await browser?.close(); });

test('a stalled availability check lets the guest retry Continue to review', async () => {
    const page = await browser.newPage();
    try {
        await page.clock.install();
        const script = [...view.matchAll(/<script>([\s\S]*?)<\/script>/g)]
            .map(match => match[1]).find(source => source.includes('const check = async ()'))
            .replace(/@json\(route\('rooms\.availability', \$room, false\)\)/, '"https://booking.test/availability"')
            .replace(/@json\(\$room->\w+\)/g, '""')
            .replace(/@json\(auth\(\)->user\(\)->\w+ \?\? ''\)/g, '""');
        await page.setContent(`<form><input name="check_in" value="2026-12-01"><input name="check_out" value="2026-12-02">
            <div id="booking-entry-fields"></div><div id="booking-review-panel" hidden></div>
            <p id="booking-availability-status"></p><button id="booking-submit">Continue to review</button>
            </form><script>
            window.availabilityRequests = 0;
            window.fetch = (url, {signal}) => new Promise((resolve, reject) => {
                window.availabilityRequests++;
                signal?.addEventListener('abort', () => reject(signal.reason), {once: true});
            });
            ${script}</script>`);
        await page.locator('form').dispatchEvent('submit', {cancelable: true, bubbles: true});
        assert.equal(await page.evaluate(() => window.availabilityRequests), 1, 'review should reuse the in-flight check for the same stay');
        assert.match(await page.locator('#booking-availability-status').textContent(), /Checking your selected stay/);
        await page.clock.fastForward(5000);
        assert.match(await page.locator('#booking-availability-status').textContent(), /Still checking/);
        await page.clock.fastForward(41000);
        assert.match(await page.locator('#booking-availability-status').textContent(), /Please try again/);
        assert.equal(await page.locator('#booking-submit').isEnabled(), true);
    } finally {
        await page.close();
    }
});


async function render(viewport) {
    const page = await browser.newPage({ viewport });
    await page.setContent(`<html><head><style>${baseStyles}\n${paletteStyles}\n${bookingStyles}</style></head><body>
        <section class="booking-page">
            <header class="booking-page-heading"><span class="eyebrow">RESERVATION DETAILS</span><h1>Complete your booking.</h1></header>
            <main class="booking-form"><form><input type="hidden" name="booking_type" value="dates"><input type="hidden" name="check_in" value="2026-11-12"><input type="hidden" name="check_out" value="2026-11-14"><section class="booking-type-selector"><span class="booking-type-label">Choose your stay type</span><div class="booking-type-options"><a class="active"><strong>Book by dates</strong><small>Overnight or multi-day stays</small></a><a><strong>Rent by hours</strong><small>Short stays for 3, 12, or 24 hours</small></a></div></section><div class="stay-date-fields"><label>Check in<input readonly value="Nov 12, 2026"></label><label>Check out<input readonly value="Nov 14, 2026"></label></div><section class="availability-calendar"><div class="calendar-heading"><strong>Room availability</strong></div><div class="calendar-weekdays">${'<span>Sun</span>'.repeat(7)}</div><div class="calendar-days">${'<button class="calendar-day">12</button>'.repeat(14)}</div></section><section class="stay-party-details"><strong>Guest details</strong><div class="party-detail-fields"><label>Total guests</label><label>Children</label><label>Pets</label></div></section><section class="guest-contact-section"><h3>Guest contact information</h3><div class="booking-contact-fields"><label>Full name<input></label><label>Email address<input></label><label>Phone number<input></label></div></section><details class="promo-entry"><summary>Promo code</summary></details><button class="button" id="booking-submit" type="submit">Continue to review</button></form></main>
            <aside class="booking-summary"><div class="booking-summary-head">Your selected room</div><div class="booking-summary-image"><img alt="Room"></div><div class="booking-summary-content"><h3>Room 5</h3><p>Whole house · Up to 10 guests</p><div class="booking-summary-rate"><span>Room rate</span><strong>₱4,500 <small>per night</small></strong></div></div><div class="booking-summary-total"><span>Estimated total</span><strong id="booking-summary-total" data-night-rate="4500" data-hourly-rate="187.5" data-package-rate="" data-package-hours="">Choose dates</strong><small id="booking-summary-period">Choose your stay to see an estimate.</small></div></aside>
        </section><script>${estimateScript}</script></body></html>`);
    return page;
}

test('closing the payment success dialog does not start the page loader', async () => {
    const page = await browser.newPage();
    try {
        await page.setContent(`${loaderMarkup}
            <dialog><form method="dialog"><button>Close confirmation</button></form></dialog>
            <script>${loaderScript}\ndocument.querySelector('dialog').showModal();</script>`);
        await page.getByRole('button', {name: 'Close confirmation'}).click();
        assert.equal(await page.locator('dialog').isHidden(), true);
        assert.equal(await page.locator('#page-loader').evaluate(el => el.classList.contains('is-visible')), false);
    } finally {
        await page.close();
    }
});

test('overlay skips a fast completion and restores focus after an error is dismissed', async () => {
    const page = await browser.newPage({ reducedMotion:'reduce' });
    try {
        await page.clock.install();
        await page.setContent(`${loaderMarkup}<main><button id="return-focus">Back</button></main><script>${loaderScript}</script>`);
        const overlay = page.locator('#page-loader');
        await page.locator('#return-focus').focus();
        await page.evaluate(() => {
            LoadingProgress.start();
            LoadingProgress.done();
        });
        await page.clock.fastForward(600);
        assert.equal(await overlay.isHidden(), true);
        await page.evaluate(() => LoadingProgress.start());
        await page.clock.fastForward(260);
        assert.equal(await overlay.isVisible(), true);
        assert.equal(await overlay.getByRole('progressbar').getAttribute('aria-valuenow'), null);
        assert.equal(await page.locator('main').getAttribute('aria-hidden'), 'true');
        await page.keyboard.press('Escape');
        assert.equal(await overlay.isVisible(), true);
        await page.evaluate(() => LoadingProgress.fail('Taking longer than expected.', () => {}));
        await page.keyboard.press('Tab');
        assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Cancel');
        await page.keyboard.press('Tab');
        assert.equal(await page.evaluate(() => document.activeElement.textContent), 'Try again');
        await page.keyboard.press('Escape');
        assert.equal(await overlay.isHidden(), true);
        assert.equal(await page.evaluate(() => document.activeElement.id), 'return-focus');
        assert.equal(await page.locator('main').getAttribute('aria-hidden'), null);
    } finally {
        await page.close();
    }
});

test('fetch streams only report measured bytes and still return the original response', async () => {
    const page = await browser.newPage({ reducedMotion:'reduce' });
    try {
        await page.clock.install();
        await page.setContent(`${loaderMarkup}<script>
            window.fetch = () => new Promise(resolve => { window.respond = resolve; });
            ${loaderScript}
        </script>`);
        const progress = page.locator('#network-loader [role=progressbar]');
        await page.evaluate(() => { window.received = fetch('/measured').then(response => response.text()); });
        await page.clock.fastForward(260);
        assert.equal(await progress.getAttribute('aria-valuenow'), null);
        await page.evaluate(() => {
            respond(new Response(new ReadableStream({ start(controller) { window.download = controller; } }), {
                headers:{ 'Content-Length':'4' },
            }));
            download.enqueue(new TextEncoder().encode('ab'));
        });
        await page.waitForFunction(() => document.querySelector('#network-loader [role=progressbar]').getAttribute('aria-valuenow') === '50');
        await page.evaluate(() => { download.enqueue(new TextEncoder().encode('cd')); download.close(); });
        assert.equal(await page.evaluate(() => received), 'abcd');
        await page.waitForFunction(() => document.querySelector('#network-loader [role=progressbar]').getAttribute('aria-valuenow') === '100');
        await page.evaluate(() => { window.received = fetch('/unknown').then(response => response.text()); respond(new Response('ok')); });
        assert.equal(await page.evaluate(() => received), 'ok');
        assert.equal(await progress.getAttribute('aria-valuenow'), null);
        await page.evaluate(() => { window.received = fetch('/failed'); respond(new Response('error', { status:500 })); });
        assert.equal(await page.evaluate(async () => (await received).status), 500);
        assert.equal(await page.locator('.network-loader-stage').textContent(), 'Something went wrong.');
    } finally {
        await page.close();
    }
});

test('slow GET navigation remains indeterminate and offers retry after 25 seconds', async () => {
    const page = await browser.newPage();
    try {
        await page.route('https://booking.test/**', route => route.fulfill({ contentType:'text/html', body:
            route.request().url().endsWith('/start')
                ? `${loaderMarkup}<iframe name="destination"></iframe><a href="/rooms" target="destination">Rooms</a><script>${loaderScript}</script>`
                : '<p>Destination</p>' }));
        await page.goto('https://booking.test/start');
        await page.clock.install();
        await page.getByRole('link', { name:'Rooms' }).click({ noWaitAfter:true });
        await page.clock.fastForward(4000);
        assert.match(await page.locator('.loader-stage').textContent(), /Waking the server/);
        assert.equal(await page.locator('.loader-mark').getAttribute('aria-valuenow'), null);
        await page.clock.fastForward(21000);
        assert.match(await page.locator('.loader-stage').textContent(), /Still trying/);
        assert.equal(await page.getByRole('button', { name:'Try again' }).isVisible(), true);
    } finally {
        await page.close();
    }
});

test('cancellation only shows the loading overlay after Yes submits the form', async () => {
    const page = await browser.newPage();
    try {
        const dialogScript = await readFile(new URL('../../public/js/booking-cancel-dialog.js', import.meta.url), 'utf8');
        await page.clock.install();
        await page.setContent(`${loaderMarkup}
            <form data-booking-cancel-confirm target="result"><button>Cancel booking</button></form>
            <iframe name="result"></iframe>
            <dialog data-booking-cancel-dialog><button data-booking-cancel-accept>Yes</button><button data-booking-cancel-close>No</button></dialog>
            <script>${loaderScript}\n${dialogScript}</script>`);
        const loading = () => page.locator('#page-loader').evaluate(el => el.classList.contains('is-visible'));
        await page.getByRole('button', {name: 'Cancel booking'}).click();
        await page.getByRole('button', {name: 'No', exact: true}).click();
        assert.equal(await loading(), false);
        await page.getByRole('button', {name: 'Cancel booking'}).click();
        await page.getByRole('button', {name: 'Yes', exact: true}).click();
        await page.clock.fastForward(260);
        assert.equal(await loading(), true);
    } finally {
        await page.close();
    }
});

test('booking page source gives the room summary one estimate and keeps the promo code expandable', () => {
    assert.match(view, /class="booking-page-heading"/);
    assert.match(view, /class="booking-summary-total"/);
    assert.match(view, /<details[^>]*class="promo-entry"/);
});

test('date calendar starts closed and guest mode does not repeat the sign-in/guest choice', () => {
    const calendarTag = view.match(/<section class="availability-calendar"[^>]*>/)?.[0] ?? '';
    const checkInField = view.match(/<input id="check-in-display"[^>]*>/)?.[0] ?? '';
    const guestBlock = view.match(/@guest([\s\S]*?)@endguest/)?.[1] ?? '';

    assert.match(calendarTag, /\bhidden\b/, 'availability calendar should not be expanded on first load');
    assert.match(checkInField, /aria-expanded="false"/, 'check-in control should announce that its calendar starts closed');
    assert.match(guestBlock, /@if\(!\$isGuest\)[\s\S]*?<div class="checkout-choice"/, 'account and guest actions should only appear before guest mode is selected');
});

test('header back button returns from review to reservation details without a duplicate Previous button', async () => {
    assert.doesNotMatch(view, /id="booking-previous"/, 'the review actions should not render a second back button');
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
    try {
        await page.route('https://booking.test/**', route => route.fulfill({contentType: 'text/html', body: '<body></body>'}));
        await page.goto('https://booking.test/room/book');
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        assert.ok(loaderScript);
        await page.setContent(`<body>
            ${loaderMarkup}
            <a id="booking-heading-back" href="/book">Back to previous page</a>
            <section id="booking-entry-fields" hidden>
                <input name="guest_name" value="Maria Santos">
                <input name="hourly_date" value="2026-12-01">
                <select name="guest_count"><option value="2" selected>2 guests</option></select>
                <textarea name="special_request">Extra pillow</textarea>
                <input name="terms" type="checkbox" checked>
            </section>
            <section id="booking-review-panel">Reservation review</section>
            <button id="booking-submit" type="button">Proceed to payment</button>
            <script>${loaderScript}\n${bookingBackScript}</script>
        </body>`);

        await page.locator('#booking-heading-back').click();

        assert.equal(await page.locator('#page-loader').evaluate(el => el.classList.contains('is-visible')), false, 'an in-page action must not display the navigation loader');
        assert.deepEqual(errors, []);
        assert.equal(await page.locator('#booking-entry-fields').isVisible(), true, 'reservation details should return when backing out of review');
        assert.equal(await page.locator('[name="guest_name"]').inputValue(), 'Maria Santos');
        assert.equal(await page.locator('[name="hourly_date"]').inputValue(), '2026-12-01');
        assert.equal(await page.locator('[name="guest_count"]').inputValue(), '2');
        assert.equal(await page.locator('[name="special_request"]').inputValue(), 'Extra pillow');
        assert.equal(await page.locator('[name="terms"]').isChecked(), true);
        assert.equal(await page.locator('#booking-review-panel').isHidden(), true, 'the review panel should close');
        assert.equal(await page.locator('#booking-submit').textContent(), 'Continue to review', 'the primary action should return to its first-step label');
        assert.equal(page.url(), 'https://booking.test/room/book', 'the back action should not navigate to the general Book now page');
    } finally {
        await page.close();
    }
});

test('guest contact section does not render an orphan divider between booking details', () => {
    const guestContactTransition = view.match(/<section class="stay-party-details"[\s\S]*?<\/section>([\s\S]*?)<h3>Guest contact information<\/h3>/)?.[1] ?? '';

    assert.doesNotMatch(guestContactTransition, /<hr\b/i, 'the guest-details-to-contact transition should not include a standalone divider');
});

test('date fields open the hidden availability calendar and its close button dismisses it', async () => {
    const page = await browser.newPage({ viewport: { width: 390, height: 900 } });
    try {
        await page.clock.install({ time: new Date('2026-11-11T12:00:00+08:00') });
        await page.setContent(`<html><head><style>${baseStyles}\n${paletteStyles}\n${bookingStyles}</style></head><body>
            <label>Check in<input id="check-in-display" type="text" aria-controls="availability-calendar" aria-expanded="false"><input id="check-in" type="hidden"></label>
            <label>Check out<input id="check-out-display" type="text" aria-controls="availability-calendar" aria-expanded="false"><input id="check-out" type="hidden"></label>
            <section class="availability-calendar" id="availability-calendar" hidden><div class="calendar-heading"><strong>Room availability</strong><div class="calendar-controls"><button id="previous-month">‹</button><b id="calendar-month"></b><button id="next-month">›</button><button id="close-availability-calendar" class="calendar-close">×</button></div></div><div id="calendar-days" class="calendar-days"></div><p id="calendar-note"></p></section>
        </body></html>`);
        await page.addScriptTag({ content: `const ranges = [];${datePickerScript}\nrefreshInputs(); render();` });

        assert.equal(await page.locator('#availability-calendar').isHidden(), true, 'calendar should start collapsed');
        await page.locator('#check-in-display').click();
        assert.equal(await page.locator('#availability-calendar').isVisible(), true, 'check-in should open the calendar');
        assert.equal(await page.locator('#check-in-display').getAttribute('aria-expanded'), 'true');
        await page.locator('#close-availability-calendar').click();
        assert.equal(await page.locator('#availability-calendar').isHidden(), true, 'close control should collapse the calendar');
        await page.locator('#check-out-display').click();
        assert.equal(await page.locator('#availability-calendar').isVisible(), true, 'check-out should also open the calendar');
        await page.locator('#calendar-days .calendar-day:not([disabled])').first().click();
        const nextDate = await page.locator('#calendar-days').evaluate(days => {
            const checkIn = document.getElementById('check-in').value;
            return [...days.querySelectorAll('.calendar-day:not([disabled])')].find(day => day.dataset.date > checkIn)?.dataset.date;
        });
        await page.locator(`#calendar-days .calendar-day[data-date="${nextDate}"]`).click();
        assert.equal(await page.locator('#availability-calendar').isHidden(), true, 'calendar should collapse after completing the date range');
        assert.equal(await page.locator('#check-out-display').getAttribute('aria-expanded'), 'false');
    } finally {
        await page.close();
    }
});

test('selected-room summary aligns with stay type on desktop and stacks without horizontal overflow on mobile', async () => {
    for (const width of [1440, 390, 320]) {
        const page = await render({ width, height: 900 });
        try {
            const layout = await page.evaluate(() => {
                const rect = selector => {
                    const { x, y, width, height, right, bottom } = document.querySelector(selector).getBoundingClientRect();
                    return { x, y, width, height, right, bottom };
                };
                return {
                    viewport: document.documentElement.clientWidth,
                    heading: rect('.booking-page-heading'),
                    form: rect('.booking-form'),
                    stayType: rect('.booking-type-selector'),
                    summary: rect('.booking-summary'),
                    calendar: rect('.availability-calendar'),
                    bodyWidth: document.documentElement.scrollWidth,
                };
            });

            assert.ok(layout.bodyWidth <= layout.viewport, `booking page should not overflow horizontally at ${width}px: ${JSON.stringify(layout)}`);
            assert.ok(layout.heading.width > 0 && layout.form.width > 0 && layout.summary.width > 0);
            if (width > 800) {
                assert.ok(Math.abs(layout.stayType.y - layout.summary.y) < 8, `room summary should align with the stay-type selector on desktop: ${JSON.stringify(layout)}`);
                assert.ok(layout.summary.x > layout.form.x, 'room summary should sit beside the form on desktop');
            } else {
                assert.ok(layout.heading.bottom <= layout.summary.y, 'mobile order should start with the booking title');
                assert.ok(layout.summary.bottom <= layout.form.y, 'mobile room summary should appear before the long form');
                assert.ok(layout.calendar.width <= layout.form.width, `mobile calendar should fit inside the form column: ${JSON.stringify(layout)}`);
            }

        } finally {
            await page.close();
        }
    }
});

test('booking form starts near the heading while keeping a compact breathing gap', async () => {
    for (const width of [1440]) {
        const page = await browser.newPage({ viewport: { width, height: 900 } });
        try {
            await page.setContent(`<html><head><style>${baseStyles}\n${paletteStyles}\n${bookingStyles}</style></head><body>
                <section class="booking-page"><header class="booking-page-heading"><span class="eyebrow">RESERVATION DETAILS</span><h1>Complete your booking.</h1><p>Choose your stay details and guest information.</p></header><main class="booking-form"><form><section class="booking-review-panel"><h2>Review your reservation</h2><p>This is a summary only.</p></section></form></main><aside class="booking-summary">Room summary</aside></section>
            </body></html>`);
            const gap = await page.evaluate(() => {
                const heading = document.querySelector('.booking-page-heading').getBoundingClientRect();
                const form = document.querySelector('.booking-review-panel').getBoundingClientRect();
                return form.top - heading.bottom;
            });

            assert.ok(gap >= 14 && gap <= 28, `booking form should sit close with a comfortable gap at ${width}px; got ${gap}px`);
        } finally {
            await page.close();
        }
    }
});

test('hourly booked-time notice is readable at a glance', async () => {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
    try {
        await page.setContent(`<html><head><style>${baseStyles}\n${paletteStyles}\n${bookingStyles}</style></head><body>
            <div class="hourly-booked-summary"><strong>Booked times on Nov 18, 2026</strong><p>No existing reservations block this date.</p></div>
        </body></html>`);
        const sizes = await page.evaluate(() => ({
            body: parseFloat(getComputedStyle(document.querySelector('.hourly-booked-summary')).fontSize),
            heading: parseFloat(getComputedStyle(document.querySelector('.hourly-booked-summary strong')).fontSize),
        }));

        assert.ok(sizes.body >= 14, `notice text should be at least 14px; got ${sizes.body}px`);
        assert.ok(sizes.heading >= 15, `notice heading should be at least 15px; got ${sizes.heading}px`);
    } finally {
        await page.close();
    }
});

test('date selectors are easy to tap and guest contact fields sit on a visible surface', async () => {
    assert.match(view, /<section class="guest-contact-section"[\s\S]*?Guest contact information[\s\S]*?booking-contact-fields/);

    for (const width of [1440, 390, 320]) {
        const page = await render({ width, height: 900 });
        try {
            const result = await page.evaluate(() => {
                const dateField = document.querySelector('.stay-date-fields input').getBoundingClientRect();
                const stayType = document.querySelector('.booking-type-selector').getBoundingClientRect();
                const contact = document.querySelector('.guest-contact-section');
                const contactStyle = getComputedStyle(contact);
                return {
                    dateHeight: dateField.height,
                    stayTypeHeight: stayType.height,
                    contactBackground: contactStyle.backgroundColor,
                    contactBorder: contactStyle.borderTopWidth,
                    contactWidth: contact.getBoundingClientRect().width,
                    viewport: document.documentElement.clientWidth,
                    bodyWidth: document.documentElement.scrollWidth,
                };
            });

            assert.ok(result.dateHeight >= 52, `date selector should provide a comfortable tap target at ${width}px: ${JSON.stringify(result)}`);
            assert.notEqual(result.contactBackground, 'rgba(0, 0, 0, 0)', `guest contact area should have an opaque surface at ${width}px`);
            assert.ok(Number.parseFloat(result.contactBorder) >= 1, 'guest contact area should have a visible outline');
            assert.ok(result.contactWidth > 0 && result.contactWidth <= result.viewport);
            assert.ok(result.bodyWidth <= result.viewport, `booking form should not overflow at ${width}px`);
            if (width === 1440) assert.ok(result.stayTypeHeight < 125, `stay type selector should remain compact on desktop: ${JSON.stringify(result)}`);
        } finally {
            await page.close();
        }
    }
});

test('reservation review stays compact, readable, and keeps every booking value in both themes', async () => {
    const fields = [
        ['Room', 'Room 5'], ['Room type', 'Whole house'], ['Stay type', 'Overnight stay'],
        ['Check-in', 'Nov 12, 2026'], ['Check-out', 'Nov 13, 2026'], ['Length of stay', '1 night'],
        ['Guests', '1 guest'], ['Pets', 'None'], ['Booked for', 'Niccolo Paganini'],
        ['Email', 'zyroncanchela420@gmail.com'], ['Phone', '+639169907895'], ['Special request', 'None'],
    ];
    const markup = fields.map(([label, value]) => `<div class="booking-review-item"><dt>${label}</dt><dd>${value}</dd></div>`).join('');

    for (const mode of ['light', 'dark']) {
        for (const width of [1440, 390, 320]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } });
            try {
                await page.setContent(`<html class="${mode === 'dark' ? 'dark-mode' : ''}"><head><style>${baseStyles}\n${paletteStyles}\n${bookingStyles}</style></head><body>
                    <main class="booking-form"><section class="booking-review-panel"><div class="booking-review-heading"><span class="booking-review-kicker">CHECK BEFORE YOU CONTINUE</span><h2>Review your reservation</h2><p>This is a summary only. Use Back to previous page if you want to change any details.</p></div><dl class="booking-review-grid">${markup}</dl><p class="booking-review-note">This is not a confirmed booking. Your request will be submitted when you choose Proceed to payment. The final amount and payment choices will appear on the next page.</p></section><div class="booking-step-actions"><button class="button" id="booking-submit" type="button">Proceed to payment</button></div></main>
                </body></html>`);

                const result = await page.evaluate(() => {
                    const panel = document.querySelector('.booking-review-panel');
                    const heading = document.querySelector('.booking-review-heading');
                    const item = document.querySelector('.booking-review-item');
                    const submit = document.querySelector('#booking-submit');
                    return {
                        width: document.documentElement.clientWidth,
                        scrollWidth: document.documentElement.scrollWidth,
                        panelPadding: Number.parseFloat(getComputedStyle(panel).paddingTop),
                        headingGap: Number.parseFloat(getComputedStyle(heading).marginBottom),
                        itemPadding: Number.parseFloat(getComputedStyle(item).paddingTop),
                        values: [...document.querySelectorAll('.booking-review-item dd')].map(value => value.textContent),
                        previousCount: document.querySelectorAll('#booking-previous').length,
                        actionButtonCount: document.querySelectorAll('.booking-step-actions .button').length,
                        submitBg: getComputedStyle(submit).backgroundColor,
                    };
                });

                assert.equal(result.values.length, fields.length, `all reservation details should remain visible at ${width}px in ${mode} mode`);
                assert.deepEqual(result.values, fields.map(([, value]) => value));
                assert.ok(result.scrollWidth <= result.width, `review should fit the viewport at ${width}px in ${mode} mode`);
                assert.ok(result.panelPadding <= 20, `review panel should use compact padding at ${width}px in ${mode} mode`);
                assert.ok(result.headingGap <= 14, `review heading spacing should be compact at ${width}px in ${mode} mode`);
                assert.ok(result.itemPadding <= 9, `review detail rows should be compact at ${width}px in ${mode} mode`);
                assert.equal(result.previousCount, 0, 'the review step should not duplicate the header back action');
                assert.equal(result.actionButtonCount, 1, 'the review step should show only the primary payment action');
            } finally {
                await page.close();
            }
        }
    }
});

test('booking primary actions use dirty-white labels in light and dark themes', async () => {
    for (const mode of ['light', 'dark']) {
        const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
        try {
            await page.setContent(`<html class="${mode === 'dark' ? 'dark-mode' : ''}"><head><style>${baseStyles}\n${paletteStyles}\n${bookingStyles}</style></head><body>
                <main class="booking-form"><form><button class="button" id="booking-submit" type="button">Continue to review</button><div class="booking-step-actions"></div></form></main>
            </body></html>`);

            const result = await page.evaluate(() => {
                const submit = document.querySelector('#booking-submit');
                const continueColor = getComputedStyle(submit).color;
                submit.textContent = 'Proceed to payment';
                return {
                    continueColor,
                    paymentColor: getComputedStyle(submit).color,
                };
            });

            assert.equal(result.continueColor, 'rgb(245, 245, 240)', `Continue to review should use dirty-white text in ${mode} mode`);
            assert.equal(result.paymentColor, 'rgb(245, 245, 240)', `Proceed to payment should use dirty-white text in ${mode} mode`);
        } finally {
            await page.close();
        }
    }
});

test('hourly booking cards keep consistent spacing inside the entry fields wrapper', async () => {
    for (const width of [1440, 390, 320]) {
        const page = await browser.newPage({ viewport: { width, height: 900 } });
        try {
            await page.setContent(`<html><head><style>${baseStyles}\n${paletteStyles}\n${bookingStyles}</style></head><body>
                <main class="booking-form"><form><div id="booking-entry-fields">
                    <section class="booking-type-selector"><span class="booking-type-label">Choose your stay type</span><div class="booking-type-options"><a>Book by dates</a><a class="active">Rent by hours</a></div></section>
                    <div class="hourly-booked-summary"><strong>Booked times</strong><ul><li>12 AM – 7 PM</li></ul></div>
                    <div class="hourly-rental"><p>Short stay rental</p><label>Duration</label><label>Check-in date</label><label>Check-in time</label><p id="hourly-total">Estimated total</p></div>
                    <section class="stay-party-details"><strong>Guest details</strong><div class="party-detail-fields"><label>Total guests</label><label>Children</label><label>Pets</label></div></section>
                </div></form></main></body></html>`);

            const gaps = await page.evaluate(() => {
                const selectors = ['.booking-type-selector', '.hourly-booked-summary', '.hourly-rental', '.stay-party-details'];
                const elements = selectors.map(selector => document.querySelector(selector).getBoundingClientRect());
                return elements.slice(1).map((element, index) => Math.round(element.top - elements[index].bottom));
            });

            assert.ok(gaps.every(gap => gap >= 12), `hourly booking cards should have at least 12px between them at ${width}px; got ${gaps.join(', ')}px`);
        } finally {
            await page.close();
        }
    }
});

test('room estimate follows the selected date range', async () => {
    const page = await render({ width: 390, height: 900 });
    try {
        await page.waitForFunction(() => document.getElementById('booking-summary-total')?.textContent.includes('9,000'));
        assert.match(await page.locator('#booking-summary-period').textContent(), /2 nights/);
    } finally {
        await page.close();
    }
});
