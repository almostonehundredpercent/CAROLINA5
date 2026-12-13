(() => {
    const schedule = document.querySelector('[data-block-schedule]');
    if (!schedule) return;
    const form = schedule.closest('form');
    const { starts_at: start, duration_unit: unit } = form.elements;
    const hourDuration = form.querySelector('[data-hour-duration]');
    const dayDuration = form.querySelector('[data-day-duration]');
    const durationLabel = form.querySelector('[data-duration-label]');
    const picker = document.createElement('details');
    picker.className = 'ops-hour-picker';
    const trigger = document.createElement('summary');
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
    const time = calendar.querySelector('[data-ops-time]');
    const timeLabel = calendar.querySelector('[data-ops-time-label]');
    const timePicker = document.createElement('details');
    timePicker.className = 'ops-hour-picker ops-time-picker';
    const timeTrigger = document.createElement('summary');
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
    timeLabel.before(timePicker);
    timePicker.addEventListener('keydown', event => {
        if (event.key === 'Escape' && timePicker.open) {
            event.preventDefault();
            timePicker.open = false;
            timeTrigger.focus();
        }
    });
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
    const conflictPanel = form.querySelector('[data-carol-schedule-conflict]');
    const conflictTitle = conflictPanel?.querySelector('[data-carol-conflict-title]');
    const conflictMessage = conflictPanel?.querySelector('[data-carol-conflict-message]');
    const conflictDetails = conflictPanel?.querySelector('[data-carol-conflict-details]');
    const conflictAlternatives = conflictPanel?.querySelector('[data-carol-conflict-alternatives]');
    const submitButton = form.querySelector('[data-kind-submit]');
    const submitInitiallyDisabled = submitButton?.disabled ?? false;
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
        const readDetails = (raw, fallback) => JSON.parse(raw || '[]').map(item => ({
            from: Date.parse(item.start + 'Z'),
            until: Date.parse(item.end + 'Z'),
            label: item.reference ? 'Booking ' + item.reference : (item.label || fallback),
        })).filter(item => Number.isFinite(item.from) && Number.isFinite(item.until));
        const bookingWindows = readDetails(room?.dataset.bookingWindows, 'Booking');
        const blockWindows = readDetails(room?.dataset.blockWindows, 'Room block');
        return { days, room, windows, bookingWindows, blockWindows, duration: amount * (days ? 86400000 : 3600000) };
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
        if (day < calendar.dataset.minDate) return true;
        return !config.days && slots.every(([, clock]) => slotStatus(day, clock, config) === 'past');
    };
    function render() {
        const kind = form.elements.kind.value;
        const cleaning = kind === 'cleaning';
        const repair = kind === 'repair';
        if (cleaning) {
            unit.value = 'hours';
            hourDuration.value = '2';
            calendarDate.value = today;
        }
        form.querySelector('[data-kind-duration-unit]').hidden = cleaning;
        form.querySelector('[data-kind-duration]').hidden = cleaning;
        form.querySelector('[data-kind-notes]').hidden = cleaning;
        form.elements.notes.disabled = cleaning;
        form.elements.notes.required = false;
        form.querySelector('[data-kind-notes-label]').textContent = repair ? 'Repair notes (optional)' : 'Maintenance notes (optional)';
        form.querySelector('[data-repair-fields]').hidden = !repair;
        form.elements.asset_reference.disabled = !repair;
        for (const input of form.querySelectorAll('[name="problem"], [name="priority"]')) {
            input.disabled = !repair;
            input.required = repair;
        }
        form.querySelector('[data-kind-help]').textContent = cleaning ? 'Cleaning is scheduled for today and lasts two hours.' : '';
        form.querySelector('[data-kind-submit]').textContent = cleaning ? 'Schedule cleaning' : repair ? 'Schedule repair' : 'Schedule maintenance';
        calendarTrigger.hidden = cleaning;
        const days = unit.value === 'days';
        calendar.dataset.minDate = days ? tomorrow : today;
        time.disabled = days;
        timePicker.hidden = days;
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
            button.disabled = status === 'past' || status === 'neutral';
            button.setAttribute('aria-label', button.textContent + (status === 'blocked' ? ' — select to view CAROL conflict advice' : status === 'past' ? ' — past time' : ''));
        }
        const validTime = /^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/.test(time.value);
        const validDate = Boolean(config.room && calendarDate.value && !calendar.isDateUnavailable(calendarDate.value));
        timeTrigger.setAttribute('aria-disabled', String(!validDate));
        if (!validDate) timePicker.open = false;
        trigger.setAttribute('aria-disabled', String(!validDate || !validTime));
        if (!validDate || !validTime) picker.open = false;
        dayDuration.disabled = !days || !config.room || !calendarDate.value;
        timeTrigger.textContent = !validDate ? (!config.room ? 'Choose a room first' : cleaning ? 'No start times left today' : 'Choose a date first') : (validTime ? 'Start time: ' + formatTime(time.value) : 'Choose start time');
        slots.forEach(([button, value]) => button.setAttribute('aria-pressed', String(time.value === value)));
        start.value = calendarDate.value && !calendar.isDateUnavailable(calendarDate.value) && (days || validTime)
            ? calendarDate.value + (days ? '' : 'T' + time.value) : '';
        hourDuration.hidden = true;
        hourDuration.disabled = days;
        dayDuration.hidden = !days;
        picker.hidden = days;
        if (days) picker.open = false;
        durationLabel.htmlFor = days ? dayDuration.id : '';
        trigger.textContent = validDate && validTime ? 'Duration: ' + hourDuration.selectedOptions[0].textContent : 'Choose a start time first';
        choices.forEach(([button, option]) => {
            const hasStart = !days && config.room && calendarDate.value && validTime;
            const conflicts = Boolean(hasStart && blocked(calendarDate.value, time.value, {
                ...config, duration: Number(option.value) * 3600000,
            }));
            button.disabled = conflicts;
            button.setAttribute('aria-pressed', String(option.selected));
            button.setAttribute('aria-label', option.textContent + (conflicts ? ' — unavailable for this start time' : ''));
        });
        dayDuration.setCustomValidity('');
        const duration = days ? dayDuration : hourDuration;
        const requestStart = start.value
            ? Date.parse(start.value + (days ? 'T00:00Z' : 'Z'))
            : NaN;
        const requestEnd = requestStart + Number(duration.value) * (days ? 86400000 : 3600000);
        output.textContent = start.value && duration.value && Number.isFinite(requestEnd)
            ? 'Block ends ' + date.format(requestEnd) + '.'
            : '';

        const overlaps = (window, from, until) => window.from < until && window.until > from;
        const hasInterval = Number.isFinite(requestStart) && Number.isFinite(requestEnd) && requestEnd > requestStart;
        const bookingConflicts = hasInterval ? config.bookingWindows.filter(window => overlaps(window, requestStart, requestEnd)) : [];
        const blockConflicts = hasInterval ? config.blockWindows.filter(window => overlaps(window, requestStart, requestEnd)) : [];
        const conflicts = bookingConflicts.concat(blockConflicts);
        if (conflictPanel) {
            conflictPanel.hidden = conflicts.length === 0;
            if (conflicts.length) {
                const roomName = config.room.closest('.ops-room-choice')?.querySelector('.ops-room-bottom > span')?.textContent.trim() || 'this room';
                conflictTitle.textContent = bookingConflicts.length && blockConflicts.length
                    ? 'CAROL · Booking and room-block conflict'
                    : bookingConflicts.length ? 'CAROL · Booking conflict' : 'CAROL · Room-block conflict';
                conflictMessage.textContent = 'This ' + (days ? 'room block' : 'work window') + ' overlaps a scheduled booking or room block in ' + roomName + '. Choose a free time or switch to an available room.';
                conflictDetails.replaceChildren();
                conflicts.forEach(item => {
                    const line = document.createElement('li');
                    line.textContent = item.label + ' · ' + date.format(item.from) + '–' + date.format(item.until);
                    conflictDetails.append(line);
                });
                conflictAlternatives.replaceChildren();
                const alternatives = [...form.querySelectorAll('[name="room_id"]')]
                    .filter(input => input !== config.room)
                    .filter(input => JSON.parse(input.dataset.busyWindows || '[]')
                        .map(window => window.map(value => Date.parse(value + 'Z')))
                        .every(([from, until]) => requestStart >= until || requestEnd <= from));
                alternatives.slice(0, 5).forEach(input => {
                    const button = document.createElement('button');
                    const name = input.closest('.ops-room-choice')?.querySelector('.ops-room-bottom > span')?.textContent.trim() || 'another room';
                    button.type = 'button';
                    button.className = 'ops-carol-conflict-action';
                    button.textContent = 'Use ' + name;
                    button.addEventListener('click', () => {
                        input.checked = true;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    conflictAlternatives.append(button);
                });
                if (alternatives.length === 0 && !days) {
                    const nextFree = slots.find(([, clock]) => {
                        const candidate = Date.parse(calendarDate.value + 'T' + clock + 'Z');
                        return candidate > requestStart && slotStatus(calendarDate.value, clock, config) === 'available';
                    });
                    if (nextFree) {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'ops-carol-conflict-action';
                        button.textContent = 'Use next free time · ' + formatTime(nextFree[1]);
                        button.addEventListener('click', () => {
                            time.value = nextFree[1];
                            render();
                            timeTrigger.focus();
                        });
                        conflictAlternatives.append(button);
                    }
                }
                if (!conflictAlternatives.childElementCount) {
                    const help = document.createElement('p');
                    help.textContent = alternatives.length
                        ? 'Choose an available room above or select a different time.'
                        : 'No other room is free for this window. Choose another available start time or date.';
                    conflictAlternatives.append(help);
                }
            }
        }
        if (submitButton) submitButton.disabled = submitInitiallyDisabled || conflicts.length > 0;
    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    form.addEventListener('submit', event => {
        if (conflictPanel && !conflictPanel.hidden) {
            event.preventDefault();
            conflictPanel.focus?.();
            return;
        }
        if (calendarDate.value && calendarDate.value >= calendar.dataset.minDate && start.value) return;
        event.preventDefault();
        output.textContent = unit.value === 'days' ? 'Choose a future start date.' : 'Choose a start date and time.';
        (calendarDate.value && !start.value && unit.value === 'hours' ? timeTrigger : calendarTrigger).focus();
    });
    render();
})();
