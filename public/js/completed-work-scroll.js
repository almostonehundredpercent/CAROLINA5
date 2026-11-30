document.querySelectorAll('[data-completed-work-scroll]').forEach(region => {
    const table = region.querySelector('table');
    const visibleRows = Number(region.dataset.completedWorkScroll);
    const lastVisibleRow = table?.tBodies[0]?.rows[visibleRows - 1];
    if (!lastVisibleRow) return;

    const resize = () => {
        if (!table.getClientRects().length) return;
        const height = Math.floor(lastVisibleRow.getBoundingClientRect().bottom - table.getBoundingClientRect().top);
        region.style.setProperty('--completed-work-height', height + 'px');
    };

    const observer = new ResizeObserver(resize);
    observer.observe(table);
    observer.observe(lastVisibleRow);
    resize();
});
