const DAY = 86_400_000;

export function daysAgo(value: string): string {
    const days = Math.floor((Date.now() - new Date(value).getTime()) / DAY);
    if (days <= 0) return 'Today';
    if (days === 1) return 'Yesterday';
    return `${days} days ago`;
}

export function daysSince(value: string): number {
    return Math.max(0, Math.floor((Date.now() - new Date(value).getTime()) / DAY));
}

export function shortDateTime(iso: string): string {
    return new Date(iso).toLocaleString('en-PH', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
}

export function firstName(name: string): string {
    return name.trim().split(/\s+/)[0] ?? name;
}

const pesoFormat = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
const numFormat = new Intl.NumberFormat('en-PH', { maximumFractionDigits: 2 });

export function peso(value: number | null | undefined): string {
    return value === null || value === undefined ? '—' : pesoFormat.format(value);
}

export function num(value: number | null | undefined): string {
    return numFormat.format(value ?? 0);
}

const MOVEMENTS = { stock_in: 'Stock In', stock_out: 'Stock Out', request_approval: 'Request Delivery' };

export function movementLabel(type: keyof typeof MOVEMENTS): string {
    return MOVEMENTS[type];
}

/** An approved request waits for its delivery, so that is what its status says. */
export function statusLabel(status: string): string {
    return status === 'approved' ? 'For Delivery' : status.charAt(0).toUpperCase() + status.slice(1);
}
