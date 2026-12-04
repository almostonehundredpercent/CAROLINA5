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
            backdropText=""
            textColor="#FFFFFF"
            accentColor="#F5A524"
            background="transparent"
            darkBackground="transparent"
            theme={theme}
            themeToggle={false}
            headingFont="'Poppins', sans-serif"
            bodyFont="'Inter', sans-serif"
            accentFont="'Poppins', sans-serif"
            loadFonts={false}
            interactive={!staticArtwork}
            staticArtwork={staticArtwork}
            restStyle="image"
            particleDensity={0.5}
            height="var(--carolina-hero-height)"
            src={sculptureSrc}
            darkSrc={sculptureSrc}
            mobileSrc={mobileSrc}
            mobileDarkSrc={mobileSrc}
            imageAlt="Carolina Transient House round logo"
            imageAspect={1}
            hint=""
            {...(imageBackground ? { imageBackground } : { useImageAlpha: true })}
            sculptureScale={0.8}
            mobileSculptureScale={0.52}
            sculptureX={isPhone ? 0 : -22}
            sculptureY={isPhone ? 1 : 6}
        />
    );
}

if (element) createRoot(element).render(<CarolinaHero />);
