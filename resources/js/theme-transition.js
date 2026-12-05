import '../css/theme-transition.css';

const root = document.documentElement;
const ease = 'cubic-bezier(.65,0,.2,1)';
const ns = 'http://www.w3.org/2000/svg';
let current;
let id = 0;

function svg(tag, attrs) {
    const el = document.createElementNS(ns, tag);
    for (const [name, value] of Object.entries(attrs)) el.setAttribute(name, value);
    return el;
}

function smooth(points) {
    return points.reduce((path, [x,y], i) => {
        if (!i) return `M${x} ${y}`;
        if (i === points.length - 1) return `${path} L${x} ${y}`;
        const [nx,ny] = points[i + 1];
        return `${path} Q${x} ${y} ${(x+nx)/2} ${(y+ny)/2}`;
    }, '');
}

export async function switchTheme(nextTheme, originEl, applyTheme = () => {
    root.classList.toggle('dark-mode', nextTheme === 'dark');
}) {
    current?.stop();
    const dark = nextTheme === 'dark';
    const lite = root.dataset.perf === 'lite' && !document.querySelector('.admin-shell');
    const reduced = root.dataset.motion === 'reduced' || matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced || document.hidden || !originEl?.animate || (lite && !document.startViewTransition)) {
        applyTheme();
        return;
    }

    const rect = originEl.getBoundingClientRect();
    const x = rect.left + rect.width / 2, y = rect.top + rect.height / 2;
    const r = Math.ceil(Math.hypot(Math.max(x, innerWidth-x), Math.max(y, innerHeight-y))) + 2;
    const phone = matchMedia('(max-width:767px)').matches;
    const wait = [], animations = [];
    let applied = false, stopped = false, transition, layer;
    const apply = () => { if (!applied) { applied = true; applyTheme(); } };
    const updateBrowserChrome = () => {
        root.style.colorScheme = dark ? 'dark' : 'light';
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.content = getComputedStyle(root).getPropertyValue('--bg').trim() || (dark ? '#140a08' : '#f7efe6');
    };
    const stop = () => {
        if (stopped) return;
        stopped = true;
        transition?.skipTransition();
        for (const animation of animations) animation.cancel();
        layer?.remove();
        delete originEl.dataset.themePending;
        delete root.dataset.themeWave;
        if (current?.stop === stop) current = undefined;
        apply();
        updateBrowserChrome();
    };
    current = { stop };
    originEl.dataset.themePending = nextTheme;
    root.dataset.themeWave = '';
    const run = (el, keyframes, options) => {
        const animation = el.animate(keyframes, options);
        animations.push(animation);
        wait.push(animation.finished.catch(() => {}));
        return animation;
    };
    const div = (name, style = {}) => {
        const el = document.createElement('div');
        el.className = `theme-wave-${name}`;
        Object.assign(el.style, style);
        layer.append(el);
        return el;
    };
    const circle = size => `circle(${size}px at ${x}px ${y}px)`;
    const cancelHidden = () => { if (document.hidden) stop(); };
    document.addEventListener('visibilitychange', cancelHidden);
    try {
        if (!lite) {
            layer = document.createElement('div');
            layer.className = 'theme-wave-fx';
            layer.setAttribute('aria-hidden', 'true');
            document.body.append(layer);
            const pulse = div('ring', { left: `${x-22}px`, top: `${y-22}px`, width: '44px', height: '44px' });
            run(pulse, [{ opacity: .7, transform: 'scale(.7)' }, { opacity: 0, transform: 'scale(1.5)' }], { duration: 280 });
            const icon = originEl.querySelector('svg');
            if (icon) run(icon, [{ transform: 'rotate(-25deg) scale(.8)' }, { transform: 'none' }], { duration: 280, easing: 'ease-out' });
            if (/Android/i.test(navigator.userAgent)) navigator.vibrate?.(12);
            const art = svg('svg', { class: 'theme-wave-veins', width: 2*r, height: 2*r, viewBox: `${-r} ${-r} ${2*r} ${2*r}` });
            Object.assign(art.style, { left: `${x-r}px`, top: `${y-r}px`, transform: `rotate(${Math.random()*360}deg)` });
            const gradient = svg('linearGradient', { id: `theme-gold-${++id}`, x2: '100%', y2: '100%' });
            gradient.append(svg('stop', { 'stop-color': '#f0a020' }), svg('stop', { offset: '100%', 'stop-color': '#d48400' }));
            const defs = svg('defs', {});
            defs.append(gradient);
            art.append(defs);
            layer.append(art);
            const draw = (points, delay, branch) => {
                const copies = [...(phone ? [] : [[5,.25,`url(#${gradient.id})`,0]]), [branch ? 1.6 : 2.5,.95,`url(#${gradient.id})`,0], [.65,.65,'#ffe6a5',1]];
                for (const [width, opacity, stroke, offset] of copies) {
                    const path = svg('path', { d: smooth(points), fill: 'none', stroke, 'stroke-width': width, 'stroke-linecap': 'round', 'vector-effect': 'non-scaling-stroke', 'pathLength': 1, 'stroke-dasharray': 1, 'stroke-dashoffset': 1, opacity, transform: `translate(0 ${offset})` });
                    art.append(path);
                    run(path, [{ strokeDashoffset: 1 }, { strokeDashoffset: 0 }], { delay, duration: branch ? 300 : 360, easing: 'ease-out', fill: 'forwards' });
                    run(path, [{ opacity, strokeWidth: width }, { opacity: 0, strokeWidth: width*2.2 }], { delay: phone ? 820 : 900, duration: phone ? 300 : 400, fill: 'forwards' });
                }
            };
            const count = phone ? 6 : 9;
            for (let i=0;i<count;i++) {
                const angle = i/count*Math.PI*2 + (Math.random()-.5)*.2;
                const points = [[0,0]];
                const segments = 6+Math.floor(Math.random()*3);
                for (let j=1;j<=segments;j++) {
                    const a = angle + (Math.random()-.5)*.628;
                    const [px,py] = points[j-1];
                    const length = r*1.18/segments;
                    points.push([px+Math.cos(a)*length,py+Math.sin(a)*length]);
                }
                draw(points,60+i*25,false);
                for (const [j, side] of [[2,-1],[4,1]]) {
                    const [sx,sy] = points[j];
                    const len = r*(.4+Math.random()*.2);
                    draw([[sx,sy], ...Array.from({length:4}, (_,k) => {
                        const a = angle+side*.61+(Math.random()-.5)*.25;
                        return [sx+Math.cos(a)*len*(k+1)/4,sy+Math.sin(a)*len*(k+1)/4];
                    })],220+i*8,true);
                }
            }
            const beat = div('beat', { background: dark
                ? 'radial-gradient(transparent 35%, rgba(10,5,4,.55))'
                : `radial-gradient(circle at ${x}px ${y}px, rgba(255,236,190,.35), transparent 70%)` });
            run(beat, [{ opacity: 0 }, { opacity: 1 }, { opacity: 0 }], { delay: 310, duration: 360 });
            if (!dark) run(div('band'), [{ opacity: 0, transform: 'translateX(-55%)' }, { opacity: .23 }, { opacity: 0, transform: 'translateX(55%)' }], { delay: 700, duration: 500 });
            const visible = el => {
                const box = el.getBoundingClientRect();
                return box.width && box.height && box.bottom > 0 && box.right > 0 && box.top < innerHeight && box.left < innerWidth;
            };
            const cards = [...document.querySelectorAll('.room-card,.booking-summary,.booking-form,.auth-card,.lookup-card,.benefit-card')].filter(visible).slice(0,phone ? 8 : 14);
            cards.forEach(card => {
                const box = card.getBoundingClientRect();
                const line = div('hairline', { left: `${box.left}px`, top: `${box.top}px`, width: `${box.width}px`, height: `${box.height}px`, border: '1px solid #edaa44', borderRadius: getComputedStyle(card).borderRadius, opacity: 0 });
                run(line, [{ opacity: 0 }, { opacity: .7, transform: 'translateY(-2px)' }, { opacity: 0, transform: 'none' }], { delay: 300 + 380*Math.min(1,Math.hypot(box.x-x,box.y-y)/r), duration: 240 });
            });
            if (dark) [...document.querySelectorAll('.brand-logo,.is-current .carolina-hero-light')].filter(visible).slice(0,3).forEach((el,i) => {
                const b = el.getBoundingClientRect();
                const glow = div('beat', { inset: 'auto', left: `${b.left}px`, top: `${b.top}px`, width: `${b.width}px`, height: `${b.height}px`, background: 'radial-gradient(ellipse,rgba(255,183,67,.38),transparent 72%)' });
                run(glow,[{opacity:0},{opacity:1},{opacity:.84},{opacity:0}],{delay:700+i*70,duration:phone?360:520});
            });
        }

        function ring(delay) {
            const edge = div('ring', { left: `${x-r}px`, top: `${y-r}px`, width: `${2*r}px`, height: `${2*r}px` });
            run(edge, [{ transform: 'scale(0)', opacity: .9 }, { transform: 'scale(1)', opacity: .9 }], { delay, duration: 820, easing: ease });
        }
        if (document.startViewTransition) {
            transition = document.startViewTransition(() => { if (!stopped) apply(); });
            transition.finished.catch(() => {});
            await transition.ready;
            if (stopped) return;
            if (lite) run(root, { opacity: [0,1] }, { duration: 250, pseudoElement: '::view-transition-new(root)' });
            else {
                run(root, { clipPath: [circle(0),circle(r)] }, { delay: 180, duration: 820, easing: ease, fill: 'both', pseudoElement: '::view-transition-new(root)' });
                ring(180);
                run(layer, [{ opacity: 1 }, { opacity: 1 }], { duration: 480 }).finished.then(() => {
                    if (!stopped) updateBrowserChrome();
                }).catch(() => {});
            }
            wait.push(transition.finished);
        } else {
            const veil = div('veil', { background: dark ? '#140a08' : '#f7efe6' });
            layer.prepend(veil);
            const reveal = run(veil, { clipPath: [circle(0),circle(r)] }, { delay: 180, duration: 820, easing: ease, fill: 'both' });
            ring(180);
            await reveal.finished;
            if (stopped) return;
            apply();
            run(veil, { opacity: [1,0] }, { duration: 200, fill: 'forwards' });
        }
        await Promise.all(wait);
    } catch {
        // The browser can reject a snapshot or cancel an effect; the switch still works.
    } finally {
        document.removeEventListener('visibilitychange', cancelHidden);
        stop();
    }
}

window.carolinaSwitchTheme = switchTheme;
