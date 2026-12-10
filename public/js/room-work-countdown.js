(() => {
    let timers, loadedAt, timeout;
    function format(seconds) {
        const days = Math.floor(seconds / 86400);
        const parts = [Math.floor(seconds % 86400 / 3600), Math.floor(seconds % 3600 / 60), seconds % 60];
        const clock = parts.map(value => String(value).padStart(2, '0')).join(':');
        return days ? days + 'd ' + clock : clock;
    }
    function tick() {
        const elapsed = Math.floor((Date.now() - loadedAt) / 1000);
        let active = false;
        for (const timer of timers) {
            const remaining = Number(timer.dataset.end) - elapsed;
            if (Number(timer.dataset.end) > 0 && remaining <= 0 && !document.querySelector('form :is(input, textarea):focus')) {
                window.location.reload();
                return;
            }
            let label = 'Work window ended';
            if (remaining > 0) {
                active = true;
                if (elapsed < Number(timer.dataset.start)) {
                    label = 'Starts in ' + format(Number(timer.dataset.start) - elapsed);
                } else {
                    label = 'Ends in ' + format(remaining);
                }
            }
            if (timer.textContent !== label) timer.textContent = label;
        }
        if (active) timeout = setTimeout(tick, 1000);
    }
    function initialize() {
        clearTimeout(timeout);
        timers = [...document.querySelectorAll('[data-work-window]')];
        loadedAt = Date.now();
        tick();
    }
    document.addEventListener('carolina:shift-refreshed', initialize);
    initialize();
})();
