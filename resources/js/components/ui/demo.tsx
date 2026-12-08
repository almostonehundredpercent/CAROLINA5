import { createRoot } from 'react-dom/client';
import StatusDemo, { StatusBadge, type Status } from './status-badge';

document.querySelectorAll<HTMLElement>('[data-react-status]').forEach(element => {
    const status = element.dataset.reactStatus as Status | 'demo';
    const label = element.textContent?.trim();
    createRoot(element).render(status === 'demo' ? <StatusDemo /> : <StatusBadge status={status} label={label} />);
});

const overviewNavigation = document.querySelector('[data-overview-navigation]');
if (overviewNavigation) {
    void import('./overview-navigation').then(({ OverviewNavigation }) => {
        createRoot(overviewNavigation).render(<OverviewNavigation />);
    });
}
