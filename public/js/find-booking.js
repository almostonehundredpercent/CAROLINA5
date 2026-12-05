const scene = document.querySelector('.lookup-lobby');
if (scene) {
    const form = scene.querySelector('form');
    const button = form.querySelector('button');
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    let visible = true;
    const syncMotion = () => scene.classList.toggle('lookup-is-paused', document.hidden || !visible);
    scene.classList.add('lookup-is-visible');
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            syncMotion();
        }).observe(scene);
    }
    document.addEventListener('visibilitychange', syncMotion);
    syncMotion();

    let origin;
    try {
        const key = scene.matches('.sign-in-page') ? 'carolina-public-origin' : 'carolina-lookup-origin';
        origin = JSON.parse(sessionStorage.getItem(key));
        sessionStorage.removeItem(key);
    } catch { /* No saved origin: use the curtain. */ }
    if (!reduce.matches && scene.animate && !document.querySelector('#lookup-error, #signin-error')) {
        const valid = origin && (!origin.href || origin.href === location.href) && Date.now() - origin.at < 15000 &&
            [origin.x, origin.y].every(value => value >= 0 && value <= 1);
        const point = valid ? `${origin.x * 100}% ${origin.y * 100}%` : null;
        scene.animate(
            point ? [{ clipPath: `circle(0 at ${point})` }, { clipPath: `circle(150% at ${point})` }]
                : [{ clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0)' }],
            { duration: 450, easing: 'cubic-bezier(.22,1,.36,1)' }
        );
    }

    form.addEventListener('submit', () => {
        button.classList.add('is-submitting');
        button.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        button.classList.remove('is-submitting');
        button.removeAttribute('aria-busy');
    });

    if (matchMedia('(hover:hover) and (pointer:fine)').matches) {
        let x = 0, y = 0, aimX = 0, aimY = 0, frame = 0;
        const tick = () => {
            frame = 0;
            if (document.hidden || !visible || reduce.matches) return;
            x += (aimX - x) * .18;
            y += (aimY - y) * .18;
            scene.style.setProperty('--lookup-x', `${x * 9}px`);
            scene.style.setProperty('--lookup-y', `${y * 9}px`);
            scene.style.setProperty('--ring-x', `${x * -12}px`);
            scene.style.setProperty('--ring-y', `${y * -12}px`);
            if (Math.abs(aimX - x) + Math.abs(aimY - y) > .005) frame = requestAnimationFrame(tick);
        };
        scene.addEventListener('pointermove', event => {
            if (reduce.matches) return;
            const bounds = scene.getBoundingClientRect();
            aimX = 2 * (event.clientX - bounds.left) / bounds.width - 1;
            aimY = 2 * (event.clientY - bounds.top) / bounds.height - 1;
            if (!frame) frame = requestAnimationFrame(tick);
        });
        scene.addEventListener('pointerleave', () => {
            aimX = aimY = 0;
            if (!frame) frame = requestAnimationFrame(tick);
        });
        form.addEventListener('pointermove', event => {
            if (reduce.matches) return;
            const bounds = form.getBoundingClientRect();
            form.style.setProperty('--edge-x', `${100 * (event.clientX - bounds.left) / bounds.width}%`);
        });
        button.addEventListener('pointermove', event => {
            if (reduce.matches) return;
            const bounds = button.getBoundingClientRect();
            button.style.setProperty('--magnet-x', `${(event.clientX - bounds.left - bounds.width / 2) / bounds.width * 18}px`);
            button.style.setProperty('--magnet-y', `${(event.clientY - bounds.top - bounds.height / 2) / bounds.height * 10}px`);
        });
        button.addEventListener('pointerleave', () => {
            button.style.removeProperty('--magnet-x');
            button.style.removeProperty('--magnet-y');
        });
    }
}
