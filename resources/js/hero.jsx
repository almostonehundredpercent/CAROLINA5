import { useSyncExternalStore } from 'react';
import { createRoot } from 'react-dom/client';
import SculptureHero from './components/liquid-sculpture-hero.jsx';

const element = document.getElementById('sculpture-hero-root');
const html = document.documentElement;
const phone = window.matchMedia('(max-width: 639px)');
const subscribePhone = (notify) => {
    phone.addEventListener('change', notify);
    return () => phone.removeEventListener('change', notify);
};
const getTheme = () => html.classList.contains('dark-mode') ? 'dark' : 'light';
const subscribe = (notify) => {
    const observer = new MutationObserver(notify);
    observer.observe(html, { attributes: true, attributeFilter: ['class'] });
    return () => observer.disconnect();
};

function CarolinaHero() {
    const theme = useSyncExternalStore(subscribe, getTheme);
    const isPhone = useSyncExternalStore(subscribePhone, () => phone.matches);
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
            interactive
            restStyle="image"
            particleDensity={0.8}
            height="var(--carolina-hero-height)"
            src={sculptureSrc}
            darkSrc={sculptureSrc}
            mobileSrc={mobileSrc}
            mobileDarkSrc={mobileSrc}
            imageAlt="Carolina Transient House round logo sign"
            imageBackground={imageBackground}
            sculptureScale={0.8}
            mobileSculptureScale={0.4}
            sculptureY={isPhone ? 2 : 6}
        />
    );
}

if (element) createRoot(element).render(<CarolinaHero />);
