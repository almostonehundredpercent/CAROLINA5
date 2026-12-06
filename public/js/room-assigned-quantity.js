document.querySelectorAll('[data-assigned-row]').forEach(row => {
    const input = row.querySelector('.room-item-amount');
    if (!input) return;
    const save = row.querySelector('.room-item-save');
    const feedback = row.querySelector('.room-item-feedback');
    const buttons = [...row.querySelectorAll('[data-assigned-step]')];
    let saved = input.value;
    let busy = false;
    const update = () => {
        input.readOnly = busy;
        save.hidden = input.value === saved && !busy;
        save.disabled = busy || !input.validity.valid;
        buttons[0].disabled = busy || Number(input.value) <= Number(input.min);
        buttons[1].disabled = busy || Number(input.value) >= Number(input.max);
    };
    buttons.forEach(button => button.addEventListener('click', () => {
        if (!input.value) input.value = saved;
        if (button.dataset.assignedStep === '1') input.stepUp();
        else input.stepDown();
        input.dispatchEvent(new Event('input'));
    }));
    input.addEventListener('input', () => { feedback.textContent = ''; update(); });
    input.form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || input.value === saved || !input.reportValidity()) return;
        const data = new FormData(input.form);
        data.set('previous_quantity', saved);
        busy = true;
        feedback.textContent = 'Saving…';
        update();
        try {
            const response = await fetch(input.form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw new Error(result.errors?.target_quantity?.[0] || result.errors?.amount?.[0] || 'Could not save. Try again.');
            saved = String(result.quantity);
            feedback.textContent = 'Saved';
        } catch (error) {
            feedback.textContent = error instanceof SyntaxError ? 'Could not save. Try again.' : error.message;
        } finally {
            input.value = saved;
            busy = false;
            update();
            input.focus({ preventScroll: true });
        }
    });
    update();
});
