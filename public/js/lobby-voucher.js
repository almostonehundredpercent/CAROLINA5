if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver(entries => {
        for (const { target, isIntersecting } of entries) {
            target.classList.toggle('promo-in-view', isIntersecting);
            if (isIntersecting) target.classList.add('promo-marble-ready');
        }
    });
    document.querySelectorAll('.lobby-voucher').forEach(voucher => observer.observe(voucher));
}
