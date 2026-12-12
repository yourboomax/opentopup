import type { PaymentGroup } from '@/types';
import {
    CreditCard,
    Gamepad2,
    Gift,
    Landmark,
    type LucideIcon,
    Music,
    QrCode,
    ShoppingBag,
    Smartphone,
    Sparkles,
    Store,
    Swords,
    Ticket,
    Trophy,
    Tv,
    Wallet,
    Wifi,
    Zap,
} from 'lucide-react';

// Same list as App\Support\CategoryIcons. Explicit imports keep the bundle
// free of the other thousand Lucide icons.
const categoryIcons: Record<string, LucideIcon> = {
    'gamepad-2': Gamepad2,
    smartphone: Smartphone,
    wifi: Wifi,
    wallet: Wallet,
    zap: Zap,
    ticket: Ticket,
    gift: Gift,
    'credit-card': CreditCard,
    tv: Tv,
    music: Music,
    swords: Swords,
    trophy: Trophy,
    sparkles: Sparkles,
    'shopping-bag': ShoppingBag,
};

export function CategoryIcon({ name, className }: { name: string; className?: string }) {
    const Icon = categoryIcons[name] ?? Sparkles;

    return <Icon className={className} />;
}

const paymentIcons: Record<PaymentGroup, LucideIcon> = {
    qris: QrCode,
    ewallet: Wallet,
    virtual_account: CreditCard,
    bank_transfer: Landmark,
    retail: Store,
};

export function PaymentGroupIcon({ group, className }: { group: PaymentGroup | null; className?: string }) {
    const Icon = (group && paymentIcons[group]) || CreditCard;

    return <Icon className={className} />;
}
