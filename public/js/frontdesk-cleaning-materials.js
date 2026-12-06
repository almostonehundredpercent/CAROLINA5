(() => {
    const dialog = document.getElementById('cleaning-materials-dialog');
    if (!dialog) return;
    const form = dialog.querySelector('[data-cleaning-materials-form]');
    const tools = dialog.querySelector('[data-cleaning-tools-form]');
    const updateTools = () => {
        tools.querySelector('[type="submit"]').disabled = !tools.querySelector('input[type="checkbox"]:checked:not(:disabled)');
    };
    const rows = [...dialog.querySelectorAll('[data-cleaning-item]')];
    const update = () => {
        const totals = new Map();
        let count = 0;
        for (const row of rows) {
            const input = row.querySelector('input[type="number"]');
            const selected = !input.disabled && input.valueAsNumber > 0;
            row.querySelector('[data-cleaning-select]').checked = selected;
            row.querySelector('[data-cleaning-step="-1"]').disabled = !selected;
            row.querySelector('[data-cleaning-step="1"]').disabled = input.disabled || input.valueAsNumber >= Number(input.max);
            if (!selected) continue;
            count++;
            if (input.validity.valid) {
                totals.set(row.dataset.unit, (totals.get(row.dataset.unit) || 0) + input.valueAsNumber);
            }
        }
        dialog.querySelector('[data-cleaning-count]').textContent = count
            ? count + (count === 1 ? ' material selected' : ' materials selected') : 'No materials selected';
        dialog.querySelector('[data-cleaning-summary]').textContent = totals.size
            ? [...totals].map(([unit, amount]) => amount.toLocaleString() + ' ' + unit).join(' + ') : '—';
        form.querySelector('[type="submit"]').disabled = count === 0 || !form.checkValidity();
    };
    document.querySelectorAll('[data-cleaning-usage-url]').forEach(button => {
        button.addEventListener('click', () => {
            dialog.querySelector('[data-cleaning-room-label]').textContent = button.dataset.cleaningRoom;
            if (tools) {
                tools.reset();
                tools.action = button.dataset.cleaningToolsUrl;
            }
            dialog.querySelectorAll('[data-cleaning-tool]').forEach(row => {
                const onLoan = row.dataset.cleaningTool.split(',').includes(button.dataset.cleaningRoomId);
                const checkbox = row.querySelector('input[type="checkbox"]');
                checkbox.checked = onLoan;
                checkbox.disabled = onLoan || Number(checkbox.dataset.toolStock) <= 0 || button.dataset.cleaningActive !== 'yes';
                row.querySelector('[data-tool-loan-status]').textContent = onLoan ? 'On loan to this room' : 'Not on loan to this room';
                row.classList.toggle('is-on-loan', onLoan);
            });
            if (tools) updateTools();
            if (form) {
                form.reset();
                form.action = button.dataset.cleaningUsageUrl;
                update();
            }
            dialog.showModal();
        });
    });
    tools?.addEventListener('change', updateTools);
    form?.addEventListener('input', event => {
        if (event.target.matches('[data-cleaning-select]')) return;
        update();
    });
    form?.addEventListener('change', event => {
        if (event.target.matches('[data-cleaning-select]')) {
            event.target.closest('[data-cleaning-item]').querySelector('input[type="number"]').value = event.target.checked ? '1' : '0';
        }
        update();
    });
    form?.addEventListener('submit', () => {
        rows.forEach(row => {
            const input = row.querySelector('input[type="number"]');
            if (!input.value) input.value = '0';
        });
    });
    form?.addEventListener('click', event => {
        const button = event.target.closest('[data-cleaning-step]');
        if (!button) return;
        const input = button.closest('[data-cleaning-item]').querySelector('input[type="number"]');
        if (Number(button.dataset.cleaningStep) > 0) input.stepUp();
        else input.stepDown();
        update();
    });
    dialog.querySelector('[data-cleaning-cancel]')?.addEventListener('click', () => dialog.close());
})();
