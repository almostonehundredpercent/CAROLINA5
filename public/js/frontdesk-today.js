(() => {
    const dialog = document.getElementById('frontdesk-request-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    let opener;
    document.querySelectorAll('[data-frontdesk-request-dialog-open]').forEach(button => {
        button.addEventListener('click', () => {
            opener = button;
            dialog.showModal();
        });
    });
    dialog.querySelector('[data-frontdesk-request-dialog-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => opener?.focus({ preventScroll: true }));
})();
