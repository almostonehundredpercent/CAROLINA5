const hero = document.querySelector('.public-lobby-hero');
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
if (hero && !reduced.matches) {
    const content = hero.nextElementSibling;
    let origin;
    try {
        origin = JSON.parse(sessionStorage.getItem('carolina-public-origin'));
        sessionStorage.removeItem('carolina-public-origin');
    } catch { /* Use the curtain when storage is unavailable. */ }
    const valid = origin?.href === location.href && Date.now() - origin.at < 15000 &&
        [origin.x, origin.y].every(value => value >= 0 && value <= 1);
    const point = valid ? `${origin.x * 100}% ${origin.y * 100}%` : null;
    hero.animate?.(point
        ? [{ clipPath:`circle(0 at ${point})` },{ clipPath:`circle(150% at ${point})` }]
        : [{ clipPath:'inset(0 0 100% 0)' },{ clipPath:'inset(0)' }],
    { duration:460, easing:'cubic-bezier(.22,1,.36,1)' });

    let onScreen = true;
    const pause = () => hero.classList.toggle('is-paused', !onScreen || document.hidden);
    document.addEventListener('visibilitychange', pause);
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            onScreen = entry.isIntersecting;
            pause();
        }).observe(hero);
        const reveals = new IntersectionObserver(entries => {
            if (reduced.matches) return;
            entries.filter(entry => entry.isIntersecting).forEach(({ target }, index) => {
                const method = target.matches('.contact-method-card');
                const map = target.matches('.booking-location');
                const voucher = target.matches('.lobby-voucher');
                target.animate?.([
                    { opacity:0, filter:'blur(8px)', clipPath:voucher ? 'inset(0 25% 0 0)' : 'inset(0)',
                        transform:method ? 'translateX(-22px)' : map ? 'scale(.98)' : 'perspective(700px) translateY(40px) rotateX(4deg)' },
                    { opacity:1, transform:'none', filter:'none', clipPath:'inset(0)' }
                ], { duration:460, delay:index * 85, fill:'backwards', easing:'ease-out' });
                target.querySelector('.about-feature-number')?.animate([
                    { opacity:0, transform:'perspective(350px) rotateX(-55deg)' },{ opacity:1, transform:'none' }
                ], { duration:430, delay:100 + index * 85, fill:'backwards', easing:'ease-out' });
                if (target.matches('a[href^="tel:"]')) target.querySelector('.contact-method-icon')?.animate([
                    { transform:'scale(1)' },{ transform:'scale(1.13)' },{ transform:'scale(1)' }
                ],{ duration:550, delay:120 });
                reveals.unobserve(target);
            });
        }, { threshold:.1 });
        content?.querySelectorAll('.about-intro,.about-feature-card,.about-visit-card,.contact-method-card,.contact-address-card,.booking-location').forEach(element => reveals.observe(element));
    }
    if (matchMedia('(hover:hover) and (pointer:fine)').matches) {
        const follow = (element, move, reset) => {
            let pending;
            element.addEventListener('pointermove', event => {
                if (reduced.matches || document.hidden) return;
                cancelAnimationFrame(pending);
                pending = requestAnimationFrame(() => {
                    const box = element.getBoundingClientRect();
                    move((event.clientX - box.left) / box.width, (event.clientY - box.top) / box.height);
                });
            });
            element.addEventListener('pointerleave', () => {
                cancelAnimationFrame(pending);
                reset?.();
            });
        };
        follow(hero, (x,y) => {
            hero.style.setProperty('--lobby-x', `${(x - .5) * 16}px`);
            hero.style.setProperty('--lobby-y', `${(y - .5) * 16}px`);
        });
        content?.querySelectorAll('.about-feature-card,a.contact-method-card').forEach(card => follow(card, (x,y) => {
            card.style.setProperty('--glow-x', `${x * 100}%`);
            card.style.setProperty('--glow-y', `${y * 100}%`);
            card.style.setProperty('--tilt-x', `${(.5 - y) * 7}deg`);
            card.style.setProperty('--tilt-y', `${(x - .5) * 7}deg`);
        }));
        content?.querySelectorAll('.button:not(.button-outline)').forEach(button => follow(button, (x,y) => {
            button.style.setProperty('--magnet-x', `${(x - .5) * 14}px`);
            button.style.setProperty('--magnet-y', `${(y - .5) * 9}px`);
        }, () => {
            button.style.removeProperty('--magnet-x');
            button.style.removeProperty('--magnet-y');
        }));
    }
}
