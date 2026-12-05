const profile = document.querySelector('.profile-lobby');
if (profile) {
    const tabs = profile.querySelector('.customer-profile-tabs');
    const active = tabs.querySelector('[aria-current="page"]');
    const measure = () => {
        tabs.style.setProperty('--profile-tab-x', `${active.offsetLeft}px`);
        tabs.style.setProperty('--profile-tab-size', active.offsetWidth);
        tabs.classList.add('is-measured');
    };
    measure();
    if ('ResizeObserver' in window) {
        const resize = new ResizeObserver(measure);
        resize.observe(tabs);
        resize.observe(active);
    }
    for (const form of profile.querySelectorAll('.customer-profile-information form')) {
        form.addEventListener('submit', event => {
            (event.submitter || form.querySelector('button[type="submit"]'))?.classList.add('is-submitting');
        });
    }
    window.addEventListener('pageshow', () => {
        profile.querySelectorAll('.is-submitting').forEach(button => button.classList.remove('is-submitting'));
    });
    if (matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)').matches) {
        for (const tile of profile.querySelectorAll('.customer-profile-action')) {
            tile.addEventListener('pointermove', event => {
                if (event.pointerType !== 'mouse' || document.documentElement.dataset.perf === 'lite') return;
                const { left, top } = tile.getBoundingClientRect();
                tile.style.setProperty('--profile-x', `${event.clientX - left}px`);
                tile.style.setProperty('--profile-y', `${event.clientY - top}px`);
            }, { passive: true });
        }
    }
}
