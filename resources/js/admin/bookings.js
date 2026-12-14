(() => {
    const root = document.querySelector('[data-bookings]');
    if (!root) return;
    const $ = (selector, scope = root) => scope.querySelector(selector);
    const rows = () => [...root.querySelectorAll('[data-bk-row]')];
    const key = 'carolina-bookings-page-size';
    let listRequest, drawerRequest, timer, searchTimer, activeRow, drawerOpener, actionOpener;
    const phone = matchMedia('(max-width: 767px)');
    const densityKey = 'carolina-bookings-density';
    let density = 'cards';
    try { if (localStorage.getItem(densityKey) === 'table') density = 'table'; } catch {}

    function displayBookings() {
        const cards = phone.matches || density === 'cards';
        root.classList.toggle('is-cards', cards);
        root.querySelectorAll('[data-density]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.density === density));
        });
        const table = $('.bk-table');
        if (!table || cards === table.hasAttribute('role')) return;
        if (!cards) {
            table.removeAttribute('role');
            table.querySelectorAll('tbody[data-list]').forEach(section => {
                section.querySelectorAll('[data-bk-row]').forEach(row => {
                    row.removeAttribute('role');
                    for (const cell of row.cells) cell.removeAttribute('role');
                    row.originalSlot.replaceWith(row);
                });
                section.remove();
            });
            return;
        }
        table.setAttribute('role', 'presentation');
        const groups = new Map();
        for (const row of rows()) {
            const name = $('th.bk-col-stay[aria-sort]', table) ? row.dataset.group : 'Bookings';
            if (!groups.has(name)) groups.set(name, []);
            groups.get(name).push(row);
        }
        const icons = {'Arriving soon':'↘', 'Staying now':'⌂', 'Needs your attention':'⚠', 'Past stays':'◷'};
        for (const [name, members] of groups) {
            const section = table.createTBody();
            section.dataset.list = name;
            section.setAttribute('role', 'list');
            section.setAttribute('aria-label', name);
            if (icons[name]) section.dataset.heading = icons[name] + '  ' + name + ' · ' + members.length;
            for (const row of members) {
                // Keep the original sorted position and all controls when switching views.
                row.originalSlot = document.createComment('booking');
                row.before(row.originalSlot);
                row.setAttribute('role', 'listitem');
                for (const cell of row.cells) cell.setAttribute('role', 'presentation');
                section.append(row);
            }
        }
    }
    function syncStatusTabs(focus = false) {
        const active = $('.bk-tabs [aria-selected="true"]');
        if (!active) return;
        const strip = active.parentElement;
        const bounds = strip.getBoundingClientRect();
        const tab = active.getBoundingClientRect();
        if (tab.left < bounds.left) strip.scrollLeft += tab.left - bounds.left;
        else if (tab.right > bounds.right) strip.scrollLeft += tab.right - bounds.right;
        if (focus) active.focus({ preventScroll: true });
    }
    syncStatusTabs();
    root.addEventListener('keydown', event => {
        const tab = event.target.closest('.bk-tabs [role="tab"]');
        if (!tab) return;
        const tabs = [...tab.parentElement.querySelectorAll('[role="tab"]')];
        const index = tabs.indexOf(tab);
        const next = {
            ArrowLeft: (index + tabs.length - 1) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        }[event.key];
        if (event.key === ' ') {
            event.preventDefault();
            tab.click();
        } else if (next !== undefined) {
            event.preventDefault();
            tab.tabIndex = -1;
            tabs[next].tabIndex = 0;
            tabs[next].focus();
        }
    });
    displayBookings();
    phone.addEventListener('change', displayBookings);
    root.addEventListener('keydown', event => {
        if (event.key === ' ' && event.target.matches('.is-cards .bk-guest-link')) {
            event.preventDefault();
            if (!event.repeat) $('[data-bk-select]', event.target.closest('[data-bk-row]')).click();
        }
    });
    function toast(message) {
        const banner = $('dialog[open] .bk-toast') ?? $('.bk-toast');
        banner.textContent = message;
        banner.hidden = false;
        clearTimeout(timer);
        timer = setTimeout(() => { banner.hidden = true; }, 3600);
    }
    async function load(url, { push = true, search = false, message } = {}) {
        listRequest?.abort();
        const request = listRequest = new AbortController();
        $('[data-bk-skeleton]').hidden = false;
        $('[data-bk-records]').hidden = true;
        root.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal: request.signal, cache: 'no-store' });
            if (!response.ok) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = $('[data-bookings]', page);
            if (!next) throw new Error();
            if (request.signal.aborted) return false;
            const focusSearch = search && document.activeElement?.name === 'search';
            const focusStatus = document.activeElement?.matches('.bk-tabs [role=tab]');
            const caret = focusSearch ? document.activeElement.selectionStart : null;
            root.replaceChildren(...next.childNodes);
            displayBookings();
            syncStatusTabs(focusStatus);
            root.dataset.export = next.dataset.export;
            root.dataset.today = next.dataset.today;
            if (push && url.href !== location.href) history.pushState(null, '', url);
            if (focusSearch) {
                const field = $('[name=search]');
                field.focus({ preventScroll: true });
                field.setSelectionRange(caret, caret);
            }
            if (message) toast(message);
            return true;
        } catch (error) {
            if (error.name !== 'AbortError') toast('Could not load bookings. Try again.');
            return false;
        } finally {
            if (request === listRequest) {
                $('[data-bk-skeleton]').hidden = true;
                $('[data-bk-records]').hidden = false;
                root.removeAttribute('aria-busy');
            }
        }
    }
    function filters(form, search = false) {
        const url = new URL(form.action);
        for (const [name, value] of new FormData(form)) if (value.trim()) url.searchParams.set(name, value.trim());
        load(url, { search });
    }
    function datePreset(control) {
        const form = control.form;
        const value = control.value;
        const custom = value === 'custom';
        $('[data-bk-dates]').hidden = !custom;
        form.elements.range.value = value;
        if (custom) {
            form.elements.start.focus();
            return;
        }
        const start = new Date(root.dataset.today + 'T00:00:00Z');
        const end = new Date(start);
        if (value === 'tomorrow') { start.setUTCDate(start.getUTCDate() + 1); end.setTime(+start); }
        if (value === 'week') { start.setUTCDate(start.getUTCDate() - ((start.getUTCDay() + 6) % 7)); end.setTime(+start + 6 * 86400000); }
        if (value === 'month') { start.setUTCDate(1); end.setUTCMonth(end.getUTCMonth() + 1, 0); }
        form.elements.start.value = value ? start.toISOString().slice(0, 10) : '';
        form.elements.end.value = value ? end.toISOString().slice(0, 10) : '';
        filters(form);
    }
    function selection() {
        const checked = [...root.querySelectorAll('[data-bk-select]:checked')];
        const all = $('[data-bk-all]');
        if (!all) return;
        all.checked = checked.length === rows().length;
        all.indeterminate = checked.length > 0 && !all.checked;
        const bulk = $('[data-bk-bulk]');
        bulk.hidden = !checked.length;
        $('[data-bk-selected]').textContent = checked.length + ' selected';
        const exportUrl = new URL(root.dataset.export);
        exportUrl.searchParams.set('selected', checked.map(input => input.value).join(','));
        if ($('[data-bk-export]')) $('[data-bk-export]').href = exportUrl.href;
    }
    async function drawer(row, opener, payment = false) {
        if (!row) return;
        const dialog = $('[data-bk-drawer]');
        const body = $('[data-bk-drawer-body]');
        drawerRequest?.abort();
        const request = drawerRequest = new AbortController();
        activeRow = row;
        const index = rows().indexOf(row);
        $('[data-bk-prev]').disabled = index <= 0;
        $('[data-bk-next]').disabled = index + 1 >= rows().length;
        const heading = $('[data-bk-detail-heading]');
        const footer = $('[data-bk-detail-footer]');
        $('[data-bk-position]').textContent = (index + 1) + ' of ' + rows().length;
        // Keep the heading and actions in separate, non-scrolling regions.
        const pendingTitle = document.createElement('h2');
        pendingTitle.id = 'bk-details-title';
        pendingTitle.textContent = 'Loading booking details…';
        heading.replaceChildren(pendingTitle);
        footer.replaceChildren();
        $('[data-bk-detail-summary]').textContent = 'Reservation details';
        body.replaceChildren($('[data-bk-detail-loading]').content.cloneNode(true));
        const url = new URL(location.href);
        url.searchParams.set('booking', row.dataset.bkReference);
        history.replaceState(null, '', url);
        if (!dialog.open) {
            drawerOpener = opener ?? $('[data-bk-open]', row);
            dialog.showModal();
        }
        try {
            const response = await fetch(row.dataset.bkDrawerUrl, { signal: request.signal });
            if (!response.ok) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const record = $('.bk-record', page);
            if (!record) throw new Error();
            if (request.signal.aborted || !dialog.open) return;
            heading.replaceChildren(record.querySelector('header'));
            footer.replaceChildren(...record.querySelector('footer').childNodes);
            record.querySelector('footer').remove();
            $('[data-bk-detail-summary]').textContent = footer.querySelector('.bk-detail-status').textContent;
            body.replaceChildren(record);
            body.scrollTop = 0;
            if (payment) $('#bk-drawer-payment').focus();
        } catch (error) {
            if (error.name !== 'AbortError') body.textContent = 'Could not load these details. Close the dialog and try again.';
        }
    }
    const step = (direction) => drawer(rows()[rows().indexOf(activeRow) + direction]);
    function action(row, kind, opener) {
        const data = JSON.parse($('[data-bk-action-data]', row).content.textContent);
        const dialog = $('#bk-action-dialog');
        const form = $('[data-bk-action-form]');
        const check = kind === 'check_in' || kind === 'check_out';
        const changing = kind === 'status';
        actionOpener = opener?.closest('[role=menu]') ? $('[data-bk-open]', row) : opener;
        form.reset();
        form.dataset.original = data.status;
        form.elements._method.disabled = check;
        form.elements.action.disabled = !check;
        form.elements.action.value = kind;
        form.elements.status.disabled = check;
        $('[data-bk-status-field]').hidden = !changing;
        $('[data-bk-note]').hidden = check;
        form.elements.staff_note.disabled = check;
        form.elements.status.value = changing ? data.status : 'cancelled';
        form.elements.status.querySelector('[value=confirmed]').disabled = !data.verify || data.status === 'confirmed';
        form.elements.status.querySelector('[value=cancelled]').disabled = !data.canCancel;
        form.setAttribute('action', check ? data[kind === 'check_in' ? 'in' : 'out'] : data.update);
        dialog.dataset.mode = kind;
        dialog.dataset.refund = data.refundable ? 'Eligible for a full refund after cancellation. Recorded refundable amount: ₱' + data.amount + '.' : 'Outside the full-refund window. Full refunds require cancellation at least three days before check-in.';
        const title = check ? (kind === 'check_in' ? 'Check in guest?' : 'Check out guest?') : changing ? 'Change booking status' : 'Cancel booking?';
        $('#bk-action-dialog-title').textContent = title;
        $('#bk-action-dialog-description').textContent = data.guest + ' · ' + data.stay + (check ? ' · Recorded at current property time (' + data.time + ').' : '');
        $('[data-form-error]', form).textContent = '';
        form.querySelectorAll('[data-field-error]').forEach(error => { error.textContent = ''; });
        cancellation(form);
        if (kind === 'check_out' && data.outstanding > .001) {
            $('[data-bk-warning]').hidden = false;
            $('[data-bk-warning]').textContent = 'Record the remaining balance in Payment details before checking out.';
            $('[type=submit]', form).disabled = true;
        }
        $('[data-bk-action-trigger]').click();
    }
    function cancellation(form) {
        const dialog = $('#bk-action-dialog');
        const mode = dialog.dataset.mode;
        const cancel = !form.elements.status.disabled && form.elements.status.value === 'cancelled' && (mode !== 'status' || form.elements.status.value !== form.dataset.original);
        $('[data-bk-reason]').hidden = !cancel;
        form.elements.cancellation_reason.disabled = !cancel;
        const warning = $('[data-bk-warning]');
        warning.hidden = !cancel;
        warning.textContent = cancel ? '⚠ ' + dialog.dataset.refund : '';
        const submit = $('[type=submit]', form);
        submit.disabled = false;
        submit.classList.toggle('bk-danger', cancel);
        submit.textContent = cancel ? 'Cancel booking' : mode === 'check_in' ? 'Check in now' : mode === 'check_out' ? 'Check out now' : 'Save changes';
        $('[data-popup-close]', form).textContent = cancel ? 'Keep booking' : 'Cancel';
    }
    root.addEventListener('close', event => {
        if (event.target.matches('[data-bk-drawer]')) {
            drawerRequest?.abort();
            const url = new URL(location.href);
            url.searchParams.delete('booking');
            history.replaceState(null, '', url);
            drawerOpener?.focus({ preventScroll: true });
        }
        if (event.target.id === 'bk-action-dialog') actionOpener?.focus({ preventScroll: true });
    }, true);
    root.addEventListener('click', async event => {
        const el = event.target.closest('a,button');
        if (event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
        const row = event.target.closest('[data-bk-row]');
        if (el?.matches('[data-density]')) {
            density = el.dataset.density;
            try { localStorage.setItem(densityKey, density); } catch {}
            displayBookings();
        } else if (el?.matches('[data-bk-nav]')) { event.preventDefault(); clearTimeout(searchTimer); load(new URL(el.href)); }
        else if (el?.matches('[data-bk-refresh]')) load(new URL(location.href), { push: false, message: 'Bookings refreshed.' });
        else if (el?.matches('[data-bk-open]') && row) {
            event.preventDefault();
            requestAnimationFrame(() => {
                const menu = el.closest('[role=menu]');
                if (menu) $('[aria-controls="' + menu.id + '"]').click();
                drawer(row, menu ? $('[data-bk-open]', row) : el, el.hasAttribute('data-bk-payment'));
            });
        } else if (el?.matches('[data-bk-action]')) {
            const target = row ?? activeRow;
            if (target) requestAnimationFrame(() => action(target, el.dataset.bkAction, el));
        } else if (el?.matches('[data-bk-close]') || event.target.matches('[data-bk-drawer]')) $('[data-bk-drawer]').close();
        else if (el?.matches('[data-bk-prev],[data-bk-next]')) step(el.hasAttribute('data-bk-prev') ? -1 : 1);
        else if (el?.matches('[data-bk-copy]')) {
            try { await navigator.clipboard.writeText(el.dataset.bkCopy); toast('Copied'); } catch { toast('Could not copy.'); }
        } else if (el?.matches('[data-bk-clear]')) {
            root.querySelectorAll('[data-bk-select]').forEach(input => { input.checked = false; });
            selection();
        } else if (row && !el && !event.target.closest('input,[role=menu]') && !getSelection()?.toString()) drawer(row);
    });
    root.addEventListener('input', event => {
        if (event.target.name !== 'search') return;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => filters(event.target.form, true), 300);
    });
    root.addEventListener('submit', event => {
        if (!event.target.matches('[data-bk-filters]')) return;
        event.preventDefault();
        clearTimeout(searchTimer);
        filters(event.target, true);
    });
    root.addEventListener('change', ({ target }) => {
        if (target.matches('[data-bk-preset]')) datePreset(target);
        else if (target.matches('[data-bk-page-size]')) {
            try { localStorage.setItem(key, target.value); } catch {}
            const url = new URL(location.href);
            url.searchParams.delete('booking_page');
            url.searchParams.set('per_page', target.value);
            load(url);
        } else if (target.matches('[data-bk-all],[data-bk-select]')) {
            if (target.matches('[data-bk-all]')) root.querySelectorAll('[data-bk-select]').forEach(input => { input.checked = target.checked; });
            selection();
        } else if (target.form?.matches('[data-bk-filters]') && target.name !== 'search') filters(target.form);
        else if (target.matches('[data-bk-action-form] [name=status]')) cancellation(target.form);
    });
    const findBooking = reference => rows().find(row => row.dataset.bkReference === reference);
    async function openLinkedBooking(reference, url) {
        if (!reference) return;
        const row = findBooking(reference);
        if (row) {
            await drawer(row);
            return;
        }
        const lookup = new URL($('[data-bk-filters]').action);
        lookup.searchParams.set('search', reference);
        lookup.searchParams.set('booking', reference);
        if (!await load(lookup, { push: false })) return;
        const match = findBooking(reference);
        if (match) {
            history.replaceState(history.state, '', lookup);
            await drawer(match);
        } else {
            url.searchParams.delete('booking');
            if (await load(url, { push: false })) {
                history.replaceState(history.state, '', url);
                toast('Booking could not be found.');
            }
        }
    }
    root.addEventListener('admin:popup-saved', async ({ detail }) => {
        const reference = $('[data-bk-drawer]').open ? activeRow?.dataset.bkReference : null;
        const url = new URL(location.href);
        if (!await load(url, { push: false, message: detail.result.message ?? 'Booking updated.' })) return;
        if (reference) {
            const row = findBooking(reference);
            if (row) await drawer(row);
            else {
                url.searchParams.delete('booking');
                history.replaceState(history.state, '', url);
                $('.bk-tabs [aria-selected="true"], .bk-tabs [tabindex="0"]')?.focus({ preventScroll: true });
            }
        }
    });
    window.addEventListener('popstate', async () => {
        const url = new URL(location.href);
        if (await load(url, { push: false })) await openLinkedBooking(url.searchParams.get('booking'), url);
    });
    document.addEventListener('keydown', event => {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.altKey || event.target.closest('input,select,textarea,[contenteditable]')) return;
        if ($('[data-bk-drawer]').open && !$('#bk-action-dialog').open) {
            const direction = { j: 1, k: -1, arrowright: 1, arrowleft: -1 }[event.key.toLowerCase()];
            if (direction) {
                event.preventDefault();
                step(direction);
            }
        } else if (!document.querySelector('dialog[open]')) {
            if (event.key === '/') { event.preventDefault(); event.stopImmediatePropagation(); $('[name=search]').focus(); }
            if (event.key.toLowerCase() === 'n') $('[data-staff-walk-in]')?.click();
        }
    }, true);
    const initialUrl = new URL(location.href);
    const initialReference = initialUrl.searchParams.get('booking');
    if (initialReference) {
        openLinkedBooking(initialReference, initialUrl);
        return;
    }
    try {
        const url = new URL(location.href);
        const size = localStorage.getItem(key);
        if (!url.searchParams.has('per_page') && ['10','50','100'].includes(size)) {
            url.searchParams.set('per_page', size);
            history.replaceState(null, '', url);
            load(url, { push: false });
        }
    } catch {}
})();
