(() => {
    const picker = document.querySelector('[data-cleaning-setup]');
    if (!picker) return;
    const form = picker.closest('form');
    const dialog = picker.querySelector('dialog');
    const inputs = [...dialog.querySelectorAll('input[type="number"]')];
    let saved = inputs.map(input => input.value);
    const update = () => {
        picker.hidden = form.querySelector('[name="kind"]:checked')?.value !== 'cleaning';
        const count = saved.filter(value => Number(value) > 0).length;
        picker.querySelector('[data-cleaning-setup-summary]').textContent = count ? count + ' selected' : '';
    };
    picker.querySelector('[data-cleaning-setup-open]').onclick = () => {
        const room = form.querySelector('[name="room_id"]:checked');
        dialog.querySelector('[data-cleaning-room-label]').textContent = room?.closest('label')?.querySelector('.ops-room-bottom')?.textContent.trim() || '';
        dialog.dispatchEvent(new Event('cleaning:refresh'));
        dialog.showModal();
    };
    picker.querySelectorAll('[data-cleaning-setup-close]').forEach(button => {
        button.onclick = () => dialog.close();
    });
    picker.querySelector('[data-cleaning-setup-apply]').onclick = () => {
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
