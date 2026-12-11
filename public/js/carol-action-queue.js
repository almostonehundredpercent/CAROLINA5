(() => {
    const dialog = document.getElementById('carol-work-order-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const title = dialog.querySelector('[data-carol-work-order-title]');
    const fields = {
        id: dialog.querySelector('[data-carol-work-order-id]'),
        room: dialog.querySelector('[data-carol-work-order-room]'),
        status: dialog.querySelector('[data-carol-work-order-status]'),
        priority: dialog.querySelector('[data-carol-work-order-priority]'),
        schedule: dialog.querySelector('[data-carol-work-order-schedule]'),
        problem: dialog.querySelector('[data-carol-work-order-problem]'),
        evidence: dialog.querySelector('[data-carol-work-order-evidence]'),
        recommendation: dialog.querySelector('[data-carol-work-order-recommendation]'),
    };
    const scheduleForm = dialog.querySelector('[data-carol-reschedule-form]');
    const startForm = dialog.querySelector('[data-carol-start-form]');
    const cleaningCompleteForm = dialog.querySelector('[data-carol-cleaning-complete-form]');
    const genericCompleteForm = dialog.querySelector('[data-carol-generic-complete-form]');
    const repairCloseoutForm = dialog.querySelector('[data-carol-repair-closeout-form]');
    const error = dialog.querySelector('[data-carol-work-order-error]');
    const success = dialog.querySelector('[data-carol-work-order-success]');
    const forms = [scheduleForm, startForm, cleaningCompleteForm, genericCompleteForm, repairCloseoutForm].filter(Boolean);
    let opener;

    const setVisible = (element, visible) => {
        if (element) element.hidden = !visible;
    };

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-carol-work-order-open]');
        if (!button || dialog.open) return;

        opener = button;
        const data = button.dataset;
        const kind = data.workOrderKind || '';
        const status = data.workOrderStatus || '';
        const updateUrl = data.workOrderUpdateUrl || '';
        const isPending = status === 'pending';
        const isInProgress = status === 'in_progress';
        const isSchedulable = ['cleaning', 'maintenance', 'repair'].includes(kind);

        title.textContent = data.workOrderTitle || 'Review work order';
        fields.id.textContent = data.workOrderId || '';
        fields.room.textContent = data.workOrderRoom || 'Room not listed';
        fields.status.textContent = status.replaceAll('_', ' ').replace(/\b\w/g, letter => letter.toUpperCase()) || 'Unknown';
        fields.priority.textContent = data.workOrderPriority?.replace(/\b\w/g, letter => letter.toUpperCase()) || 'Normal';
        fields.schedule.textContent = data.workOrderSchedule || 'No work time scheduled';
        fields.problem.textContent = data.workOrderProblem || 'No description recorded.';
        fields.evidence.textContent = data.workOrderEvidence || '';
        fields.recommendation.textContent = data.workOrderRecommendation || '';
        if (error) { error.hidden = true; error.textContent = ''; }
        if (success) { success.hidden = true; success.textContent = ''; }

        forms.forEach(form => {
            form.action = updateUrl;
            form.querySelectorAll('button[type="submit"]').forEach(submit => { submit.disabled = false; });
        });
        setVisible(scheduleForm, isPending && isSchedulable);
        setVisible(startForm, isPending);
        setVisible(cleaningCompleteForm, isInProgress && kind === 'cleaning');
        setVisible(genericCompleteForm, isInProgress && kind === 'quote_review');
        setVisible(repairCloseoutForm, isInProgress && ['maintenance', 'repair'].includes(kind));

        if (scheduleForm) {
            scheduleForm.action = data.workOrderRescheduleUrl || updateUrl;
            const setDateTime = (value, dateSelector, timeSelector) => {
                const dateTime = value || '';
                const date = scheduleForm.querySelector(dateSelector);
                const time = scheduleForm.querySelector(timeSelector);
                if (date) date.value = dateTime.slice(0, 10);
                if (time) time.value = dateTime.slice(11, 16);
            };
            setDateTime(data.workOrderStart, '[data-carol-work-order-start-date]', '[data-carol-work-order-start-time]');
            setDateTime(data.workOrderEnd, '[data-carol-work-order-end-date]', '[data-carol-work-order-end-time]');
        }
        if (repairCloseoutForm) repairCloseoutForm.action = data.workOrderCloseoutUrl || updateUrl;

        dialog.showModal();
    });

    dialog.querySelector('[data-carol-work-order-close]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => opener?.focus({ preventScroll: true }));

    forms.forEach(form => form.addEventListener('submit', async event => {
        event.preventDefault();
        const submit = form.querySelector('button[type="submit"]');
        if (!submit || submit.disabled) return;

        if (form === scheduleForm) {
            const dateTimeValue = (dateSelector, timeSelector) => {
                const date = form.querySelector(dateSelector)?.value || '';
                const time = form.querySelector(timeSelector)?.value || '';
                return date && time ? `${date}T${time}` : '';
            };
            form.querySelector('[data-carol-work-order-start]').value = dateTimeValue('[data-carol-work-order-start-date]', '[data-carol-work-order-start-time]');
            form.querySelector('[data-carol-work-order-end]').value = dateTimeValue('[data-carol-work-order-end-date]', '[data-carol-work-order-end-time]');
        }

        submit.disabled = true;
        if (error) { error.hidden = true; error.textContent = ''; }
        if (success) { success.hidden = true; success.textContent = ''; }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('Your session may have expired. Refresh Today and sign in again before updating this work order.');
            }
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                const validation = Object.values(result.errors || {}).flat()[0];
                throw new Error(validation || result.message || 'Could not save this work order. Please try again.');
            }

            if (success) {
                success.textContent = result.message || 'Work order updated.';
                success.hidden = false;
            }
            window.setTimeout(() => window.location.reload(), 400);
        } catch (requestError) {
            if (error) {
                error.textContent = requestError.message || 'Could not save this work order. Please try again.';
                error.hidden = false;
                error.focus?.();
            }
            submit.disabled = false;
        }
    }));
})();
