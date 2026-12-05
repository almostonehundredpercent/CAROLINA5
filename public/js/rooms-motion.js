const motion = matchMedia('(prefers-reduced-motion: reduce)');
const hero = document.querySelector('.rooms-catalogue');
const results = hero?.nextElementSibling;

if (results && !motion.matches) {
    let origin;
    try {
        const key = hero.classList.contains('book-hero') ? 'carolina-public-origin' : 'carolina-rooms-arrival';
        origin = JSON.parse(sessionStorage.getItem(key));
        sessionStorage.removeItem(key);
    } catch { /* Fall back to the curtain. */ }
    const validOrigin = origin && (!origin.href || origin.href === location.href) && Date.now() - origin.at < 15000 &&
        [origin.x, origin.y].every(value => value >= 0 && value <= 1);
    const point = validOrigin ? `${origin.x * 100}% ${origin.y * 100}%` : null;
    hero.animate(
        point ? [{ clipPath: `circle(0% at ${point})` }, { clipPath: `circle(150% at ${point})` }]
            : [{ clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0)' }],
        { duration: 440, easing: 'cubic-bezier(.22,1,.36,1)' }
    );

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => {
            if (motion.matches || document.documentElement.classList.contains('rooms-page-swapping')) return;
            entries.filter(entry => entry.isIntersecting).forEach(({ target }, index) => {
                target.animate([
                    { opacity: 0, transform: 'perspective(600px) translateY(40px) rotateX(4deg)', filter: 'blur(8px)' },
                    { opacity: 1, transform: 'none', filter: 'none' }
                ], { duration: 420, delay: index * 85, fill: 'backwards', easing: 'ease-out' });
                target.querySelector('picture')?.animate([
                    { clipPath: 'inset(0 0 100% 0)', transform: 'scale(1.15)' },
                    { clipPath: 'inset(0)', transform: 'none' }
                ], { duration: 470, delay: index * 85, fill: 'backwards', easing: 'ease-out' });
                observer.unobserve(target);
            });
        }, { threshold: .12 });
        results.querySelectorAll('.rooms-page:first-child .rooms-card').forEach(card => observer.observe(card));
    }

    if (matchMedia('(hover: hover) and (pointer: fine)').matches) {
        results.querySelectorAll('.rooms-card').forEach(card => {
            let frame;
            card.addEventListener('pointermove', event => {
                if (motion.matches) return;
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(() => {
                    const bounds = card.getBoundingClientRect();
                    const x = Math.max(0, Math.min(1, (event.clientX - bounds.left) / bounds.width));
                    const y = Math.max(0, Math.min(1, (event.clientY - bounds.top) / bounds.height));
                    card.style.setProperty('--tilt-x', `${(0.5 - y) * 8}deg`);
                    card.style.setProperty('--tilt-y', `${(x - 0.5) * 8}deg`);
                    card.style.setProperty('--glow-x', `${x * 100}%`);
                    card.style.setProperty('--glow-y', `${y * 100}%`);
                });
            });
            card.addEventListener('pointerleave', () => cancelAnimationFrame(frame));
        });
    }
}
