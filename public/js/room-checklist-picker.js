(() => {
    document.querySelectorAll('[data-condition-key]').forEach(input => {
        input.addEventListener('change', () => {
            if (!input.checked) return;
            input.form.querySelectorAll('[data-condition-key]').forEach(other => {
                if (other !== input && other.dataset.conditionKey === input.dataset.conditionKey) other.checked = false;
            });
        });
    });

    document.querySelectorAll('[data-condition-select-all]').forEach(toggle => {
        const inputs = Array.from(toggle.form.querySelectorAll('[data-condition-key]'));
        const eligible = () => {
            const exceptions = new Set(inputs.filter(input => input.checked && input.value !== 'ok')
                .map(input => input.dataset.conditionKey));
            return inputs.filter(input => input.value === 'ok' && !exceptions.has(input.dataset.conditionKey));
        };
        const sync = () => {
            const choices = eligible();
            const checked = choices.filter(input => input.checked).length;
            toggle.disabled = choices.length === 0;
            toggle.checked = checked > 0 && checked === choices.length;
            toggle.indeterminate = checked > 0 && !toggle.checked;
        };
        toggle.addEventListener('change', () => {
            eligible().forEach(input => { input.checked = toggle.checked; });
            sync();
        });
        inputs.forEach(input => input.addEventListener('change', sync));
        sync();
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
                panel.querySelectorAll('[data-report-row]').forEach((row, index) => { if (index) row.remove(); });
                panel.querySelectorAll('[data-report-item]').forEach(item => item.dispatchEvent(new Event('change')));
                button.setAttribute('aria-pressed', 'true');
            }
        });
    });
    document.querySelectorAll('.ops-missing-quantity-dialog').forEach(dialog => {
        dialog.addEventListener('change', event => {
                const item = event.target;
                if (!item.matches('[data-report-item]')) return;
                const label = item.closest('[data-report-row]').querySelector('.room-report-other');
                const field = label.querySelector('input');
                const isOther = item.value === '__other__';
                label.hidden = field.disabled = !isOther;
                field.required = isOther;
        });
        dialog.querySelectorAll('[data-report-cancel]').forEach(button =>
            button.addEventListener('click', () => dialog.close()));
        const rows = dialog.querySelector('[data-report-rows]');
        if (!rows) return;
        const template = rows.firstElementChild.cloneNode(true);
        const renumber = () => Array.from(rows.children).forEach((row, index) => {
            row.querySelector('.room-report-number').textContent = index + 1;
            row.querySelectorAll('[name]').forEach(field => {
                field.name = field.name.replace(/^items\[\d+\]/, 'items[' + index + ']');
            });
        });
        dialog.querySelector('[data-report-add]').addEventListener('click', () => {
            const row = template.cloneNode(true);
            row.querySelector('[data-report-remove]').hidden = false;
            rows.append(row);
            renumber();
            row.querySelector('[data-report-item]').focus();
        });
        rows.addEventListener('click', event => {
            const button = event.target.closest('[data-report-remove]');
            if (!button) return;
            button.closest('[data-report-row]').remove();
            renumber();
            dialog.querySelector('[data-report-add]').focus();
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
