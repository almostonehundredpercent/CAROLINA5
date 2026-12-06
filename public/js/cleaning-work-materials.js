(() => {
    const picker = document.querySelector('[data-cleaning-setup]');
    if (!picker) return;
    const form = picker.closest('form');
    const dialog = picker.querySelector('dialog');
    const inputs = [...dialog.querySelectorAll('input[type="number"]')];
    form.id ||= 'cleaning-work-order-form';
    inputs.forEach(input => input.setAttribute('form', form.id));
    // Match Today's dialog placement: outside the Work Queue form and its
    // broad .ops-page control styles. Explicit form owners retain submission.
    document.body.append(dialog);
    let saved = inputs.map(input => input.value);
    const update = () => {
        picker.hidden = form.querySelector('[name="kind"]:checked')?.value !== 'cleaning';
        const count = saved.filter(value => Number(value) > 0).length;
        picker.querySelector('[data-cleaning-setup-summary]').textContent = count ? count + ' selected' : '';
    };
    picker.querySelector('[data-cleaning-setup-open]').onclick = () => {
        const room = form.querySelector('[name="room_id"]:checked');
        dialog.querySelector('[data-cleaning-room-label]').textContent = room?.closest('label')?.querySelector('.ops-room-bottom')?.textContent.trim() || '';
        dialog.querySelectorAll('[data-cleaning-tool]').forEach(row => {
            const current = Number(JSON.parse(row.dataset.cleaningTool)[room?.value] ?? 0);
            row.querySelector('[data-tool-loan-status]').textContent = current ? current + ' in use' : 'Not in use';
            row.classList.toggle('is-tool-in-use', current > 0);
        });
        dialog.dispatchEvent(new Event('cleaning:refresh'));
        dialog.showModal();
    };
    dialog.querySelectorAll('[data-cleaning-setup-close]').forEach(button => {
        button.onclick = () => dialog.close();
    });
    dialog.querySelector('[data-cleaning-setup-apply]').onclick = () => {
        if (inputs.some(input => !input.reportValidity())) return;
        saved = inputs.map(input => input.value || '0');
        update();
        dialog.close();
    };
    dialog.addEventListener('close', () => inputs.forEach((input, i) => { input.value = saved[i]; }));
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('input')) event.preventDefault();
    });
    form.addEventListener('change', event => { if (event.target.name === 'kind') update(); });
    update();
})();
