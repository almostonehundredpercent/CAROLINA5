(() => {
    const section = document.querySelector('[data-carol-room-readiness]');
    const list = section?.querySelector('[data-carol-readiness-list]');
    if (!list) return;

    const alertSelector = '[data-carol-readiness-alert]';
    const arrivals = document.querySelectorAll('#frontdesk-upcoming-arrivals [data-upcoming-readiness]');
    const arrivalsTrigger = document.getElementById('frontdesk-upcoming-arrivals-trigger');
    let renderedMarkup = list.innerHTML.trim();
    let pending = false;

    function renderAlerts(markup) {
        if (markup === renderedMarkup) return true;

        const template = document.createElement('template');
        template.innerHTML = markup;
        const alerts = [...template.content.children];
        if (alerts.some(alert => !alert.matches(alertSelector) || !alert.querySelector('details summary'))) return false;

        const previousAlerts = new Map([...list.querySelectorAll(alertSelector)].map(alert => [alert.dataset.carolReadinessAlert, alert]));
        const focusedControl = document.activeElement;
        const focusedAlert = list.contains(focusedControl) ? focusedControl.closest(alertSelector) : null;
        let nextFocus;

        for (const alert of alerts) {
            const id = alert.dataset.carolReadinessAlert;
            const previous = previousAlerts.get(id);
            const details = alert.querySelector('details');
            details.open = previous?.querySelector('details')?.open ?? false;
            if (previous && previous === focusedAlert) {
                if (focusedControl.matches('[data-carol-readiness-action]')) {
                    nextFocus = alert.querySelector('[data-carol-readiness-action]');
                }
                nextFocus ??= details.querySelector('summary');
            }
        }

        list.replaceChildren(template.content);
        section.hidden = alerts.length === 0;
        renderedMarkup = markup;

        if (focusedAlert) {
            (nextFocus ?? list.querySelector('summary') ?? arrivalsTrigger)?.focus({ preventScroll: true });
        }
        return true;
    }

    function refreshArrivalRisks() {
        const riskIds = new Set([...list.children].map(alert => alert.dataset.carolReadinessAlert));
        for (const status of arrivals) {
            const atRisk = riskIds.has(status.dataset.upcomingReadiness);
            const nextStatus = atRisk ? 'at-risk' : status.dataset.publishedStatus;
            if (status.dataset.status === nextStatus) continue;

            status.dataset.status = nextStatus;
            status.textContent = atRisk ? 'At risk' : status.dataset.publishedLabel;
        }
    }

    async function refresh() {
        if (document.hidden || pending) return;
        pending = true;

        try {
            const response = await fetch(section.dataset.carolRoomReadiness, {
                headers: { Accept: 'text/html' },
                mode: 'same-origin',
                cache: 'no-store',
                signal: AbortSignal.timeout(8000),
            });
            if (response.status === 401 || response.status === 403 || response.redirected) {
                renderAlerts('');
            } else if (response.ok && response.headers.get('X-Carolina-Room-Readiness') === '1') {
                if (renderAlerts((await response.text()).trim())) refreshArrivalRisks();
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
