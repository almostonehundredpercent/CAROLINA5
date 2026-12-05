const NAV_KEY = 'carolina:nav';
const MAX_OBSERVED_BYTES = 8 * 1024 * 1024;
export function measuredLength(headers) {
    const explicit = headers.get('X-Expected-Length');
    const encoding = headers.get('Content-Encoding');
    const raw = explicit ?? (!encoding || encoding.toLowerCase() === 'identity' ? headers.get('Content-Length') : null);
    const length = /^\d+$/.test(raw ?? '') ? Number(raw) : 0;
    return Number.isSafeInteger(length) && length > 0 && length <= MAX_OBSERVED_BYTES ? length : null;
}

export function nextProgress(displayed, measured, factor = .24) {
    return Math.min(measured, displayed + (measured - displayed) * factor);
}

if (typeof document !== 'undefined') install();

function install() {
    const modal = document.getElementById('page-loader');
    const network = document.getElementById('network-loader');
    if (!modal || !network) return;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const ring = modal.querySelector('[role=progressbar]');
    const stage = modal.querySelector('.loader-stage');
    const title = modal.querySelector('#page-loader-title');
    const message = modal.querySelector('#page-loader-message');
    const actions = modal.querySelector('.loader-actions');
    const retry = modal.querySelector('.loader-retry');
    const cancel = modal.querySelector('.loader-cancel');
    let state;
    let previousFocus;
    let retryAction;
    const inertNodes = new Map();
    const storage = {
        set(value) { try { sessionStorage.setItem(NAV_KEY, JSON.stringify(value)); } catch {} },
        clear() { try { sessionStorage.removeItem(NAV_KEY); } catch {} },
    };
    const visible = element => element.classList.contains('is-visible');
    const timers = new Set();
    const later = (fn, delay) => {
        const id = setTimeout(() => { timers.delete(id); fn(); }, delay);
        timers.add(id);
        return id;
    };
    let raf;
    let networkRaf;
    const setStage = (element, bar, label) => {
        if (element.textContent !== label) {
            element.textContent = label;
            element.dataset.stageAt = String(Date.now());
        }
        bar.setAttribute('aria-valuetext', label);
    };
    const paint = (target, bar, percent, value) => {
        const measurable = Number.isFinite(value);
        target.toggleAttribute('data-measured', measurable);
        percent.hidden = !measurable;
        if (!measurable) { bar.removeAttribute('aria-valuenow'); return; }
        const integer = Math.floor(value);
        if (bar.getAttribute('aria-valuenow') !== String(integer)) bar.setAttribute('aria-valuenow', integer);
        percent.textContent = `${integer}%`;
        target.style.setProperty('--ratio', value / 100);
        target.style.setProperty('--ring-offset', 100 - value);
        target.querySelectorAll('.loader-quarters circle').forEach((dot, index) => dot.classList.toggle('is-reached', value >= (index + 1) * 25));
    };
    const modalPercent = modal.querySelector('.loader-percent');
    const draw = () => {
        if (!state || document.hidden) return;
        if (state.target === null) {
            paint(modal, ring, modalPercent, null);
            return;
        }
        state.shown = reduced.matches || state.target - state.shown < .35
            ? state.target : nextProgress(state.shown, state.target);
        paint(modal, ring, modalPercent, state.shown);
        if (state.shown < state.target) raf = requestAnimationFrame(draw);
    };
    const reveal = () => {
        if (!state) return;
        state.shownAt = Number(modal.dataset.shownAt) || performance.now();
        modal.hidden = false;
        modal.classList.add('is-visible');
        document.documentElement.classList.add('carolina-loading-open');
        previousFocus = document.activeElement;
        for (const sibling of document.body.children) {
            if (sibling === modal || sibling.matches('script,style,link')) continue;
            inertNodes.set(sibling, { inert:sibling.inert, hidden:sibling.getAttribute('aria-hidden') });
            sibling.inert = true;
            sibling.setAttribute('aria-hidden', 'true');
        }
        modal.focus({ preventScroll:true });
    };
    const close = () => {
        for (const id of timers) clearTimeout(id);
        timers.clear();
        cancelAnimationFrame(raf);
        modal.hidden = true;
        modal.classList.remove('is-visible');
        delete modal.dataset.shownAt;
        for (const key of ['data-error','data-done','data-measured']) modal.removeAttribute(key);
        actions.hidden = true;
        document.documentElement.classList.remove('carolina-loading-open');
        for (const [element, saved] of inertNodes) {
            element.inert = saved.inert;
            if (saved.hidden === null) element.removeAttribute('aria-hidden');
            else element.setAttribute('aria-hidden', saved.hidden);
        }
        inertNodes.clear();
        previousFocus?.focus?.({ preventScroll:true });
        previousFocus = null;
        retryAction = null;
        state = null;
    };
    const start = ({ label = 'Opening your next step', detail = 'Getting everything ready…', expectedAssets = 0, arrival = false } = {}) => {
        const alreadyVisible = arrival && visible(modal);
        if (!alreadyVisible) close();
        state = { shown:0, target:null, max:0, shownAt:0, failed:false };
        modal.dataset.criticalAssets = String(expectedAssets);
        title.textContent = label;
        message.textContent = detail;
        update({ stage:arrival ? 'Receiving page…' : 'Contacting Carolina…', step:arrival ? 1 : 0 });
        if (alreadyVisible) reveal();
        else later(reveal, 250);
    };
    function update({ stage:label, value, step = 0 }) {
        if (!state || state.failed) return;
        if (label) setStage(stage, ring, label);
        modal.querySelectorAll('.loader-steps i').forEach((dot,index) => dot.classList.toggle('is-reached',index <= step));
        state.target = Number.isFinite(value) ? (state.max = Math.max(state.max, Math.min(100, value))) : null;
        cancelAnimationFrame(raf);
        draw();
    }
    const done = () => {
        if (!state || state.failed || state.closing) return;
        if (!visible(modal)) { close(); return; }
        state.closing = true;
        const current = state;
        update({ stage:'Ready', value:100, step:4 });
        later(() => {
            if (state !== current) return;
            current.shown = 100;
            paint(modal, ring, modalPercent, 100);
            modal.dataset.done = '';
            later(close, reduced.matches ? 0 : 450);
        }, Math.max(reduced.matches ? 0 : 220, 350 - (performance.now() - current.shownAt)));
    };
    const fail = (label = 'Something went wrong.', retryFn) => {
        if (!state) start();
        if (!visible(modal)) reveal();
        state.failed = true;
        state.target = null;
        paint(modal, ring, modalPercent, null);
        modal.dataset.error = '';
        setStage(stage, ring, label);
        retryAction = typeof retryFn === 'function' ? retryFn : null;
        retry.hidden = !retryAction;
        actions.hidden = false;
        (retryAction ? retry : cancel).focus({ preventScroll:true });
    };
    const dismiss = () => { storage.clear(); close(); };
    cancel.addEventListener('click', dismiss);
    retry.addEventListener('click', () => { const run = retryAction; dismiss(); run?.(); });
    document.addEventListener('focusin', event => {
        if (visible(modal) && !modal.contains(event.target)) modal.focus({ preventScroll:true });
    });
    modal.addEventListener('keydown', event => {
        if (event.key === 'Escape' && modal.hasAttribute('data-error')) { event.preventDefault(); dismiss(); }
        if (event.key !== 'Tab') return;
        const items = [...actions.querySelectorAll('button')].filter(button => !actions.hidden && !button.hidden);
        if (!items.length) { event.preventDefault(); modal.focus({ preventScroll:true }); return; }
        if (event.shiftKey && [modal,items[0]].includes(document.activeElement)) { event.preventDefault(); items.at(-1).focus(); }
        else if (!event.shiftKey && document.activeElement === items.at(-1)) { event.preventDefault(); items[0].focus(); }
    });
    window.LoadingProgress = { start, update, done, fail };
    window.CarolinaLoading = {
        show:(label = 'Preparing your stay', detail = 'Just a moment…') => start({ label, detail }),
        hide:dismiss,
    };

    const safeRetry = url => !url.search && !url.hash && ['/', '/rooms', '/about', '/contact', '/book', '/booking-lookup', '/login'].includes(url.pathname);
    const navigate = ({ url, method, label, detail, canRetry = false, handoff = true }) => {
        if (state?.failed) dismiss();
        const pending = { from:location.href, to:url.href, startedAt:Date.now() };
        if (handoff) storage.set(pending);
        start({ label, detail });
        later(() => update({ stage:'Waking the server — this can take a few seconds' }), 4000);
        later(() => fail(method === 'GET' ? 'Still trying… Taking longer than expected.' :
            'Still trying… Check the outcome before submitting again.',
        canRetry ? () => { navigate({ url, method, label, detail, canRetry }); location.assign(url.href); } : undefined), 25000);
    };
    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button > 0) return;
        const link = event.target.closest?.('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download') || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || url.href === location.href || url.hash && url.pathname === location.pathname) return;
        queueMicrotask(() => {
            if (!event.defaultPrevented) navigate({ url, method:'GET', canRetry:safeRetry(url), handoff:!link.target || link.target === '_self' });
        });
    });
    document.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.noLoading !== undefined) return;
        const submitter = event.submitter;
        const method = (submitter?.getAttribute('formmethod') ?? form.method).toUpperCase();
        const target = submitter?.getAttribute('formtarget') ?? form.target;
        if (method === 'DIALOG') return;
        const url = new URL(submitter?.getAttribute('formaction') ?? form.action, location.href);
        const detail = submitter?.dataset.loadingText || (form.matches('.booking-form form') ? 'Saving your reservation…' : 'Saving your changes…');
        queueMicrotask(() => {
            if (!event.defaultPrevented) navigate({ url, method, label:'Please wait', detail, handoff:!target || target === '_self' });
        });
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) dismiss();
    });

    const networkBar = network.querySelector('[role=progressbar]');
    const networkStage = network.querySelector('.network-loader-stage');
    const networkPercent = network.querySelector('.network-loader-percent');
    let requests = 0;
    let networkTimer;
    let networkHide;
    let waking;
    let timeout;
    let networkGeneration = 0;
    let networkValue = 0;
    let networkTarget = null;
    let networkAmbiguous = false;
    let networkFailed = false;
    const networkDraw = () => {
        if (document.hidden) return;
        if (networkTarget === null) { paint(network, networkBar, networkPercent, null); return; }
        networkValue = reduced.matches || networkTarget - networkValue < .35
            ? networkTarget : nextProgress(networkValue, networkTarget);
        paint(network, networkBar, networkPercent, networkValue);
        if (networkValue < networkTarget) networkRaf = requestAnimationFrame(networkDraw);
    };
    const networkProgress = value => {
        networkTarget = Number.isFinite(value) ? Math.max(networkValue, value) : null;
        cancelAnimationFrame(networkRaf);
        networkDraw();
    };
    document.addEventListener('visibilitychange', () => {
        document.documentElement.classList.toggle('loading-tab-hidden', document.hidden);
        cancelAnimationFrame(raf); cancelAnimationFrame(networkRaf);
        if (!document.hidden) { draw(); networkDraw(); }
    });
    const originalFetch = window.fetch.bind(window);
    window.fetch = (...args) => {
        const [input, init] = args;
        if (input === '/deployment-version') return originalFetch(...args);
        const method = (init?.method ?? input?.method ?? 'GET').toUpperCase();
        if (!requests) {
            networkGeneration++;
            clearTimeout(networkHide);
            network.classList.remove('is-visible','is-complete');
            networkValue = 0;
            networkAmbiguous = false;
            networkFailed = false;
            networkProgress(null);
            setStage(networkStage, networkBar, method === 'GET' || method === 'HEAD' ? 'Waiting for server…' : 'Sending / waiting for server…');
            networkTimer = setTimeout(() => network.classList.add('is-visible'), 250);
            waking = setTimeout(() => setStage(networkStage, networkBar, 'Waking the server — this can take a few seconds'), 4000);
            timeout = setTimeout(() => {
                const outstanding = networkGeneration;
                requests = 0;
                networkGeneration++;
                networkProgress(null);
                setStage(networkStage, networkBar, 'Still trying… Check the result before retrying.');
                networkHide = setTimeout(() => {
                    if (networkGeneration === outstanding + 1) network.classList.remove('is-visible');
                }, 5000);
            }, 25000);
        } else {
            networkAmbiguous = true;
            networkProgress(null);
        }
        requests++;
        const generation = networkGeneration;
        const finish = (status) => {
            if (generation !== networkGeneration) return;
            networkFailed ||= status === 'failed';
            if (--requests) return;
            clearTimeout(networkTimer); clearTimeout(waking); clearTimeout(timeout);
            if (networkFailed) {
                networkProgress(null);
                setStage(networkStage, networkBar, 'Something went wrong.');
                network.classList.add('is-visible');
            } else if (status === 'measured' && !networkAmbiguous) {
                networkProgress(100);
                setStage(networkStage, networkBar, 'Done');
                network.classList.add('is-complete');
            }
            networkHide = setTimeout(() => network.classList.remove('is-visible','is-complete'), networkFailed ? 3000 : 360);
        };
        return originalFetch(...args).then(response => {
            if (generation !== networkGeneration) return response;
            clearTimeout(waking);
            if (!response.ok) { finish('failed'); return response; }
            setStage(networkStage, networkBar, 'Receiving…');
            const total = response.type !== 'cors' ? measuredLength(response.headers) : null;
            if (!total || !response.body || networkAmbiguous) {
                networkProgress(null);
                setStage(networkStage, networkBar, 'Response received · size unavailable');
                finish('unmeasured');
                return response;
            }
            let reader;
            try { reader = response.clone().body.getReader(); }
            catch { finish('unmeasured'); return response; }
            let loaded = 0;
            (async () => {
                try {
                    while (true) {
                        const { done:eof, value } = await reader.read();
                        if (eof) break;
                        loaded += value.byteLength;
                        if (generation !== networkGeneration || loaded > total || networkAmbiguous) {
                            reader.cancel().catch(() => {});
                            if (generation === networkGeneration) {
                                networkProgress(null);
                                finish('unmeasured');
                            }
                            return;
                        }
                        networkProgress(Math.min(99, loaded / total * 100));
                    }
                    if (loaded !== total) networkProgress(null);
                    finish(loaded === total ? 'measured' : 'unmeasured');
                } catch { finish('failed'); }
            })();
            return response;
        }, error => { finish('failed'); throw error; });
    };

    const arrival = window.carolinaArrival;
    if (arrival) {
        delete window.carolinaArrival;
        clearTimeout(window.carolinaArrivalTimer);
        storage.clear();
        trackArrival();
    }

    function trackArrival() {
        const styles = [...document.head.querySelectorAll('link[rel=stylesheet]')];
        const scripts = [...document.head.querySelectorAll('script[src]')];
        const hero = document.querySelector('main img[fetchpriority=high],main .room-detail-photo img');
        const preload = [...document.head.querySelectorAll('link[rel=preload][as=image]')]
            .find(link => !link.media || matchMedia(link.media).matches);
        start({ arrival:true, expectedAssets:styles.length + scripts.length + Number(!!document.fonts) + Number(!!(hero || preload)) });
        const current = state;
        const phases = [
            { label:'Receiving page…', weight:15, ready:document.readyState !== 'loading' },
            { label:'Loading styles & fonts…', weight:20, ready:!styles.length },
            { label:'Loading styles & fonts…', weight:15, ready:!document.fonts },
            { label:'Preparing the page…', weight:20, ready:!scripts.length },
            { label:'Preparing images…', weight:30, ready:!(hero || preload) },
        ];
        const active = phases.filter((_,index) => [true,styles.length,document.fonts,scripts.length,hero || preload][index]);
        const total = active.reduce((sum,phase) => sum + phase.weight, 0);
        const seen = new Set(performance.getEntriesByType('resource').filter(entry => entry.responseEnd > 0 && !(entry.responseStatus >= 400)).map(entry => entry.name));
        let observer;
        const report = () => {
            if (state !== current || current.failed) return;
            phases[1].ready ||= styles.every(link => !!link.sheet);
            phases[3].ready ||= document.readyState === 'complete' && scripts.every(script => seen.has(script.src));
            const index = phases.findIndex(phase => !phase.ready);
            if (index < 0) { observer?.disconnect(); done(); return; }
            const value = active.reduce((sum,phase) => sum + (phase.ready ? phase.weight : 0),0) * 100 / total;
            update({ stage:phases[index].label, value, step:index });
        };
        if ('PerformanceObserver' in window) {
            try {
                observer = new PerformanceObserver(list => {
                    for (const entry of list.getEntries()) if (entry.responseEnd > 0 && !(entry.responseStatus >= 400)) seen.add(entry.name);
                    report();
                });
                observer.observe({ type:'resource', buffered:true });
            } catch {}
        }
        for (const link of styles) link.addEventListener('load', report, { once:true });
        document.addEventListener('readystatechange', () => {
            phases[0].ready = document.readyState !== 'loading';
            report();
        });
        window.addEventListener('load', report, { once:true });
        document.fonts?.ready.then(() => { phases[2].ready = true; report(); });
        if (hero || preload) {
            const image = hero || new Image();
            if (!hero) {
                if (preload.imageSrcset) image.srcset = preload.imageSrcset;
                if (preload.imageSizes) image.sizes = preload.imageSizes;
                if (preload.href) image.src = preload.href;
            }
            const onImageReady = () => { phases[4].ready = true; report(); };
            if (image.decode) image.decode().then(onImageReady, () => {});
            else if (image.complete && image.naturalWidth) onImageReady();
            else image.addEventListener('load', onImageReady, { once:true });
        }
        later(() => {
            observer?.disconnect();
            if (state === current && !current.closing) fail('Taking longer than expected. Some page resources are still unavailable.');
        }, 12000);
        report();
    }
}
