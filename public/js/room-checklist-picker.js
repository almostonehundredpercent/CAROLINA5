(() => {
    const tiles = Array.from(document.querySelectorAll('[data-checklist-room]'));
    const cards = Array.from(document.querySelectorAll('[data-checklist-card]'));

    for (const tile of tiles) {
        tile.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const selected = cards.find((card) => card.dataset.checklistCard === tile.dataset.checklistRoom);
            if (!selected) return;

            event.preventDefault();
            history.replaceState(history.state, '', tile.href);
            cards.forEach((card) => { card.hidden = card !== selected; });
            tiles.forEach((link) => {
                if (link === tile) link.setAttribute('aria-current', 'true');
                else link.removeAttribute('aria-current');
            });
            document.getElementById('room-inspection')?.scrollIntoView({ block: 'nearest' });
        });
    }
})();
