(() => {
    const nav = document.querySelector('[data-shift-tabs]');
    if (!nav) return;
    const tabs = [...nav.querySelectorAll('a[href^="#"]')];
    const panels = tabs.map(tab => document.getElementById(tab.hash.slice(1)));
    if (!tabs.length || panels.some(panel => !panel)) return;

    nav.setAttribute('role', 'tablist');
    const vertical = nav.dataset.verticalAt
        ? window.matchMedia(`(min-width: ${nav.dataset.verticalAt}px)`)
        : null;
    const syncOrientation = () => nav.setAttribute('aria-orientation', vertical?.matches ? 'vertical' : 'horizontal');
    vertical?.addEventListener('change', syncOrientation);
    syncOrientation();
    panels[0].parentElement.classList.add('shift-tabbed');
    tabs.forEach((tab, i) => {
        tab.id = panels[i].id + '-tab';
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panels[i].id);
        panels[i].setAttribute('role', 'tabpanel');
        panels[i].setAttribute('aria-labelledby', tab.id);
    });

    const select = index => {
        tabs.forEach((tab, i) => {
            tab.setAttribute('aria-selected', String(i === index));
            tab.tabIndex = i === index ? 0 : -1;
            panels[i].hidden = i !== index;
        });
        const bounds = nav.getBoundingClientRect();
        const selected = tabs[index].getBoundingClientRect();
        if (selected.left < bounds.left) nav.scrollLeft += selected.left - bounds.left;
        else if (selected.right > bounds.right) nav.scrollLeft += selected.right - bounds.right;
    };
    const sync = () => {
        const index = tabs.findIndex(tab => tab.hash === location.hash);
        select(index < 0 ? 0 : index);
        return index;
    };
    const activate = index => {
        select(index);
        if (location.hash !== tabs[index].hash) history.pushState(null, '', tabs[index].hash);
    };

    tabs.forEach((tab, i) => {
        tab.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            activate(i);
        });
        tab.addEventListener('keydown', event => {
            const previousKey = vertical?.matches ? 'ArrowUp' : 'ArrowLeft';
            const nextKey = vertical?.matches ? 'ArrowDown' : 'ArrowRight';
            const next = { [previousKey]: (i + tabs.length - 1) % tabs.length, [nextKey]: (i + 1) % tabs.length,
                Home: 0, End: tabs.length - 1 }[event.key];
            if (event.key === ' ') {
                event.preventDefault();
                activate(i);
            } else if (next !== undefined) {
                event.preventDefault();
                activate(next);
                tabs[next].focus();
            }
        });
    });
    document.querySelectorAll('.frontdesk-priority-row[href^="#"], .frontdesk-metric[href^="#"]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const index = tabs.findIndex(tab => tab.hash === link.hash);
            if (index >= 0) select(index);
        });
    });
    window.addEventListener('hashchange', sync);
    window.addEventListener('popstate', sync);
    sync();
})();
