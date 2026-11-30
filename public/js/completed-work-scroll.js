document.querySelectorAll('[data-completed-work-scroll]').forEach(region => {
    const table = region.querySelector('table');
    const fourthRow = table?.tBodies[0]?.rows[3];
    if (!fourthRow) return;

    const resize = () => {
        if (!table.getClientRects().length) return;
        const height = Math.ceil(fourthRow.getBoundingClientRect().bottom - table.getBoundingClientRect().top);
        region.style.setProperty('--completed-work-height', height + 'px');
    };

    const observer = new ResizeObserver(resize);
    observer.observe(table);
    observer.observe(fourthRow);
    resize();
});
