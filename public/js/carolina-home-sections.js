const motion = matchMedia('(prefers-reduced-motion: reduce)');
const precisePointer = matchMedia('(hover: hover) and (pointer: fine)');
const animations = new Set();
const priceRuns = new Map();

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
                { duration: 620, delay: Math.min(360, index++ * 68), easing: 'cubic-bezier(.2,.75,.2,1)', fill: 'backwards' });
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
    original.append(counter);
    const format = new Intl.NumberFormat('en-PH');
    const start = performance.now();
    const tick = time => {
        const amount = Math.min(1, (time - start) / 650);
        if (motion.matches || amount >= 1) {
            counter.remove();
            priceRuns.delete(counter);
            return;
        }
        counter.textContent = '₱' + format.format(Math.round(number * (1 - (1 - amount) ** 3)));
        priceRuns.set(counter, requestAnimationFrame(tick));
    };
    priceRuns.set(counter, requestAnimationFrame(tick));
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
                ], { duration: 590, delay, easing: 'cubic-bezier(.2,.75,.25,1)', fill: 'backwards' });
            }
            const photo = element.querySelector('picture');
            if (photo) {
                animate(photo, [{ clipPath: 'inset(0 0 100% 0)' }, { clipPath: 'inset(0)' }],
                    { duration: 740, delay, easing: 'cubic-bezier(.77,0,.18,1)', fill: 'backwards' });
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
        tilted.style.setProperty('--home-hover-x', `${x * 100}%`);
        tilted.style.setProperty('--home-hover-y', `${y * 100}%`);
        tilted.style.transform = `perspective(900px) rotateX(${(0.5 - y) * 8}deg) rotateY(${(x - 0.5) * 8}deg)`;
    });
}, { passive: true });
document.documentElement.addEventListener('pointerleave', clearTilt);
window.addEventListener('blur', clearTilt);
window.addEventListener('scroll', clearTilt, { passive: true });

const search = document.querySelector('.home-booking-search');
if (search && !motion.matches) {
    setTimeout(() => {
        if (search.contains(document.activeElement) || search.getBoundingClientRect().top >= window.innerHeight) return;
        animate(search, [{ transform: 'translateY(24px)', opacity: .72 },
            { transform: 'translateY(-4px)', opacity: 1, offset: .74 }, { transform: 'translateY(0)', opacity: 1 }],
        { duration: 560, easing: 'cubic-bezier(.2,.75,.25,1)' });
    }, 1800);
}
motion.addEventListener('change', () => {
    if (!motion.matches) return;
    animations.forEach(animation => animation.cancel());
    for (const [counter, frame] of priceRuns) {
        cancelAnimationFrame(frame);
        counter.remove();
    }
    priceRuns.clear();
    clearTilt();
});
