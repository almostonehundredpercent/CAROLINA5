(() => {
    const dialog = document.getElementById('cleaning-materials-dialog');
    if (!dialog) return;
    const form = dialog.querySelector('[data-cleaning-materials-form]');
    const rows = [...dialog.querySelectorAll('[data-cleaning-item]')];
    const update = () => {
        const totals = new Map();
        let count = 0;
        for (const row of rows) {
            const input = row.querySelector('input[type="number"]');
            input.disabled = !row.querySelector('[data-cleaning-select]').checked;
            if (input.disabled) input.value = '0';
            else if (input.value === '0') input.value = '1';
            row.querySelector('[data-cleaning-step="-1"]').disabled = input.disabled || input.valueAsNumber <= 1;
            row.querySelector('[data-cleaning-step="1"]').disabled = input.disabled || input.valueAsNumber >= Number(input.max);
            if (input.disabled) continue;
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
            if (form) {
                form.reset();
                form.action = button.dataset.cleaningUsageUrl;
                update();
            }
            dialog.showModal();
        });
    });
    form?.addEventListener('input', update);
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
