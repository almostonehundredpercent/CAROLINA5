import { CircleCheck, CircleDashed, CircleX, Clock5, ScanSearch, TriangleAlert } from 'lucide-react';

const variants = {
    pending: [TriangleAlert, 'Pending', 'bg-orange-50 text-orange-900'],
    failed: [CircleX, 'Failed', 'bg-rose-50 text-rose-900'],
    success: [CircleCheck, 'Success', 'bg-emerald-50 text-emerald-900'],
    progress: [CircleDashed, 'In progress', 'bg-sky-100 text-sky-900'],
    review: [ScanSearch, 'In review', 'bg-yellow-50 text-yellow-900'],
    expired: [Clock5, 'Expired', 'bg-zinc-100 text-zinc-800'],
    submitted: [Clock5, 'Submitted', 'bg-violet-50 text-violet-900'],
} as const;

export type Status = keyof typeof variants;

export function StatusBadge({ status, label }: { status: Status; label?: string }) {
    const [Icon, defaultLabel, colors] = variants[status];

    return (
        <span className={`inline-flex items-center gap-2 rounded-xl px-2 py-1 font-semibold ${colors}`}>
            <Icon className="size-4 shrink-0" strokeWidth={3} aria-hidden="true" />
            {label ?? defaultLabel}
        </span>
    );
}

export default function StatusDemo() {
    return (
        <div className="flex flex-wrap gap-4">
            {(Object.keys(variants) as Status[]).map(status => <StatusBadge key={status} status={status} />)}
        </div>
    );
}
