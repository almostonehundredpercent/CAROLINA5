import { CalendarDays, ChartNoAxesCombined, ClipboardList, Hotel } from 'lucide-react';

const sections = [
    ['#overview-operations', 'Shift priorities', ClipboardList],
    ['#overview-performance', 'Performance', ChartNoAxesCombined],
    ['#bookings', 'Recent bookings', CalendarDays],
    ['#overview-planning', 'Room planning', Hotel],
] as const;

export function OverviewNavigation() {
    return (
        <nav className="overview-navigation" aria-label="Overview sections">
            {sections.map(([href, label, Icon]) => (
                <a href={href} key={href}>
                    <Icon size={16} aria-hidden="true" />
                    {label}
                </a>
            ))}
        </nav>
    );
}
