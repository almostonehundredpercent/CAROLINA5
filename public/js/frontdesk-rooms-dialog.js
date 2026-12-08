(() => {
    const triggers = document.querySelectorAll('[data-frontdesk-rooms-open]');
    const dialog = document.getElementById('frontdesk-rooms-dialog');
    if (!triggers.length || !dialog || typeof dialog.showModal !== 'function') return;

    const title = dialog.querySelector('[data-room-dialog-title]');
    const defaultTitle = title.textContent;
    const rows = [...dialog.querySelectorAll('[data-room-status]')];
    const table = dialog.querySelector('[data-room-filter-table]');
    const empty = dialog.querySelector('[data-room-filter-empty]');
    let opener;

    triggers.forEach(trigger => {
        trigger.addEventListener('click', () => {
            const statuses = trigger.dataset.roomStatuses?.split(' ');
            let count = 0;
            rows.forEach(row => {
                row.hidden = Boolean(statuses && !statuses.includes(row.dataset.roomStatus));
                if (!row.hidden) count++;
            });

            title.textContent = statuses
                ? `${trigger.querySelector('[data-room-filter-label]').textContent} · ${count}`
                : defaultTitle;
            if (table) table.hidden = count === 0;
            if (empty) empty.hidden = count !== 0;
            opener = trigger;
            dialog.showModal();
        });
    });

    dialog.querySelector('[data-frontdesk-rooms-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => opener?.focus({ preventScroll: true }));
})();
