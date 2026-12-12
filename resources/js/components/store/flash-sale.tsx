import { formatCountdown, useSecondsLeft } from '@/components/store/countdown';
import { ProductCover } from '@/components/store/product-cover';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { rupiah } from '@/lib/utils';
import type { Denomination, ProductCard } from '@/types';
import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { Zap } from 'lucide-react';

export type FlashSaleItem = Denomination & {
    product: Pick<ProductCard, 'name' | 'slug' | 'publisher' | 'image_url' | 'accent_color'>;
};

export function FlashSaleShelf({ items }: { items: FlashSaleItem[] }) {
    const t = useT();
    // Items come soonest ending first, the header counts down to that one.
    const secondsLeft = useSecondsLeft(items[0]?.flash_sale?.ends_at ?? null);

    if (items.length === 0) {
        return null;
    }

    return (
        <section className="mx-auto mt-10 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-accent-500 via-rose-500 to-brand-600 p-5 text-white shadow-xl shadow-accent-500/20 sm:p-6">
                <div className="absolute -top-16 -right-10 size-56 rounded-full bg-white/10 blur-2xl" />
                <div className="relative flex flex-wrap items-center justify-between gap-3">
                    <h2 className="flex items-center gap-2 text-2xl font-extrabold tracking-tight italic sm:text-3xl">
                        <Zap className="size-7 fill-yellow-300 text-yellow-300" />
                        {t('Flash sale')}
                    </h2>
                    <div className="flex items-center gap-2 text-sm font-semibold">
                        <span className="text-white/80">{t('Ends in')}</span>
                        <span className="rounded-lg bg-black/25 px-2.5 py-1 font-mono text-base font-bold tracking-wider">
                            {formatCountdown(secondsLeft, (days) => t(':count days', { count: days }))}
                        </span>
                    </div>
                </div>

                <div className="relative -mx-5 mt-5 scrollbar-none flex snap-x gap-3 overflow-x-auto px-5 pb-1 sm:-mx-6 sm:px-6">
                    {items.map((item, index) => (
                        <motion.div
                            key={item.id}
                            initial={{ opacity: 0, y: 12 }}
                            whileInView={{ opacity: 1, y: 0 }}
                            viewport={{ once: true }}
                            transition={{ delay: index * 0.04 }}
                            className="w-40 shrink-0 snap-start sm:w-44"
                        >
                            <FlashSaleCard item={item} />
                        </motion.div>
                    ))}
                </div>
            </div>
        </section>
    );
}

function FlashSaleCard({ item }: { item: FlashSaleItem }) {
    const t = useT();
    const flash = item.flash_sale;
    const cut =
        item.original_price && item.original_price > item.price
            ? Math.round((1 - item.price / item.original_price) * 100)
            : null;

    return (
        <Link
            href={route('products.show', { slug: item.product.slug })}
            className="group block h-full rounded-2xl bg-white p-2.5 text-slate-900 shadow-lg ring-1 ring-black/5 transition hover:-translate-y-1 dark:bg-ink-900 dark:text-white dark:ring-white/10"
        >
            <div className="relative aspect-square overflow-hidden rounded-xl">
                <ProductCover product={item.product} className="transition duration-500 group-hover:scale-105" />
                {cut !== null && (
                    <span className="absolute top-1.5 left-1.5 rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white shadow">
                        -{cut}%
                    </span>
                )}
            </div>
            <p className="mt-2 truncate font-display text-sm font-bold">{item.product.name}</p>
            <p className="truncate text-xs text-slate-500 dark:text-slate-400">{item.name}</p>
            <p className="mt-1.5 font-display text-base font-extrabold text-rose-600 dark:text-rose-400">
                {rupiah(item.price)}
            </p>
            {item.original_price && (
                <p className="text-[11px] text-slate-400 line-through">{rupiah(item.original_price)}</p>
            )}
            {flash && flash.stock !== null && flash.stock_left !== null && (
                <div className="mt-2">
                    <div className="h-1.5 overflow-hidden rounded-full bg-rose-100 dark:bg-white/10">
                        <div
                            className="h-full rounded-full bg-gradient-to-r from-accent-500 to-rose-500"
                            style={{ width: `${Math.max(8, (flash.stock_left / flash.stock) * 100)}%` }}
                        />
                    </div>
                    <p className="mt-1 text-[10px] font-semibold text-rose-600 dark:text-rose-400">
                        {t(':count left', { count: flash.stock_left })}
                    </p>
                </div>
            )}
        </Link>
    );
}
