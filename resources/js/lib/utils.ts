import type { SharedProps } from '@/types';
import { usePage } from '@inertiajs/react';

export function cn(...classes: Array<string | false | null | undefined>): string {
    return classes.filter(Boolean).join(' ');
}

export function useShared(): SharedProps {
    return usePage().props as unknown as SharedProps;
}

const rupiahFormatter = new Intl.NumberFormat('id-ID');

export function rupiah(amount: number): string {
    return `Rp ${rupiahFormatter.format(amount)}`;
}

/**
 * Mirrors PaymentMethod::feeFor() on the server: flat fee plus a percentage
 * in basis points, rounded up. Only a preview, the server recomputes it.
 */
export function feeFor(method: { fee_flat: number; fee_percent: number }, amount: number): number {
    const basisPoints = Math.round(method.fee_percent * 100);

    return method.fee_flat + Math.floor((amount * basisPoints + 9999) / 10000);
}

export function formatDateTime(iso: string | null, locale: string): string {
    if (!iso) {
        return '';
    }

    return new Intl.DateTimeFormat(locale === 'id' ? 'id-ID' : 'en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(iso));
}

export function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase();
}
