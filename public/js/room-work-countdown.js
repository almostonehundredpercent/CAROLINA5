(() => {
    const timers = [...document.querySelectorAll('[data-work-window]')];
    if (!timers.length) return;
    const loadedAt = Date.now();
    function tick() {
        const elapsed = Math.floor((Date.now() - loadedAt) / 1000);
        let active = false;
        for (const timer of timers) {
            const remaining = Number(timer.dataset.end) - elapsed;
            let label = 'Work window ended';
            if (remaining > 0) {
                active = true;
                if (elapsed < Number(timer.dataset.start)) {
                    label = 'Scheduled';
                } else {
                    const parts = [Math.floor(remaining / 3600), Math.floor(remaining % 3600 / 60), remaining % 60];
                    label = parts.map(value => String(value).padStart(2, '0')).join(':') + ' remaining';
                }
            }
            if (timer.textContent !== label) timer.textContent = label;
        }
        if (active) setTimeout(tick, 1000);
    }
    tick();
})();
