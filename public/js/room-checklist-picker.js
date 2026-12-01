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
            if (show) {
                button.form.querySelector('[data-room-missing-choice="no"]').setAttribute('aria-pressed', 'false');
                panel.showModal();
            } else {
                panel.querySelector('form').reset();
                panel.querySelectorAll('[data-report-item]').forEach(item => item.dispatchEvent(new Event('change')));
                panel.querySelector('[data-report-count]')?.dispatchEvent(new Event('change'));
                button.setAttribute('aria-pressed', 'true');
            }
        });
    });
    document.querySelectorAll('.ops-missing-quantity-dialog').forEach(dialog => {
        dialog.querySelectorAll('[data-report-item]').forEach(item => {
            item.addEventListener('change', () => {
                const label = item.closest('[data-report-row]').querySelector('.room-report-other');
                const field = label.querySelector('input');
                const isOther = item.value === '__other__';
                label.hidden = field.disabled = !isOther;
                field.required = isOther;
            });
        });
        dialog.querySelectorAll('[data-report-cancel]').forEach(button =>
            button.addEventListener('click', () => dialog.close()));
        dialog.querySelector('[data-report-count]')?.addEventListener('change', event => {
            dialog.querySelectorAll('[data-report-row]').forEach((row, index) => {
                row.hidden = row.disabled = index >= Number(event.target.value);
            });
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
