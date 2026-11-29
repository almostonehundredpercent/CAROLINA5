(() => {
    const card = document.querySelector('[data-today-payments]');
    const total = card?.querySelector('[data-today-payments-total]');
    if (!total) return;
    let pending = false;
    async function refresh() {
        if (document.hidden || pending) return;
        pending = true;
        try {
            const response = await fetch(card.dataset.todayPayments, { headers: { Accept: 'application/json' }, cache: 'no-store', signal: AbortSignal.timeout(8000) });
            if (!response.ok || response.redirected) return;
            const data = await response.json();
            if (typeof data.total === 'string' && total.textContent !== data.total) total.textContent = data.total;
        } catch {
            // Keep the last confirmed total on a transient network error.
        } finally {
            pending = false;
        }
    }
    setInterval(refresh, 10000);
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('pageshow', refresh);
})();
