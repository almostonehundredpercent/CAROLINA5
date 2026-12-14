(() => {
    const schedule = document.querySelector('[data-block-schedule]');
    if (!schedule) return;
    const form = schedule.closest('form');
    const { starts_at: start, duration_unit: unit } = form.elements;
    const hourDuration = form.querySelector('[data-hour-duration]');
    const dayDuration = form.querySelector('[data-day-duration]');
    const durationLabel = form.querySelector('[data-duration-label]');
    const picker = document.createElement('details');
    picker.className = 'ops-hour-picker ops-duration-picker';
    const trigger = document.createElement('summary');
    trigger.classList.add('select');
    trigger.id = 'work-duration-trigger';
    trigger.setAttribute('aria-labelledby', 'work-duration-label work-duration-trigger');
    const list = document.createElement('div');
    list.className = 'ops-hour-options';
    const choices = [...hourDuration.options].map(option => {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = option.textContent;
        button.addEventListener('click', () => {
            hourDuration.value = option.value;
            picker.open = false;
            render();
            trigger.focus();
        });
        list.append(button);
        return [button, option];
    });
    picker.append(trigger, list);
    hourDuration.after(picker);
    picker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && picker.open) {
            event.preventDefault();
            picker.open = false;
            trigger.focus();
        }
    });
    document.addEventListener('pointerdown', event => {
        if (!picker.contains(event.target)) picker.open = false;
    });
    const caption = form.querySelector('[data-start-caption]');
    const calendar = form.querySelector('[data-ops-calendar]');
    const calendarDate = calendar.querySelector('[name="arrival"]');
    const calendarTrigger = calendar.querySelector('[data-date-trigger]');
    const cleaningDate = calendar.querySelector('[data-cleaning-fixed-date]');
    const time = calendar.querySelector('[data-ops-time]');
    const timeLabel = calendar.querySelector('[data-ops-time-label]');
    const timePicker = document.createElement('details');
    timePicker.className = 'ops-hour-picker ops-time-picker';
    const timeTrigger = document.createElement('summary');
    timeTrigger.classList.add('select');
    const timeChoices = document.createElement('div');
    timeChoices.className = 'ops-hour-options';
    const timeFormat = new Intl.DateTimeFormat('en-PH', { hour: 'numeric', minute: '2-digit', hour12: true, timeZone: 'UTC' });
    const formatTime = value => timeFormat.format(Date.parse('2000-01-01T' + value + 'Z'));
    time.type = 'hidden';
    timeLabel.hidden = true;
    const slots = Array.from({ length: 48 }, (_, i) => {
        const value = String(Math.floor(i / 2)).padStart(2, '0') + (i % 2 ? ':30' : ':00');
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = formatTime(value);
        button.addEventListener('click', () => {
            time.value = value;
            timePicker.open = false;
            render();
            timeTrigger.focus();
        });
        timeChoices.append(button);
        return [button, value];
    });
    timePicker.append(timeTrigger, timeChoices);
    const timeField = document.createElement('div');
    timeField.className = 'field work-order-time';
    const timeCaption = document.createElement('span');
    timeCaption.id = 'work-start-time-label';
    timeCaption.textContent = 'Start time';
    timeTrigger.id = 'work-start-time-trigger';
    timeTrigger.setAttribute('aria-labelledby', 'work-start-time-label work-start-time-trigger');
    timeField.append(timeCaption, timePicker);
    timeLabel.before(timeField);
    timePicker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && timePicker.open) {
            event.preventDefault();
            timePicker.open = false;
            timeTrigger.focus();
        }
    });
    function positionPicker(menu, summary, options, maxHeight) {
        if (!menu.open) return;
        const bounds = summary.getBoundingClientRect();
        const below = window.innerHeight - bounds.bottom - 12;
        const above = bounds.top - 12;
        const openAbove = below < maxHeight && above > below;
        menu.toggleAttribute('data-open-above', openAbove);
        options.style.setProperty('--ops-picker-space', Math.max(80, Math.floor(openAbove ? above : below)) + 'px');
        const selected = options.querySelector('[aria-pressed="true"]') ?? options.querySelector('button:not(:disabled)');
        options.scrollTop = 0;
        if (selected) options.scrollTop = selected.getBoundingClientRect().top - options.getBoundingClientRect().top - parseFloat(getComputedStyle(options).paddingTop);
    }
    picker.addEventListener('toggle', () => positionPicker(picker, trigger, list, 320));
    timePicker.addEventListener('toggle', () => positionPicker(timePicker, timeTrigger, timeChoices, 280));
    document.addEventListener('pointerdown', event => {
        if (!timePicker.contains(event.target)) timePicker.open = false;
    });
    const today = calendar.dataset.minDate;
    const tomorrow = new Date(Date.parse(today + 'T00:00Z') + 86400000).toISOString().slice(0, 10);
    calendar.querySelector('[data-date-calendar]').classList.add('ops-availability-calendar');
    caption.parentElement.hidden = true;
    start.type = 'hidden';
    calendar.hidden = false;
    const output = form.querySelector('[data-block-end]');
    for (const summary of [trigger, timeTrigger]) {
        summary.addEventListener('click', event => {
            if (summary.getAttribute('aria-disabled') === 'true') event.preventDefault();
        });
    }
    const date = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'UTC' });
    const selection = () => {
        const days = unit.value === 'days';
        const amount = Number(days ? dayDuration.value : hourDuration.value);
        const room = form.querySelector('[name="room_id"]:checked');
        const windows = JSON.parse(room?.dataset.busyWindows || '[]').map(window => window.map(value => Date.parse(value + 'Z')));
        return { days, room, windows, duration: amount * (days ? 86400000 : 3600000) };
    };
    const slotStatus = (day, clock, config) => {
        const starts = Date.parse(day + 'T' + clock + 'Z');
        if (!config.room || !config.duration || !Number.isFinite(starts)) return 'neutral';
        if (starts < Math.floor((Date.now() + 28800000) / 60000) * 60000) return 'past';
        return config.windows.some(([from, to]) => starts < to && starts + config.duration > from) ? 'blocked' : 'available';
    };
    const blocked = (day, clock, config) => slotStatus(day, clock, config) !== 'available';
    calendar.dateAvailability = day => {
        const config = selection();
        if (config.days) return slotStatus(day, '00:00', config);
        const statuses = slots.map(([, clock]) => slotStatus(day, clock, config));
        if (statuses.includes('available')) return statuses.includes('blocked') ? 'limited' : 'available';
        if (statuses.includes('blocked')) return 'blocked';
        return statuses.includes('past') ? 'past' : 'neutral';
    };
    calendar.isDateUnavailable = day => {
        const config = selection();
        return config.days ? blocked(day, '00:00', config) : slots.every(([, clock]) => blocked(day, clock, config));
    };
    function render() {
        const submit = form.querySelector('[data-kind-submit]');
        const kind = form.elements.kind.value;
        const cleaning = kind === 'cleaning';
        const repair = kind === 'repair';
        if (cleaning) {
            unit.value = 'hours';
            calendarDate.value = today;
        }
        form.querySelector('[data-kind-duration-unit]').hidden = cleaning;
        form.querySelector('[data-cleaning-details]').hidden = !cleaning;
        form.querySelector('[data-kind-notes]').hidden = cleaning;
        form.elements.notes.disabled = cleaning;
        form.elements.notes.required = false;
        form.querySelector('[data-kind-notes-label]').textContent = repair ? 'Repair notes (optional)' : 'Maintenance notes (optional)';
        form.querySelector('[data-repair-fields]').hidden = !repair;
        form.querySelector('[data-asset-field]').hidden = cleaning;
        form.querySelector('[data-repair-priority]').hidden = !repair;
        form.elements.asset_reference.disabled = cleaning;
        form.querySelector('#work-asset-help').hidden = !repair;
        for (const input of form.querySelectorAll('[name="problem"], [name="priority"]')) {
            input.disabled = !repair;
            input.required = repair;
        }
        form.querySelector('[data-kind-help]').textContent = cleaning ? 'Cleaning starts today. Choose a duration from 30 minutes to 12 hours.' : '';
        submit.removeAttribute('aria-busy');
        submit.textContent = cleaning ? 'Schedule cleaning' : repair ? 'Schedule repair' : 'Schedule maintenance';
        calendarTrigger.hidden = cleaning;
        calendarTrigger.closest('[data-flex-date]').hidden = cleaning;
        if (cleaningDate) {
            const displayDate = cleaningDate.querySelector('input');
            const hasRoom = Boolean(form.querySelector('[name="room_id"]:checked'));
            cleaningDate.hidden = !cleaning;
            displayDate.disabled = !hasRoom;
            displayDate.value = hasRoom ? new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeZone: 'UTC' })
                .format(Date.parse(today + 'T00:00Z')) : 'Select a room first';
        }
        const days = unit.value === 'days';
        calendar.dataset.minDate = days ? tomorrow : today;
        time.disabled = days;
        timeField.hidden = days;
        if (days) timePicker.open = false;
        const config = selection();
        calendarTrigger.disabled = !config.room;
        const dateValue = calendarTrigger.querySelector('[data-date-value]');
        if (!config.room) dateValue.textContent = 'Select a room first';
        else if (!calendarDate.value) dateValue.textContent = 'Choose date';
        timePicker.classList.toggle('ops-time-unavailable', !calendarDate.value || !config.room);
        if (!calendarDate.value || !config.room) timePicker.open = false;
        for (const [button, clock] of slots) {
            const status = calendarDate.value ? slotStatus(calendarDate.value, clock, config) : 'neutral';
            button.dataset.availability = status;
            button.hidden = status === 'past';
            button.disabled = status !== 'available';
            button.setAttribute('aria-label', button.textContent + (status === 'blocked' ? ' — conflicts with booking or block' : status === 'past' ? ' — past time' : ''));
        }
        if (!days && time.value && calendarDate.value && blocked(calendarDate.value, time.value, config)) time.value = '';
        const validTime = /^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/.test(time.value);
        const validDate = Boolean(config.room && calendarDate.value && !calendar.isDateUnavailable(calendarDate.value));
        timeTrigger.setAttribute('aria-disabled', String(!validDate));
        if (!validDate) timePicker.open = false;
        trigger.setAttribute('aria-disabled', String(!config.room || (!cleaning && (!validDate || !validTime))));
        if (trigger.getAttribute('aria-disabled') === 'true') picker.open = false;
        dayDuration.disabled = !days || !config.room || !calendarDate.value;
        timeTrigger.textContent = !validDate ? (!config.room ? 'Select a room first' : cleaning ? 'No start times left today' : 'Choose a date first') : (validTime ? formatTime(time.value) : 'Choose start time');
        slots.forEach(([button, value]) => button.setAttribute('aria-pressed', String(time.value === value)));
        start.value = calendarDate.value && !calendar.isDateUnavailable(calendarDate.value) && (days || validTime)
            ? calendarDate.value + (days ? '' : 'T' + time.value) : '';
        hourDuration.hidden = true;
        hourDuration.disabled = days;
        dayDuration.hidden = !days;
        picker.hidden = days;
        if (days) picker.open = false;
        durationLabel.htmlFor = days ? dayDuration.id : trigger.id;
        trigger.textContent = cleaning || (validDate && validTime) ? hourDuration.selectedOptions[0].textContent : 'Choose a start time first';
        choices.forEach(([button, option]) => {
            const hasStart = !days && config.room && calendarDate.value && validTime;
            const conflicts = Boolean(hasStart && blocked(calendarDate.value, time.value, {
                ...config, duration: Number(option.value) * 3600000,
            }));
            button.disabled = !cleaning && conflicts;
            button.setAttribute('aria-pressed', String(option.selected));
            button.setAttribute('aria-label', option.textContent + (conflicts ? ' — unavailable for this start time' : ''));
        });
        const dayConflict = days && config.room && calendarDate.value && config.duration
            && calendarDate.value >= calendar.dataset.minDate && blocked(calendarDate.value, '00:00', config);
        dayDuration.setCustomValidity(dayConflict ? 'This duration overlaps a booking or room block. Choose fewer days or another start date.' : '');
        const duration = days ? dayDuration : hourDuration;
        const end = Date.parse(start.value + (days ? 'T00:00Z' : 'Z')) + Number(duration.value) * (days ? 86400000 : 3600000);
        output.textContent = config.room && calendarDate.value && calendar.isDateUnavailable(calendarDate.value) ? 'No available start time for this date and duration.'
            : start.value && duration.value && duration.validity.valid && Number.isFinite(end)
            ? 'Block ends ' + date.format(end) + '.' : '';
        const roomName = form.querySelector('[name="room_id"]:checked')?.closest('label')
            .querySelector('.ops-room-bottom').textContent.trim();
        const dateTime = start.value ? date.format(Date.parse(start.value + (days ? 'T00:00Z' : 'Z'))) : '—';
        const durationText = (start.value && duration.value) || cleaning
            ? (days ? duration.value + ' days' : hourDuration.selectedOptions[0].textContent) : '—';
        form.querySelector('[data-work-summary]').textContent = [
            roomName || '—', kind.charAt(0).toUpperCase() + kind.slice(1), dateTime, durationText,
        ].join(' · ');
        submit.disabled = schedule.inert || !start.value || [...form.elements].some(field => field.willValidate && !field.validity.valid);

    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    form.addEventListener('work:materials', render);
    const errorSummary = form.querySelector('[data-work-errors]');
    const errorFor = field => document.getElementById('work-error-' + field.name);
    let firstInvalid;
    form.addEventListener('invalid', event => {
        const field = event.target;
        const message = errorFor(field);
        field.setAttribute('aria-invalid', 'true');
        if (message) {
            field.setAttribute('aria-describedby', message.id);
            message.textContent = '⚠ ' + field.validationMessage;
            message.hidden = false;
        }
        if (firstInvalid) return;
        firstInvalid = field;
        requestAnimationFrame(() => {
            errorSummary.textContent = 'Review the marked fields before scheduling.';
            errorSummary.hidden = false;
            firstInvalid.scrollIntoView({ block: 'center' });
            firstInvalid = null;
        });
    }, true);
    form.addEventListener('input', ({ target }) => {
        if (!target.validity?.valid) return;
        target.removeAttribute('aria-invalid');
        const message = errorFor(target);
        if (message) message.hidden = true;
        errorSummary.hidden = true;
    });
    form.addEventListener('reset', () => requestAnimationFrame(() => {
        errorSummary.hidden = true;
        for (const field of form.querySelectorAll('[aria-invalid]')) field.removeAttribute('aria-invalid');
        for (const message of form.querySelectorAll('[id^="work-error-"]')) message.hidden = true;
        const selectedKind = form.querySelector('[name="kind"]:checked');
        selectedKind?.dispatchEvent(new Event('change', { bubbles: true }));
        render();
    }));
    window.addEventListener('pageshow', render);
    form.addEventListener('submit', event => {
        if (calendarDate.value && calendarDate.value >= calendar.dataset.minDate && start.value && !schedule.inert) {
            queueMicrotask(() => {
                if (event.defaultPrevented) return;
                const button = form.querySelector('[data-kind-submit]');
                button.disabled = true;
                button.textContent = 'Scheduling…';
                button.setAttribute('aria-busy', 'true');
            });
            return;
        }
        event.preventDefault();
        output.textContent = unit.value === 'days' ? 'Choose a future start date.' : 'Choose a start date and time.';
        (calendarDate.value && !start.value && unit.value === 'hours' ? timeTrigger : calendarTrigger).focus();
    });
    render();
    const firstServerError = form.querySelector('[id^="work-error-"]:not([hidden])');
    if (firstServerError) {
        errorSummary.textContent = 'Review the marked fields before scheduling.';
        errorSummary.hidden = false;
        const field = [...form.elements].find(input => errorFor(input) === firstServerError && !input.disabled);
        field?.setAttribute('aria-invalid', 'true');
        (field?.getClientRects().length ? field : firstServerError).scrollIntoView({ block: 'center' });
    }
})();
