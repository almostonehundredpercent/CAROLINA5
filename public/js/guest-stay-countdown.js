(() => {
    const loaded = Date.now();
    const timers = [...document.querySelectorAll('[data-guest-stay-timer]')];
    if (!timers.length) return;
    const format = seconds => {
        const days = Math.floor(seconds / 86400);
        const clock = [Math.floor(seconds % 86400 / 3600), Math.floor(seconds % 3600 / 60), seconds % 60]
            .map(value => String(value).padStart(2, '0')).join(':');
        return (days ? days + 'd ' : '') + clock;
    };
    const tick = () => {
        timers.forEach(timer => {
            const now = Date.parse(timer.dataset.serverNow) + Date.now() - loaded;
            const start = Date.parse(timer.dataset.checkIn);
            const end = Date.parse(timer.dataset.checkOut);
            const upcoming = now < start;
            const overdue = now >= end;
            const seconds = Math.max(0, Math.floor(Math.abs((upcoming ? start : end) - now) / 1000));
            timer.textContent = (upcoming ? 'Check-in in ' : overdue ? 'Checkout overdue by ' : 'Checkout in ') + format(seconds);
            timer.classList.toggle('is-overdue', overdue);
        });
    };
    tick();
    setInterval(tick, 1000);
})();
