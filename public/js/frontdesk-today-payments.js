(() => {
    const card = document.querySelector('[data-today-payments]');
    const total = card?.querySelector('[data-today-payments-total]');
    if (!total) return;
    const dialog = document.getElementById('frontdesk-payments-dialog');
    const content = dialog?.querySelector('[data-frontdesk-payments-content]');
    const close = dialog?.querySelector('[data-frontdesk-payments-close]');
    let pending = false;
    let needsDetails = false;

    function cell(tag, value) {
        const element = document.createElement(tag);
        element.textContent = value;
        return element;
    }

    function renderBreakdown(data) {
        if (typeof data.total === 'string' && total.textContent !== data.total) total.textContent = data.total;
        const comparison = card.querySelector('[data-today-payment-comparison]');
        if (comparison && data.comparison) {
            comparison.textContent = data.comparison;
            comparison.dataset.direction = data.percentage > 0 ? 'up' : (data.percentage < 0 ? 'down' : 'neutral');
        }
        const chart = card.querySelector('[data-today-payment-chart]');
        if (chart && Array.isArray(data.hourly) && data.hourly.length) {
            const yesterday = (data.yesterday_hourly ?? []).map(Number).filter(Number.isFinite);
            const max = Math.max(1, ...data.hourly, ...yesterday);
            const points = data.hourly.map((v, i) => `${4 + i * 152 / Math.max(1, data.hourly.length - 1)},${64 - v / max * 56}`).join(' ');
            chart.innerHTML = `<title>Hourly collections today: ${data.hourly.map(v => Number(v).toFixed(2)).join(', ')} pesos</title><defs><linearGradient id="today-payment-fill" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#319b74" stop-opacity=".38"/><stop offset="1" stop-color="#319b74" stop-opacity=".02"/></linearGradient></defs>${[16,32,48,64].map(y => `<line x1="0" x2="160" y1="${y}" y2="${y}" stroke="#7caa94" stroke-width=".3" stroke-dasharray="2 2" opacity=".45"/>`).join('')}<polygon points="0,70 ${points} 160,70" fill="url(#today-payment-fill)"/><polyline points="${points}" fill="none" stroke="#23845f" stroke-width="1.4" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>`;
            if (yesterday.length) {
                const line = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
                line.setAttribute('points', yesterday.map((v, i) => `${4 + i * 152 / Math.max(1, data.hourly.length - 1)},${64 - v / max * 56}`).join(' '));
                line.setAttribute('fill', 'none');
                line.setAttribute('stroke', '#d34b45');
                line.setAttribute('stroke-width', '2');
                line.setAttribute('stroke-dasharray', '5 3');
                line.setAttribute('vector-effect', 'non-scaling-stroke');
                chart.append(line);
                chart.setAttribute('aria-label', 'Hourly payments: today (green) and yesterday through the same time (red dashed)');
            }
        }
        if (!content || !Array.isArray(data.payments)) return;

        content.replaceChildren();
        const summary = document.createElement('div');
        summary.className = 'dashboard-detail-metrics';
        for (const [label, value] of [['Transactions', String(data.payments.length)], ['Gross collected', data.total]]) {
            const metric = document.createElement('div');
            metric.append(cell('small', label), cell('strong', value));
            summary.append(metric);
        }
        content.append(summary);

        const section = document.createElement('section');
        section.className = 'dashboard-detail-section';
        section.append(cell('h3', 'Payment entries'));
        if (data.payments.length === 0) {
            const empty = cell('p', 'No payments have been confirmed today.');
            empty.className = 'dashboard-detail-empty';
            section.append(empty);
            content.append(section);
            return;
        }

        const wrap = document.createElement('div');
        wrap.className = 'dashboard-detail-table-wrap';
        wrap.setAttribute('role', 'region');
        wrap.setAttribute('aria-label', 'Payments collected today');
        wrap.tabIndex = 0;
        const table = document.createElement('table');
        table.className = 'dashboard-detail-table';
        const head = document.createElement('thead');
        const headingRow = document.createElement('tr');
        for (const label of ['Time', 'Guest / reference', 'Room', 'Method', 'Amount']) headingRow.append(cell('th', label));
        head.append(headingRow);
        const body = document.createElement('tbody');
        for (const payment of data.payments) {
            const row = document.createElement('tr');
            row.append(cell('td', payment.time));
            const guestCell = document.createElement('td');
            guestCell.append(cell('strong', payment.guest), cell('small', payment.reference));
            row.append(guestCell, cell('td', payment.room), cell('td', payment.method), cell('td', `₱${payment.amount}`));
            body.append(row);
        }
        table.append(head, body);
        wrap.append(table);
        section.append(wrap);
        content.append(section);
    }

    async function refresh(force = false) {
        if (!force && document.hidden) return;
        if (pending) {
            if (force) needsDetails = true;
            return;
        }
        pending = true;
        try {
            const url = new URL(card.dataset.todayPayments, window.location.href);
            if (!dialog?.open) url.searchParams.set('summary_only', '1');
            const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store', signal: AbortSignal.timeout(8000) });
            if (!response.ok || response.redirected) throw new Error('Payment details could not be loaded.');
            const data = await response.json();
            renderBreakdown(data);
        } catch {
            if (content && dialog?.open) content.textContent = 'Payment details could not be loaded. Try again.';
        } finally {
            pending = false;
            if (needsDetails) {
                needsDetails = false;
                if (dialog?.open) refresh(true);
            }
        }
    }

    card.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !dialog) return;
        event.preventDefault();
        dialog.showModal();
        if (content) content.textContent = 'Loading payment breakdown…';
        refresh(true);
    });
    close?.addEventListener('click', () => dialog.close());
    dialog?.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog?.addEventListener('close', () => card.focus({ preventScroll: true }));
    setInterval(refresh, 10000);
    document.addEventListener('visibilitychange', () => refresh());
    window.addEventListener('pageshow', () => refresh());
})();
