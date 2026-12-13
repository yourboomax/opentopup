import { ConfirmDelete, EmptyRow, PageHeader, Pagination, Panel, Table } from '@/components/admin/ui';
import { StatusBadge } from '@/components/store/status-badge';
import { Button, ButtonLink } from '@/components/ui/button';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { formatDateTime, initials, rupiah, useShared } from '@/lib/utils';
import type { OrderStatus, Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import type { CustomerRow } from './Index';

interface MemberOrder {
    invoice: string;
    product_name: string;
    denomination_name: string;
    payment_method_name: string;
    total: number;
    status: OrderStatus;
    status_label: string;
    created_at: string | null;
}

interface Props {
    customer: CustomerRow & { last_login_at: string | null };
    orders: Paginated<MemberOrder>;
}

export default function CustomerShow({ customer, orders }: Props) {
    const t = useT();
    const { locale } = useShared();
    const date = (value: string | null) => (value ? formatDateTime(value, locale) : '-');

    return (
        <>
            <Head title={customer.name} />
            <PageHeader
                title={customer.name}
                description={customer.email}
                actions={
                    <ButtonLink href={route('admin.customers.index')} variant="secondary">
                        <ArrowLeft className="size-4" />
                        {t('Members')}
                    </ButtonLink>
                }
            />

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
                <Panel title={t('Orders')} padded={false}>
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
                            {orders.data.length === 0 && <EmptyRow colSpan={5}>{t('No orders yet')}</EmptyRow>}
                            {orders.data.map((order) => (
                                <tr key={order.invoice}>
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
                                        <StatusBadge status={order.status} label={order.status_label} />
                                    </td>
                                    <td className="whitespace-nowrap text-slate-500">{date(order.created_at)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>
                    <Pagination page={orders} />
                </Panel>

                <div className="space-y-6">
                    <Panel>
                        <div className="flex items-center gap-3">
                            <span className="grid size-12 place-items-center rounded-2xl bg-brand-50 font-display text-lg font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                {initials(customer.name)}
                            </span>
                            <div className="min-w-0">
                                <p className="truncate font-semibold">{customer.name}</p>
                                <p className="truncate text-sm text-slate-500">{customer.email}</p>
                            </div>
                        </div>
                        <dl className="mt-5 space-y-2.5 text-sm">
                            <Fact label="WhatsApp">{customer.phone ?? '-'}</Fact>
                            <Fact label={t('Orders')}>{customer.orders_count}</Fact>
                            <Fact label={t('Spent')}>{rupiah(customer.spent)}</Fact>
                            <Fact label={t('Last order')}>{date(customer.last_order_at)}</Fact>
                            <Fact label={t('Last sign in')}>{date(customer.last_login_at)}</Fact>
                            <Fact label={t('Joined')}>{date(customer.created_at)}</Fact>
                        </dl>
                    </Panel>

                    <ConfirmDelete
                        title={t('Delete :name?', { name: customer.name })}
                        description={t(
                            'The account is removed. Their orders stay for your books but are no longer linked to it. They can sign up again with the same email.',
                        )}
                        onConfirm={() => router.delete(route('admin.customers.destroy', { customer: customer.id }))}
                    >
                        {(open) => (
                            <Button type="button" variant="ghost" onClick={open} className="w-full text-rose-600">
                                <Trash2 className="size-4" />
                                {t('Delete member')}
                            </Button>
                        )}
                    </ConfirmDelete>
                </div>
            </div>
        </>
    );
}

function Fact({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex justify-between gap-4">
            <dt className="text-slate-500 dark:text-slate-400">{label}</dt>
            <dd className="text-right font-medium">{children}</dd>
        </div>
    );
}

CustomerShow.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
