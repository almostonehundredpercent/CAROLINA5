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
    time.type = 'text';
    time.placeholder = 'HH:MM';
    time.pattern = '(?:[01][0-9]|2[0-3]):[0-5][0-9]';
    time.maxLength = 5;
    time.setAttribute('aria-label', 'Exact start time in 24-hour format, HH:MM');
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
    caption.parentElement.hidden = true;
    start.type = 'hidden';
    calendar.hidden = false;
    const output = form.querySelector('[data-block-end]');
    const date = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'UTC' });
    function render() {
        const days = unit.value === 'days';
        calendar.dataset.minDate = days ? tomorrow : today;
        timeLabel.hidden = time.disabled = days;
        time.required = !days;
        timePicker.hidden = days;
        if (days) timePicker.open = false;
        const validTime = time.value && time.validity.valid;
        timeTrigger.textContent = validTime ? 'Start time: ' + formatTime(time.value) : 'Choose start time';
        slots.forEach(([button, value]) => button.setAttribute('aria-pressed', String(time.value === value)));
        start.value = calendarDate.value && (days || validTime)
            ? calendarDate.value + (days ? '' : 'T' + time.value) : '';
        hourDuration.hidden = true;
        hourDuration.disabled = days;
        dayDuration.hidden = dayDuration.disabled = !days;
        picker.hidden = days;
        if (days) picker.open = false;
        durationLabel.htmlFor = days ? dayDuration.id : '';
        trigger.textContent = 'Duration: ' + hourDuration.selectedOptions[0].textContent;
        choices.forEach(([button, option]) => button.setAttribute('aria-pressed', String(option.selected)));
        const duration = days ? dayDuration : hourDuration;
        const end = Date.parse(start.value + (days ? 'T00:00Z' : 'Z')) + Number(duration.value) * (days ? 86400000 : 3600000);
        output.textContent = start.value && duration.value && duration.validity.valid && Number.isFinite(end)
            ? 'Block ends ' + date.format(end) + ' (Manila time).' : '';
    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    form.addEventListener('submit', event => {
        if (calendarDate.value && calendarDate.value >= calendar.dataset.minDate && start.value) return;
        event.preventDefault();
        output.textContent = unit.value === 'days' ? 'Choose a future start date.' : 'Choose a start date and time.';
        calendarTrigger.focus();
    });
    render();
})();
