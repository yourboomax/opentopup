import { RevenueChart } from '@/components/admin/revenue-chart';
import { PageHeader, Panel, Table } from '@/components/admin/ui';
import { StatusBadge } from '@/components/store/status-badge';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { cn, formatDateTime, rupiah, useShared } from '@/lib/utils';
import type { OrderStatus } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { AlertTriangle, ArrowDownRight, ArrowUpRight, CircleCheck, Clock3, ShoppingBag, Wallet } from 'lucide-react';
import type { ReactNode } from 'react';

interface Props {
    stats: {
        revenue_today: number;
        orders_today: number;
        revenue_30: number;
        revenue_trend: number | null;
        awaiting_payment: number;
        needs_attention: number;
        success_rate: number | null;
    };
    chart: { date: string; revenue: number; orders: number }[];
    topProducts: { product_name: string; orders: number; revenue: number }[];
    recentOrders: {
        id: number;
        invoice: string;
        product_name: string;
        denomination_name: string;
        total: number;
        status: OrderStatus;
        created_at: string;
    }[];
}

const statusLabels: Record<OrderStatus, string> = {
    pending: 'Waiting for payment',
    paid: 'Paid',
    processing: 'Processing',
    completed: 'Completed',
    failed: 'Failed',
    expired: 'Expired',
    cancelled: 'Cancelled',
    refunded: 'Refunded',
};

export default function Dashboard({ stats, chart, topProducts, recentOrders }: Props) {
    const t = useT();
    const { locale } = useShared();
    const topRevenue = Math.max(1, ...topProducts.map((product) => Number(product.revenue)));

    return (
        <>
            <Head title={t('Dashboard')} />
            <PageHeader
                title={t('Dashboard')}
                description={t('How the store is doing today and over the last 30 days.')}
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Stat
                    icon={<Wallet className="size-5" />}
                    label={t('Revenue today')}
                    value={rupiah(stats.revenue_today)}
                    footer={t(':amount in 30 days', { amount: rupiah(stats.revenue_30) })}
                    trend={stats.revenue_trend}
                />
                <Stat
                    icon={<ShoppingBag className="size-5" />}
                    label={t('Orders today')}
                    value={String(stats.orders_today)}
                    footer={t('All statuses')}
                />
                <Stat
                    icon={<Clock3 className="size-5" />}
                    label={t('Waiting for payment')}
                    value={String(stats.awaiting_payment)}
                    footer={
                        <Link
                            href={route('admin.orders.index', { status: 'pending' })}
                            className="font-semibold text-brand-600 hover:underline dark:text-brand-400"
                        >
                            {t('View orders')}
                        </Link>
                    }
                />
                <Stat
                    icon={
                        stats.needs_attention > 0 ? (
                            <AlertTriangle className="size-5" />
                        ) : (
                            <CircleCheck className="size-5" />
                        )
                    }
                    label={t('Needs attention')}
                    value={String(stats.needs_attention)}
                    tone={stats.needs_attention > 0 ? 'warn' : 'ok'}
                    footer={
                        stats.success_rate === null
                            ? t('No deliveries yet')
                            : t(':rate% delivered successfully', { rate: stats.success_rate })
                    }
                />
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-3">
                <Panel title={t('Revenue, last 14 days')} className="xl:col-span-2">
                    <RevenueChart data={chart} />
                </Panel>

                <Panel title={t('Top products, 30 days')}>
                    <ul className="space-y-4">
                        {topProducts.map((product) => (
                            <li key={product.product_name}>
                                <div className="flex justify-between gap-3 text-sm">
                                    <span className="truncate font-semibold">{product.product_name}</span>
                                    <span className="shrink-0 text-slate-500 tabular-nums">
                                        {rupiah(Number(product.revenue))}
                                    </span>
                                </div>
                                <div className="mt-1.5 flex items-center gap-3">
                                    <div className="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-white/5">
                                        <motion.div
                                            initial={{ width: 0 }}
                                            animate={{ width: `${(Number(product.revenue) / topRevenue) * 100}%` }}
                                            transition={{ duration: 0.8, ease: 'easeOut' }}
                                            className="h-full rounded-full bg-brand-500"
                                        />
                                    </div>
                                    <span className="w-16 text-right text-xs text-slate-400">
                                        {t(':count orders', { count: product.orders })}
                                    </span>
                                </div>
                            </li>
                        ))}
                        {topProducts.length === 0 && (
                            <li className="text-sm text-slate-500">{t('No paid orders yet.')}</li>
                        )}
                    </ul>
                </Panel>
            </div>

            <Panel
                title={t('Latest orders')}
                className="mt-6"
                padded={false}
                actions={
                    <Link
                        href={route('admin.orders.index')}
                        className="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-400"
                    >
                        {t('All orders')}
                    </Link>
                }
            >
                <Table>
                    <thead>
                        <tr>
                            <th>{t('Invoice')}</th>
                            <th>{t('Product')}</th>
                            <th>{t('Total')}</th>
                            <th>{t('Status')}</th>
                            <th>{t('Created')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {recentOrders.map((order) => (
                            <tr key={order.id}>
                                <td>
                                    <Link
                                        href={route('admin.orders.show', { order: order.invoice })}
                                        className="font-mono text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400"
                                    >
                                        {order.invoice}
                                    </Link>
                                </td>
                                <td>
                                    <p className="font-medium">{order.product_name}</p>
                                    <p className="text-xs text-slate-500">{order.denomination_name}</p>
                                </td>
                                <td className="font-semibold tabular-nums">{rupiah(order.total)}</td>
                                <td>
                                    <StatusBadge status={order.status} label={t(statusLabels[order.status])} />
                                </td>
                                <td className="text-slate-500">{formatDateTime(order.created_at, locale)}</td>
                            </tr>
                        ))}
                    </tbody>
                </Table>
            </Panel>
        </>
    );
}

Dashboard.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;

function Stat({
    icon,
    label,
    value,
    footer,
    trend,
    tone,
}: {
    icon: ReactNode;
    label: string;
    value: string;
    footer?: ReactNode;
    trend?: number | null;
    tone?: 'warn' | 'ok';
}) {
    return (
        <motion.div
            initial={{ opacity: 0, y: 12 }}
            animate={{ opacity: 1, y: 0 }}
            className="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 dark:bg-white/[0.03] dark:ring-white/10"
        >
            <div className="flex items-center justify-between">
                <span className="text-sm font-medium text-slate-500 dark:text-slate-400">{label}</span>
                <span
                    className={cn(
                        'grid size-9 place-items-center rounded-xl',
                        tone === 'warn'
                            ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400'
                            : tone === 'ok'
                              ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400'
                              : 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300',
                    )}
                >
                    {icon}
                </span>
            </div>
            <p className="mt-3 font-display text-2xl font-extrabold tracking-tight tabular-nums">{value}</p>
            <div className="mt-2 flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                {trend !== undefined && trend !== null && (
                    <span
                        className={cn(
                            'inline-flex items-center font-semibold',
                            trend >= 0 ? 'text-emerald-600' : 'text-rose-600',
                        )}
                    >
                        {trend >= 0 ? <ArrowUpRight className="size-3.5" /> : <ArrowDownRight className="size-3.5" />}
                        {Math.abs(trend)}%
                    </span>
                )}
                {footer}
            </div>
        </motion.div>
    );
}
