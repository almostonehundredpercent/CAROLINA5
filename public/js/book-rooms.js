const book = document.querySelector('.page-book');
if (book) {
    const dock = book.querySelector('.book-search-dock');
    const summary = dock.querySelector('.book-search-summary');
    const hero = book.querySelector('.book-hero');
    const dateTrigger = dock.querySelector('#rooms-check-in-trigger');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const mobile = matchMedia('(max-width: 767px)');
    const fallbackLabel = summary.textContent.trim();

    const selectionLabel = () => {
        const date = dock.querySelector('#rooms-check-in').value;
        const stay = dock.querySelector('#rooms-stay').value;
        const guests = dock.querySelector('#rooms-guests').value;
        const parts = [];
        if (date) {
            const selected = new Date(`${date}T00:00:00`);
            if (Number.isFinite(selected.getTime())) parts.push(new Intl.DateTimeFormat('en-PH', { month:'short', day:'numeric' }).format(selected));
        }
        if (date || stay !== dock.querySelector('#rooms-stay').defaultValue || location.search.includes('stay=')) {
            parts.push(dock.querySelector('#rooms-stay-trigger').textContent.trim());
        }
        if (guests) parts.push(dock.querySelector('#rooms-guests-trigger').textContent.trim());
        return parts.filter(Boolean).join(' · ') || fallbackLabel;
    };
    summary.addEventListener('click', () => {
        const open = !dock.classList.contains('is-open');
        dock.classList.toggle('is-open', open);
        summary.setAttribute('aria-expanded', String(open));
        summary.textContent = open ? fallbackLabel : selectionLabel();
        if (open) dateTrigger.focus({ preventScroll:true });
    });
    const updateDock = () => dock.classList.toggle('is-stuck', hero.getBoundingClientRect().bottom < 150);
    addEventListener('scroll', updateDock, { passive:true });
    updateDock();

    if (!reduced.matches && 'IntersectionObserver' in window) {
        const cards = new IntersectionObserver(entries => {
            entries.forEach(entry => entry.target.classList.toggle('book-card-in-view', entry.isIntersecting));
        });
        book.querySelectorAll('.rooms-card').forEach(card => cards.observe(card));
        document.addEventListener('visibilitychange', () => book.classList.toggle('book-motion-paused', document.hidden));
    }
    if (!reduced.matches && matchMedia('(hover:hover) and (pointer:fine)').matches) {
        let frame;
        hero.addEventListener('pointermove', event => {
            if (reduced.matches || mobile.matches) return;
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const rect = hero.getBoundingClientRect();
                hero.style.setProperty('--book-photo-x', `${((event.clientX - rect.left) / rect.width - .5) * 16}px`);
                hero.style.setProperty('--book-photo-y', `${((event.clientY - rect.top) / rect.height - .5) * 16}px`);
            });
        });
        hero.addEventListener('pointerleave', () => {
            cancelAnimationFrame(frame);
            hero.style.removeProperty('--book-photo-x');
            hero.style.removeProperty('--book-photo-y');
        });
        book.querySelectorAll('.rooms-card-footer .button').forEach(button => {
            button.addEventListener('pointermove', event => {
                if (reduced.matches || mobile.matches) return;
                const rect = button.getBoundingClientRect();
                button.style.setProperty('--book-action-x', `${((event.clientX - rect.left) / rect.width - .5) * 12}px`);
                button.style.setProperty('--book-action-y', `${((event.clientY - rect.top) / rect.height - .5) * 7}px`);
            });
            button.addEventListener('pointerleave', () => {
                button.style.removeProperty('--book-action-x');
                button.style.removeProperty('--book-action-y');
            });
        });
    }
}
