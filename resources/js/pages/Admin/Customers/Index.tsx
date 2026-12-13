import { EmptyRow, PageHeader, Pagination, Panel, Table } from '@/components/admin/ui';
import { Input } from '@/components/ui/form';
import AdminLayout from '@/layouts/admin-layout';
import { useT } from '@/lib/i18n';
import { route } from '@/lib/route';
import { formatDateTime, initials, rupiah, useShared } from '@/lib/utils';
import type { Paginated } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useRef, useState, type ReactNode } from 'react';

export interface CustomerRow {
    id: number;
    email: string;
    name: string;
    phone: string | null;
    orders_count: number;
    spent: number;
    last_order_at: string | null;
    created_at: string | null;
}

interface Props {
    customers: Paginated<CustomerRow>;
    filters: { q: string | null };
    total: number;
}

export default function CustomersIndex({ customers, filters, total }: Props) {
    const t = useT();
    const { locale } = useShared();
    const [query, setQuery] = useState(filters.q ?? '');
    const first = useRef(true);

    // Search as you type, debounced so each keystroke is not a request.
    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = window.setTimeout(
            () =>
                router.get(
                    route('admin.customers.index'),
                    { q: query },
                    { preserveState: true, preserveScroll: true, replace: true },
                ),
            300,
        );

        return () => window.clearTimeout(timer);
    }, [query]);

    return (
        <>
            <Head title={t('Members')} />
            <PageHeader
                title={t('Members')}
                description={t(
                    ':count buyers signed in with an email code. Their order history is linked to their account.',
                    {
                        count: total,
                    },
                )}
            />

            <Panel padded={false}>
                <div className="border-b border-slate-100 p-4 dark:border-white/5">
                    <div className="relative">
                        <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <Input
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder={t('Email, name or WhatsApp number')}
                            className="pl-10"
                        />
                    </div>
                </div>
                <Table>
                    <thead>
                        <tr>
                            <th>{t('Member')}</th>
                            <th>WhatsApp</th>
                            <th>{t('Orders')}</th>
                            <th>{t('Spent')}</th>
                            <th>{t('Last order')}</th>
                            <th>{t('Joined')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {customers.data.length === 0 && (
                            <EmptyRow colSpan={6}>
                                {filters.q ? t('No member matches this search.') : t('No members yet.')}
                            </EmptyRow>
                        )}
                        {customers.data.map((customer) => (
                            <tr key={customer.id}>
                                <td>
                                    <Link
                                        href={route('admin.customers.show', { customer: customer.id })}
                                        className="group flex items-center gap-3"
                                    >
                                        <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 font-display text-sm font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                            {initials(customer.name)}
                                        </span>
                                        <span className="min-w-0">
                                            <span className="block truncate font-semibold group-hover:text-brand-600 dark:group-hover:text-brand-400">
                                                {customer.name}
                                            </span>
                                            <span className="block truncate text-xs text-slate-500">
                                                {customer.email}
                                            </span>
                                        </span>
                                    </Link>
                                </td>
                                <td className="font-mono text-xs">{customer.phone ?? '-'}</td>
                                <td className="tabular-nums">{customer.orders_count}</td>
                                <td className="font-semibold tabular-nums">{rupiah(customer.spent)}</td>
                                <td className="whitespace-nowrap text-slate-500">
                                    {customer.last_order_at ? formatDateTime(customer.last_order_at, locale) : '-'}
                                </td>
                                <td className="whitespace-nowrap text-slate-500">
                                    {customer.created_at ? formatDateTime(customer.created_at, locale) : '-'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </Table>
                <Pagination page={customers} />
            </Panel>
        </>
    );
}

CustomersIndex.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
