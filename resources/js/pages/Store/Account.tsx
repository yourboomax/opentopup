import { ProductCover } from '@/components/store/product-cover';
import { StatusBadge } from '@/components/store/status-badge';
import { Button } from '@/components/ui/button';
import StoreLayout from '@/layouts/store-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { formatDateTime, initials, rupiah, useShared } from '@/lib/utils';
import type { OrderStatus, Paginated, ProductCard } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ChevronLeft, ChevronRight, LogOut, ReceiptText, RotateCcw } from 'lucide-react';
import type { ReactNode } from 'react';

interface AccountOrder {
    invoice: string;
    product_name: string;
    item: string;
    total: number;
    status: OrderStatus;
    status_label: string;
    created_at: string | null;
    product: Pick<ProductCard, 'slug' | 'name' | 'image_url' | 'accent_color'> | null;
}

interface Props {
    account: { email: string; name: string; since: string | null; orders_count: number };
    orders: Paginated<AccountOrder>;
}

export default function Account({ account, orders }: Props) {
    const t = useT();
    const { locale } = useShared();

    return (
        <>
            <Head title={t('My account')} />

            <div className="mx-auto max-w-4xl px-4 pt-10 sm:px-6 lg:pt-14">
                <motion.section
                    initial={{ opacity: 0, y: 12 }}
                    animate={{ opacity: 1, y: 0 }}
                    className="flex flex-col gap-5 rounded-3xl bg-gradient-to-br from-brand-600 to-brand-800 p-6 text-white shadow-xl shadow-brand-500/20 sm:flex-row sm:items-center sm:justify-between sm:p-8"
                >
                    <div className="flex items-center gap-4">
                        <div className="grid size-14 place-items-center rounded-2xl bg-white/15 font-display text-xl font-extrabold ring-1 ring-white/25">
                            {initials(account.name)}
                        </div>
                        <div className="min-w-0">
                            <h1 className="truncate text-2xl font-extrabold tracking-tight">{account.name}</h1>
                            <p className="truncate text-sm text-white/75">{account.email}</p>
                            <p className="mt-1 text-xs text-white/60">
                                {t(':count orders', { count: account.orders_count })}
                                {account.since &&
                                    ` · ${t('Member since :date', { date: formatDateTime(account.since, locale) })}`}
                            </p>
                        </div>
                    </div>
                    <Button
                        variant="secondary"
                        onClick={() => router.post(route('customer.logout'))}
                        className="self-start sm:self-auto"
                    >
                        <LogOut className="size-4" />
                        {t('Sign out')}
                    </Button>
                </motion.section>

                <h2 className="mt-10 flex items-center gap-2 text-xl font-extrabold tracking-tight">
                    <ReceiptText className="size-5 text-brand-500" />
                    {t('Order history')}
                </h2>

                {orders.data.length === 0 ? (
                    <div className="mt-5 rounded-3xl border border-dashed border-slate-300 p-10 text-center dark:border-white/15">
                        <p className="font-semibold">{t('No orders yet')}</p>
                        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            {t('Orders placed with this email show up here, also the ones from before you signed in.')}
                        </p>
                        <Link
                            href={route('home')}
                            className="mt-4 inline-block text-sm font-semibold text-brand-600 hover:underline dark:text-brand-400"
                        >
                            {t('Start shopping')}
                        </Link>
                    </div>
                ) : (
                    <div className="mt-5 space-y-3">
                        {orders.data.map((order) => (
                            <div
                                key={order.invoice}
                                className="flex flex-col gap-4 rounded-2xl bg-white p-4 ring-1 ring-slate-200/80 sm:flex-row sm:items-center dark:bg-white/[0.03] dark:ring-white/10"
                            >
                                <div className="flex min-w-0 flex-1 items-center gap-3.5">
                                    <div className="h-16 w-12 shrink-0 overflow-hidden rounded-xl">
                                        <ProductCover
                                            product={
                                                order.product ?? {
                                                    name: order.product_name,
                                                    image_url: null,
                                                    accent_color: null,
                                                }
                                            }
                                            compact
                                        />
                                    </div>
                                    <div className="min-w-0">
                                        <p className="truncate font-display font-bold">{order.product_name}</p>
                                        <p className="truncate text-sm text-slate-500 dark:text-slate-400">
                                            {order.item}
                                        </p>
                                        <p className="mt-1 font-mono text-xs text-slate-400">
                                            {order.invoice} ·{' '}
                                            {order.created_at && formatDateTime(order.created_at, locale)}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                                    <p className="font-display text-lg font-extrabold">{rupiah(order.total)}</p>
                                    <StatusBadge status={order.status} label={order.status_label} />
                                </div>
                                <div className="flex gap-2 sm:flex-col">
                                    <Link
                                        href={route('invoices.show', { order: order.invoice })}
                                        className="flex-1 rounded-xl px-3 py-2 text-center text-sm font-semibold ring-1 ring-slate-200 transition hover:bg-slate-50 dark:ring-white/10 dark:hover:bg-white/5"
                                    >
                                        {t('Details')}
                                    </Link>
                                    {order.product && (
                                        <Link
                                            href={route('products.show', { slug: order.product.slug })}
                                            className="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-brand-50 px-3 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-200"
                                        >
                                            <RotateCcw className="size-3.5" />
                                            {t('Buy again')}
                                        </Link>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {orders.last_page > 1 && (
                    <div className="mt-6 flex items-center justify-between text-sm">
                        <PageLink href={orders.prev_page_url}>
                            <ChevronLeft className="size-4" />
                            {t('Newer')}
                        </PageLink>
                        <span className="text-slate-500 dark:text-slate-400">
                            {t('Page :page of :pages', { page: orders.current_page, pages: orders.last_page })}
                        </span>
                        <PageLink href={orders.next_page_url}>
                            {t('Older')}
                            <ChevronRight className="size-4" />
                        </PageLink>
                    </div>
                )}
            </div>
        </>
    );
}

function PageLink({ href, children }: { href: string | null; children: ReactNode }) {
    if (!href) {
        return <span className="inline-flex items-center gap-1 text-slate-300 dark:text-slate-600">{children}</span>;
    }

    return (
        <Link
            href={href}
            preserveScroll
            className="inline-flex items-center gap-1 font-semibold text-brand-600 dark:text-brand-400"
        >
            {children}
        </Link>
    );
}

Account.layout = (page: ReactNode) => <StoreLayout>{page}</StoreLayout>;
