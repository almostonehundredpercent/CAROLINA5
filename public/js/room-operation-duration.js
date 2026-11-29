(() => {
    const schedule = document.querySelector('[data-block-schedule]');
    if (!schedule) return;
    const form = schedule.closest('form');
    const { block_room: block, starts_at: start, duration_unit: unit, duration } = form.elements;
    const output = form.querySelector('[data-block-end]');
    const date = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'UTC' });
    function render() {
        schedule.hidden = !block.checked;
        const days = unit.value === 'days';
        duration.min = duration.step = days ? '1' : '0.5';
        duration.max = days ? '30' : '720';
        for (const control of [start, unit, duration]) {
            control.disabled = !block.checked;
            control.required = block.checked;
        }
        const end = Date.parse(start.value + 'Z') + Number(duration.value) * (days ? 86400000 : 3600000);
        output.textContent = block.checked && duration.value && duration.validity.valid && Number.isFinite(end)
            ? 'Block ends ' + date.format(end) + ' (Manila time).' : '';
    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    render();
})();
