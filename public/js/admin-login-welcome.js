(() => {
    const overlay = document.querySelector('[data-admin-welcome]');
    if (!overlay) return;
    const dismiss = () => overlay.remove();
    overlay.querySelector('[data-welcome-dismiss]').addEventListener('click', dismiss);
    const steps = [...overlay.querySelectorAll('[data-welcome-step]')];
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const complete = () => {
        steps.forEach(step => step.classList.add('is-complete'));
        overlay.querySelector('[data-welcome-title]').textContent = 'Welcome, Admin';
        overlay.querySelector('[data-welcome-message]').textContent = 'Your workspace is ready.';
        overlay.classList.add('is-ready');
        setTimeout(dismiss, reduced ? 2000 : 1600);
    };
    if (reduced) complete();
    else {
        steps.forEach((step, index) => setTimeout(() => step.classList.add('is-complete'), 250 + index * 500));
        setTimeout(complete, 1750);
    }
})();
