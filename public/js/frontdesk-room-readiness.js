(() => {
    const container = document.querySelector('[data-carol-room-readiness]');
    if (!container) return;

    const alertSelector = '[data-carol-readiness-alert]';
    let renderedMarkup = container.innerHTML.trim();
    let pending = false;

    function renderAlerts(markup) {
        if (markup === renderedMarkup) return;

        const template = document.createElement('template');
        template.innerHTML = markup;
        const alerts = [...template.content.children];
        if (alerts.some(alert => !alert.matches(alertSelector))) return;

        const previousAlerts = [...container.querySelectorAll(alertSelector)];
        const openAlerts = new Set(previousAlerts
            .filter(alert => alert.querySelector('details').open)
            .map(alert => alert.dataset.carolReadinessAlert));
        const focusedAlert = document.activeElement?.closest(alertSelector);
        let nextFocus;

        for (const alert of alerts) {
            const id = alert.dataset.carolReadinessAlert;
            const details = alert.querySelector('details');
            details.open = openAlerts.has(id);
            if (id === focusedAlert?.dataset.carolReadinessAlert) {
                nextFocus = details.querySelector('summary');
            }
        }

        container.replaceChildren(template.content);
        container.hidden = alerts.length === 0;
        renderedMarkup = markup;
        if (focusedAlert && previousAlerts.includes(focusedAlert)) {
            const fallback = container.querySelector('summary') ?? document.querySelector('[data-frontdesk-heading]');
            (nextFocus ?? fallback)?.focus({ preventScroll: true });
        }
    }

    async function refresh() {
        if (document.hidden || pending) return;
        pending = true;

        try {
            const response = await fetch(container.dataset.carolRoomReadiness, {
                headers: { Accept: 'text/html' },
                mode: 'same-origin',
                cache: 'no-store',
                signal: AbortSignal.timeout(8000),
            });
            if (response.status === 401 || response.status === 403 || response.redirected) {
                renderAlerts('');
            } else if (response.ok && response.headers.get('X-Carolina-Room-Readiness') === '1') {
                renderAlerts((await response.text()).trim());
            }
        } catch {
            // Keep the last successful response while Today retries.
        } finally {
            pending = false;
        }
    }

    setInterval(refresh, 30000);
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('pageshow', event => {
        if (event.persisted) refresh();
    });
})();
