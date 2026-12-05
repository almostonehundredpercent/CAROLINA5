const tickets = document.querySelector('.profile-tickets');

if (tickets) {
    for (const button of tickets.querySelectorAll('.ticket-copy')) {
        if (!navigator.clipboard?.writeText) continue;
        button.hidden = false;
        let timer;
        button.addEventListener('click', async () => {
            const reference = button.parentElement.querySelector('small > span');
            const status = button.parentElement.querySelector('.ticket-copy-status');
            try {
                await navigator.clipboard.writeText(reference.textContent.trim());
            } catch {
                return;
            }
            clearTimeout(timer);
            button.classList.add('is-copied');
            status.textContent = 'Copied';
            timer = setTimeout(() => {
                button.classList.remove('is-copied');
                status.textContent = '';
            }, 1200);
        });
    }

    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const lightweight = () => reduced.matches || document.documentElement.dataset.perf === 'lite'
        || document.documentElement.dataset.motion === 'reduced';
    if ('IntersectionObserver' in window && !lightweight()) {
        let count = 0;
        const observer = new IntersectionObserver(entries => {
            if (lightweight()) return observer.disconnect();
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                observer.unobserve(entry.target);
                entry.target.style.setProperty('--ticket-delay', `${count * 70}ms`);
                entry.target.classList.add('ticket-enter');
                if (++count >= 6) { observer.disconnect(); break; }
            }
        }, { threshold: .1 });
        tickets.querySelectorAll('.booking-list > .booking-row').forEach(card => observer.observe(card));
    }
}
