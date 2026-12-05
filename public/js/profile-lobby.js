const profile = document.querySelector('.profile-lobby');
if (profile) {
    const tabs = profile.querySelector('.customer-profile-tabs');
    const links = tabs.querySelectorAll('a');
    const measure = () => {
        const active = tabs.querySelector('[aria-selected="true"], [aria-current="page"]');
        if (!active || !active.offsetWidth) return;
        tabs.style.setProperty('--tab-x', `${active.offsetLeft - 4}px`);
        tabs.style.setProperty('--tab-w', `${active.offsetWidth}px`);
        tabs.classList.add('is-measured');
    };
    measure();
    requestAnimationFrame(() => requestAnimationFrame(() => tabs.classList.add('is-ready')));
    document.fonts?.ready.then(measure);
    new MutationObserver(measure).observe(tabs, {
        subtree: true, attributes: true, attributeFilter: ['aria-current','aria-selected']
    });
    if ('ResizeObserver' in window) {
        const resize = new ResizeObserver(measure);
        resize.observe(tabs);
        links.forEach(link => resize.observe(link));
    }
    for (const form of profile.querySelectorAll('.customer-profile-information form')) {
        form.addEventListener('submit', event => {
            (event.submitter || form.querySelector('button[type="submit"]'))?.classList.add('is-submitting');
        });
    }
    window.addEventListener('pageshow', () => {
        profile.querySelectorAll('.is-submitting').forEach(button => button.classList.remove('is-submitting'));
    });
}
