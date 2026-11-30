(() => {
    const trigger = document.querySelector('[data-frontdesk-rooms-open]');
    const dialog = document.getElementById('frontdesk-rooms-dialog');
    if (!trigger || !dialog || typeof dialog.showModal !== 'function') return;

    trigger.addEventListener('click', () => dialog.showModal());
    dialog.querySelector('[data-frontdesk-rooms-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => trigger.focus({ preventScroll: true }));
})();
