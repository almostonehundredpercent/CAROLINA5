(() => {
    const section = document.querySelector('[data-carol-room-readiness]');
    const list = section?.querySelector('[data-carol-readiness-list]');
    const nextActions = document.querySelector('[data-carol-next-actions]');
    const guestIssues = document.getElementById('frontdesk-guest-issues-dialog');
    if (!list) return;

    const alertSelector = '[data-carol-readiness-alert]';
    const arrivals = document.querySelectorAll('#frontdesk-upcoming-arrivals [data-upcoming-readiness]');
    const arrivalsTrigger = document.getElementById('frontdesk-upcoming-arrivals-trigger');
    let renderedMarkup = list.innerHTML.trim();
    let renderedNextActions = nextActions?.innerHTML.trim();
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

    function renderNextActions(markup) {
        if (!nextActions || markup === renderedNextActions || guestIssues?.open) return;

        const focused = document.activeElement?.closest('[data-carol-next-action]');
        const focusedKey = nextActions.contains(focused) ? focused.dataset.carolNextAction : null;

        nextActions.innerHTML = markup;
        renderedNextActions = markup;

        if (focusedKey) {
            const item = [...nextActions.querySelectorAll('[data-carol-next-action]')]
                .find(action => action.dataset.carolNextAction === focusedKey);
            (item?.querySelector('.carol-next-link') ?? document.getElementById('carol-next-actions-heading'))
                ?.focus({ preventScroll: true });
        }
    }

    async function refresh() {
        if (document.hidden || pending) return;
        pending = true;

        try {
            const response = await fetch(section.dataset.carolRoomReadiness, {
                headers: { Accept: 'application/json' },
                mode: 'same-origin',
                cache: 'no-store',
                signal: AbortSignal.timeout(8000),
            });
            if (response.status === 401 || response.status === 403 || response.redirected) {
                renderAlerts('');
                nextActions?.replaceChildren();
                renderedNextActions = '';
                refreshArrivalRisks();
            } else if (response.ok && response.headers.get('X-Carolina-Room-Readiness') === '1') {
                const data = await response.json();
                if (typeof data.readiness_html === 'string' && renderAlerts(data.readiness_html.trim())) refreshArrivalRisks();
                if (typeof data.next_actions_html === 'string') renderNextActions(data.next_actions_html.trim());
            }
        } catch {
            // Keep the last successful response while Today retries.
        } finally {
            pending = false;
        }
    }

    setInterval(refresh, 30000);
    document.addEventListener('visibilitychange', refresh);
    guestIssues?.addEventListener('close', refresh);
    window.addEventListener('pageshow', event => {
        if (event.persisted) refresh();
    });
})();
