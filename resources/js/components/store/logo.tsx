import { cn } from '@/lib/utils';
import type { StoreSettings } from '@/types';
import { Zap } from 'lucide-react';

export function Logo({ store, className }: { store: StoreSettings; className?: string }) {
    if (store.logo_url) {
        return <img src={store.logo_url} alt={store.name} className={cn('h-9 w-auto', className)} />;
    }

    return (
        <span className={cn('flex items-center gap-2.5', className)}>
            <span className="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-accent-500 text-white shadow-lg shadow-brand-500/30">
                <Zap className="size-5 fill-white" strokeWidth={1.5} />
            </span>
            <span className="font-display text-xl font-extrabold tracking-tight">{store.name}</span>
        </span>
    );
}
