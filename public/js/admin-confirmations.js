(() => {
    const dialog = document.getElementById('admin-confirm-dialog');
    if (!dialog) return;

    const title = dialog.querySelector('#admin-confirm-title');
    const message = dialog.querySelector('#admin-confirm-message');
    const kicker = dialog.querySelector('.admin-confirm-kicker');
    const mark = dialog.querySelector('.admin-confirm-mark');
    const cancelButton = dialog.querySelector('[data-confirm-cancel]');
    const acceptButton = dialog.querySelector('[data-confirm-accept]');
    const payment = dialog.querySelector('[data-confirm-payment]');
    const amount = payment?.querySelector('[data-confirm-payment-amount]');
    const reason = payment?.querySelector('[data-confirm-payment-reason]');
    const approvedSubmissions = new WeakSet();
    let pendingForm = null;
    let pendingSubmitter = null;

    function openConfirmation(form, submitter) {
        if (dialog.open) return;
        pendingForm = form;
        pendingSubmitter = submitter;
        title.textContent = form.dataset.confirmTitle || 'Please confirm';
        message.textContent = form.dataset.confirmMessage || 'Continue with this action?';
        acceptButton.textContent = form.dataset.confirmAction || 'Continue';
        cancelButton.textContent = form.dataset.confirmDismiss || 'Cancel';
        dialog.classList.toggle('is-cancellation', form.dataset.confirmStyle === 'cancellation');
        kicker.textContent = form.dataset.confirmKicker || 'CONFIRM ACTION';
        mark.textContent = form.dataset.confirmIcon || '✓';
        const isCheckout = Boolean(form.querySelector('[data-confirm-trigger]'));
        mark.hidden = isCheckout;
        if (payment) {
            payment.hidden = payment.disabled = !isCheckout;
            amount.value = reason.value = '';
            amount.setCustomValidity('');
            reason.setCustomValidity('');
        }
        dialog.showModal();
    }

    document.addEventListener('click', event => {
        const trigger = event.target.closest('button[data-confirm-trigger]');
        if (trigger?.form?.matches('[data-admin-confirm]')) openConfirmation(trigger.form, null);
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-admin-confirm]')) return;
        if (approvedSubmissions.delete(form)) return;
        event.preventDefault();
        openConfirmation(form, event.submitter);
    }, true);

    cancelButton.addEventListener('click', () => dialog.close());

    dialog.addEventListener('close', () => {
        pendingForm = null;
        pendingSubmitter = null;
        dialog.classList.remove('is-cancellation');
    });

    acceptButton.addEventListener('click', () => {
        const form = pendingForm;
        const submitter = pendingSubmitter;
        if (!form?.isConnected) return;
        if (payment && !payment.hidden) {
            const value = amount.value.trim();
            const note = reason.value.trim();
            amount.setCustomValidity((note || value) && (!value || Number(value) < 0.01 || Number(value) > 99999999.99) ? 'Enter an amount between ₱0.01 and ₱99,999,999.99.' : '');
            reason.setCustomValidity(value && !note ? 'Enter the reason for this payment.' : '');
            if (!amount.reportValidity() || !reason.reportValidity()) return;
            for (const [field, content] of [[amount, value], [reason, note]]) {
                let input = form.elements.namedItem(field.name);
                if (!input) {
                    input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = field.name;
                    form.append(input);
                }
                input.value = content;
            }
        }
        pendingForm = null;
        pendingSubmitter = null;
        dialog.close();

        if (typeof form.requestSubmit === 'function') {
            approvedSubmissions.add(form);
            window.setTimeout(() => approvedSubmissions.delete(form), 0);
            if (submitter?.form === form) form.requestSubmit(submitter);
            else form.requestSubmit();
        } else {
            form.submit();
        }
    });
})();
