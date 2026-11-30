document.querySelectorAll('[data-completed-work-scroll]').forEach(region => {
    const table = region.querySelector('table');
    const fifthRow = table?.tBodies[0]?.rows[4];
    if (!fifthRow) return;

    const resize = () => {
        if (!table.getClientRects().length) return;
        const height = Math.ceil(fifthRow.getBoundingClientRect().bottom - table.getBoundingClientRect().top);
        region.style.setProperty('--completed-work-height', height + 'px');
    };

    const observer = new ResizeObserver(resize);
    observer.observe(table);
    observer.observe(fifthRow);
    resize();
});
