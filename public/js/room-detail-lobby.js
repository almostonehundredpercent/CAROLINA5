const detail = document.querySelector('.room-detail-lobby');
if (detail) {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const mobile = matchMedia('(max-width: 800px)');
    const action = detail.querySelector('.room-mobile-action');
    if (action && 'ResizeObserver' in window) {
        new ResizeObserver(() => {
            document.body.style.setProperty('--room-action-height', `${action.offsetHeight}px`);
        }).observe(action);
    }

    const announcement = document.createElement('span');
    announcement.className = 'sr-only';
    announcement.setAttribute('role', 'status');
    detail.append(announcement);
    detail.querySelectorAll('.room-code-copy').forEach(button => {
        let reset;
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.roomCode);
                announcement.textContent = 'Copied';
                button.classList.add('is-copied');
                clearTimeout(reset);
                reset = setTimeout(() => {
                    button.classList.remove('is-copied');
                    announcement.textContent = '';
                }, 1200);
            } catch {
                announcement.textContent = 'Could not copy the code.';
            }
        });
    });

    if (!reduced.matches) {
        addEventListener('pagereveal', event => {
            if (!event.viewTransition && !reduced.matches && detail.animate) {
                detail.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 240 });
            }
        }, { once:true });
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(entries => {
                if (reduced.matches) return;
                entries.filter(entry => entry.isIntersecting).forEach(({ target }, index) => {
                    const chipGroup = target.matches('.amenities');
                    const review = target.matches('.public-review,.empty-review');
                    const elements = chipGroup ? [...target.children] : [target];
                    elements.forEach((element, offset) => element.animate([
                        chipGroup ? { opacity:.3, transform:'scale(.92)' }
                            : review ? { opacity:0, clipPath:'inset(0 0 24% 0)' }
                            : { opacity:0, transform:'translateY(24px)', filter:'blur(6px)' },
                        { opacity:1, transform:'none', filter:'none', clipPath:'inset(0)' }
                    ], { duration:440, delay:(index % 6 + offset) * 75, fill:'backwards', easing:'ease-out' }));
                    if (target.matches('.room-detail-price')) countPrice(target);
                    observer.unobserve(target);
                });
            }, { threshold:.12 });
            detail.querySelectorAll('.room-detail-copy > :not(.room-mobile-action, h1), .amenities').forEach(element => observer.observe(element));
            detail.nextElementSibling?.querySelectorAll('.public-review,.empty-review').forEach(element => observer.observe(element));
            let onScreen = true;
            const syncPhoto = () => detail.style.setProperty('--room-photo-play', onScreen && !document.hidden ? 'running' : 'paused');
            new IntersectionObserver(([entry]) => {
                onScreen = entry.isIntersecting;
                syncPhoto();
            }).observe(detail.querySelector('.room-detail-photo'));
            document.addEventListener('visibilitychange', syncPhoto);
        }
    }

    if (matchMedia('(hover:hover) and (pointer:fine)').matches) {
        const photo = detail.querySelector('.room-detail-photo');
        let frame;
        photo.addEventListener('pointermove', event => {
            if (mobile.matches || reduced.matches) return;
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const rect = photo.getBoundingClientRect();
                photo.style.setProperty('--room-px', `${((event.clientX - rect.left) / rect.width - .5) * 16}px`);
                photo.style.setProperty('--room-py', `${((event.clientY - rect.top) / rect.height - .5) * 16}px`);
            });
        });
        photo.addEventListener('pointerleave', () => {
            cancelAnimationFrame(frame);
            photo.style.removeProperty('--room-px');
            photo.style.removeProperty('--room-py');
        });
        const primary = detail.querySelector('.reservation-actions .button:not(.button-outline)');
        primary?.addEventListener('pointermove', event => {
            if (mobile.matches || reduced.matches) return;
            const rect = primary.getBoundingClientRect();
            primary.style.setProperty('--room-action-x', `${((event.clientX - rect.left) / rect.width - .5) * 14}px`);
            primary.style.setProperty('--room-action-y', `${((event.clientY - rect.top) / rect.height - .5) * 8}px`);
        });
        primary?.addEventListener('pointerleave', () => {
            primary.style.removeProperty('--room-action-x');
            primary.style.removeProperty('--room-action-y');
        });
    }
}

function countPrice(block) {
    const amount = block.querySelector('span');
    const total = Number(amount.textContent.replace(/[^\d.]/g, ''));
    if (!total) return;
    const ticker = document.createElement('span');
    ticker.className = 'room-price-ticker';
    ticker.setAttribute('aria-hidden', 'true');
    ticker.textContent = '₱0';
    amount.append(ticker);
    block.classList.add('is-counting');
    const start = performance.now();
    const format = new Intl.NumberFormat('en-PH');
    const tick = now => {
        const progress = Math.min((now - start) / 620, 1);
        if (progress >= 1 || document.hidden || matchMedia('(prefers-reduced-motion: reduce)').matches) {
            ticker.remove();
            block.classList.remove('is-counting');
            return;
        }
        ticker.textContent = `₱${format.format(Math.round(total * (1 - (1 - progress) ** 3)))}`;
        requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
}
