(() => {
    const root = document.querySelector('[data-overview]');
    if (!root) return;
    const query = (selector, parent = root) => parent.querySelector(selector);
    const all = (selector, parent = root) => [...parent.querySelectorAll(selector)];
    const badges = { confirmed: '✓', pending: '◷', cancelled: '×' };
    const formatter = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
    let chart;
    let renderChart;
    function selectView() {
        const target = document.getElementById(location.hash.slice(1));
        const views = all('[data-ov-view]');
        const active = views.find((view) => view.contains(target)) ?? views[0];
        const wasHidden = active.hidden;
        views.forEach((view) => { view.hidden = view !== active; });
        all('[data-ov-view-link]').forEach((link) => {
            if (link.dataset.ovViewLink === active.dataset.ovView) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
        if (wasHidden && active.dataset.ovView === 'performance') renderChart?.();
    }
    function init() {
        renderChart = null;
        selectView();
        const card = query('[data-ov-chart]');
        const plot = query('[data-chart-plot]', card);
        const skeleton = query('[data-chart-skeleton]', card);
        const empty = query('[data-chart-empty]', card);
        const series = JSON.parse(query('[data-chart-values]', card).textContent);
        const metric = query('[data-chart-metric]', card);
        const range = query('[data-chart-range]', card);
        const render = async () => {
            if (card.closest('[hidden]')) return;
            const payments = metric.value === '0';
            const period = range.value;
            const data = series[period]?.[metric.value] ?? [];
            const labels = data.map(({ label }) => label);
            const values = data.map(({ value }) => value);
            query('[data-chart-period]', card).textContent = labels.length ? labels[0] + '–' + (labels[0].split(' ')[0] === labels.at(-1).split(' ')[0] ? labels.at(-1).split(' ').at(-1) : labels.at(-1)) : '';
            const total = values.reduce((sum, value) => sum + value, 0);
            query('[data-chart-total]', card).textContent = values.length ? payments ? formatter.format(total) + ' net payments' : total + (total === 1 ? ' booking' : ' bookings') : '';
            if (!values.length || values.every((value) => value === 0)) {
                skeleton.hidden = plot.hidden = true;
                empty.hidden = false;
                empty.textContent = payments ? 'No net payments in this period.' : 'No bookings in this period.';
                return;
            }
            empty.hidden = plot.hidden = true;
            skeleton.hidden = false;
            try {
                await import(card.dataset.chartModule);
                if (!card.isConnected || card.closest('[hidden]') || metric.value !== (payments ? '0' : '1') || range.value !== period) return;
                plot.hidden = false;
                plot.dataset.theme = document.documentElement.classList.contains('dark-mode') ? 'dark' : 'light';
                const options = { labels, values, endLabel: false, format: payments ? 'peso' : 'count', height: 176, heightSmall: 176, ariaLabel: (payments ? 'Daily net payments' : 'Daily bookings') + ', ' + labels[0] + ' to ' + labels.at(-1) };
                if (chart) chart.update(options);
                else chart = window.CarolinaAreaChart.render(plot, options);
            } catch {
                empty.hidden = false;
                empty.textContent = 'Chart data is temporarily unavailable.';
            } finally {
                skeleton.hidden = true;
            }
        };
        metric.addEventListener('change', render);
        range.addEventListener('change', render);
        renderChart = render;
        render();
    }
    init();
    window.addEventListener('hashchange', selectView);
    window.addEventListener('carolina:themechange', ({ detail }) => {
        query('[data-chart-plot]').dataset.theme = detail.theme;
    });
    function toast(message) {
        let region = document.querySelector('.ov-toasts');
        if (!region) {
            region = document.createElement('div');
            region.className = 'ov-toasts';
            region.setAttribute('role', 'status');
            document.body.append(region);
        }
        const item = document.createElement('p');
        item.textContent = 'ⓘ ' + message;
        region.append(item);
        while (region.childElementCount > 3) region.firstElementChild.remove();
        setTimeout(() => item.remove(), 3600);
    }
    function showNext(card) {
        const cards = all('[data-ov-recommendation]').filter((candidate) => !candidate.dataset.completed);
        cards.forEach((candidate) => { candidate.hidden = true; });
        const next = cards[(cards.indexOf(card) + 1) % cards.length];
        if (next) {
            next.hidden = false;
            next.querySelector('button, a')?.focus();
        }
    }
    async function refresh(button) {
        if (button.disabled) return;
        button.disabled = true;
        try {
            const response = await fetch(location.href, { cache: 'no-store' });
            if (!response.ok) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = page.querySelector('[data-overview]');
            if (!updated) throw new Error();
            chart?.destroy();
            chart = null;
            root.replaceChildren(...updated.childNodes);
            init();
            query('[data-ov-refresh]').focus({ preventScroll: true });
        } catch {
            toast('Could not refresh Overview. Try again.');
        } finally {
            button.disabled = false;
        }
    }
    root.addEventListener('click', async (event) => {
        const viewLink = event.target.closest('[data-ov-view-link]');
        if (viewLink && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            if (location.hash !== viewLink.hash) history.pushState(null, '', viewLink.hash);
            selectView();
            window.scrollTo({ top: 0, behavior: 'instant' });
            return;
        }
        const button = event.target.closest('button');
        if (button?.matches('[data-ov-refresh]')) await refresh(button);
        if (button?.matches('[data-next-recommendation]')) showNext(button.closest('[data-ov-recommendation]'));
        if (button?.dataset.copy) {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                toast('Booking reference copied.');
            } catch { toast('Could not copy the booking reference.'); }
        }
        const row = event.target.closest('[data-row-href]');
        if (row && !event.target.closest('a, button, .admin-popover') && !getSelection()?.toString()) location.assign(row.dataset.rowHref);
    });
    root.addEventListener('admin:popup-open', ({ target, detail }) => {
        const trigger = detail.trigger;
        if (target.id !== 'ov-status-dialog') return;
        const form = query('[data-ov-status-form]', target);
        form.reset();
        form.action = trigger.dataset.bookingUpdate;
        form.dataset.bookingId = trigger.dataset.bookingId;
        form.dataset.originalStatus = trigger.dataset.bookingStatus;
        form.elements.status.value = trigger.dataset.bookingStatus;
        query('#ov-payment-status', form).value = trigger.dataset.paymentStatus;
        const help = query('[data-payment-help]', form);
        help.textContent = trigger.dataset.paymentVerified === '1' ? 'Downpayment verified. ' : '';
        const link = document.createElement('a');
        link.className = 'ov-payment-record';
        link.href = trigger.dataset.paymentUrl;
        link.textContent = 'Open payment record';
        help.append(link);
        all('[data-form-error], [data-field-error]', form).forEach((field) => { field.textContent = ''; });
        updateCancellation(form);
    });
    function updateCancellation(form) {
        const cancel = form.elements.status.value === 'cancelled' && form.dataset.originalStatus !== 'cancelled';
        query('[data-cancel-warning]', form).hidden = !cancel;
        const submit = query('[type="submit"]', form);
        submit.textContent = cancel ? 'Cancel booking' : 'Save changes';
        submit.classList.toggle('ov-danger', cancel);
    }
    root.addEventListener('change', ({ target }) => {
        if (target.id === 'ov-booking-status') updateCancellation(target.form);
        if (target.matches('[data-inspection-date]')) {
            all('[data-inspection-start]', target.form).forEach((field) => { field.value = target.value + field.value.slice(10); });
        }
    });
    root.addEventListener('admin:popup-error', ({ detail }) => toast(detail.message));
    root.addEventListener('admin:popup-saved', ({ target, detail: { result } }) => {
        if (target.matches('[data-ov-status-form]') && result.status) {
            const row = query('[data-ov-booking="' + target.dataset.bookingId + '"]');
            const badge = query('.ov-booking-status .ov-badge', row);
            badge.dataset.status = result.status;
            query('[data-badge-icon]', badge).textContent = badges[result.status] ?? '◷';
            query('[data-badge-label]', badge).textContent = result.status[0].toUpperCase() + result.status.slice(1);
            query('[data-booking-status]', row).dataset.bookingStatus = result.status;
        }
        if (target.matches('[data-recommendation-action]')) {
            const card = target.closest('[data-ov-recommendation]');
            if (result.rows?.length) {
                const list = document.createElement('ul');
                result.rows.forEach(({ label, detail }) => {
                    const item = document.createElement('li');
                    item.textContent = label + ' · ' + detail;
                    list.append(item);
                });
                card.append(list);
                card.querySelectorAll('[data-popup]').forEach((button) => { button.hidden = true; });
            } else {
                card.dataset.completed = 'true';
                card.hidden = true;
                showNext(card);
            }
        }
        toast(result.message ?? 'Changes saved.');
    });
})();
