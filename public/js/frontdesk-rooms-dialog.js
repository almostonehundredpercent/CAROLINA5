(() => {
    const triggers = document.querySelectorAll('[data-frontdesk-rooms-open]');
    const dialog = document.getElementById('frontdesk-rooms-dialog');
    if (!triggers.length || !dialog || typeof dialog.showModal !== 'function') return;

    const title = dialog.querySelector('[data-room-dialog-title]');
    let opener;

    triggers.forEach(trigger => {
        trigger.addEventListener('click', () => {
            const statuses = trigger.dataset.roomStatuses?.split(' ');
            const rows = [...dialog.querySelectorAll('[data-room-status]')];
            let count = 0;
            rows.forEach(row => {
                row.hidden = Boolean(statuses && !statuses.includes(row.dataset.roomStatus));
                if (!row.hidden) count++;
            });

            title.textContent = statuses
                ? `${trigger.querySelector('[data-room-filter-label]').textContent} · ${count}`
                : `All rooms · ${count}`;
            const table = dialog.querySelector('[data-room-filter-table]');
            const empty = dialog.querySelector('[data-room-filter-empty]');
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
