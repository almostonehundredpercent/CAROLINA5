(() => {
    const confirmationMessages = {
        unpaid_hold_payment_reminder: 'This will turn on one automatic email reminder five minutes before an unpaid booking hold expires.',
        elevated_cancellations: 'CAROL will show recent cancelled bookings here for review. No booking will be changed.',
        no_rooms_available: 'CAROL will show today’s arrivals here for review. No room or booking details will be changed.',
        repeated_maintenance: 'CAROL will show this room’s maintenance records here for review. Its status will not change.',
        high_booking_demand: 'CAROL will show this room’s recent bookings here for review. No bookings or rates will change.',
        zero_turnover_gap: 'CAROL will show both bookings for review here. It will not change their check-out or check-in times.',
    };

    const categoryLabels = {
        recurring: 'recurring issues',
        'work-orders': 'open CAROL work orders',
        alerts: 'other operation alerts',
    };

    const showNext = (deck, card) => {
        const cards = Array.from(deck.querySelectorAll('[data-carol-card]'));
        const currentIndex = cards.indexOf(card);
        card.hidden = true;
        card.dataset.carolProgressed = 'true';

        const activeCategory = deck.dataset.carolCategoryFilter;
        const next = cards.slice(currentIndex + 1).find(candidate =>
            candidate.hidden
            && candidate.dataset.carolProgressed !== 'true'
            && (!activeCategory || candidate.dataset.carolCategory === activeCategory)
        );
        if (next) {
            next.hidden = false;
            const caughtUp = deck.querySelector('[data-carol-caught-up]');
            const filterEmpty = deck.querySelector('[data-carol-filter-empty]');
            if (caughtUp) caughtUp.hidden = true;
            if (filterEmpty) filterEmpty.hidden = true;
            return;
        }

        const caughtUp = deck.querySelector('[data-carol-caught-up]');
        const filterEmpty = deck.querySelector('[data-carol-filter-empty]');
        if (caughtUp) {
            caughtUp.textContent = activeCategory
                ? `You have reviewed all ${categoryLabels[activeCategory]}.`
                : 'No more CAROL recommendations need review.';
            caughtUp.hidden = false;
        }
        if (filterEmpty) filterEmpty.hidden = true;
    };

    document.querySelectorAll('[data-carol-summary-filter]').forEach(button => {
        button.addEventListener('click', () => {
            const operations = button.closest('[data-carol-operations]');
            const deck = operations?.querySelector('[data-carol-deck]');
            if (!deck) return;

            const category = button.dataset.carolSummaryFilter;
            const cards = Array.from(deck.querySelectorAll('[data-carol-card]'));
            const next = cards.find(card => card.dataset.carolCategory === category && card.dataset.carolProgressed !== 'true');
            cards.forEach(card => { card.hidden = true; });
            deck.dataset.carolCategoryFilter = category;
            operations.querySelectorAll('[data-carol-summary-filter]').forEach(filterButton => {
                filterButton.setAttribute('aria-pressed', filterButton === button ? 'true' : 'false');
            });

            const caughtUp = deck.querySelector('[data-carol-caught-up]');
            const filterEmpty = deck.querySelector('[data-carol-filter-empty]');
            const noRecommendations = deck.querySelector('[data-carol-no-recommendations]');
            if (caughtUp) {
                caughtUp.hidden = true;
                caughtUp.textContent = 'No more CAROL recommendations need review.';
            }
            if (noRecommendations) noRecommendations.hidden = true;

            if (next) {
                next.hidden = false;
                if (filterEmpty) filterEmpty.hidden = true;
            } else if (filterEmpty) {
                filterEmpty.textContent = `No ${categoryLabels[category]} to review right now.`;
                filterEmpty.hidden = false;
            }

            deck.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    const renderResult = (container, payload) => {
        container.replaceChildren();
        const message = document.createElement('p');
        message.textContent = payload.message || 'CAROL completed the suggestion.';
        container.append(message);

        if (Array.isArray(payload.rows) && payload.rows.length) {
            const list = document.createElement('ul');
            payload.rows.forEach(row => {
                const item = document.createElement('li');
                const label = document.createElement('strong');
                label.textContent = row.label || 'Record';
                const detail = document.createElement('span');
                detail.textContent = row.detail || '';
                item.append(label, detail);
                if (row.url) {
                    try {
                        const url = new URL(row.url, window.location.href);
                        if (url.origin === window.location.origin) {
                            const link = document.createElement('a');
                            link.href = url.href;
                            link.textContent = 'Open Room Operations';
                            item.append(link);
                        }
                    } catch (_) {
                        // Ignore malformed result links; the action itself remains recorded.
                    }
                }
                list.append(item);
            });
            container.append(list);
        }

        container.hidden = false;
    };

    const validationMessage = payload => {
        const firstValidation = Object.values(payload?.errors || {}).flat()[0];
        return firstValidation || payload?.message || 'CAROL could not complete this action. Please review the details and try again.';
    };

    const preserveTodayPosition = () => {
        try {
            sessionStorage.setItem('carol-today-scroll-y', String(window.scrollY));
        } catch (_) {
            // Scroll restoration is a convenience; saving the work order is still the priority.
        }
        window.location.reload();
    };

    try {
        const savedScroll = sessionStorage.getItem('carol-today-scroll-y');
        if (savedScroll !== null) {
            sessionStorage.removeItem('carol-today-scroll-y');
            window.addEventListener('load', () => window.scrollTo(0, Number(savedScroll) || 0), { once: true });
        }
    } catch (_) {
        // The page remains usable if browser storage is unavailable.
    }

    const schedules = Array.from(document.querySelectorAll('[data-carol-schedule-dialog]'));
    if (schedules.length) {
        import(schedules[0].dataset.carolCalendarModule).then(({ mountReportDateCalendars }) => {
            schedules.forEach(dialog => {
                dialog.querySelectorAll('[data-inline-calendar]').forEach(mountReportDateCalendars);
            });
        }).catch(() => {
            // The regular date field remains available if the calendar cannot load.
        });
    }

    schedules.forEach(dialog => {
        const rooms = Array.from(dialog.querySelectorAll('[data-carol-inspection-room]'), room => {
            const date = room.querySelector('[data-date-input]');
            const time = room.querySelector('[data-carol-inspection-time]');
            const start = room.querySelector('[data-carol-inspection-start]');
            const minTime = time.min;
            date.addEventListener('change', () => {
                time.min = date.value === date.min ? minTime : '';
            });
            return { date, time, start };
        });

        dialog.querySelector('form').addEventListener('formdata', ({ formData }) => {
            rooms.forEach(({ date, time, start }) => {
                formData.set(start.name, `${date.value}T${time.value}`);
            });
        });
    });

    document.querySelectorAll('[data-carol-deck]').forEach(deck => {
        const confirmationDialog = deck.querySelector('[data-carol-confirm-dialog]');
        const confirmationTitle = confirmationDialog?.querySelector('[data-carol-confirm-recommendation]');
        const confirmationMessage = confirmationDialog?.querySelector('[data-carol-confirm-message]');
        let pendingSuggestionForm = null;

        deck.querySelectorAll('[data-carol-maintenance-dialog]').forEach(dialog => {
            dialog.addEventListener('close', () => dialog.__carolReturnFocus?.focus());
        });

        confirmationDialog?.addEventListener('cancel', () => {
            pendingSuggestionForm = null;
        });

        deck.addEventListener('click', event => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) return;

            const scheduleTrigger = target.closest('[data-carol-open-schedule]');
            if (scheduleTrigger && deck.contains(scheduleTrigger)) {
                const card = scheduleTrigger.closest('[data-carol-card]');
                const dialog = card?.querySelector('[data-carol-schedule-dialog]');
                if (dialog?.showModal) {
                    dialog.__carolReturnFocus = scheduleTrigger;
                    dialog.showModal();
                    dialog.querySelector('[data-date-trigger]:not([hidden]), [data-date-input][type="date"]')?.focus();
                }
                return;
            }

            const repairTrigger = target.closest('[data-carol-open-repair]');
            if (repairTrigger && deck.contains(repairTrigger)) {
                const card = repairTrigger.closest('[data-carol-card]');
                const dialog = card?.querySelector('[data-carol-repair-dialog]');
                const form = dialog?.querySelector('[data-carol-closeout-form]');
                if (dialog?.showModal && form) {
                    dialog.__carolReturnFocus = repairTrigger;
                    form.action = repairTrigger.dataset.repairUrl;
                    const room = dialog.querySelector('[data-carol-repair-room]');
                    const order = dialog.querySelector('[data-carol-repair-order]');
                    if (room) room.textContent = repairTrigger.dataset.repairRoom || 'Room';
                    if (order) order.textContent = repairTrigger.dataset.repairOrder || '';
                    form.reset();
                    const error = dialog.querySelector('[data-carol-modal-error]');
                    if (error) error.hidden = true;
                    dialog.showModal();
                    dialog.querySelector('textarea')?.focus();
                }
                return;
            }

            const closeDialog = target.closest('[data-carol-dialog-close]');
            if (closeDialog && deck.contains(closeDialog)) {
                closeDialog.closest('dialog')?.close();
                return;
            }

            if (target.matches('dialog[data-carol-maintenance-dialog]')) {
                target.close();
                return;
            }

            const cancelConfirmation = target.closest('[data-carol-confirm-cancel]');
            if (cancelConfirmation && confirmationDialog) {
                pendingSuggestionForm = null;
                confirmationDialog.close('cancel');
                return;
            }

            const continueConfirmation = event.target.closest('[data-carol-confirm-continue]');
            if (continueConfirmation && confirmationDialog) {
                const form = pendingSuggestionForm;
                pendingSuggestionForm = null;
                confirmationDialog.close('confirm');
                if (form) {
                    form.dataset.carolConfirmed = 'true';
                    form.requestSubmit(form.querySelector('button[type="submit"]'));
                }
                return;
            }

            const nextButton = event.target.closest('[data-carol-next]');
            if (!nextButton || !deck.contains(nextButton)) return;
            const card = nextButton.closest('[data-carol-card]');
            if (card) showNext(deck, card);
        });

        deck.addEventListener('submit', async event => {
            const form = event.target.closest('form[data-carol-action]');
            if (!form || !deck.contains(form)) return;

            if (form.hasAttribute('data-carol-confirm-suggestion') && form.dataset.carolConfirmed !== 'true') {
                event.preventDefault();
                const card = form.closest('[data-carol-card]');
                const title = card?.querySelector('h3')?.textContent.trim() || 'Confirm this recommendation';
                const message = confirmationMessages[form.dataset.carolConfirmKind] || 'CAROL will show matching records here for review.';

                if (!confirmationDialog?.showModal) {
                    if (window.confirm(`${title}\n\n${message}`)) {
                        form.dataset.carolConfirmed = 'true';
                        form.requestSubmit(form.querySelector('button[type="submit"]'));
                    }
                    return;
                }

                if (confirmationTitle) confirmationTitle.textContent = title;
                if (confirmationMessage) confirmationMessage.textContent = message;
                pendingSuggestionForm = form;
                confirmationDialog.showModal();
                return;
            }

            delete form.dataset.carolConfirmed;
            event.preventDefault();

            const submit = form.querySelector('button[type="submit"]');
            const card = form.closest('[data-carol-card]');
            const result = card?.querySelector('[data-carol-result]');
            const reminderStatus = form.closest('.carol-reminder-status');
            const workflow = form.dataset.carolWorkflow;
            const dialog = form.closest('[data-carol-maintenance-dialog]');
            const dialogError = dialog?.querySelector('[data-carol-modal-error]');
            if (dialogError) dialogError.hidden = true;
            if (submit) submit.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(validationMessage(payload));

                if (['schedule', 'start', 'closeout'].includes(workflow)) {
                    dialog?.close();
                    preserveTodayPosition();
                    return;
                }

                if (reminderStatus) {
                    const copy = reminderStatus.querySelector('[data-carol-reminder-copy]');
                    if (copy) copy.textContent = payload.message;
                    form.hidden = true;
                    const state = payload.enabled ? 'on' : 'off';
                    const nextForm = reminderStatus.querySelector(`[data-carol-reminder-state="${state}"]`);
                    const nextButton = nextForm?.querySelector('button[type="submit"]');
                    if (nextButton) nextButton.disabled = false;
                    if (nextForm) nextForm.hidden = false;
                    return;
                }

                if (!card || !result) return;
                renderResult(result, payload);
                const actions = card.querySelector('[data-carol-actions]');
                if (actions) actions.hidden = true;
                const next = card.querySelector('.carol-next-button');
                if (next) next.hidden = false;
            } catch (error) {
                if (dialogError) {
                    dialogError.textContent = error.message;
                    dialogError.hidden = false;
                    dialogError.focus?.();
                } else if (card && result) {
                    renderResult(result, { message: error.message });
                } else if (reminderStatus) {
                    const errorNote = document.createElement('span');
                    errorNote.className = 'carol-action-error';
                    errorNote.setAttribute('role', 'alert');
                    errorNote.textContent = error.message;
                    reminderStatus.append(errorNote);
                }
                if (submit) submit.disabled = false;
            }
        });
    });

    document.querySelectorAll('[data-carol-promo]').forEach(card => {
        card.addEventListener('submit', async event => {
            const form = event.target.closest('form[data-carol-promo-action]');
            if (!form || !card.contains(form)) return;
            event.preventDefault();

            const actions = card.querySelector('[data-carol-promo-actions]');
            const buttons = actions?.querySelectorAll('button[type="submit"]');
            const editor = card.querySelector('[data-carol-promo-editor]');
            const result = card.querySelector('[data-carol-promo-result]');
            buttons?.forEach(button => { button.disabled = true; });

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'CAROL could not update this promo draft.');
                if (result) {
                    result.textContent = payload.message || 'CAROL completed the suggestion.';
                    result.hidden = false;
                }
                if (actions) actions.hidden = true;
                if (editor) editor.hidden = true;
                const count = document.querySelector('[data-carol-promo-count]');
                if (count) {
                    const remaining = Math.max(0, Number.parseInt(count.textContent || '0', 10) - 1);
                    count.textContent = String(remaining);
                    if (remaining === 0) {
                        const heading = document.querySelector('[data-carol-promo-heading]');
                        const copy = document.querySelector('[data-carol-promo-copy]');
                        const link = document.querySelector('[data-carol-promo-link]');
                        const caughtUp = card.closest('[data-carol-promo-deck]')?.querySelector('[data-carol-promo-caught-up]');
                        if (heading) heading.textContent = 'You are all caught up';
                        if (copy) copy.textContent = 'No CAROL promo drafts are waiting for review.';
                        if (caughtUp) caughtUp.hidden = false;
                        link?.remove();
                    }
                }
            } catch (error) {
                if (result) {
                    result.textContent = error.message;
                    result.hidden = false;
                }
                buttons?.forEach(button => { button.disabled = false; });
            }
        });
    });
})();
