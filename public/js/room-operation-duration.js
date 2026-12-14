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
        submit.textContent = cleaning ? 'Schedule cleaning' : repair ? 'Schedule repair' : 'Schedule maintenance';
        calendarTrigger.hidden = cleaning;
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
            button.disabled = status !== 'available';
            button.setAttribute('aria-label', button.textContent + (status === 'blocked' ? ' — conflicts with booking or block' : status === 'past' ? ' — past time' : ''));
        }
        if (!days && time.value && calendarDate.value && blocked(calendarDate.value, time.value, config)) time.value = '';
        const validTime = /^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/.test(time.value);
        const validDate = Boolean(config.room && calendarDate.value && !calendar.isDateUnavailable(calendarDate.value));
        timeTrigger.setAttribute('aria-disabled', String(!validDate));
        if (!validDate) timePicker.open = false;
        trigger.setAttribute('aria-disabled', String(!validDate || !validTime));
        if (!validDate || !validTime) picker.open = false;
        dayDuration.disabled = !days || !config.room || !calendarDate.value;
        timeTrigger.textContent = !validDate ? (!config.room ? 'Select a room first' : cleaning ? 'No start times left today' : 'Choose a date first') : (validTime ? 'Start time: ' + formatTime(time.value) : 'Choose start time');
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
        const dayConflict = days && config.room && calendarDate.value && config.duration
            && calendarDate.value >= calendar.dataset.minDate && blocked(calendarDate.value, '00:00', config);
        dayDuration.setCustomValidity(dayConflict ? 'This duration overlaps a booking or room block. Choose fewer days or another start date.' : '');
        const duration = days ? dayDuration : hourDuration;
        const end = Date.parse(start.value + (days ? 'T00:00Z' : 'Z')) + Number(duration.value) * (days ? 86400000 : 3600000);
        output.textContent = config.room && calendarDate.value && calendar.isDateUnavailable(calendarDate.value) ? 'No available start time for this date and duration.'
            : start.value && duration.value && duration.validity.valid && Number.isFinite(end)
            ? 'Block ends ' + date.format(end) + '.' : '';
        submit.disabled = form.querySelector('[data-block-schedule]').inert || !start.value || !form.checkValidity();
    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    form.addEventListener('submit', event => {
        if (calendarDate.value && calendarDate.value >= calendar.dataset.minDate && start.value) return;
        event.preventDefault();
        output.textContent = unit.value === 'days' ? 'Choose a future start date.' : 'Choose a start date and time.';
        (calendarDate.value && !start.value && unit.value === 'hours' ? timeTrigger : calendarTrigger).focus();
    });
    render();
})();
