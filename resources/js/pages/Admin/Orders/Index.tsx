import { EmptyRow, PageHeader, Pagination, Panel, Table } from '@/components/admin/ui';
import { StatusBadge } from '@/components/store/status-badge';
import { Input, Select } from '@/components/ui/form';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { formatDateTime, rupiah, useShared } from '@/lib/utils';
import type { Option, OrderStatus, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useRef, useState, type ReactNode } from 'react';

interface OrderRow {
    id: number;
    invoice: string;
    product_name: string;
    denomination_name: string;
    payment_method_name: string;
    customer_id: number | null;
    contact_email: string | null;
    contact_phone: string | null;
    total: number;
    status: OrderStatus;
    created_at: string;
}

interface Props {
    orders: Paginated<OrderRow>;
    filters: { q: string | null; status: string | null };
    statuses: Option[];
}

export default function OrdersIndex({ orders, filters, statuses }: Props) {
    const t = useT();
    const { locale } = useShared();
    const [query, setQuery] = useState(filters.q ?? '');
    const labels = Object.fromEntries(statuses.map((status) => [status.value, status.label]));
    const first = useRef(true);

    const apply = (next: { q?: string; status?: string }) =>
        router.get(
            route('admin.orders.index'),
            { q: next.q ?? query, status: next.status ?? filters.status ?? '' },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    // Search as you type, debounced so each keystroke is not a request.
    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = window.setTimeout(() => apply({ q: query }), 300);

        return () => window.clearTimeout(timer);
    }, [query]);

    return (
        <>
            <Head title={t('Orders')} />
            <PageHeader
                title={t('Orders')}
                description={t('Confirm manual payments, follow deliveries and handle refunds.')}
            />

            <Panel padded={false}>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row dark:border-white/5">
                    <div className="relative flex-1">
                        <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder={t('Invoice, phone, email or product')}
                            className="pl-10"
                        />
                    </div>
                    <Select
                        value={filters.status ?? ''}
                        onChange={(event) => apply({ status: event.target.value })}
                        className="sm:w-56"
                    >
                        <option value="">{t('All statuses')}</option>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </Select>
                </div>

                <Table>
                    <thead>
                        <tr>
                            <th>{t('Invoice')}</th>
                            <th>{t('Product')}</th>
                            <th>{t('Buyer')}</th>
                            <th>{t('Payment')}</th>
                            <th>{t('Total')}</th>
                            <th>{t('Status')}</th>
                            <th>{t('Created')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {orders.data.map((order) => (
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
                                <td className="max-w-56">
                                    {order.customer_id ? (
                                        <Link
                                            href={route('admin.customers.show', { customer: order.customer_id })}
                                            className="block truncate text-sm font-medium text-brand-600 hover:underline dark:text-brand-400"
                                        >
                                            {order.contact_email}
                                        </Link>
                                    ) : (
                                        <p className="truncate text-sm">{order.contact_email ?? '-'}</p>
                                    )}
                                    {order.contact_phone && (
                                        <p className="font-mono text-xs text-slate-500">{order.contact_phone}</p>
                                    )}
                                </td>
                                <td className="text-slate-600 dark:text-slate-300">{order.payment_method_name}</td>
                                <td className="font-semibold tabular-nums">{rupiah(order.total)}</td>
                                <td>
                                    <StatusBadge status={order.status} label={labels[order.status] ?? order.status} />
                                </td>
                                <td className="whitespace-nowrap text-slate-500">
                                    {formatDateTime(order.created_at, locale)}
                                </td>
                            </tr>
                        ))}
                        {orders.data.length === 0 && (
                            <EmptyRow colSpan={7}>{t('No orders match these filters.')}</EmptyRow>
                        )}
                    </tbody>
                </Table>
                <Pagination page={orders} />
            </Panel>
        </>
    );
}

OrdersIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
