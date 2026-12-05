const checkout = document.querySelector('.checkout-lobby');
if (checkout) {
    const toggle = checkout.querySelector('.checkout-summary-toggle');
    const estimate = checkout.querySelector('#booking-summary-total');
    const mirror = toggle.querySelector('span');
    const mobile = matchMedia('(max-width:900px)');
    const reduced = matchMedia('(prefers-reduced-motion:reduce)');
    const sync = () => { mirror.textContent = estimate.textContent; };
    const collapse = () => toggle.setAttribute('aria-expanded', 'false');
    sync();
    toggle.hidden = false;
    checkout.classList.add('checkout-summary-ready');
    toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', String(toggle.getAttribute('aria-expanded') !== 'true')));
    checkout.querySelector('.booking-summary').addEventListener('keydown', event => {
        if (event.key === 'Escape' && mobile.matches && toggle.getAttribute('aria-expanded') === 'true') {
            collapse();
            toggle.focus({ preventScroll:true });
        }
    });
    new MutationObserver(() => {
        sync();
        if (!reduced.matches) estimate.animate?.([{ opacity:.65,transform:'translateY(3px)' },{ opacity:1,transform:'none' }], { duration:200 });
    }).observe(estimate, { childList:true,characterData:true,subtree:true });
    const review = checkout.querySelector('#booking-review-panel');
    if (review) new MutationObserver(() => {
        if (review.hidden) return;
        collapse();
        if (reduced.matches) return;
        review.animate?.([
            { opacity:0, transform:'perspective(700px) translateY(32px) rotateX(3deg)', filter:'blur(8px)' },
            { opacity:1, transform:'none', filter:'none' }
        ], { duration:400, easing:'ease-out' });
        review.querySelectorAll('.booking-review-item').forEach((row, index) => row.animate?.([
            { opacity:0, transform:'translateY(10px)' }, { opacity:1, transform:'none' }
        ], { duration:250, delay:index * 60, fill:'backwards', easing:'ease-out' }));
    }).observe(review, { attributes:true,attributeFilter:['hidden'] });
    const status = checkout.querySelector('#booking-availability-status');
    if (status) {
        const updateStatus = () => {
            const copy = status.textContent.trim();
            const warning = /could not refresh|too many availability checks|overlaps an existing|already passed/i.test(copy);
            status.classList.toggle('checkout-warning', warning);
            status.classList.toggle('checkout-verified', /^(Availability checked\.|Availability confirmed\.|✓ Available now\.)/.test(copy));
            status.setAttribute('role', warning ? 'alert' : 'status');
        };
        updateStatus();
        new MutationObserver(updateStatus).observe(status, { childList:true,characterData:true,subtree:true });
    }
}
