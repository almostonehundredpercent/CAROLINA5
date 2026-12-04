const footer = document.querySelector('.footer-spotlight');

if (footer && 'IntersectionObserver' in window) {
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
    const sweepDuration = 6000;
    let visible = false;
    let frame;
    let previousTime;
    let elapsed = 0;
    let position = 88;
    let pointer;

    function tick(time) {
        const delta = previousTime === undefined ? 0 : Math.min(time - previousTime, 50);
        previousTime = time;
        elapsed += delta;

        const sweepProgress = Math.min(1, elapsed / sweepDuration);
        const sweep = 88 - 66 * (.5 - Math.cos(sweepProgress * Math.PI) / 2);
        const idle = 30 - 8 * Math.cos((elapsed - sweepDuration) * Math.PI / 14000);
        const target = elapsed < sweepDuration ? sweep : pointer ?? idle;
        position += (target - position) * (1 - Math.exp(-delta / 180));
        footer.style.setProperty('--spot-position', position.toFixed(3) + '%');
        frame = requestAnimationFrame(tick);
    }

    function syncMotion() {
        const active = visible && !document.hidden && !reducedMotion.matches;
        footer.classList.toggle('is-visible', active);
        if (active) {
            footer.classList.add('is-revealed');
            if (frame === undefined) frame = requestAnimationFrame(tick);
            return;
        }
        if (frame !== undefined) cancelAnimationFrame(frame);
        frame = previousTime = pointer = undefined;
        if (reducedMotion.matches) footer.style.removeProperty('--spot-position');
    }

    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        syncMotion();
    }).observe(footer);

    footer.addEventListener('pointermove', event => {
        if (!visible || reducedMotion.matches || !finePointer.matches || event.pointerType !== 'mouse') return;
        const bounds = footer.getBoundingClientRect();
        pointer = 88 - 66 * Math.max(0, Math.min(1, (event.clientX - bounds.left) / bounds.width));
    }, { passive: true });
    footer.addEventListener('pointerleave', () => { pointer = undefined; });
    reducedMotion.addEventListener('change', syncMotion);
    document.addEventListener('visibilitychange', syncMotion);
}
