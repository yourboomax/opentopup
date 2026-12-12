import { ProductCover } from '@/components/store/product-cover';
import { Modal } from '@/components/ui/modal';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { cn } from '@/lib/utils';
import type { ProductCard } from '@/types';
import { router } from '@inertiajs/react';
import { CornerDownLeft, LoaderCircle, Search, SearchX } from 'lucide-react';
import { useEffect, useRef, useState, type KeyboardEvent } from 'react';

export function SearchPalette({ open, onClose }: { open: boolean; onClose: () => void }) {
    const t = useT();
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<ProductCard[]>([]);
    const [loading, setLoading] = useState(false);
    const [active, setActive] = useState(0);
    const input = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            setLoading(true);

            try {
                const response = await fetch(route('search', { q: query }), {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });

                if (response.ok) {
                    setResults(((await response.json()) as { data: ProductCard[] }).data);
                    setActive(0);
                }
            } catch {
                // Aborted because the user kept typing, the next request wins.
            } finally {
                setLoading(false);
            }
        }, 180);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query, open]);

    useEffect(() => {
        if (open) {
            window.setTimeout(() => input.current?.focus(), 50);
        } else {
            setQuery('');
        }
    }, [open]);

    const visit = (product: ProductCard) => {
        onClose();
        router.visit(route('products.show', { slug: product.slug }));
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive((i) => Math.min(i + 1, results.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive((i) => Math.max(i - 1, 0));
        } else if (event.key === 'Enter' && results[active]) {
            visit(results[active]);
        }
    };

    return (
        <Modal open={open} onClose={onClose} position="top">
            <div className="-mx-2 -mt-2">
                <div className="flex items-center gap-3 border-b border-slate-200 px-2 pb-4 dark:border-white/10">
                    {loading ? (
                        <LoaderCircle className="size-5 animate-spin text-brand-500" />
                    ) : (
                        <Search className="size-5 text-slate-400" />
                    )}
                    <input
                        ref={input}
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        onKeyDown={onKeyDown}
                        placeholder={t('Search games, pulsa or vouchers')}
                        className="w-full bg-transparent pr-8 text-base outline-none placeholder:text-slate-400"
                        maxLength={50}
                    />
                </div>

                <ul className="mt-3 max-h-[50vh] space-y-1 overflow-y-auto">
                    {results.map((product, i) => (
                        <li key={product.id}>
                            <button
                                type="button"
                                onMouseEnter={() => setActive(i)}
                                onClick={() => visit(product)}
                                className={cn(
                                    'flex w-full items-center gap-3 rounded-xl p-2 text-left transition',
                                    i === active
                                        ? 'bg-brand-50 dark:bg-brand-500/15'
                                        : 'hover:bg-slate-50 dark:hover:bg-white/5',
                                )}
                            >
                                <span className="h-14 w-10 shrink-0 overflow-hidden rounded-lg">
                                    <ProductCover product={product} compact />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate font-semibold">{product.name}</span>
                                    <span className="block truncate text-xs text-slate-500 dark:text-slate-400">
                                        {product.publisher}
                                    </span>
                                </span>
                                {i === active && <CornerDownLeft className="size-4 text-brand-500" />}
                            </button>
                        </li>
                    ))}
                </ul>

                {!loading && results.length === 0 && (
                    <div className="flex flex-col items-center gap-2 py-10 text-center text-sm text-slate-500">
                        <SearchX className="size-8 text-slate-300 dark:text-slate-600" />
                        {t('Nothing found for ":query".', { query })}
                    </div>
                )}
            </div>
        </Modal>
    );
}
