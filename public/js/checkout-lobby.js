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
        if (!review.hidden) collapse();
    }).observe(review, { attributes:true,attributeFilter:['hidden'] });
    const status = checkout.querySelector('#booking-availability-status');
    if (status) new MutationObserver(() => {
        status.classList.toggle('checkout-warning', /could not refresh|too many availability checks|overlaps an existing|already passed/i.test(status.textContent));
    }).observe(status, { childList:true,characterData:true,subtree:true });
}
