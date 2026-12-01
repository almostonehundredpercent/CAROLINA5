(() => {
    document.querySelectorAll('[data-condition-key]').forEach(input => {
        input.addEventListener('change', () => {
            if (!input.checked) return;
            input.form.querySelectorAll('[data-condition-key]').forEach(other => {
                if (other !== input && other.dataset.conditionKey === input.dataset.conditionKey) other.checked = false;
            });
        });
    });

    document.querySelectorAll('[data-room-missing-choice]').forEach(button => {
        button.addEventListener('click', () => {
            const show = button.dataset.roomMissingChoice === 'yes';
            const panel = document.getElementById(button.getAttribute('aria-controls'));
            const form = button.form;
            panel.hidden = !show;
            if (!show) panel.querySelectorAll('input').forEach(input => { input.checked = false; });
            form.querySelector('[data-room-missing-choice="yes"]').setAttribute('aria-expanded', String(show));
            form.querySelector('[data-room-missing-choice="no"]').setAttribute('aria-pressed', String(!show));
        });
    });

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
