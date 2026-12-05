const phone = matchMedia('(max-width: 767px)');
const root = document.documentElement;

function probe() {
    if (!phone.matches || document.hidden || root.dataset.perf === 'lite'
        || new URLSearchParams(location.search).get('perf') === 'full') return;
    const samples = [];
    let previous;
    function sample(now) {
        if (document.hidden || !phone.matches) return;
        if (previous !== undefined) samples.push(now - previous);
        previous = now;
        if (samples.length < 20) return requestAnimationFrame(sample);
        samples.sort((a, b) => a - b);
        if ((samples[9] + samples[10]) / 2 <= 24) return;
        root.dataset.perf = 'lite';
        try { sessionStorage.setItem('carolina-perf', 'lite'); } catch {}
    }
    requestAnimationFrame(sample);
}

function afterLoad() {
    if ('requestIdleCallback' in window) window.requestIdleCallback(probe);
    else setTimeout(probe, 250);
}

if (document.readyState === 'complete') afterLoad();
else window.addEventListener('load', afterLoad, { once: true });

for (const placeholder of document.querySelectorAll('[data-guest-map]')) {
    const button = placeholder.querySelector('button');
    const template = placeholder.querySelector('template');
    const lite = () => phone.matches && root.dataset.perf === 'lite';
    function load(interactive = false) {
        observer?.disconnect();
        watcher.disconnect();
        phone.removeEventListener?.('change', configure);
        const frame = template.content.firstElementChild.cloneNode(true);
        if (phone.matches) frame.loading = 'eager';
        placeholder.replaceWith(frame);
        if (interactive) frame.focus();
    }
    const observer = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
        if (!lite() && entries.some(entry => entry.isIntersecting)) load();
    }, { rootMargin: '200px' }) : null;
    const watcher = new MutationObserver(configure);
    function configure() {
        observer?.disconnect();
        if (!phone.matches) return load();
        placeholder.hidden = false;
        button.hidden = !lite() && Boolean(observer);
        if (!lite()) observer?.observe(placeholder);
    }
    button.addEventListener('click', () => load(true), { once: true });
    watcher.observe(root, { attributes: true, attributeFilter: ['data-perf'] });
    phone.addEventListener?.('change', configure);
    configure();
}
