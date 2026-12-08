(() => {
    const toast = document.querySelector('[data-admin-notice]');
    if (!toast) return;

    const message = toast.querySelector('[data-admin-notice-message]');
    const badge = document.querySelector('[data-admin-notification-count]');
    let cursor = Number(toast.dataset.after);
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
            if (badge) {
                badge.hidden = !unread;
                badge.textContent = unread >= 100 ? '99+' : String(unread);
                badge.setAttribute('aria-label', unread >= 100 ? '100 or more unread' : `${unread} unread`);
            }
            if (!events.length) return;
            cursor = events[events.length - 1].id;
            toast.hidden = false;
            message.textContent = events.length === 1 ? events[0].title : `${events.length} new notifications · ${events[events.length - 1].title}`;
        } catch {
            // Retry on the next check; the inbox remains available.
        } finally {
            busy = false;
        }
    }

    setInterval(check, 15000);
    document.addEventListener('visibilitychange', check);
})();
