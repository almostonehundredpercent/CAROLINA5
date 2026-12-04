import { useSyncExternalStore } from 'react';
import { createRoot } from 'react-dom/client';
import SculptureHero from './components/liquid-sculpture-hero.jsx';

const element = document.getElementById('sculpture-hero-root');
const html = document.documentElement;
const phone = window.matchMedia('(max-width: 639px)');
const staticDevice = window.matchMedia('(max-width: 639px), (pointer: coarse), (prefers-reduced-motion: reduce)');
const subscribeMedia = (notify) => {
    phone.addEventListener('change', notify);
    staticDevice.addEventListener('change', notify);
    return () => {
        phone.removeEventListener('change', notify);
        staticDevice.removeEventListener('change', notify);
    };
};
const getTheme = () => html.classList.contains('dark-mode') ? 'dark' : 'light';
const subscribe = (notify) => {
    const observer = new MutationObserver(notify);
    observer.observe(html, { attributes: true, attributeFilter: ['class'] });
    return () => observer.disconnect();
};

function CarolinaHero() {
    const theme = useSyncExternalStore(subscribe, getTheme);
    const isPhone = useSyncExternalStore(subscribeMedia, () => phone.matches);
    const staticArtwork = useSyncExternalStore(subscribeMedia, () => staticDevice.matches);
    const { primaryHref, secondaryHref, secondaryLabel, sculptureSrc, mobileSrc, imageBackground } = element.dataset;

    return (
        <SculptureHero
            showNav={false}
            eyebrow="CAROLINA · TABACO CITY"
            headline={'Stay well.\nSpend less.'}
            headlineAccent="Spend less."
            body="Affordable bed & breakfast and boarding-house stays in Tabaco City."
            primaryCta={{ label: 'Book now', href: primaryHref }}
            secondaryCta={{ label: secondaryLabel, href: secondaryHref }}
            backdropText="carolina"
            accentColor="#d48400"
            background="#FFF8EE"
            darkBackground="#111110"
            theme={theme}
            themeToggle={false}
            headingFont="'Poppins', sans-serif"
            bodyFont="'Inter', sans-serif"
            accentFont="'Poppins', sans-serif"
            loadFonts={false}
            interactive={!staticArtwork}
            staticArtwork={staticArtwork}
            restStyle="image"
            particleDensity={0.2}
            height="var(--carolina-hero-height)"
            src={sculptureSrc}
            darkSrc={sculptureSrc}
            mobileSrc={mobileSrc}
            mobileDarkSrc={mobileSrc}
            imageAlt="Carolina Transient House lobby with the round Carolina sign and chandelier"
            {...(imageBackground ? { imageBackground } : { useImageAlpha: true })}
            sculptureScale={0.76}
            mobileSculptureScale={0.42}
            sculptureY={isPhone ? 2 : 6}
        />
    );
}

if (element) createRoot(element).render(<CarolinaHero />);
