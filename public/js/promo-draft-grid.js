const draftGrid = document.querySelector('.promo-draft-grid');
if (draftGrid && 'ResizeObserver' in window) {
    const scroller = draftGrid.parentElement;
    const cards = [...draftGrid.querySelectorAll(':scope > .promo-draft-card')];
    const fitRows = () => {
        const columns = Number(getComputedStyle(draftGrid).getPropertyValue('--draft-columns'));
        const firstHidden = cards[columns * 4];
        if (!firstHidden) return scroller.style.setProperty('--draft-grid-height', 'none');
        const lastVisible = cards[columns * 4 - 1];
        const height = Math.ceil(lastVisible.getBoundingClientRect().bottom - draftGrid.getBoundingClientRect().top);
        if (height > 0) scroller.style.setProperty('--draft-grid-height', height + 'px');
    };
    const observer = new ResizeObserver(fitRows);
    observer.observe(draftGrid);
    cards.slice(0, 16).forEach(card => observer.observe(card));
    fitRows();
}
