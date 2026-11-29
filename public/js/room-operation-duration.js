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
        start.value = calendarDate.value && (days || time.value)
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
