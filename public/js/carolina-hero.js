const hero = document.querySelector('#carolina-home-hero');

const phoneHero = matchMedia('(max-width: 767px)');
const liteHero = () => phoneHero.matches && document.documentElement.dataset.perf === 'lite';

if (hero && !liteHero()) {
    const stage = hero.querySelector('.carolina-hero-stage');
    const copy = hero.querySelector('.carolina-hero-copy');
    const controls = hero.querySelector('.carolina-hero-controls');
    const dots = [...controls.querySelectorAll('[data-hero-dot]')];
    const pause = controls.querySelector('[data-hero-pause]');
    const book = hero.querySelector('.carolina-hero-book');
    const easing = getComputedStyle(hero).getPropertyValue('--ease-out').trim();
    const curtain = getComputedStyle(hero).getPropertyValue('--ease-curtain').trim();
    const reduce = matchMedia('(prefers-reduced-motion: reduce)');
    const pointer = matchMedia('(hover: hover) and (pointer: fine)');
    const frames = Array.from({ length: 65 }, (_, end) => ({
        clipPath: 'polygon(50% 50%, ' + Array.from({ length: end + 1 }, (_, step) => {
            const a = step * Math.PI / 32;
            return `${50 + Math.sin(a) * 72}% ${50 - Math.cos(a) * 72}%`;
        }).join(', ') + (end === 0 ? ', 50% -22%' : '') + ')',
    }));
    const interval = 7000;
    const transition = 1200;
    const images = new Map([[0, Promise.resolve(stage.querySelector('[data-hero-slide]'))]]);
    const holds = new Set();
    const intro = [];
    let active = 0;
    let remaining = interval;
    let started;
    let timer;
    let ring;
    let switching = false;
    let inView = true;
    let routePending = false;
    let swipe;

    controls.hidden = false;

    function load(index) {
        if (images.has(index)) return images.get(index);
        const slide = hero.querySelector(`[data-hero-template="${index}"]`).content.firstElementChild.cloneNode(true);
        const image = slide.querySelector('img');
        const request = new Promise((resolve, reject) => {
            image.addEventListener('load', () => resolve(slide), { once: true });
            image.addEventListener('error', reject, { once: true });
            stage.append(slide);
            if (image.complete && image.naturalWidth) resolve(slide);
        }).catch(error => {
            images.delete(index);
            slide.remove();
            throw error;
        });
        images.set(index, request);
        return request;
    }

    function stopClock() {
        if (timer === undefined) return;
        clearTimeout(timer);
        timer = undefined;
        remaining = Math.max(0, remaining - (performance.now() - started));
        ring?.pause();
    }

    function schedule() {
        if (switching || liteHero() || reduce.matches || holds.size || !inView || document.hidden || timer !== undefined) return;
        started = performance.now();
        ring?.play();
        timer = setTimeout(() => {
            timer = undefined;
            void go((active + 1) % dots.length);
        }, remaining);
    }

    function resetClock() {
        ring?.cancel();
        remaining = interval;
        if (reduce.matches) return;
        ring = dots[active].querySelector('svg').animate(frames, { duration: interval, fill: 'both' });
        ring.pause();
        ring.currentTime = 0;
    }

    async function go(index) {
        if (switching || liteHero() || index === active) return;
        switching = true;
        stopClock();
        try {
            const [old, next] = await Promise.all([load(active), load(index)]);
            old.classList.remove('is-current');
            next.classList.add('is-current');
            if (!reduce.matches) {
                old.classList.add('is-outgoing');
                next.classList.add('is-revealing', 'is-drifting');
            }
            dots[active].setAttribute('aria-pressed', 'false');
            active = index;
            dots[active].setAttribute('aria-pressed', 'true');
            if (!reduce.matches) await new Promise(resolve => setTimeout(resolve, transition));
            old.classList.remove('is-outgoing', 'is-drifting');
            next.classList.remove('is-revealing');
        } catch {
            // Keep the current photo usable if an alternate fails to load.
        } finally {
            switching = false;
            resetClock();
            schedule();
        }
    }

    function hold(name, value) {
        if (value) holds.add(name);
        else holds.delete(name);
        if (holds.size) stopClock();
        else schedule();
    }

    dots.forEach((dot, index) => dot.addEventListener('click', () => void go(index)));
    pause.addEventListener('click', () => {
        const paused = !holds.has('manual');
        pause.setAttribute('aria-pressed', String(paused));
        pause.setAttribute('aria-label', paused ? 'Resume slideshow' : 'Pause slideshow');
        pause.firstElementChild.textContent = paused ? '▶' : 'Ⅱ';
        hold('manual', paused);
    });
    hero.addEventListener('pointerenter', event => { if (event.pointerType === 'mouse') hold('pointer', true); });
    hero.addEventListener('pointerleave', () => hold('pointer', false));
    hero.addEventListener('focusin', () => hold('focus', true));
    hero.addEventListener('focusout', event => { if (!hero.contains(event.relatedTarget)) hold('focus', false); });
    hero.addEventListener('touchstart', event => {
        if (event.target.closest('a, button') || event.touches.length !== 1) return;
        const touch = event.touches[0];
        swipe = [touch.clientX, touch.clientY];
    }, { passive: true });
    hero.addEventListener('touchcancel', () => { swipe = undefined; });
    hero.addEventListener('touchend', event => {
        if (!swipe) return;
        const touch = event.changedTouches[0];
        const dx = touch.clientX - swipe[0];
        const dy = touch.clientY - swipe[1];
        swipe = undefined;
        if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.5) void go((active + (dx < 0 ? 1 : 2)) % 3);
    }, { passive: true });

    new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        if (inView) schedule();
        else stopClock();
    }).observe(hero);
    document.addEventListener('visibilitychange', () => document.hidden ? stopClock() : schedule());

    const rise = (node, delay, distance = 24, duration = 680) => {
        if (!node) return;
        intro.push(node.animate([{ transform: `translateY(${distance}px)`, opacity: 0 },
            { transform: 'none', opacity: 1 }], { duration, delay, easing, fill: 'backwards' }));
    };

    function playIntro() {
        rise(document.querySelector('.nav--over-hero'), 0, -18, 650);
        const eyebrow = copy.querySelector('.eyebrow');
        intro.push(eyebrow.animate([{ transform: 'scaleX(1.27)', opacity: 0, transformOrigin: 'left' },
            { transform: 'scaleX(1)', opacity: 1, transformOrigin: 'left' }], { delay: 160, duration: 630, fill: 'backwards' }));
        copy.querySelectorAll('.carolina-hero-mask > *').forEach((word, index) => {
            intro.push(word.animate([{ transform: 'translateY(110%)' }, { transform: 'translateY(0)' }],
                { delay: index === 2 ? 520 : 300 + index * 80, duration: 700, easing, fill: 'backwards' }));
        });
        const accent = copy.querySelector('.carolina-hero-shimmer');
        intro.push(accent.animate([
            { clipPath: 'polygon(-35% 0, 0 0, -12% 100%, -47% 100%)', opacity: 0 },
            { clipPath: 'polygon(35% 0, 70% 0, 58% 100%, 23% 100%)', opacity: .9 },
            { clipPath: 'polygon(110% 0, 145% 0, 133% 100%, 98% 100%)', opacity: 0 },
        ], { delay: 890, duration: 680 }));
        rise(copy.querySelector('.carolina-hero-description'), 720);
        rise(copy.querySelector('.carolina-hero-actions'), 840);
        rise(copy.querySelector('.home-hero-details'), 970);
        const stats = [...copy.querySelectorAll('[data-hero-count]')];
        const start = performance.now();
        function count(time) {
            const t = reduce.matches ? 1 : Math.max(0, Math.min(1, (time - start - 970) / 820));
            stats.forEach(stat => {
                const end = Number(stat.dataset.heroCount);
                stat.textContent = (end * (1 - (1 - t) ** 3)).toFixed(Number.isInteger(end) ? 0 : 1);
            });
            if (t < 1) requestAnimationFrame(count);
        }
        requestAnimationFrame(count);
        Promise.allSettled(intro.map(animation => animation.finished)).then(() => {
            hero.dispatchEvent(new Event('carolina:hero-intro-complete'));
        });
    }

    let raf;
    let targetX = 0, targetY = 0, targetScroll = 0;
    let x = 0, y = 0, scroll = 0;
    const lerp = (a, b) => Math.abs(b - a) < .08 ? b : a + (b - a) * .14;
    function render() {
        raf = undefined;
        if (liteHero() || reduce.matches || !inView) return;
        x = lerp(x, targetX);
        y = lerp(y, targetY);
        scroll = lerp(scroll, targetScroll);
        const progress = Math.min(1, scroll / hero.offsetHeight);
        hero.style.setProperty('--hero-x', `${x}px`);
        hero.style.setProperty('--hero-y', `${y}px`);
        hero.style.setProperty('--hero-scroll', `${scroll * .4}px`);
        hero.style.setProperty('--hero-scroll-scale', 1 + progress * .06);
        hero.style.setProperty('--hero-copy-y', `${-progress * 64}px`);
        hero.style.setProperty('--hero-copy-opacity', 1 - progress * .05);
        if (x !== targetX || y !== targetY || scroll !== targetScroll) queue();
    }
    function queue() {
        if (!liteHero() && !reduce.matches && inView && raf === undefined) raf = requestAnimationFrame(render);
    }
    window.addEventListener('scroll', () => {
        targetScroll = Math.min(scrollY, hero.offsetHeight);
        queue();
    }, { passive: true });
    hero.addEventListener('pointermove', event => {
        if (!pointer.matches || event.pointerType !== 'mouse' || reduce.matches) return;
        const bounds = hero.getBoundingClientRect();
        targetX = (event.clientX / bounds.width - .5) * 24;
        targetY = ((event.clientY - bounds.top) / bounds.height - .5) * 18;
        queue();
    });
    hero.addEventListener('pointerleave', () => { targetX = targetY = 0; queue(); });

    book.addEventListener('pointermove', event => {
        if (!pointer.matches || event.pointerType !== 'mouse' || reduce.matches) return;
        const r = book.getBoundingClientRect();
        book.style.translate = `${Math.max(-12, Math.min(12, (event.clientX - r.left - r.width / 2) * .17))}px ${Math.max(-9, Math.min(9, (event.clientY - r.top - r.height / 2) * .2))}px`;
    });
    book.addEventListener('pointerleave', () => { book.style.translate = ''; });
    book.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || reduce.matches || liteHero()) return;
        event.preventDefault();
        if (routePending) return;
        routePending = true;
        const r = book.getBoundingClientRect();
        const point = `${r.left + r.width / 2}px ${r.top + r.height / 2}px`;
        const cover = document.createElement('div');
        cover.className = 'carolina-hero-route';
        cover.setAttribute('aria-hidden', 'true');
        document.body.append(cover);
        const animation = cover.animate([{ clipPath: `circle(0 at ${point})` },
            { clipPath: `circle(150vmax at ${point})` }], { duration: 420, easing: curtain, fill: 'both' });
        animation.finished.catch(() => {}).then(() => location.assign(book.href));
    });
    window.addEventListener('pageshow', () => {
        document.querySelector('.carolina-hero-route')?.remove();
        routePending = false;
    });

    function motionChanged() {
        stopClock();
        pause.hidden = reduce.matches;
        if (reduce.matches) {
            intro.forEach(animation => animation.cancel());
            book.style.translate = '';
            stage.querySelectorAll('.is-drifting').forEach(slide => slide.classList.remove('is-drifting'));
        } else stage.querySelector('.is-current')?.classList.add('is-drifting');
        resetClock();
        schedule();
    }
    reduce.addEventListener('change', motionChanged);
    new MutationObserver(() => {
        if (!liteHero()) return;
        stopClock();
        ring?.cancel();
        intro.forEach(animation => animation.cancel());
        stage.querySelectorAll('[data-hero-slide]').forEach(slide => {
            if (slide.dataset.heroSlide === '0') {
                slide.classList.add('is-current');
                slide.classList.remove('is-outgoing', 'is-revealing', 'is-drifting');
            } else slide.remove();
        });
    }).observe(document.documentElement, { attributes: true, attributeFilter: ['data-perf'] });
    if (!reduce.matches) playIntro();
    motionChanged();
}
