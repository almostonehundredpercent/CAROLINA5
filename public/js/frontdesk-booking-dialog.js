(() => {
    const dialog = document.getElementById('frontdesk-booking-dialog');
    const title = dialog?.querySelector('[data-frontdesk-booking-title]');
    const content = dialog?.querySelector('[data-frontdesk-booking-content]');
    const close = dialog?.querySelector('[data-frontdesk-booking-close]');
    if (!dialog || !title || !content || !close || typeof dialog.showModal !== 'function') return;

    let trigger;
    let requestController;

    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-frontdesk-booking-details]');
        if (!button || dialog.open) return;

        trigger = button;
        title.textContent = `Booking ${button.dataset.bookingReference}`;
        content.textContent = 'Loading booking details…';
        content.setAttribute('aria-busy', 'true');
        dialog.showModal();

        requestController = new AbortController();
        try {
            const response = await fetch(button.dataset.frontdeskBookingDetails, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                signal: requestController.signal,
            });
            if (!response.ok) throw new Error('Booking details could not be loaded.');

            const documentResponse = new DOMParser().parseFromString(await response.text(), 'text/html');
            const detailGrid = documentResponse.querySelector('.detail-grid');
            if (!detailGrid) throw new Error('Booking details are unavailable.');

            content.replaceChildren(document.importNode(detailGrid, true));
            content.removeAttribute('aria-busy');

            const targetId = button.dataset.bookingDetailsTarget;
            if (targetId) content.querySelector(`#${CSS.escape(targetId)}`)?.scrollIntoView({ block: 'start' });
        } catch (error) {
            if (error.name === 'AbortError') return;
            content.removeAttribute('aria-busy');
            content.textContent = error.message || 'Booking details could not be loaded. Try again.';
        }
    });

    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        requestController?.abort();
        requestController = undefined;
        trigger?.focus({ preventScroll: true });
    });
})();
