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
    const review = form.elements.cleaning_review_room;
    const opener = picker.querySelector('[data-cleaning-setup-open]');
    const schedule = form.querySelector('[data-block-schedule]');
    const roomId = () => form.querySelector('[name="room_id"]:checked')?.value || '';
    const update = () => {
        picker.hidden = form.querySelector('[name="kind"]:checked')?.value !== 'cleaning';
        opener.disabled = !roomId();
        const confirmed = Boolean(roomId() && review.value === roomId());
        schedule.inert = !picker.hidden && !confirmed;
        const count = saved.filter(value => Number(value) > 0).length;
        const badge = opener.querySelector('[data-material-count]');
        badge.hidden = !confirmed || !count;
        badge.textContent = count;
        form.dispatchEvent(new Event('work:materials'));
        picker.querySelector('[data-cleaning-setup-summary]').textContent = !roomId() ? 'Choose a room first.'
            : !confirmed ? 'Confirm materials before choosing a start time.'
            : count ? count + ' selected · Materials confirmed' : 'No materials needed · Confirmed';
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
        review.value = roomId();
        update();
        dialog.close();
    };
    dialog.querySelector('[data-cleaning-setup-none]').onclick = () => {
        saved = inputs.map(input => (input.value = '0'));
        review.value = roomId();
        update();
        dialog.close();
    };
    dialog.addEventListener('close', () => inputs.forEach((input, i) => { input.value = saved[i]; }));
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('input')) event.preventDefault();
    });
    form.addEventListener('change', event => {
        if (!['kind', 'room_id'].includes(event.target.name)) return;
        review.value = '';
        saved = inputs.map(input => (input.value = '0'));
        schedule.querySelector('[data-ops-time]').value = '';
        form.elements.starts_at.value = '';
        update();
    }, true);
    form.addEventListener('reset', () => requestAnimationFrame(() => {
        saved = inputs.map(input => input.defaultValue);
        inputs.forEach((input, index) => { input.value = saved[index]; });
        update();
    }));
    form.addEventListener('submit', event => {
        if (!schedule.inert) return;
        event.preventDefault();
        opener.focus();
    });
    update();
})();
