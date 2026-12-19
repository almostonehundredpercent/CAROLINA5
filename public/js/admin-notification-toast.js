(() => {
    const toast = document.querySelector('[data-admin-notice]');
    if (!toast) return;

    const link = toast.querySelector('a');
    const inbox = link.href;
    const message = toast.querySelector('[data-admin-notice-message]');
    const count = toast.querySelector('[data-admin-notice-count]');
    const detail = toast.querySelector('[data-admin-notice-detail]');
    const badge = document.querySelector('[data-admin-notification-count]');
    const latestAtLoad = Number(toast.dataset.after);
    const key = 'carolina:notifications:' + toast.dataset.user;
    let cursor = latestAtLoad;
    function restoreCursor() {
        try {
            const saved = sessionStorage.getItem(key);
            if (saved !== null && /^\d+$/.test(saved)) cursor = Number(saved);
            else sessionStorage.setItem(key, String(cursor));
        } catch { /* Continue polling in memory when storage is unavailable. */ }
    }
    restoreCursor();
    let busy = false;

    toast.querySelector('[data-admin-notice-dismiss]').addEventListener('click', () => {
        toast.hidden = true;
    });

    async function check() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const url = new URL(toast.dataset.recentUrl, location.href);
            url.searchParams.set('after', String(cursor));
            const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok || document.hidden) return;
            const { events, unread } = await response.json();
            const bell = document.querySelector('[data-staff-unread]');
            if (bell) {
                bell.hidden = !unread;
                bell.textContent = unread > 9 ? '9+' : String(unread);
            }
            if (badge) {
                badge.hidden = !unread;
                badge.textContent = unread >= 100 ? '99+' : String(unread);
                badge.setAttribute('aria-label', unread >= 100 ? '100 or more unread' : `${unread} unread`);
            }
            if (!events.length) return;
            const latest = events[events.length - 1];
            toast.hidden = false;
            count.textContent = events.length === 1 ? 'New notification' : `${events.length} new notifications · Latest`;
            message.textContent = latest.title;
            link.href = latest.url || inbox;
            link.textContent = latest.url ? 'Open update →' : 'Open notifications →';
            detail.textContent = [latest.room, latest.reference && `Booking ${latest.reference}`, latest.time].filter(Boolean).join(' · ');
            cursor = latest.id;
            try { sessionStorage.setItem(key, String(cursor)); } catch { /* Memory only. */ }
        } catch {
            // Retry on the next check; the inbox remains available.
        } finally {
            busy = false;
        }
    }

    if (cursor < latestAtLoad) check();
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            restoreCursor();
            check();
        }
    });
    setInterval(check, 15000);
    document.addEventListener('visibilitychange', check);
})();
