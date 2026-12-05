const motion = matchMedia('(prefers-reduced-motion: reduce)');
const precisePointer = matchMedia('(hover: hover) and (pointer: fine)');
const animations = new Set();
const priceRuns = new Map();
const hero = document.querySelector('#carolina-home-hero');
const tokens = getComputedStyle(hero);
const easing = tokens.getPropertyValue('--ease-out').trim();
const curtain = tokens.getPropertyValue('--ease-curtain').trim();

const animate = (element, frames, timing) => {
    if (motion.matches) return;
    const animation = element.animate(frames, timing);
    animations.add(animation);
    animation.finished.catch(() => {}).then(() => animations.delete(animation));
};

function revealHeading(heading) {
    if (!heading) return;
    let index = 0;
    const walker = document.createTreeWalker(heading, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    for (const node of nodes) {
        const words = document.createDocumentFragment();
        for (const match of node.data.matchAll(/\s+|\S+/g)) {
            if (!match[0].trim()) {
                words.append(match[0]);
                continue;
            }
            const mask = document.createElement('span');
            const word = document.createElement('span');
            mask.className = 'home-scene-word';
            word.textContent = match[0];
            mask.append(word);
            words.append(mask);
            animate(word, [{ transform: 'translateY(110%)' }, { transform: 'translateY(0)' }],
                { duration: 620, delay: Math.min(360, index++ * 68), easing, fill: 'backwards' });
        }
        node.replaceWith(words);
    }
}

function countPrice(card) {
    const original = card.querySelector('.home-room-price');
    if (!original) return;
    const currency = original.textContent.trim();
    const number = Number(currency.replace(/[^0-9]/g, ''));
    if (!Number.isFinite(number) || number <= 0) return;
    const counter = document.createElement('span');
    counter.className = 'home-price-animated';
    counter.setAttribute('aria-hidden', 'true');
    const value = document.createElement('span');
    value.className = 'home-price-value';
    value.append(...original.childNodes);
    original.append(value, counter);
    const finish = () => {
        value.classList.remove('is-counting');
        counter.remove();
    };
    value.classList.add('is-counting');
    counter.textContent = '₱0';
    const format = new Intl.NumberFormat('en-PH');
    const start = performance.now();
    const tick = time => {
        const amount = Math.min(1, (time - start) / 650);
        if (motion.matches || amount >= 1) {
            finish();
            priceRuns.delete(counter);
            return;
        }
        counter.textContent = '₱' + format.format(Math.round(number * (1 - (1 - amount) ** 3)));
        priceRuns.set(counter, { frame: requestAnimationFrame(tick), finish });
    };
    priceRuns.set(counter, { frame: requestAnimationFrame(tick), finish });
}

const groups = document.querySelectorAll('.ber-promo-home, .home-rooms, .home-lookup, .home-benefits, .home-location, .home-reviews');
const cards = '.room-card, .benefit-grid > div, .home-review-card, .empty-state, .booking-location-copy';
const observer = new IntersectionObserver(entries => {
    for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        const element = entry.target;
        observer.unobserve(element);
        if (motion.matches) continue;
        if (element.matches(cards)) {
            const parent = element.parentElement;
            const index = [...parent.children].indexOf(element);
            const delay = Math.min(index % 3, 2) * 90;
            if (element.matches('.booking-location-copy')) {
                animate(element, [{ transform: 'translateY(24px)', opacity: 0 }, { transform: 'none', opacity: 1 }],
                    { duration: 560, easing: 'ease-out', fill: 'backwards' });
            } else {
                animate(element, [
                    { transform: 'perspective(900px) translateY(40px) rotateX(5deg)', opacity: 0, filter: 'blur(8px)' },
                    { transform: 'none', opacity: 1, filter: 'none' },
                ], { duration: 590, delay, easing, fill: 'backwards' });
            }
            const photo = element.querySelector('picture');
            if (photo) {
                animate(photo, [{ clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0)' }],
                    { duration: 740, delay, easing: curtain, fill: 'backwards' });
                animate(photo.querySelector('img'), [{ transform: 'scale(1.15)' }, { transform: 'scale(1)' }],
                    { duration: 950, delay, easing: 'ease-out', fill: 'backwards' });
                countPrice(element);
            }
        } else {
            revealHeading(element.querySelector('h2'));
            if (element.matches('.ber-promo-home')) element.classList.add('home-glow-active');
        }
    }
}, { threshold: .15 });
groups.forEach(group => {
    observer.observe(group);
    group.querySelectorAll(cards).forEach(card => observer.observe(card));
});

const promo = document.querySelector('.ber-promo-home');
if (promo) {
    const marble = new URL('../images/promo/marble.webp', import.meta.url);
    let requested = false;
    new IntersectionObserver(([entry]) => {
        promo.classList.toggle('promo-in-view', entry.isIntersecting);
        if (!entry.isIntersecting || requested) return;
        requested = true;
        const image = new Image();
        image.src = marble.href;
        image.decode().then(() => {
            promo.style.setProperty('--promo-marble', `url("${marble.href}")`);
            promo.classList.add('promo-marble-ready');
        }).catch(() => {});
    }).observe(promo);
}

let tilted;
let pointerFrame;
let pointerEvent;
function clearTilt() {
    if (!tilted) return;
    tilted.classList.remove('home-scene-tilt');
    tilted.style.removeProperty('transform');
    tilted = undefined;
}

const hoverCards = '.home-rooms .room-card, .home-benefits .benefit-grid > div, .home-reviews .home-review-card';
document.addEventListener('pointermove', event => {
    if (!precisePointer.matches || motion.matches || event.pointerType !== 'mouse') return;
    const card = event.target.closest(hoverCards);
    if (card !== tilted) {
        clearTilt();
        tilted = card || undefined;
    }
    if (!tilted) return;
    pointerEvent = event;
    if (pointerFrame) return;
    pointerFrame = requestAnimationFrame(() => {
        pointerFrame = undefined;
        if (!tilted || motion.matches) return;
        const rect = tilted.getBoundingClientRect();
        const x = Math.max(0, Math.min(1, (pointerEvent.clientX - rect.left) / rect.width));
        const y = Math.max(0, Math.min(1, (pointerEvent.clientY - rect.top) / rect.height));
        tilted.classList.add('home-scene-tilt');
        const dx = x - .5;
        const dy = y - .5;
        const scale = 4 / Math.max(.5, Math.hypot(dx, dy));
        tilted.style.setProperty('--home-hover-x', `${dx * 100}%`);
        tilted.style.setProperty('--home-hover-y', `${dy * 100}%`);
        tilted.style.transform = `perspective(900px) rotateX(${-dy * scale}deg) rotateY(${dx * scale}deg)`;
    });
}, { passive: true });
document.documentElement.addEventListener('pointerleave', clearTilt);
window.addEventListener('blur', clearTilt);
window.addEventListener('scroll', clearTilt, { passive: true });

const search = document.querySelector('.home-booking-search');
if (search && !motion.matches) {
    hero.addEventListener('carolina:hero-intro-complete', () => {
        if (motion.matches || search.contains(document.activeElement)) return;
        if (search.getBoundingClientRect().bottom < 0) return;
        animate(search, [{ transform: 'translateY(24px)', opacity: .72 },
            { transform: 'translateY(-4px)', opacity: 1, offset: .74 }, { transform: 'translateY(0)', opacity: 1 }],
        { duration: 560, easing });
    }, { once: true });
}
motion.addEventListener('change', () => {
    if (!motion.matches) return;
    animations.forEach(animation => animation.cancel());
    for (const { frame, finish } of priceRuns.values()) {
        cancelAnimationFrame(frame);
        finish();
    }
    priceRuns.clear();
    clearTilt();
});
