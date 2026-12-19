(() => {
    const dialog = document.querySelector('.cleaning-materials-dialog');
    if (!dialog) return;
    const form = dialog.querySelector('[data-cleaning-materials-form]');
    const planning = dialog.hasAttribute('data-cleaning-planner');
    const tools = form;
    const updateTools = () => {
        let selected = false;
        tools.querySelectorAll('[data-cleaning-tool]').forEach(row => {
            const input = row.querySelector('input[type="number"]');
            const added = !input.disabled && input.valueAsNumber > Number(input.min);
            if (!planning) {
            row.querySelector('input[name="tool_ids[]"]').disabled = !added;
            const target = row.querySelector('[data-tool-target]');
            target.disabled = !added;
            target.value = added ? Number(row.dataset.currentLoan) + input.valueAsNumber : '';
            }
            row.querySelector('[data-tool-step="-1"]').disabled = !added;
            row.querySelector('[data-tool-step="1"]').disabled = input.disabled || input.valueAsNumber >= Number(input.max);
            selected ||= added;
        });
        return selected;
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
        const countOutput = dialog.querySelector('[data-cleaning-count]');
        const summary = dialog.querySelector('[data-cleaning-summary]');
        if (countOutput && summary) {
        countOutput.textContent = count
            ? count + (count === 1 ? ' material selected' : ' materials selected') : 'No materials selected';
        summary.textContent = totals.size
            ? [...totals].map(([unit, amount]) => amount.toLocaleString() + ' ' + unit).join(' + ') : '—';
        }
        const hasTools = updateTools();
        const save = planning ? form.querySelector('[data-cleaning-setup-apply]') : form.querySelector('[type="submit"]');
        const valid = [...form.querySelectorAll('input')].every(input => input.disabled || input.validity.valid);
        save.disabled = (!hasTools && count === 0) || !valid;
    };
    document.querySelectorAll('[data-cleaning-usage-url]').forEach(button => {
        button.addEventListener('click', () => {
            dialog.querySelector('[data-cleaning-room-label]').textContent = button.dataset.cleaningRoom;
            form.reset();
            form.action = button.dataset.cleaningUsageUrl;
            dialog.querySelectorAll('[data-cleaning-tool]').forEach(row => {
                const current = Number(JSON.parse(row.dataset.cleaningTool)[button.dataset.cleaningRoomId] ?? 0);
                const stock = Number(row.dataset.toolStock);
                const input = row.querySelector('input[type="number"]');
                row.dataset.currentLoan = current;
                row.querySelectorAll('[data-loan-room]').forEach(link => {
                    link.hidden = link.dataset.loanRoom !== button.dataset.cleaningRoomId || button.dataset.cleaningActive !== 'yes';
                });
                input.min = 0;
                input.max = Math.max(0, Math.min(1000000 - current, stock));
                input.value = 0;
                input.disabled = Number(input.max) <= 0 || button.dataset.cleaningActive !== 'yes';
                row.querySelector('[data-tool-loan-status]').textContent = current ? current + ' in use' : 'Not in use';
                row.classList.toggle('is-tool-in-use', current > 0);
            });
            update();
            dialog.showModal();
        });
    });
    tools?.addEventListener('click', event => {
        const button = event.target.closest('[data-tool-step]');
        if (!button) return;
        const input = button.closest('[data-cleaning-tool]').querySelector('input[type="number"]');
        if (Number(button.dataset.toolStep) > 0) input.stepUp();
        else input.stepDown();
        update();
    });
    tools?.addEventListener('submit', () => {
        tools.querySelectorAll('[data-cleaning-tool] input[type="number"]').forEach(input => {
            if (!input.value) input.value = input.min;
        });
    });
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
    dialog.addEventListener('cleaning:refresh', update);
    dialog.querySelector('[data-cleaning-cancel]')?.addEventListener('click', () => dialog.close());
})();
