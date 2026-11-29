(() => {
    const schedule = document.querySelector('[data-block-schedule]');
    if (!schedule) return;
    const form = schedule.closest('form');
    const { starts_at: start, duration_unit: unit } = form.elements;
    const hourDuration = form.querySelector('[data-hour-duration]');
    const dayDuration = form.querySelector('[data-day-duration]');
    const caption = form.querySelector('[data-start-caption]');
    const output = form.querySelector('[data-block-end]');
    const date = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'UTC' });
    function render() {
        const days = unit.value === 'days';
        const type = days ? 'date' : 'datetime-local';
        if (start.type !== type) {
            const selected = start.value;
            start.type = type;
            start.value = days ? selected.slice(0, 10) : (selected ? selected + 'T00:00' : '');
        }
        caption.textContent = days ? 'Start date (midnight, Manila)' : 'Start date and time (Manila)';
        hourDuration.hidden = hourDuration.disabled = days;
        dayDuration.hidden = dayDuration.disabled = !days;
        const duration = days ? dayDuration : hourDuration;
        const end = Date.parse(start.value + (days ? 'T00:00Z' : 'Z')) + Number(duration.value) * (days ? 86400000 : 3600000);
        output.textContent = start.value && duration.value && duration.validity.valid && Number.isFinite(end)
            ? 'Block ends ' + date.format(end) + ' (Manila time).' : '';
    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    render();
})();
