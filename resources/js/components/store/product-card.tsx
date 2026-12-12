import { ProductCover } from '@/components/store/product-cover';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import type { ProductCard as Product } from '@/types';
import { Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ChevronRight, Flame } from 'lucide-react';

export function ProductCard({ product }: { product: Product }) {
    const t = useT();

    return (
        <Link href={route('products.show', { slug: product.slug })} prefetch className="group block outline-none">
            <motion.div
                whileHover={{ y: -6 }}
                transition={{ type: 'spring', stiffness: 400, damping: 26 }}
                className="relative aspect-[2/3] overflow-hidden rounded-2xl bg-slate-200 shadow-sm ring-1 ring-black/5 transition-shadow duration-300 group-hover:shadow-xl group-hover:shadow-brand-500/20 group-focus-visible:ring-2 group-focus-visible:ring-brand-500 dark:bg-ink-800 dark:ring-white/10"
            >
                <ProductCover product={product} className="transition duration-500 group-hover:scale-105" />
                <div className="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent opacity-0 transition duration-300 group-hover:opacity-100" />
                {product.is_popular && (
                    <span className="absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-black/45 px-2 py-0.5 text-[11px] font-bold text-white backdrop-blur">
                        <Flame className="size-3 fill-accent-400 text-accent-400" />
                        {t('Hot')}
                    </span>
                )}
                <span className="absolute right-2 bottom-2 grid size-8 translate-y-2 place-items-center rounded-full bg-white text-slate-900 opacity-0 shadow-lg transition duration-300 group-hover:translate-y-0 group-hover:opacity-100">
                    <ChevronRight className="size-4" />
                </span>
            </motion.div>
            <div className="mt-2.5 px-0.5">
                <p className="truncate font-display text-sm font-bold text-slate-900 dark:text-white">{product.name}</p>
                <p className="truncate text-xs text-slate-500 dark:text-slate-400">{product.publisher}</p>
            </div>
        </Link>
    );
}

export function ProductTile({ product, rank }: { product: Product; rank?: number }) {
    return (
        <Link
            href={route('products.show', { slug: product.slug })}
            prefetch
            className="group flex items-center gap-3.5 rounded-2xl bg-white p-2.5 pr-4 ring-1 ring-slate-200/80 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-brand-500/10 hover:ring-brand-300 dark:bg-white/[0.04] dark:ring-white/10 dark:hover:ring-brand-500/50"
        >
            <div className="relative h-20 w-14 shrink-0 overflow-hidden rounded-xl">
                <ProductCover product={product} compact />
            </div>
            <div className="min-w-0 flex-1">
                {rank !== undefined && (
                    <span className="text-[11px] font-bold tracking-wider text-brand-600 dark:text-brand-400">
                        #{rank}
                    </span>
                )}
                <p className="truncate font-display font-bold text-slate-900 dark:text-white">{product.name}</p>
                <p className="truncate text-xs text-slate-500 dark:text-slate-400">{product.publisher}</p>
            </div>
            <ChevronRight className="size-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-brand-500 dark:text-slate-600" />
        </Link>
    );
}
